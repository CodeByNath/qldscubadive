<?php

namespace QSD\Platform\Modules\StudioHost;

/**
 * StudioMemoryGuard — refuses template-list work that this very request has no
 * memory for, so it fails as an ordinary error rather than a crashed process.
 *
 * It reads the limit and usage of the process it runs in, at the moment it is
 * asked. No limit (`-1`) always passes, leaving the store's own row and byte
 * caps; a limit that cannot be read never does.
 */
final class StudioMemoryGuard
{
    /**
     * Memory per stored byte to read, decode, keep and serialize a template.
     * Measured at 12.1 for the densest legal one.
     */
    public const PER_BYTE = 13;

    /** Per stored byte already decoded: its JSON, a copy while that grows, and an output buffer. */
    public const PER_BYTE_READ = 3;

    /** Left for the rest of the request. */
    public const RESERVE = 8_388_608;

    /**
     * @param (\Closure(): string)|null $limit Test seam only; production reads `memory_limit`.
     * @param (\Closure(): int)|null $usage Test seam only; production reads memory held from the system, which is what the limit counts.
     */
    public function __construct(private ?\Closure $limit = null, private ?\Closure $usage = null) {}

    /**
     * @param int $next stored bytes about to be read or decoded
     * @param int $read stored bytes already decoded and still to be serialized
     */
    public function assertRoom(int $next, int $read): void
    {
        $limit = wp_convert_hr_to_bytes($this->limit === null ? (string) ini_get('memory_limit') : ($this->limit)());
        if ($limit === -1) {
            return;
        }
        if ($limit <= 0) {
            throw new StudioStorageFailure('The templates were not listed: the server memory limit could not be read.');
        }
        $usage = $this->usage === null ? memory_get_usage(true) : ($this->usage)();
        if ($usage + self::RESERVE + self::PER_BYTE * $next + self::PER_BYTE_READ * $read > $limit) {
            throw new StudioStorageFailure('The templates were not listed: the server does not have enough free memory.');
        }
    }
}
