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

Next action: Claude Code (QSD) implements the package above and submits the exact candidate for staging promotion.
