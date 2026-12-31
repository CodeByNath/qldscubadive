<?php

namespace QSD\Platform\Modules\StudioHost\Website;

use QSD\Platform\Modules\StudioHost\StudioRecordValidator as Records;

/**
 * WebsiteVersion — checks the finished website form of a published record, as
 * WEX sends it with a Publish: `wex-website-part@1` for a template and
 * `wex-website-foundation@1` for the Foundation (WEX ADR 0051). WEX owns both
 * shapes. The lists below are closed: a tag, attribute or value they do not
 * allow refuses the whole version, because `WebsiteWriter` turns it into HTML
 * and CSS that visitors get.
 *
 * It checks the shape of WEX's marks and value names, never which ones exist.
 * A version counts only for the exact record text it was made from.
 */
final class WebsiteVersion
{
    public const PART       = 'wex-website-part@1';
    public const FOUNDATION = 'wex-website-foundation@1';
    public const MAX_BYTES  = 1_048_576;
    public const DEVICES    = ['desktop', 'tablet', 'mobile'];

    private const MAX_NODES = 10_000;
    private const MAX_DEPTH = 64;
    private const MAX_INKS  = 1000;

    private const TAGS       = ['div', 'header', 'footer', 'main', 'article', 'section', 'aside', 'nav', 'a', 'span', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'button', 'details', 'summary', 'img', 'svg'];
    private const SHAPES     = ['path', 'circle', 'rect'];
    private const DRAWING    = [
        'viewBox', 'fill', 'stroke', 'stroke-width', 'stroke-linecap', 'stroke-linejoin', 'fill-rule', 'clip-rule',
        'aria-hidden', 'focusable', 'd', 'cx', 'cy', 'r', 'x', 'y', 'width', 'height', 'rx', 'ry',
    ];
    private const DRAWN      = '/^[A-Za-z0-9 .,-]+\z/';
    private const MARK       = '/^data-wex-[a-z][a-z0-9-]*\z/';
    private const CODE       = '/^[a-z0-9][a-z0-9-]*\z/';
    private const ELEMENT_ID = '/^el-[a-z2-7]{16}\z/';
    private const PANEL_ID   = '/^wex-el-[a-z2-7]{16}\z/';
    private const PART_NAME  = '/^--wex-template-[a-z][a-z-]*\z/';
    private const PART_VALUE = '/^(?:[1-9][0-9]{0,3}(?:px|%|deg)|var\(--wex-business-added-[a-z0-9-]+\))\z/';
    private const BASE_NAME  = '/^--wex-business-(?:colour|added|foundation)-[a-z0-9-]+\z/';
    private const BASE_VALUE = '/^(?:#[0-9a-f]{6}|0px|normal|var\(--wex-[a-z][a-z0-9-]*\))\z/';

    private int $nodes = 0;
    /** @var array<string, true> every data-wex-id in the tree */
    private array $ids = [];
    /** @var array<string, int> how many panels of a menu have this id */
    private array $panels = [];
    /** @var array<string, int> how many buttons open the panel with this id */
    private array $openers = [];

    private function __construct() {}

    /** How a version names the record it was made from. */
    public static function digest(string $record): string
    {
        return 'sha256-' . hash('sha256', $record);
    }

    /** The decoded part when `$json` is whole, safe and made from exactly `$record`, otherwise null. */
    public static function part(string $json, string $record, string $template): ?\stdClass
    {
        $part = self::decode($json, self::PART, ['schema', 'template', 'record', 'root', 'values'], $record);
        if ($part === null || $part->template !== $template || !$part->root instanceof \stdClass || !is_array($part->values)) {
            return null;
        }
        $check = new self();
        if (!$check->isNode($part->root, 1, false) || !$check->hasEachPanelOnce()) {
            return null;
        }
        foreach ($part->values as $value) {
            if (!Records::hasKeys($value, ['device', 'element', 'set'])
                || !in_array($value->device, self::DEVICES, true)
                || !self::matches(self::ELEMENT_ID, $value->element, 19)
                || !isset($check->ids[$value->element])
                || !self::isSet($value->set, self::PART_NAME, 120, self::PART_VALUE)
            ) {
                return null;
            }
        }

        return $part;
    }

    /**
     * Whether a checked part has what only WEX's script does: a Header that stays
     * on screen (WEX ADR 0057) or a full screen menu (WEX ADR 0058). This is the
     * script's own condition, the marks it looks for.
     */
    public static function needsScript(\stdClass $part): bool
    {
        $nodes = [$part->root];
        while (($node = array_pop($nodes)) !== null) {
            if (!$node instanceof \stdClass) {
                continue;
            }
            if (isset($node->attributes->{'data-wex-scroll-stay'}) || isset($node->attributes->{'data-wex-full'})) {
                return true;
            }
            array_push($nodes, ...$node->children);
        }

        return false;
    }

    /** The decoded Foundation version when `$json` is whole, safe and made from exactly `$record`, otherwise null. */
    public static function foundation(string $json, string $record): ?\stdClass
    {
        $foundation = self::decode($json, self::FOUNDATION, ['schema', 'record', 'values', 'inks'], $record);
        if ($foundation === null || !is_array($foundation->values) || !is_array($foundation->inks) || count($foundation->inks) > self::MAX_INKS) {
            return null;
        }
        $seen = [];
        foreach ($foundation->values as $value) {
            if (!Records::hasKeys($value, ['device', 'set'])
                || !in_array($value->device, ['all', ...self::DEVICES], true)
                || isset($seen[$value->device])
                || !self::isSet($value->set, self::BASE_NAME, 200, self::BASE_VALUE)
            ) {
                return null;
            }
            $seen[$value->device] = true;
        }
        foreach ($foundation->inks as $ink) {
            if (!Records::hasKeys($ink, ['background', 'ink'])
                || !self::matches(self::CODE, $ink->background, 120)
                || !in_array($ink->ink, ['black', 'white'], true)
            ) {
                return null;
            }
        }

        return $foundation;
    }

    /** @param string[] $keys */
    private static function decode(string $json, string $schema, array $keys, string $record): ?\stdClass
    {
        if (strlen($json) > self::MAX_BYTES) {
            return null;
        }
        $value = json_decode($json, false, 300);

        return Records::hasKeys($value, $keys) && $value->schema === $schema && $value->record === self::digest($record) ? $value : null;
    }

    private function isNode(mixed $node, int $depth, bool $inDrawing): bool
    {
        if (++$this->nodes > self::MAX_NODES || $depth > self::MAX_DEPTH) {
            return false;
        }
        if (is_string($node)) {
            return !$inDrawing && $node !== '' && Records::length($node) <= 5000;
        }
        if (!Records::hasKeys($node, ['tag', 'attributes', 'children'])
            || !in_array($node->tag, $inDrawing ? self::SHAPES : self::TAGS, true)
            || !$node->attributes instanceof \stdClass
            || !is_array($node->children)
            || (($inDrawing || $node->tag === 'img') && $node->children !== [])
        ) {
            return false;
        }
        $isDrawing = $inDrawing || $node->tag === 'svg';
        if (!($isDrawing ? self::isDrawn($node->attributes) : $this->isMarked($node->tag, $node->attributes))) {
            return false;
        }
        foreach ($node->children as $child) {
            if (!$this->isNode($child, $depth + 1, $isDrawing)) {
                return false;
            }
        }

        return true;
    }

    /** Each panel has one button of its own, and no button opens anything else. */
    private function hasEachPanelOnce(): bool
    {
        ksort($this->panels);
        ksort($this->openers);

        return $this->panels === $this->openers && array_filter($this->panels, static fn(int $count): bool => $count !== 1) === [];
    }

    private static function isDrawn(\stdClass $attributes): bool
    {
        $all = (array) $attributes;
        foreach ($all as $name => $value) {
            if (!in_array((string) $name, self::DRAWING, true) || !self::matches(self::DRAWN, $value, 8000)) {
                return false;
            }
        }

        return $all !== [];
    }

    private function isMarked(string $tag, \stdClass $attributes): bool
    {
        $all   = (array) $attributes;
        $marks = 0;
        foreach ($all as $name => $value) {
            $name = (string) $name;
            if (self::matches(self::MARK, $name, 120)) {
                if ($value !== true && !self::matches(self::CODE, $value, 120)) {
                    return false;
                }
                if ($name === 'data-wex-id' && is_string($value)) {
                    $this->ids[$value] = true;
                }
                $marks++;
                continue;
            }
            $allowed = match ("{$tag} {$name}") {
                'a href'       => Records::isLink($value),
                'a aria-label', 'button aria-label', 'summary aria-label' => is_string($value) && $value !== '' && Records::length($value) <= 500,
                'button type'  => $value === 'button',
                'button popovertarget', 'div id' => self::matches(self::PANEL_ID, $value, 23),
                'div popover'  => $value === true,
                'img src'      => Records::isPicture($value),
                'img alt'      => is_string($value) && Records::length($value) <= 500,
                default        => false,
            };
            if (!$allowed) {
                return false;
            }
        }

        if ($tag === 'div' && isset($all['id'])) {
            $this->panels[$all['id']] = ($this->panels[$all['id']] ?? 0) + 1;
        }
        if ($tag === 'button' && isset($all['popovertarget'])) {
            $this->openers[$all['popovertarget']] = ($this->openers[$all['popovertarget']] ?? 0) + 1;
        }

        return $marks > 0
            && ($tag !== 'div' || isset($all['popover']) === isset($all['id']))
            && ($tag !== 'button' || isset($all['type'], $all['popovertarget']))
            && ($tag !== 'a' || isset($all['href']))
            && ($tag !== 'img' || isset($all['src'], $all['alt']));
    }

    private static function isSet(mixed $set, string $names, int $longestName, string $values): bool
    {
        if (!$set instanceof \stdClass || (array) $set === []) {
            return false;
        }
        foreach ((array) $set as $name => $value) {
            if (!self::matches($names, (string) $name, $longestName) || !self::matches($values, $value, 200)) {
                return false;
            }
        }

        return true;
    }

    /** Every pattern used here allows ASCII only, so bytes are characters. */
    private static function matches(string $pattern, mixed $value, int $longest): bool
    {
        return is_string($value) && strlen($value) <= $longest && preg_match($pattern, $value) === 1;
    }
}
