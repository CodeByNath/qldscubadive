<?php

namespace QSD\Platform\Modules\StudioHost\Website;

use QSD\Platform\Modules\StudioHost\Connections\Connections;
use QSD\Platform\Modules\StudioHost\StudioRecordStore;
use QSD\Platform\Modules\StudioHost\StudioStagingPointer;

/**
 * WebsitePage — one separate test page on staging, `/website-test/`, with two
 * slots, `header` and `footer`. Also serves the CSS, fonts and script of published
 * templates, all from this site, to it and to the website's own pages
 * (`WebsiteSite`).
 *
 * The test page stands for one page of the website, the front page unless set
 * otherwise, and each slot shows the published template of its kind whose Display
 * Conditions fit that page best (`WebsiteConditions`). While template `header`
 * has no conditions the header slot shows it wherever nothing else fits.
 *
 * A slot is off until it is turned on (`StudioWebsiteController`), here and on
 * the website's own pages alike. Only the
 * published record's website version is read, and it is checked again before it
 * is written. When anything is missing or wrong the slot shows what it had
 * before, the reason is logged, and the visitor sees no error.
 *
 * The page is its own document with no inline CSS and no script but WEX's, once
 * that is approved (`Connections`), so its security headers allow this site's
 * files and the pictures' hosts only. It is long enough to be scrolled.
 * Outside staging none of these addresses exist.
 */
final class WebsitePage
{
    public const PATH      = '/website-test/';
    public const SLOTS     = 'qsd_website_slots';
    public const STANDS    = 'qsd_website_test_page';
    private const FRONT    = ['where' => 'singular', 'type' => 'front-page'];
    private const QUERY    = 'qsd_website';
    private const FILE     = 'qsd_website_file';
    private const BEFORE   = ['header' => '<p>Header: none shown</p>', 'footer' => '<p>Footer: none shown</p>'];
    private const FOREVER  = 'public, max-age=31536000, immutable';
    /** A script needs an approval that can end, so nobody may keep an answer: each use asks again. */
    private const NEVER    = 'private, no-store';
    private const TYPES    = ['css' => 'text/css; charset=utf-8', 'woff2' => 'font/woff2', 'woff' => 'font/woff', 'js' => 'text/javascript; charset=utf-8'];
    /** A Header that moves with scrolling needs more than two windows of page. */
    private const LINES    = 120;

    /** Bump when the rewrite rules change; triggers one flush on the next request. */
    private const RULES        = '1';
    private const RULES_OPTION = 'qsd_website_rules';

    /** @var \Closure(): bool */
    private \Closure $isStaging;
    private WebsiteParts $parts;

    /** @param (\Closure(): bool)|null $isStaging test seam only */
    public function __construct(
        StudioRecordStore $store = new StudioRecordStore(),
        private WebsiteFiles $files = new WebsiteFiles(),
        private WebsiteRelease $release = new WebsiteRelease(),
        ?\Closure $isStaging = null,
        WebsitePlaces $places = new WebsitePlaces(),
        private Connections $connections = new Connections()
    ) {
        $this->parts     = new WebsiteParts($store, $files, $release, $places, $connections);
        $this->isStaging = $isStaging ?? static fn(): bool => (new StudioStagingPointer())->describeGate()['active'];
    }

    public function register(): void
    {
        add_action('init', [$this, 'registerRoutes']);
        add_filter('query_vars', static fn(array $vars): array => [...$vars, self::QUERY, self::FILE]);
        // Before WordPress queries, redirects or sends headers of its own.
        add_action('parse_request', [$this, 'serve']);
    }

    public static function url(): string
    {
        return home_url(self::PATH);
    }

    public function registerRoutes(): void
    {
        add_rewrite_rule('^' . trim(self::PATH, '/') . '/?$', 'index.php?' . self::QUERY . '=page', 'top');
        add_rewrite_rule('^' . WebsiteParts::FILES_AT . '/(css|release)/(.+)$', 'index.php?' . self::QUERY . '=$matches[1]&' . self::FILE . '=$matches[2]', 'top');
        if (get_option(self::RULES_OPTION) !== self::RULES) {
            flush_rewrite_rules(false);
            update_option(self::RULES_OPTION, self::RULES, false);
        }
        $this->release->withdrawPublicScripts();
    }

    public function serve(\WP $wp): void
    {
        $kind = $wp->query_vars[self::QUERY] ?? null;
        if ($kind === null) {
            return;
        }
        $answer = $this->answer((string) $kind, (string) ($wp->query_vars[self::FILE] ?? ''));
        status_header($answer['status']);
        foreach ($answer['headers'] as $name => $value) {
            header("{$name}: {$value}");
        }
        echo $answer['body'];
        exit;
    }

    /** @return array{status: int, headers: array<string, string>, body: string} */
    public function answer(string $kind, string $file): array
    {
        $isStaging = ($this->isStaging)();
        if ($isStaging && $kind === 'page') {
            return $this->page();
        }
        $contents = $isStaging ? $this->file($kind, $file) : null;
        if ($contents === null) {
            return [
                'status'  => 404,
                'headers' => ['Content-Type' => 'text/plain; charset=utf-8', 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'no-store'],
                'body'    => "Not found\n",
            ];
        }

        $extension = pathinfo($file, PATHINFO_EXTENSION);

        return [
            'status'  => 200,
            'headers' => ['Content-Type' => self::TYPES[$extension], 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => $extension === 'js' ? self::NEVER : self::FOREVER],
            'body'    => $contents,
        ];
    }

    private function file(string $kind, string $file): ?string
    {
        try {
            if ($kind === 'css' && preg_match('/^([0-9a-f]{64})\.css\z/', $file, $found) === 1) {
                return $this->files->css($found[1]);
            }
            if ($kind === 'release' && preg_match('~^([a-z0-9]+(?:-[a-z0-9]+)*)/(assets/[A-Za-z0-9_-]+\.js)\z~', $file, $found) === 1) {
                return $this->connections->scriptFile($found[1], $found[2]);
            }
            // A copy only ever holds files that were checked; no name can leave it.
            if ($kind === 'release' && preg_match('~^([a-z0-9]+(?:-[a-z0-9]+)*)/((?:[A-Za-z0-9_-]+/)*[A-Za-z0-9_-][A-Za-z0-9._-]*\.(?:css|woff2?))\z~', $file, $found) === 1) {
                return $this->files->releaseFile($found[1], $found[2]);
            }
        } catch (\Throwable $problem) {
            error_log("QSD website: a file could not be read: {$problem->getMessage()}");
        }

        return null;
    }

    private function page(): array
    {
        $shown   = self::BEFORE;
        $styles  = [];
        $scripts = [];
        $hosts   = [];
        foreach (array_filter(array_keys(self::BEFORE), self::isOn(...)) as $slot) {
            try {
                $part         = $this->part($slot);
                $shown[$slot] = $part['html'];
                $styles       = [...$styles, ...$part['styles']];
                $scripts      = [...$scripts, ...$part['scripts']];
                $hosts        = [...$hosts, ...$part['hosts']];
            } catch (\Throwable $problem) {
                error_log('QSD website: ' . self::PATH . " shows no published {$slot}: {$problem->getMessage()}");
            }
        }
        // The release's and the Foundation's styles are the same for both slots.
        $styles  = array_unique($styles);
        $scripts = array_unique($scripts);
        $hosts   = array_unique($hosts);
        $links = implode('', array_map(static fn(string $style): string => "<link rel=\"stylesheet\" href=\"{$style}\">\n", $styles))
            . implode('', array_map(static fn(string $script): string => "<script src=\"{$script}\" defer></script>\n", $scripts));
        $lines = implode('', array_map(static fn(int $line): string => "<p>Line {$line}</p>\n", range(1, self::LINES)));
        $allow = implode(' ', array_map(static fn(string $host): string => "https://{$host}", $hosts));

        return [
            'status'  => 200,
            'headers' => [
                'Content-Type'            => 'text/html; charset=utf-8',
                'Content-Security-Policy' => "default-src 'none'; style-src 'self'; " . ($scripts === [] ? '' : "script-src 'self'; ") . "font-src 'self'; img-src " . ($allow === '' ? "'none'" : $allow)
                    . "; base-uri 'none'; form-action 'none'; frame-ancestors 'none'",
                'X-Content-Type-Options'  => 'nosniff',
                'Referrer-Policy'         => 'strict-origin-when-cross-origin',
                'X-Robots-Tag'            => 'noindex, nofollow',
                'Cache-Control'           => 'no-cache, must-revalidate, max-age=0',
            ],
            'body'    => "<!DOCTYPE html>\n<html lang=\"en-AU\">\n<head>\n<meta charset=\"utf-8\">\n"
                . "<meta name=\"viewport\" content=\"width=device-width, initial-scale=1\">\n<title>Website test</title>\n{$links}</head>\n"
                . "<body>\n{$shown['header']}\n<main><p>This page is for testing the published header and footer.</p>\n{$lines}</main>\n<div data-wex-website-footer>\n{$shown['footer']}\n</div>\n</body>\n</html>\n",
        ];
    }

    /**
     * The template that a slot shows on the page the test page stands for, or
     * null when there is none. Only here does template `header` stand in, while
     * it has no conditions; the website's own pages go by conditions alone.
     *
     * @return array{id: string, record: string, version: string}|null
     */
    public function chosen(string $slot): ?array
    {
        return $this->parts->chosen($slot, self::standsFor(), $slot === 'header' ? 'header' : null);
    }

    /** @return array{html: string, styles: string[], scripts: string[], hosts: string[]} */
    private function part(string $slot): array
    {
        return $this->parts->written($this->chosen($slot) ?? throw new \RuntimeException('nothing is published for it'));
    }

    /** @return array<string, bool> each slot, and whether it is on */
    public static function slots(): array
    {
        $on = explode(',', (string) get_option(self::SLOTS, ''));

        return array_map(static fn(string $slot): bool => in_array($slot, $on, true), array_combine(array_keys(self::BEFORE), array_keys(self::BEFORE)));
    }

    public static function isOn(string $slot): bool
    {
        return self::slots()[$slot] ?? false;
    }

    public static function turn(string $slot, bool $on): void
    {
        update_option(self::SLOTS, implode(',', array_keys(array_filter([...self::slots(), $slot => $on]))), true);
    }

    /** Which page of the website the test page stands for. @return array{where: string, type: string, id?: string} */
    public static function standsFor(): array
    {
        $address = json_decode((string) get_option(self::STANDS, ''), true);

        return is_array($address) ? $address : self::FRONT;
    }

    /** @param array{where: string, type: string, id?: string} $address accepted by `WebsitePlaces::isAddress()` */
    public static function standFor(array $address): void
    {
        update_option(self::STANDS, wp_json_encode($address), false);
    }
}
