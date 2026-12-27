# QSD Studio — website persistence integration

Status: AWAITING REVIEWER REVIEW
Phase: 3 — Foundation profile v2 compatibility (one bounded QSD package)
Actor: REVIEWER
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

## Builder handoff — 27 December 2026

Candidate: `66a7fb01d1ba5da8b569e1bafb4786555f4537ca` on `wex-studio-staging-package` (remote verified), one commit over `14a7afa`. Pushed only: not on `staging`, and CI has not run on it (CI runs on `main` and `staging`).

- **Change:** existing validator, store and controller only. Versions 1 and 2 accepted; `settings` checked by shape, with no WEX names listed. No new route, table or identity.
- **Refused step back:** HTTP **409**, per copy, inside the site lock, before recovery or record is touched. Bad or oversize body: 400. Lock busy, damaged row or failed write: 500.
- **Byte limit:** 262,144 bytes a record, unchanged. Exactly that is stored; one byte more is refused.
- **Shared fixtures:** copied unchanged from WEX `efed38b` (SHA-256 `13b6dc15291b8cb14e11ae6fbc4217398db95eb504852a8594dd1eb488b4816a`). All 27 records and 6 writes pass in both slots; accepted ones are stored byte for byte.
- **Also tested:** version 1 save, publish and load; `{}` readback; independent copies; recovery unchanged on refusal; lock and compare-and-swap races; capability, nonce and site isolation (`tests/studio-foundation-profile.php`, 109 checks).
- **Real database:** the real controller and store on a temporary local MariaDB 11.8.9, now removed. In three rounds, four processes made 600 version 1 saves against one version 2 save. Version 2 survived exactly each time, later version 1 saves all got 409, and revisions matched accepted writes.
- **Validation:** `npm test` and `npm run docs:check` pass locally.

**Limitations**
- No WordPress HTTP or browser run of this candidate, and no staging write. ADR "Done when" items 2 and 3 are proven with isolated data, not the real stored profile.
- The published-copy race was not run on MariaDB; it uses the same code path.
- Once a version 2 record is stored, QSD must not go back before this commit: older code answers 500 for that profile, though the row stays intact.
- The in-memory test database moved to `tests/support-studio-records.php`, shared by both record tests.

Next action: Reviewer reviews this exact candidate for staging promotion.
