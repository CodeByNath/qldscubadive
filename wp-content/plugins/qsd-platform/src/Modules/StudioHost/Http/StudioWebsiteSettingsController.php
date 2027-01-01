<?php

namespace QSD\Platform\Modules\StudioHost\Http;

use QSD\Platform\Core\PlatformAccess;
use QSD\Platform\Modules\StudioHost\StudioRecordValidator as Validator;
use QSD\Platform\Modules\StudioHost\StudioStorageFailure;
use QSD\Platform\Modules\StudioHost\Website\WebsiteCache;
use QSD\Platform\Modules\StudioHost\Website\WebsiteSettings;

/**
 * The website's settings for the Studio's Account, Settings. Everyone who may use
 * the Studio reads them; changing one needs WordPress's own `manage_options` too.
 * Answers have exactly the fields of WEX's contract.
 */
class StudioWebsiteSettingsController
{
    public const CHANGE = 'manage_options';

    public function __construct(
        private WebsiteSettings $settings = new WebsiteSettings(),
        private WebsiteCache $cache = new WebsiteCache()
    ) {}

    public function register(): void
    {
        add_action('rest_api_init', [$this, 'registerRoutes']);
    }

    public function registerRoutes(): void
    {
        register_rest_route('qsd/v1', '/studio/website/settings', [
            'methods'             => 'GET',
            'callback'            => [$this, 'load'],
            'permission_callback' => [$this, 'authorize'],
        ]);
        // Any id comes here, so that an unknown one is refused in the same words.
        register_rest_route('qsd/v1', '/studio/website/settings/(?P<id>[^/]+)', [
            'methods'             => 'PUT',
            'callback'            => [$this, 'save'],
            'permission_callback' => [$this, 'authorizeChange'],
        ]);
    }

    public function authorize(\WP_REST_Request $request): bool
    {
        return current_user_can(PlatformAccess::CAP)
            && (bool) wp_verify_nonce((string) $request->get_header('X-WP-Nonce'), 'wp_rest');
    }

    public function authorizeChange(\WP_REST_Request $request): bool|\WP_Error
    {
        if (is_user_logged_in() && !(current_user_can(PlatformAccess::CAP) && current_user_can(self::CHANGE))) {
            return new \WP_Error('qsd_not_administrator', 'Only an administrator of this website can change this.', ['status' => 403]);
        }

        return $this->authorize($request);
    }

    public function load(): \WP_REST_Response
    {
        try {
            $state = $this->settings->state();
        } catch (StudioStorageFailure $failure) {
            return self::refused($failure);
        }

        return new \WP_REST_Response(['platform' => 'WordPress', 'mayChange' => current_user_can(self::CHANGE), ...$state], 200);
    }

    /** Body: `{"value": false, "revision": "7"}`. Nothing else in it is taken. */
    public function save(\WP_REST_Request $request): \WP_REST_Response
    {
        $id   = (string) ($request->get_url_params()['id'] ?? '');
        $body = json_decode((string) $request->get_body());
        if (!in_array($id, WebsiteSettings::IDS, true) || !Validator::hasKeys($body, ['value', 'revision']) || !is_bool($body->value) || !is_string($body->revision)) {
            return self::refused(new StudioStorageFailure('This website has no such setting.', 400));
        }
        try {
            $isChanged = $this->settings->save($id, $body->value, $body->revision);
        } catch (StudioStorageFailure $failure) {
            return self::refused($failure);
        }
        // Pages in the cache have the title or not. They are a signed-out visitor's, so never have the toolbar.
        if ($isChanged && $id === 'page-title') {
            $this->cache->clear();
        }

        return $this->load();
    }

    private static function refused(StudioStorageFailure $failure): \WP_REST_Response
    {
        return new \WP_REST_Response(['success' => false, 'message' => $failure->getMessage()], $failure->status);
    }
}
