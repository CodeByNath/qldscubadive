<?php

declare(strict_types=1);

// The website's settings (WEX ADR 0065): what is stored, who may change it, two
// changes at once, and what each setting does on a page.

$__filters = [];
function add_filter(string $name, callable $callback, int $priority = 10): void { $GLOBALS['__filters'][$name][$priority][] = $callback; }
function apply_filters(string $name, mixed $value): mixed { $all = $GLOBALS['__filters'][$name] ?? []; ksort($all); foreach ($all as $callbacks) { foreach ($callbacks as $callback) { $value = $callback($value); } } return $value; }
function __return_false(): bool { return false; }
$__theme = true;
function current_theme_supports(string $name): bool { return $GLOBALS['__theme'] && $name === 'qsd-website-title'; }
$__in = true;
function is_user_logged_in(): bool { return $GLOBALS['__in']; }
class WP_Error { public function __construct(public string $code, public string $message, public array $data) {} }
$__routes = [];
function register_rest_route(string $space, string $path, array $options): void { $GLOBALS['__routes'][$options['methods'] . ' ' . $path] = $options['permission_callback']; }

require_once __DIR__ . '/support-studio-records.php';
require_once __DIR__ . '/autoload.php';

use QSD\Platform\Modules\StudioHost\Http\StudioWebsiteSettingsController;
use QSD\Platform\Modules\StudioHost\Website\WebsiteCache;
use QSD\Platform\Modules\StudioHost\Website\WebsiteSettings;

const ROW = WebsiteSettings::OPTION;

$failures = [];
$log = tempnam(sys_get_temp_dir(), 'qsd-settings-');
ini_set('error_log', $log);
$logged = static function () use ($log): string {
    $text = (string) file_get_contents($log);
    file_put_contents($log, '');
    return $text;
};
$wpdb = new StudioWpdb();
$cleared = 0;
$routes = new StudioWebsiteSettingsController(new WebsiteSettings(), new WebsiteCache(static function () use (&$cleared): void { $cleared++; }));
/** As the next request would find it. */
$next = static function (): void { (new ReflectionProperty(WebsiteSettings::class, 'forPage'))->setValue(null, null); };
$load = static fn(): array => $routes->load()->data;
$values = static fn(): array => array_column($load()['settings'], 'value', 'id');
$put = static fn(string $id, string $body): WP_REST_Response => $routes->save(new WP_REST_Request(['id' => $id], $body));
$save = static fn(string $id, mixed $value, ?string $revision = null): WP_REST_Response => $put($id, (string) json_encode(['value' => $value, 'revision' => $revision ?? $load()['revision']]));
$isOn = static function (string $id) use ($next): bool { $next(); return WebsiteSettings::isOn($id); };
$__admin = true;

echo "nothing stored\n";
$allOn = ['admin-bar' => true, 'page-title' => true, 'exit-link' => true];
check($load() === ['platform' => 'WordPress', 'mayChange' => true, 'revision' => '0', 'settings' => array_map(static fn(string $id): array => ['id' => $id, 'value' => true, 'reason' => null], array_keys($allOn))], 'all three are on, in exactly WEX\'s shape', $load());
check($isOn('admin-bar') && $isOn('page-title') && $wpdb->rows === [], 'pages are as before, and reading stored nothing');
check($save('admin-bar', true)->status === 200 && $wpdb->rows === [], 'nor does switching on what is on');

echo "\nsaving\n";
$revisions = ['0'];
foreach (array_keys($allOn) as $id) {
    $before = $values();
    $cleared = 0;
    $answer = $save($id, false);
    $revisions[] = $answer->data['revision'];
    check($answer->status === 200 && $answer->data === $load() && $values() === [...$before, $id => false], "{$id} is saved and read again, and the others are as they were", $answer);
    check($cleared === ($id === 'page-title' ? 1 : 0), $id === 'page-title' ? 'the pages in the cache are cleared' : 'no page in the cache has changed');
}
check(count(array_unique($revisions)) === 4, 'each change has its own revision', $revisions);
check($save('exit-link', true)->data['revision'] === '4' && $values()['exit-link'] === true, 'and back on again');

echo "\nrefused\n";
$rows = $wpdb->rows;
$cleared = 0;
foreach (['{"value":"false","revision":"4"}', '{"value":0,"revision":"4"}', '{"value":null,"revision":"4"}', '{"revision":"4"}', '{"value":true}', '{"value":true,"revision":4}', '{"value":true,"revision":"4","more":1}', '[]', ''] as $body) {
    $answer = $put('admin-bar', $body);
    check($answer->status === 400 && $answer->data['message'] === 'This website has no such setting.' && $wpdb->rows === $rows, 'refuses ' . ($body === '' ? 'an empty body' : $body));
}
check($save('other', false)->status === 400 && $save('admin-bar ', false)->status === 400 && $wpdb->rows === $rows, 'and a setting it does not know');
foreach (['3', '0', '', '04', '5'] as $revision) {
    $answer = $save('admin-bar', true, $revision);
    check($answer->status === 409 && $answer->data['message'] === 'The settings were changed since you opened them. Look at them again.' && $wpdb->rows === $rows, "and one made on revision “{$revision}”");
}
$wpdb->failWrites = true;
$answer = $save('admin-bar', true);
check($answer->status === 500 && $answer->data['message'] === 'The website could not store this.' && $cleared === 0, 'one that could not be stored is said to be so');
$wpdb->failWrites = false;

echo "\ntwo at once\n";
foreach (['the first change ever' => [], 'a later one' => $rows] as $label => $start) {
    $wpdb->rows = $start;
    $revision = $load()['revision'];
    $inner = null;
    $wpdb->duringWrite = static function () use ($save, $revision, &$inner): void { $inner = $save('exit-link', false, $revision); };
    $outer = $save('page-title', $start !== [], $revision);
    check($inner->status === 200 && $outer->status === 409 && $values()['exit-link'] === false && $values()['page-title'] === ($start === []), "{$label}: one is stored and the other is told to look again", [$inner->status, $outer->status]);
}
$wpdb->rows = $rows;

echo "\nwho may\n";
$routes->registerRoutes();
[$reads, $changes] = [$__routes['GET /studio/website/settings'], $__routes['PUT /studio/website/settings/(?P<id>[^/]+)']];
$signed = new WP_REST_Request([], '', ['X-WP-Nonce' => 'good-nonce']);
$other = new WP_REST_Request([], '', ['X-WP-Nonce' => 'other']);
check($reads($signed) === true && $changes($signed) === true && $reads($other) === false && $changes($other) === false && $changes(new WP_REST_Request()) === false, 'an administrator reads and changes, never without a good nonce');
$__admin = false;
$refusal = $changes($signed);
check($reads($signed) === true && $load()['mayChange'] === false && $refusal instanceof WP_Error && $refusal->data === ['status' => 403] && $refusal->message === 'Only an administrator of this website can change this.', 'a manager reads, and is told that only an administrator changes', $refusal);
[$__in, $__can] = [false, false];
check($reads($signed) === false && $changes($signed) === false, 'who is signed out does neither');
[$__in, $__can, $__admin] = [true, true, true];

echo "\non a page\n";
$wpdb->rows = [];
(new WebsiteSettings())->register();
add_filter('show_admin_bar', static fn(): bool => true, 999999);
$next();
check(apply_filters('show_admin_bar', true) === true, 'on: the toolbar is as WordPress and plugins have it');
$save('admin-bar', false);
check(apply_filters('show_admin_bar', true) === false && apply_filters('show_admin_bar', false) === false, 'off: nobody has it, also where a plugin turns it on');
$save('admin-bar', true);
$__filters['show_admin_bar'][999999] = [];
check(apply_filters('show_admin_bar', false) === false && apply_filters('show_admin_bar', true) === true, 'on: who has none gets none');

echo "\nanother theme\n";
$__theme = false;
$title = $load()['settings'][1];
check($title['value'] === null && str_contains($title['reason'], 'theme') && $values()['admin-bar'] === true, 'the title cannot be switched, with the reason', $title);
$rows = $wpdb->rows;
check($save('page-title', false)->status === 409 && $wpdb->rows === $rows, 'nor stored');
$__theme = true;

echo "\nwhen something is wrong\n";
foreach (['not JSON' => 'x', 'without values' => '{"revision":1}', 'with a text' => '{"revision":1,"values":{"admin-bar":"false"}}', 'with a list' => '{"revision":1,"values":[false]}', 'without a revision' => '{"revision":0,"values":{"admin-bar":false}}', 'empty' => ''] as $label => $damaged) {
    $wpdb->rows = [ROW => $damaged];
    $logged();
    check($isOn('admin-bar') && $isOn('page-title') && str_contains($logged(), 'damaged'), "stored settings {$label}: pages are as with nothing stored, and it is logged");
    check($routes->load()->status === 500 && $put('admin-bar', '{"value":false,"revision":"1"}')->status === 500 && $wpdb->rows === [ROW => $damaged], 'the Studio is told, and nothing is overwritten');
}
$wpdb->rows = [ROW => '{"revision":3,"values":{"later":false,"admin-bar":false}}'];
check($load()['revision'] === '3' && count($load()['settings']) === 3 && $save('admin-bar', true)->status === 200 && json_decode($wpdb->rows[ROW], true)['values']['later'] === false, 'a setting of a later QSD is kept and not shown');
$wpdb->failReads = true;
check($isOn('admin-bar') && $routes->load()->status === 500, 'a database that does not answer changes no page');
$wpdb->failReads = false;

unlink($log);
if ($failures !== []) {
    fwrite(STDERR, "\n" . count($failures) . " check(s) failed.\n");
    exit(1);
}
echo "\nWebsite settings checks passed.\n";
