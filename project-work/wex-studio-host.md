# QSD Studio — website persistence integration

Status: AWAITING REVIEWER REVIEW
Phase: 2 — memory safeguard deployed to staging; closeout decision
Actor: REVIEWER
Owner approval: 26 December 2026 — one package, reuse existing infrastructure, QSD only, staging only.

## Builder report: staging closeout — 27 December 2026

Preflight read instruction SHA `884dbce`. `staging` fast-forwarded without force from `bcb3556` to exactly `a1d3ea1d2d9358f8e2915f0f1c6920e8c2b4f673`; the topic branch matches. No source changes.

The first push attempt failed locally because my shell mangled the unquoted branch name. The failed attempt before the `bcb3556` deploy used the same unquoted form, so that is its likely cause too.

**CI and deployment:** [run 52034204997](https://github.com/CodeByNath/qldscubadive/actions/runs/52034204997), `test` 160887608311 and `deploy-staging` 160887925034 succeeded, every step. The server's marker names `a1d3ea1`, deployed 00:53:49Z.

**Diagnostic, read from the run summary:**

- Release: gate active, sequence 515, `wex-studio-v1-a2c6f9bff7604eeefc657f59132d0bc39aa61d0c`, manifest verified. Pointer state valid, `nonMutating` true.
- Command-line memory: limit 768 MiB, baseline 38.5 MiB. The full list needs 60 MiB and fits. This does not prove the web limit.
- Database: packet 32 MiB, largest write 4 MiB + 4 KiB fits, column fits, 199 templates and 4,193,452 bytes remaining.
- Lock: acquired, held and released.
- Pictures: directory not created yet, base writable from the command line, https address.
- Still `unknown`: web memory limit, web upload writability, disk quota, lock exclusion between sessions.

**Staging, signed out:** templates, colours and media 401; bad nonce 403; diagnostic script 404; `/studio/` and `/station/` 200.

**Staging, signed-in Chrome, read-only:**

- The template list returned 200 through the deployed guard, with one record: `QSD Audit Header 2026-12-27`.
- Templates showed its card. Reopening it showed the exact text and the Main wrapper/Text tree, with Publish disabled. The list was the same size afterwards.
- The Account logo loaded in the Studio header, from the address QSD supplies.
- Colours returned 200 with nothing saved or published. Pictures returned 200 with none stored.
- No console errors were captured on the first page load.

**Note:** the audit Header is the only template in website storage. The standard "Header" card is not a stored record, so any earlier Owner layout is not saved on the website.

**Not verified on staging:** saving colours, picture upload, and the consent notice. The notice appears only during an upload and uses a blocking browser dialog, so it was not triggered. The guard's refusal path is proven in tests and the lab only.

**For Reviewer:** decide final acceptance, or explicit deferral of those checks. The Owner has not approved a permanent test picture or a colour save.

## Reviewer decision — 27 December 2026

**Verdict: Proceed with safeguards.** Remote coordination `0655af6343fa8c8ef4534cea841e433e144a1137`; topic `a1d3ea1d2d9358f8e2915f0f1c6920e8c2b4f673` exactly two commits ahead of staging `bcb35566d53377df2c02af519915a587adb13d77`, no divergence. Reviewed both commits, eight affected files, actual guard/store/controller and regression diff. The new guard uses request memory, measured row sizes, 13× prospective bytes, 3× prior bytes and 8 MiB reserve. SQL limits each materialized row to its measured size; concurrent growth refuses, shrinking/tombstones remain safe, cumulative row/byte caps remain. Checks before each decode and final response; ordinary 500 on refusal. Unlimited retains caps; unreadable refuses. No writes, CAS/recovery, route, schema, workflow, WEX or pin changes. This is a conservative measured safeguard, not a universal OOM guarantee. The second commit corrects the Code Map only. Tests cover exact-fit/refusal, unread rows, later batches and changing rows. No push CI for candidate (verified empty runs); PHP/local lab tests are Builder-reported, not independently executed by Reviewer. Single-record routes retain existing limits.

## Next bounded Builder action — staging only

1. Verify remote instructions, exact topic/staging heads, no new commits, then fast-forward staging to **exactly** `a1d3ea1d2d9358f8e2915f0f1c6920e8c2b4f673` using non-force push. This is explicit staging approval; no further approval required. No extra source changes, fifth branch, main merge, production, deployment scope changes or hosting changes.
2. Observe exact push CI and deploy jobs, deployment marker, existing activation/storage diagnostic (full-list estimate 60 MiB; CLI is not web proof), manifest/sequence and read-only state. Report failures truthfully. If authenticated Chrome is available, check ordinary existing template list/reopen without changing Owner records; do not repeat the already-proven create/publish/reload test unnecessarily. Read-only Account logo/consent UI observations are allowed; no singleton Foundation writes, permanent picture upload or other irreversible test mutation without explicit Owner approval. No stress testing staging. If UI session unavailable, record specific boundary, not a new implementation task. Keep deferred checks distinct; do not invent a release blocker or claim acceptance.
3. Update this same work file with exact deployed SHA, CI/run/job links, diagnostic facts, and evidence by boundary; return AWAITING REVIEWER REVIEW. Reviewer will decide final acceptance/explicit deferral of remaining checks. Drive handover is historical continuity only; no duplicate handover update required for cycle. Do not start CSS kits/public rendering or unrelated work.

## Carried proof and limits

Prior independent staging proof: [CI/deploy 52031091822](https://github.com/CodeByNath/qldscubadive/actions/runs/52031091822), release sequence 515, manifest verified, CLI 768 MiB, 38.5 MiB baseline, DB packet 32 MiB, lock acquire/held/release true; effective web limit, web upload writability, disk quota and cross-session lock exclusion unknown. Reviewer created, published, fully reloaded and reopened isolated Header `QSD Audit Header 2026-12-27` with exact text/layers; existing Owner Header untouched. Ordinary Header layout is permitted on staging; not public rendering or full acceptance. Colour/profile write, picture upload/consent, Account logo unverified live.

[Full prior Builder report, regression/lab measurements, scope and historical Reviewer evidence at immutable coordination SHA](https://github.com/CodeByNath/qldscubadive/blob/0655af6343fa8c8ef4534cea841e433e144a1137/project-work/wex-studio-host.md). [Original approved contract/scope](https://github.com/CodeByNath/qldscubadive/blob/40da7c8ab33669933c26d187d84bf0b75f478b85/project-work/wex-studio-host.md) remains binding.
