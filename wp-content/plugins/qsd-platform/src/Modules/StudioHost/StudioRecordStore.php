<?php

namespace QSD\Platform\Modules\StudioHost;

/**
 * StudioRecordStore — where the Studio's templates and Foundation colours live:
 * one row per record in this site's own options table (`autoload = no`), so the
 * business scope is the site itself and no browser value can widen it. Drafts
 * are never web-addressable.
 *
 * A row holds an envelope `{revision, saved, published, previous}`. `saved` and
 * `published` are the exact request bytes, kept as strings and never re-encoded;
 * metadata stays outside them. The envelope is ASCII-escaped JSON, so emoji and
 * slashes survive any table charset.
 *
 * Writes are a `$wpdb` compare-and-swap on the whole prior value (the Account
 * repository's pattern), so a write lands completely or not at all and
 * `revision` only rises. Removal keeps the row as a tombstone for that reason.
 *
 * Recovery: `previous.saved` / `previous.published` hold the version each last
 * write replaced. There is no API for them; an administrator restores one from
 * the database. Removal is permanent and clears them.
 */
final class StudioRecordStore
{
    public const TEMPLATE_PREFIX = 'qsd_studio_template:';
    public const PROFILE_KEY     = 'qsd_studio_foundation_profile';
    public const MAX_TEMPLATES   = 500;

    private const MAX_ATTEMPTS = 40;

    /** @return array{saved: ?string, published: ?string} */
    public function read(string $key): array
    {
        [$envelope] = $this->fetch($key);

        return ['saved' => $envelope['saved'], 'published' => $envelope['published']];
    }

    /** Replace the saved or published copy. @return int the new revision */
    public function put(string $key, string $slot, string $json): int
    {
        return $this->commit($key, static function (array $envelope) use ($slot, $json): array {
            if ($envelope[$slot] !== null) {
                $envelope['previous'][$slot] = $envelope[$slot];
            }
            $envelope[$slot] = $json;

            return $envelope;
        });
    }

    /** Delete both copies of one record. @return int the new revision */
    public function remove(string $key): int
    {
        return $this->commit($key, static fn(array $envelope): array => [
            'revision'  => $envelope['revision'],
            'saved'     => null,
            'published' => null,
            'previous'  => [],
        ]);
    }

    /**
     * Every template's saved copy (published when never saved). A damaged row is
     * left out rather than hiding the rest.
     *
     * @return string[] exact stored JSON
     */
    public function templates(): array
    {
        $records = [];
        foreach ($this->templateRows() as $raw) {
            $envelope = $this->decode($raw);
            $json     = $envelope === null ? null : ($envelope['saved'] ?? $envelope['published']);
            if ($json !== null) {
                $records[] = $json;
            }
        }

        return $records;
    }

    /** @return string[] raw envelopes */
    private function templateRows(): array
    {
        global $wpdb;
        $rows = $wpdb->get_col($wpdb->prepare(
            "SELECT option_value FROM {$wpdb->options} WHERE option_name LIKE %s ORDER BY option_name",
            $wpdb->esc_like(self::TEMPLATE_PREFIX) . '%'
        ));
        if ($wpdb->last_error !== '') {
            throw new StudioStorageFailure('The templates could not be read.');
        }

        return $rows;
    }

    /** @return array{0: array<string, mixed>, 1: ?string} [envelope, exact stored bytes or null] */
    private function fetch(string $key): array
    {
        global $wpdb;
        $raw = $wpdb->get_var($wpdb->prepare(
            "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s LIMIT 1",
            $key
        ));
        // A failed read must never look like "nothing stored": WEX would then save over it.
        if ($wpdb->last_error !== '') {
            throw new StudioStorageFailure('The record could not be read.');
        }
        if ($raw === null) {
            return [['revision' => 0, 'saved' => null, 'published' => null, 'previous' => []], null];
        }
        $envelope = $this->decode((string) $raw);
        if ($envelope === null) {
            throw new StudioStorageFailure('The stored record is damaged and was left untouched.');
        }

        return [$envelope, (string) $raw];
    }

    /** @return array<string, mixed>|null */
    private function decode(string $raw): ?array
    {
        $envelope = json_decode($raw, true);
        $valid    = is_array($envelope)
            && is_int($envelope['revision'] ?? null)
            && is_array($envelope['previous'] ?? null)
            && array_key_exists('saved', $envelope) && ($envelope['saved'] === null || is_string($envelope['saved']))
            && array_key_exists('published', $envelope) && ($envelope['published'] === null || is_string($envelope['published']));

        return $valid ? $envelope : null;
    }

    /** @param \Closure(array<string, mixed>): array<string, mixed> $mutate */
    private function commit(string $key, \Closure $mutate): int
    {
        global $wpdb;

        for ($attempt = 0; $attempt < self::MAX_ATTEMPTS; $attempt++) {
            [$envelope, $raw] = $this->fetch($key);
            $next = $mutate($envelope);
            // Only a template coming into being counts; tombstones never use up the limit.
            if (str_starts_with($key, self::TEMPLATE_PREFIX)
                && $envelope['saved'] === null && $envelope['published'] === null
                && ($next['saved'] !== null || $next['published'] !== null)
                && count($this->templates()) >= self::MAX_TEMPLATES
            ) {
                throw new StudioStorageFailure('The template limit has been reached.');
            }
            $next['revision'] = $envelope['revision'] + 1;
            $encoded = json_encode($next);
            if ($encoded === false) {
                throw new StudioStorageFailure('The record could not be encoded.');
            }

            $affected = $raw === null
                ? $wpdb->query($wpdb->prepare(
                    "INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'no')",
                    $key,
                    $encoded
                ))
                : $wpdb->query($wpdb->prepare(
                    "UPDATE {$wpdb->options} SET option_value = %s WHERE option_name = %s AND BINARY option_value = %s",
                    $encoded,
                    $key,
                    $raw
                ));

            if ($affected === 1) {
                return $next['revision'];
            }
            if ($affected === false) {
                throw new StudioStorageFailure('The record could not be written.');
            }

            usleep(random_int(500, 20000)); // Lost the race: retry against the fresh row.
        }

        throw new StudioStorageFailure('The record is busy. Please try again.');
    }
}
