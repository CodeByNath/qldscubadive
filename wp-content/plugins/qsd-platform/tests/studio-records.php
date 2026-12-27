<?php

declare(strict_types=1);

// Studio website storage: the real validator, store and record controller over
// an in-memory options table. Proves exact round-trips ({} stays {}), separate
// saved/published copies, rising receipts, refusal of bad input, and that no
// failure changes the last good record.

function wp_verify_nonce(string $nonce, string $action): int|false { return $nonce === 'good-nonce' && $action === 'wp_rest' ? 1 : false; }
$__can = true;
function current_user_can(string $cap): bool { global $__can; return $__can && $cap === 'manage_qsd'; }

function wp_convert_hr_to_bytes(string $value): int
{
    return (int) $value * match (strtolower(substr($value, -1))) { 'g' => 1 << 30, 'm' => 1 << 20, 'k' => 1 << 10, default => 1 };
}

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
    public bool $locked = false;
    /** Runs once, before the second batch of the next list. */
    public ?Closure $betweenBatches = null;
    private int $batches = 0;
    /** Runs once, after rows are measured and before they are read. */
    public ?Closure $beforeRead = null;
    /** Row bytes handed to PHP by list reads. */
    public int $bytesRead = 0;
    /** Fails the next statement that starts this way. */
    public string $failOn = '';
    /** Runs once, in the middle of the next record write. */
    public ?Closure $duringWrite = null;

    public function prepare(string $query, mixed ...$args): array { return [$query, $args]; }
    public function esc_like(string $text): string { return addcslashes($text, '_%\\'); }

    public function get_var(array $query): ?string
    {
        if (str_starts_with($query[0], 'SELECT GET_LOCK')) {
            if ($this->locked) {
                return '0';
            }
            $this->locked = true;
            return '1';
        }
        $this->last_error = $this->failReads ? 'gone away' : '';
        return $this->failReads ? null : ($this->rows[$query[1][0]] ?? null);
    }

    /** @return array<string, string> live template rows, by name */
    private function live(string $like, string $notLike): array
    {
        $prefix = stripcslashes(substr($like, 0, -1));
        $tail = stripcslashes(substr($notLike, 1));
        $rows = array_filter(
            $this->rows,
            static fn(string $value, string $name): bool => str_starts_with($name, $prefix) && !str_ends_with($value, $tail),
            ARRAY_FILTER_USE_BOTH
        );
        ksort($rows);
        return $rows;
    }

    public function get_results(array $query): array
    {
        $this->last_error = $this->failReads ? 'gone away' : '';
        if ($this->failReads) {
            return [];
        }
        // The read of rows already measured: pairs of a name and the most bytes it may have.
        if (str_contains($query[0], 'OCTET_LENGTH(option_value) <=')) {
            if ($hook = $this->beforeRead) {
                $this->beforeRead = null;
                $hook();
            }
            $out = [];
            foreach (array_chunk($query[1], 2) as [$name, $most]) {
                if (isset($this->rows[$name]) && strlen($this->rows[$name]) <= $most) {
                    $out[] = (object) ['option_name' => $name, 'option_value' => $this->rows[$name]];
                }
            }
            $this->bytesRead += array_sum(array_map(static fn(object $row): int => strlen($row->option_value), $out));
            return $out;
        }
        [$like, $after, $notLike, $limit] = $query[1];
        if ($this->betweenBatches !== null && ++$this->batches === 2) {
            [$hook, $this->betweenBatches, $this->batches] = [$this->betweenBatches, null, 0];
            $hook();
        }
        $out = [];
        foreach ($this->live($like, $notLike) as $name => $value) {
            if (strcmp($name, $after) > 0 && count($out) < $limit) {
                $out[] = (object) ['option_name' => $name, 'bytes' => (string) strlen($value)];
            }
        }
        return $out;
    }

    public function get_row(array $query): ?object
    {
        $rows = $this->live(...$query[1]);
        return (object) ['records' => (string) count($rows), 'bytes' => (string) array_sum(array_map('strlen', $rows))];
    }

    public function query(array $query): int|false
    {
        [$sql, $args] = $query;
        if (str_starts_with($sql, 'SELECT RELEASE_LOCK')) {
            $this->locked = false;
            return 1;
        }
        if ($this->failWrites || ($this->failOn !== '' && str_starts_with($sql, $this->failOn))) {
            $this->failOn = '';
            return false;
        }
        if (str_starts_with($sql, 'DELETE')) {
            $had = isset($this->rows[$args[0]]);
            unset($this->rows[$args[0]]);
            return $had ? 1 : 0;
        }
        if ($hook = $this->duringWrite) {
            $this->duringWrite = null;
            $hook();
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
use QSD\Platform\Modules\StudioHost\StudioMemoryGuard;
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
check(json_decode($wpdb->rows['qsd_studio_prev:qsd_studio_template:header'], true)['saved'] === $first, 'the replaced version is kept for recovery');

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

echo "\nunknown, repeated and concurrent operations\n";
$rows = $wpdb->rows;
check($controller->removeTemplate($get('never-was'))->data === ['persisted' => true, 'revision' => 0] && $wpdb->rows === $rows, 'deleting an unknown id stores nothing');
$controller->saveTemplate($put('gone', $make('gone')));
$controller->removeTemplate($get('gone'));
$rows = $wpdb->rows;
check($controller->removeTemplate($get('gone'))->data['revision'] === 2 && $wpdb->rows === $rows, 'deleting twice changes nothing and keeps the revision');
check(!isset($wpdb->rows['qsd_studio_prev:qsd_studio_template:gone']), 'deletion leaves no recovery copy');
$inner = null;
$wpdb->duringWrite = static function () use ($controller, $put, $make, &$inner): void {
    $inner = $controller->saveTemplate($put('second', $make('second')));
};
check($controller->saveTemplate($put('third', $make('third')))->status === 200 && $inner->status === 500 && !isset($wpdb->rows['qsd_studio_template:second']), 'a concurrent create cannot pass while another holds the lock');
check($wpdb->locked === false, 'the lock is released');

echo "\nlimits and damaged rows\n";
$kept = $wpdb->rows;
$envelope = static fn(string $id, ?string $json): string => json_encode(['revision' => 1, 'saved' => $json, 'published' => null]);
foreach (range(1, StudioRecordStore::MAX_TEMPLATES) as $n) {
    $wpdb->rows["qsd_studio_template:dead-{$n}"] = $envelope("dead-{$n}", null);
}
check($controller->saveTemplate($put('fresh', $make('fresh')))->status === 200, 'deleted templates do not use up the limit');
$wpdb->rows = [];
foreach (range(1, StudioRecordStore::MAX_TEMPLATES) as $n) {
    $wpdb->rows["qsd_studio_template:live-{$n}"] = $envelope("live-{$n}", $make("live-{$n}"));
}
check($controller->saveTemplate($put('extra', $make('extra')))->status === 500, 'a new template past the count limit is refused');
check($controller->saveTemplate($put('live-1', $make('live-1', 'edited')))->status === 200, 'an existing template still saves at the count limit');
check(count($controller->listTemplates()->data) === StudioRecordStore::MAX_TEMPLATES, 'the list reads every batch');

$big = static function (string $id) use ($make): string {
    $json = $make($id);
    return $json . str_repeat(' ', StudioRecordStore::MAX_RECORD_BYTES - strlen($json));
};
$wpdb->rows = [];
$count = 0;
while ($controller->saveTemplate($put("big-{$count}", $big("big-{$count}")))->status === 200) {
    $count++;
}
$bytes = array_sum(array_map('strlen', array_filter($wpdb->rows, static fn(string $name): bool => str_starts_with($name, 'qsd_studio_template:'), ARRAY_FILTER_USE_KEY)));
check($count > 0 && $bytes <= StudioRecordStore::MAX_LIVE_BYTES, 'total live storage is capped', [$count, $bytes]);
check($controller->saveTemplate($put('big-0', $make('big-0')))->status === 200, 'shrinking is allowed when full');
check($controller->saveTemplate($put('huge', $big('huge') . ' '))->status === 400, 'a record over the size limit is refused');

$good = $make('header');
foreach ([
    'a payload for another template' => $envelope('header', $make('footer')),
    'an invalid payload' => $envelope('header', '{}'),
    'a zero revision' => json_encode(['revision' => 0, 'saved' => $good, 'published' => null]),
    'an extra envelope key' => json_encode(['revision' => 1, 'saved' => $good, 'published' => null, 'x' => 1]),
] as $label => $row) {
    $wpdb->rows = ['qsd_studio_template:header' => $row];
    $refused = $controller->loadTemplate($get('header'))->status === 500
        && $controller->saveTemplate($put('header', $good))->status === 500
        && $controller->removeTemplate($get('header'))->status === 500;
    check($refused && $wpdb->rows === ['qsd_studio_template:header' => $row] && $controller->listTemplates()->data === [], "{$label} is never served or overwritten");
}
// A writer acting between batches: 20 records read, then swapped for 20 others.
$part = static function (string $id) use ($make): string {
    $json = $make($id);
    return $json . str_repeat(' ', 130 * 1024 - strlen($json));
};
$wpdb->rows = [];
foreach (range(10, 29) as $n) {
    $controller->saveTemplate($put("a-{$n}", $part("a-{$n}")));
}
check(count($controller->listTemplates()->data) === 20, 'a list within the limit is served');
$wpdb->betweenBatches = static function () use ($wpdb, $envelope, $part): void {
    foreach (range(10, 29) as $n) {
        unset($wpdb->rows["qsd_studio_template:a-{$n}"]);
        $wpdb->rows["qsd_studio_template:z-{$n}"] = $envelope("z-{$n}", $part("z-{$n}"));
    }
};
check($controller->listTemplates()->status === 500, 'a list that changes past the limit between batches fails closed');
check(count($controller->listTemplates()->data) === 20, 'and succeeds on the next try');

echo "\nmemory for the list\n";
$MiB = 1 << 20;
$used = 10 * $MiB;
$limited = static function (string $limit, ?Closure $usage = null) use (&$used): StudioRecordController {
    return new StudioRecordController(new StudioRecordStore(new StudioMemoryGuard(static fn(): string => $limit, $usage ?? static function () use (&$used): int { return $used; })));
};
$room = static function (int $next, int $read) use ($MiB): int {
    return 10 * $MiB + StudioMemoryGuard::RESERVE + StudioMemoryGuard::PER_BYTE * $next + StudioMemoryGuard::PER_BYTE_READ * $read;
};
$rowBytes = array_sum(array_map('strlen', array_filter($wpdb->rows, static fn(string $name): bool => str_starts_with($name, 'qsd_studio_template:'), ARRAY_FILTER_USE_KEY)));
$before = $wpdb->rows;
check(count($limited((string) $room($rowBytes, 0))->listTemplates()->data) === 20, 'exactly enough memory serves the list');
$wpdb->bytesRead = 0;
$refused = $limited((string) ($room($rowBytes, 0) - 1))->listTemplates();
check($refused->status === 500 && str_contains($refused->data['message'], 'memory'), 'one byte less is refused with the usual error', $refused->data);
check($wpdb->bytesRead === 0, 'and no row was read');
check(count($limited('-1', static fn(): int => PHP_INT_MAX)->listTemplates()->data) === 20, 'no memory limit serves the list');
foreach (['', '0', 'lots'] as $limit) {
    check($limited($limit)->listTemplates()->status === 500, "an unreadable limit '{$limit}' is refused");
}
check($limited('40M')->saveTemplate($put('z-10', $part('z-10')))->status === 200, 'low memory for the list does not block a save');
check($limited('19M')->loadTemplate($get('z-10'))->status === 200, 'or opening one template');
$wpdb->rows = $before;

// Memory taken by something else once the rows have been read.
$readings = 0;
$late = $limited((string) $room($rowBytes, 0), static function () use (&$readings, $MiB): int {
    return ++$readings < 5 ? 10 * $MiB : 60 * $MiB;
});
check($late->listTemplates()->status === 500 && $readings === 5, 'memory is checked again before each record is decoded', $readings);
$readings = 0;
$end = $limited((string) $room($rowBytes, 0), static function () use (&$readings, $MiB): int {
    return ++$readings < 22 ? 10 * $MiB : 60 * $MiB;
});
check($end->listTemplates()->status === 500 && $readings === 22, 'and before the response is serialized', $readings);

// Records already decoded still have to be serialized.
$wpdb->rows = [];
foreach (range(10, 34) as $n) {
    $wpdb->rows["qsd_studio_template:a-{$n}"] = $envelope("a-{$n}", $make("a-{$n}") . str_repeat(' ', 100 * 1024));
}
$sizes = array_map('strlen', array_values($wpdb->rows));
$firstBatch = array_sum(array_slice($sizes, 0, 20));
$usage = [];
$second = $limited((string) $room($firstBatch, 0), static function () use (&$usage, $room, $firstBatch, $sizes): int {
    // From the second batch on, leaves one byte too little once the first is counted.
    $usage[] = 1;
    return count($usage) <= 21 ? 10 << 20 : (10 << 20) + $room($firstBatch, 0) - $room(array_sum(array_slice($sizes, 20)), $firstBatch) + 1;
});
$wpdb->bytesRead = 0;
check($second->listTemplates()->status === 500 && count($usage) === 22 && $wpdb->bytesRead === $firstBatch, 'a later batch is refused unread, counting the earlier ones', [count($usage), $wpdb->bytesRead]);

echo "\nrows that change between being measured and read\n";
$wpdb->rows = ['qsd_studio_template:header' => $envelope('header', $make('header', 'short'))];
$wpdb->bytesRead = 0;
$wpdb->beforeRead = static function () use ($wpdb, $envelope, $make): void {
    $wpdb->rows['qsd_studio_template:header'] = $envelope('header', $make('header', 'grown') . str_repeat(' ', 150000));
};
check($controller->listTemplates()->status === 500 && $wpdb->bytesRead === 0, 'a row that grew is not read, and the list fails closed');
check(count($controller->listTemplates()->data) === 1, 'and succeeds on the next try');
$wpdb->beforeRead = static function () use ($wpdb, $envelope, $make): void {
    $wpdb->rows['qsd_studio_template:header'] = $envelope('header', $make('header', 'tiny'));
};
check($controller->listTemplates()->data[0]->roots[0]->children[0]->content->text === 'tiny', 'a row that shrank is served as it is now');
$wpdb->beforeRead = static function () use ($controller, $get): void {
    $controller->removeTemplate($get('header'));
};
check($controller->listTemplates()->data === [], 'a template deleted meanwhile is left out');
$wpdb->rows = [];
check($limited('1M')->listTemplates()->data === [], 'an empty list needs no memory');

echo "\nfailure between the recovery write and the record write\n";
$wpdb->rows = [];
$controller->saveTemplate($put('header', $make('header', 'one')));
$controller->publishTemplate($put('header', $make('header', 'live')));
$controller->saveTemplate($put('header', $make('header', 'two')));
$record = $wpdb->rows['qsd_studio_template:header'];
$previous = 'qsd_studio_prev:qsd_studio_template:header';
$recovery = static fn(): ?string => isset($wpdb->rows[$previous]) ? json_decode($wpdb->rows[$previous], true)['saved'] : null;
// Armed during the recovery write, so the record write that follows it fails.
$wpdb->duringWrite = static function () use ($wpdb): void {
    $wpdb->failOn = 'UPDATE';
};
check($controller->saveTemplate($put('header', $make('header', 'three')))->status === 500, 'a failed record write is reported');
$wpdb->failOn = '';
check($wpdb->rows['qsd_studio_template:header'] === $record && !$wpdb->locked, 'saved and published are unchanged and the lock is released');
check($recovery() === $make('header', 'two'), 'recovery is one best-effort step: it now holds the still-current copy');
$wpdb->failOn = 'UPDATE';
check($controller->removeTemplate($get('header'))->status === 500, 'a failed delete is reported');
check($wpdb->rows['qsd_studio_template:header'] === $record && $recovery() !== null, 'a failed delete keeps the record and its recovery copy');
$wpdb->failOn = 'DELETE';
check($controller->removeTemplate($get('header'))->status === 500 && $recovery() !== null, 'an uncleared recovery copy is reported');
check($controller->removeTemplate($get('header'))->data === ['persisted' => true, 'revision' => 4] && $recovery() === null, 'deleting again clears it without a new revision');
$wpdb->rows = $kept;

echo "\nparity with the WEX schemas\n";
$node = static fn(string $id, string $type, string $extra = '', string $settings = '{}', string $children = ''): string =>
    '{"id":"' . $id . '","type":"' . $type . '"' . $extra . ',"settings":' . $settings . ',"children":[' . $children . ']}';
$deep = $node('el-cccccccccccccccc', 'image', ',"label":"Reef photo","content":{"kind":"static","image":{"src":"https://x.test/a b.webp?v=1","alt":""}}');
$deep = $node('el-bbbbbbbbbbbbbbbb', 'div', ',"link":"mailto:dive@x.test"', '{"all":{"background":"added-reef-blue","width":"320px"},"desktop":{"gap":"2"},"tablet":{},"mobile":{"height":"50pct"}}', $deep);
$current = '{"schema":"wex-template-configuration@2","id":"page-el-aaaaaaaaaaaaaaaa","kind":"page","name":"Trips page","roots":['
    . $node('el-aaaaaaaaaaaaaaaa', 'div', '', '{}', $deep) . ',' . $node('el-dddddddddddddddd', 'div') . ']}';
$controller->saveTemplate($put('page-el-aaaaaaaaaaaaaaaa', $current));
$back = $controller->loadTemplate($get('page-el-aaaaaaaaaaaaaaaa'))->data['template'];
check(json_encode($back, JSON_UNESCAPED_SLASHES) === $current, 'nested, responsive, multi-root @2 round-trips exactly, key for key');
foreach (['tel:+61.7-(0)', '#prices', 'https://x.test/a?b=1', '/'] as $link) {
    check(Validator::template(str_replace('mailto:dive@x.test', $link, $current)) !== null, "accepts link {$link}");
}
foreach (['//x.test', 'data:text/html,x', 'http:/x', 'has space'] as $link) {
    check(Validator::template(str_replace('mailto:dive@x.test', $link, $current)) === null, "rejects link {$link}");
}
check(Validator::template(str_replace('"mobile":', '"watch":', $current)) === null, 'rejects an unknown device scope');
check(Validator::template(str_replace('el-cccccccccccccccc', 'el-short', $current)) === null, 'rejects a malformed element id');
check(Validator::template(str_replace('"Trips page"', '"' . str_repeat('🤿', 41) . '"', $current)) === null, 'counts a name in UTF-16 units, as the browser does');
$wpdb->rows['qsd_studio_template:old'] = $envelope('old', $old);
check($same($controller->loadTemplate($get('old'))->data['template'], $old), 'a stored @1 record loads unchanged');
$foundation = '{"schema":"wex-foundation-profile@1","colours":{"accent":"#0f62fe","dark-grey":"#333333","red-light":"#ffeeee"},"custom":[{"id":"sand","group":"system","name":"Sand","value":"#eeddaa"}]}';
check(Validator::profile($foundation) !== null && Validator::profile(str_replace('"system"', '"other"', $foundation)) === null, 'Foundation groups follow the schema');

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
