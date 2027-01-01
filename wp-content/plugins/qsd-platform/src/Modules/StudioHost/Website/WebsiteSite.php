<?php

namespace QSD\Platform\Modules\StudioHost\Website;

use QSD\Platform\Modules\StudioHost\StudioStagingPointer;

/**
 * WebsiteSite — shows published templates on the website's own pages, each where
 * its Display Conditions put it. Connected once: from then on a Publish or a
 * change of conditions in the Studio is all it takes.
 *
 * It acts only when the page is drawn by a theme file that is connected: the
 * theme names the file with `add_theme_support('qsd-website-header', [$file])`
 * and calls `do_action('qsd_website_header')` once, where its header belongs and
 * where it prints none of its own. Any other file, theme or child theme gets
 * neither HTML nor CSS, so a second header cannot appear. What a plugin draws
 * itself (`/station/`, `/studio/`, `/website-test/`), the API, feeds and the
 * WordPress admin never come here. The template is chosen, checked and written
 * before anything is sent, so a page has all of it or stays as it was.
 *
 * On staging only, and only for a slot that is on (`WebsitePage::isOn()`):
 * turning the slot off brings every page back and changes no record.
 */
final class WebsiteSite
{
    /** Another slot is added here, and by the theme in the same way. */
    private const SLOTS = ['header'];

    private const TOOLBAR = ':root{--wex-website-top:var(--wp-admin--admin-bar--height)}@media (max-width:600px){:root{--wex-website-top:0px}}';

    /** @var \Closure(): bool */
    private \Closure $isStaging;

    /** @param (\Closure(): bool)|null $isStaging test seam only */
    public function __construct(
        private WebsiteParts $parts = new WebsiteParts(),
        private WebsitePlaces $places = new WebsitePlaces(),
        ?\Closure $isStaging = null
    ) {
        $this->isStaging = $isStaging ?? static fn(): bool => (new StudioStagingPointer())->describeGate()['active'];
    }

    public function register(): void
    {
        // Last, when it is settled which file draws the page.
        add_filter('template_include', [$this, 'connect'], PHP_INT_MAX);
    }

    /** Never changes the file, and never throws: the page is drawn whether or not this works. */
    public function connect(mixed $template): mixed
    {
        $slots = array_filter(self::SLOTS, static fn(string $slot): bool => WebsitePage::isOn($slot) && self::isConnected($slot, $template));
        if ($slots === [] || !($this->isStaging)()) {
            return $template;
        }
        $styles  = [];
        $scripts = [];
        foreach ($slots as $slot) {
            try {
                $address = $this->places->addressOf($GLOBALS['wp_query']);
                $chosen  = $address === null ? null : $this->parts->chosen($slot, $address);
                if ($chosen === null) {
                    continue;
                }
                $part    = $this->parts->written($chosen);
                $styles  = [...$styles, ...$part['styles']];
                $scripts = [...$scripts, ...$part['scripts']];
                add_action("qsd_website_{$slot}", static function () use ($part): void {
                    echo $part['html'], "\n";
                });
                // Only a page that has the Header can go without the theme's own title.
                if ($slot === 'header' && !WebsiteSettings::isOn('page-title')) {
                    add_filter(WebsiteSettings::TITLE_FILTER, '__return_false');
                }
            } catch (\Throwable $problem) {
                error_log("QSD website: a page shows no published {$slot}: {$problem->getMessage()}");
            }
        }
        if ($styles !== []) {
            if ($scripts !== []) {
                $styles = [...$styles, ...$this->belowTheToolbar()];
            }
            // After the theme's own styles, as nothing may come over WEX's. The script is
            // written here and not enqueued, so that no plugin joins, changes or delays it.
            add_action('wp_head', static function () use ($styles, $scripts): void {
                foreach (array_unique($styles) as $style) {
                    echo "<link rel=\"stylesheet\" href=\"{$style}\">\n";
                }
                foreach (array_unique($scripts) as $script) {
                    echo "<script src=\"{$script}\" defer></script>\n";
                }
            }, PHP_INT_MAX);
        }

        return $template;
    }

    /**
     * Tells WEX's script how high WordPress's toolbar is, for a signed-in user who
     * has one (section 6 of WEX's contract). The height is WordPress's own; where
     * WordPress lets the toolbar scroll away, up to 600 pixels, it is none.
     *
     * @return string[]
     */
    private function belowTheToolbar(): array
    {
        try {
            return is_admin_bar_showing() ? [$this->parts->keptCss(self::TOOLBAR)] : [];
        } catch (\Throwable $problem) {
            error_log("QSD website: the Header does not know of the toolbar: {$problem->getMessage()}");

            return [];
        }
    }

    /** Whether the theme says that this very file has a place for the slot. */
    private static function isConnected(string $slot, mixed $template): bool
    {
        $support = get_theme_support("qsd-website-{$slot}");
        $files   = is_array($support) ? ($support[0] ?? null) : null;

        return is_string($template) && $template !== '' && is_array($files) && in_array($template, $files, true);
    }
}
