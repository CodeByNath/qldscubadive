# QSD Website Delivery — actual website Display Conditions

Status: BUILDER ACTION REQUIRED
Phase: 5 — Header delivery on actual staging pages
Actor: BUILDER:CODER
Builder: CODER — Claude Code in QSD

**Reviewer verdict (31 December 2026): Proceed with safeguards.** Owner explicitly requests the next QSD-only connection, independently of ongoing WEX work. Phase 4's isolated test delivery is demonstrated: staging `78a331ade28bdfaf19abbd1d3528c47b125f0fac`, [CI/deploy 52211735538](https://github.com/CodeByNath/qldscubadive/actions/runs/52211735538) verified successful, and Reviewer observed menu-bearing Header and BOOK NOW on signed-out `/website-test/`. Code limits rendering to that route. Private rules, full responsive/Foundation/rollback runtime acceptance remain unverified and carry forward, not waived. [Previous phase and all evidence](https://github.com/CodeByNath/qldscubadive/blob/a12ac4170abaa86dfd21e04e057ff7583a341de8/project-work/wex-website-delivery.md). Project History 001 is immutable.

## One bounded assignment

Reuse existing `wex-studio-staging-package` (starting head `fe8eac395c5a0f3f7413eef04a64821dd0434c5d`). Read main authority and updated roadmap (`7dc14136f0ba5b58220e070cdc02d895d01fa8b4`); reconcile the handover without dropping topic detail. Read topic Display Conditions, Website Delivery and Studio Host Code Maps. Inspect actual theme/request integration before choosing hooks.

- Connect actual public request context to existing `WebsitePlaces`, `WebsiteConditions`, published record/artifact selection and checked writer/release CSS/fonts. One reusable integration, no hardcoded template IDs, pages, rules or duplicated resolver. Preserve exact existing include/exclude and specificity behaviour; do not silently settle the outstanding precedence question.
- Header only for actual pages; structure the same connection for future slots, not their implementation. After one site connection, WEX sets or reassigns rules and publishes through existing contracts with no site-side coding.
- Reversible staging-only activation; replace existing Header only after successful eligible matching/rendering. No duplicate Header; fallback to existing one when unmatched, excluded, unpublished or invalid. Keep test-only legacy fallback out of actual-page selection. Preserve existing body/footer, interactions, other routes, and `/website-test/`.
- Preserve permissions, private/preview/API/admin isolation, stable page/template IDs, settled Active business eligibility, existing transactions and artifact validation. Invalidate affected public caches on conditions changes, publish/removal, Foundation/release changes and on activation/rollback where output changes. Preserve fail-closed safety and existing retry boundary.

## Hard exclusions — WEX unaffected

QSD only. No WEX repo writes, new release dependency, changes to release/pointer mechanism, interface/schema/REST response changes, WEX design/CSS/menu changes, invented visual overrides, new plugin or parallel publishing/identity systems. Preserve all Owner records and the current Studio/Station. No Footer delivery cutover, future template types, Services changes, production, widened deploy scope or unrelated roadmap steps. If an essential shared contract is incompatible, report and stop that change; do not block independent WEX design.

## Evidence and handoff

Test actual public staging pages: Entire Site, exact page, exclusions, precedence, multiple Headers, draft invisibility, reassignment/removal/cache, invalid artifact fallback, rollback and no duplicates; signed-out responsive menus, CSS/fonts/Foundation compatibility, and Studio/Station/test-route regressions. Use isolated records; never overwrite Owner templates or Foundation. Full `npm test`, `npm run docs:check`; report unavailable cases. Update affected Code Maps and existing roadmap, push topic, verify exact SHA, and record CI and staging/runtime evidence separately under this same work file. Review before final acceptance; only the existing guarded staging deployment is authorised, never production.
