<?php

namespace QSD\Platform\Modules\StudioHost\Website;

use QSD\Platform\Modules\StudioHost\StudioRecordStore;
use QSD\Platform\Modules\StudioHost\StudioStagingPointer;

/**
 * WebsitePage — one separate test page on staging, `/website-test/`, with one
 * slot: `header`, which shows the published template `header`. The site's own
 * pages and header are not involved. Also serves the page's CSS and fonts, all
 * from this site.
 *
 * The slot is off until it is turned on (`StudioWebsiteController`). Only the
 * published record's website version is read, and it is checked again before it
 * is written. When anything is missing or wrong the slot shows what it had
 * before, the reason is logged, and the visitor sees no error.
 *
 * The page is its own document with no scripts and no inline CSS, so its
 * security headers allow this site's files and the pictures' hosts only.
 * Outside staging none of these addresses exist.
 */
final class WebsitePage
{
    public const PATH      = '/website-test/';
    public const SLOTS     = 'qsd_website_slots';
    private const QUERY    = 'qsd_website';
    private const FILE     = 'qsd_website_file';
    private const FILES_AT = 'qsd-website';
    private const BEFORE   = '<p>Header: none shown</p>';
    private const FOREVER  = 'public, max-age=31536000, immutable';
    private const TYPES    = ['css' => 'text/css; charset=utf-8', 'woff2' => 'font/woff2', 'woff' => 'font/woff'];

    /** Bump when the rewrite rules change; triggers one flush on the next request. */
    private const RULES        = '1';
    private const RULES_OPTION = 'qsd_website_rules';

    /** @var \Closure(): bool */
    private \Closure $isStaging;

    /** @param (\Closure(): bool)|null $isStaging test seam only */
    public function __construct(
        private StudioRecordStore $store = new StudioRecordStore(),
        private WebsiteFiles $files = new WebsiteFiles(),
        private WebsiteRelease $release = new WebsiteRelease(),
        ?\Closure $isStaging = null
    ) {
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
        add_rewrite_rule('^' . self::FILES_AT . '/(css|release)/(.+)$', 'index.php?' . self::QUERY . '=$matches[1]&' . self::FILE . '=$matches[2]', 'top');
        if (get_option(self::RULES_OPTION) !== self::RULES) {
            flush_rewrite_rules(false);
            update_option(self::RULES_OPTION, self::RULES, false);
        }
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

        return [
            'status'  => 200,
            'headers' => ['Content-Type' => self::TYPES[pathinfo($file, PATHINFO_EXTENSION)], 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => self::FOREVER],
            'body'    => $contents,
        ];
    }

    private function file(string $kind, string $file): ?string
    {
        try {
            if ($kind === 'css' && preg_match('/^([0-9a-f]{64})\.css\z/', $file, $found) === 1) {
                return $this->files->css($found[1]);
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
        $header = self::BEFORE;
        $styles = [];
        $hosts  = [];
        if (self::isOn()) {
            try {
                ['html' => $header, 'styles' => $styles, 'hosts' => $hosts] = $this->header();
            } catch (\Throwable $problem) {
                error_log('QSD website: ' . self::PATH . " shows no published header: {$problem->getMessage()}");
            }
        }
        $links = implode('', array_map(static fn(string $style): string => "<link rel=\"stylesheet\" href=\"{$style}\">\n", $styles));
        $allow = implode(' ', array_map(static fn(string $host): string => "https://{$host}", $hosts));

        return [
            'status'  => 200,
            'headers' => [
                'Content-Type'            => 'text/html; charset=utf-8',
                'Content-Security-Policy' => "default-src 'none'; style-src 'self'; font-src 'self'; img-src " . ($allow === '' ? "'none'" : $allow)
                    . "; base-uri 'none'; form-action 'none'; frame-ancestors 'none'",
                'X-Content-Type-Options'  => 'nosniff',
                'Referrer-Policy'         => 'strict-origin-when-cross-origin',
                'X-Robots-Tag'            => 'noindex, nofollow',
                'Cache-Control'           => 'no-cache, must-revalidate, max-age=0',
            ],
            'body'    => "<!DOCTYPE html>\n<html lang=\"en-AU\">\n<head>\n<meta charset=\"utf-8\">\n"
                . "<meta name=\"viewport\" content=\"width=device-width, initial-scale=1\">\n<title>Website test</title>\n{$links}</head>\n"
                . "<body>\n{$header}\n<main><p>This page is for testing the published header.</p></main>\n</body>\n</html>\n",
        ];
    }

    /** @return array{html: string, styles: string[], hosts: string[]} */
    private function header(): array
    {
        $release = $this->release->current() ?? throw new \RuntimeException('there is no website release yet');
        $pair    = $this->store->published(StudioRecordStore::TEMPLATE_PREFIX . 'header');
        if ($pair['record'] === null || $pair['version'] === null) {
            throw new \RuntimeException('nothing is published for it');
        }
        $part = WebsiteVersion::part($pair['version'], $pair['record'], 'header');
        if ($part === null || !in_array($part->schema, $release['parts'], true)) {
            throw new \RuntimeException('its version cannot be shown with this release');
        }
        $written = WebsiteWriter::part($part, $release['devices']);
        $at      = (string) parse_url(home_url('/'), PHP_URL_PATH) . self::FILES_AT;
        $css     = array_filter([$this->foundation($release), $written['css']], static fn(string $css): bool => $css !== '');

        return [
            'html'   => $written['html'],
            'styles' => [
                ...array_map(static fn(string $style): string => "{$at}/release/{$release['releaseId']}/{$style}", $release['styles']),
                ...array_map(fn(string $css): string => "{$at}/css/{$this->files->keepCss($css)}.css", array_values($css)),
            ],
            'hosts'  => WebsiteWriter::pictureHosts($part->root),
        ];
    }

    /** The Foundation's CSS; empty when none is published for the website, so that WEX's own values show. */
    private function foundation(array $release): string
    {
        $pair = $this->store->published(StudioRecordStore::PROFILE_KEY);
        if ($pair['record'] === null || $pair['version'] === null) {
            return '';
        }
        $foundation = WebsiteVersion::foundation($pair['version'], $pair['record']);
        if ($foundation === null || !in_array($foundation->schema, $release['foundations'], true)) {
            error_log('QSD website: the published Foundation cannot be shown with this release');

            return '';
        }

        return WebsiteWriter::foundation($foundation, $release['devices']);
    }

    public static function isOn(): bool
    {
        return get_option(self::SLOTS) === 'header';
    }

    public static function turn(bool $on): void
    {
        update_option(self::SLOTS, $on ? 'header' : '', true);
    }
}
