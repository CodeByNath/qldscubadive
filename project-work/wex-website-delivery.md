# QSD Website Delivery — Header hover-text publishing compatibility

Status: AWAITING REVIEWER REVIEW
Phase: 6 — QSD host compatibility for existing Header Save/Publish
Actor: REVIEWER — review the hover-text compatibility candidate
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

## Builder report: hover-text compatibility (31 December 2026)

**Candidate:** `11a20861b5fc5f73c4b592269c8c17980c34b9eb`, one commit on verified main `8477247`. Topic `wex-header-hover-compatibility` and `staging` are both at it (plain fast-forwards). `main` is unchanged.

- **Cause confirmed:** `StudioRecordValidator::isContent()` allowed exactly `kind,text`. WEX's schema (`WexTemplateContentSchema`, WEX `f835f962`) has an optional `hover` on static text, 1–5,000 characters. Publish saves first, so Save failed too.
- **Fix:** that one check takes an optional `hover` under the same rule as `text`. `WebsiteVersion`, the controller, store, limits, cache, conditions and adapters are unchanged. The rest of the diff is tests and three documentation lines (Studio Host Code Map, module CLAUDE.md, roadmap).
- **Tests:** new `tests/studio-hover-text.php`, with a sanitized fixture whose website version was made by WEX's own code. Without the fix 12 checks fail; with it all pass. It covers legacy text and image; punctuation, Unicode and emoji; both length limits; exact bytes after Save and Publish; and 15 malformed contents, each refused by Save, Publish and Publish with a version, with stored rows unchanged.
- **Real Header:** WEX's kit copy of the scuba Header (release 537) was refused before and is accepted now, record and website version, in a local read-only check. It is not committed.
- **Checks:** full `npm test`, including `docs:check` and the existing Header/menu fixtures, exit 0 locally. [CI/deploy 52916266088](https://github.com/CodeByNath/qldscubadive/actions/runs/52916266088) at the exact SHA: test and deploy-staging succeeded, including the target guard, smoke check and both diagnostics.
- **Live staging, signed out:** `/` and `/website-test/` answer 200 with one Header each, still the earlier version; an unsigned Publish gets 401.

**Not proven:** a signed-in Save or Publish on staging. No Owner record was changed or published.

**Rollback limit:** once a template with hover text is stored, a QSD older than this candidate answers 500 for it (the stored record stays intact). Recorded in the roadmap.

**Still separate and unassigned:** the Studio shows no message when Save or Publish fails (WEX), and QSD does not load the `scripts` that WEX's `website.json` lists.

## Builder addendum: the Owner's Publish on staging (31 December 2026)

- After the deployment the Owner pressed Publish. The Studio answered: "Saved, but not published. This website cannot show a Header that stays on screen yet. It has to be updated first." So by the Studio's message, Save with hover text now works on staging; Publish does not yet. The public Header is still the earlier version.
- **A different cause, not the validator.** The Studio stops before it sends the Publish. The Header has `scroll-stay`, `scroll-shrink`, `scroll-bottom` and `scroll-hide` on, and WEX's `publishTemplate()` needs `'scroll'` in `templateAdapter.websiteDraws` (WEX ADR 0057). QSD offers `['menus']` only. A full screen menu needs the same (ADR 0058).
- **What it would take, in QSD only:** keep a digest-checked copy of the release's `website.json` `scripts`, load it from QSD's own site where the Header is shown and on the test page, and only then offer `'scroll'`. Contract: WEX `docs/integration/qsd-website-delivery.md`, section 6.
- **Not started:** this assignment excludes loading that script. The Builder has asked the Owner; there is no authorisation yet.

Next action: Reviewer reviews the hover-text candidate, and the Owner decides whether website scroll-script support is assigned. The Header cannot be published as designed until it is.
