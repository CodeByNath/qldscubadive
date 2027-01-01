<?php

namespace QSD\Platform\Modules\StudioHost\Connections;

use QSD\Platform\Modules\StudioHost\StudioStorageFailure;
use QSD\Platform\Modules\StudioHost\Website\WebsiteCache;
use QSD\Platform\Modules\StudioHost\Website\WebsiteRelease;

/**
 * Connections — which capabilities of a WEX release this website uses. One is in
 * use only while an administrator's approval stands for exactly what it is now
 * (this website, contract and terms) and QSD's checked copy of it is whole.
 * Everything that offers, publishes, writes or serves it asks here, on the server.
 *
 * An approval is not for one release: later releases with the same contract go
 * on without asking. A capability QSD does not know can be neither approved nor
 * used, however a release names it.
 */
final class Connections
{
    public const APPROVED  = 'approved';
    public const DECLINED  = 'declined';
    public const DECISIONS = [self::APPROVED, self::DECLINED];

    /** @param array<string, array{contract: string, terms: int, name: string, about: array<string, string>}> $known test seam only */
    public function __construct(
        private WebsiteRelease $release = new WebsiteRelease(),
        private ConnectionStore $store = new ConnectionStore(),
        private WebsiteCache $cache = new WebsiteCache(),
        private array $known = Capability::KNOWN
    ) {}

    /** The script's path in the release in use while it may be used, otherwise null. Never throws: what cannot be read is not approved. */
    public function script(): ?string
    {
        try {
            return $this->isApproved(Capability::SCROLL) ? $this->release->script() : null;
        } catch (\Throwable $problem) {
            error_log("QSD Studio: a connection could not be read, so it is not used: {$problem->getMessage()}");

            return null;
        }
    }

    /** A script's checked contents, also of an earlier release for pages already open; null unless it may be used. */
    public function scriptFile(string $releaseId, string $path): ?string
    {
        return $this->isApproved(Capability::SCROLL) ? $this->release->scriptFile($releaseId, $path) : null;
    }

    /**
     * Each capability as the administrator is shown it, then what the release has
     * that QSD does not know. `status` is `active`, `ask` (never decided, or for
     * other terms than now), `declined`, `waiting` (approved, but not usable now)
     * or `unavailable`; `offer` names what a decision is about.
     *
     * @return list<array<string, mixed>>
     */
    public function all(): array
    {
        $all = [];
        foreach ($this->known as $id => $capability) {
            $row      = $this->store->read($id);
            $decision = $this->stands($id, $row) ? $row['decision'] : null;
            $problem  = $this->problem();
            $all[]    = [
                'id'       => $id,
                'name'     => $capability['name'],
                'about'    => $capability['about'],
                'status'   => match (true) {
                    $decision === self::APPROVED => $problem === null ? 'active' : 'waiting',
                    $problem !== null            => 'unavailable',
                    default                      => $decision ?? 'ask',
                },
                'reason'   => $problem,
                'decision' => $decision === null ? null : ['is' => $decision, 'by' => $row['by'], 'at' => $row['at']],
                'offer'    => $this->offer($id, $row['revision'] ?? 0),
            ];
        }
        foreach ($this->release->unknownScripts() as $name) {
            $all[] = [
                'id' => null, 'name' => $name, 'about' => null, 'status' => 'unavailable', 'decision' => null, 'offer' => null,
                'reason' => 'This website does not know this part of the Studio release, so it does not use it. QSD has to be updated first.',
            ];
        }

        return $all;
    }

    /**
     * Stores a decision. The browser says only yes or no and which offer it saw;
     * what is approved is always what QSD has now. The same answer sent twice is
     * one decision; one to an offer that has changed is refused.
     */
    public function decide(string $id, string $decision, string $offer, int $by): void
    {
        $capability = $this->known[$id] ?? throw new StudioStorageFailure('This website has no such connection.', 404);
        $row        = $this->store->read($id);
        $revision   = $row['revision'] ?? 0;
        $isSame     = $this->stands($id, $row) && $row['decision'] === $decision;
        if (!hash_equals($this->offer($id, $revision), $offer)) {
            if ($isSame && $row['by'] === $by && hash_equals($this->offer($id, $revision - 1), $offer)) {
                return;
            }
            throw ConnectionStore::changed();
        }
        if ($isSame) {
            return;
        }
        $problem = $this->problem();
        if ($decision === self::APPROVED && $problem !== null) {
            throw new StudioStorageFailure($problem, 409);
        }
        $this->store->write($id, $revision, self::site(), [
            'decision' => $decision,
            'contract' => $capability['contract'],
            'terms'    => $capability['terms'],
            'release'  => $this->release->current()['releaseId'] ?? null,
            'by'       => $by,
            'at'       => gmdate(DATE_ATOM),
        ]);
        // Pages in the cache were written with or without it.
        $this->cache->clear();
    }

    private function isApproved(string $id): bool
    {
        $row = $this->store->read($id);

        return $this->stands($id, $row) && $row['decision'] === self::APPROVED;
    }

    /** Whether a decision is about this website and what the capability is now. */
    private function stands(string $id, ?array $row): bool
    {
        return $row !== null && isset($this->known[$id]) && $row['site'] === self::site()
            && $row['contract'] === $this->known[$id]['contract'] && $row['terms'] === $this->known[$id]['terms'];
    }

    /** Why it cannot be used now, whatever was decided; null when it can. */
    private function problem(): ?string
    {
        return match (true) {
            $this->release->script() !== null      => null,
            $this->release->current() === null     => 'This website has no copy of a Studio release yet.',
            $this->release->namesScript() === false => 'The Studio release this website uses does not have it in a form QSD knows.',
            default                                => 'QSD\'s copy of it is missing or failed its check. Opening the Studio again tries to copy it.',
        };
    }

    private function offer(string $id, int $revision): string
    {
        return hash('sha256', (string) json_encode([self::site(), $id, $this->known[$id]['contract'], $this->known[$id]['terms'], $revision]));
    }

    private static function site(): string
    {
        return home_url('/');
    }
}
