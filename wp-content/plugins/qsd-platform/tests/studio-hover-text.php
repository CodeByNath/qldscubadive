<?php

declare(strict_types=1);

// The words a text turns to while it is pointed at (`content.hover`, WEX ADR
// 0061): what is accepted, by Save and by Publish with WEX's own website
// version, and that everything else is refused and changes nothing stored.

require_once __DIR__ . '/support-studio-records.php';
require_once __DIR__ . '/autoload.php';

use QSD\Platform\Modules\StudioHost\Http\StudioRecordController;
use QSD\Platform\Modules\StudioHost\StudioRecordStore;
use QSD\Platform\Modules\StudioHost\StudioRecordValidator as Validator;
use QSD\Platform\Modules\StudioHost\Website\WebsiteVersion;

$failures = [];
$wpdb = new StudioWpdb();
$store = new StudioRecordStore();
$controller = new StudioRecordController($store);
$fixture = json_decode((string) file_get_contents(__DIR__ . '/fixtures/wex-hover-text-fixture.json'));
$key = StudioRecordStore::TEMPLATE_PREFIX . 'header';

$with = static function (mixed $content) use ($fixture): string {
    $record = json_decode($fixture->record);
    $record->roots[0]->children[0]->content = $content;
    return (string) json_encode($record, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
};
$text = static fn(array $more = []): array => ['kind' => 'static', 'text' => 'BOOK NOW', ...$more];
$picture = ['kind' => 'static', 'image' => ['src' => 'https://x.test/a.png', 'alt' => '']];
$pair = static fn(string $record, string $version): string => (string) json_encode(['record' => $record, 'version' => $version]);
$request = static fn(string $body): WP_REST_Request => new WP_REST_Request(['id' => 'header'], $body);

echo "accepted\n";
foreach ([
    'a text without it, as before' => $text(),
    'a picture, as before' => $picture,
    'punctuation and a space' => $text(['hover' => 'DIVE IN!']),
    'other alphabets and an emoji' => $text(['hover' => 'Plongée — 潜水 🤿']),
    'markup, kept as words' => $text(['hover' => '<b>"x"</b> \\ a/b']),
    'one character' => $text(['hover' => '!']),
    'the same words' => $text(['hover' => 'BOOK NOW']),
    '5000 characters' => $text(['hover' => str_repeat('é', 5000)]),
    '2500 emoji, 5000 as the browser counts' => $text(['hover' => str_repeat('🤿', 2500)]),
] as $label => $content) {
    check(Validator::template($with($content)) !== null, $label);
}

echo "\nSave, and Publish with WEX's website version\n";
$saved = $controller->saveTemplate($request($fixture->record));
check($saved->data === ['persisted' => true, 'revision' => 1], 'Save accepts it', $saved->data);
check(WebsiteVersion::part($fixture->version, $fixture->record, 'header') !== null, 'the closed website check takes WEX\'s version unchanged');
$published = $controller->publishTemplate($request($pair($fixture->record, $fixture->version)));
check($published->data === ['persisted' => true, 'revision' => 2], 'Publish accepts the pair', $published->data);
check($store->read($key)['saved'] === $fixture->record, 'the saved copy is the exact text sent');
check($store->published($key) === ['record' => $fixture->record, 'version' => $fixture->version], 'the published copy and its version are too');
$loaded = $controller->loadTemplate($request(''))->data;
check(($loaded['template']->roots[0]->children[0]->content->hover ?? null) === 'Go, now! 🤿 <b>é</b>', 'the Studio reads the same words back');

echo "\nrefused, with nothing changed\n";
$before = $wpdb->rows;
$changed = str_replace('Go, now!', 'Go, later!', $fixture->record);
foreach ([
    'empty' => $text(['hover' => '']),
    'null' => $text(['hover' => null]),
    'a number' => $text(['hover' => 5]),
    'true' => $text(['hover' => true]),
    'a list' => $text(['hover' => ['DIVE IN!']]),
    'an object' => $text(['hover' => ['text' => 'DIVE IN!']]),
    '5001 characters' => $text(['hover' => str_repeat('a', 5001)]),
    '2501 emoji, 5002 as the browser counts' => $text(['hover' => str_repeat('🤿', 2501)]),
    'another field beside it' => $text(['hover' => 'DIVE IN!', 'focus' => 'x']),
    'the name in capitals' => $text(['Hover' => 'DIVE IN!']),
    'hover without text' => ['kind' => 'static', 'hover' => 'DIVE IN!'],
    'an empty text with hover' => ['kind' => 'static', 'text' => '', 'hover' => 'DIVE IN!'],
    'hover on a picture' => [...$picture, 'hover' => 'DIVE IN!'],
    'text and a picture' => [...$picture, 'text' => 'BOOK NOW', 'hover' => 'DIVE IN!'],
    'another kind' => ['kind' => 'field', 'text' => 'BOOK NOW', 'hover' => 'DIVE IN!'],
] as $label => $content) {
    $record  = $with($content);
    $version = str_replace(WebsiteVersion::digest($fixture->record), WebsiteVersion::digest($record), $fixture->version);
    $answers = [
        $controller->saveTemplate($request($record))->status,
        $controller->publishTemplate($request($record))->status,
        $controller->publishTemplate($request($pair($record, $version)))->status,
    ];
    check($answers === [400, 400, 400] && $wpdb->rows === $before, $label, $answers);
}
check($controller->publishTemplate($request($pair($changed, $fixture->version)))->status === 400 && $wpdb->rows === $before, 'other hover words with the version of the earlier ones');

if ($failures !== []) {
    fwrite(STDERR, "\n" . count($failures) . " check(s) failed.\n");
    exit(1);
}
echo "\nHover text checks passed.\n";
