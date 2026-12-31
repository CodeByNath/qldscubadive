<?php

namespace QSD\Platform\Modules\StudioHost\Http;

use QSD\Platform\Core\PlatformAccess;
use QSD\Platform\Modules\StudioHost\Connections\Connections;
use QSD\Platform\Modules\StudioHost\StudioRecordStore;
use QSD\Platform\Modules\StudioHost\StudioRecordValidator as Validator;
use QSD\Platform\Modules\StudioHost\StudioStorageFailure;
use QSD\Platform\Modules\StudioHost\Website\WebsiteCache;
use QSD\Platform\Modules\StudioHost\Website\WebsiteVersion;

/**
 * The REST side of WEX's `templateAdapter` and `foundationProfileAdapter`: two
 * typed resources, nothing generic. The business is whichever site the signed-in
 * session is on; no route accepts a business identifier. Every route requires
 * the platform capability and a valid REST nonce.
 *
 * A Publish may carry the record's website version (WEX ADR 0051): the body is
 * then `{record, version}`, two texts, each stored as it is, both or neither.
 * After each successful Publish or removal the website's pages are cleared.
 *
 * Bodies are validated, then stored as received. Responses decode to objects so
 * an empty `{}` is returned as `{}`.
 */
class StudioRecordController
{
    private const ID = '(?P<id>[a-z0-9]+(?:-[a-z0-9]+)*)';

    /** Two texts inside JSON at most double in size. */
    private const MAX_PAIR = 2 * (Validator::MAX_BYTES + WebsiteVersion::MAX_BYTES) + 64;

    public function __construct(
        private StudioRecordStore $store,
        private WebsiteCache $cache = new WebsiteCache(),
        private Connections $connections = new Connections()
    ) {}

    public function register(): void
    {
        add_action('rest_api_init', [$this, 'registerRoutes']);
    }

    public function registerRoutes(): void
    {
        $this->route('/studio/templates', 'GET', 'listTemplates');
        $this->route('/studio/templates/' . self::ID, 'GET', 'loadTemplate');
        $this->route('/studio/templates/' . self::ID, 'PUT', 'saveTemplate');
        $this->route('/studio/templates/' . self::ID, 'DELETE', 'removeTemplate');
        $this->route('/studio/templates/' . self::ID . '/publish', 'PUT', 'publishTemplate');
        $this->route('/studio/foundation-profile', 'GET', 'loadProfile');
        $this->route('/studio/foundation-profile', 'PUT', 'saveProfile');
        $this->route('/studio/foundation-profile/publish', 'PUT', 'publishProfile');
    }

    public function authorize(\WP_REST_Request $request): bool
    {
        return current_user_can(PlatformAccess::CAP)
            && (bool) wp_verify_nonce((string) $request->get_header('X-WP-Nonce'), 'wp_rest');
    }

    public function listTemplates(): \WP_REST_Response
    {
        return $this->guard(function (): \WP_REST_Response {
            $records = [];
            foreach ($this->store->templates() as $json) {
                $record = Validator::template($json, true);
                if ($record !== null) {
                    $records[] = $record;
                }
            }

            return new \WP_REST_Response($records, 200);
        });
    }

    public function loadTemplate(\WP_REST_Request $request): \WP_REST_Response
    {
        $id = $this->templateId($request);
        if ($id === null) {
            return $this->refuse('That template id is not valid.');
        }

        return $this->guard(function () use ($id): \WP_REST_Response {
            $copies = $this->store->read(StudioRecordStore::TEMPLATE_PREFIX . $id);

            return new \WP_REST_Response([
                'template'  => $this->stored($copies['saved'], static fn(string $j) => Validator::template($j, true)),
                'published' => $this->stored($copies['published'], static fn(string $j) => Validator::template($j, true)),
            ], 200);
        });
    }

    public function saveTemplate(\WP_REST_Request $request): \WP_REST_Response
    {
        return $this->writeTemplate($request, 'saved');
    }

    public function publishTemplate(\WP_REST_Request $request): \WP_REST_Response
    {
        return $this->writeTemplate($request, 'published');
    }

    public function removeTemplate(\WP_REST_Request $request): \WP_REST_Response
    {
        $id = $this->templateId($request);
        if ($id === null) {
            return $this->refuse('That template id is not valid.');
        }

        return $this->guard(function () use ($id): \WP_REST_Response {
            $revision = $this->store->remove(StudioRecordStore::TEMPLATE_PREFIX . $id);
            $this->cache->clear();

            return $this->receipt($revision);
        });
    }

    public function loadProfile(): \WP_REST_Response
    {
        return $this->guard(function (): \WP_REST_Response {
            $copies = $this->store->read(StudioRecordStore::PROFILE_KEY);

            return new \WP_REST_Response([
                'profile'   => $this->stored($copies['saved'], [Validator::class, 'profile']),
                'published' => $this->stored($copies['published'], [Validator::class, 'profile']),
            ], 200);
        });
    }

    public function saveProfile(\WP_REST_Request $request): \WP_REST_Response
    {
        return $this->writeProfile($request, 'saved');
    }

    public function publishProfile(\WP_REST_Request $request): \WP_REST_Response
    {
        return $this->writeProfile($request, 'published');
    }

    private function route(string $path, string $method, string $callback): void
    {
        register_rest_route('qsd/v1', $path, [
            'methods'             => $method,
            'callback'            => [$this, $callback],
            'permission_callback' => [$this, 'authorize'],
        ]);
    }

    private function writeTemplate(\WP_REST_Request $request, string $slot): \WP_REST_Response
    {
        $id               = $this->templateId($request);
        [$json, $version] = $this->body($request, $slot);
        $record           = Validator::template($json);
        $part             = $id === null || $version === null ? null : WebsiteVersion::part($version, $json, $id);
        if ($id === null || $record === null || $record->id !== $id || ($version !== null && $part === null)) {
            return $this->refuse('That template could not be accepted.');
        }
        // The Studio asks first; this holds whatever the browser believes.
        if ($part !== null && WebsiteVersion::needsScript($part) && $this->connections->script() === null) {
            return $this->refuse('This needs a connection that is not in use on this website. An administrator can approve it under Connections in the Studio.', 409);
        }

        return $this->store(StudioRecordStore::TEMPLATE_PREFIX . $id, $slot, $json, $version);
    }

    private function writeProfile(\WP_REST_Request $request, string $slot): \WP_REST_Response
    {
        [$json, $version] = $this->body($request, $slot);
        if (Validator::profile($json) === null || ($version !== null && WebsiteVersion::foundation($version, $json) === null)) {
            return $this->refuse('That Foundation profile could not be accepted.');
        }

        return $this->store(StudioRecordStore::PROFILE_KEY, $slot, $json, $version);
    }

    /** The record's exact text, and its website version when a Publish carries one. @return array{string, ?string} */
    private function body(\WP_REST_Request $request, string $slot): array
    {
        $body = (string) $request->get_body();
        if ($slot !== 'published' || strlen($body) > self::MAX_PAIR) {
            return [$body, null];
        }
        $pair = json_decode($body);

        return Validator::hasKeys($pair, ['record', 'version']) && is_string($pair->record) && is_string($pair->version)
            ? [$pair->record, $pair->version]
            : [$body, null];
    }

    private function store(string $key, string $slot, string $json, ?string $version): \WP_REST_Response
    {
        return $this->guard(function () use ($key, $slot, $json, $version): \WP_REST_Response {
            $revision = $this->store->put($key, $slot, $json, $version, get_current_user_id());
            if ($slot === 'published') {
                $this->cache->clear();
            }

            return $this->receipt($revision);
        });
    }

    /** From the URL only: a JSON body's own `id` would otherwise take precedence. */
    private function templateId(\WP_REST_Request $request): ?string
    {
        $id = (string) ($request->get_url_params()['id'] ?? '');

        return Validator::isTemplateId($id) ? $id : null;
    }

    /** A copy that no longer validates is an error, never "nothing stored". */
    private function stored(?string $json, callable $validate): ?\stdClass
    {
        if ($json === null) {
            return null;
        }

        return $validate($json) ?? throw new StudioStorageFailure('The stored record is damaged and was left untouched.');
    }

    private function receipt(int $revision): \WP_REST_Response
    {
        return new \WP_REST_Response(['persisted' => true, 'revision' => $revision], 200);
    }

    private function refuse(string $message, int $status = 400): \WP_REST_Response
    {
        return new \WP_REST_Response(['success' => false, 'message' => $message], $status);
    }

    /** @param \Closure(): \WP_REST_Response $action */
    private function guard(\Closure $action): \WP_REST_Response
    {
        try {
            return $action();
        } catch (StudioStorageFailure $failure) {
            return new \WP_REST_Response(['success' => false, 'message' => $failure->getMessage()], $failure->status);
        }
    }
}
