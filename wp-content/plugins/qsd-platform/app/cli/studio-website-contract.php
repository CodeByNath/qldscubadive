<?php

/**
 * Runs WEX's website version test cases (`website-version-fixtures.json`, WEX's
 * own file from WEXdesigns a95bad39: replace it whole, never edit it) through
 * this server's own PHP. Used by the staging diagnostic and by
 * `tests/studio-website-version.php`. It stores nothing.
 *
 * @return array{cases: int, failed: string[]}
 */

use QSD\Platform\Modules\StudioHost\StudioRecordValidator as Records;
use QSD\Platform\Modules\StudioHost\Website\WebsiteVersion;
use QSD\Platform\Modules\StudioHost\Website\WebsiteWriter;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

return (static function (): array {
    $fixtures = json_decode((string) file_get_contents(__DIR__ . '/website-version-fixtures.json'));
    $devices  = ['desktop' => '(width > 1024px)', 'tablet' => '(767px < width <= 1024px)', 'mobile' => '(width <= 767px)'];
    $cases    = 0;
    $failed   = [];
    $expect   = static function (bool $right, string $name) use (&$cases, &$failed): void {
        $cases++;
        if (!$right) {
            $failed[] = $name;
        }
    };
    $part = static function (string $record, string $version): ?\stdClass {
        $template = Records::template($record);

        return $template === null ? null : WebsiteVersion::part($version, $record, $template->id);
    };
    $foundation = static fn(string $record, string $version): ?\stdClass => Records::profile($record) === null ? null : WebsiteVersion::foundation($version, $record);

    $expect(WebsiteVersion::digest($fixtures->record->text) === $fixtures->record->digest, 'the digest of a record');
    foreach ($fixtures->parts as $case) {
        $checked = $part($case->record, $case->version);
        $expect($checked !== null && WebsiteWriter::part($checked, $devices) === ['html' => $case->html, 'css' => $case->css], $case->name);
    }
    foreach ($fixtures->foundations as $case) {
        $checked = $foundation($case->record, $case->version);
        $expect($checked !== null && WebsiteWriter::foundation($checked, $devices) === $case->css, $case->name);
    }
    foreach ($fixtures->refused as $case) {
        $checked = $case->kind === 'foundation'
            ? $foundation($case->record, $case->version)
            : $part($case->record, $case->version);
        $expect($checked === null, 'refused: ' . ($case->name ?? $case->kind));
    }

    // The largest part accepted, and one over it, made from the first part's root.
    $record = $fixtures->parts[0]->record;
    $first  = json_decode($fixtures->parts[0]->version);
    $first->values = [];
    $box    = static fn(array $children): \stdClass => (object) ['tag' => 'div', 'attributes' => (object) ['data-wex-part' => true], 'children' => $children];
    $sized  = static function (\stdClass $root) use ($first, $record, $part): bool {
        $first->root = $root;

        return $part($record, (string) json_encode($first)) !== null;
    };
    $deep = static function (int $levels) use ($box): \stdClass {
        $node = 'x';
        while (--$levels > 0) {
            $node = $box([$node]);
        }

        return $node;
    };
    $limits = $fixtures->limits;
    $expect($sized($deep($limits->depth)) && !$sized($deep($limits->depth + 1)), 'the limit of levels');
    $expect($sized($box(array_fill(0, $limits->nodes - 1, $box([])))) && !$sized($box(array_fill(0, $limits->nodes, $box([])))), 'the limit of nodes');
    $padded = static fn(int $bytes): string => str_pad($fixtures->parts[0]->version, $bytes);
    $expect($part($record, $padded($limits->bytes)) !== null && $part($record, $padded($limits->bytes + 1)) === null, 'the limit of bytes');

    return ['cases' => $cases, 'failed' => $failed];
})();
