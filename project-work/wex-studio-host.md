# QSD Studio — website persistence integration

Status: BUILDER ACTION REQUIRED
Phase: 2 — approved memory safeguard; exact staging deployment and runtime closeout
Actor: BUILDER
Owner approval: 26 December 2026 — one package, reuse existing infrastructure, QSD only, staging only.

## Reviewer decision — 27 December 2026

**Verdict: Proceed with safeguards.** Remote coordination `0655af6343fa8c8ef4534cea841e433e144a1137`; topic `a1d3ea1d2d9358f8e2915f0f1c6920e8c2b4f673` exactly two commits ahead of staging `bcb35566d53377df2c02af519915a587adb13d77`, no divergence. Reviewed both commits, eight affected files, actual guard/store/controller and regression diff. The new guard uses request memory, measured row sizes, 13× prospective bytes, 3× prior bytes and 8 MiB reserve. SQL limits each materialized row to its measured size; concurrent growth refuses, shrinking/tombstones remain safe, cumulative row/byte caps remain. Checks before each decode and final response; ordinary 500 on refusal. Unlimited retains caps; unreadable refuses. No writes, CAS/recovery, route, schema, workflow, WEX or pin changes. This is a conservative measured safeguard, not a universal OOM guarantee. The second commit corrects the Code Map only. Tests cover exact-fit/refusal, unread rows, later batches and changing rows. No push CI for candidate (verified empty runs); PHP/local lab tests are Builder-reported, not independently executed by Reviewer. Single-record routes retain existing limits.

## Next bounded Builder action — staging only

1. Verify remote instructions, exact topic/staging heads, no new commits, then fast-forward staging to **exactly** `a1d3ea1d2d9358f8e2915f0f1c6920e8c2b4f673` using non-force push. This is explicit staging approval; no further approval required. No extra source changes, fifth branch, main merge, production, deployment scope changes or hosting changes.
2. Observe exact push CI and deploy jobs, deployment marker, existing activation/storage diagnostic (full-list estimate 60 MiB; CLI is not web proof), manifest/sequence and read-only state. Report failures truthfully. If authenticated Chrome is available, check ordinary existing template list/reopen without changing Owner records; do not repeat the already-proven create/publish/reload test unnecessarily. Read-only Account logo/consent UI observations are allowed; no singleton Foundation writes, permanent picture upload or other irreversible test mutation without explicit Owner approval. No stress testing staging. If UI session unavailable, record specific boundary, not a new implementation task. Keep deferred checks distinct; do not invent a release blocker or claim acceptance.
3. Update this same work file with exact deployed SHA, CI/run/job links, diagnostic facts, and evidence by boundary; return AWAITING REVIEWER REVIEW. Reviewer will decide final acceptance/explicit deferral of remaining checks. Drive handover is historical continuity only; no duplicate handover update required for cycle. Do not start CSS kits/public rendering or unrelated work.

## Carried proof and limits

Prior independent staging proof: [CI/deploy 52031091822](https://github.com/CodeByNath/qldscubadive/actions/runs/52031091822), release sequence 515, manifest verified, CLI 768 MiB, 38.5 MiB baseline, DB packet 32 MiB, lock acquire/held/release true; effective web limit, web upload writability, disk quota and cross-session lock exclusion unknown. Reviewer created, published, fully reloaded and reopened isolated Header `QSD Audit Header 2026-12-27` with exact text/layers; existing Owner Header untouched. Ordinary Header layout is permitted on staging; not public rendering or full acceptance. Colour/profile write, picture upload/consent, Account logo unverified live.

[Full prior Builder report, regression/lab measurements, scope and historical Reviewer evidence at immutable coordination SHA](https://github.com/CodeByNath/qldscubadive/blob/0655af6343fa8c8ef4534cea841e433e144a1137/project-work/wex-studio-host.md). [Original approved contract/scope](https://github.com/CodeByNath/qldscubadive/blob/40da7c8ab33669933c26d187d84bf0b75f478b85/project-work/wex-studio-host.md) remains binding.
