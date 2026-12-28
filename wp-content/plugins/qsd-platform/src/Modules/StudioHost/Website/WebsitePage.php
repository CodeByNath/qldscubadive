<?php

namespace QSD\Platform\Modules\StudioHost\Website;

use QSD\Platform\Modules\StudioHost\StudioRecordStore;
use QSD\Platform\Modules\StudioHost\StudioStagingPointer;

/**
 * WebsitePage — one separate test page on staging, `/website-test/`, with two
 * slots, `header` and `footer`. The site's own pages, header and footer are not
 * involved. Also serves the page's CSS and fonts, all from this site.
 *
 * The test page stands for one page of the website, the front page unless set
 * otherwise, and each slot shows the published template of its kind whose Display
 * Conditions fit that page best (`WebsiteConditions`). While template `header`
 * has no conditions the header slot shows it wherever nothing else fits.
 *
 * A slot is off until it is turned on (`StudioWebsiteController`). Only the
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
    public const STANDS    = 'qsd_website_test_page';
    private const FRONT    = ['where' => 'singular', 'type' => 'front-page'];
    private const QUERY    = 'qsd_website';
    private const FILE     = 'qsd_website_file';
    private const FILES_AT = 'qsd-website';
    private const BEFORE   = ['header' => '<p>Header: none shown</p>', 'footer' => '<p>Footer: none shown</p>'];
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
        ?\Closure $isStaging = null,
        private WebsitePlaces $places = new WebsitePlaces()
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
        $shown  = self::BEFORE;
        $styles = [];
        $hosts  = [];
        foreach (array_filter(array_keys(self::BEFORE), self::isOn(...)) as $slot) {
            try {
                $part         = $this->part($slot);
                $shown[$slot] = $part['html'];
                $styles       = [...$styles, ...$part['styles']];
                $hosts        = [...$hosts, ...$part['hosts']];
            } catch (\Throwable $problem) {
                error_log('QSD website: ' . self::PATH . " shows no published {$slot}: {$problem->getMessage()}");
            }
        }
        // The release's and the Foundation's styles are the same for both slots.
        $styles = array_unique($styles);
        $hosts  = array_unique($hosts);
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
                . "<body>\n{$shown['header']}\n<main><p>This page is for testing the published header and footer.</p></main>\n{$shown['footer']}\n</body>\n</html>\n",
        ];
    }

    /**
     * The template that a slot shows on the page the test page stands for, or
     * null when there is none. Of the templates that fit, those not published for
     * the website are passed over. One that cannot be read is an error, never
     * silently another template.
     *
     * @return array{id: string, record: string, version: string}|null
     */
    public function chosen(string $slot): ?array
    {
        $conditions = $this->store->conditions();
        $address    = self::standsFor();
        $places     = $this->places->isAddress($address) ? $this->places->at($address) : null;
        $ids        = $places === null ? [] : WebsiteConditions::fitting($conditions, $places);
        if ($slot === 'header' && !array_key_exists('header', $conditions)) {
            $ids[] = 'header';
        }
        foreach ($ids as $id) {
            $pair = $this->store->published(StudioRecordStore::TEMPLATE_PREFIX . $id);
            if ($pair['record'] !== null && $pair['version'] !== null && json_decode($pair['record'])->kind === $slot) {
                return ['id' => $id, ...$pair];
            }
        }

        return null;
    }

    /** @return array{html: string, styles: string[], hosts: string[]} */
    private function part(string $slot): array
    {
        $release = $this->release->current() ?? throw new \RuntimeException('there is no website release yet');
        $chosen  = $this->chosen($slot) ?? throw new \RuntimeException('nothing is published for it');
        $part    = WebsiteVersion::part($chosen['version'], $chosen['record'], $chosen['id']);
        if ($part === null || !in_array($part->schema, $release['parts'], true)) {
            throw new \RuntimeException("the version of {$chosen['id']} cannot be shown with this release");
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
