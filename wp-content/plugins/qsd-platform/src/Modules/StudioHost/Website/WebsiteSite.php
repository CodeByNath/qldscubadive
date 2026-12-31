<?php

namespace QSD\Platform\Modules\StudioHost\Website;

use QSD\Platform\Modules\StudioHost\StudioStagingPointer;

/**
 * WebsiteSite — shows published templates on the website's own pages, each where
 * its Display Conditions put it. Connected once: from then on a Publish or a
 * change of conditions in the Studio is all it takes.
 *
 * It acts only when the page is about to be drawn by the theme. What a plugin
 * draws itself (`/station/`, `/studio/`, `/website-test/`), the API, feeds and
 * the WordPress admin never come here. The template is chosen, checked and
 * written before anything is sent, so a page has all of it or stays as it was.
 *
 * On staging only, and only for a slot that is on (`WebsitePage::isOn()`):
 * turning the slot off brings every page back and changes no record.
 */
final class WebsiteSite
{
    /** Where the theme lets each slot be written. Another slot needs one more line here. */
    private const SLOTS = ['header' => 'wp_body_open'];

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
        $slots = array_filter(self::SLOTS, WebsitePage::isOn(...), ARRAY_FILTER_USE_KEY);
        if ($slots === [] || !is_string($template) || !self::isOfTheme($template) || !($this->isStaging)()) {
            return $template;
        }
        $styles = [];
        foreach ($slots as $slot => $place) {
            try {
                $address = $this->places->addressOf($GLOBALS['wp_query']);
                $chosen  = $address === null ? null : $this->parts->chosen($slot, $address);
                if ($chosen === null) {
                    continue;
                }
                $part   = $this->parts->written($chosen);
                $styles = [...$styles, ...$part['styles']];
                add_action($place, static function () use ($part): void {
                    echo $part['html'], "\n";
                });
            } catch (\Throwable $problem) {
                error_log("QSD website: a page shows no published {$slot}: {$problem->getMessage()}");
            }
        }
        if ($styles !== []) {
            // After the theme's own styles, as nothing may come over WEX's.
            add_action('wp_head', static function () use ($styles): void {
                foreach (array_unique($styles) as $style) {
                    echo "<link rel=\"stylesheet\" href=\"{$style}\">\n";
                }
            }, PHP_INT_MAX);
        }

        return $template;
    }

    private static function isOfTheme(string $template): bool
    {
        foreach ([get_stylesheet_directory(), get_template_directory()] as $directory) {
            if (str_starts_with($template, $directory . '/')) {
                return true;
            }
        }

        return false;
    }
}
