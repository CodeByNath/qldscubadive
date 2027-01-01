<?php

namespace QSD\Platform\Modules\StudioHost\Website;

use QSD\Platform\Modules\StudioHost\Connections\Connections;

/**
 * WebsiteDiagnostic — the `website` part of the staging diagnostic, printed by
 * `app/cli/studio-staging-diagnostic.php` only. The output is public, so it
 * holds versions, counts, booleans, the sorts of places and WEX's own names: never a path, a record
 * or error text. It writes nothing.
 */
final class WebsiteDiagnostic
{
    /**
     * @param array{cases: int, failed: string[]} $contract from `app/cli/studio-website-contract.php`
     * @param array{cases: int, failed: string[]} $conditions from `app/cli/website-conditions-contract.php`
     */
    public static function report(array $contract, array $conditions): array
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
                'conditionCases'  => $conditions['cases'],
                'conditionFailed' => $conditions['failed'],
                // A Publish stores a record and its version together only in a transactional table.
                'transactional'   => isset($table->Engine) ? strtolower((string) $table->Engine) === 'innodb' : 'unknown',
                'pageCachePlugin' => function_exists('sg_cachepress_purge_cache'),
                'slots'           => WebsitePage::slots(),
                'release'         => (new WebsiteRelease())->current()['releaseId'] ?? null,
                'drawsMenus'      => (new WebsiteRelease())->drawsMenus(),
                'scriptCopied'    => (new WebsiteRelease())->script() !== null,
                // Any here could be loaded without an approval.
                'publicScripts'   => count((new WebsiteFiles())->publicScripts()),
                'connections'     => array_map(static fn(array $one): array => ['id' => $one['id'], 'status' => $one['status']], (new Connections())->all()),
                'settings'        => self::settings(),
                'places'          => (new WebsitePlaces())->all(),
            ];
        } catch (\Throwable) {
            return ['cliPhp' => PHP_VERSION, 'state' => 'unknown'];
        } finally {
            $wpdb->suppress_errors($suppressed);
        }
    }

    /** The website settings in effect; their revision is 0 while nothing was ever stored. */
    private static function settings(): array|string
    {
        try {
            $state = (new WebsiteSettings())->state();

            return ['revision' => $state['revision'], ...array_column($state['settings'], 'value', 'id')];
        } catch (\Throwable) {
            return 'unreadable';
        }
    }
}
