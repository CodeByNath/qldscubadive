<?php

namespace QSD\Platform\Modules\StudioHost\Website;

use QSD\Platform\Modules\StudioHost\StudioAssetPath;
use QSD\Platform\Modules\StudioHost\StudioRecordStore;
use QSD\Platform\Modules\StudioHost\StudioRecordValidator as Records;
use QSD\Platform\Modules\StudioHost\StudioStagingPointer;

/**
 * WebsiteRelease — which WEX release the website draws with, and QSD's checked
 * copy of its CSS, fonts and script. Visitors never load anything from GitHub Pages.
 *
 * It follows the Studio: when `StudioReleaseLock` has verified a release that
 * has a `website.json`, its website files are fetched, each is checked against
 * the manifest's digest, and only then does the website change to it. On any
 * failure the copy in use stays, and the next Studio page load tries again.
 *
 * The website never goes back by itself. A release it has already moved on from
 * is a Studio rollback, and older CSS may lack rules for what is published.
 *
 * Of the `scripts` a release names (WEX ADR 0057) only the one QSD knows is
 * copied. Any other is remembered by name, never fetched. A copy made before QSD
 * kept scripts, or whose script is damaged, is completed in the same way. Scripts
 * are kept apart from the other files, where no web server serves them
 * (`WebsiteScripts`). Whether one is used is decided by `Connections`.
 */
final class WebsiteRelease
{
    public const OPTION   = 'qsd_website_release';
    /** The first published pointer whose release has CSS for menus (WEX ADR 0055). `website.json` does not tell. */
    private const MENUS_FROM = 524;
    /** Set once the scripts that an earlier QSD kept in the public files are gone. */
    private const MOVED    = 'qsd_website_scripts_moved';
    private const FILE     = 'website.json';
    private const CONTRACT = 'wex-website@1';
    private const PAUSE    = 'qsd_website_release_pause';
    private const ID       = '/^[a-z0-9]+(?:-[a-z0-9]+)*\z/';
    private const QUERY    = '/^\([a-z0-9<>=: .-]+\)\z/';
    private const SCRIPT   = '~^assets/wex-website-scroll-[A-Za-z0-9_-]+\.js\z~';
    private const MAX_SCRIPT_BYTES = 262_144;
    private const MAX_SCRIPTS      = 20;
    /** For how many releases a script is still served, to pages already open. */
    private const KEPT     = 5;

    /** @var \Closure(string[]): array<string, ?string> contents by address, null for one that failed */
    private \Closure $fetch;

    /** @param (\Closure(string[]): array<string, ?string>)|null $fetch test seam only */
    public function __construct(
        private WebsiteFiles $files = new WebsiteFiles(),
        private StudioRecordStore $store = new StudioRecordStore(),
        ?\Closure $fetch = null,
        private WebsiteCache $cache = new WebsiteCache(),
        private WebsiteScripts $scripts = new WebsiteScripts()
    ) {
        $this->fetch = $fetch ?? self::download(...);
    }

    /**
     * The release in use, or null when there is none yet.
     *
     * @return array{releaseId: string, parts: string[], foundations: string[], styles: string[], devices: array<string, string>, earlier: string[], kept?: array<string, array<string, string>>, unknown?: string[]}|null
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
     * The script of the release in use, by its path, or null while there is none
     * that is whole.
     */
    public function script(): ?string
    {
        $current = $this->current();
        $path    = $current === null ? null : array_key_first($current['kept'][$current['releaseId']] ?? []);

        return $path !== null && $this->scriptFile($current['releaseId'], $path) !== null ? $path : null;
    }

    /** A copied script, or null when there is none or it is not what its release's manifest says. */
    public function scriptFile(string $releaseId, string $path): ?string
    {
        $digest = $this->current()['kept'][$releaseId][$path] ?? null;

        return $digest === null ? null : $this->scripts->read($digest);
    }

    /**
     * Removes the scripts that an earlier QSD kept in the public files, where a
     * visitor could get them without an approval. Asked on each request, does its
     * work once. The next Studio page load copies the script again.
     */
    public function withdrawPublicScripts(): void
    {
        if (get_option(self::MOVED) !== '1') {
            $this->removePublicScripts();
        }
    }

    /** Never throws; what could not be removed is tried again. */
    private function removePublicScripts(): void
    {
        try {
            if ($this->files->removePublicScripts()) {
                $this->cache->clear();
            }
            update_option(self::MOVED, '1', true);
        } catch (\Throwable $problem) {
            error_log("QSD website: {$problem->getMessage()}");
        }
    }

    /** Whether QSD has looked for scripts in the release in use, and it has the one QSD knows. */
    public function namesScript(): ?bool
    {
        $current = $this->current();
        $kept    = $current === null ? null : ($current['kept'][$current['releaseId']] ?? null);

        return $kept === null ? null : $kept !== [];
    }

    /** Scripts of the release in use that QSD does not know, so has not copied. @return string[] */
    public function unknownScripts(): array
    {
        return $this->current()['unknown'] ?? [];
    }

    /**
     * Never throws: the Studio opens whether or not this works.
     *
     * @param array{releaseId: string, files: array<string, string>} $release verified by `StudioReleaseLock`
     * @param \Closure(string): string $address of a file of that release
     */
    public function follow(array $release, \Closure $address): void
    {
        // Here also after the first time: a rollback to an earlier QSD puts them back.
        $this->removePublicScripts();
        if (!isset($release['files'][self::FILE])) {
            return;
        }
        try {
            $current = $this->current();
            $id      = $release['releaseId'];
            $isInUse = $id === ($current['releaseId'] ?? null);
            if (in_array($id, $current['earlier'] ?? [], true) || get_transient(self::PAUSE) === $id
                || ($isInUse && ($this->namesScript() === false || $this->script() !== null))
            ) {
                return;
            }
            $isInUse ? $this->complete($release, $address, $current) : $this->copy($release, $address, $current);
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
        $scripts = $this->scripts($website['scripts'], $release, $address);

        if (!$this->files->hasRelease($id)) {
            $styles = $this->checked($website['styles'], $release, $address);
            $fonts  = [];
            foreach ($styles as $path => $css) {
                array_push($fonts, ...self::named($path, $css));
            }
            $this->files->keepRelease($id, $styles + $this->checked(array_values(array_unique($fonts)), $release, $address));
        }
        $earlier = $current === null ? [] : [...$current['earlier'], $current['releaseId']];
        $this->remember(['releaseId' => $id, ...$website, 'earlier' => $earlier, 'kept' => $current['kept'] ?? []], $scripts);
    }

    /** Adds what is missing to the copy in use, which stays in use whether or not this works. */
    private function complete(array $release, \Closure $address, array $current): void
    {
        $website = self::describe($this->checked([self::FILE], $release, $address)[self::FILE]);
        $this->remember([...$current, 'unknown' => $website['unknown']], $this->scripts($website['scripts'], $release, $address));
    }

    /** @param array<string, string> $scripts contents by path, all already checked */
    private function remember(array $state, array $scripts): void
    {
        $id     = $state['releaseId'];
        $before = $state['kept'] ?? [];
        $kept   = array_map($this->scripts->keep(...), $scripts);
        unset($state['scripts'], $state['kept'][$id]);
        $state['kept'] = array_slice([...($state['kept'] ?? []), $id => $kept], -self::KEPT);
        update_option(self::OPTION, wp_json_encode($state), false);
        $digests = static fn(array $kept): array => array_merge(...array_map(array_values(...), array_values($kept)));
        foreach (array_diff($digests($before), $digests($state['kept'])) as $unused) {
            $this->scripts->remove($unused);
        }
        $this->cache->clear();
    }

    /** @param string[] $paths @return array<string, string> contents by path, each a script of a size this host serves */
    private function scripts(array $paths, array $release, \Closure $address): array
    {
        $scripts = $this->checked($paths, $release, $address);
        foreach ($scripts as $path => $contents) {
            if ($contents === '' || strlen($contents) > self::MAX_SCRIPT_BYTES || preg_match('//u', $contents) !== 1) {
                throw new \RuntimeException("{$path} is not a script this host serves");
            }
        }

        return $scripts;
    }

    /** @return array{parts: string[], foundations: string[], styles: string[], devices: array<string, string>, scripts: string[], unknown: string[]} */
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

        // In no release before WEX ADR 0057.
        $scripts = $website->scripts ?? [];
        if (($scripts !== [] && !$isList($scripts)) || count($scripts) > self::MAX_SCRIPTS) {
            throw new \RuntimeException('its website.json names scripts in a way this host does not read');
        }
        $known = array_values(preg_grep(self::SCRIPT, $scripts));
        // Of two QSD could not say which is the one it knows.
        $known = count($known) === 1 ? $known : [];

        return [
            'parts'   => $website->parts, 'foundations' => $website->foundations, 'styles' => $website->styles, 'devices' => (array) $website->devices,
            'scripts' => $known, 'unknown' => array_values(array_diff($scripts, $known)),
        ];
    }

    /** By what is stored alone: that the script in use is damaged or not approved now is no reason to take a release without one. */
    private function assertDrawsWhatIsStored(array $website): void
    {
        foreach ($this->store->websiteKeys() as $key) {
            $version = $this->store->published($key)['version'];
            $made    = $version === null ? null : json_decode($version, false, 300);
            $schema  = $made?->schema;
            if ($website['scripts'] === [] && $schema === WebsiteVersion::PART && WebsiteVersion::needsScript($made)) {
                throw new \RuntimeException('it has no script for a stored template that needs it');
            }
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
            if (!hash_equals($release['files'][$path], WebsiteScripts::digest($contents))) {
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
