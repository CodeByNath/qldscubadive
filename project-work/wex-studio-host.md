# QSD Studio — website persistence integration

Status: AWAITING REVIEWER REVIEW
Phase: 2 — WEX website storage integration (one complete package)
Actor: REVIEWER
Owner approval: 26 December 2026 — integrate storage, reuse existing infrastructure, then independent review. QSD only; staging only.

## Accepted baseline and authority

Phase 1L release consumer is accepted/CLOSED (staging `e88b69b48da3e4cbc984ec4c39f2a106daf72d36`, CI 39110214065, verified sequence 6). [Full earlier handover and evidence](https://github.com/CodeByNath/qldscubadive/blob/7233ee16da7bd7824664c768fd4550ace9d0ba5a/project-work/wex-studio-host.md). Security runtime remains deferred; no other active phase. Read QSD AGENTS, ai-index, roadmap, Studio Host and Account Code Maps, architecture skill/ownership and lifecycle contract, actual main/staging/topic diff and tests. Reuse existing `wex-studio-staging-package` only after confirming safe ancestry and no unrelated work; four-branch cap, no fifth branch. Preserve staging-only release pointer, SRI, auth and logo binding.

## Reuse first

Audit `StudioStorage`, `StudioStorageController`, `StudioAssetGateway`, `PlatformAccess`, account/available media ownership, existing persistence and form configuration patterns. Private root `QSD_STUDIO_PRIVATE_ROOT` requires explicit initialization and non-public verification; existing identity endpoint stores only one bounded identity blob, not an atomic identity adapter or website store. Extend appropriate existing host infrastructure with typed business-scoped resources; never put templates in identity.json, introduce a generic file API, duplicate Platform Identifier, or transfer Account/Service ownership. Preserve stable WEX IDs, existing QSD IDs and domain contracts. AccountMedia is brand-only; reuse verified media primitives/authority without merging unrelated records.

## Reviewer-supplied WEX contract (no Builder cross-repo access)

WEX main `05aa7939daa6206783df75a9416f2019a738ee87`, release 515 source `a2c6f9bff7604eeefc657f59132d0bc39aa61d0c`; integration brief `docs/integration/qsd-studio-storage-brief.md` inspected by Reviewer. Implement:

- `templateAdapter.load(id)` returns exactly {template,published} (each record/null); save(template), publish(template), remove(id) return exactly {persisted:true,revision} (nonnegative integer); list() returns saved records or published fallback. Independent saved/published snapshots; publish follows save; rename saves only; duplicate independent; remove both only for selected id. Support `wex-template-configuration@2` and read @1; nested roots/children, non-fixed IDs/kinds of lowercase hyphenated words up to 120 chars, optional name up to 80. Preserve entire record.
- `foundationProfileAdapter.load()` returns exactly {profile,published}; save/publish same receipt. `wex-foundation-profile@1` sparse colours object, optional custom array with stable ids. Replace whole profile, never merge defaults; reset/removal persists.
- Before WEX entry runs, extend existing `globalThis.wexStudioHostOptions` with both adapters; preserve bindings. Listen on document for `wex:admin-media-pick` (preventDefault, library with upload) and `wex:admin-media-files` (store first file); handle only events with detail.choose. Return choose({src,alt}) after success: stable HTTPS URL ≤2048, alt text ≤500, empty allowed. Reject errors, MIME/size validation; no unsafe SVG or expiring URLs; protect referenced media. Do not intercept Service events.
- Server session-derived business scope, capability and nonce on every operation; no browser-trusted business ID, public drafts, arbitrary paths or unbounded payloads. Strict shape/schema validation, preserve {} vs [], absent optional keys, exact UTF-8/slashes/HTML text; metadata/revision outside payload. Atomic durable writes, monotonically increasing receipts, failure rejects without altering last good record; last-save-wins contract, document recovery. Check response.ok.

## Acceptance and handoff

Verify Header with untouched Div, new template/component/page, rename/duplicate/delete, published snapshot unchanged after later save, upload/library/failure, Foundation edit/custom/reset, cross-browser refresh, rejected writes, signed-out/cross-business denial, quotes/backslash/emoji/literal markup. Preserve identity, logo, existing services and release delivery. Run npm test and npm run docs:check. Update existing roadmap (correct stale Studio status), Code Map/local instructions; record storage owner/location, exact pushed candidate SHA, CI and staging/runtime evidence distinctly. Use existing guarded staging deployment only after required review gate; no production, WEX edits, public routing/rendering/CSS kits, linked components, forms or live business data expansion. One final handoff: AWAITING REVIEWER REVIEW; stop. Ask Reviewer for any missing WEX schema detail, never fetch WEX.

## Owner override — read-only WEX reference (26 December 2026)

Recorded by BUILDER:CODER from the Owner's explicit answer in chat. The work file lacked WEX record field names, template id format and media event detail. Exception: read-only reading of the storage brief and related schema/adapter source from the Owner's local `WEXdesigns` checkout, at the pinned release commit. No WEX edits, fetch, checkout or push. All other exclusions stand.

## Builder handoff — Phase 2 (26 December 2026)

Candidate: `wex-studio-staging-package` at `145ec750c2ced94d2453721a90fdf81d1efdab86` (parent `e88b69b`, verified on origin). WEX read only: brief at `05aa793`; two schemas and two test adapters at `a2c6f9b`; media event shapes taken from the brief.

**Already existed:** host route, capability, release consumer, identity blob, `AccountMedia` rules, Account's compare-and-swap pattern.
**Added:** record validator, store and REST controller; media controller; inline WEX adapters and picture events. `AccountMedia` gained a directory argument.
**Records:** this site's options table, `qsd_studio_template:{id}` and `qsd_studio_foundation_profile`, `autoload=no`. Pictures: `uploads/qsd-studio/`. Business scope is the site; no route takes a business id. Recovery: each row keeps the previous saved/published copy, restored by an administrator in the database.

**Evidence, local only** (PHP 8.5.8, Node 24.21): `npm test` exit 0, 28/28 JS scripts, `npm run docs:check` 52 files/21 Code Maps. New: `tests/studio-records.php`, `tests/studio-media.php`, `contract:studio-host-adapters`.
**Not run:** CI (topic pushes do not trigger it; CI uses PHP 8.2/Node 20), WordPress, MySQL, browser, staging. None of the brief's ten checks is runtime-proven. No deploy, PR, production or WEX change. Drive handover not read or updated (connector unauthorised).

**For Reviewer decision:**
1. Database rows instead of `QSD_STUDIO_PRIVATE_ROOT`, so no host configuration is needed.
2. Picture library is a native unstyled `dialog`; thumbnails carry `width="160"` and failures use `window.alert`. No CSS or inline style, but the 160 is Builder-chosen.
3. Pictures store no alt text; `choose` sends `''`.
4. `@1` is readable but refused on write. Limits: 1 MiB a record, 500 live templates, 500 library pictures listed, 5 MB a picture.
5. Uploaded pictures are public by URL, including ones used only in drafts.
