<?php

namespace QSD\Platform\Modules\StudioHost\Website;

use QSD\Platform\Modules\StudioHost\StudioRecordValidator as Records;
use QSD\Platform\Modules\StudioHost\StudioStorageFailure;

/**
 * WebsiteSettings — what this website shows of WordPress, switched by an
 * administrator in the Studio (WEX ADR 0065), and what each switch does here:
 *
 *   admin-bar   off: nobody has WordPress's toolbar on the website, whatever their
 *               profile or a plugin says. The WordPress admin keeps its own.
 *   page-title  off: the theme leaves out the title it prints by itself, only on a
 *               page that shows a published Header (`WebsiteSite`).
 *   exit-link   only stored: the Studio shows its way to WordPress or not. No
 *               permission, sign-in or address changes.
 *
 * All are on until an administrator changes one; reading never stores anything.
 * One row in this site's own options table (`autoload = no`), read and written
 * past the options cache. A write is one statement that compares the row's exact
 * bytes, so of two at once one lands and the other is refused.
 */
final class WebsiteSettings
{
    public const OPTION = 'qsd_website_settings';
    public const IDS    = ['admin-bar', 'page-title', 'exit-link'];

    /** The theme names this support when it asks `TITLE_FILTER` before it prints its title. */
    public const TITLE_SUPPORT = 'qsd-website-title';
    public const TITLE_FILTER  = 'qsd_website_title';

    /** @var array<string, bool>|null the values this page is made with, read once */
    private static ?array $forPage = null;

    public function register(): void
    {
        // Last, so that neither a profile nor a plugin turns it on again.
        add_filter('show_admin_bar', [$this, 'showToolbar'], PHP_INT_MAX);
    }

    public function showToolbar(mixed $show): bool
    {
        return (bool) $show && self::isOn('admin-bar');
    }

    /** What a page is made with. What cannot be read counts as never changed, and is logged. */
    public static function isOn(string $id): bool
    {
        if (self::$forPage === null) {
            try {
                self::$forPage = (new self())->stored()['values'];
            } catch (\Throwable $problem) {
                error_log("QSD website: the website settings could not be read, so all are on: {$problem->getMessage()}");
                self::$forPage = [];
            }
        }

        return self::$forPage[$id] ?? true;
    }

    /**
     * Every setting as it is stored and in effect, in WEX's shape.
     *
     * @return array{revision: string, settings: list<array{id: string, value: ?bool, reason: ?string}>}
     */
    public function state(): array
    {
        $stored   = $this->stored();
        $settings = [];
        foreach (self::IDS as $id) {
            $problem    = self::problem($id);
            $settings[] = ['id' => $id, 'value' => $problem === null ? $stored['values'][$id] ?? true : null, 'reason' => $problem];
        }

        return ['revision' => (string) $stored['revision'], 'settings' => $settings];
    }

    /**
     * Stores one setting, unless it is so already.
     *
     * @param string $revision the one this change was made on
     * @return bool whether anything changed
     */
    public function save(string $id, bool $value, string $revision): bool
    {
        global $wpdb;
        $raw    = $this->raw();
        $stored = self::decode($raw);
        if ((string) $stored['revision'] !== $revision) {
            throw self::changed();
        }
        $problem = self::problem($id);
        if ($problem !== null) {
            throw new StudioStorageFailure($problem, 409);
        }
        if (($stored['values'][$id] ?? true) === $value) {
            return false;
        }
        $encoded = (string) json_encode(['revision' => $stored['revision'] + 1, 'values' => [...$stored['values'], $id => $value]]);
        $written = $raw === null
            ? $wpdb->query($wpdb->prepare(
                "INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'no')",
                self::OPTION,
                $encoded
            ))
            : $wpdb->query($wpdb->prepare(
                "UPDATE {$wpdb->options} SET option_value = %s WHERE option_name = %s AND BINARY option_value = %s",
                $encoded,
                self::OPTION,
                $raw
            ));
        if ($written === false) {
            throw new StudioStorageFailure('The website could not store this.');
        }
        if ($written !== 1) {
            throw self::changed();
        }
        self::$forPage = null;

        return true;
    }

    private static function changed(): StudioStorageFailure
    {
        return new StudioStorageFailure('The settings were changed since you opened them. Look at them again.', 409);
    }

    /** Why this website cannot do a setting; null when it can. */
    private static function problem(string $id): ?string
    {
        return $id === 'page-title' && !current_theme_supports(self::TITLE_SUPPORT)
            ? 'The theme this website uses prints its own titles, so this cannot change them.'
            : null;
    }

    /** @return array{revision: int, values: array<string, bool>} */
    private function stored(): array
    {
        return self::decode($this->raw());
    }

    private function raw(): ?string
    {
        global $wpdb;
        $raw = $wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name = %s LIMIT 1", self::OPTION));
        if ($wpdb->last_error !== '') {
            throw new StudioStorageFailure('The settings of this website could not be read.');
        }

        return $raw === null ? null : (string) $raw;
    }

    /**
     * A damaged row is an error, never "never changed", and is never overwritten.
     * A setting that only a later QSD knows is kept as it is.
     *
     * @return array{revision: int, values: array<string, bool>}
     */
    private static function decode(?string $raw): array
    {
        if ($raw === null) {
            return ['revision' => 0, 'values' => []];
        }
        $row  = json_decode($raw);
        $good = Records::hasKeys($row, ['revision', 'values']) && is_int($row->revision) && $row->revision > 0 && $row->values instanceof \stdClass;
        foreach ($good ? (array) $row->values : [] as $value) {
            $good = $good && is_bool($value);
        }
        if (!$good) {
            throw new StudioStorageFailure('The stored settings are damaged and were left untouched.');
        }

        return json_decode($raw, true);
    }
}
