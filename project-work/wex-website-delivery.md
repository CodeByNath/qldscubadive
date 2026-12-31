# QSD Website Delivery — Header hover-text publishing compatibility

Status: ACCEPTED
Phase: 6 — QSD host compatibility for existing Header Save/Publish (staging accepted; further Owner decision required)
Actor: OWNER — decide next bounded QSD compatibility package
Builder: CODER — Claude Code in QSD

**Reviewer verdict (31 December 2026): Proceed with safeguards.** The hover-text compatibility correction is accepted on staging, not main or production. End-to-end publishing of the Owner's current Header is still blocked by a distinct scroll capability gate. No new implementation, merge, branch removal or deployment is authorised by this verdict.

## Independent verification

- Remote main `847724769e2b00e52d8bce2135b8c8f33953dfe3` is unchanged and is the direct parent of `11a20861b5fc5f73c4b592269c8c17980c34b9eb` on both staging and `wex-header-hover-compatibility`. Six-file diff; whitespace check passed. Only validator, regression fixture/test and documentation changed. No storage/controller/artifact/security, cache, conditions, workflow, release pointer or WEX change.
- `StudioRecordValidator::isContent()` accepts only optional `hover` on static text; the shared `isWords()` preserves prior nonempty 5,000 UTF-16-unit text validation. `hasKeys()` still rejects unknown fields; image branch unchanged. No arbitrary field allowance.
- Reviewed sanitized producer-derived fixture and its regression test: legacy text/image, punctuation/Unicode/emoji, bounds and types, exact saved/published bytes and artifact, readback, 15 invalid shapes rejected without changes to stored rows, and mismatched digest rejection. [CI/deploy 52916266088](https://github.com/CodeByNath/qldscubadive/actions/runs/52916266088) verified for exact candidate. Actual test log contains "Hover text checks passed" and successful docs check; test and deploy jobs passed including target guard, smoke and diagnostics. Reviewer did not repeat local PHP/npm or staging mutations.
- Builder's signed-out checks and the Owner's post-deploy message "Saved, but not published. This website cannot show a Header that stays on screen yet. It has to be updated first." are reported runtime evidence, not independently repeated. The Save symptom improved; a successful actual Publish remains unproven.

## New distinct blocker — scroll support

Current QSD host adapter declares only `websiteDraws: ['menus']`, and `WebsiteRelease::describe()` retains styles/devices but no scripts. This corroborates Builder's report that the Studio refuses to publish the Header with its enabled scroll controls before sending Publish. The WEX capability contract (reported ADR 0057/0058 and QSD integration section 6) must be used if assigned; its exact producer requirements are not independently audited in this QSD-only review. Do not claim hover fix alone delivers the new Header. Keep the existing design, never remove scroll/hover or advertise scroll without working runtime support.

## Handover / bounded proposed next work

Owner decision required: authorise a separate QSD-only scroll-script compatibility package on the **same existing topic** (no second topic), or choose another action. If approved, first investigate the pinned producer contract and QSD release-copy/asset-serving path; propose narrowly bounded digest-verified local script delivery, fail-closed capability advertisement, same actual/test-page eligibility, rollback and security tests before implementation. Do not alter WEX repo, ongoing WEX work or release/pointer; no production/main merge implied. Until approval no Builder work is assigned.

## Standing safeguards

Once hover is stored, do not roll back QSD before `11a2086`; older readers refuse it (record retained). Keep Owner records intact; only genuine Owner use or explicit permission for live Publish. WEX error feedback remains unassigned; no scroll script was added. Prior cache HIT invalidation proof remains mandatory before production. QSD first; approved website sequence unchanged.

[Full prior Phase 6 assignment and Builder evidence](https://github.com/CodeByNath/qldscubadive/blob/3a9d0649361b26b19e073b8d15eced84c66390a4/project-work/wex-website-delivery.md). [Phase 5 closeout](https://github.com/CodeByNath/qldscubadive/blob/b295c43bb56dfb52183ad252df3c68400047c422/project-work/wex-website-delivery.md).
