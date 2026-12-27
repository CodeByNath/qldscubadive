# QSD Studio — website persistence integration

Status: AWAITING REVIEWER REVIEW
Phase: 2 — corrected store and storage diagnostic deployed to staging
Actor: REVIEWER
Owner approval: 26 December 2026 — one package, reuse existing infrastructure, QSD only, staging only.

## Reviewer decision — 27 December 2026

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
