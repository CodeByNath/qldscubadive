# QSD Website Delivery — Studio adapters and staging proof

Status: AWAITING REVIEWER REVIEW
Phase: 8 — Website Settings and native Connections adapters
Actor: REVIEWER
Builder: Claude Code in QSD

Owner approved 1 January 2027: complete both adapters and staging verification in one package. WEX delivery accepted and Studio 540 released (source `768af7473d5c42bc0c5eaf82c39c0622afc1a490`, [successful WEX deploy 53129509010](https://github.com/CodeByNath/WEXdesigns/actions/runs/53129509010)). WEX is read-only reference; no WEX changes, release or pointer change. QSD is primary.

## Baseline and authority

Reuse existing `wex-header-hover-compatibility`, staging `28e25aab47286d44aac30fde8301f2716830c93c`; main `847724769e2b00e52d8bce2135b8c8f33953dfe3` unchanged. No new branch. Preserve [Phase 7 accepted safeguards and outstanding Owner runtime gates](https://github.com/CodeByNath/qldscubadive/blob/16af2306367978e9168a93986f1139a6edcfa72a/project-work/wex-website-delivery.md). No main promotion authorised. QSD architecture standards §9, Studio Host, Studio Connections and Website Delivery Code Maps, current implementation and platform skill govern QSD. Implement the immutable WEX consumer briefs at `fa87d3b40834c74d42bd99a1fd9d421c3a332856`: [Website Settings](https://github.com/CodeByNath/WEXdesigns/blob/fa87d3b40834c74d42bd99a1fd9d421c3a332856/docs/integration/qsd-website-settings.md), [Connections](https://github.com/CodeByNath/WEXdesigns/blob/fa87d3b40834c74d42bd99a1fd9d421c3a332856/docs/integration/qsd-studio-connections.md). Do not import WEX architecture or create parallel UI/storage.

## Package

1. Implement `websiteSettingsAdapter.load/save` through bounded `qsd/v1` host routes; authoritative site-scoped storage, atomic revision check, authenticated read and `manage_options`/nonce write, strict IDs/booleans, meaningful errors. Existing installations read all three On without writing defaults. Apply admin-bar off on public requests (no layout gap), page-title off only to QSD Shell placeholder H1 where a published Header is actually shown, exit-link off only to Studio menu. Preserve admin recovery, title metadata/robots, other themes, Station and API. Cache invalidation; unreadable settings fall back safely.
2. Implement `connectionAdapter.load/decide` on existing approval routes/store. Map fixed `about` fields and unavailable nulls; preserve terms, offer, site/user permission and approval history. Update `websiteDraws` in place before resolving. Suppress legacy prompt/button only after WEX mount and usable adapter readiness; retain compatible fallback for earlier releases and unusable adapters. No duplicate prompts or automatic approval. Preserve digest-checked private script storage and revocation gates; no public JS copies.
3. Verify real WordPress and staging: admin/editor/signed-out, stale revision/offer, invalid input/nonces, no writes on load or adapter registration, readback, refused saves, 540, 539 (Connections only) and 538 legacy fallback, no reload or lost edits. Check Header Publish, Display Conditions, menus, scroll and Foundation regressions using isolated fixtures; cache invalidation, old script URL denial, no toolbar gap and no duplicate title where Header shown. Do not consent, revoke, change settings or publish Owner records on shared staging on Owner's behalf. Record blocked live checks separately and hand them to Owner; do not bypass bot challenge.

## Delivery and stop gates

Run `npm test` and `npm run docs:check` from plugin root; update affected maps/roadmap. Push existing topic; deploy exact candidate via existing staging-only workflow, verify CI and staging diagnostics (release/adapter/script state). No new deploy paths, credentials, WEX Shell migration, business changes, production or WEX modifications. Keep automatic compatible WEX staging releases intact; use pinned contracts for tests, not a permanent release pin. Record exact SHA, CI/deployment/runtime evidence, remaining Owner checks and limitations in this file. Set AWAITING REVIEWER REVIEW; stop.

## Builder handoff (1 January 2027)

Topic `wex-header-hover-compatibility` and `staging`: `c23fc74982307f73de5004b1f6c54b941643d48b`, one commit on `28e25aa`. `main` unchanged at `8477247`. No WEX write; no Owner consent, setting or Publish made.

**Website settings.** `GET studio/website/settings`, `PUT …/{id}` (`manage_options` and nonce). One compare-and-swap row `qsd_website_settings`; all on until changed. The title goes through a new theme filter, only where the Header is shown; another theme gets `null` with the reason. New map: `website-settings.md`.

**Connections.** `connectionAdapter` on the existing routes and approvals. `about` has WEX's fixed names; terms (2), offers and history are unchanged, so nobody is asked again for this. QSD's dialog waits for WEX's start, then appears only without `data-wex-studio-connections="ready"`, or when the Studio does not start.

**Local tests:** typecheck, 1,468 PHP checks, build, 29/29 JS scripts, `docs:check` pass (parts of `npm test`, run in parallel).

**Isolated WordPress 7.2 + MariaDB, Chrome, real WEX releases:**

| Checked | Result |
|---|---|
| 538 / 539 / 540 | QSD's dialog once / WEX's only / WEX's only; opening writes nothing |
| Back to 538 by a rollback pointer | QSD's dialog and button again; decisions and settings kept |
| Two tabs, old offer or revision | 409 with QSD's sentence, new state shown; of three real writes at once, one lands |
| Edit, Publish, approve, Publish | Refused, then published with the edit, same document |
| Stop using it | No script on the page; its address gives 404 |
| Bar off, administrator whose profile asks for it | None and no gap on home, page, post, search, 404; `/wp-admin/` keeps it |
| Title off | No `<h1>` with the Header, back with the slot off; `<title>` and robots unchanged |
| Exit off | Gone from the menu; `/wp-admin/` opens |
| Manager / signed out / no or bad nonce / invalid input | 403 / 401 / 401, 403 / 400; row unchanged |
| Damaged row | Page as with nothing stored, logged |
| Scroll, menus, Display Conditions | Work as before. Foundation: load only, nothing was stored there; saving is covered by the PHP tests |

**CI and deployment:** [run 53135724322](https://github.com/CodeByNath/qldscubadive/actions/runs/53135724322) at this SHA: every step of `test` and `deploy-staging` succeeded. I cannot read its logs signed out. **Please read the diagnostic there:** `settings` should be revision 0 with all on, `publicScripts` 0.

**Live staging, signed out, read only** (no bot challenge met): the front page draws with 540, shows the Header, one `<h1>` and the script once. The script's address gives WEX's exact bytes, so an approval already stood there. Its old uploads address gives no script. Settings and Connections routes answer 401.

**Found on staging, from Phase 7, not changed here:** the host adds a second header, `cache-control: max-age=2592000`, to the approved script beside QSD's `private, no-store`. By the HTTP rules `no-store` wins, and the proxy answered MISS, but keeping it out of every cache after *Stop using it* is not proven there. Please decide whether it needs work.

**For the Owner, on staging:** Account, Settings: switch bar, title and exit link and look at the pages; Tools, Connections: opens without QSD's button under the Studio; then Publish and scroll as usual.

**Not proven:** anything signed in on staging; Safari, Firefox, a phone; a real cache HIT (`x-proxy-cache: MISS` seen).

**Limits, please confirm:** (1) a damaged settings row is never overwritten, as with approvals, so it must be removed by hand. (2) A bad nonce gets WordPress's own words. (3) WEX's notice "Saved, but not published" still stays after a later Publish succeeds (WEX's, known).
