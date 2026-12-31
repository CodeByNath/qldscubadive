<?php

namespace QSD\Platform\Modules\StudioHost;

/**
 * StudioRecordValidator — strict shape checks for the two WEX-owned records QSD
 * stores: `wex-template-configuration@2` (and `@1`, read) and
 * `wex-foundation-profile@1` and `@2` (WEX ADR 0050). WEX owns both shapes; this
 * mirrors them so QSD never confirms a record WEX would refuse to load. Which
 * Foundation settings exist is WEX's to check: only their shape is checked here,
 * so WEX can add one without a change in QSD.
 *
 * It only inspects. JSON is decoded to objects (never arrays) so `{}` and `[]`
 * stay distinct, and the caller stores the original bytes, not a re-encoding.
 * String lengths are counted as the browser counts them (UTF-16 units).
 */
final class StudioRecordValidator
{
    public const TEMPLATE_SCHEMA       = 'wex-template-configuration@2';
    public const FIRST_TEMPLATE_SCHEMA = 'wex-template-configuration@1';
    public const PROFILE_SCHEMA        = 'wex-foundation-profile@2';
    public const FIRST_PROFILE_SCHEMA  = 'wex-foundation-profile@1';
    public const MAX_BYTES             = StudioRecordStore::MAX_RECORD_BYTES;

    private const CODE       = '/^[a-z0-9]+(?:-[a-z0-9]+)*$/D';
    private const CHOSEN     = '/^[a-z0-9][a-z0-9-]*$/D';
    private const SETTING    = '/^[a-z][a-z0-9]*(?:-[a-z0-9]+)*$/D';
    private const SCOPES     = ['all', 'desktop', 'tablet', 'mobile'];
    private const MAX_LEVEL  = 64;
    private const ELEMENT_ID = '/^el-[a-z2-7]{16}$/D';
    private const LINK       = '~^(?:https?://[^\s\\\\/?#]+[^\s\\\\]*|mailto:[^\s\\\\@]+@[^\s\\\\@]+|tel:\+?[0-9().-]+|/(?!/)[^\s\\\\]*|#[^\s\\\\]+)$~iuD';
    private const COLOUR     = '/^#[0-9a-f]{6}$/D';
    private const COLOURS    = [
        'accent', 'accent-dark', 'accent-light',
        'black', 'dark', 'dark-grey',
        'white', 'light', 'light-grey',
        'yellow', 'yellow-dark', 'yellow-light',
        'green', 'green-dark', 'green-light',
        'red', 'red-dark', 'red-light',
    ];

    public static function isTemplateId(string $id): bool
    {
        return strlen($id) <= 120 && preg_match(self::CODE, $id) === 1;
    }

    /** The decoded record when `$json` is a well-formed template, otherwise null. */
    public static function template(string $json, bool $allowFirstSchema = false): ?\stdClass
    {
        $record = self::decode($json);
        if ($record === null) {
            return null;
        }

        $schema = $record->schema ?? null;
        $first  = $allowFirstSchema && $schema === self::FIRST_TEMPLATE_SCHEMA;
        if (!$first && $schema !== self::TEMPLATE_SCHEMA) {
            return null;
        }
        $rootKey = $first ? 'root' : 'roots';
        if (!self::hasKeys($record, ['schema', 'id', 'kind', $rootKey], ['name'])) {
            return null;
        }
        if (!is_string($record->id) || !self::isTemplateId($record->id) || !self::isCode($record->kind)) {
            return null;
        }
        if (property_exists($record, 'name') && !self::isName($record->name)) {
            return null;
        }

        $roots = $first ? [$record->root] : $record->roots;
        if (!is_array($roots) || $roots === []) {
            return null;
        }
        $seen = [];
        foreach ($roots as $root) {
            if (!self::isElement($root, $seen)) {
                return null;
            }
        }

        return $record;
    }

    /** The decoded record when `$json` is a well-formed Foundation profile, otherwise null. */
    public static function profile(string $json): ?\stdClass
    {
        $record = self::decode($json);
        if ($record === null) {
            return null;
        }
        $schema = $record->schema ?? null;
        $first  = $schema === self::FIRST_PROFILE_SCHEMA;
        if ((!$first && $schema !== self::PROFILE_SCHEMA)
            || !self::hasKeys($record, ['schema', 'colours'], $first ? ['custom'] : ['custom', 'settings'])
            || !$record->colours instanceof \stdClass
            || (property_exists($record, 'settings') && !self::isSettings($record->settings))
        ) {
            return null;
        }
        foreach ((array) $record->colours as $name => $value) {
            if (!in_array((string) $name, self::COLOURS, true) || !self::matches(self::COLOUR, $value)) {
                return null;
            }
        }
        if (!property_exists($record, 'custom')) {
            return $record;
        }
        if (!is_array($record->custom)) {
            return null;
        }
        $seen = [];
        foreach ($record->custom as $swatch) {
            if (!$swatch instanceof \stdClass
                || !self::hasKeys($swatch, ['id', 'group', 'name', 'value'])
                || !self::matches(self::CHOSEN_SWATCH, $swatch->id)
                || isset($seen[$swatch->id])
                || !in_array($swatch->group, ['base', 'system'], true)
                || !is_string($swatch->name) || self::trim($swatch->name) === ''
                || !self::matches(self::COLOUR, $swatch->value)
            ) {
                return null;
            }
            $seen[$swatch->id] = true;
        }

        return $record;
    }

    /** True when `$incoming` would replace a version 2 profile with an older one, losing its settings. */
    public static function isProfileStepBack(string $stored, string $incoming): bool
    {
        return self::profile($stored)?->schema === self::PROFILE_SCHEMA
            && self::profile($incoming)?->schema !== self::PROFILE_SCHEMA;
    }

    private const CHOSEN_SWATCH = '/^[a-z0-9-]+$/D';

    /** Target, then scope, then property, then the chosen code. No level is ever empty. */
    private static function isSettings(mixed $settings): bool
    {
        if (!self::isLevel($settings)) {
            return false;
        }
        foreach ((array) $settings as $target => $scopes) {
            if (!self::isSettingKey((string) $target) || !self::isLevel($scopes)) {
                return false;
            }
            foreach ((array) $scopes as $scope => $choices) {
                if (!in_array((string) $scope, self::SCOPES, true) || !self::isLevel($choices)) {
                    return false;
                }
                foreach ((array) $choices as $property => $code) {
                    if (!self::isSettingKey((string) $property) || !self::matches(self::CHOSEN, $code) || strlen($code) > 120) {
                        return false;
                    }
                }
            }
        }

        return true;
    }

    private static function isLevel(mixed $value): bool
    {
        $count = $value instanceof \stdClass ? count((array) $value) : 0;

        return $count >= 1 && $count <= self::MAX_LEVEL;
    }

    private static function isSettingKey(string $key): bool
    {
        return strlen($key) <= 120 && self::matches(self::SETTING, $key);
    }

    private static function decode(string $json): ?\stdClass
    {
        if (strlen($json) > self::MAX_BYTES) {
            return null;
        }
        $value = json_decode($json);

        return json_last_error() === JSON_ERROR_NONE && $value instanceof \stdClass ? $value : null;
    }

    /** An object with every required key present, and nothing outside required + optional. */
    public static function hasKeys(mixed $object, array $required, array $optional = []): bool
    {
        if (!$object instanceof \stdClass) {
            return false;
        }
        $keys = array_map('strval', array_keys((array) $object));

        return array_diff($required, $keys) === [] && array_diff($keys, $required, $optional) === [];
    }

    /** @param array<string, bool> $seen element ids already used in this record */
    private static function isElement(mixed $element, array &$seen): bool
    {
        if (!$element instanceof \stdClass
            || !self::hasKeys($element, ['id', 'type', 'settings', 'children'], ['label', 'content', 'link'])
            || !self::matches(self::ELEMENT_ID, $element->id)
            || isset($seen[$element->id])
            || !self::isCode($element->type)
            || !$element->settings instanceof \stdClass
            || !is_array($element->children)
        ) {
            return false;
        }
        $seen[$element->id] = true;

        if (property_exists($element, 'label') && !self::isName($element->label)) {
            return false;
        }
        if (property_exists($element, 'content') && !self::isContent($element->content)) {
            return false;
        }
        if (property_exists($element, 'link')
            && !self::isLink($element->link)
        ) {
            return false;
        }
        foreach ((array) $element->settings as $scope => $choices) {
            if (!in_array((string) $scope, self::SCOPES, true) || !$choices instanceof \stdClass) {
                return false;
            }
            foreach ((array) $choices as $property => $code) {
                if (!self::isCode((string) $property) || !self::matches(self::CHOSEN, $code) || strlen($code) > 120) {
                    return false;
                }
            }
        }
        foreach ($element->children as $child) {
            if (!self::isElement($child, $seen)) {
                return false;
            }
        }

        return true;
    }

    private static function isContent(mixed $content): bool
    {
        if (!$content instanceof \stdClass || ($content->kind ?? null) !== 'static') {
            return false;
        }
        if (self::hasKeys($content, ['kind', 'text'], ['hover'])) {
            // `hover`: the words there while it is pointed at (WEX ADR 0061).
            return self::isWords($content->text) && (!property_exists($content, 'hover') || self::isWords($content->hover));
        }
        if (!self::hasKeys($content, ['kind', 'image'])) {
            return false;
        }
        $image = $content->image;

        return $image instanceof \stdClass
            && self::hasKeys($image, ['src', 'alt'])
            && is_string($image->alt) && self::length($image->alt) <= 500
            && self::isPicture($image->src);
    }

    private static function isWords(mixed $value): bool
    {
        return is_string($value) && $value !== '' && self::length($value) <= 5000;
    }

    /** Where a link may go. Also the rule for a website version's links. */
    public static function isLink(mixed $value): bool
    {
        return self::matches(self::LINK, $value) && self::length($value) <= 2048;
    }

    /** Where a picture may come from: https only. */
    public static function isPicture(mixed $value): bool
    {
        return is_string($value) && self::length($value) <= 2048
            && preg_match('~^https://[^\s/?#]+(?:[/?#].*)?$~isuD', $value) === 1;
    }

    private static function isCode(mixed $value): bool
    {
        return is_string($value) && self::isTemplateId($value);
    }

    private static function isName(mixed $value): bool
    {
        if (!is_string($value)) {
            return false;
        }
        $length = self::length(self::trim($value));

        return $length >= 1 && $length <= 80;
    }

    private static function matches(string $pattern, mixed $value): bool
    {
        return is_string($value) && preg_match($pattern, $value) === 1;
    }

    private static function trim(string $value): string
    {
        return (string) preg_replace('/^[\s\x{FEFF}]+|[\s\x{FEFF}]+$/u', '', $value);
    }

    /** In UTF-16 units, as the browser counts. */
    public static function length(string $value): int
    {
        return (int) preg_match_all('/./su', $value) + (int) preg_match_all('/[\x{10000}-\x{10FFFF}]/u', $value);
    }
}
