<?php

declare(strict_types=1);

// Studio website storage: the real validator, store and record controller over
// an in-memory options table. Proves exact round-trips ({} stays {}), separate
// saved/published copies, rising receipts, refusal of bad input, and that no
// failure changes the last good record.

function wp_verify_nonce(string $nonce, string $action): int|false { return $nonce === 'good-nonce' && $action === 'wp_rest' ? 1 : false; }
$__can = true;
function current_user_can(string $cap): bool { global $__can; return $__can && $cap === 'manage_qsd'; }

class WP_REST_Response
{
    public function __construct(public mixed $data, public int $status = 200) {}
}

class WP_REST_Request
{
    public function __construct(private array $url = [], private string $body = '', private array $headers = []) {}
    public function get_url_params(): array { return $this->url; }
    public function get_body(): string { return $this->body; }
    public function get_header(string $name): ?string { return $this->headers[$name] ?? null; }
}

final class StudioWpdb
{
    public string $options = 'wp_options';
    public string $last_error = '';
    /** @var array<string, string> */
    public array $rows = [];
    public bool $failWrites = false;
    public bool $failReads = false;

    public function prepare(string $query, mixed ...$args): array { return [$query, $args]; }
    public function esc_like(string $text): string { return addcslashes($text, '_%\\'); }

    public function get_var(array $query): ?string
    {
        $this->last_error = $this->failReads ? 'gone away' : '';
        return $this->failReads ? null : ($this->rows[$query[1][0]] ?? null);
    }

    public function get_col(array $query): array
    {
        $this->last_error = $this->failReads ? 'gone away' : '';
        if ($this->failReads) {
            return [];
        }
        $prefix = stripcslashes(substr($query[1][0], 0, -1));
        $rows = array_filter($this->rows, static fn(string $name): bool => str_starts_with($name, $prefix), ARRAY_FILTER_USE_KEY);
        ksort($rows);
        return array_values($rows);
    }

    public function query(array $query): int|false
    {
        [$sql, $args] = $query;
        if ($this->failWrites) {
            return false;
        }
        if (str_starts_with($sql, 'INSERT IGNORE')) {
            [$name, $value] = $args;
            if (isset($this->rows[$name])) {
                return 0;
            }
            $this->rows[$name] = $value;
            return 1;
        }
        [$value, $name, $expected] = $args;
        if (($this->rows[$name] ?? null) !== $expected) {
            return 0;
        }
        $this->rows[$name] = $value;
        return 1;
    }
}

require_once __DIR__ . '/autoload.php';

use QSD\Platform\Modules\StudioHost\Http\StudioRecordController;
use QSD\Platform\Modules\StudioHost\StudioRecordStore;
use QSD\Platform\Modules\StudioHost\StudioRecordValidator as Validator;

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

$wpdb = new StudioWpdb();
$controller = new StudioRecordController(new StudioRecordStore());

$div = '{"id":"el-abcdefghijklmnop","type":"div","settings":{},"children":[%s]}';
$text = '{"id":"el-qrstuvwxyz234567","type":"text","content":{"kind":"static","text":"%s"},"link":"/contact","settings":{"all":{"font":"f-1"}},"children":[]}';
$make = static fn(string $id, string $words = 'Book your dive', string $extra = ''): string =>
    '{"schema":"wex-template-configuration@2","id":"' . $id . '","kind":"header"' . $extra . ',"roots":[' . sprintf($div, sprintf($text, $words)) . ']}';
$put = static fn(string $id, string $body): WP_REST_Request => new WP_REST_Request(['id' => $id], $body);
$get = static fn(string $id): WP_REST_Request => new WP_REST_Request(['id' => $id]);
$same = static fn(mixed $value, string $json): bool => json_encode($value) === json_encode(json_decode($json));

echo "1) access\n";
check($controller->authorize(new WP_REST_Request([], '', ['X-WP-Nonce' => 'good-nonce'])), 'capability plus nonce is allowed');
check(!$controller->authorize(new WP_REST_Request()), 'a missing nonce is denied');
check(!$controller->authorize(new WP_REST_Request([], '', ['X-WP-Nonce' => 'other'])), 'a wrong nonce is denied');
$__can = false;
check(!$controller->authorize(new WP_REST_Request([], '', ['X-WP-Nonce' => 'good-nonce'])), 'a user without the capability here (signed out, or another business) is denied');
$__can = true;

echo "\n2) templates\n";
$empty = $controller->loadTemplate($get('header'));
check($empty->status === 200 && $empty->data === ['template' => null, 'published' => null], 'nothing stored loads as two nulls');

$first = $make('header', 'He said \"go\" \\\\ 🤿 <b>not bold</b> a/b');
$receipt = $controller->saveTemplate($put('header', $first));
check($receipt->data === ['persisted' => true, 'revision' => 1], 'save returns exactly persisted and revision', $receipt->data);
$published = $controller->publishTemplate($put('header', $first));
check($published->data === ['persisted' => true, 'revision' => 2], 'publish raises the revision', $published->data);

$loaded = $controller->loadTemplate($get('header'))->data;
check($same($loaded['template'], $first) && $same($loaded['published'], $first), 'both copies come back as sent');
check(str_contains((string) json_encode($loaded['template']), '"settings":{}'), 'an empty object stays an object');
check($loaded['template']->roots[0]->children[0]->content->text === 'He said "go" \\ 🤿 <b>not bold</b> a/b', 'quotes, backslash, emoji and markup are exact');
$envelope = json_decode($wpdb->rows['qsd_studio_template:header'], true);
check($envelope['saved'] === $first, 'the stored payload is the original bytes, metadata outside it');

$later = $make('header', 'Changed');
$controller->saveTemplate($put('header', $later));
$loaded = $controller->loadTemplate($get('header'))->data;
check($same($loaded['template'], $later) && $same($loaded['published'], $first), 'a later save leaves published alone');
check(json_decode($wpdb->rows['qsd_studio_template:header'], true)['previous']['saved'] === $first, 'the replaced version is kept for recovery');

$other = $make('header-el-abcdefghijklmnop', 'Copy', ',"name":"Second header"');
$controller->saveTemplate($put('header-el-abcdefghijklmnop', $other));
$list = $controller->listTemplates()->data;
check(count($list) === 2 && $same($list[0], $later) && $same($list[1], $other), 'list returns each saved record');

echo "\n3) refusals change nothing\n";
$before = $wpdb->rows;
$bad = [
    'not JSON' => 'nope',
    'settings as a list' => str_replace('"settings":{},', '"settings":[],', $later),
    'an extra key' => str_replace('"kind":"header"', '"kind":"header","updatedAt":1', $later),
    'a null name' => str_replace('"kind":"header"', '"kind":"header","name":null', $later),
    'a script link' => str_replace('"/contact"', '"javascript:alert(1)"', $later),
    'an http picture' => str_replace('"text":"Changed"', '"image":{"src":"http://x.test/a.png","alt":""}', $later),
    'a repeated element id' => str_replace('el-qrstuvwxyz234567', 'el-abcdefghijklmnop', $later),
    'the first schema on write' => '{"schema":"wex-template-configuration@1","id":"header","kind":"header","root":' . sprintf($div, '') . '}',
    'an id that is not the URL id' => $make('footer'),
    'an oversized body' => str_pad($later, Validator::MAX_BYTES + 1),
];
foreach ($bad as $label => $body) {
    check($controller->saveTemplate($put('header', $body))->status === 400, "rejects {$label}");
}
check($controller->saveTemplate($put('Header', $make('Header')))->status === 400, 'rejects an upper-case id');
check($controller->saveTemplate(new WP_REST_Request([], $later))->status === 400, 'takes the id from the URL only');
check($wpdb->rows === $before, 'every rejected write left storage untouched');

$wpdb->failWrites = true;
check($controller->saveTemplate($put('header', $first))->status === 500, 'a failed write is reported');
check($controller->removeTemplate($get('header'))->status === 500, 'a failed delete is reported');
$wpdb->failWrites = false;
$wpdb->failReads = true;
check($controller->loadTemplate($get('header'))->status === 500, 'a failed read is an error, not "nothing stored"');
check($controller->listTemplates()->status === 500, 'a failed list is an error');
check($controller->saveTemplate($put('header', $first))->status === 500, 'no write follows a failed read');
$wpdb->failReads = false;
check($wpdb->rows === $before, 'failures changed nothing');

$wpdb->rows['qsd_studio_template:broken'] = '{"tampered":true}';
check($controller->loadTemplate($get('broken'))->status === 500, 'a damaged row is an error');
check($controller->saveTemplate($put('broken', $make('broken')))->status === 500 && $wpdb->rows['qsd_studio_template:broken'] === '{"tampered":true}', 'a damaged row is never overwritten');
check(count($controller->listTemplates()->data) === 2, 'a damaged row does not hide the others');

$old = '{"schema":"wex-template-configuration@1","id":"old","kind":"header","root":' . sprintf($div, '') . '}';
check(Validator::template($old, true) !== null && Validator::template($old) === null, 'the first schema is read, never written');

echo "\n4) delete\n";
$removed = $controller->removeTemplate($get('header'));
check($removed->data['persisted'] === true && $removed->data['revision'] === 4, 'delete returns a higher revision', $removed->data);
check($controller->loadTemplate($get('header'))->data === ['template' => null, 'published' => null], 'both copies are gone');
check($same($controller->loadTemplate($get('header-el-abcdefghijklmnop'))->data['template'], $other), 'the other template is untouched');
check($controller->saveTemplate($put('header', $later))->data['revision'] === 5, 'revisions keep rising after delete');

$kept = $wpdb->rows;
$live = json_encode(['revision' => 1, 'saved' => '{}', 'published' => null, 'previous' => []]);
$dead = json_encode(['revision' => 2, 'saved' => null, 'published' => null, 'previous' => []]);
foreach (range(1, StudioRecordStore::MAX_TEMPLATES) as $n) {
    $wpdb->rows["qsd_studio_template:dead-{$n}"] = $dead;
}
check($controller->saveTemplate($put('fresh', $make('fresh')))->status === 200, 'deleted templates do not use up the limit');
foreach (range(1, StudioRecordStore::MAX_TEMPLATES) as $n) {
    $wpdb->rows["qsd_studio_template:live-{$n}"] = $live;
}
check($controller->saveTemplate($put('extra', $make('extra')))->status === 500, 'a new template past the limit is refused');
check($controller->saveTemplate($put('header', $first))->status === 200, 'an existing template still saves at the limit');
$wpdb->rows = $kept;

echo "\n5) Foundation colours\n";
check($controller->loadProfile()->data === ['profile' => null, 'published' => null], 'nothing stored loads as two nulls');
$profile = '{"schema":"wex-foundation-profile@1","colours":{"accent":"#0f62fe"},"custom":[{"id":"reef-blue","group":"base","name":"Reef Blue","value":"#0a7ea4"}]}';
$reset = '{"schema":"wex-foundation-profile@1","colours":{}}';
check($controller->saveProfile(new WP_REST_Request([], $profile))->data === ['persisted' => true, 'revision' => 1], 'save receipt');
$controller->publishProfile(new WP_REST_Request([], $profile));
$controller->saveProfile(new WP_REST_Request([], $reset));
$loaded = $controller->loadProfile()->data;
check(json_encode($loaded['profile']) === $reset, 'the whole profile is replaced: reset persists, {} stays {}, custom stays absent', $loaded['profile']);
check($same($loaded['published'], $profile), 'published is unchanged by a later save');
foreach ([
    'colours as a list' => '{"schema":"wex-foundation-profile@1","colours":[]}',
    'an unknown colour' => '{"schema":"wex-foundation-profile@1","colours":{"mauve":"#000000"}}',
    'a short hex' => '{"schema":"wex-foundation-profile@1","colours":{"accent":"#000"}}',
    'a null custom' => '{"schema":"wex-foundation-profile@1","colours":{},"custom":null}',
    'repeated swatch ids' => '{"schema":"wex-foundation-profile@1","colours":{},"custom":[{"id":"a","group":"base","name":"A","value":"#000000"},{"id":"a","group":"base","name":"B","value":"#000000"}]}',
] as $label => $body) {
    check($controller->saveProfile(new WP_REST_Request([], $body))->status === 400, "rejects {$label}");
}

if ($failures !== []) {
    fwrite(STDERR, "\n" . count($failures) . " check(s) failed.\n");
    exit(1);
}
echo "\nStudio record storage checks passed.\n";
