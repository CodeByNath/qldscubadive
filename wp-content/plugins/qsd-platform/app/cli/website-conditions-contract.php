<?php

/**
 * Runs the cases of WEX's Display Conditions contract (section 3: which template
 * a page shows) through this server's own PHP. Used by the staging diagnostic and
 * by `tests/studio-conditions.php`. It stores nothing and reads nothing.
 *
 * @return array{cases: int, failed: string[]}
 */

use QSD\Platform\Modules\StudioHost\StudioConditionsValidator;
use QSD\Platform\Modules\StudioHost\Website\WebsiteConditions;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

return (static function (): array {
    [$only, $whole, $group, $all] = [WebsiteConditions::ONLY, WebsiteConditions::WHOLE, WebsiteConditions::GROUP, WebsiteConditions::ALL];
    $pages = [
        'page 42' => ['singular/all' => [$all, []], 'singular/page' => [$whole, ['42']], 'singular/child' => [$group, ['7']], 'singular/any-child' => [$group, ['7', '3']],
            'singular/page-by-author' => [$group, ['5']], 'singular/by-author' => [$group, ['5']]],
        'another page' => ['singular/all' => [$all, []], 'singular/page' => [$whole, ['50']]],
        'search' => ['archive/all' => [$all, []], 'archive/search' => [$only, []]],
        'not found' => ['singular/all' => [$all, []], 'singular/not-found' => [$only, []]],
        'the front page' => ['singular/all' => [$all, []], 'singular/front-page' => [$only, []], 'singular/page' => [$whole, ['2']]],
        'a date' => ['archive/all' => [$all, []], 'archive/date' => [$group, []]],
        'category 9 under 8 under 6' => ['archive/all' => [$all, []], 'archive/category' => [$group, ['9']], 'archive/category-child' => [$group, ['8']], 'archive/category-any-child' => [$group, ['8', '6']]],
        'a deleted page' => [],
    ];
    // Each: the conditions of A, B and so on, a later one saved later, then what each page shows.
    $cases = [
        // The seven rows of the contract's table.
        [['+site'], ['page 42' => 'a', 'another page' => 'a', 'search' => 'a']],
        [['+site', '+singular/page'], ['page 42' => 'b', 'another page' => 'b', 'search' => 'a']],
        [['+site', '+singular/page#42'], ['page 42' => 'b', 'another page' => 'a', 'search' => 'a']],
        [['+site -singular/page#42'], ['page 42' => null, 'another page' => 'a', 'search' => 'a']],
        [['+singular/page', '+singular/child#7'], ['page 42' => 'b', 'another page' => 'a', 'search' => null]],
        [['+site -singular/page', '+singular/page#42'], ['page 42' => 'b', 'another page' => null, 'search' => 'a']],
        [['+site', '+site'], ['page 42' => 'b', 'another page' => 'b', 'search' => 'b']],
        // The order of exactness, the more exact one saved first each time.
        [['+singular/page#42', '+singular/child#7'], ['page 42' => 'a']],
        [['+singular/child#7', '+singular/any-child#7'], ['page 42' => 'a']],
        [['+singular/any-child#3', '+singular/child'], ['page 42' => 'a', 'another page' => null]],
        [['+singular/by-author', '+singular/page'], ['page 42' => 'a', 'another page' => 'b']],
        [['+singular/page', '+singular/all'], ['page 42' => 'a', 'not found' => 'b']],
        [['+singular/all', '+site'], ['page 42' => 'a', 'search' => 'b', 'not found' => 'a']],
        [['+archive/category#9', '+archive/category-child#8', '+archive/category-any-child#6'], ['category 9 under 8 under 6' => 'a']],
        [['+archive/category-child#8', '+archive/category'], ['category 9 under 8 under 6' => 'a']],
        [['+archive/date', '+archive/all', '+site'], ['a date' => 'a', 'search' => 'b', 'page 42' => 'c']],
        [['+singular/not-found', '+singular/all'], ['not found' => 'a', 'page 42' => 'b']],
        [['+singular/front-page', '+singular/page'], ['the front page' => 'a', 'another page' => 'b']],
        [['+singular/front-page', '+singular/page#2'], ['the front page' => 'b']],
        // Only the best include counts, an exclude always does, and what does not fit does nothing.
        [['+site +singular/page#42', '+singular/page'], ['page 42' => 'a', 'another page' => 'b']],
        [['+singular/page#42 -singular/by-author#5', '+site'], ['page 42' => 'b']],
        [['-singular/page#42'], ['page 42' => null, 'another page' => null]],
        [['+site -archive/search'], ['search' => null, 'a date' => 'a']],
        [['+archive/page', '+singular/search', '+singular/gone#1'], ['page 42' => null, 'search' => null]],
        [[''], ['page 42' => null, 'search' => null]],
        [['+singular/page#42', '+singular/all'], ['a deleted page' => null]],
    ];
    $count  = 0;
    $failed = [];
    foreach ($cases as $number => [$templates, $expected]) {
        $held = [];
        foreach ($templates as $at => $text) {
            $conditions = array_map(static function (string $one): \stdClass {
                $use = $one[0] === '+' ? 'include' : 'exclude';
                if (substr($one, 1) === 'site') {
                    return (object) ['use' => $use, 'where' => 'site'];
                }
                preg_match('~^.([a-z]+)/([a-z-]+)(?:#(\d+))?$~', $one, $found);

                return (object) (['use' => $use, 'where' => $found[1], 'type' => $found[2]] + (isset($found[3]) ? ['item' => (object) ['id' => $found[3], 'name' => 'x']] : []));
            }, $text === '' ? [] : explode(' ', $text));
            $record = (object) ['schema' => StudioConditionsValidator::SCHEMA, 'template' => 'x', 'conditions' => $conditions];
            // The one saved last comes first, so that the time decides and not the order.
            $held   = [chr(97 + $at) => ['revision' => 1, 'saved' => "2026-12-28T00:00:0{$at}.000000Z", 'record' => $record]] + $held;
            $count++;
            if (!StudioConditionsValidator::isRecord($record)) {
                $failed[] = 'case ' . ($number + 1) . ' is no record';
            }
        }
        foreach ($expected as $page => $template) {
            $count++;
            $shown = WebsiteConditions::fitting($held, $pages[$page])[0] ?? null;
            if ($shown !== $template) {
                $failed[] = 'case ' . ($number + 1) . ", {$page}: " . ($shown ?? 'none');
            }
        }
    }

    return ['cases' => $count, 'failed' => $failed];
})();
