<?php

declare(strict_types=1);

// Studio template pictures: the real controller over the real Account media
// rules, in the Studio's own directory.

$__base = sys_get_temp_dir() . '/qsd-studio-media-' . bin2hex(random_bytes(6));
mkdir($__base, 0755, true);
function wp_upload_dir(): array { global $__base; return ['basedir' => $__base, 'baseurl' => 'http://qsd-test.local/uploads']; }
function trailingslashit(string $path): string { return rtrim($path, '/') . '/'; }
function wp_mkdir_p(string $path): bool { return is_dir($path) || mkdir($path, 0755, true); }
function wp_verify_nonce(string $nonce, string $action): bool { return $nonce === 'good-nonce'; }
$__can = true;
function current_user_can(string $cap): bool { global $__can; return $__can; }

class WP_Error
{
    public function __construct(private string $code, private string $message) {}
    public function get_error_code(): string { return $this->code; }
    public function get_error_message(): string { return $this->message; }
}
class WP_REST_Response { public function __construct(public mixed $data, public int $status = 200) {} }
class WP_REST_Request
{
    public function __construct(private array $files = [], private array $headers = []) {}
    public function get_file_params(): array { return $this->files; }
    public function get_header(string $name): ?string { return $this->headers[$name] ?? null; }
}

require_once __DIR__ . '/autoload.php';

use QSD\Platform\Modules\Account\Support\AccountMedia;
use QSD\Platform\Modules\StudioHost\Http\StudioMediaController;

$failures = [];
function check(bool $condition, string $label, mixed $detail = null): void
{
    global $failures;
    if ($condition) {
        echo "  ok — {$label}\n";
        return;
    }
    $failures[] = $label;
    echo '  FAIL — ' . $label . ($detail !== null ? ': ' . json_encode($detail) : '') . "\n";
}

$controller = new StudioMediaController(new AccountMedia(static fn(): bool => true, StudioMediaController::DIRECTORY));
$file = static function (string $bytes): WP_REST_Request {
    $path = tempnam(sys_get_temp_dir(), 'qsd');
    file_put_contents($path, $bytes);
    return new WP_REST_Request(['file' => ['tmp_name' => $path]]);
};
$png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

check($controller->authorize(new WP_REST_Request([], ['X-WP-Nonce' => 'good-nonce'])), 'capability plus nonce is allowed');
check(!$controller->authorize(new WP_REST_Request()), 'a missing nonce is denied');
$__can = false;
check(!$controller->authorize(new WP_REST_Request([], ['X-WP-Nonce' => 'good-nonce'])), 'a user without the capability is denied');
$__can = true;

check($controller->library()->data === [], 'the library starts empty');
$stored = $controller->upload($file($png));
$expected = 'https://qsd-test.local/uploads/qsd-studio/' . hash('sha256', $png) . '.png';
check($stored->status === 200 && $stored->data === ['src' => $expected], 'an upload returns a stable https address', $stored->data);
check($controller->library()->data === [['src' => $expected]], 'the library lists it');
check(!is_dir($__base . '/qsd-account'), 'no Account media is touched');
check($controller->upload($file('<svg xmlns="http://www.w3.org/2000/svg"><script/></svg>'))->status === 400, 'SVG is refused');
check($controller->upload($file('plain text'))->status === 400, 'a non-image is refused');
check($controller->upload($file(str_pad($png, AccountMedia::MAX_BYTES + 1, "\0")))->status === 400, 'an oversized picture is refused');
check($controller->upload(new WP_REST_Request())->status === 400, 'a request with no file is refused');
check(count($controller->library()->data) === 1, 'refused files are not stored');

if ($failures !== []) {
    fwrite(STDERR, "\n" . count($failures) . " check(s) failed.\n");
    exit(1);
}
echo "\nStudio media checks passed.\n";
