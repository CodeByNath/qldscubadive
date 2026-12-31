<?php

namespace QSD\Platform\Modules\StudioHost\Connections;

use QSD\Platform\Modules\StudioHost\StudioRecordValidator as Records;
use QSD\Platform\Modules\StudioHost\StudioStorageFailure;

/**
 * ConnectionStore — what an administrator decided about each capability, one row
 * each in this site's own options table (`autoload = no`), read and written past
 * the options cache. A write is one statement that compares the row's exact
 * bytes, so of two at once one lands and the other is refused.
 *
 * The row names the website it was decided on: a database copied to another
 * address brings no approval with it. `earlier` holds the decisions before it.
 * It holds no credential and no Platform ID.
 */
final class ConnectionStore
{
    public const PREFIX = 'qsd_studio_connection:';

    private const FIELDS  = ['decision', 'contract', 'terms', 'release', 'by', 'at'];
    private const EARLIER = 20;

    /** @return array{revision: int, site: string, decision: string, contract: string, terms: int, release: ?string, by: int, at: string, earlier: list<array<string, mixed>>}|null null when nothing was decided */
    public function read(string $id): ?array
    {
        $raw = $this->raw($id);

        return $raw === null ? null : self::decode($raw);
    }

    /**
     * @param int $revision the one this decision was made on, 0 when there was none
     * @param array{decision: string, contract: string, terms: int, release: ?string, by: int, at: string} $decided
     */
    public function write(string $id, int $revision, string $site, array $decided): void
    {
        global $wpdb;
        $raw  = $this->raw($id);
        $held = $raw === null ? null : self::decode($raw);
        if (($held['revision'] ?? 0) !== $revision) {
            throw self::changed();
        }
        $earlier = $held === null ? [] : [...$held['earlier'], ['site' => $held['site'], ...array_intersect_key($held, array_flip(self::FIELDS))]];
        $encoded = (string) json_encode(['revision' => $revision + 1, 'site' => $site, ...$decided, 'earlier' => array_slice($earlier, -self::EARLIER)]);
        $written = $raw === null
            ? $wpdb->query($wpdb->prepare(
                "INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'no')",
                self::PREFIX . $id,
                $encoded
            ))
            : $wpdb->query($wpdb->prepare(
                "UPDATE {$wpdb->options} SET option_value = %s WHERE option_name = %s AND BINARY option_value = %s",
                $encoded,
                self::PREFIX . $id,
                $raw
            ));
        if ($written === false) {
            throw new StudioStorageFailure('The decision could not be stored. Please try again.');
        }
        if ($written !== 1) {
            throw self::changed();
        }
    }

    public static function changed(): StudioStorageFailure
    {
        return new StudioStorageFailure('This was changed since you opened it. Look at it again, then decide.', 409);
    }

    private function raw(string $id): ?string
    {
        global $wpdb;
        $raw = $wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name = %s LIMIT 1", self::PREFIX . $id));
        if ($wpdb->last_error !== '') {
            throw new StudioStorageFailure('The approval could not be read.');
        }

        return $raw === null ? null : (string) $raw;
    }

    /** A damaged row is an error, never "not decided", and is never overwritten. */
    private static function decode(string $raw): array
    {
        $row = json_decode($raw);
        if (!Records::hasKeys($row, ['revision', 'site', ...self::FIELDS, 'earlier'])
            || !is_int($row->revision) || $row->revision < 1 || !is_string($row->site)
            || !in_array($row->decision, Connections::DECISIONS, true)
            || !is_string($row->contract) || !is_int($row->terms) || !is_int($row->by) || !is_string($row->at)
            || !is_array($row->earlier)
        ) {
            throw new StudioStorageFailure('The stored approval is damaged and was left untouched.');
        }

        return json_decode($raw, true);
    }
}
