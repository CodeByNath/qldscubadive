# QSD Website Delivery — Initial capability approval and scroll runtime

Status: AWAITING REVIEWER REVIEW
Phase: 7 — One QSD host connection/approval and scroll-support package
Actor: REVIEWER — review the connection and scroll candidate
Builder: Claude Code in QSD

**Owner approved 31 December 2026. Proceed with safeguards.** Establish a reusable initial connection and owner approval mechanism in QSD Studio, then complete scroll support through that mechanism. Ordinary design/Display Conditions changes must not require QSD code or new approval. QSD is the first adopter; future sites should reuse this connection contract.

## Baseline and authority

Repository `CodeByNath/qldscubadive` only. Continue existing topic `wex-header-hover-compatibility` from staging `11a20861b5fc5f73c4b592269c8c17980c34b9eb`; main `847724769e2b00e52d8bce2135b8c8f33953dfe3` unchanged. No second topic. [Phase 6 accepted staging evidence](https://github.com/CodeByNath/qldscubadive/blob/48c2276a65d4cc11c83d26def91b8ddc9a72a393/project-work/wex-website-delivery.md). Save compatibility fixed; scroll blocks Publish. Read governance, roadmap, architecture skill, Studio Host/Website Delivery and Settings/security ownership, source and the verified immutable producer contract (ADR 0057/0058 requirements; no live WEX development dependency). Establish the Owner-approved decision in the appropriate QSD architecture authority before implementing; update roadmap/handover and affected maps in the candidate.

## Single package

1. Extend existing Studio host/release/website adapter, not a new plugin or Station. Discover supported connection requirements from the trusted verified release contract at initial connection and subsequent compatible advances. Model approval as site-scoped host configuration with stable capability/contract identity, not business Platform IDs or credential storage. Audit existing authorization before adding persistence; no parallel security system.
2. In `/studio/`, present an accessible host-owned consent prompt using the existing native dialog precedent, without WEX markup/styles/DOM changes. Explain provider, capability, purpose, resources, public/runtime scope, actual data/permissions, consequences and approval status; Approve or Not now, with later review/approval. Only appropriately authorized signed-in site administrators can approve through nonce-protected server mutations; server derives verified scope, records actor/time and approval, handles retries/concurrency. No implicit approval, browser-trusted grants or blocking Studio access. Preserve existing functioning connections; do not reprompt for ordinary compatible releases within approved scope. New permissions require consent; unknown/incompatible capabilities remain unavailable with actionable reason, never arbitrary executable code. No forced refresh or loss of in-progress edits.
3. First capability: scroll runtime. Verify exact producer manifest/script/contract, immutable provenance, paths, bounded file types/sizes and digests; copy locally via existing website release path, including safe repair of already-copied releases missing scripts. Activate only verified, approved and runtime-ready capability; advertise exact producer-supported `websiteDraws` token only then. Serve required scripts once on eligible rendered public/test pages with correct MIME/CSP/cache; never admin/API/private or unmatched pages. Preserve current working release, records and fallback on missing/invalid assets, denial or failed activation. Enforce server-side publish/runtime guards; no spoofed flags or weakened artifact validation. Prove stay/shrink/bottom/hide and associated supported menu behaviour.

## Safety and handback

No WEX repository writes, upstream schema/design or release/pointer changes, WEX error-feedback work, new dependency on WEX development, data reset, forced publishing, main merge or production deployment. Preserve hover fix, existing stored bytes, lifecycle, routes, cache, conditions, permissions and website sequence; no rollback before `11a2086` if hover stored. Prior real cache HIT invalidation proof remains prerequisite to production.

Test consent/decline/revisit, unauthorized/replayed/stale/foreign-site grants, compatible advances, expanded/unknown capability, tampering, missing assets, fallback, duplicate scripts, existing records, exact Publish and actual/test-page eligibility using isolated fixtures. Run `npm test` and `npm run docs:check`; stage only through existing safeguards. Report exact pushed SHA, CI/deploy and actual runtime separately, including prompt and scroll proof; real Owner records/consent/Publish only by Owner or separate explicit permission. If producer contract cannot support the QSD-only approach, document exact gap and stop; never improvise WEX change. Update this file to AWAITING REVIEWER REVIEW; stop.

## Builder report (31 December 2026)

**Candidate:** `9431c48e8b6dbc7670656de9fd8608c346405902`, one commit on `11a2086`. Topic `wex-header-hover-compatibility` and `staging` are both at it (plain fast-forwards). `main` and WEX are unchanged.

**Built:** new Code Map `docs/code-map/studio-connections.md`; decision in Architecture Standards §9; roadmap updated.
- Closed capability list, site-scoped approval row (compare-and-swap; actor, time, contract, terms), `GET`/`PUT studio/connections`. Deciding needs `manage_options`, the existing rule for provider secrets.
- Native dialog in `/studio/`: Approve, Not now, later review through a Connections button, Stop using it. Takes effect without a reload.
- The release's script is copied and digest-checked; a copy without it is completed when a manager next opens the Studio. Loading, serving, `websiteDraws` and Publish (409) are all gated on approval and a whole copy.
- `/website-test/` is now long enough to scroll and marks its footer. WEX's shared fixture file was replaced whole with the one from release source `7f86632f` (101 cases).

**Checks:** typecheck, PHP tests, build, 29 JS scripts and `docs:check` pass locally. [CI/deploy 52942477468](https://github.com/CodeByNath/qldscubadive/actions/runs/52942477468) at the exact SHA: every step of test and deploy-staging succeeded.

**Local runtime, not staging:** throwaway WordPress 7.2, MariaDB, the real release 537, WEX's fixture Header, headless Chrome.
- The Studio's own Publish was refused with the Owner's message, then accepted after approval in the same open document. A manager cannot approve (403).
- Stay, shrink, bottom, return and menus at 1440, 900 and 375 pixels. Hide and reduced motion at 1440; hide needed a tall footer added in the browser. Without JavaScript the Header stands still. No security header errors.
- A copy without the script was completed by one Studio visit.

**Not proven on staging:** the live pages, prompt, approval, Publish and scrolling. SiteGround answered the Builder's signed-out requests with a bot challenge (202), which was not bypassed. The smoke check only lists files, and the Builder could not read the diagnostic's Summary: please check `scriptCopied`, `connections` and `contractFailed` there. Also not run: Safari, Firefox, a real phone. The cache HIT proof is still open.

**For review:**
- The Connections button makes the Studio's page 22 pixels taller than the window. A place inside the Studio needs WEX.
- WEX's notice "Saved, but not published" stays after a later Publish succeeds, until closed.
- The theme's own pages are short and have no footer, so movement shows best on `/website-test/`.
- Rollback to `11a2086` ignores the approval; a published scroll Header then stands still.

Next action: Reviewer reviews the candidate. The Owner's approval and Publish on staging are the Owner's own.
