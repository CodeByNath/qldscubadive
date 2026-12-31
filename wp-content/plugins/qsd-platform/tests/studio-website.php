<?php

declare(strict_types=1);

// Website delivery (WEX ADR 0051): WEX's shared cases, a Publish that stores a
// record and its website version together or not at all, QSD's checked copy of a
// release's CSS and fonts, the staging test page, and clearing its cache.

function wp_json_encode(mixed $value): string { return (string) json_encode($value); }
$__options = [];
function get_option(string $name, mixed $default = false): mixed { return $GLOBALS['__options'][$name] ?? $default; }
function update_option(string $name, mixed $value): bool { $GLOBALS['__options'][$name] = $value; return true; }
function delete_option(string $name): bool { unset($GLOBALS['__options'][$name]); return true; }
$__transients = [];
function get_transient(string $name): mixed { return $GLOBALS['__transients'][$name] ?? false; }
function set_transient(string $name, mixed $value): bool { $GLOBALS['__transients'][$name] = $value; return true; }
$__uploads = sys_get_temp_dir() . '/qsd-website-' . bin2hex(random_bytes(6));
function wp_get_upload_dir(): array { return ['basedir' => $GLOBALS['__uploads']]; }
function wp_mkdir_p(string $path): bool { return is_dir($path) || mkdir($path, 0777, true); }

require_once __DIR__ . '/support-studio-records.php';
require_once __DIR__ . '/autoload.php';

use QSD\Platform\Modules\StudioHost\Http\StudioRecordController;
use QSD\Platform\Modules\StudioHost\Http\StudioWebsiteController;
use QSD\Platform\Modules\StudioHost\StudioManifestVerifier;
use QSD\Platform\Modules\StudioHost\StudioRecordStore;
use QSD\Platform\Modules\StudioHost\Website\WebsiteCache;
use QSD\Platform\Modules\StudioHost\Website\WebsiteFiles;
use QSD\Platform\Modules\StudioHost\Website\WebsitePage;
use QSD\Platform\Modules\StudioHost\Website\WebsiteRelease;
use QSD\Platform\Modules\StudioHost\Website\WebsiteVersion;

const HEADER  = 'qsd_studio_template:header';
const PROFILE = 'qsd_studio_foundation_profile';
const VERSION = 'qsd_studio_website:';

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
$cleared = [];
$cacheWorks = true;
$cache = new WebsiteCache(static function () use (&$cleared, &$cacheWorks): void {
    global $wpdb;
    $cleared[] = $wpdb->locked;
    if (!$cacheWorks) {
        throw new RuntimeException('no answer');
    }
});
$controller = new StudioRecordController($store, $cache);
$fixtures = json_decode((string) file_get_contents(__DIR__ . '/../app/cli/website-version-fixtures.json'));
$pair = static fn(string $record, string $version): string => (string) json_encode(['record' => $record, 'version' => $version], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
$publish = static fn(string $body, string $id = 'header'): WP_REST_Response => $controller->publishTemplate(new WP_REST_Request(['id' => $id], $body));
$publishProfile = static fn(string $body): WP_REST_Response => $controller->publishProfile(new WP_REST_Request([], $body));
$one = $fixtures->parts[0];
// Another version of the same template: its record with one more space.
$record2 = $one->record . ' ';
$version2 = str_replace(WebsiteVersion::digest($one->record), WebsiteVersion::digest($record2), $one->version);

echo "WEX's shared cases\n";
$contract = require __DIR__ . '/../app/cli/studio-website-contract.php';
check($contract['cases'] === 101 && $contract['failed'] === [], 'all 101 give the stated result, HTML and CSS byte for byte', $contract);

echo "\npublishing a record with its version\n";
$count = 0;
// Those that need WEX's script are published only once it is approved: `studio-connections.php`.
$plain = array_filter($fixtures->parts, static fn(object $case): bool => !str_contains($case->version, 'data-wex-scroll-stay') && !str_contains($case->version, 'data-wex-full'));
foreach ($plain as $case) {
    $wpdb->rows = [];
    $id = json_decode($case->record)->id;
    $status = $publish($pair($case->record, $case->version), $id)->status;
    $stored = $store->published(StudioRecordStore::TEMPLATE_PREFIX . $id);
    $count += (int) ($status === 200 && $stored === ['record' => $case->record, 'version' => $case->version]);
}
check(count($plain) === 8 && $count === 8, 'every accepted part is stored with its record, both byte for byte', $count);
$count = 0;
foreach ($fixtures->foundations as $case) {
    $wpdb->rows = [];
    $count += (int) ($publishProfile($pair($case->record, $case->version))->status === 200 && $store->published(PROFILE) === ['record' => $case->record, 'version' => $case->version]);
}
check($count === count($fixtures->foundations), 'and every accepted Foundation');
$wpdb->rows = [];
$publish($pair($one->record, $one->version));
$publishProfile($pair($fixtures->foundations[0]->record, $fixtures->foundations[0]->version));
$before = $wpdb->rows;
$cleared = [];
$wrong = [];
foreach ($fixtures->refused as $case) {
    $status = $case->kind === 'foundation' ? $publishProfile($pair($case->record, $case->version))->status : $publish($pair($case->record, $case->version), json_decode($case->record)->id)->status;
    if ($status !== 400 || $wpdb->rows !== $before) {
        $wrong[] = $case->name ?? $case->kind;
    }
}
check($wrong === [] && $cleared === [], 'each refused one is refused over a stored pair, which stays as it was', $wrong);
check($publish($pair($one->record, $one->version), 'footer')->status === 400 && $wpdb->rows === $before, 'a pair for another template than the address says is refused');
foreach ([
    'three fields' => json_encode(['record' => $one->record, 'version' => $one->version, 'x' => 1]),
    'a version that is not a text' => json_encode(['record' => $one->record, 'version' => json_decode($one->version)]),
    'a body over the limit' => str_pad($pair($one->record, $one->version), 2 * (262144 + 1048576) + 65),
] as $label => $body) {
    check($publish($body)->status === 400 && $wpdb->rows === $before, "refuses {$label}");
}
check($controller->saveTemplate(new WP_REST_Request(['id' => 'header'], $pair($one->record, $one->version)))->status === 400, 'Save takes no version');

echo "\nwhat a Publish gives, by what is stored\n";
foreach ($fixtures->writes as $case) {
    foreach (['template', 'Foundation'] as $kind) {
        [$record, $version, $send, $key] = $kind === 'template'
            ? [$one->record, $one->version, $publish, HEADER]
            : [$fixtures->foundations[0]->record, $fixtures->foundations[0]->version, $publishProfile, PROFILE];
        $wpdb->rows = [];
        if ($case->stored !== 'nothing') {
            $send($case->stored === 'record only' ? $record : $pair($record, $version));
        }
        $before = $wpdb->rows;
        $status = $send($case->incoming === 'record only' ? $record : $pair($record, $version))->status;
        $right = $case->accepted
            ? $status === 200 && $store->published($key) === ['record' => $record, 'version' => $case->incoming === 'record only' ? null : $version]
            : $status === 409 && $wpdb->rows === $before;
        check($right, "{$kind}: {$case->incoming} over {$case->stored} is " . ($case->accepted ? 'accepted' : 'refused with 409, nothing changed'), $status);
    }
}

echo "\nboth or neither\n";
$wpdb->rows = [];
$publish($pair($record2, $version2));
$publish($pair($one->record, $one->version));
check($publish($pair($one->record, $one->version))->status === 200, 'publishing the same pair again is accepted');
$publish($pair($record2, $version2));
$publish($pair($one->record, $one->version));
$before = $wpdb->rows;
// One Publish updates three rows: the version, the recovery copy, the record. Fail at each.
foreach (['the version', 'the recovery copy', 'the record'] as $earlier => $label) {
    $writes = 0;
    $watch = static function () use (&$watch, &$writes, $earlier, $wpdb): void {
        if (++$writes === $earlier) {
            $wpdb->failOn = 'UPDATE';
        } else {
            $wpdb->duringWrite = $watch;
        }
    };
    if ($earlier === 0) {
        $wpdb->failOn = 'UPDATE';
    } else {
        $wpdb->duringWrite = $watch;
    }
    $status = $publish($pair($record2, $version2))->status;
    $failed = $wpdb->failOn === '' && $writes === $earlier;
    [$wpdb->failOn, $wpdb->duringWrite] = ['', null];
    check($failed && $status === 500 && $wpdb->rows === $before && !$wpdb->locked, "a failure writing {$label} leaves the earlier pair and recovery", [$status, $writes]);
}
$wpdb->failOn = 'COMMIT';
check($publish($pair($record2, $version2))->status === 500 && $wpdb->rows === $before, 'a failed commit leaves the earlier pair and is reported');
$inner = null;
$wpdb->duringWrite = static function () use ($publish, $pair, $one, &$inner): void {
    $inner = $publish($pair($one->record, $one->version));
};
check($publish($pair($record2, $version2))->status === 200 && $inner->status === 500, 'of two at once, one waits or is refused');
check($store->published(HEADER) === ['record' => $record2, 'version' => $version2], 'and one whole pair is left');
$kept = json_decode($wpdb->rows['qsd_studio_prev:' . HEADER], true);
check($kept['published'] === $one->record && $kept['version'] === $one->version, 'recovery keeps the earlier record with its version');

echo "\nputting an earlier record back by hand\n";
$envelope = json_decode($wpdb->rows[HEADER], true);
$wpdb->rows[HEADER] = json_encode([...$envelope, 'published' => $one->record]);
check($store->published(HEADER) === ['record' => $one->record, 'version' => null], 'alone it leaves the slot with no version, never the wrong one');
$publish($one->record);
check(!isset($wpdb->rows[VERSION . HEADER]), 'and publishing without a version then clears the old one away');
$wpdb->rows[VERSION . HEADER] = json_encode(['version' => $one->version]);
check($store->published(HEADER)['version'] === $one->version, 'put back together they are a pair again');

echo "\nremoving\n";
$controller->saveTemplate(new WP_REST_Request(['id' => 'header'], $one->record));
$before = $wpdb->rows;
$wpdb->failOn = 'DELETE';
check($controller->removeTemplate(new WP_REST_Request(['id' => 'header']))->status === 500 && $wpdb->rows === $before, 'a delete that fails halfway keeps record and version');
check($controller->removeTemplate(new WP_REST_Request(['id' => 'header']))->status === 200 && array_keys($wpdb->rows) === [HEADER], 'a delete removes saved, published, version, recovery and what is known of it together', array_keys($wpdb->rows));
check($store->published(HEADER) === ['record' => null, 'version' => null], 'and nothing is published');

echo "\nthe copy of a release\n";
$sri = static fn(string $contents): string => 'sha384-' . base64_encode(hash('sha384', $contents, true));
$website = ['contract' => 'wex-website@1', 'parts' => ['wex-website-part@1'], 'foundations' => ['wex-website-foundation@1'],
    'styles' => ['assets/wex-website-fonts-a1.css', 'assets/wex-website-b2.css'],
    'devices' => ['desktop' => '(width > 1024px)', 'tablet' => '(767px < width <= 1024px)', 'mobile' => '(width <= 767px)']];
$contents = [
    'website.json' => json_encode($website, JSON_PRETTY_PRINT) . "\n",
    'assets/wex-website-fonts-a1.css' => '@font-face{src:url(./plex-400.woff2) format("woff2"),url("plex-400.woff") format("woff")}',
    'assets/wex-website-b2.css' => '[data-wex-part]{color:red}',
    'assets/plex-400.woff2' => 'font two', 'assets/plex-400.woff' => 'font one', 'assets/studio.js' => 'studio', 'assets/unused.woff' => 'unused',
];
$make = static fn(string $id, array $contents): array => ['releaseId' => $id, 'files' => array_map($sri, $contents)];
$served = [];
$asked = [];
$release = new WebsiteRelease(new WebsiteFiles(), $store, static function (array $urls) use (&$served, &$asked): array {
    array_push($asked, ...$urls);
    return array_combine($urls, array_map(static fn(string $url): ?string => $served[basename($url)] ?? null, $urls));
}, $cache);
$follow = static function (string $id, array $contents, array $changed = []) use ($release, $make, &$served, &$asked): void {
    $served = [];
    foreach ([...$contents, ...$changed] as $path => $text) {
        $served[basename($path)] = $text;
    }
    $asked = [];
    $GLOBALS['__transients'] = [];
    $release->follow($make($id, $contents), static fn(string $path): string => "https://wex.test/{$id}/{$path}");
};
$using = static fn(): ?string => $release->current()['releaseId'] ?? null;

$manifest = json_encode(['contract' => 'wex-studio-host@1', 'entry' => 'assets/studio.js', 'styles' => [], 'releaseId' => 'rel-1', 'files' => array_map($sri, $contents)]);
$verify = static fn(string $manifest): ?array => StudioManifestVerifier::verify(static fn(): array => ['status' => 200, 'body' => $manifest], 'https://wex.test/rel-1/manifest.json', $sri($manifest), 'wex-studio-host@1', 'rel-1');
check(isset($verify($manifest)['files']['website.json']), 'the release loader accepts a release with more files than the Studio\'s own');
check($verify(json_encode(['contract' => 'wex-studio-host@1', 'entry' => 'assets/studio.js', 'styles' => [], 'releaseId' => 'rel-1', 'files' => ['assets/studio.js' => $sri('studio')]])) !== null, 'and one without website.json');
$follow('rel-0', ['assets/studio.js' => 'studio']);
check($using() === null && $asked === [], 'a release without website.json changes nothing and fetches nothing');
$cleared = [];
$follow('rel-1', $contents);
check($using() === 'rel-1' && $cleared === [false], 'a release with one is taken over, which clears the website', $logged());
check(count($asked) === 5 && !in_array('https://wex.test/rel-1/assets/unused.woff', $asked, true), 'fetching only what the website needs', $asked);
$follow('rel-1', $contents);
check($asked === [], 'once');
foreach ([
    'a wrong digest' => [$contents, ['assets/plex-400.woff2' => 'tampered']],
    'a missing file' => [$contents, ['assets/wex-website-b2.css' => null]],
    'a wrong website.json' => [$contents, ['website.json' => '{}']],
    'another website contract' => [[...$contents, 'website.json' => json_encode([...$website, 'contract' => 'wex-website@2'])], []],
    'a query that closes its rule' => [[...$contents, 'website.json' => json_encode([...$website, 'devices' => [...$website['devices'], 'mobile' => '(width) { } *']])], []],
    'a style sheet outside the manifest' => [[...$contents, 'website.json' => json_encode([...$website, 'styles' => ['assets/other.css']])], []],
    'a style sheet that loads another address' => [[...$contents, 'assets/wex-website-b2.css' => 'a{background:url(https://x.test/a.png)}'], []],
    'a style sheet that imports' => [[...$contents, 'assets/wex-website-b2.css' => '@import "x.css";'], []],
] as $label => [$files, $changed]) {
    $follow('rel-2', $files, $changed);
    check($using() === 'rel-1' && !is_dir("{$__uploads}/qsd-website/releases/rel-2") && str_contains($logged(), 'rel-2'), "{$label}: the copy in use stays, and it is logged");
}
$publish($pair($one->record, $one->version));
$follow('rel-2', [...$contents, 'website.json' => json_encode([...$website, 'parts' => ['wex-website-part@2']])]);
check($using() === 'rel-1' && str_contains($logged(), 'cannot draw'), 'a release that cannot draw what is stored is not used');
$follow('rel-3', $contents);
$follow('rel-1', $contents);
check($using() === 'rel-3', 'the website moves on, and does not go back with the Studio');
check($release->matches(['releaseId' => 'rel-3']) && !$release->matches(['releaseId' => 'rel-1']), 'only the Studio of the same release may publish for the website, so not one that was rolled back');
$follow('rel-4', $contents, ['assets/plex-400.woff2' => 'tampered']);
check(!$release->matches(['releaseId' => 'rel-4']) && $release->matches(['releaseId' => 'rel-3']), 'nor one whose copy failed');
$logged();
[$uploads, $__uploads] = [$__uploads, ''];
check(!$release->matches(['releaseId' => 'rel-3']) && str_contains($logged(), 'could not be read'), 'and nothing matches when the copy cannot be read');
$__uploads = $uploads;

echo "\nthe page\n";
$isStaging = true;
$page = new WebsitePage($store, new WebsiteFiles(), $release, static function () use (&$isStaging): bool { return $isStaging; });
$show = static fn(): array => $page->answer('page', '');
$logged();
$off = $show();
check($off['status'] === 200 && !str_contains($off['body'], 'data-wex-part') && !str_contains($off['body'], '<link') && $logged() === '', 'the slot is off by default, and the page shows what it had');
$states = new StudioWebsiteController($store, $release, $cache);
$cleared = [];
check($states->turn(new WP_REST_Request(['slot' => 'header'], '{"on":"yes"}'))->status === 400, 'the switch takes only true or false');
$state = $states->turn(new WP_REST_Request(['slot' => 'header'], '{"on":true}'))->data;
check($state['templates'] === [['id' => 'header', 'contract' => 'wex-website-part@1']] && $state['foundation'] === null && $state['page']['header'] === true && $state['release'] === 'rel-3', 'the state names the published version', $state);
check($cleared === [false], 'turning it clears the whole website', $cleared);
$on = $show();
check(str_contains($on['body'], "<body>\n{$one->html}\n<main>"), 'the published header is on the page exactly as WEX writes it');
preg_match_all('/href="([^"]+)">/', substr($on['body'], 0, (int) strpos($on['body'], '</head>')), $links);
$css = static fn(string $text): string => '/qsd-website/css/' . hash('sha256', $text) . '.css';
check($links[1] === ['/qsd-website/release/rel-3/assets/wex-website-fonts-a1.css', '/qsd-website/release/rel-3/assets/wex-website-b2.css', $css($one->css)], 'with the release\'s styles, then its own, all from this site', $links[1]);
$foundation = $fixtures->foundations[0];
$publishProfile($pair($foundation->record, $foundation->version));
check(str_contains($show()['body'], $css($foundation->css) . "\">\n<link rel=\"stylesheet\" href=\"" . $css($one->css)), 'the Foundation\'s CSS comes between them once it is published');
check($show()['headers']['Content-Security-Policy'] === "default-src 'none'; style-src 'self'; font-src 'self'; img-src https://example.test; base-uri 'none'; form-action 'none'; frame-ancestors 'none'", 'the security header allows this site and the picture\'s host only', $show()['headers']);
check(!preg_match('/<script|<style| style=/', $show()['body']), 'nothing inline is on the page');
$file = $page->answer('css', hash('sha256', $one->css) . '.css');
check($file['body'] === $one->css && $file['headers'] === ['Content-Type' => 'text/css; charset=utf-8', 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'public, max-age=31536000, immutable'], 'the CSS is served with its type, for good', $file['headers']);
$font = $page->answer('release', 'rel-3/assets/plex-400.woff2');
check($font['body'] === 'font two' && $font['headers']['Content-Type'] === 'font/woff2' && $page->answer('release', 'rel-3/assets/plex-400.woff')['headers']['Content-Type'] === 'font/woff', 'and the fonts');
check($page->answer('release', 'rel-1/assets/plex-400.woff2')['status'] === 200, 'an earlier release\'s files stay for pages already open');
foreach (['../../../secret.css', 'rel-3/../rel-3/assets/plex-400.woff2', 'rel-3/website.json', 'rel-3/assets/.x.css', "rel-3/assets/plex-400.woff2\n", '.x/a.css'] as $path) {
    check($page->answer('release', $path)['status'] === 404, 'no file for ' . json_encode($path));
}
file_put_contents("{$__uploads}/qsd-website/css/" . hash('sha256', $one->css) . '.css', 'changed');
check($page->answer('css', hash('sha256', $one->css) . '.css')['status'] === 404, 'CSS that is not what its address says is not served');

echo "\nonly what is published, and nothing broken\n";
$controller->saveTemplate(new WP_REST_Request(['id' => 'header'], $record2));
check(str_contains($show()['body'], $one->html), 'saving does not change the page');
$rows = $wpdb->rows;
foreach ([
    'a version damaged in the database' => static function () use ($wpdb, $one): void { $wpdb->rows[VERSION . HEADER] = json_encode(['version' => str_replace('"nav"', '"script"', $one->version)]); },
    'a version of another record' => static function () use ($wpdb, $version2): void { $wpdb->rows[VERSION . HEADER] = json_encode(['version' => $version2]); },
    'a damaged record' => static function () use ($wpdb): void { $wpdb->rows[HEADER] = '{}'; },
    'a database that does not answer' => static function () use ($wpdb): void { $wpdb->failReads = true; },
    'a record without a version' => static function () use ($wpdb): void { unset($wpdb->rows[VERSION . HEADER]); },
] as $label => $break) {
    $logged();
    $break();
    check($show() === $off && str_contains($logged(), '/website-test/ shows no published header'), "{$label}: the page shows what it had before, and it is logged");
    [$wpdb->rows, $wpdb->failReads] = [$rows, false];
}
$wpdb->rows[VERSION . PROFILE] = '{}';
check(str_contains($show()['body'], $one->html) && !str_contains($show()['body'], $css($foundation->css)), 'without a Foundation version its CSS is left out and the header still shows');
$wpdb->rows = $rows;
$controller->removeTemplate(new WP_REST_Request(['id' => 'header']));
check($show() === $off, 'removing the template brings back what was there');
$wpdb->rows = $rows;
$states->turn(new WP_REST_Request(['slot' => 'header'], '{"on":false}'));
check($show() === $off && $wpdb->rows === $rows, 'turning the slot off does too, and changes no record');
$isStaging = false;
check($show()['status'] === 404 && $page->answer('release', 'rel-3/assets/plex-400.woff2')['status'] === 404, 'outside staging the page and its files do not exist');
$odd = json_decode('{"tag":"div","children":["x",{"tag":"img","attributes":{"src":"https://a.test;script-src/x"},"children":[]},{"tag":"img","attributes":{"src":"https://B.test:8443/x"},"children":[]}]}');
check(QSD\Platform\Modules\StudioHost\Website\WebsiteWriter::pictureHosts($odd) === ['b.test:8443'], 'a picture\'s address cannot add to the security header');

echo "\nclearing the cache\n";
$cleared = [];
$controller->saveTemplate(new WP_REST_Request(['id' => 'header'], $one->record));
check($cleared === [], 'Save clears nothing');
$publish($pair($one->record, $one->version));
$publishProfile($pair($foundation->record, $foundation->version));
$controller->removeTemplate(new WP_REST_Request(['id' => 'header']));
check($cleared === array_fill(0, 3, false), 'each Publish and removal clears the website once its write has ended', $cleared);
$logged();
$cacheWorks = false;
$__scheduled = [];
check($publish($pair($one->record, $one->version))->status === 200, 'a Publish counts even when clearing fails');
check(preg_match('~the pages were not cleared \(attempt 1\): no answer~', $logged()) === 1 && $__scheduled === [[WebsiteCache::RETRY, [2]]], 'it is logged with the reason, and tried again', $__scheduled);
$__scheduled = [];
$cache->clear(5);
check($__scheduled === [], 'but not for ever');
$logged();
(new WebsiteCache())->clear();
check($__scheduled === [] && $logged() === '', 'without SiteGround\'s plugin there is nothing to clear');
// From here on the plugin is there: its real function, which takes an address or none.
$purges = [];
$answer = null;
if (!function_exists('sg_cachepress_purge_cache')) {
    function sg_cachepress_purge_cache(string|false $url = false): ?bool { $GLOBALS['purges'][] = func_get_args(); return $GLOBALS['answer']; }
}
foreach ([true, null] as $answer) {
    (new WebsiteCache())->clear();
}
check($purges === [[], []] && $__scheduled === [] && $logged() === '', 'with it the whole site is cleared, by giving no address; its cache being off is no failure', $purges);
$answer = false;
(new WebsiteCache())->clear();
check(str_contains($logged(), 'the page cache refused') && $__scheduled === [[WebsiteCache::RETRY, [2]]], 'and its refusal is logged and tried again', $__scheduled);
$answer = null;

echo "\naccess\n";
$routes = [];
function register_rest_route(string $space, string $path, array $options): void { $GLOBALS['routes'][$options['methods'] . ' ' . $path] = $options['permission_callback']; }
$states->registerRoutes();
$controller->registerRoutes();
$signed = new WP_REST_Request([], '', ['X-WP-Nonce' => 'good-nonce']);
$open = [];
foreach ($routes as $name => $permission) {
    $__can = false;
    $withoutCapability = $permission($signed);
    $__can = true;
    if ($withoutCapability || $permission(new WP_REST_Request()) || !$permission($signed)) {
        $open[] = $name;
    }
}
check(count($routes) === 11 && $open === [], 'every route needs the capability and the nonce', $open ?: array_keys($routes));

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
echo "\nWebsite delivery checks passed.\n";
