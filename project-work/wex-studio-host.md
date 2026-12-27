# QSD Studio — website persistence integration

Status: BUILDER ACTION REQUIRED
Phase: 3 — Foundation profile v2 compatibility (one bounded QSD package)
Actor: BUILDER:CODER — Claude Code in QSD
Owner direction: 27 December 2026 — prepare continuous website construction; read the updated QSD handover and carry on. No routine intermediate review round-trips.

## Accepted baseline and continuity

Phase 2 remains ACCEPTED on staging at `a1d3ea1d2d9358f8e2915f0f1c6920e8c2b4f673`; CI/staging run [52034204997](https://github.com/CodeByNath/qldscubadive/actions/runs/52034204997) succeeded. Prior acceptance, evidence and explicit deferrals are preserved in the [immutable Phase 2 closeout](https://github.com/CodeByNath/qldscubadive/blob/a2a2d3aed90857dca494332366d39de760ee61a1/project-work/wex-studio-host.md). Production/main integration not authorised. Real picture and Foundation-colour mutations remain deferred to genuine Owner use; do not overwrite the real singleton or upload permanent dummy media for tests.

## Next assignment

Reuse the existing `wex-studio-staging-package` branch. Its handover-only starting commit is `14a7afadde26975c66ea58b1f2bbe8ca8cbd4084`. Read the [updated roadmap and handover](https://github.com/CodeByNath/qldscubadive/blob/14a7afadde26975c66ea58b1f2bbe8ca8cbd4084/docs/roadmap.md#next-work--foundation-profile-version-2-qsd-builder-27-december-2026), relevant Studio Host Code Map, architecture skill and source. No new branch (four remote branches already exist).

WEX ADR 0050 is accepted at `efed38b233b921d55fe2aa3bdbc3a316678b282e`. Read these pinned external contract references only; never modify WEX:
- [Integration contract](https://github.com/CodeByNath/WEXdesigns/blob/efed38b233b921d55fe2aa3bdbc3a316678b282e/docs/integration/qsd-foundation-profile-v2.md)
- [Shared fixtures (27 record + 6 write cases)](https://github.com/CodeByNath/WEXdesigns/blob/efed38b233b921d55fe2aa3bdbc3a316678b282e/docs/integration/foundation-profile-fixtures.json)
- [ADR 0050](https://github.com/CodeByNath/WEXdesigns/blob/efed38b233b921d55fe2aa3bdbc3a316678b282e/docs/decisions/0050-wex-foundation-settings-contract.md)

Extend the existing validator/controller/store only. Accept strict v1 and v2 profiles with bounded structural settings validation, no list of WEX styling properties. WEX owns registered choice validation. Preserve v1 colours/custom swatches, exact stored JSON, semantic REST round trip including objects, separate saved/published copies, 256 KiB limit, revisions/recovery, site scope and auth/nonce checks. Reject v1 over v2 independently per slot within the existing locked/CAS write, before any recovery mutation. No automatic downgrade or parallel infrastructure.

## Evidence and stop gates

Run all shared cases, both slots, downgrade refusal/no mutation, serialized/concurrent writes, malformed/oversize and auth/site isolation cases, preserving previous behaviour. Use isolated test data; no live singleton test writes without explicit Owner direction. Run `npm test` and `npm run docs:check`. Update affected Code Map and roadmap. Push only the existing QSD topic and record exact candidate SHA, test evidence, error status and limitations here. One final review for exact-candidate staging promotion under existing safeguards, not micro-review loops. No production, main integration, branch deletion, unrelated edits, release-pointer changes, or widened deployment. Stop on actual contract conflict, failing checks or missing capability.

## Dependency and completion

WEX reports Foundation editors/CSS kit built at `7cad8bf417e082cb06279ecb2a3e24ccc46decdc`, not released. QSD must report staging compatibility before WEX releases a v2 writer; follow ADR 0050's compatible rollback-release sequence. Actual staging deployment and runtime evidence must be separately reported. Public rendering and real Header proof are later, separately scoped work. No new WEX task assigned from QSD.

## Reviewer decision — 27 December 2026

**Verdict: Proceed with safeguards.** Authorise only exact-SHA fast-forward of `staging` from `a1d3ea1d2d9358f8e2915f0f1c6920e8c2b4f673` to `66a7fb01d1ba5da8b569e1bafb4786555f4537ca` (remote topic is exactly that SHA, two commits ahead, zero behind staging). [Immutable Builder evidence](https://github.com/CodeByNath/qldscubadive/blob/057d43bfcd126526d3944db96c70b7f0a7876046/project-work/wex-studio-host.md).

Independent source/diff review: 11 files changed, no workflow, adapter, identity, template/media or Station behavioural change; v1/v2 bounded validation matches the pinned contract, fixtures are byte-for-byte identical to WEX, 409 downgrade refusal occurs per slot under the existing site lock before recovery mutation, CAS retained, 256 KiB unchanged. The new PHP suite is included by the existing test glob. Builder reports 109 checks, local full suite and MariaDB race passes; Reviewer did not execute PHP (unavailable) or repeat database/runtime tests. No CI run exists for the candidate yet. The unchanged staging workflow runs the full test job before the guarded deploy job.

**Next action:** Builder verifies refs, fast-forwards staging to the exact approved SHA without source changes, and verifies CI test/deploy success, exact deployment marker and read-only pointer diagnostic. Confirm the existing profile endpoint loads in an authorised read-only session and signed-out access remains denied if available; report unavailable runtime evidence honestly. Do not create or overwrite a live profile just to test, do not upload dummy media, do not change WEX or release pointer, main, production, or branch count. If CI/deployment fails or candidate differs, stop and report. On verified staging deployment, close this package with exact SHA, CI run, status 409, byte limit, and actual runtime limitations in this same work file; notify WEX via Owner. Genuine v2 save/publish runtime remains for first actual Owner use. WEX release must follow ADR 0050 rollback-compatible reader-first sequence. No extra routine implementation review after the exact unchanged candidate is promoted; no authorisation for subsequent public website delivery work.
