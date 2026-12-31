<?php

namespace QSD\Platform\Modules\StudioHost\Website;

/**
 * WebsiteCache — makes visitors get the new pages after a Publish, a removal, a
 * change of conditions, a switch, or a new release.
 * Called once the write has ended. A failure never undoes the write: it is
 * logged with the reason, and tried again later.
 *
 * SiteGround's page cache is cleared through its own plugin when that is
 * active. Without it the host keeps no copy of WordPress pages, so there is
 * nothing to clear, and browsers are told to ask every time.
 */
final class WebsiteCache
{
    public const RETRY         = 'qsd_website_clear_again';
    private const MAX_ATTEMPTS = 5;

    /** @var \Closure(): void clears every page of this site; throws when it could not */
    private \Closure $purge;

    /** @param (\Closure(): void)|null $purge test seam only */
    public function __construct(?\Closure $purge = null)
    {
        $this->purge = $purge ?? static function (): void {
            // Without an address: with one, SiteGround documents that only that page is cleared.
            if (function_exists('sg_cachepress_purge_cache') && sg_cachepress_purge_cache() === false) {
                throw new \RuntimeException('the page cache refused');
            }
        };
    }

    public function register(): void
    {
        add_action(self::RETRY, [$this, 'clear']);
    }

    /** The whole website: a rule can put a template on any page. */
    public function clear(int $attempt = 1): void
    {
        try {
            ($this->purge)();
        } catch (\Throwable $problem) {
            error_log("QSD website: the pages were not cleared (attempt {$attempt}): {$problem->getMessage()}");
            if ($attempt < self::MAX_ATTEMPTS) {
                wp_schedule_single_event(time() + 60 * $attempt, self::RETRY, [$attempt + 1]);
            }
        }
    }
}
