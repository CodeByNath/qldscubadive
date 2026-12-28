<?php

namespace QSD\Platform\Modules\StudioHost\Http;

use QSD\Platform\Core\PlatformAccess;
use QSD\Platform\Modules\StudioHost\StudioRecordStore;
use QSD\Platform\Modules\StudioHost\StudioRecordValidator as Validator;
use QSD\Platform\Modules\StudioHost\StudioStorageFailure;
use QSD\Platform\Modules\StudioHost\Website\WebsiteCache;
use QSD\Platform\Modules\StudioHost\Website\WebsitePage;
use QSD\Platform\Modules\StudioHost\Website\WebsitePlaces;
use QSD\Platform\Modules\StudioHost\Website\WebsiteRelease;

/**
 * What of the website is published, the switches of the test page's header and
 * footer, and which page of the website it stands for.
 * `templates` and `foundation` are what the adapters' `website()` returns to WEX,
 * so neither may have more fields than WEX's contract shows.
 * Same capability and nonce as every Studio route. No record is returned.
 */
class StudioWebsiteController
{
    public function __construct(
        private StudioRecordStore $store,
        private WebsiteRelease $release = new WebsiteRelease(),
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
            ['GET', '/studio/website', 'state'],
            ['PUT', '/studio/website/(?P<slot>header|footer)', 'turn'],
            ['PUT', '/studio/website/page', 'standFor'],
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

    public function state(): \WP_REST_Response
    {
        $templates  = [];
        $foundation = null;
        try {
            foreach ($this->store->websiteKeys() as $key) {
                $version = $this->store->published($key)['version'];
                if ($version === null) {
                    continue;
                }
                $contract = json_decode($version, false, 300)->schema;
                if ($key === StudioRecordStore::PROFILE_KEY) {
                    $foundation = ['contract' => $contract];
                } else {
                    $templates[] = ['id' => substr($key, strlen(StudioRecordStore::TEMPLATE_PREFIX)), 'contract' => $contract];
                }
            }
        } catch (StudioStorageFailure $failure) {
            return new \WP_REST_Response(['success' => false, 'message' => $failure->getMessage()], $failure->status);
        }

        return new \WP_REST_Response([
            'templates'  => $templates,
            'foundation' => $foundation,
            'page'       => ['address' => WebsitePage::url(), ...WebsitePage::slots(), 'standsFor' => WebsitePage::standsFor(), 'shows' => (object) $this->shown()],
            'release'    => $this->release->current()['releaseId'] ?? null,
            'php'        => PHP_VERSION,
        ], 200);
    }

    /** The template in each slot that is on. What cannot be read shows nothing, and the Studio does not wait for it. @return array<string, ?string> */
    private function shown(): array
    {
        $page  = new WebsitePage($this->store, release: $this->release, places: $this->places);
        $shown = [];
        foreach (array_keys(array_filter(WebsitePage::slots())) as $slot) {
            try {
                $shown[$slot] = $page->chosen($slot)['id'] ?? null;
            } catch (\Throwable) {
                $shown[$slot] = null;
            }
        }

        return $shown;
    }

    /** Body: `{"on": true}` or `{"on": false}`. */
    public function turn(\WP_REST_Request $request): \WP_REST_Response
    {
        $body = json_decode((string) $request->get_body());
        if (!Validator::hasKeys($body, ['on']) || !is_bool($body->on)) {
            return new \WP_REST_Response(['success' => false, 'message' => 'Say whether it is on.'], 400);
        }
        WebsitePage::turn((string) $request->get_url_params()['slot'], $body->on);
        $this->cache->clear();

        return $this->state();
    }

    /** Body: one page, such as `{"where": "singular", "type": "page", "id": "42"}`. */
    public function standFor(\WP_REST_Request $request): \WP_REST_Response
    {
        $body = json_decode((string) $request->get_body());
        if (!Validator::hasKeys($body, ['where', 'type'], ['id']) || !$this->places->isAddress((array) $body)) {
            return new \WP_REST_Response(['success' => false, 'message' => 'This website has no such page.'], 400);
        }
        WebsitePage::standFor((array) $body);
        $this->cache->clear();

        return $this->state();
    }
}
