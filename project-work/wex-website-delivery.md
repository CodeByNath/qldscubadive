# QSD Website Delivery — actual website Display Conditions

Status: ACCEPTED
Phase: 5 — Header delivery on actual staging pages (staging closeout)
Actor: OWNER — decide next QSD assignment / main integration
Builder: CODER — Claude Code in QSD

**Reviewer verdict (31 December 2026): Proceed with safeguards.** Accepted for the existing QSD staging host at `758b1870399152651155dc35e5a1e97bb2085d08`, on both `wex-studio-staging-package` and `staging`. Not integrated into main; no production authorization. [Full prior assignment, review findings and Builder evidence](https://github.com/CodeByNath/qldscubadive/blob/e9171a227fcb8e165fac813d2637c1284019e0b6/project-work/wex-website-delivery.md). All prior exclusions remain.

## Independent closeout

- Diff from `7bae964d`: eight files, confined to QSD delivery, tests, documentation and two minimal shell connection changes. No WEX/interface/schema/release-pointer/domain change. The earlier shared renderer and condition matching remain unchanged.
- `WebsiteCache` now invokes `sg_cachepress_purge_cache()` without an address, retaining refusal logging and bounded retry. `tests/studio-website.php` exercises the production callback using a stub with SiteGround's signature and asserts zero arguments plus true/null/false handling. The previous root-only purge defect is resolved in code.
- `WebsiteSite` now requires explicit theme support listing the exact template file before registering either CSS or HTML. `qsd-shell` opts in for its index and calls the named `qsd_website_header` hook once. Unconnected themes and child files remain unchanged; tests assert no hooks and no asset output. Future hosts integrate their slot once, not each WEX template/rule. No claim of universal arbitrary-theme support.
- Verified [CI/deploy 52883532477](https://github.com/CodeByNath/qldscubadive/actions/runs/52883532477) reports both test and deploy-staging jobs succeeded at the exact SHA, including `npm test`, deployment target guard and smoke/diagnostic steps. Reviewer did not rerun PHP/npm locally. Topic Code Map and roadmap now describe shared switch, staging activation and connection; main handover remains older pending integration.
- Reviewer refreshed the actual staging homepage after correction: one WEX navigation/Header with BOOK NOW visible. Browser was signed in; prior independent Studio/Station load and menu interaction remain recorded. Builder's signed-out multi-route responsive results and isolated local rule/rollback tests are evidence in the prior report, not independently rerun.

## Remaining safeguards / explicit deferrals

Live non-home page cache invalidation could not be proven: Builder observed only MISS responses; do not claim cached-runtime verification. Prove on an actually cached staging URL before production. Staging mutation/switch tests, Foundation/rollback/live browser matrix beyond the reported scope, real devices and the shared precedence question remain open; do not modify Owner records to manufacture evidence. Staging rollback uses the existing shared Header switch (both real and test pages). All templates/rules remain editable via existing Studio contracts. Keep explicit eligibility and fallback, no duplicate Headers, no production.

## Owner authorisation: main integration (31 December 2026)

In the Claude Code session the Owner answered "yes, merge it" to: merge the accepted `wex-studio-staging-package` work at `758b1870399152651155dc35e5a1e97bb2085d08` into `main`, with the roadmap reconciled and no production deployment. Builder (CODER) carries it out as a fast-forward plus one roadmap-only commit. It covers nothing else: no production, no `staging` push, no new package.

## Next action

No new Builder assignment. Owner to decide next QSD work and whether to authorise reviewed topic integration into main; reconcile main with topic roadmap at integration. Preserve the existing topic until that decision; no branch creation/deletion, merge or deployment by this closeout. Project History 001 is immutable. Independent WEX development (unified Studio, frontend-first booking planning) can continue; no WEX write, backend migration, booking implementation or architecture change authorized.
