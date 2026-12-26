<?php

namespace QSD\Platform\Modules\StudioHost\Http;

use QSD\Platform\Core\PlatformAccess;
use QSD\Platform\Modules\Account\Support\AccountMedia;

/**
 * Template pictures: upload one, list those already uploaded. Reuses the Account
 * media rules (content-sniffed JPEG/PNG/GIF/WebP, 5 MB, content-hash names, no
 * SVG) in the Studio's own directory, so no Account record or file is shared.
 * Nothing is ever deleted or overwritten, so a stored address stays valid for
 * any template that uses it. A picture is public to anyone with its address.
 * The address is the one the site itself configures; if that is not https,
 * nothing is stored and nothing is rewritten.
 */
class StudioMediaController
{
    public const DIRECTORY  = 'qsd-studio';
    private const MAX_LISTED = 500;

    private AccountMedia $media;

    public function __construct(?AccountMedia $media = null)
    {
        $this->media = $media ?? new AccountMedia(null, self::DIRECTORY);
    }

    public function register(): void
    {
        add_action('rest_api_init', [$this, 'registerRoutes']);
    }

    public function registerRoutes(): void
    {
        foreach (['GET' => 'library', 'POST' => 'upload'] as $method => $callback) {
            register_rest_route('qsd/v1', '/studio/media', [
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

    public function upload(\WP_REST_Request $request): \WP_REST_Response
    {
        if (!$this->hasSecureAddress()) {
            return $this->unavailable();
        }
        $stored = $this->media->store((array) ($request->get_file_params()['file'] ?? []));
        if ($stored instanceof \WP_Error) {
            $status = $stored->get_error_code() === 'qsd_account_media_storage' ? 500 : 400;

            return new \WP_REST_Response(['success' => false, 'message' => $stored->get_error_message()], $status);
        }

        return new \WP_REST_Response(['src' => $this->media->url($stored['media_id'])], 200);
    }

    /** Newest first. */
    public function library(): \WP_REST_Response
    {
        if (!$this->hasSecureAddress()) {
            return $this->unavailable();
        }
        $pictures = array_map(
            fn(string $mediaId): array => ['src' => $this->media->url($mediaId)],
            array_slice($this->media->ids(), 0, self::MAX_LISTED)
        );

        return new \WP_REST_Response($pictures, 200);
    }

    /** WEX accepts only https addresses of at most 2048 characters. */
    private function hasSecureAddress(): bool
    {
        $upload = wp_upload_dir();
        $sample = $this->media->url(str_repeat('0', 64) . '.webp');

        return empty($upload['error'])
            && strlen($sample) <= 2048
            && preg_match('~^https://[^\s/?#]+/~i', $sample) === 1;
    }

    private function unavailable(): \WP_REST_Response
    {
        return new \WP_REST_Response(
            ['success' => false, 'message' => 'This site has no secure (https) address for pictures.'],
            500
        );
    }
}
