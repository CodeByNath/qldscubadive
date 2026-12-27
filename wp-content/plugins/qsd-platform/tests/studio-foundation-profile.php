<?php

declare(strict_types=1);

// The Foundation profile contract, versions 1 and 2 (WEX ADR 0050), through the
// real validator, store and controller. The cases in
// fixtures/wex-foundation-profile-fixtures.json are WEX's own file, copied as it
// is from WEXdesigns efed38b2; replace it whole, never edit it here.

require_once __DIR__ . '/support-studio-records.php';
require_once __DIR__ . '/autoload.php';

use QSD\Platform\Modules\StudioHost\Http\StudioRecordController;
use QSD\Platform\Modules\StudioHost\StudioRecordStore;
use QSD\Platform\Modules\StudioHost\StudioRecordValidator as Validator;

const ROW      = 'qsd_studio_foundation_profile';
const PREVIOUS = 'qsd_studio_prev:qsd_studio_foundation_profile';
const V1       = 'wex-foundation-profile@1';
const V2       = 'wex-foundation-profile@2';

$failures = [];
$wpdb = new StudioWpdb();
$controller = new StudioRecordController(new StudioRecordStore());

$write = static function (string $slot, string $body) use ($controller): WP_REST_Response {
    $request = new WP_REST_Request([], $body);
    return $slot === 'saved' ? $controller->saveProfile($request) : $controller->publishProfile($request);
};
$stored = static fn(string $slot): ?string => isset($wpdb->rows[ROW]) ? json_decode($wpdb->rows[ROW], true)[$slot] : null;
$answer = static fn(string $slot): string => (string) json_encode($controller->loadProfile()->data[$slot === 'saved' ? 'profile' : 'published']);
$compact = static fn(string $json): string => (string) json_encode(json_decode($json));
$body = static fn(string $schema, string $accent, string $rest = ''): string =>
    '{"schema":"' . $schema . '","colours":{"accent":"' . $accent . '"}' . $rest . '}';
$settings = ',"settings":{"heading-large":{"desktop":{"size":"48","weight":"semibold"},"mobile":{"size":"32"}}}';
$fixtures = json_decode((string) file_get_contents(__DIR__ . '/fixtures/wex-foundation-profile-fixtures.json'));

echo "shared records\n";
check(count($fixtures->records) === 27 && count($fixtures->writes) === 6, 'the shared file has its 27 records and 6 writes');
foreach ($fixtures->records as $case) {
    // Printed with line breaks and spaces, so the stored bytes are not what PHP would write itself.
    $json = json_encode($case->record, JSON_PRETTY_PRINT);
    foreach (['saved', 'published'] as $slot) {
        $wpdb->rows = [];
        $status = $write($slot, $json)->status;
        $right = $case->accepted
            ? $status === 200 && $stored($slot) === $json && $answer($slot) === $compact($json)
            : $status === 400 && $wpdb->rows === [];
        check($right, "{$slot}: {$case->name} is " . ($case->accepted ? 'accepted and returned exactly' : 'refused'), $status);
    }
}

echo "\nshared writes\n";
foreach ($fixtures->writes as $case) {
    foreach (['saved', 'published'] as $slot) {
        $wpdb->rows = [];
        if ($case->stored !== null) {
            // Twice, so there is also a recovery copy to protect.
            $write($slot, $body($case->stored, '#000001'));
            $write($slot, $body($case->stored, '#000002'));
        }
        $before = $wpdb->rows;
        $incoming = $body($case->incoming, '#000003');
        $status = $write($slot, $incoming)->status;
        $right = $case->accepted
            ? $status === 200 && $stored($slot) === $incoming
            : $status === 409 && $wpdb->rows === $before && isset($before[PREVIOUS]) && !$wpdb->locked;
        check($right, "{$slot}: {$case->incoming} over " . ($case->stored ?? 'nothing') . ' is ' . ($case->accepted ? 'accepted' : 'refused with 409, record and recovery unchanged'), $status);
    }
}

echo "\nshape limits\n";
$with = static fn(string $settings): ?stdClass => Validator::profile('{"schema":"' . V2 . '","colours":{},"settings":' . $settings . '}');
$many = static fn(int $count, string $value): string =>
    '{' . implode(',', array_map(static fn(int $n): string => "\"a-{$n}\":{$value}", range(1, $count))) . '}';
$long = 'a' . str_repeat('b', 119);
check($with($many(64, '{"all":{"p":"1"}}')) !== null, '64 targets are accepted');
check($with('{"div":{"all":' . $many(64, '"1"') . '}}') !== null, '64 properties are accepted');
check($with('{"div":{"all":{"p":"1"},"desktop":{"p":"1"},"tablet":{"p":"1"},"mobile":{"p":"1"}}}') !== null, 'all four scopes are accepted');
check($with('{"' . $long . '":{"all":{"' . $long . '":"' . $long . '"}}}') !== null, 'keys and choices of 120 characters are accepted');
foreach ([
    'a target of 121 characters' => '{"' . $long . 'b":{"all":{"p":"1"}}}',
    'a property of 121 characters' => '{"div":{"all":{"' . $long . 'b":"1"}}}',
    'a target ending in a line break' => '{"div\n":{"all":{"p":"1"}}}',
    'a property ending in a line break' => '{"div":{"all":{"p\n":"1"}}}',
    'a choice ending in a line break' => '{"div":{"all":{"p":"1\n"}}}',
    'a target with a doubled hyphen' => '{"a--b":{"all":{"p":"1"}}}',
    'a target ending in a hyphen' => '{"a-":{"all":{"p":"1"}}}',
    'an empty target name' => '{"":{"all":{"p":"1"}}}',
    'a list of scopes' => '{"div":[{"p":"1"}]}',
    'a null choice' => '{"div":{"all":{"p":null}}}',
    'a true choice' => '{"div":{"all":{"p":true}}}',
    'a nested choice' => '{"div":{"all":{"p":{"q":"1"}}}}',
] as $label => $value) {
    check($with($value) === null, "refuses {$label}");
}
check(Validator::profile('{"schema":"' . V2 . '","colours":{"mauve":"#000000"}}') === null, 'version 2 keeps the version 1 colour rules');

echo "\neach copy has its own version\n";
$wpdb->rows = [];
$old = $body(V1, '#0f62fe', ',"custom":[{"id":"reef-blue","group":"base","name":"Récif 🤿 a/b","value":"#0a7ea4"}]');
$new = $body(V2, '#0f62fe', $settings);
$write('saved', $old);
$write('published', $old);
check($stored('saved') === $old && $answer('saved') === $compact($old), 'a version 1 profile still saves, publishes and loads as it was');
check($write('saved', $new)->data === ['persisted' => true, 'revision' => 3], 'version 2 replaces it with the usual receipt');
check($stored('published') === $old, 'and leaves the published copy at version 1');
check(json_decode($wpdb->rows[PREVIOUS], true)['saved'] === $old, 'the version 1 copy is kept for recovery');
check($write('published', $body(V1, '#000004'))->status === 200, 'version 1 still publishes over a published version 1');
check($write('saved', $old)->status === 409, 'while saving version 1 is refused');
$write('published', $new);
$write('saved', $body(V2, '#000005'));
check($write('saved', $old)->status === 409, 'version 2 without settings is still not replaced by version 1');
check($stored('published') === $new && $answer('published') === $new, 'publishing and saving leave each other alone');
$refusal = $write('published', $old);
check($refusal->status === 409 && $refusal->data['success'] === false && !str_contains(json_encode($refusal->data), 'reef'), 'the refusal is an error that repeats no content', $refusal->data);

echo "\nconcurrent writes\n";
$wpdb->rows = [];
$write('saved', $old);
$inner = null;
$wpdb->duringWrite = static function () use ($write, $body, &$inner): void {
    $inner = $write('saved', $body(V1, '#000006'));
};
check($write('saved', $new)->status === 200 && $inner->status === 500, 'version 1 cannot be written while version 2 is being stored');
check($write('saved', $body(V1, '#000006'))->status === 409 && $stored('saved') === $new, 'and is refused once it is');
// A writer that ignores the lock, between the check and the record write.
$wpdb->rows = [];
$write('saved', $old);
$raced = json_encode(['revision' => 9, 'saved' => $new, 'published' => null]);
$wpdb->duringWrite = static function () use ($wpdb, $raced): void {
    $wpdb->storedElsewhere(ROW, $raced);
};
check($write('saved', $body(V1, '#000007'))->status === 500 && $wpdb->rows[ROW] === $raced, 'version 1 does not land on a record that became version 2 after the check');

echo "\nsize, damage and failures\n";
$wpdb->rows = [];
$full = $new . str_repeat(' ', StudioRecordStore::MAX_RECORD_BYTES - strlen($new));
check($write('saved', $full)->status === 200 && $stored('saved') === $full, 'exactly 256 KiB is stored byte for byte');
$before = $wpdb->rows;
check($write('saved', $full . ' ')->status === 400 && $wpdb->rows === $before, 'one byte more is refused');
check($write('saved', 'nope')->status === 400 && $wpdb->rows === $before, 'text that is not JSON is refused');
$wpdb->failWrites = true;
check($write('saved', $new)->status === 500 && $wpdb->rows === $before, 'a failed write is reported and changes nothing');
$wpdb->failWrites = false;
$wpdb->failReads = true;
check($write('saved', $old)->status === 500 && $controller->loadProfile()->status === 500, 'a failed read is an error, never "nothing stored"');
$wpdb->failReads = false;
$damaged = [ROW => json_encode(['revision' => 1, 'saved' => '{"schema":"wex-foundation-profile@3","colours":{}}', 'published' => null])];
$wpdb->rows = $damaged;
check($write('saved', $new)->status === 500 && $controller->loadProfile()->status === 500 && $wpdb->rows === $damaged, 'a stored version QSD does not know is left untouched');

echo "\naccess and site\n";
$routes = [];
function register_rest_route(string $space, string $path, array $options): void
{
    global $routes;
    $routes[$options['methods'] . ' ' . $path] = $options['permission_callback'];
}
$controller->registerRoutes();
$profileRoutes = array_filter($routes, static fn(string $name): bool => str_contains($name, 'foundation-profile'), ARRAY_FILTER_USE_KEY);
check(array_keys($profileRoutes) === ['GET /studio/foundation-profile', 'PUT /studio/foundation-profile', 'PUT /studio/foundation-profile/publish'], 'the three routes are unchanged', array_keys($profileRoutes));
$signed = new WP_REST_Request([], '', ['X-WP-Nonce' => 'good-nonce']);
foreach ($profileRoutes as $name => $permission) {
    $allowed = $permission($signed);
    $noNonce = $permission(new WP_REST_Request());
    $__can = false;
    $noCapability = $permission($signed);
    $__can = true;
    check($allowed && !$noNonce && !$noCapability, "{$name} needs the capability and the nonce");
}
$first = $wpdb;
$first->rows = [];
$write('saved', $new);
$before = $first->rows;
$wpdb = new StudioWpdb();
$wpdb->options = 'wp_2_options';
check($controller->loadProfile()->data === ['profile' => null, 'published' => null], 'another site sees nothing of this one');
check($write('saved', $old)->status === 200 && $first->rows === $before, 'and may hold version 1 while this one holds version 2');
$tables = array_filter($wpdb->statements, static fn(string $sql): bool => str_contains($sql, 'option_'));
check($tables !== [] && array_filter($tables, static fn(string $sql): bool => !str_contains($sql, 'wp_2_options')) === [], "every statement names that site's own table");

if ($failures !== []) {
    fwrite(STDERR, "\n" . count($failures) . " check(s) failed.\n");
    exit(1);
}
echo "\nFoundation profile checks passed.\n";
