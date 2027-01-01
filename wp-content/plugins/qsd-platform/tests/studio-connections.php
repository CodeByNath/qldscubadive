<?php

declare(strict_types=1);

// Connections: which part of a WEX release this website may use, who decides it
// and what happens until then. The first is WEX's script for a Header that moves
// with scrolling (WEX ADR 0057). Uses WEX's own shared cases that need it.

function wp_json_encode(mixed $value): string { return (string) json_encode($value); }
$__options = [];
function get_option(string $name, mixed $default = false): mixed { return $GLOBALS['__options'][$name] ?? $default; }
function update_option(string $name, mixed $value): bool { if (($GLOBALS['__refuse'] ?? '-') === strstr($name, ':', true)) { return false; } $GLOBALS['__options'][$name] = $value; return true; }
function delete_option(string $name): bool { unset($GLOBALS['__options'][$name]); return true; }
function add_rewrite_rule(string $rule, string $to, string $where): void {}
function flush_rewrite_rules(bool $hard): void {}
$__transients = [];
function get_transient(string $name): mixed { return $GLOBALS['__transients'][$name] ?? false; }
function set_transient(string $name, mixed $value): bool { $GLOBALS['__transients'][$name] = $value; return true; }
$__uploads = sys_get_temp_dir() . '/qsd-connections-' . bin2hex(random_bytes(6));
function wp_get_upload_dir(): array { return ['basedir' => $GLOBALS['__uploads']]; }
function wp_mkdir_p(string $path): bool { return is_dir($path) || mkdir($path, 0777, true); }
function get_userdata(int $id): object|false { return $id === 7 ? (object) ['display_name' => 'Ana'] : false; }
$__routes = [];
function register_rest_route(string $space, string $path, array $options): void { $GLOBALS['__routes'][$options['methods'] . ' ' . $path] = $options['permission_callback']; }
$__actions = [];
function add_action(string $name, callable $callback, int $priority = 10): void { $GLOBALS['__actions'][$name][] = $callback; }
function get_theme_support(string $name): mixed { return $name === 'qsd-website-header' ? [['/theme/index.php']] : false; }
$__toolbar = false;
function is_admin_bar_showing(): bool { return $GLOBALS['__toolbar']; }
// Only what the front page needs of WordPress.
class WP_Query
{
    public function __call(string $name, array $arguments): bool { return in_array($name, ['is_front_page', 'is_home'], true); }
    public function get_queried_object(): ?object { return null; }
    public function get_queried_object_id(): int { return 0; }
}

require_once __DIR__ . '/support-studio-records.php';
require_once __DIR__ . '/autoload.php';

use QSD\Platform\Modules\StudioHost\Connections\Capability;
use QSD\Platform\Modules\StudioHost\Connections\Connections;
use QSD\Platform\Modules\StudioHost\Connections\ConnectionStore;
use QSD\Platform\Modules\StudioHost\Http\StudioConnectionController;
use QSD\Platform\Modules\StudioHost\Http\StudioRecordController;
use QSD\Platform\Modules\StudioHost\StudioRecordStore;
use QSD\Platform\Modules\StudioHost\Website\WebsiteCache;
use QSD\Platform\Modules\StudioHost\Website\WebsiteFiles;
use QSD\Platform\Modules\StudioHost\Website\WebsitePage;
use QSD\Platform\Modules\StudioHost\Website\WebsiteRelease;
use QSD\Platform\Modules\StudioHost\Website\WebsiteScripts;
use QSD\Platform\Modules\StudioHost\Website\WebsiteVersion;

const ROW = ConnectionStore::PREFIX . 'scroll';

$failures = [];
$log = $__uploads . '.log';
ini_set('error_log', $log);
$logged = static function () use ($log): string {
    $text = is_file($log) ? (string) file_get_contents($log) : '';
    file_put_contents($log, '');
    return $text;
};

$wpdb = new StudioWpdb();
$store = new StudioRecordStore();
$cleared = 0;
$cache = new WebsiteCache(static function () use (&$cleared): void { $cleared++; });
$sri = static fn(string $contents): string => 'sha384-' . base64_encode(hash('sha384', $contents, true));
$served = [];
$asked = [];
$release = new WebsiteRelease(new WebsiteFiles(), $store, static function (array $urls) use (&$served, &$asked): array {
    array_push($asked, ...$urls);
    return array_combine($urls, array_map(static fn(string $url): ?string => $served[basename($url)] ?? null, $urls));
}, $cache);
$with = static fn(array $known = Capability::KNOWN): Connections => new Connections($release, new ConnectionStore(), $cache, $known);
$connections = $with();
$routes = new StudioConnectionController($connections);
$records = new StudioRecordController($store, $cache, $connections);
$page = new WebsitePage($store, new WebsiteFiles(), $release, static fn(): bool => true, connections: $connections);

$website = ['contract' => 'wex-website@1', 'parts' => ['wex-website-part@1'], 'foundations' => ['wex-website-foundation@1'], 'styles' => ['assets/wex-website-b2.css'],
    'devices' => ['desktop' => '(width > 1024px)', 'tablet' => '(767px < width <= 1024px)', 'mobile' => '(width <= 767px)']];
const SCRIPT = 'assets/wex-website-scroll-_a1.js';
/** What a release has: with `$scripts` as website.json names them, and `$more` files. */
$files = static fn(?array $scripts = [SCRIPT], array $more = [SCRIPT => 'moves()']): array => [
    'website.json' => json_encode($scripts === null ? $website : [...$website, 'scripts' => $scripts]), 'assets/wex-website-b2.css' => '[data-wex-part]{color:red}', ...$more,
];
$follow = static function (string $id, array $files, array $changed = []) use ($release, $sri, &$served, &$asked): void {
    [$served, $asked, $GLOBALS['__transients']] = [[], [], []];
    foreach ([...$files, ...$changed] as $path => $text) {
        $served[basename($path)] = $text;
    }
    $release->follow(['releaseId' => $id, 'files' => array_map($sri, $files)], static fn(string $path): string => "https://wex.test/{$id}/{$path}");
};
$using = static fn(): ?string => $release->current()['releaseId'] ?? null;
$list = static fn(?StudioConnectionController $of = null): array => ($of ?? $routes)->list()->data['connections'];
$status = static fn(?StudioConnectionController $of = null): string => $list($of)[0]['status'];
$decide = static fn(string $decision, ?string $offer = null, ?StudioConnectionController $of = null): WP_REST_Response =>
    ($of ?? $routes)->decide(new WP_REST_Request(['id' => 'scroll'], (string) json_encode(['decision' => $decision, 'offer' => $offer ?? $list($of)[0]['offer']])));
$fixtures = json_decode((string) file_get_contents(__DIR__ . '/../app/cli/website-version-fixtures.json'));
$needing = array_values(array_filter($fixtures->parts, static fn(object $case): bool => str_contains($case->version, 'data-wex-scroll-stay')));
$publish = static function (object $case) use ($records): WP_REST_Response {
    return $records->publishTemplate(new WP_REST_Request(['id' => json_decode($case->record)->id], (string) json_encode(['record' => $case->record, 'version' => $case->version])));
};
$show = static fn(): string => $page->answer('page', '')['body'];
$js = static fn(string $id): array => $page->answer('release', $id . '/' . SCRIPT);
/** The options row that holds a script. */
$row_of = static fn(string $contents): string => WebsiteScripts::PREFIX . hash('sha256', WebsiteScripts::digest($contents));
$rows_of_scripts = static fn(): array => array_filter(array_keys($GLOBALS['__options']), static fn(string $name): bool => str_starts_with($name, WebsiteScripts::PREFIX));
/** Every file a web server could serve by itself that is not CSS or a font. */
$public = static function (): array {
    $found = [];
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($GLOBALS['__uploads'], FilesystemIterator::SKIP_DOTS)) as $file) {
        if (!in_array($file->getExtension(), ['css', 'woff2'], true)) {
            $found[] = (string) $file;
        }
    }
    return $found;
};
$__user = 7;
$__admin = true;

echo "which parts need the script\n";
$needs = array_map(static fn(object $case): bool => WebsiteVersion::needsScript(json_decode($case->version, false, 300)), $fixtures->parts);
check($needs === [...array_fill(0, 8, false), true, true, true], 'WEX\'s three cases of a Header that stays on screen do, and no other', $needs);
$menu = json_decode('{"root":{"tag":"div","attributes":{"data-wex-part":true},"children":["x",{"tag":"div","attributes":{"data-wex-full":true},"children":[]}]}}');
check(WebsiteVersion::needsScript($menu), 'and a full screen menu alone does');

echo "\nthe script in the copy of a release\n";
check($list()[0]['status'] === 'unavailable' && str_contains($list()[0]['reason'], 'no copy'), 'without a release there is nothing to approve');
$follow('rel-0', $files(null, []));
check($using() === 'rel-0' && $release->namesScript() === false && $status() === 'unavailable', 'a release from before scripts is used as before, and has none');
$follow('rel-0', $files(null, []));
check($asked === [], 'and is not asked again');
$follow('rel-1', $files());
check($using() === 'rel-1' && $release->script() === SCRIPT && in_array('https://wex.test/rel-1/' . SCRIPT, $asked, true), 'a release with the script brings it along', $logged());
check($status() === 'ask' && $js('rel-1')['status'] === 404 && $connections->script() === null, 'a copied script is not used or served before it is approved');
foreach ([
    'a wrong digest' => [$files(), [SCRIPT => 'tampered()']], 'a script that does not arrive' => [$files(), [SCRIPT => null]],
    'one outside the manifest' => [$files([SCRIPT], []), []], 'an empty one' => [$files(more: [SCRIPT => '']), []],
    'one that is too large' => [$files(more: [SCRIPT => str_repeat('x', 262145)]), []], 'one that is no text' => [$files(more: [SCRIPT => "\xff\xfe"]), []],
    'a list that is no list' => [$files(['a' => SCRIPT]), []], 'a name that is no text' => [$files([1]), []],
] as $label => [$has, $changed]) {
    $follow('rel-2', $has, $changed);
    check($using() === 'rel-1' && $release->script() === SCRIPT && str_contains($logged(), 'rel-2'), "{$label}: the copy in use stays with its script, and it is logged");
}
$__refuse = rtrim(WebsiteScripts::PREFIX, ':');
$follow('rel-2', $files(more: [SCRIPT => 'moves(2)']));
$__refuse = '-';
check($using() === 'rel-1' && $release->script() === SCRIPT && str_contains($logged(), 'could not be stored'), 'nor is a release used whose script could not be stored');
check($public() === [] && isset($__options[$row_of('moves()')]), 'the script is not among the files a web server can serve', $public());

echo "\nscripts an earlier QSD left in the public files\n";
$assets = "{$__uploads}/qsd-website/releases/rel-1/assets";
$leave = static function () use ($assets): void { file_put_contents("{$assets}/" . basename(SCRIPT), 'moves()'); file_put_contents("{$assets}/.0123456789abcdef", 'mov'); };
$leave();
unset($__options['qsd_website_scripts_moved']);
$cleared = 0;
$page->registerRoutes();
check($public() === [] && is_file("{$assets}/wex-website-b2.css") && $cleared === 1, 'are gone with the first request, and its CSS stays', $public());
$leave();
$page->registerRoutes();
check($public() !== [], 'later requests do not look again');
$follow('rel-1', $files());
check($public() === [] && $asked === [] && $release->script() === SCRIPT, 'but each opening of the Studio does, as after a rollback of QSD');
$leave();
unset($__options['qsd_website_scripts_moved']);
chmod($assets, 0555);
$page->registerRoutes();
check($public() !== [] && !isset($__options['qsd_website_scripts_moved']) && str_contains($logged(), 'could not be removed'), 'what cannot be removed is logged');
chmod($assets, 0777);
$page->registerRoutes();
check($public() === [], 'and tried again');

echo "\ncompleting a copy made before QSD kept scripts\n";
$old = json_decode($__options[WebsiteRelease::OPTION], true);
unset($old['kept'], $old['unknown']);
$__options[WebsiteRelease::OPTION] = json_encode($old);
unset($__options[$row_of('moves()')]);
check($using() === 'rel-1' && $status() === 'unavailable', 'it is still in use, and has no script');
$follow('rel-1', $files(), [SCRIPT => 'tampered()']);
check($using() === 'rel-1' && $rows_of_scripts() === [] && str_contains($logged(), 'rel-1'), 'a failed repair changes nothing');
$cleared = 0;
$follow('rel-1', $files());
check($release->script() === SCRIPT && isset($__options[$row_of('moves()')]) && $public() === [] && $cleared === 1 && $release->current()['earlier'] === ['rel-0'], 'the next one adds the script, and nothing else changes');
check($asked === ['https://wex.test/rel-1/website.json', 'https://wex.test/rel-1/' . SCRIPT], 'fetching only that', $asked);
$follow('rel-1', $files());
check($asked === [], 'once');

echo "\nwho may see and decide\n";
$routes->registerRoutes();
$signed = new WP_REST_Request([], '', ['X-WP-Nonce' => 'good-nonce']);
$may = [];
foreach ([[false, false], [true, false], [true, true]] as [$__can, $__admin]) {
    $may[] = [$__routes['GET /studio/connections']($signed), $__routes['PUT /studio/connections/(?P<id>[a-z]+)']($signed)];
}
check($may === [[false, false], [true, false], [true, true]] && count($__routes) === 2, 'a manager sees them, and only an administrator decides', $may);
check(!$__routes['PUT /studio/connections/(?P<id>[a-z]+)'](new WP_REST_Request([], '', ['X-WP-Nonce' => 'other'])) && !$__routes['GET /studio/connections'](new WP_REST_Request()), 'never without a good nonce');
$__admin = false;
check($routes->list()->data['mayDecide'] === false, 'and is told so');
$__admin = true;

echo "\nthe shape WEX's own screen reads\n";
$one = $list()[0];
check(array_keys($routes->list()->data) === ['mayDecide', 'connections'] && array_keys($one) === ['id', 'name', 'about', 'status', 'reason', 'decision', 'offer'], 'has every field and no other', array_keys($one));
check(array_keys($one['about']) === ['provider', 'purpose', 'resources', 'runs', 'permissions', 'ifApproved', 'ifDeclined']
    && array_filter($one['about'], static fn(string $text): bool => trim($text) !== '' && mb_strlen($text) <= 2000) === $one['about'] && str_contains($one['about']['ifDeclined'], 'stop at any time'), 'every part is there, in words of at most 2,000 characters');
check(Capability::KNOWN['scroll']['terms'] === 2 && $one['offer'] === hash('sha256', json_encode(['https://qsd.test/', 'scroll', 'wex-website@1/scroll', 2, 0])), 'the names of the parts changed no terms and no offer');

echo "\nnot approved\n";
$wpdb->rows = [];
$left = static fn(): array => array_diff_key($wpdb->rows, [ROW => 1]);
foreach ($needing as $case) {
    $answer = $publish($case);
    check($answer->status === 409 && $left() === [] && str_contains($answer->data['message'], 'Connections'), "the server refuses to publish “{$case->name}”, whatever the browser believes", $answer);
}
check($records->saveTemplate(new WP_REST_Request(['id' => json_decode($needing[0]->record)->id], $needing[0]->record))->status === 200, 'it can be saved');
check($publish($fixtures->parts[0])->status === 200, 'and what needs no script is published as before');
$offer = $list()[0]['offer'];
$cleared = 0;
check($decide('declined')->status === 200 && $status() === 'declined' && $connections->script() === null && $cleared === 1, 'Not now is kept, so it does not ask again');
check($decide('approved', $offer)->status === 409 && $status() === 'declined', 'an approval sent again from before that is refused');

echo "\napproving\n";
$wpdb->rows = [];
foreach (['{}', '{"decision":"yes","offer":"x"}', '{"decision":"approved"}', '{"decision":"approved","offer":1}', '{"decision":"approved","offer":"x","terms":9}', '[]', ''] as $body) {
    check($routes->decide(new WP_REST_Request(['id' => 'scroll'], $body))->status === 400 && $wpdb->rows === [], 'refuses ' . ($body === '' ? 'an empty body' : $body));
}
check($routes->decide(new WP_REST_Request(['id' => 'other'], '{"decision":"approved","offer":"x"}'))->status === 404 && $decide('approved', 'x')->status === 409 && $wpdb->rows === [], 'nor a capability it does not know, nor an offer it did not make');
$offer = $list()[0]['offer'];
$cleared = 0;
$answer = $decide('approved');
$row = json_decode($wpdb->rows[ROW], true);
check($answer->status === 200 && $answer->data['connections'][0]['status'] === 'active' && $cleared === 1, 'an administrator\'s approval takes effect at once and clears the pages');
check(array_diff_key($row, ['at' => 1]) === ['revision' => 1, 'site' => 'https://qsd.test/', 'decision' => 'approved', 'contract' => 'wex-website@1/scroll', 'terms' => 2, 'release' => 'rel-1', 'by' => 7, 'earlier' => []]
    && strtotime($row['at']) > time() - 60, 'who, when, on which website and for what are recorded', $row);
check($answer->data['connections'][0]['decision']['by'] === 'Ana', 'and shown by name');
$before = $wpdb->rows;
check($decide('approved', $offer)->status === 200 && $decide('approved')->status === 200 && $wpdb->rows === $before && $cleared === 1, 'the same answer sent again is one decision');
$__user = 8;
check($decide('approved', $offer)->status === 409 && $wpdb->rows === $before, 'but not from another user');
$__user = 7;

echo "\nin use\n";
WebsitePage::turn('header', true);
$tag = '<script src="/qsd-website/release/rel-1/' . SCRIPT . '" defer></script>';
$parts = $wpdb->rows;
foreach ($needing as $case) {
    $wpdb->rows = $parts;
    $id = json_decode($case->record)->id;
    check($publish($case)->status === 200 && $store->published(StudioRecordStore::TEMPLATE_PREFIX . $id) === ['record' => $case->record, 'version' => $case->version], "“{$case->name}” is published, both byte for byte");
    $body = $show();
    check(str_contains($body, $case->html) && substr_count($body, '<script') === 1 && substr_count($body, $tag) === 1, 'and the test page has it with the script, once');
}
WebsitePage::turn('footer', true);
$csp = $page->answer('page', '')['headers']['Content-Security-Policy'];
check(str_contains($csp, "; script-src 'self'; ") && !str_contains($csp, 'unsafe'), 'the page\'s security header allows this site\'s scripts only', $csp);
check(substr_count($show(), 'data-wex-website-footer') === 1 && substr_count($show(), '<p>Line ') > 60, 'the page marks its footer and is long enough to scroll');
$answer = $js('rel-1');
check($answer === ['status' => 200, 'headers' => ['Content-Type' => 'text/javascript; charset=utf-8', 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store'], 'body' => 'moves()'], 'the script is served from here with its type, and nobody may keep it', $answer);
check($page->answer('release', 'rel-1/assets/wex-website-b2.css')['headers']['Cache-Control'] === 'public, max-age=31536000, immutable', 'CSS still is for good');
foreach (['rel-1/assets/other.js', 'rel-1/assets/../' . SCRIPT, 'rel-9/' . SCRIPT, 'rel-1/' . SCRIPT . "\n", 'rel-0/' . SCRIPT] as $name) {
    check($page->answer('release', $name)['status'] === 404, 'no script for ' . json_encode($name));
}

echo "\nthe website's own pages\n";
$own = new QSD\Platform\Modules\StudioHost\Website\WebsiteSite(
    new QSD\Platform\Modules\StudioHost\Website\WebsiteParts($store, new WebsiteFiles(), $release, connections: $connections), isStaging: static fn(): bool => true
);
$wpdb->rows['qsd_studio_conditions:' . StudioRecordStore::TEMPLATE_PREFIX . $id] = json_encode(['revision' => 1, 'saved' => '2026-12-31T00:00:00.000000Z',
    'record' => ['schema' => 'wex-template-conditions@1', 'template' => $id, 'conditions' => [['use' => 'include', 'where' => 'site']]]]);
$visit = static function (string $file = '/theme/index.php') use ($own): string {
    [$GLOBALS['__actions'], $GLOBALS['wp_query']] = [[], new WP_Query()];
    $own->connect($file);
    ob_start();
    foreach (['wp_head', 'qsd_website_header'] as $place) {
        foreach ($GLOBALS['__actions'][$place] ?? [] as $callback) {
            $callback();
        }
    }
    return (string) ob_get_clean();
};
$logged();
$body = $visit();
check(substr_count($body, $tag) === 1 && substr_count($body, '<script') === 1 && strpos($body, $tag) > strrpos($body, '<link'), 'a page that shows the Header loads the script once, after the styles', [$logged(), substr($body, 0, 400)]);
check($visit('/theme/page.php') === '' && $visit('/plugins/qsd-platform/app/modules/studio-host/templates/studio-document.php') === '', 'a page that shows none, the Studio and the Station load nothing');
$__toolbar = true;
$bar = ':root{--wex-website-top:var(--wp-admin--admin-bar--height)}@media (max-width:600px){:root{--wex-website-top:0px}}';
check(str_contains($visit(), '/qsd-website/css/' . hash('sha256', $bar) . '.css'), 'under WordPress\'s toolbar it is told how high that is');
$__toolbar = false;
check(!str_contains($visit(), hash('sha256', $bar)), 'and nothing without one');

echo "\nlater releases\n";
$before = $wpdb->rows;
$follow('rel-2', $files(more: [SCRIPT => 'moves(2)']));
check($using() === 'rel-2' && $status() === 'active' && $wpdb->rows === $before, 'one that keeps to the contract goes on without asking', $logged());
check($js('rel-2')['body'] === 'moves(2)' && $js('rel-1')['body'] === 'moves()', 'a page already open still gets the earlier script');
$follow('rel-3', $files(null, []));
check($using() === 'rel-2' && $status() === 'active' && str_contains($logged(), 'no script for a stored template'), 'one without the script is not used while a published template needs it');
$follow('rel-3', $files([SCRIPT, 'assets/wex-website-pay-x.js'], [SCRIPT => 'moves(3)', 'assets/wex-website-pay-x.js' => 'pay()']));
$unknown = $list()[1] ?? [];
check($using() === 'rel-3' && $status() === 'active' && !in_array('https://wex.test/rel-3/assets/wex-website-pay-x.js', $asked, true), 'something QSD does not know is not even fetched, and the rest goes on', $asked);
check([$unknown['id'], $unknown['status'], $unknown['offer'], $unknown['about']] === [null, 'unavailable', null, null] && str_contains($unknown['reason'], 'QSD has to be updated'), 'it is shown with the reason and cannot be approved', $unknown);
check($page->answer('release', 'rel-3/assets/wex-website-pay-x.js')['status'] === 404 && substr_count($show(), '<script') === 1, 'nor served or loaded');
foreach (range(4, 9) as $n) {
    $follow("rel-{$n}", $files());
}
check(count($release->current()['kept']) === 5 && $js('rel-9')['status'] === 200 && $js('rel-1')['status'] === 404, 'scripts of the last five releases are kept');
check(count($rows_of_scripts()) === 1 && $public() === [], 'the others are removed, and what several releases share is kept once', $rows_of_scripts());
$two = $files([SCRIPT, 'assets/wex-website-scroll-b.js'], [SCRIPT => 'a()', 'assets/wex-website-scroll-b.js' => 'b()']);
$follow('rel-10', $two);
check($using() === 'rel-9', 'of two that look alike none is taken');

echo "\nmore than was approved\n";
$more = Capability::KNOWN;
$more['scroll']['terms'] = 3;
$asks = new StudioConnectionController($with($more));
check($status($asks) === 'ask' && $with($more)->script() === null && $status() === 'active', 'an approval is not for wider terms: it is asked again, and not used until then');
check($with($more)->scriptFile('rel-9', SCRIPT) === null && $with($more)->scriptFile('rel-8', SCRIPT) === null, 'nor is any script served under them, of this or an earlier release');
check($decide('approved', $list()[0]['offer'], $asks)->status === 409, 'nor can what was shown for the old terms approve the new');
$other = Capability::KNOWN;
$other['scroll']['contract'] = 'wex-website@2/scroll';
check($status(new StudioConnectionController($with($other))) === 'ask', 'nor for another contract');

echo "\nanother website\n";
$offer = $list()[0]['offer'];
$__home = 'https://live.test';
check($status() === 'ask' && $connections->script() === null && $js('rel-9')['status'] === 404, 'a copied database brings no approval along');
check($decide('declined', $offer)->status === 409, 'and an offer made by one website is none on the other');
$__home = 'https://qsd.test';
check($status() === 'active', 'the approval stands where it was given');

echo "\nwhen something is wrong\n";
$rows = $wpdb->rows;
$kept = $row_of('moves()');
$still = static fn(): bool => str_contains($show(), $needing[2]->html) && !str_contains($show(), '<script');
$__options[$kept] = base64_encode('tampered()');
check($status() === 'waiting' && $still() && $js('rel-9')['status'] === 404, 'a changed script is not used or served: the Header shows and stands still');
check($publish($needing[0])->status === 409 && $wpdb->rows === $rows, 'and nothing that needs it is published');
$loses = static function (string $when) use ($follow, $files, $using, $logged, $wpdb): void {
    $rows = $wpdb->rows;
    foreach (['names no script' => $files([], []), 'is from before scripts' => $files(null, []), 'has one QSD does not know' => $files(['assets/x.js'], ['assets/x.js' => 'x()'])] as $label => $has) {
        $logged();
        $follow('rel-11', $has);
        check($using() === 'rel-9' && $wpdb->rows === $rows && str_contains($logged(), 'no script for a stored template'), "{$when}: a release that {$label} is not taken while a stored template needs one");
    }
};
$loses('with a changed script');
$follow('rel-9', $files());
check($status() === 'active' && $js('rel-9')['body'] === 'moves()', 'opening the Studio puts it right, and the approval still stands');
unset($__options[$kept]);
check($status() === 'waiting' && $still(), 'the same without the script');
$loses('without the script');
$follow('rel-9', $files());
foreach (['damaged' => '{}', 'not JSON' => 'x', 'without a revision' => json_encode([...$row, 'revision' => 0])] as $label => $damaged) {
    $wpdb->rows[ROW] = $damaged;
    $logged();
    check($still() && str_contains($logged(), 'damaged') && $routes->list()->status === 500 && $decide('approved', 'x')->status === 500 && $wpdb->rows[ROW] === $damaged, "an approval that is {$label} counts as none and is not overwritten");
}
$wpdb->rows = $rows;
$wpdb->failReads = true;
check($connections->script() === null && $routes->list()->status === 500, 'a database that does not answer is no approval');
$wpdb->failReads = false;

echo "\ntwo at once\n";
$offer = $list()[0]['offer'];
$inner = null;
$wpdb->duringWrite = static function () use ($decide, $offer, &$inner): void { $GLOBALS['__user'] = 9; $inner = $decide('declined', $offer); $GLOBALS['__user'] = 7; };
$outer = $decide('declined', $offer);
check($inner->status === 200 && $outer->status === 409 && json_decode($wpdb->rows[ROW])->by === 9, 'one is stored and the other is told to look again', [$inner->status, $outer->status]);

echo "\nstopping\n";
check($status() === 'declined' && $still() && $js('rel-9')['status'] === 404, 'the script is gone from every page, and the published Header stays');
check($js('rel-9')['headers']['Cache-Control'] === 'no-store' && $public() === [], 'its address answers nothing that may be kept, and there is no other address');
$loses('after stopping');
check(array_diff_key($wpdb->rows, [ROW => 1]) === array_diff_key($rows, [ROW => 1]), 'no template, version or condition changed');
$wpdb->failWrites = true;
check($decide('approved')->status === 500 && $status() === 'declined', 'a decision that is not stored is reported');
$wpdb->failWrites = false;
check($decide('approved')->status === 200 && substr_count($show(), '<script') === 1, 'approving again is all it takes to bring it back');
check(array_column(json_decode($wpdb->rows[ROW], true)['earlier'], 'decision') === ['approved', 'declined'], 'and the earlier decisions are kept');

// Clean up.
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($__uploads, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST) as $entry) {
    $entry->isDir() ? rmdir((string) $entry) : unlink((string) $entry);
}
rmdir($__uploads);
unlink($log);

if ($failures !== []) {
    fwrite(STDERR, "\n" . count($failures) . " check(s) failed.\n");
    exit(1);
}
echo "\nConnection checks passed.\n";
