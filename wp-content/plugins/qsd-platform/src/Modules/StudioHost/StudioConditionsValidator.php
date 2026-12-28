<?php

namespace QSD\Platform\Modules\StudioHost;

/**
 * StudioConditionsValidator — strict shape check of `wex-template-conditions@1`:
 * where on the website a Header or a Footer is shown (WEX ADR 0053). WEX owns
 * the record. Which places exist is the website's to say, not checked here: a
 * place that is gone fits no page.
 */
final class StudioConditionsValidator
{
    public const SCHEMA = 'wex-template-conditions@1';
    public const KINDS  = ['header', 'footer'];

    private const MAX  = 50;
    private const TYPE = '/^[a-z0-9]+(?:[-_][a-z0-9]+)*\z/';

    /** The decoded record when `$json` is well formed and for this template, otherwise null. */
    public static function record(string $json, string $template): ?\stdClass
    {
        $record = strlen($json) > StudioRecordValidator::MAX_BYTES ? null : json_decode($json);

        return self::isRecord($record) && $record->template === $template ? $record : null;
    }

    public static function isRecord(mixed $record): bool
    {
        if (!StudioRecordValidator::hasKeys($record, ['schema', 'template', 'conditions'])
            || $record->schema !== self::SCHEMA
            || !is_string($record->template) || !StudioRecordValidator::isTemplateId($record->template)
            || !is_array($record->conditions) || count($record->conditions) > self::MAX
        ) {
            return false;
        }
        $places = [];
        foreach ($record->conditions as $condition) {
            if (!self::isCondition($condition)) {
                return false;
            }
            $place = json_encode([$condition->where, $condition->type ?? null, $condition->item->id ?? null]);
            if (isset($places[$place])) {
                return false;
            }
            $places[$place] = true;
        }

        return true;
    }

    /** Whether this can be the code of a sort of place. */
    public static function isType(mixed $type): bool
    {
        return is_string($type) && strlen($type) <= 120 && preg_match(self::TYPE, $type) === 1;
    }

    private static function isCondition(mixed $condition): bool
    {
        if (!$condition instanceof \stdClass || !in_array($condition->use ?? null, ['include', 'exclude'], true)) {
            return false;
        }
        if (($condition->where ?? null) === 'site') {
            return StudioRecordValidator::hasKeys($condition, ['use', 'where']);
        }

        return StudioRecordValidator::hasKeys($condition, ['use', 'where', 'type'], ['item'])
            && in_array($condition->where, ['archive', 'singular'], true)
            && self::isType($condition->type)
            && (!property_exists($condition, 'item') || (
                StudioRecordValidator::hasKeys($condition->item, ['id', 'name'])
                && self::isText($condition->item->id, 120)
                && self::isText($condition->item->name, 300)
            ));
    }

    private static function isText(mixed $value, int $longest): bool
    {
        return is_string($value) && $value !== '' && StudioRecordValidator::length($value) <= $longest;
    }
}
