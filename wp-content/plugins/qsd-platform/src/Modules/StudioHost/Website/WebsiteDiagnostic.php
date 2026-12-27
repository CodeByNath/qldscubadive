<?php

namespace QSD\Platform\Modules\StudioHost\Website;

/**
 * WebsiteDiagnostic — the `website` part of the staging diagnostic, printed by
 * `app/cli/studio-staging-diagnostic.php` only. The output is public, so it
 * holds versions, counts, booleans and WEX's own names: never a path, a record
 * or error text. It writes nothing.
 */
final class WebsiteDiagnostic
{
    /** @param array{cases: int, failed: string[]} $contract from `app/cli/studio-website-contract.php` */
    public static function report(array $contract): array
    {
        global $wpdb, $wp_version;
        $suppressed = $wpdb->suppress_errors(true);
        try {
            $table = $wpdb->get_row($wpdb->prepare('SHOW TABLE STATUS WHERE Name = %s', $wpdb->options));

            return [
                'cliPhp'          => PHP_VERSION,
                'wordpress'       => (string) $wp_version,
                'contractCases'   => $contract['cases'],
                'contractFailed'  => $contract['failed'],
                // A Publish stores a record and its version together only in a transactional table.
                'transactional'   => isset($table->Engine) ? strtolower((string) $table->Engine) === 'innodb' : 'unknown',
                'pageCachePlugin' => function_exists('sg_cachepress_purge_cache'),
                'headerIsOn'      => WebsitePage::isOn(),
                'release'         => (new WebsiteRelease())->current()['releaseId'] ?? null,
            ];
        } catch (\Throwable) {
            return ['cliPhp' => PHP_VERSION, 'state' => 'unknown'];
        } finally {
            $wpdb->suppress_errors($suppressed);
        }
    }
}
