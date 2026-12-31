<?php

namespace QSD\Platform\Modules\StudioHost\Http;

use QSD\Platform\Core\PlatformAccess;
use QSD\Platform\Modules\StudioHost\Connections\Connections;
use QSD\Platform\Modules\StudioHost\StudioRecordValidator as Validator;
use QSD\Platform\Modules\StudioHost\StudioStorageFailure;

/**
 * What the Studio's releases may do on this website, and an administrator's
 * decision about it. Everyone who may use the Studio sees it; deciding needs
 * WordPress's own `manage_options` as well, as changing a provider secret does.
 */
class StudioConnectionController
{
    public const DECIDE = 'manage_options';

    public function __construct(private Connections $connections = new Connections()) {}

    public function register(): void
    {
        add_action('rest_api_init', [$this, 'registerRoutes']);
    }

    public function registerRoutes(): void
    {
        register_rest_route('qsd/v1', '/studio/connections', [
            'methods'             => 'GET',
            'callback'            => [$this, 'list'],
            'permission_callback' => [$this, 'authorize'],
        ]);
        register_rest_route('qsd/v1', '/studio/connections/(?P<id>[a-z]+)', [
            'methods'             => 'PUT',
            'callback'            => [$this, 'decide'],
            'permission_callback' => [$this, 'authorizeDecision'],
        ]);
    }

    public function authorize(\WP_REST_Request $request): bool
    {
        return current_user_can(PlatformAccess::CAP)
            && (bool) wp_verify_nonce((string) $request->get_header('X-WP-Nonce'), 'wp_rest');
    }

    public function authorizeDecision(\WP_REST_Request $request): bool
    {
        return $this->authorize($request) && current_user_can(self::DECIDE);
    }

    public function list(): \WP_REST_Response
    {
        try {
            $all = $this->connections->all();
        } catch (StudioStorageFailure $failure) {
            return new \WP_REST_Response(['success' => false, 'message' => $failure->getMessage()], $failure->status);
        }
        foreach ($all as &$one) {
            $one['about'] = (object) $one['about'];
            if ($one['decision'] !== null) {
                $user                  = get_userdata($one['decision']['by']);
                $one['decision']['by'] = $user ? (string) $user->display_name : null;
            }
        }

        return new \WP_REST_Response(['mayDecide' => current_user_can(self::DECIDE), 'connections' => $all], 200);
    }

    /** Body: `{"decision": "approved", "offer": "…"}` or `declined`. Nothing else in it is taken. */
    public function decide(\WP_REST_Request $request): \WP_REST_Response
    {
        $body = json_decode((string) $request->get_body());
        if (!Validator::hasKeys($body, ['decision', 'offer']) || !in_array($body->decision, Connections::DECISIONS, true) || !is_string($body->offer)) {
            return new \WP_REST_Response(['success' => false, 'message' => 'Say whether it is approved.'], 400);
        }
        try {
            $this->connections->decide((string) ($request->get_url_params()['id'] ?? ''), $body->decision, $body->offer, get_current_user_id());
        } catch (StudioStorageFailure $failure) {
            return new \WP_REST_Response(['success' => false, 'message' => $failure->getMessage()], $failure->status);
        }

        return $this->list();
    }
}
