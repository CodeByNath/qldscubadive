<?php

namespace QSD\Platform\Modules\StudioHost;

use QSD\Platform\Modules\StudioHost\Website\WebsiteVersion;

/**
 * StudioRecordStore — where the Studio's templates and Foundation colours live,
 * in this site's own options table (`autoload = no`), so the business scope is
 * the site itself and no browser value can widen it. Drafts are never
 * web-addressable.
 *
 * A record's row is `{revision, saved, published}`. `saved` and `published` are
 * the exact request bytes, kept as strings; the envelope is ASCII-escaped, so
 * emoji and slashes survive any table charset.
 *
 * A published copy may have a website version (`WebsiteVersion`), in its own
 * `qsd_studio_website:` row. It names the digest of the record it was made from
 * and counts only while that is the published record; any other is as good as
 * none, so putting an earlier record back by hand can never show the wrong page.
 *
 * Every write is one database transaction with the record's row locked, under
 * one per-site database lock, so the limits hold between concurrent writers, and
 * is still a compare-and-swap on the prior bytes. Each statement also requires
 * that this connection still holds the site lock: WordPress reconnects silently,
 * and what follows a lost transaction must not be stored without the rest of it.
 * A row that does not validate, or names another template, is never overwritten.
 *
 * A version 1 Foundation profile never replaces a version 2 one in the same copy:
 * a Studio page opened before the change would remove its settings.
 *
 * Limits come from measurement: validating and re-encoding the densest legal
 * template costs PHP about 11.5 bytes of memory per byte, so 4 MiB of live
 * envelopes keeps the unpaginated list near 46 MiB. `StudioMemoryGuard` refuses
 * a list that the request serving it has no room for.
 *
 * Removal keeps a small tombstone so revisions only rise; an id that never
 * existed leaves nothing behind.
 *
 * Recovery is one step, not a history: a separate `qsd_studio_prev:` row holds
 * the copy last replaced, a published one with its website version. It is part
 * of the same transaction. No route reads it; an administrator restores it from
 * the database. Removal deletes it.
 */
final class StudioRecordStore
{
    public const TEMPLATE_PREFIX = 'qsd_studio_template:';
    public const PROFILE_KEY     = 'qsd_studio_foundation_profile';
    public const PREVIOUS_PREFIX = 'qsd_studio_prev:';
    public const WEBSITE_PREFIX  = 'qsd_studio_website:';

    public const MAX_RECORD_BYTES = 262_144;
    public const MAX_LIVE_BYTES   = 4_194_304;
    public const MAX_TEMPLATES    = 200;

    private const BATCH        = 20;
    private const LOCK_SECONDS = 5;

    /** How a tombstone envelope reads. Payload quotes are escaped, so no payload can look like this. */
    private const TOMBSTONE = '"saved":null,"published":null}';

    /** True only on the connection that took the site lock, so not after a silent reconnection. */
    private const STILL_LOCKED = 'IS_USED_LOCK(%s) = CONNECTION_ID()';

    /** The site lock's name while a write is under way. */
    private ?string $lock = null;

    public function __construct(private StudioMemoryGuard $memory = new StudioMemoryGuard()) {}

    /** @return array{saved: ?string, published: ?string} */
    public function read(string $key): array
    {
        [$envelope] = $this->fetch($key);

        return ['saved' => $envelope['saved'], 'published' => $envelope['published']];
    }

    /**
     * The published copy and its website version, read together. `version` is
     * null when there is none for exactly this record.
     *
     * @return array{record: ?string, version: ?string}
     */
    public function published(string $key): array
    {
        global $wpdb;
        $record = null;
        $row    = null;
        foreach ($this->rows(
            "SELECT option_name, option_value FROM {$wpdb->options} WHERE option_name IN (%s, %s)",
            $key,
            self::WEBSITE_PREFIX . $key
        ) as $found) {
            if ((string) $found->option_name !== $key) {
                $row = (string) $found->option_value;
                continue;
            }
            $envelope = $this->decode($key, (string) $found->option_value) ?? throw $this->damaged();
            $record   = $envelope['published'];
        }

        return ['record' => $record, 'version' => $this->versionFor($record, $row)];
    }

    /** @return string[] keys of the records that may have a website version; `published()` says whether they do */
    public function websiteKeys(): array
    {
        global $wpdb;

        return array_map(
            static fn(object $row): string => substr((string) $row->option_name, strlen(self::WEBSITE_PREFIX)),
            $this->rows(
                "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s ORDER BY option_name",
                $wpdb->esc_like(self::WEBSITE_PREFIX) . '%'
            )
        );
    }

    /**
     * Replace the saved or published copy. A published one is stored together
     * with its website version, or refused without one where the slot has one.
     *
     * @return int the new revision
     */
    public function put(string $key, string $slot, string $json, ?string $version = null): int
    {
        if (strlen($json) > self::MAX_RECORD_BYTES) {
            throw new StudioStorageFailure('That record is too large to store.');
        }

        return $this->locked(function () use ($key, $slot, $json, $version): int {
            [$envelope, $raw] = $this->fetch($key);
            if ($key === self::PROFILE_KEY
                && $envelope[$slot] !== null
                && StudioRecordValidator::isProfileStepBack($envelope[$slot], $json)
            ) {
                throw new StudioStorageFailure('These settings were saved by a newer Studio. Reload the page and try again.', 409);
            }
            $next = $envelope;
            $next[$slot] = $json;
            $next['revision']++;
            $encoded = $this->encode($next);

            if (str_starts_with($key, self::TEMPLATE_PREFIX)) {
                $this->assertWithinLimits($envelope, (string) $raw, $encoded);
            }
            $copies = [$slot => $envelope[$slot]];
            if ($slot === 'published') {
                $row     = $this->value(self::WEBSITE_PREFIX . $key);
                $current = $this->versionFor($envelope['published'], $row);
                if ($version === null && $current !== null) {
                    throw new StudioStorageFailure('This is published for the website by a newer Studio. Reload the page and try again.', 409);
                }
                $copies['version'] = $current;
                if ($version !== null) {
                    $this->swap(self::WEBSITE_PREFIX . $key, $row, $this->encode(['version' => $version]));
                } elseif ($row !== null) {
                    $this->drop(self::WEBSITE_PREFIX . $key);
                }
            }
            if ($envelope[$slot] !== null) {
                $this->keepPrevious($key, $copies);
            }
            $this->swap($key, $raw, $encoded);

            return $next['revision'];
        });
    }

    /** Delete both copies of one record and its website version. @return int the record's revision */
    public function remove(string $key): int
    {
        return $this->locked(function () use ($key): int {
            [$envelope, $raw] = $this->fetch($key);
            $revision = $envelope['revision'];
            if ($envelope['saved'] !== null || $envelope['published'] !== null) {
                $revision++;
                $this->swap($key, $raw, $this->encode(['revision' => $revision, 'saved' => null, 'published' => null]));
            }
            $this->drop(self::WEBSITE_PREFIX . $key);
            $this->drop(self::PREVIOUS_PREFIX . $key);

            return $revision;
        });
    }

    /**
     * Every live template's saved copy (published when never saved), read in
     * batches. A damaged row is left out rather than hiding the rest.
     *
     * Each batch is measured before it is read, and the read itself takes no row
     * that has grown since, so what arrives never exceeds what was checked
     * against the limits and this request's memory. Batches are separate reads,
     * so writers can still change the sum; past a limit the list fails closed.
     *
     * @return \Generator<int, string> exact stored JSON
     */
    public function templates(): \Generator
    {
        global $wpdb;
        $after = self::TEMPLATE_PREFIX;
        $bytes = 0;
        $seen  = 0;
        do {
            $sizes = $this->rows(
                "SELECT option_name, OCTET_LENGTH(option_value) AS bytes FROM {$wpdb->options}
                  WHERE option_name LIKE %s AND option_name > %s AND option_value NOT LIKE %s
                  ORDER BY option_name LIMIT %d",
                $wpdb->esc_like(self::TEMPLATE_PREFIX) . '%',
                $after,
                '%' . $wpdb->esc_like(self::TOMBSTONE),
                self::BATCH
            );
            if ($sizes === []) {
                break;
            }
            $batch = 0;
            $match = [];
            foreach ($sizes as $size) {
                $after  = (string) $size->option_name;
                $batch += (int) $size->bytes;
                array_push($match, $after, (int) $size->bytes);
            }
            $seen += count($sizes);
            if ($bytes + $batch > self::MAX_LIVE_BYTES || $seen > self::MAX_TEMPLATES) {
                throw $this->changed();
            }
            $this->memory->assertRoom($batch, $bytes);

            $rows = $this->rows(
                "SELECT option_name, option_value FROM {$wpdb->options}
                  WHERE " . implode(' OR ', array_fill(0, count($sizes), '(option_name = %s AND OCTET_LENGTH(option_value) <= %d)')) . '
                  ORDER BY option_name',
                ...$match
            );
            if (count($rows) !== count($sizes)) {
                throw $this->changed();
            }
            foreach ($rows as $row) {
                $size = strlen((string) $row->option_value);
                $this->memory->assertRoom($size, $bytes);
                $bytes   += $size;
                $envelope = $this->decode((string) $row->option_name, (string) $row->option_value);
                $json     = $envelope === null ? null : ($envelope['saved'] ?? $envelope['published']);
                if ($json !== null) {
                    yield $json;
                }
            }
            unset($rows, $row, $envelope, $json);
        } while (count($sizes) === self::BATCH);

        if ($bytes > 0) {
            $this->memory->assertRoom(0, $bytes);
        }
    }

    /** @return object[] */
    private function rows(string $sql, mixed ...$values): array
    {
        global $wpdb;
        $rows = $wpdb->get_results($wpdb->prepare($sql, ...$values));
        if ($wpdb->last_error !== '' || !is_array($rows)) {
            throw new StudioStorageFailure('The templates could not be read.');
        }

        return $rows;
    }

    private function changed(): StudioStorageFailure
    {
        return new StudioStorageFailure('The templates changed while being listed. Please try again.');
    }

    /** Growth past either limit is refused; shrinking or rewriting at the limit is not. */
    private function assertWithinLimits(array $envelope, string $raw, string $encoded): void
    {
        global $wpdb;
        $creating = $envelope['saved'] === null && $envelope['published'] === null;
        if (!$creating && strlen($encoded) <= strlen($raw)) {
            return;
        }
        $live = $wpdb->get_row($wpdb->prepare(
            "SELECT COUNT(*) AS records, COALESCE(SUM(OCTET_LENGTH(option_value)), 0) AS bytes
               FROM {$wpdb->options} WHERE option_name LIKE %s AND option_value NOT LIKE %s",
            $wpdb->esc_like(self::TEMPLATE_PREFIX) . '%',
            '%' . $wpdb->esc_like(self::TOMBSTONE)
        ));
        if ($wpdb->last_error !== '' || $live === null) {
            throw new StudioStorageFailure('The storage limit could not be checked.');
        }
        if ($creating && (int) $live->records >= self::MAX_TEMPLATES) {
            throw new StudioStorageFailure('The template limit has been reached. Delete a template first.');
        }
        $total = (int) $live->bytes - ($creating ? 0 : strlen($raw)) + strlen($encoded);
        if ($total > self::MAX_LIVE_BYTES) {
            throw new StudioStorageFailure('Template storage is full. Delete or shrink a template first.');
        }
    }

    /** @param array<string, ?string> $copies by slot, and `version` with a published one */
    private function keepPrevious(string $key, array $copies): void
    {
        $name     = self::PREVIOUS_PREFIX . $key;
        $raw      = $this->value($name);
        $previous = $raw === null ? [] : json_decode($raw, true);
        $previous = array_filter([...(is_array($previous) ? $previous : []), ...$copies], 'is_string');
        $encoded  = $this->encode($previous);
        if ($encoded !== $raw) {
            $this->swap($name, $raw, $encoded);
        }
    }

    /** The website version in `$row` when it was made from exactly `$record`. */
    private function versionFor(?string $record, ?string $row): ?string
    {
        $version = $record === null || $row === null ? null : (json_decode($row, true)['version'] ?? null);
        $made    = is_string($version) ? json_decode($version, false, 300) : null;

        return $made instanceof \stdClass && ($made->record ?? null) === WebsiteVersion::digest((string) $record) ? $version : null;
    }

    /** One row's exact bytes, locked until this write ends; null when there is no such row. */
    private function value(string $name): ?string
    {
        global $wpdb;
        $raw = $wpdb->get_var($wpdb->prepare(
            "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s LIMIT 1" . ($this->lock === null ? '' : ' FOR UPDATE'),
            $name
        ));
        // A failed read must never look like "nothing stored": WEX would then save over it.
        if ($wpdb->last_error !== '') {
            throw new StudioStorageFailure('The record could not be read.');
        }

        return $raw === null ? null : (string) $raw;
    }

    private function damaged(): StudioStorageFailure
    {
        return new StudioStorageFailure('The stored record is damaged and was left untouched.');
    }

    /** @return array{0: array{revision: int, saved: ?string, published: ?string}, 1: ?string} [envelope, exact stored bytes or null] */
    private function fetch(string $key): array
    {
        $raw = $this->value($key);
        if ($raw === null) {
            return [['revision' => 0, 'saved' => null, 'published' => null], null];
        }

        return [$this->decode($key, $raw) ?? throw $this->damaged(), $raw];
    }

    /** Null unless the envelope is well formed and each copy is a valid record belonging to this key. */
    private function decode(string $key, string $raw): ?array
    {
        $envelope = json_decode($raw, true);
        if (!is_array($envelope)
            || array_keys($envelope) !== ['revision', 'saved', 'published']
            || !is_int($envelope['revision']) || $envelope['revision'] < 1
        ) {
            return null;
        }
        foreach ([$envelope['saved'], $envelope['published']] as $json) {
            if ($json !== null && !(is_string($json) && $this->belongs($key, $json))) {
                return null;
            }
        }

        return $envelope;
    }

    private function belongs(string $key, string $json): bool
    {
        if (strlen($json) > self::MAX_RECORD_BYTES) {
            return false;
        }
        if ($key === self::PROFILE_KEY) {
            return StudioRecordValidator::profile($json) !== null;
        }
        $record = StudioRecordValidator::template($json, true);

        return $record !== null && self::TEMPLATE_PREFIX . $record->id === $key;
    }

    private function encode(array $value): string
    {
        $encoded = json_encode($value);
        if ($encoded === false) {
            throw new StudioStorageFailure('The record could not be encoded.');
        }

        return $encoded;
    }

    private function swap(string $name, ?string $raw, string $encoded): void
    {
        global $wpdb;
        $affected = $raw === null
            ? $wpdb->query($wpdb->prepare(
                "INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload)
                 SELECT %s, %s, 'no' FROM DUAL WHERE " . self::STILL_LOCKED,
                $name,
                $encoded,
                (string) $this->lock
            ))
            : $wpdb->query($wpdb->prepare(
                "UPDATE {$wpdb->options} SET option_value = %s WHERE option_name = %s AND BINARY option_value = %s AND " . self::STILL_LOCKED,
                $encoded,
                $name,
                $raw,
                (string) $this->lock
            ));
        // An identical value is no change to the database, and no failure.
        if ($affected !== 1 && !($affected === 0 && $encoded === $raw && $this->value($name) === $raw)) {
            throw new StudioStorageFailure('The record could not be written.');
        }
    }

    /** Delete one row that belongs to a record; none there is no failure. */
    private function drop(string $name): void
    {
        global $wpdb;
        if ($wpdb->query($wpdb->prepare(
            "DELETE FROM {$wpdb->options} WHERE option_name = %s AND " . self::STILL_LOCKED,
            $name,
            (string) $this->lock
        )) === false) {
            throw new StudioStorageFailure('The record could not be deleted.');
        }
    }

    /**
     * Runs one write: all of it is stored, or none.
     *
     * @template T
     * @param \Closure(): T $action
     * @return T
     */
    private function locked(\Closure $action): mixed
    {
        global $wpdb;
        // MySQL lock names are server-wide and at most 64 characters.
        $lock = 'qsd_studio_' . md5((defined('DB_NAME') ? DB_NAME : '') . $wpdb->options);
        if ((int) $wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s, %d)', $lock, self::LOCK_SECONDS)) !== 1) {
            throw new StudioStorageFailure('Studio storage is busy. Please try again.');
        }
        $this->lock = $lock;
        $stored     = false;
        try {
            if ($wpdb->query('START TRANSACTION') === false) {
                throw new StudioStorageFailure('The record could not be written.');
            }
            $result = $action();
            $stored = $wpdb->query('COMMIT') !== false;
        } finally {
            if (!$stored) {
                $wpdb->query('ROLLBACK');
            }
            $this->lock = null;
            // Only the connection that took the lock can release it, so this also
            // shows that the transaction just committed was the one begun above.
            $released = (int) $wpdb->get_var($wpdb->prepare('SELECT RELEASE_LOCK(%s)', $lock)) === 1;
        }
        if (!$stored || !$released) {
            throw new StudioStorageFailure('The record could not be confirmed as stored. Reload the page to see what is.');
        }

        return $result;
    }
}
