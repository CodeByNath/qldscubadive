<?php

namespace QSD\Platform\Modules\StudioHost\Website;

/**
 * WebsiteConditions — which templates' Display Conditions fit a page, the most
 * exact first (WEX ADR 0053, section 3 of its contract). Plain matching: it
 * knows no database, no WordPress and no QSD record.
 *
 * A page is given as every sort of place it is, by `where/type`: the kind of
 * that sort and the ids it has there. Page 42 under page 7 is, among others,
 * `singular/page` with `42` and `singular/child` with `7`.
 */
final class WebsiteConditions
{
    /** A sort that is one place by itself: the front page, the 404 page, search. */
    public const ONLY = 'only';
    /** Every page, post, picture or record of one type. */
    public const WHOLE = 'whole';
    /** What a category, tag, author, parent or date has. */
    public const GROUP = 'group';
    /** Everything in one of the two lists. */
    public const ALL = 'all';

    private const SITE = 7;

    /**
     * @param array<string, array{saved: string, record: \stdClass}|null> $conditions by template id; null for one that cannot be read
     * @param array<string, array{0: string, 1: string[]}> $places what the page is
     * @return string[] template ids
     */
    public static function fitting(array $conditions, array $places): array
    {
        $fitting = [];
        foreach ($conditions as $id => $held) {
            $rank = $held === null ? null : self::rank($held['record']->conditions, $places);
            if ($rank !== null) {
                $fitting[] = [$rank, $held['saved'], (string) $id];
            }
        }
        // Of two alike, the one saved last; the id only so that the order is never left to chance.
        usort($fitting, static fn(array $a, array $b): int => [$a[0], $b[1], $a[2]] <=> [$b[0], $a[1], $b[2]]);

        return array_column($fitting, 2);
    }

    /** How exact the best include is, 1 being the most; null when none fits or an exclude does. */
    private static function rank(array $conditions, array $places): ?int
    {
        $best = null;
        foreach ($conditions as $condition) {
            $rank = self::exactness($condition, $places);
            if ($rank === null) {
                continue;
            }
            if ($condition->use === 'exclude') {
                return null;
            }
            $best = min($best ?? $rank, $rank);
        }

        return $best;
    }

    private static function exactness(\stdClass $condition, array $places): ?int
    {
        if ($condition->where === 'site') {
            return self::SITE;
        }
        [$kind, $ids] = $places["{$condition->where}/{$condition->type}"] ?? [null, []];
        $item = $condition->item->id ?? null;
        if ($kind === null || ($item !== null && !in_array($item, $ids, true))) {
            return null;
        }

        return match ($kind) {
            self::ONLY  => 1,
            self::WHOLE => $item === null ? 5 : 1,
            self::GROUP => $item === null ? 4 : (str_ends_with($condition->type, '-child') ? 3 : 2),
            self::ALL   => 6,
        };
    }
}
