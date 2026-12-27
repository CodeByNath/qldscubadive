<?php

namespace QSD\Platform\Modules\StudioHost;

use QSD\Platform\Modules\StudioHost\Http\StudioMediaController;
use QSD\Platform\Modules\StudioHost\Website\WebsiteVersion;

/**
 * StudioStorageDiagnostic — the storage half of the staging diagnostic: what
 * this server gives `StudioRecordStore` and `StudioMediaController` to work
 * with. Printed by `app/cli/studio-staging-diagnostic.php` only.
 *
 * The output is public (CI run summary), so it holds numbers, booleans and
 * fixed words: never a path, name, address, record or error text.
 *
 * It writes nothing. The one side effect is a dedicated advisory lock, never
 * the store's own, released before returning.
 *
 * It runs in the command-line PHP, whose limits may differ from the web
 * server's. Anything it cannot establish is reported as `unknown`.
 */
final class StudioStorageDiagnostic
{
    private const UNKNOWN = 'unknown';

    /** Free memory `StudioMemoryGuard` asks for before a full template list. */
    private const LIST_BYTES = StudioMemoryGuard::PER_BYTE * StudioRecordStore::MAX_LIVE_BYTES + StudioMemoryGuard::RESERVE;

    /**
     * Upper bound of one write, that of the recovery row: old and new, each with
     * two copies of a record and a website version, each byte at most 4 after
     * JSON then SQL escaping; plus the statement.
     */
    private const WRITE_BYTES = 8 * (2 * StudioRecordStore::MAX_RECORD_BYTES + WebsiteVersion::MAX_BYTES) + 4096;

    /** @param int $baseline memory in use once WordPress had loaded */
    public static function report(int $baseline): array
    {
        global $wpdb;
        // A failing query must not print its SQL into the public summary.
        $suppressed = $wpdb->suppress_errors(true);
        try {
            return [
                'cliMemory'       => self::attempt(static fn(): array => self::memory((string) ini_get('memory_limit'), $baseline)),
                'wordpressMemory' => self::attempt(self::wordpressMemory(...)),
                'webMemory'       => self::UNKNOWN,
                'database'        => self::attempt(self::database(...)),
                'lock'            => self::attempt(self::lock(...)),
                'pictures'        => self::attempt(self::pictures(...)),
            ];
        } finally {
            $wpdb->suppress_errors($suppressed);
        }
    }

    /** @param \Closure(): array $check */
    private static function attempt(\Closure $check): array|string
    {
        try {
            return $check();
        } catch (\Throwable) {
            return self::UNKNOWN;
        }
    }

    public static function memory(string $configured, int $baseline): array
    {
        $limit     = wp_convert_hr_to_bytes($configured);
        $unlimited = $limit === -1;
        $known     = $unlimited || $limit > 0;
        $headroom  = $limit > 0 ? $limit - $baseline : null;

        return [
            'sapi'              => PHP_SAPI,
            'limitBytes'        => $unlimited ? 'unlimited' : ($known ? $limit : self::UNKNOWN),
            'baselineBytes'     => $baseline,
            'headroomBytes'     => $unlimited ? 'unlimited' : ($headroom ?? self::UNKNOWN),
            'fullListNeeds'     => self::LIST_BYTES,
            'fullListFitsInCli' => $known ? $unlimited || $headroom >= self::LIST_BYTES : self::UNKNOWN,
        ];
    }

    /** What WordPress asks for. The web server may enforce something else. */
    private static function wordpressMemory(): array
    {
        $bytes = static fn(string $name): int|string => defined($name)
            ? wp_convert_hr_to_bytes((string) constant($name))
            : self::UNKNOWN;

        return [
            'configuredBytes'      => $bytes('WP_MEMORY_LIMIT'),
            'configuredAdminBytes' => $bytes('WP_MAX_MEMORY_LIMIT'),
            'provesWebLimit'       => false,
        ];
    }

    private static function database(): array
    {
        global $wpdb;
        $packet = self::number('SELECT @@max_allowed_packet');
        $column = $wpdb->get_row("SHOW COLUMNS FROM {$wpdb->options} LIKE 'option_value'");
        $type   = strtolower((string) ($column->Type ?? ''));
        $live   = self::liveTemplates();

        return [
            'packetBytes'            => $packet ?? self::UNKNOWN,
            'largestWriteBytes'      => self::WRITE_BYTES,
            'largestWriteFits'       => $packet === null ? self::UNKNOWN : $packet >= self::WRITE_BYTES,
            'columnHoldsLargestRow'  => $type === '' ? self::UNKNOWN : in_array($type, ['longtext', 'mediumtext'], true),
            'templateBytesRemaining' => $live === null ? self::UNKNOWN : max(0, StudioRecordStore::MAX_LIVE_BYTES - (int) $live->bytes),
            'templatesRemaining'     => $live === null ? self::UNKNOWN : max(0, StudioRecordStore::MAX_TEMPLATES - (int) $live->records),
            'diskQuota'              => self::UNKNOWN,
        ];
    }

    /** Totals only, counted the way `StudioRecordStore` counts its limits: deleted templates excluded. */
    private static function liveTemplates(): ?object
    {
        global $wpdb;
        $live = $wpdb->get_row($wpdb->prepare(
            "SELECT COUNT(*) AS records, COALESCE(SUM(OCTET_LENGTH(option_value)), 0) AS bytes
               FROM {$wpdb->options} WHERE option_name LIKE %s AND option_value NOT LIKE %s",
            $wpdb->esc_like(StudioRecordStore::TEMPLATE_PREFIX) . '%',
            '%' . $wpdb->esc_like('"saved":null,"published":null}')
        ));

        return $wpdb->last_error === '' ? $live : null;
    }

    /** One connection cannot show that a second one is kept out. */
    private static function lock(): array
    {
        global $wpdb;
        $name     = 'qsd_studio_diagnostic_' . md5((defined('DB_NAME') ? DB_NAME : '') . $wpdb->options);
        $query    = static fn(string $sql): ?int => self::number($wpdb->prepare($sql, $name));
        $acquired = $query('SELECT GET_LOCK(%s, 0)');
        $held     = null;
        $released = null;
        if ($acquired === 1) {
            try {
                $held = $query('SELECT IS_USED_LOCK(%s) = CONNECTION_ID()');
            } finally {
                $released = $query('SELECT RELEASE_LOCK(%s)');
            }
        }

        return [
            'acquired'              => $acquired === null ? self::UNKNOWN : $acquired === 1,
            'heldByThisConnection'  => $held === null ? self::UNKNOWN : $held === 1,
            'released'              => $released === null ? self::UNKNOWN : $released === 1,
            'excludesOtherSessions' => self::UNKNOWN,
        ];
    }

    /** `wp_get_upload_dir()`, unlike `wp_upload_dir()`, creates nothing. */
    private static function pictures(): array
    {
        $upload = wp_get_upload_dir();
        $base   = (string) ($upload['basedir'] ?? '');
        $url    = (string) ($upload['baseurl'] ?? '');
        $dir    = $base . '/' . StudioMediaController::DIRECTORY;
        $exists = $base !== '' && is_dir($dir);

        return [
            'directoryExists'     => $base === '' ? self::UNKNOWN : $exists,
            'writableByCliUser'   => $base === '' ? self::UNKNOWN : is_writable($exists ? $dir : $base),
            'writableByWebServer' => self::UNKNOWN,
            'addressIsHttps'      => $url === '' ? self::UNKNOWN : preg_match('~^https://[^\s/?#]+~i', $url) === 1,
        ];
    }

    private static function number(string $sql): ?int
    {
        global $wpdb;
        $value = $wpdb->get_var($sql);

        return $wpdb->last_error === '' && is_numeric($value) ? (int) $value : null;
    }
}
