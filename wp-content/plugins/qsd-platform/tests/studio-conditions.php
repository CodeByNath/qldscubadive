<?php

declare(strict_types=1);

// Display Conditions (WEX ADR 0053): storage beside the template and deletion
// with it, what the Studio is told of each template, the places of the website
// and their search, which template the test page shows, and clearing its cache.

// A small website for the places: posts, pages, a picture, a trip type and QSD Services.
class WP_Post
{
    public function __construct(public int $ID, public string $post_type, public string $post_title, public int $post_parent = 0, public string $post_status = 'publish', public int $post_author = 5) {}
}
class WP_Term
{
    public function __construct(public int $term_id, public string $taxonomy, public string $name, public int $parent = 0) {}
}
class WP_User
{
    public function __construct(public int $ID, public string $display_name) {}
}

function wp_json_encode(mixed $value): string { return (string) json_encode($value); }
$__options = [];
function get_option(string $name, mixed $default = false): mixed { return $GLOBALS['__options'][$name] ?? $default; }
function update_option(string $name, mixed $value): bool { $GLOBALS['__options'][$name] = $value; return true; }
function delete_option(string $name): bool { unset($GLOBALS['__options'][$name]); return true; }
function get_transient(string $name): mixed { return false; }
function set_transient(string $name, mixed $value): bool { return true; }
$__uploads = sys_get_temp_dir() . '/qsd-conditions-' . bin2hex(random_bytes(6));
function wp_get_upload_dir(): array { return ['basedir' => $GLOBALS['__uploads']]; }
function wp_mkdir_p(string $path): bool { return is_dir($path) || mkdir($path, 0777, true); }
function add_filter(string $name, mixed $callback): void { $GLOBALS['__filters'][$name] = $callback; }
function remove_filter(string $name, mixed $callback): void { unset($GLOBALS['__filters'][$name]); }
function esc_html(string $text): string { return htmlspecialchars($text, ENT_QUOTES); }
function sanitize_text_field(string $text): string { return trim($text); }
function wp_strip_all_tags(string $text): string { return trim(strip_tags($text)); }

$__posts = $__terms = $__users = $__postTerms = $__meta = $__termMeta = $__asked = $__filters = [];
$__types = [];
function get_post(int $id): ?WP_Post { return $GLOBALS['__posts'][$id] ?? null; }
function is_post_publicly_viewable(WP_Post $post): bool { return in_array($post->post_status, ['publish', 'inherit'], true); }
function get_posts(array $query): array
{
    $GLOBALS['__asked'] = $query + ['filters' => array_keys($GLOBALS['__filters'])];
    $found = array_filter($GLOBALS['__posts'], static fn(WP_Post $post): bool => $post->post_type === $query['post_type']
        && in_array($post->post_status, $query['post_status'], true) && stripos($post->post_title, $query['s']) !== false);
    return array_slice(array_values($found), 0, $query['numberposts']);
}
function get_term(int $id, string $taxonomy): ?WP_Term { $term = $GLOBALS['__terms'][$id] ?? null; return $term?->taxonomy === $taxonomy ? $term : null; }
function get_terms(array $query): array
{
    return array_values(array_filter($GLOBALS['__terms'], static fn(WP_Term $term): bool => $term->taxonomy === $query['taxonomy'] && stripos($term->name, $query['name__like']) !== false));
}
function get_the_terms(WP_Post $post, string $taxonomy): array|false
{
    $terms = array_filter(array_map(static fn(int $id): ?WP_Term => get_term($id, $taxonomy), $GLOBALS['__postTerms'][$post->ID] ?? []));
    return $terms === [] ? false : array_values($terms);
}
function get_ancestors(int $id, string $taxonomy, string $type): array
{
    $above = [];
    while ($id = $GLOBALS['__terms'][$id]->parent) {
        $above[] = $id;
    }
    return $above;
}
function get_post_ancestors(WP_Post $post): array
{
    $above = [];
    while ($post = get_post($post->post_parent)) {
        $above[] = $post->ID;
    }
    return $above;
}
function get_userdata(int $id): WP_User|false { return $GLOBALS['__users'][$id] ?? false; }
function get_users(array $query): array
{
    return array_values(array_filter($GLOBALS['__users'], static fn(WP_User $user): bool => in_array((string) $user->ID, $query['include'], true)
        && stripos($user->display_name, trim($query['search'], '*')) !== false));
}
function get_post_meta(int $id, string $key, bool $single): mixed { return $GLOBALS['__meta'][$id][$key] ?? ''; }
function get_term_meta(int $id, string $key, bool $single): mixed { return $GLOBALS['__termMeta'][$id][$key] ?? ''; }
function get_post_types(array $query): array { return array_combine(array_keys($GLOBALS['__types']), array_keys($GLOBALS['__types'])); }
function get_post_type_object(string $type): ?object { return $GLOBALS['__types'][$type] ?? null; }
function is_post_type_viewable(mixed $type): bool { return $type !== 'qsd_service' && isset($GLOBALS['__types'][$type]); }
function get_object_taxonomies(string $type, string $output): array { return $GLOBALS['__types'][$type]->taxonomies; }
function is_taxonomy_viewable(mixed $taxonomy): bool { return is_object($taxonomy) || $taxonomy !== 'qsd_service_category'; }
$__actions = [];
function add_action(string $name, callable $callback, int $priority = 10): void { $GLOBALS['__actions'][$name][] = [$callback, $priority]; }
$__support = ['qsd-website-header' => [['/site/themes/shell/index.php']]];
function get_theme_support(string $feature): mixed { return $GLOBALS['__support'][$feature] ?? false; }
class WP_Post_Type
{
    public function __construct(public string $name) {}
}
/** What WordPress is answering with: the sorts it says yes to, and the one it is about. */
class WP_Query
{
    public function __construct(private array $is, private mixed $one = null) {}
    public function __call(string $name, array $arguments): bool { return in_array(substr($name, 3), $this->is, true); }
    public function get_queried_object(): mixed { return $this->one; }
}
$routes = [];
function register_rest_route(string $space, string $path, array $options): void { $GLOBALS['routes'][$options['methods'] . ' ' . $path] = $options['permission_callback']; }

require_once __DIR__ . '/support-studio-records.php';
require_once __DIR__ . '/autoload.php';

use QSD\Platform\Modules\StudioHost\Http\StudioConditionsController;
use QSD\Platform\Modules\StudioHost\Http\StudioRecordController;
use QSD\Platform\Modules\StudioHost\Http\StudioWebsiteController;
use QSD\Platform\Modules\StudioHost\StudioRecordStore;
use QSD\Platform\Modules\StudioHost\StudioStagingPointer;
use QSD\Platform\Modules\StudioHost\Website\WebsiteCache;
use QSD\Platform\Modules\StudioHost\Website\WebsiteFiles;
use QSD\Platform\Modules\StudioHost\Website\WebsitePage;
use QSD\Platform\Modules\StudioHost\Website\WebsiteParts;
use QSD\Platform\Modules\StudioHost\Website\WebsitePlaces;
use QSD\Platform\Modules\StudioHost\Website\WebsiteRelease;
use QSD\Platform\Modules\StudioHost\Website\WebsiteSettings;
use QSD\Platform\Modules\StudioHost\Website\WebsiteSite;
use QSD\Platform\Modules\StudioHost\Website\WebsiteVersion;

const PLACES = 'qsd_studio_conditions:qsd_studio_template:';
const ABOUT  = 'qsd_studio_about:qsd_studio_template:';

$failures = [];
$log = $__uploads . '.log';
ini_set('error_log', $log);

$wpdb = new class extends StudioWpdb {
    public string $posts = 'wp_posts';
    /** Who has made something, by type. */
    public function get_col(array $query): array
    {
        return array_values(array_unique(array_map(static fn(WP_Post $post): string => (string) $post->post_author,
            array_filter($GLOBALS['__posts'], static fn(WP_Post $post): bool => in_array($post->post_type, $query[1], true)))));
    }
};
$store = new StudioRecordStore();
$cleared = [];
$cache = new WebsiteCache(static function () use (&$cleared, $wpdb): void { $cleared[] = $wpdb->locked; });
$records = new StudioRecordController($store, $cache);
$conditions = new StudioConditionsController($store, $cache);

$template = static fn(string $id, string $kind = 'header'): string =>
    '{"schema":"wex-template-configuration@2","id":"' . $id . '","kind":"' . $kind . '","roots":[{"id":"el-abcdefghijklmnop","type":"div","settings":{},"children":[]}]}';
$save = static fn(string $id, string $kind = 'header'): WP_REST_Response => $records->saveTemplate(new WP_REST_Request(['id' => $id], $template($id, $kind)));
$publish = static function (string $id, string $kind = 'header') use ($records, $template): WP_REST_Response {
    $record  = $template($id, $kind);
    $version = json_encode(['schema' => 'wex-website-part@1', 'template' => $id, 'record' => WebsiteVersion::digest($record),
        'root' => ['tag' => 'div', 'attributes' => ['data-wex-part' => true], 'children' => ["This is {$id}"]], 'values' => []]);
    return $records->publishTemplate(new WP_REST_Request(['id' => $id], json_encode(['record' => $record, 'version' => $version])));
};
$include = static fn(array $place): array => ['use' => 'include', ...$place];
$exclude = static fn(array $place): array => ['use' => 'exclude', ...$place];
$site = ['where' => 'site'];
$page = static fn(string $id): array => ['where' => 'singular', 'type' => 'page', 'item' => ['id' => $id, 'name' => 'Dive sites']];
$record = static fn(string $id, array ...$conditions): array => ['schema' => 'wex-template-conditions@1', 'template' => $id, 'conditions' => $conditions];
$put = static fn(string $id, mixed $body): WP_REST_Response => $conditions->save(new WP_REST_Request(['id' => $id], is_string($body) ? $body : json_encode($body)));

echo "WEX's cases\n";
$contract = require __DIR__ . '/../app/cli/website-conditions-contract.php';
check($contract['cases'] === 104 && $contract['failed'] === [], 'every row of the contract\'s table and the whole order of exactness', $contract);

echo "\nstoring\n";
$save('header');
$save('footer', 'footer');
$save('box', 'section');
$cleared = [];
$first = $record('header', $include($site), $exclude($page('42')), $exclude(['where' => 'archive', 'type' => 'search']));
$answer = $put('header', $first);
check($answer->status === 200 && $answer->data === ['persisted' => true, 'revision' => 1], 'a record is stored', $answer);
check($cleared === [false], 'and the page is cleared once the write has ended', $cleared);
check(json_encode($conditions->list()->data) === json_encode([$first]), 'the list returns it with exactly its fields', $conditions->list()->data);
check($put('header', $record('header'))->data['revision'] === 2 && json_encode($conditions->list()->data) === json_encode([$record('header')]), 'none at all may be stored, and replaces the ones before');
$odd = $record('footer', $include(['where' => 'singular', 'type' => 'post_x-y', 'item' => ['id' => str_repeat('🤿', 60), 'name' => "Récif \"a\" / <b> 🤿"]]));
check($put('footer', $odd)->status === 200 && json_encode($conditions->list()->data) === json_encode([$odd, $record('header')]), 'names in any script come back as they were');
check(!preg_match('/[^\x20-\x7e]/', $wpdb->rows[PLACES . 'footer']), 'and are stored so that any table keeps them');

echo "\nrefusing\n";
$put('header', $first);
$many = static fn(int $count): array => $record('header', ...array_map(static fn(int $id): array => ['use' => 'include', ...$page((string) $id)], range(1, $count)));
$before = $wpdb->rows;
$cleared = [];
$bad = static fn(array $change): array => [...$first, ...$change];
$wrong = [];
foreach ([
    'no JSON' => '{', 'a list' => '[]', 'nothing' => '', 'another schema' => $bad(['schema' => 'wex-template-conditions@2']), 'another field' => $bad(['x' => 1]),
    'another template than the address' => $bad(['template' => 'footer']), 'conditions as an object' => $bad(['conditions' => ['a' => $include($site)]]),
    'no conditions field' => array_diff_key($first, ['conditions' => 1]), 'fifty-one' => $many(51),
    'another use' => $record('header', ['use' => 'maybe', ...$site]), 'no use' => $record('header', $site), 'another where' => $record('header', $include(['where' => 'feed', 'type' => 'post'])),
    'the site with a type' => $record('header', $include([...$site, 'type' => 'page'])), 'the site with an item' => $record('header', $include([...$site, 'item' => ['id' => '1', 'name' => 'x']])),
    'no type' => $record('header', $include(['where' => 'singular'])), 'a type with a capital' => $record('header', $include(['where' => 'singular', 'type' => 'Page'])),
    'a type with a new line' => $record('header', $include(['where' => 'singular', 'type' => "page\n"])), 'a type that is too long' => $record('header', $include(['where' => 'singular', 'type' => str_repeat('a', 121)])),
    'a type ending in a mark' => $record('header', $include(['where' => 'singular', 'type' => 'page-'])),
    'an item that is null' => $record('header', $include(['where' => 'singular', 'type' => 'page', 'item' => null])),
    'an id that is a number' => $record('header', $include(['where' => 'singular', 'type' => 'page', 'item' => ['id' => 42, 'name' => 'x']])),
    'an empty id' => $record('header', $include($page(''))), 'an id that is too long' => $record('header', $include($page(str_repeat('1', 121)))),
    'no name' => $record('header', $include(['where' => 'singular', 'type' => 'page', 'item' => ['id' => '42']])),
    'an empty name' => $record('header', $include(['where' => 'singular', 'type' => 'page', 'item' => ['id' => '42', 'name' => '']])),
    'a name that is too long' => $record('header', $include(['where' => 'singular', 'type' => 'page', 'item' => ['id' => '42', 'name' => str_repeat('🤿', 151)]])),
    'another field of an item' => $record('header', $include(['where' => 'singular', 'type' => 'page', 'item' => ['id' => '42', 'name' => 'x', 'url' => 'x']])),
    'the site twice' => $record('header', $include($site), $exclude($site)),
    'one page twice, under two names' => $record('header', $include($page('42')), $exclude(['where' => 'singular', 'type' => 'page', 'item' => ['id' => '42', 'name' => 'Other']])),
    'too many bytes' => str_pad(json_encode($first), 262145),
] as $label => $body) {
    if ($put('header', $body)->status !== 400 || $wpdb->rows !== $before) {
        $wrong[] = $label;
    }
}
check($wrong === [], 'each sort of wrong record is refused with 400 and nothing changes', $wrong);
check($put('unknown', $record('unknown', $include($site)))->status === 409 && $put('box', $record('box', $include($site)))->status === 409 && $wpdb->rows === $before, 'so is a template that is not stored, and one that is no Header or Footer');
check($put('Header', $first)->status === 400 && $cleared === [], 'no refusal clears a page');
check($put('header', $many(50))->status === 200, 'fifty are accepted');
$put('header', $first);

echo "\nboth or neither\n";
$before = $wpdb->rows;
foreach (['UPDATE', 'COMMIT'] as $statement) {
    $wpdb->failOn = $statement;
    check($put('header', $record('header'))->status === 500 && $wpdb->rows === $before && !$wpdb->locked, "a failed {$statement} leaves the earlier record");
}
$inner = null;
$wpdb->duringWrite = static function () use ($put, $record, &$inner): void { $inner = $put('header', $record('header')); };
check($put('header', $first)->status === 200 && $inner->status === 500 && json_encode($conditions->list()->data[1]) === json_encode($first), 'of two saves at once, one waits or is refused, and one whole record is left');
$before = $wpdb->rows;
$wpdb->rows[PLACES . 'header'] = '{"damaged"';
$rows = $wpdb->rows;
check(count($conditions->list()->data) === 1 && $put('header', $first)->status === 500 && $wpdb->rows === $rows, 'a damaged record is left out of the list and never overwritten');
$wpdb->rows = $before;
$wpdb->failReads = true;
check($conditions->list()->status === 500 && $conditions->overview()->status === 500, 'a database that does not answer is an error, never "nothing stored"');
$wpdb->failReads = false;
$full = $wpdb->rows;
$wpdb->rows[PLACES . 'z'] = str_repeat('x', StudioRecordStore::MAX_PLACES_BYTES);
check($put('footer', [...$many(50), 'template' => 'footer'])->status === 500 && $put('footer', $record('footer'))->status === 200, 'at the storage limit nothing may grow, only shrink');
$wpdb->rows = $full;

echo "\ndeleting the template\n";
$before = $wpdb->rows;
$wpdb->failOn = 'DELETE';
check($records->removeTemplate(new WP_REST_Request(['id' => 'header']))->status === 500 && $wpdb->rows === $before, 'a delete that fails keeps the template and its conditions');
check($records->removeTemplate(new WP_REST_Request(['id' => 'header']))->status === 200 && !isset($wpdb->rows[PLACES . 'header'], $wpdb->rows[ABOUT . 'header']) && count($conditions->list()->data) === 1, 'a delete removes its conditions with it, and no others');
$save('header');
check(count($conditions->list()->data) === 1, 'a new template of the same name starts with none');

echo "\nthe overview\n";
$wpdb->rows = [];
$__users = [7 => new WP_User(7, 'Nath &amp; <b>Co</b>'), 8 => new WP_User(8, '')];
$__user = 7;
$save('header');
$overview = $conditions->overview()->data;
check(array_keys($overview[0]) === ['id', 'published', 'updated', 'author'] && $overview[0]['published'] === false && $overview[0]['author'] === 'Nath & Co', 'a saved template is not published, and names who saved it as plain text', $overview);
check(preg_match('/^\d{4}-\d\d-\d\dT\d\d:\d\d:\d\d[+-]\d\d:\d\d\z/', $overview[0]['updated']) === 1, 'its time has a zone', $overview[0]['updated']);
$__user = 8;
$publish('header');
check(array_keys($conditions->overview()->data[0]) === ['id', 'published', 'updated'] && $conditions->overview()->data[0]['published'] === true, 'a published one is, and an author with no name is left out');
unset($wpdb->rows[ABOUT . 'header']);
check($conditions->overview()->data === [['id' => 'header', 'published' => true]], 'one stored before this was kept says only what is known');
$tricky = str_replace('"kind"', '"name":"\\"published\\":null}","kind"', $template('tricky'));
$records->publishTemplate(new WP_REST_Request(['id' => 'tricky'], $tricky));
check($conditions->overview()->data[1]['published'] === true, 'no text inside a template can make it look unpublished');
$records->removeTemplate(new WP_REST_Request(['id' => 'tricky']));
$records->removeTemplate(new WP_REST_Request(['id' => 'header']));
check($conditions->overview()->data === [], 'a deleted one is not told of');

echo "\nthe places\n";
$__posts = array_column([
    new WP_Post(2, 'page', 'Home'), new WP_Post(3, 'page', 'Dive'), new WP_Post(7, 'page', 'Dive &#8211; Trips', 3), new WP_Post(42, 'page', 'Dive sites', 7), new WP_Post(43, 'page', '', 0),
    new WP_Post(44, 'page', 'Dive secret', 0, 'private'), new WP_Post(45, 'page', 'News'), new WP_Post(10, 'post', 'Whales', 0, 'publish', 6), new WP_Post(11, 'attachment', 'Reef photo', 0, 'inherit'),
    new WP_Post(20, 'trip', 'Wreck trip'), new WP_Post(30, 'qsd_service', 'Open Water'), new WP_Post(31, 'qsd_service', 'Open archived'), new WP_Post(32, 'qsd_service', 'Open pending'),
], null, 'ID');
$__terms = array_column([
    new WP_Term(6, 'category', 'Trips'), new WP_Term(8, 'category', 'Day trips', 6), new WP_Term(9, 'category', 'Reef trips', 8), new WP_Term(15, 'post_tag', 'Night'),
    new WP_Term(50, 'qsd_service_category', 'Courses'), new WP_Term(51, 'qsd_service_category', 'Beginner courses', 50), new WP_Term(60, 'level', 'Deep'),
], null, 'term_id');
$__postTerms = [10 => [9, 15], 20 => [60], 30 => [51]];
$__users = [5 => new WP_User(5, 'Skel'), 6 => new WP_User(6, 'Skipper'), 9 => new WP_User(9, 'Skeleton customer')];
$status = static fn(string $id, string $status): array => ['qsd_platform_id' => $id, 'qsd_service_meta' => ['platform_status' => $status]];
$__meta = [30 => $status('QSDSABCDE', 'active'), 31 => $status('QSDSABCDF', 'archived'), 32 => $status('QSDSABCDG', 'disabled')];
$__termMeta = [50 => ['qsd_platform_id' => 'QSDCABCDE'], 51 => ['qsd_platform_id' => 'QSDCABCDF']];
foreach ([['service', 'QSDSABCDE', 30], ['service', 'QSDSABCDG', 32], ['category', 'QSDCABCDE', 50], ['category', 'QSDCABCDF', 51]] as [$entity, $id, $native]) {
    $__options["qsd_platform_identifier_v1_{$id}"] = ['version' => 1, 'platform_id' => $id, 'entity_type' => $entity, 'native_reference' => $native, 'status' => 'bound', 'reserved_at' => 1, 'bound_at' => 1];
}
$plain = (new WebsitePlaces())->all();
$codes = static fn(array $places): array => array_map(static fn(array $groups): array => array_map(static fn(array $group): array => [$group['title'], implode(' ', array_map(static fn(array $type): string => $type['code'] . ($type['items'] ? '*' : ''), $group['types']))], $groups), $places);
$posts = 'post* post-in-category* post-in-category-child* post-in-tag* post-by-author*';
$last = [null, 'child* any-child* by-author* not-found'];
$service = ['Service', 'service* service-in-category* service-in-category-child* service-by-author*'];
check($codes($plain) === [
    'archive' => [[null, 'all author* date search'], ['Posts archive', 'post category* category-child* category-any-child* tag*']],
    'singular' => [[null, 'all front-page'], ['Post', $posts], ['Page', 'page* page-by-author*'], $service, $last],
], 'a website with posts, pages and QSD\'s Services lists them in the contract\'s order, and no pictures while they have no page', $codes($plain));
$label = static fn(string $singular, string $plural): object => (object) ['singular_name' => $singular, 'name' => $plural];
$level = (object) ['name' => 'level', 'hierarchical' => true, 'labels' => $label('Level', 'Levels')];
$__types = ['trip' => (object) ['has_archive' => true, 'labels' => $label('Trip', 'Trips'), 'taxonomies' => ['level' => $level]],
    'date' => (object) ['has_archive' => true, 'labels' => $label('Date', 'Dates'), 'taxonomies' => []], 'Bad__type' => (object) ['has_archive' => true, 'labels' => $label('Bad', 'Bad'), 'taxonomies' => []],
    'qsd_service' => (object) ['has_archive' => false, 'labels' => $label('Service', 'Services'), 'taxonomies' => []]];
$__options['wp_attachment_pages_enabled'] = '1';
$places = new WebsitePlaces();
$listed = $codes($places->all());
check($listed['archive'][2] === ['Trips archive', 'trip level* level-child* level-any-child*'] && count($listed['archive']) === 3
    && array_slice($listed['singular'], 3) === [['Media', 'media* media-by-author*'], ['Trip', 'trip* trip-in-level* trip-in-level-child* trip-by-author*'], $service, $last],
    'another public content type gets its own group, and one whose code means something else is left out', $listed);
$fields = true;
foreach ([...$places->all()['archive'], ...$places->all()['singular']] as $group) {
    $fields = $fields && array_keys($group) === ['title', 'types'] && $group['types'] !== [];
    foreach ($group['types'] as $type) {
        $fields = $fields && array_keys($type) === ['code', 'name', 'items'] && $type['name'] !== '';
    }
}
check($fields, 'with exactly the contract\'s fields');

echo "\nthe search\n";
$controller = new StudioConditionsController($store, $cache, $places);
$search = static fn(mixed $body): WP_REST_Response => $controller->search(new WP_REST_Request([], json_encode($body)));
$names = static fn(string $type, string $words): array => array_column($search(['type' => $type, 'words' => $words])->data, 'name', 'id');
check($search(['type' => 'page', 'words' => 'dive'])->data[1] === ['id' => '7', 'name' => 'Dive – Trips'], 'a page has its id as a text and its name as plain text', $search(['type' => 'page', 'words' => 'dive'])->data);
check($__asked['search_columns'] === ['post_title'] && $__asked['numberposts'] === 20 && $__asked['filters'] === ['wp_query_search_exclusion_prefix'] && $__filters === [], 'only names are searched, for twenty at most, and a minus sign is no command');
check(QSD\Platform\Modules\StudioHost\Website\WebsiteContent::named([$__posts[43]], static fn($p) => (string) $p->ID, static fn($p) => $p->post_title) === [['id' => '43', 'name' => '(no title) 43']], 'a page with no title has a name to know it by');
$long = QSD\Platform\Modules\StudioHost\Website\WebsiteContent::text(str_repeat('🤿', 400), 300);
check($long === str_repeat('🤿', 150), 'a name is never longer than WEX takes, nor cut through a character');
check($names('post-in-category', 'trips') === $names('category', 'trips') && $names('category-any-child', 'reef') === ['9' => 'Reef trips'] && $names('post-in-tag', 'night') === $names('tag', 'night') && $names('tag', 'night') === ['15' => 'Night'], 'category codes find categories and tag codes tags');
check($names('author', 'ske') === [] && $names('author', 'ski') === ['6' => 'Skipper'] && $names('page-by-author', 'sk') === ['5' => 'Skel'] && $names('by-author', 'sk') === ['5' => 'Skel', '6' => 'Skipper'], 'author codes find only those who made something of that sort, never another user', $names('by-author', 'sk'));
check($names('child', 'dive') === $names('page', 'dive') && $names('trip-in-level', 'deep') === ['60' => 'Deep'], 'child codes find parent pages');
check($names('service', 'open') === ['QSDSABCDE' => 'Open Water', 'QSDSABCDG' => 'Open pending'] && $names('service-in-category', 'courses') === ['QSDCABCDE' => 'Courses', 'QSDCABCDF' => 'Beginner courses'], 'Services and their categories are named by their Platform ID, those in a bin left out', $names('service', 'open'));
check($search(['type' => 'page', 'words' => '  '])->data === [], 'no words find nothing');
$refused = 0;
foreach (['front-page', 'all', 'date', 'tag-child', 'gone'] as $type) {
    $refused += (int) ($search(['type' => $type, 'words' => 'a'])->status === 400);
}
check($refused === 5 && $search(['type' => 'page'])->status === 400 && $search(['type' => 'page', 'words' => 1])->status === 400 && $search(['type' => 'page', 'words' => str_repeat('a', 301)])->status === 400 && $search(['type' => 'page', 'words' => 'a', 'x' => 1])->status === 400, 'a sort with nothing to choose, and a wrong question, are refused');

echo "\nwhat a page is\n";
$is = static function (string $where, string $type, ?string $id = null) use ($places): ?array {
    $address = ['where' => $where, 'type' => $type] + ($id === null ? [] : ['id' => $id]);
    if (!$places->isAddress($address)) {
        return ['no address'];
    }
    $at = $places->at($address);
    return $at === null ? null : array_map(static fn(array $place): string => implode(',', $place[1]), $at);
};
check($is('singular', 'page', '42') === ['singular/all' => '', 'singular/page' => '42', 'singular/child' => '7', 'singular/any-child' => '7,3', 'singular/page-by-author' => '5', 'singular/by-author' => '5'], 'a page under others', $is('singular', 'page', '42'));
check($is('singular', 'post', '10') === ['singular/all' => '', 'singular/post' => '10', 'singular/post-in-category' => '9', 'singular/post-in-category-child' => '8,6', 'singular/post-in-tag' => '15', 'singular/post-by-author' => '6', 'singular/by-author' => '6'], 'a post in a category under others', $is('singular', 'post', '10'));
check($is('archive', 'category', '9') === ['archive/all' => '', 'archive/category' => '9', 'archive/category-child' => '8', 'archive/category-any-child' => '8,6'] && $is('archive', 'category', '6') === ['archive/all' => '', 'archive/category' => '6'], 'a category\'s own list');
check($is('singular', 'service', 'QSDSABCDE') === ['singular/all' => '', 'singular/service' => 'QSDSABCDE', 'singular/service-in-category' => 'QSDCABCDF', 'singular/service-in-category-child' => 'QSDCABCDE', 'singular/service-by-author' => '5', 'singular/by-author' => '5'], 'an active Service', $is('singular', 'service', 'QSDSABCDE'));
check($is('singular', 'service', 'QSDSABCDG') === null && $is('singular', 'service', '30') === null, 'one that is not active is no page, nor is its WordPress number an id');
check($is('singular', 'page', '44') === null && $is('singular', 'page', '99') === null && $is('singular', 'page', '10') === null && $is('archive', 'category', '99') === null && $is('archive', 'author', '99') === null, 'nor one that is private, deleted or of another sort');
check(array_keys($is('singular', 'front-page')) === ['singular/all', 'singular/front-page', 'archive/all', 'archive/post'], 'a front page that lists the posts is that list too', $is('singular', 'front-page'));
[$__options['show_on_front'], $__options['page_on_front'], $__options['page_for_posts']] = ['page', '2', '45'];
check($is('singular', 'front-page') === $is('singular', 'page', '2') && isset($is('singular', 'page', '2')['singular/front-page']) && !isset($is('singular', 'page', '3')['singular/front-page']), 'a page chosen as the front page is both');
check($is('singular', 'page', '45') === ['archive/all' => '', 'archive/post' => ''], 'the page chosen for posts is their list');
foreach ([['archive', 'trip'], ['archive', 'post'], ['archive', 'search'], ['archive', 'date'], ['singular', 'not-found']] as [$where, $type]) {
    check($is($where, $type) === ["{$where}/all" => '', "{$where}/{$type}" => ''], "{$where} {$type}");
}
check([$is('singular', 'child', '7'), $is('singular', 'page'), $is('archive', 'search', '1'), $is('singular', 'all'), $is('site', 'page', '1'), $is('archive', 'page')] === array_fill(0, 6, ['no address']), 'what is no single page is no address');

echo "\nthe test page\n";
$wpdb->rows = [];
unset($__options['show_on_front']);
mkdir("{$__uploads}/qsd-website/releases/rel-1", 0777, true);
$__options[WebsiteRelease::OPTION] = json_encode(['releaseId' => 'rel-1', 'parts' => ['wex-website-part@1'], 'foundations' => [], 'styles' => ['a.css'], 'devices' => ['desktop' => '(width > 1px)', 'tablet' => '(width > 1px)', 'mobile' => '(width > 1px)'], 'earlier' => []]);
$release = new WebsiteRelease(new WebsiteFiles(), $store);
$test = new WebsitePage($store, new WebsiteFiles(), $release, static fn(): bool => true, $places);
$switch = new StudioWebsiteController($store, $release, $cache, $places);
$turn = static fn(string $slot, bool $on): WP_REST_Response => $switch->turn(new WP_REST_Request(['slot' => $slot], json_encode(['on' => $on])));
$stand = static fn(string $where, string $type, ?string $id = null): WP_REST_Response => $switch->standFor(new WP_REST_Request([], json_encode(['where' => $where, 'type' => $type] + ($id === null ? [] : ['id' => $id]))));
$shows = static function () use ($test): array {
    preg_match_all('/This is ([a-z-]+)|(Header|Footer): none shown/', $test->answer('page', '')['body'], $found);
    return array_map(static fn(string $id): ?string => $id === '' ? null : $id, $found[1]);
};
$publish('header');
$publish('other');
$publish('footer', 'footer');
check($shows() === [null, null], 'both slots are off by default');
$turn('header', true);
$state = $turn('footer', true)->data['page'];
check($state['header'] && $state['footer'] && $state['standsFor'] === ['where' => 'singular', 'type' => 'front-page'] && (array) $state['shows'] === ['header' => 'header', 'footer' => null], 'each is turned on by itself, and the page stands for the front page', $state);
check($shows() === ['header', null], 'without conditions the test page shows template header as before, and no footer');
$put('other', $record('other', $include($page('42'))));
$put('footer', $record('footer', $include($site)));
check($shows() === ['header', 'footer'], 'a footer is chosen in the same way');
$cleared = [];
check($stand('singular', 'page', '42')->status === 200 && $shows() === ['other', 'footer'] && count($cleared) === 1, 'the page can stand for another, which clears it, and shows what fits there', $shows());
check(substr_count($test->answer('page', '')['body'], 'rel-1/a.css') === 1, 'the styles both need are linked once');
$put('header', $record('header'));
$stand('singular', 'page', '3');
check($shows() === [null, 'footer'], 'a header with conditions, even none, is no longer shown everywhere');
$put('header', $record('header', $include($site)));
check($shows() === ['header', 'footer'], 'conditions count at once, without another Publish');
$put('other', $record('other', $include($site)));
check($shows() === ['other', 'footer'], 'of two alike the one saved last');
$put('header', $record('header', $include($site)));
check($shows() === ['header', 'footer'], 'whichever that is');
$records->removeTemplate(new WP_REST_Request(['id' => 'header']));
check($shows() === ['other', 'footer'], 'deleting a template gives way to the next');
$save('draft');
$put('draft', $record('draft', $include($page('3'))));
check($shows() === ['other', 'footer'], 'one that is not published is passed over, however exact');
$put('footer', $record('footer', $include($site), $exclude($page('3'))));
check($shows() === ['other', null], 'an exclusion shows what the place had');
$stand('singular', 'page', '42');
$put('footer', $record('footer', $include($page('42')), $include(['where' => 'singular', 'type' => 'all'])));
check($shows() === ['other', 'footer'], 'and is only for its own page');
unset($__posts[42]);
check($shows() === [null, null], 'a deleted page fits nothing');
check($stand('singular', 'child', '7')->status === 400 && $stand('singular', 'page')->status === 400 && $switch->standFor(new WP_REST_Request([], '{"where":"singular","type":"front-page","x":1}'))->status === 400, 'the page cannot stand for what is no page');
$stand('singular', 'front-page');
$version = json_decode($wpdb->rows['qsd_studio_website:qsd_studio_template:other'], true)['version'];
$good = $wpdb->rows;
$publish('third');
$put('third', $record('third', $include($site)));
$put('other', $record('other', $include($site)));
$wpdb->rows['qsd_studio_website:qsd_studio_template:other'] = json_encode(['version' => str_replace('"div"', '"script"', $version)]);
file_put_contents($log, '');
check($shows() === [null, 'footer'] && str_contains((string) file_get_contents($log), 'other'), 'one that fails its check shows what the place had, never another template, and is logged');
$wpdb->rows = $good;
$wpdb->rows[PLACES . 'header'] = 'damaged';
$publish('header');
$put('other', $record('other'));
check($shows() === [null, 'footer'], 'a header whose conditions cannot be read is not shown everywhere');
check(!str_contains($test->answer('page', '')['body'], 'Dive sites'), 'the name of a chosen page is never written into the page');
$turn('header', false);
check(get_option(WebsitePage::SLOTS) === 'footer', 'one slot is turned off without the other');

echo "\nthe website's own pages\n";
$wpdb->rows = [];
$__posts[42] = new WP_Post(42, 'page', 'Dive sites', 7);
$onStaging = true;
$own = new WebsiteSite(new WebsiteParts($store, new WebsiteFiles(), $release, $places), $places, static function () use (&$onStaging): bool { return $onStaging; });
$visit = static function (array $is, mixed $one = null, string $template = '/site/themes/shell/index.php') use ($own, &$__actions): ?string {
    $__actions = [];
    $GLOBALS['wp_query'] = new WP_Query($is, $one);
    if ($own->connect($template) !== $template) {
        return 'another file';
    }
    ob_start();
    foreach (['wp_head', 'wp_body_open', 'qsd_website_header', 'wp_footer'] as $place) {
        foreach ($__actions[$place] ?? [] as [$callback]) {
            $callback();
        }
    }
    $written = (string) ob_get_clean();
    // Styles and header together, each once, or nothing at all.
    return $written === '' ? null : (preg_match('~^(<link rel="stylesheet" href="/qsd-website/[^"]+">\n)+<div data-wex-part>This is ([a-z-]+)</div>\n\z~', $written, $found) === 1 ? $found[2] : $written);
};
$front = ['front_page', 'home'];
$on42 = static fn(): ?string => $visit(['singular', 'page'], $__posts[42]);
$turn('header', true);
$publish('header');
check($visit($front) === null && $test->chosen('header')['id'] === 'header', 'a published header without conditions is on the test page only');
$put('header', $record('header', $include($site)));
foreach ([
    'the front page' => [$front], 'a page' => [['singular'], $__posts[42]], 'a post' => [['singular'], $__posts[10]], 'the list of posts' => [['home']],
    'a category' => [['category', 'archive'], $__terms[9]], 'a tag' => [['tag', 'archive'], $__terms[15]], 'an author' => [['author', 'archive'], $__users[5]], 'a date' => [['date', 'archive']],
    'a search' => [['search']], 'a 404' => [['404']], 'a type\'s list' => [['post_type_archive', 'archive'], new WP_Post_Type('trip')],
] as $label => $request) {
    check($visit(...$request) === 'header', "the entire site has {$label}", $visit(...$request));
}
check($__actions['wp_head'][0][1] === PHP_INT_MAX, 'its styles come after every other');
$publish('dive');
$put('dive', $record('dive', $include($page('42'))));
check([$on42(), $visit($front), $visit(['singular'], $__posts[3])] === ['dive', 'header', 'header'], 'a rule for one page is before the entire site, on that page only');
$put('dive', $record('dive', $include($page('3'))));
check([$on42(), $visit(['singular'], $__posts[3])] === ['header', 'dive'], 'giving it another page takes effect at once');
$put('header', $record('header', $include($site), $exclude($page('42'))));
check($on42() === null && $visit($front) === 'header', 'an excluded page stays as it was');
$put('dive', $record('dive', $include($place = ['where' => 'singular', 'type' => 'not-found'])));
check([$visit(['404']), $visit(['search'])] === ['dive', 'header'], 'a rule for the 404 page is for that page');
$save('draft');
$put('draft', $record('draft', $include($page('42'))));
$publish('foot', 'footer');
$put('foot', $record('foot', $include($page('42'))));
check($on42() === null, 'neither a draft nor a footer is shown as a header');
$put('header', $record('header', $include($site)));
foreach ([
    'a preview' => [['preview', 'singular'], $__posts[42]], 'a private page' => [['singular'], $__posts[44]], 'a type that is no place' => [['singular'], new WP_Post(77, 'hidden', 'x')],
    'the Station' => [$front, null, '/site/plugins/qsd-platform/app/modules/admin-station/templates/station-document.php'],
    'the Studio' => [$front, null, '/site/plugins/qsd-platform/app/modules/studio-host/templates/studio-document.php'],
    'another file of the connected theme' => [$front, null, '/site/themes/shell/page.php'], 'a child theme\'s own file' => [$front, null, '/site/themes/child/index.php'], 'no file' => [$front, null, ''],
] as $label => $request) {
    check($visit(...$request) === null, "{$label} has none");
}
$connected = $__support;
foreach (['a theme that says nothing' => [], 'one that names no file' => ['qsd-website-header' => true], 'one that names another slot' => ['qsd-website-footer' => [['/site/themes/shell/index.php']]]] as $label => $__support) {
    check($visit($front) === null && $__actions === [], "{$label} gets neither HTML nor CSS");
}
$__support = $connected;
check($visit($front) === 'header', 'the connected file has it');

// The theme's own title (`WebsiteSettings`): left out only where a Header is shown.
$hasTitle = static function (?string $settings, mixed ...$request) use ($visit, $wpdb): bool {
    unset($wpdb->rows[WebsiteSettings::OPTION], $GLOBALS['__filters'][WebsiteSettings::TITLE_FILTER]);
    if ($settings !== null) {
        $wpdb->rows[WebsiteSettings::OPTION] = $settings;
    }
    (new ReflectionProperty(WebsiteSettings::class, 'forPage'))->setValue(null, null);
    $visit(...$request);
    return ($GLOBALS['__filters'][WebsiteSettings::TITLE_FILTER] ?? null) !== '__return_false';
};
$off = '{"revision":1,"values":{"page-title":false}}';
check($hasTitle(null, $front) && $hasTitle('{"revision":2,"values":{"page-title":true}}', $front) && $hasTitle('damaged', $front), 'the theme prints its title unless that is switched off');
check(!$hasTitle($off, $front) && !$hasTitle($off, ['404']), 'off: not on a page with the Header');
check($hasTitle($off, $front, null, '/site/themes/shell/page.php') && $hasTitle($off, ['preview', 'singular'], $__posts[42]), 'off: still on a page without one');
$turn('header', false);
check($hasTitle($off, $front), 'and everywhere once the slot is off');
$turn('header', true);
$wpdb->rows['qsd_studio_website:qsd_studio_template:header'] = str_replace('div', 'script', $sound = $wpdb->rows['qsd_studio_website:qsd_studio_template:header']);
check($hasTitle($off, $front), 'also where the published Header cannot be written');
$wpdb->rows['qsd_studio_website:qsd_studio_template:header'] = $sound;
unset($wpdb->rows[WebsiteSettings::OPTION]);
(new ReflectionProperty(WebsiteSettings::class, 'forPage'))->setValue(null, null);
$rows = $wpdb->rows;
$good = $__options[WebsiteRelease::OPTION];
foreach ([
    'a version that fails its check' => static function () use ($wpdb): void { $wpdb->rows['qsd_studio_website:qsd_studio_template:header'] = str_replace('div', 'script', $wpdb->rows['qsd_studio_website:qsd_studio_template:header']); },
    'a database that does not answer' => static function () use ($wpdb): void { $wpdb->failReads = true; },
    'no release' => static function () use (&$__options): void { unset($__options[WebsiteRelease::OPTION]); },
] as $label => $break) {
    file_put_contents($log, '');
    $break();
    check($visit($front) === null && str_contains((string) file_get_contents($log), 'a page shows no published header'), "{$label}: the page stays as it was, and it is logged");
    [$wpdb->rows, $wpdb->failReads, $__options[WebsiteRelease::OPTION]] = [$rows, false, $good];
}
$cleared = [];
$turn('header', false);
check($visit($front) === null && $wpdb->rows === $rows && $cleared === [false], 'turning the slot off brings every page back, clears the website and changes no record');
$turn('header', true);
check($visit($front) === 'header', 'turning it on again needs nothing else');
$onStaging = false;
check($visit($front) === null, 'outside staging no page is touched');
$onStaging = true;
$records->removeTemplate(new WP_REST_Request(['id' => 'header']));
check($visit($front) === null, 'nor once the template is removed');
$turn('header', false);

echo "\nmenus only with their CSS\n";
$pointer = static function (int $sequence, string $release) use (&$__options): StudioStagingPointer {
    $__options['qsd_studio_pointer_state'] = ['sequence' => $sequence, 'releaseId' => $release, 'manifestUrl' => "https://codebynath.github.io/WEXdesigns/studio-releases/{$release}/manifest.json",
        'manifestDigest' => 'sha384-' . str_repeat('A', 64), 'contract' => 'wex-studio-host@1', 'checkedAt' => 1];
    return new StudioStagingPointer(static fn(): array => throw new RuntimeException('nothing is fetched'), static fn(): string => 'staging', static fn(): ?array => null);
};
[$ours, $theirs] = ['wex-studio-v1-' . str_repeat('a', 40), 'wex-studio-v1-' . str_repeat('b', 40)];
mkdir("{$__uploads}/qsd-website/releases/{$ours}");
$__options[WebsiteRelease::OPTION] = json_encode([...json_decode($__options[WebsiteRelease::OPTION], true), 'releaseId' => $ours]);
check($release->drawsMenus($pointer(524, $ours)) && $release->drawsMenus($pointer(530, $ours)), 'from pointer 524 on');
check(!$release->drawsMenus($pointer(523, $ours)) && !$release->drawsMenus($pointer(525, $theirs)), 'not before it, nor while the website has another release than the pointer names');
unset($__options['qsd_studio_pointer_state']);
check(!$release->drawsMenus(new StudioStagingPointer(null, static fn(): string => 'production', static fn(): ?array => null)), 'nor where there is no pointer');

echo "\naccess\n";
$controller->registerRoutes();
$switch->registerRoutes();
$signed = new WP_REST_Request([], '', ['X-WP-Nonce' => 'good-nonce']);
$open = [];
foreach ($routes as $name => $permission) {
    $__can = false;
    $without = $permission($signed);
    $__can = true;
    if ($without || $permission(new WP_REST_Request()) || !$permission($signed)) {
        $open[] = $name;
    }
}
check(count($routes) === 8 && $open === [], 'every route needs the capability and the nonce', $open ?: array_keys($routes));
$tables = array_filter($wpdb->statements, static fn(string $sql): bool => str_contains($sql, 'qsd_studio') || (str_contains($sql, 'FROM') && !str_contains($sql, $wpdb->options) && !str_contains($sql, $wpdb->posts)));
check($tables === [], 'every statement names this site\'s own tables', array_values($tables));

// Clean up.
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($__uploads, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST) as $entry) {
    $entry->isDir() ? rmdir((string) $entry) : unlink((string) $entry);
}
rmdir($__uploads);
if (is_file($log)) {
    unlink($log);
}

if ($failures !== []) {
    fwrite(STDERR, "\n" . count($failures) . " check(s) failed.\n");
    exit(1);
}
echo "\nDisplay Conditions checks passed.\n";
