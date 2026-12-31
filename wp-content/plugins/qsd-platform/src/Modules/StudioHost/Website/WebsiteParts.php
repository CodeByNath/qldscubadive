<?php

namespace QSD\Platform\Modules\StudioHost\Website;

use QSD\Platform\Modules\StudioHost\Connections\Connections;
use QSD\Platform\Modules\StudioHost\StudioRecordStore;

/**
 * WebsiteParts — the published template that a slot shows on one page of the
 * website, and that template written as HTML with its styles and, while it is
 * approved, WEX's script. The test page
 * (`WebsitePage`) and the website's own pages (`WebsiteSite`) both ask here, so
 * a rule means the same on each.
 */
final class WebsiteParts
{
    public const FILES_AT = 'qsd-website';

    public function __construct(
        private StudioRecordStore $store = new StudioRecordStore(),
        private WebsiteFiles $files = new WebsiteFiles(),
        private WebsiteRelease $release = new WebsiteRelease(),
        private WebsitePlaces $places = new WebsitePlaces(),
        private Connections $connections = new Connections()
    ) {}

    /**
     * Of the templates that fit the page, those not published for the website are
     * passed over. One that cannot be read is an error, never silently another
     * template.
     *
     * @param array{where: string, type: string, id?: string} $address
     * @param string|null $otherwise a template shown where nothing else fits, while it has no conditions
     * @return array{id: string, record: string, version: string}|null null when there is none
     */
    public function chosen(string $slot, array $address, ?string $otherwise = null): ?array
    {
        $conditions = $this->store->conditions();
        $places     = $this->places->isAddress($address) ? $this->places->at($address) : null;
        $ids        = $places === null ? [] : WebsiteConditions::fitting($conditions, $places);
        if ($otherwise !== null && !array_key_exists($otherwise, $conditions)) {
            $ids[] = $otherwise;
        }
        foreach ($ids as $id) {
            $pair = $this->store->published(StudioRecordStore::TEMPLATE_PREFIX . $id);
            if ($pair['record'] !== null && $pair['version'] !== null && json_decode($pair['record'])->kind === $slot) {
                return ['id' => $id, ...$pair];
            }
        }

        return null;
    }

    /**
     * Checked again before it is written; throws when it cannot be shown.
     *
     * @param array{id: string, record: string, version: string} $chosen
     * @return array{html: string, styles: string[], scripts: string[], hosts: string[]} `scripts` is empty while the script may not be used; the part then stands still
     */
    public function written(array $chosen): array
    {
        $release = $this->release->current() ?? throw new \RuntimeException('there is no website release yet');
        $part    = WebsiteVersion::part($chosen['version'], $chosen['record'], $chosen['id']);
        if ($part === null || !in_array($part->schema, $release['parts'], true)) {
            throw new \RuntimeException("the version of {$chosen['id']} cannot be shown with this release");
        }
        $written = WebsiteWriter::part($part, $release['devices']);
        $at      = (string) parse_url(home_url('/'), PHP_URL_PATH) . self::FILES_AT;
        $script  = $this->connections->script();
        $css     = array_filter([$this->foundation($release), $written['css']], static fn(string $css): bool => $css !== '');

        return [
            'html'    => $written['html'],
            'styles'  => [
                ...array_map(static fn(string $style): string => "{$at}/release/{$release['releaseId']}/{$style}", $release['styles']),
                ...array_map($this->keptCss(...), array_values($css)),
            ],
            'scripts' => $script === null ? [] : ["{$at}/release/{$release['releaseId']}/{$script}"],
            'hosts'   => WebsiteWriter::pictureHosts($part->root),
        ];
    }

    /** Keeps CSS of QSD's own beside the parts'. @return string its address */
    public function keptCss(string $css): string
    {
        return parse_url(home_url('/'), PHP_URL_PATH) . self::FILES_AT . "/css/{$this->files->keepCss($css)}.css";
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
}
