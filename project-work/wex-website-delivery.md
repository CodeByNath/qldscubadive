# QSD Website Delivery — Header hover-text publishing compatibility

Status: BUILDER ACTION REQUIRED
Phase: 6 — QSD host compatibility for existing Header Save/Publish
Actor: BUILDER:CODER — Claude Code in QSD
Builder: CODER — Claude Code in QSD

**Owner authorisation, 31 December 2026:** Proceed with safeguards. Fix the isolated QSD validator incompatibility, test and deploy to existing staging only. Protect ongoing WEX work. No WEX source, branch, handover, release, pointer, or design changes; no production or main merge.

## Evidence and authority

Phase 5 was accepted and closed; see [prior closeout at b295c43](https://github.com/CodeByNath/qldscubadive/blob/b295c43bb56dfb52183ad252df3c68400047c422/project-work/wex-website-delivery.md). Remote main `847724769e2b00e52d8bce2135b8c8f33953dfe3`, staging `758b1870399152651155dc35e5a1e97bb2085d08`; only the three permanent branches remain.

Reviewer reproduced one Owner-authorised Publish attempt: button returned active without error; refreshed public Header stayed on prior version. Editor DOM contained hover text "DIVE IN!". Website and Studio release matched (`wex-studio-v1-7f86632fb32be366dbe2b5959215344f4a5194c5`); both website/menus flags true. QSD `StudioRecordValidator::isContent()` permits only exact static text `kind,text` or static image `kind,image`, rejecting extra hover. Controller returns 400 for invalid template; adapter propagates message. Reviewer did not capture actual HTTP response. Builder's local paired test reports record rejected with hover and accepted without, website artifact accepted both ways; WEX reports ADR 0061/release 537 introduced it. Treat those reports as pointers and preserve fixture evidence.

Read main AGENTS, ai-index, roadmap, Studio Host/Website Delivery Code Maps, architecture authority and validator/controller/tests. WEX owns producer shape; no cross-repo implementation.

## Bounded Builder assignment

- Open one QSD topic `wex-header-hover-compatibility` from verified main, only after confirming remote branch capacity. Reproduce with a sanitized fixture matching the reported WEX static-text shape.
- Extend only the existing static text content validation to accept optional `hover` when it is a string of 1–5,000 characters, matching existing WEX contract (confirm producer shape and limit using supplied evidence). Existing `kind,text` remains valid. Do not permit hover on image content, arbitrary fields, empty/non-string/oversize hover, or loosen website artifact validation.
- Preserve record IDs, exact JSON bytes, saved/published separation, transactions, auth/nonce, limits, artifact digest checks, cache and Display Conditions. No UI workaround, no removing hover text, no modification of Owner records to test.
- Add regression tests: legacy static text/image; valid hover including punctuation/space and Unicode; malformed/unknown fields, invalid lengths and types; Save and Publish accept valid record with validated artifact, invalid requests leave prior saved/published bytes/revisions unchanged. Prove existing Header/menu fixtures still pass.
- Run full `npm test` and `npm run docs:check`. Update relevant current Code Map/roadmap only as needed. Push topic, verify exact SHA, then fast-forward existing staging to exact tested candidate under existing deployment safeguards. No force, production, main merge, workflow changes or release dependencies. Verify test/deploy/smoke and report exact evidence. Owner's genuine Publish may be checked after deployment; do not publish or modify their Header without explicit permission.
- If staging reveals a different failure, report exact sanitized evidence; do not widen scope.

## Explicit deferrals

WEX error-feedback handling and website scroll-script compatibility are separate, unassigned subjects; do not change WEX, load the new script, or bypass security/validation. Prior cache HIT invalidation proof before production and other Phase 5 deferrals still stand. QSD remains primary; no change to approved website construction sequence.

## Handover

Builder completes one package, records candidate/staging SHA, tests, runtime limitations and next action in this same file, sets AWAITING REVIEWER REVIEW, and stops. Preserve the Owner's open Studio tab and current design.