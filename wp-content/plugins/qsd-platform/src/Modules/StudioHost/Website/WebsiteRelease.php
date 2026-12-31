<?php

namespace QSD\Platform\Modules\StudioHost\Website;

use QSD\Platform\Modules\StudioHost\StudioAssetPath;
use QSD\Platform\Modules\StudioHost\StudioRecordStore;
use QSD\Platform\Modules\StudioHost\StudioRecordValidator as Records;
use QSD\Platform\Modules\StudioHost\StudioStagingPointer;

/**
 * WebsiteRelease — which WEX release the website draws with, and QSD's checked
 * copy of its CSS and fonts. Visitors never load anything from GitHub Pages.
 *
 * It follows the Studio: when `StudioReleaseLock` has verified a release that
 * has a `website.json`, its website files are fetched, each is checked against
 * the manifest's digest, and only then does the website change to it. On any
 * failure the copy in use stays, and the next Studio page load tries again.
 *
 * The website never goes back by itself. A release it has already moved on from
 * is a Studio rollback, and older CSS may lack rules for what is published.
 */
final class WebsiteRelease
{
    public const OPTION   = 'qsd_website_release';
    /** The first published pointer whose release has CSS for menus (WEX ADR 0055). `website.json` does not tell. */
    private const MENUS_FROM = 524;
    private const FILE     = 'website.json';
    private const CONTRACT = 'wex-website@1';
    private const PAUSE    = 'qsd_website_release_pause';
    private const ID       = '/^[a-z0-9]+(?:-[a-z0-9]+)*\z/';
    private const QUERY    = '/^\([a-z0-9<>=: .-]+\)\z/';

    /** @var \Closure(string[]): array<string, ?string> contents by address, null for one that failed */
    private \Closure $fetch;

    /** @param (\Closure(string[]): array<string, ?string>)|null $fetch test seam only */
    public function __construct(
        private WebsiteFiles $files = new WebsiteFiles(),
        private StudioRecordStore $store = new StudioRecordStore(),
        ?\Closure $fetch = null,
        private WebsiteCache $cache = new WebsiteCache()
    ) {
        $this->fetch = $fetch ?? self::download(...);
    }

    /**
     * The release in use, or null when there is none yet.
     *
     * @return array{releaseId: string, parts: string[], foundations: string[], styles: string[], devices: array<string, string>, earlier: string[]}|null
     */
    public function current(): ?array
    {
        $state = json_decode((string) get_option(self::OPTION, ''), true);

        return is_array($state) && isset($state['releaseId'], $state['styles'], $state['devices']) && $this->files->hasRelease($state['releaseId']) ? $state : null;
    }

    /**
     * Whether the website draws with exactly this Studio release. Only then may
     * the Studio publish for the website: after a failed copy or a Studio
     * rollback the two differ, and what it makes might not be drawn as it looks.
     * Never throws: what cannot be read is no match.
     *
     * @param array{releaseId: string} $release verified by `StudioReleaseLock`
     */
    public function matches(array $release): bool
    {
        try {
            return ($this->current()['releaseId'] ?? null) === $release['releaseId'];
        } catch (\Throwable $problem) {
            error_log("QSD website: the release in use could not be read: {$problem->getMessage()}");

            return false;
        }
    }

    /**
     * Whether the release in use has CSS for menus: it is the one that the
     * Studio's pointer names, and that pointer is not older than menus. A fixed
     * pin has no pointer, so not there.
     */
    public function drawsMenus(StudioStagingPointer $pointer = new StudioStagingPointer()): bool
    {
        $state = $pointer->inspectStoredState();

        return $state['state'] === 'valid' && $state['sequence'] >= self::MENUS_FROM && $this->matches(['releaseId' => $state['releaseId']]);
    }

    /**
     * Never throws: the Studio opens whether or not this works.
     *
     * @param array{releaseId: string, files: array<string, string>} $release verified by `StudioReleaseLock`
     * @param \Closure(string): string $address of a file of that release
     */
    public function follow(array $release, \Closure $address): void
    {
        if (!isset($release['files'][self::FILE])) {
            return;
        }
        try {
            $current = $this->current();
            $id      = $release['releaseId'];
            if ($id === ($current['releaseId'] ?? null) || in_array($id, $current['earlier'] ?? [], true) || get_transient(self::PAUSE) === $id) {
                return;
            }
            $this->copy($release, $address, $current);
        } catch (\Throwable $problem) {
            set_transient(self::PAUSE, $release['releaseId'], 60);
            error_log("QSD website: the release {$release['releaseId']} was not taken over: {$problem->getMessage()}");
        }
    }

    private function copy(array $release, \Closure $address, ?array $current): void
    {
        $id = $release['releaseId'];
        if (preg_match(self::ID, $id) !== 1) {
            throw new \RuntimeException('its name is not usable');
        }
        $website = self::describe($this->checked([self::FILE], $release, $address)[self::FILE]);
        $this->assertDrawsWhatIsStored($website);

        if (!$this->files->hasRelease($id)) {
            $styles = $this->checked($website['styles'], $release, $address);
            $fonts  = [];
            foreach ($styles as $path => $css) {
                array_push($fonts, ...self::named($path, $css));
            }
            $this->files->keepRelease($id, $styles + $this->checked(array_values(array_unique($fonts)), $release, $address));
        }
        $earlier = $current === null ? [] : [...$current['earlier'], $current['releaseId']];
        update_option(self::OPTION, wp_json_encode(['releaseId' => $id, ...$website, 'earlier' => $earlier]), false);
        $this->cache->clear();
    }

    /** @return array{parts: string[], foundations: string[], styles: string[], devices: array<string, string>} */
    private static function describe(string $json): array
    {
        $website = json_decode($json);
        $isList  = static fn(mixed $list): bool => is_array($list) && $list !== [] && array_filter($list, 'is_string') === $list;
        if (!$website instanceof \stdClass || ($website->contract ?? null) !== self::CONTRACT
            || !$isList($website->parts ?? null) || !$isList($website->foundations ?? null) || !$isList($website->styles ?? null)
            || !Records::hasKeys($website->devices ?? null, WebsiteVersion::DEVICES)
        ) {
            throw new \RuntimeException('its website.json is not one this host knows');
        }
        foreach ((array) $website->devices as $query) {
            if (!is_string($query) || preg_match(self::QUERY, $query) !== 1) {
                throw new \RuntimeException('its website.json has a media query that is not allowed');
            }
        }
        foreach ($website->styles as $style) {
            if (!str_ends_with($style, '.css')) {
                throw new \RuntimeException('its website.json names a style sheet that is not CSS');
            }
        }

        return ['parts' => $website->parts, 'foundations' => $website->foundations, 'styles' => $website->styles, 'devices' => (array) $website->devices];
    }

    private function assertDrawsWhatIsStored(array $website): void
    {
        foreach ($this->store->websiteKeys() as $key) {
            $version = $this->store->published($key)['version'];
            $schema  = $version === null ? null : json_decode($version, false, 300)->schema;
            if ($schema !== null && !in_array($schema, [...$website['parts'], ...$website['foundations']], true)) {
                throw new \RuntimeException("it cannot draw a stored {$schema}");
            }
        }
    }

    /** The files a style sheet names, which must be fonts beside it. @return string[] */
    private static function named(string $path, string $css): array
    {
        if (stripos($css, '@import') !== false) {
            throw new \RuntimeException('a style sheet imports another');
        }
        preg_match_all('/url\(\s*(["\']?)([^)"\']*)\1\s*\)/i', $css, $found);
        if (count($found[2]) !== preg_match_all('/url\(/i', $css)) {
            throw new \RuntimeException('a style sheet names a file in a way this host does not read');
        }

        return array_map(static function (string $name) use ($path): string {
            $name = str_starts_with($name, './') ? substr($name, 2) : $name;
            if (preg_match('/^[A-Za-z0-9._-]+\.woff2?\z/', $name) !== 1) {
                throw new \RuntimeException('a style sheet names something that is not a font beside it');
            }

            return ltrim(dirname($path) . '/', './') . $name;
        }, $found[2]);
    }

    /** @param string[] $paths @return array<string, string> contents by path, each as the manifest's digest says */
    private function checked(array $paths, array $release, \Closure $address): array
    {
        $addresses = [];
        foreach ($paths as $path) {
            if (!isset($release['files'][$path]) || !StudioAssetPath::isUrlSafeRelativePath($path)) {
                throw new \RuntimeException('it names a file that is not in its manifest');
            }
            $addresses[$path] = $address($path);
        }
        $fetched = $addresses === [] ? [] : ($this->fetch)(array_values($addresses));
        $files   = [];
        foreach ($addresses as $path => $url) {
            $contents = $fetched[$url] ?? throw new \RuntimeException("{$path} could not be fetched");
            if (!hash_equals($release['files'][$path], 'sha384-' . base64_encode(hash('sha384', $contents, true)))) {
                throw new \RuntimeException("{$path} is not what the manifest says");
            }
            $files[$path] = $contents;
        }

        return $files;
    }

    /** Several at a time: a release has dozens of small font files. @param string[] $urls */
    private static function download(array $urls): array
    {
        $contents = [];
        foreach (array_chunk($urls, 12) as $some) {
            $answers = \WpOrg\Requests\Requests::request_multiple(
                array_map(static fn(string $url): array => ['url' => $url], array_combine($some, $some)),
                ['timeout' => 10, 'connect_timeout' => 5, 'follow_redirects' => false, 'verify' => ABSPATH . WPINC . '/certificates/ca-bundle.crt']
            );
            foreach ($answers as $url => $answer) {
                $contents[$url] = $answer instanceof \WpOrg\Requests\Response && $answer->status_code === 200 ? $answer->body : null;
            }
        }

        return $contents;
    }
}
