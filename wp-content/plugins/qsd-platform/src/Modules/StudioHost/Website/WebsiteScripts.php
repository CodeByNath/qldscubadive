<?php

namespace QSD\Platform\Modules\StudioHost\Website;

/**
 * WebsiteScripts — QSD's copies of WEX's scripts, one options row for each, by
 * the digest in the release's manifest. In the database because no web server
 * serves that: the only way to a script is `WebsitePage`, which asks
 * `Connections` each time. Never in the uploads directory.
 */
final class WebsiteScripts
{
    public const PREFIX = 'qsd_website_script:';

    /** The script with this digest, or null when there is none or it is not what the digest says. */
    public function read(string $digest): ?string
    {
        $kept     = get_option(self::name($digest), null);
        $contents = is_string($kept) ? base64_decode($kept, true) : false;

        return $contents !== false && hash_equals($digest, self::digest($contents)) ? $contents : null;
    }

    /** @return string the digest */
    public function keep(string $contents): string
    {
        $digest = self::digest($contents);
        if ($this->read($digest) === null) {
            // Base64, so that no character set of the table can change a byte.
            update_option(self::name($digest), base64_encode($contents), false);
            if ($this->read($digest) === null) {
                throw new \RuntimeException('a script could not be stored');
            }
        }

        return $digest;
    }

    public function remove(string $digest): void
    {
        delete_option(self::name($digest));
    }

    public static function digest(string $contents): string
    {
        return 'sha384-' . base64_encode(hash('sha384', $contents, true));
    }

    /** Hashed again because option names do not tell upper from lower case. */
    private static function name(string $digest): string
    {
        return self::PREFIX . hash('sha256', $digest);
    }
}
