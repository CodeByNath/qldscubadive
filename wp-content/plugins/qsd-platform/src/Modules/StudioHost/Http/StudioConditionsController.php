<?php

namespace QSD\Platform\Modules\StudioHost\Http;

use QSD\Platform\Core\PlatformAccess;
use QSD\Platform\Modules\StudioHost\StudioConditionsValidator;
use QSD\Platform\Modules\StudioHost\StudioRecordStore;
use QSD\Platform\Modules\StudioHost\StudioRecordValidator as Validator;
use QSD\Platform\Modules\StudioHost\StudioStorageFailure;
use QSD\Platform\Modules\StudioHost\Website\WebsiteCache;
use QSD\Platform\Modules\StudioHost\Website\WebsiteContent;
use QSD\Platform\Modules\StudioHost\Website\WebsitePlaces;

/**
 * The REST side of `templateAdapter.overview` and `templateAdapter.conditions`
 * (WEX ADR 0053): what is known of each template, and where on the website a
 * Header or a Footer is shown. Same capability and nonce as every Studio route,
 * the search too, as it can name pages that are not public.
 *
 * WEX refuses a whole answer for one field it does not know, so each answer has
 * exactly the contract's fields, and leaves out what is not known.
 */
class StudioConditionsController
{
    public function __construct(
        private StudioRecordStore $store,
        private WebsiteCache $cache = new WebsiteCache(),
        private WebsitePlaces $places = new WebsitePlaces()
    ) {}

    public function register(): void
    {
        add_action('rest_api_init', [$this, 'registerRoutes']);
    }

    public function registerRoutes(): void
    {
        foreach ([
            ['GET', '/studio/overview', 'overview'],
            ['GET', '/studio/conditions', 'list'],
            ['PUT', '/studio/conditions/(?P<id>[a-z0-9]+(?:-[a-z0-9]+)*)', 'save'],
            ['GET', '/studio/places', 'places'],
            ['POST', '/studio/places/search', 'search'],
        ] as [$method, $path, $callback]) {
            register_rest_route('qsd/v1', $path, [
                'methods'             => $method,
                'callback'            => [$this, $callback],
                'permission_callback' => [$this, 'authorize'],
            ]);
        }
    }

    public function authorize(\WP_REST_Request $request): bool
    {
        return current_user_can(PlatformAccess::CAP)
            && (bool) wp_verify_nonce((string) $request->get_header('X-WP-Nonce'), 'wp_rest');
    }

    public function overview(): \WP_REST_Response
    {
        return $this->guard(fn(): array => array_map(static function (array $one): array {
            $user   = $one['by'] > 0 ? get_userdata($one['by']) : false;
            $author = $user === false ? '' : WebsiteContent::text($user->display_name, 200);

            return ['id' => $one['id'], 'published' => $one['published']]
                + ($one['updated'] === null ? [] : ['updated' => $one['updated']])
                + ($author === '' ? [] : ['author' => $author]);
        }, $this->store->overview()));
    }

    public function list(): \WP_REST_Response
    {
        return $this->guard(fn(): array => array_values(array_map(
            static fn(array $held): \stdClass => $held['record'],
            array_filter($this->store->conditions())
        )));
    }

    public function save(\WP_REST_Request $request): \WP_REST_Response
    {
        // From the URL only, as for templates.
        $record = StudioConditionsValidator::record((string) $request->get_body(), (string) ($request->get_url_params()['id'] ?? ''));
        if ($record === null) {
            return self::refuse('Those Display Conditions could not be accepted.');
        }

        return $this->guard(function () use ($record): array {
            $revision = $this->store->putConditions($record);
            $this->cache->clear();

            return ['persisted' => true, 'revision' => $revision];
        });
    }

    public function places(): \WP_REST_Response
    {
        return $this->guard($this->places->all(...));
    }

    /** Body: `{"type": "page", "words": "dive"}`; not in the address, where a server would log it. */
    public function search(\WP_REST_Request $request): \WP_REST_Response
    {
        $body = json_decode((string) $request->get_body());
        if (!Validator::hasKeys($body, ['type', 'words'])
            || !StudioConditionsValidator::isType($body->type)
            || !is_string($body->words) || Validator::length($body->words) > 300
        ) {
            return self::refuse('That search could not be accepted.');
        }

        return $this->guard(fn(): array => $this->places->search($body->type, $body->words)
            ?? throw new StudioStorageFailure('Nothing of that sort can be chosen on this website.', 400));
    }

    private static function refuse(string $message): \WP_REST_Response
    {
        return new \WP_REST_Response(['success' => false, 'message' => $message], 400);
    }

    /** @param \Closure(): array $answer */
    private function guard(\Closure $answer): \WP_REST_Response
    {
        try {
            return new \WP_REST_Response($answer(), 200);
        } catch (StudioStorageFailure $failure) {
            return new \WP_REST_Response(['success' => false, 'message' => $failure->getMessage()], $failure->status);
        }
    }
}
