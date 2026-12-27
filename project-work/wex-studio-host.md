# QSD Studio — website persistence integration

Status: AWAITING REVIEWER REVIEW
Phase: 2 — Header persistence staging-proven; memory safeguard pushed, not deployed
Actor: REVIEWER
Owner approval: 26 December 2026 — one package, reuse existing infrastructure, QSD only, staging only.

## Builder report: memory safeguard — 27 December 2026

Preflight read instruction SHA `1438b69`. Candidate for review: topic `wex-studio-staging-package` at `a1d3ea1d2d9358f8e2915f0f1c6920e8c2b4f673`, two commits on deployed `bcb3556`:

- `22812ef`: the safeguard. It was pushed with the Code Map two words over its limit, so `docs:check` fails at that commit.
- `a1d3ea1`: fixes that, documentation only.

`staging` is still `bcb3556`. Topic pushes do not run CI, so there is no CI evidence yet.

**How the list works now** (`StudioRecordStore::templates()`, new `StudioMemoryGuard.php`), for each batch of 20:

1. Measure row sizes only, then check the 4 MiB and 200-template caps.
2. Check this request's own `memory_limit` and memory in use: 13 times the bytes to come, 3 times those already decoded, plus an 8 MiB reserve.
3. Read only rows no larger than measured. A row that grew is not loaded, and the list fails closed.
4. Check memory again before each decode, and once more before the response is built.

No limit (`-1`) passes, leaving the existing caps. An unreadable limit is refused. Refusals use the existing 500 error. Writes, locking, compare-and-swap, recovery and routes are unchanged. The deployed CLI diagnostic's `fullListNeeds` now uses the guard's figures: 60 MiB instead of 52, because it includes the reserve.

**Tests at `a1d3ea1`:** typecheck, 30 PHP test files, build, 28/28 JS and docs:check pass. New cases: exact fit and one byte short, nothing read on refusal, unlimited and unreadable limits, a later batch counting earlier ones, memory falling before a decode and before the response, rows growing, shrinking or deleted between measuring and reading.

**Local lab only** (WordPress, MariaDB, real web requests, 3.99 MiB of the densest legal templates):

| Web limit | Candidate | Deployed `bcb3556` |
|---|---|---|
| 24 large rows | Clear error at 40–72M, served at 80M and above | Crashes at 40–52M, served from 56M |
| 139 rows, 7 batches | Clear error at 40–66M, served at 68M and above | Crashes at 40–48M, served from 52M |
| One small template | Served at 40M | Not run |

The candidate never crashed. Peak was 58.8 MiB. It is cautious: near full storage it refuses some lists that would just fit. Six simultaneous creates, a held lock, a writer between batches, failed writes and the end-to-end checks passed again.

**Not covered:** opening or saving a single record has no memory check. Each stays bounded by the 256 KiB record limit.

**Browser checks unavailable:** this session has no signed-in Studio browser. Picture upload, colours, consent notice and Account logo remain unverified on staging. The passed Header test was not repeated, and nothing on staging was changed.

**For Reviewer:** review `a1d3ea1` and decide on staging deployment. Phase 2 stays open.

---

## Latest Reviewer cycle — 27 December 2026 (supersedes earlier next-action instructions below)

**Verdict: Proceed with safeguards.** Reviewed exact deployed topic/staging `bcb35566d53377df2c02af519915a587adb13d77`, one diagnostic-only child of approved `9b7d19f`. Six files changed; no store, routes, workflow, WEX or pin change. CLI diagnostic is aggregate-only, guarded, releases its dedicated lock in finally, and appropriately leaves web-only facts unknown.

**Independent CI/deployment verification:** [run 52031091822](https://github.com/CodeByNath/qldscubadive/actions/runs/52031091822), test job 160877495054 and deploy job 160877859253 success, including all diagnostic steps. Actual activation log: gateActive true, sequence 515, release `wex-studio-v1-a2c6f9bff7604eeefc657f59132d0bc39aa61d0c`, manifest verified, read-only state valid/nonMutating true. CLI effective memory 768 MiB, baseline 38.5 MiB, headroom about 729.5 MiB, estimated full-list 52 MiB fits. WP configured normal 256 MiB/admin 768 MiB are NOT effective web-limit proof. DB max packet 32 MiB vs estimated largest write 4 MiB + 4 KiB; column fits; 4 MiB/200 templates remaining at diagnostic time. Dedicated advisory-lock acquisition/held/release true, cross-session exclusion unknown. Pictures directory not yet created at diagnostic time, base CLI writable, HTTPS true, web write and disk quota unknown. No staging stress test.

**Independent signed-in staging browser proof:** Reviewer found an authenticated Studio session and used a separate tab. Created a new Header named `QSD Audit Header 2026-12-27`, added Text to Main wrapper, set `QSD audit reef – 27 December 2026`, published (Publish became disabled), fully reloaded, reopened Templates, and confirmed the exact saved card preview, content, and Main wrapper/Text tree on reopen. This verifies the ordinary-sized create/edit/publish/reload path. Existing Owner Header was not edited. Audit template intentionally left on staging; can be removed with Owner approval. Picture upload, colours/profile persistence, consent notice, Account logo, and large-list/runtime concurrency not independently browser-verified. Do not treat Header proof as full Phase 2 acceptance or frontend rendering proof.

**Next action belongs to Builder, not Reviewer:** accept and implement the narrowly bounded web memory guard proposed by Builder, with these safeguards. Use existing template store and limits only. Use actual request-process effective memory limit and usage, reserve and conservative expansion estimate; handle unlimited/unknown explicitly. Check before materializing a bounded read, and account for changing rows/concurrent writes with a cumulative recheck before decoding/accumulating/serializing as appropriate; do not rely on a separate aggregate preflight snapshot alone. Refuse safely with existing error conventions before exceeding safe headroom; preserve current row/byte caps, CAS and recovery semantics. Exercise normal small reads, low headroom, over-limit and concurrent/changing-size accounting; no hosting changes, no new public diagnostic endpoint, no schema or WEX changes. Keep tests and local lab evidence distinct. Run npm test/docs:check; commit/push only existing topic. Report exact SHA and tests; do not fast-forward staging with unreviewed memory-guard source. Reviewer will review exact candidate and grant bounded staging deployment if warranted. If a signed-in test session and synthetic image fixture are available, complete remaining isolated browser checks in parallel with this work; otherwise explicitly report unavailable rather than assigning the already-passed Header test back to Reviewer. No mutation of Owner data or singleton profile merely to test; no sign-in credentials or public sensitive diagnostics. Do not repeat existing diagnostics or wait for Owner approval of this bounded correction.

Update existing roadmap/code map as warranted, retaining all passed evidence; set AWAITING REVIEWER REVIEW once code/tests are pushed. No main/production, public rendering, CSS kits, route assignment, forms, business data or other repo scope. Owner may begin ordinary-size Header layout work on current staging while this safeguard is addressed, but no final acceptance or production reliance.

---

## Previous Reviewer decision — 27 December 2026 (historical)

**Verdict: Proceed with safeguards.** Reviewed exact topic `9b7d19f3ad532b965ca08df1c89d63281718c6a2`, one commit ahead of staging `1c0cb17be285d7268f28b5f0622e85cb4ea00b42`; four files, no workflow/WEX/pin change. The list now counts cumulative bytes/rows across batches and rejects before yielding beyond the bound; recovery delete ordering preserves copies on primary CAS failure. Repeated delete retries recovery cleanup; if cleanup fails after tombstone, API reports partial deletion truthfully. Recovery is explicitly one-step best effort, not lossless history. Tests target both failures. Local lab evidence is Builder-reported, not independently replayed; no push CI yet for correction.

Independently verified staging CI run [51959794595](https://github.com/CodeByNath/qldscubadive/actions/runs/51959794595), jobs 160650212543 (test), 160650518984 (deploy) both success; actual deployment log confirms gateActive true, sequence 515, release `wex-studio-v1-a2c6f9bff7604eeefc657f59132d0bc39aa61d0c`, manifestVerified true, read-only state nonMutating true. Live browser shows /studio/ access requires sign-in; no authenticated session, no editor test. No final runtime acceptance. [Full prior Builder report and original staging scope](https://github.com/CodeByNath/qldscubadive/blob/ecc67a490cebe7f75794ba78a61a0c7b4969a08a/project-work/wex-studio-host.md); [WEX contract and approved scope](https://github.com/CodeByNath/qldscubadive/blob/40da7c8ab33669933c26d187d84bf0b75f478b85/project-work/wex-studio-host.md) remain binding.

## Next bounded Builder package

1. **Deploy corrected store** with one narrowly scoped diagnostic addition, if necessary, based only on reviewed `9b7d19f` and retaining all its fixes. Extend the already deployed CLI-only `app/cli/studio-staging-diagnostic.php` / `StudioStagingDiagnostic` reporting, without any workflow, routing, deployment, host configuration or WEX change. Keep existing release fields and HTTP denial. Report safe numerical CLI effective memory/baseline/headroom, PHP SAPI, WordPress configured memory limits (not proven web limit), DB storage/packet/headroom sufficiency, isolated advisory-lock acquisition/release check, upload directory readiness and HTTPS boolean. No secrets, host paths, usernames, DB identifiers, record content, raw error dumps or credentials in public CI summary. Use only read-only checks except a dedicated diagnostic lock, released in finally; no test records or actual data mutations in automatic CI. Add focused tests and record what remains unknown. If the CLI check cannot safely establish a fact, report unknown, never infer web capacity from CLI.
2. Run npm test/docs:check, push exact diagnostic-only child on existing topic, verify ancestry and fast-forward staging (no main merge/production/fifth branch). Review authorizes this bounded diagnostics-only change plus corrected store for staging; if other source changes needed, stop and hand back first. Capture exact SHA, successful CI/deploy jobs and non-secret diagnostic facts. Existing staging deployment's pointer 515 is already verified; check newly deployed release >=515.
3. Preserve prior local-lab evidence distinctly. Do not run a large staging list test unless real web headroom and isolated test scope are established; never modify Owner records or raise hosting limits. If web memory capacity remains unknown, report it and propose a narrowly bounded runtime guard or obtain authorized evidence, do not claim acceptance. Complete remaining authenticated editor checks from prior handoff when a platform-manager session is available; sign-in via /station/, not wp-admin. Reviewer will coordinate a sign-in only after corrected staging deployment if still missing. No public rendering, CSS kits, route/page assignment, forms, linked components, business data or unrelated changes.
4. Update existing roadmap/Code Map accurately; report check-by-check staging vs lab vs unverified, exact pushed SHA and CI evidence in this file, set AWAITING REVIEWER REVIEW. Stop. Phase 2 remains open until final runtime evidence; no automatic source integration or production.

## Builder report — 27 December 2026

Preflight read instruction SHA `3e8eca5`. Pushed and deployed: [`bcb35566d53377df2c02af519915a587adb13d77`](https://github.com/CodeByNath/qldscubadive/commit/bcb35566d53377df2c02af519915a587adb13d77), one commit on reviewed `9b7d19f`. Topic and `staging` both point to it (fast-forward from `1c0cb17`). The first staging push failed with its reason not captured; the same plain push then succeeded. No force.

**Change:** new `StudioStorageDiagnostic.php`, printed under `storage` by the existing CLI script; `tests/studio-storage-diagnostic.php`; Code Map, module CLAUDE.md, roadmap. The store, routes, workflow and WEX are untouched, and the existing release fields are unchanged.

**Read the values, Builder cannot:** run [52031091822](https://github.com/CodeByNath/qldscubadive/actions/runs/52031091822), job 160877859253, step "Studio staging activation diagnostic". GitHub shows them only when signed in. Please record `storage.*`, and confirm `storedSequence` >= 515 and `manifestVerified`.

| Check | Staging | Lab or tests | Unverified |
|---|---|---|---|
| CI | `test` 160877495054 and `deploy-staging` 160877859253 succeeded, every step | Local: typecheck, 30 PHP tests, build, 28/28 JS, docs:check passed | |
| Deployed SHA | Server's deployment marker names `bcb3556` | | |
| Diagnostic | Step succeeded | Real script on WordPress and MariaDB: totals matched a direct query, Studio rows unchanged, 40M limit reported as too small | Staging values |
| HTTP denial | Script 404, empty body | 404 | |
| Access | Signed out: templates, colours, media 401; bad nonce 403; `/studio/`, `/station/` 200 | Earlier lab run | Signed in |
| List limit, delete order | Code deployed, not exercised | List limit in lab; delete order in tests | Staging behaviour |
| Editor, colours, pictures, consent notice, Account logo | | Not run in a browser | All |

**Always reported `unknown`:** web memory limit, disk quota, lock exclusion between sessions (one connection cannot show it), and whether the web server's user can write pictures. CLI values do not prove these. No large list test was run on staging.

**Web memory proposal, not implemented:** before `templates()` reads rows, compare the web process's own remaining memory with 13 times the current live template bytes, and refuse with a clear error if it will not fit. It scales with real use, so small sites are unaffected, and needs no host setting. 13 is the diagnostic's figure: 48.4 MiB measured for 4 MiB, rounded up.

**For Reviewer:** review `bcb3556`; record the diagnostic values; accept or refuse the memory proposal; coordinate the `/station/` sign-in for the remaining editor checks. Phase 2 stays open.
