<?php

namespace QSD\Platform\Modules\StudioHost\Website;

/**
 * WebsiteFiles — the website's own files, under `uploads/qsd-website/`: checked
 * copies of WEX releases, and the CSS written from published versions, each
 * named by its digest. Files are complete before they get their name and are
 * never changed or removed, so an address can be cached for good. Only a script
 * that is missing or damaged is put back, with the contents its release has.
 */
final class WebsiteFiles
{
    private const DIRECTORY = 'qsd-website';

    /** Stores CSS under its digest. @return string the digest */
    public function keepCss(string $css): string
    {
        $digest = hash('sha256', $css);
        if ($this->css($digest) === null) {
            $this->write($this->root() . '/css', "{$digest}.css", $css);
        }

        return $digest;
    }

    /** The CSS with this digest, or null when there is none or it is not what its name says. */
    public function css(string $digest): ?string
    {
        $css = $this->read("css/{$digest}.css");

        return $css !== null && hash('sha256', $css) === $digest ? $css : null;
    }

    public function releaseFile(string $releaseId, string $path): ?string
    {
        return $this->read("releases/{$releaseId}/{$path}");
    }

    public function hasRelease(string $releaseId): bool
    {
        return is_dir($this->root() . "/releases/{$releaseId}");
    }

    /** @param array<string, string> $files contents by path, all already checked */
    public function keepRelease(string $releaseId, array $files): void
    {
        $staged = $this->root() . '/releases/.' . bin2hex(random_bytes(8));
        foreach ($files as $path => $contents) {
            $this->write(dirname("{$staged}/{$path}"), basename($path), $contents);
        }
        // Another request may have finished the same copy first; that one is as good.
        if (!@rename($staged, $this->root() . "/releases/{$releaseId}") && !$this->hasRelease($releaseId)) {
            throw new \RuntimeException('the copy of the release could not be put in place');
        }
    }

    /** Adds a release's script, already checked, to the copy that is there. */
    public function keepScript(string $releaseId, string $path, string $contents): void
    {
        if ($this->releaseFile($releaseId, $path) !== $contents) {
            $this->write(dirname($this->root() . "/releases/{$releaseId}/{$path}"), basename($path), $contents);
        }
    }

    private function read(string $path): ?string
    {
        $file = $this->root() . '/' . $path;
        $text = is_file($file) ? file_get_contents($file) : false;

        return $text === false ? null : $text;
    }

    private function write(string $directory, string $name, string $contents): void
    {
        $staged = "{$directory}/." . bin2hex(random_bytes(8));
        if (!wp_mkdir_p($directory) || file_put_contents($staged, $contents) !== strlen($contents) || !rename($staged, "{$directory}/{$name}")) {
            throw new \RuntimeException('a website file could not be written');
        }
    }

    private function root(): string
    {
        $base = (string) (wp_get_upload_dir()['basedir'] ?? '');
        if ($base === '') {
            throw new \RuntimeException('there is no upload directory');
        }

        return $base . '/' . self::DIRECTORY;
    }
}
