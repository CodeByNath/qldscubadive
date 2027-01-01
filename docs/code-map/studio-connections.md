# Studio Connections

What a WEX Studio release may do on this website beyond being drawn, and an administrator's approval of it. Decision: [Architecture Standards §9](../architecture/platform-architecture-standards-v1.md#9-wex-integration-boundary-owner-approved-28-december-2026). The first capability is WEX's script for a Header that moves with scrolling and a full screen menu (WEX ADR 0057 and 0058).

Backend root: `wp-content/plugins/qsd-platform/src/Modules/StudioHost/Connections/`

## Ownership

- `Capability.php` — the closed list of what can be approved, in QSD's own words: producer contract, `terms`, and the text the administrator reads. A release never describes itself.
- `ConnectionStore.php` — one `qsd_studio_connection:` options row for each capability: decision, contract, terms, release at the time, user, time, website and up to 20 earlier decisions. One compare-and-swap statement for each write. No credential, no Platform ID.
- `Connections.php` — whether a capability is in use. Everything that offers, publishes, writes or serves it asks here.
- `Http/StudioConnectionController.php` (one level up) — `GET studio/connections` for a platform manager; `PUT studio/connections/{id}` also needs `manage_options`, the rule for provider secrets.
- `app/modules/studio-host/js/studio-connections.js` — `connectionAdapter` (`load`, `decide`) for a Studio with its own screen (WEX ADR 0064, release 539 on), and QSD's native dialog and **Connections** button for one without. No styles, and nothing inside what WEX draws.
- [Website Delivery](website-delivery.md) owns the checked copy of the script (`WebsiteRelease`, `WebsiteScripts`) and the pages that load it.

## When it is in use

All of these, checked on the server each time:

1. An approval stands for this website's address, this contract and these terms.
2. The release in use names the script QSD knows, and QSD's copy has the digest of the release's manifest.

Then `websiteDraws` has `scroll`, a Publish that needs the script is accepted (otherwise 409, nothing stored), pages that show a part load it once, and its address answers. If either ends, the Header still shows and stands still, and no record changes.

That address is the only one: the copy is in the database, never in the uploads directory. It is sent `private, no-store`, so each page load asks again. A page already open keeps running the script until it is left or loaded again. A copy that a browser or proxy took before 1 January 2027 was marked as good for a year, but no page names it once the approval ends.

The script is trusted code of this website, not a sandbox: the dialog says so. The digest proves whose it is, not what it does.

## Asking

- WEX marks the mount `data-wex-studio-connections="ready"` once it has the adapter: QSD then shows and asks nothing. Otherwise, also when the Studio does not start, QSD's dialog is there. It waits for WEX's start, so nobody is asked twice.
- `about` has WEX's fixed names. They are no part of `terms` or the `offer`.
- An administrator is asked when the Studio opens, while nothing was decided. **Not now** is kept; **Connections** opens it again. Closing decides nothing.
- A later release with the same contract does not ask. A changed `contract` or raised `terms` does, and is not used until approved.
- A script QSD does not know is not fetched. It is listed as unavailable, with the reason.
- The browser sends yes or no and the `offer` it was shown. An offer for another website, other terms or an earlier revision gets 409. The same answer sent twice by one user is one decision.
- Each answer changes `websiteDraws` in place before the adapter resolves: no reload, and no edit is lost. A late older answer is not applied.

## Adding a capability

Add it to `Capability::KNOWN`, teach `WebsiteRelease` its file, keep that file in `WebsiteScripts`, and make its consumer ask `Connections`. Only for an accepted WEX contract. Menus, `website()` and storage were connected before this and are not asked for.

## Tests

`tests/studio-connections.php`, `scripts/studio-connections-contract.mjs`. The staging diagnostic prints each capability's status.
