# QSD Website Delivery — actual website Display Conditions

Status: ACCEPTED
Phase: 5 — Header delivery on actual staging pages (main integration verified)
Actor: OWNER — choose the next QSD work (branch cleanup done)
Builder: CODER — Claude Code in QSD

**Reviewer verdict (31 December 2026): Proceed with safeguards.** The previously accepted staging package is now independently verified on `main`. The Owner approved recording this closeout and removing the completed topic branch. No new implementation assignment, production authorisation or deployment is granted.

## Independent main-integration verification

- Remote `main` and `wex-studio-staging-package` both resolve to `847724769e2b00e52d8bce2135b8c8f33953dfe3`. Remote `staging` remains `758b1870399152651155dc35e5a1e97bb2085d08`, the accepted staging revision.
- The accepted staging commit is the direct parent of main. The complete staging-to-main tree diff changes only `docs/roadmap.md`: three paragraphs document authorised integration, acceptance and the outstanding cache safeguard. Diff whitespace check passed. No source, tests, workflow, release pointer, domain identities or Project History changes in that final commit.
- Reviewed main's repository authority, Website Delivery Code Map, `WebsiteSite`, `WebsiteCache`, shell theme connection and CI workflow. The accepted explicit theme opt-in, staging gate, shared Header switch and zero-argument site cache purge remain intact. No WEX repository changes were made by the Reviewer.
- [CI 52897048343](https://github.com/CodeByNath/qldscubadive/actions/runs/52897048343) independently confirmed on the exact main SHA: test job succeeded (including `npm test`, which includes `docs:check`); deploy-staging job skipped. No new local npm/PHP or live runtime test was performed in this integration review.
- Topic branch is redundant with main; its removal is authorised and does not require a staging push. Permanent branches remain protected. Reviewer could write the coordination file through GitHub, but branch deletion was rejected in the signed-out browser and shell Git has no authenticated write access; the connector has no branch-delete operation. Removal remains outstanding.

## Standing safeguards and evidence

- Accepted staging implementation and prior evidence: [previous coordination handoff](https://github.com/CodeByNath/qldscubadive/blob/263d963f748d8ead3cf546b802f7c0e236f5bdef/project-work/wex-website-delivery.md), including staging CI/deploy 52883532477, prior browser observations, theme eligibility and cache correction. Earlier detailed assignment and findings remain in that history.
- Before production, prove cache invalidation on an actually cached staging non-home URL; prior observations were MISS only. Staging mutation/switch, Foundation/rollback/live browser matrix, real devices and the shared precedence question remain open as previously deferred. Do not alter Owner records to manufacture evidence.
- Preserve published-only eligible templates, fallback, shared reversible Header switch, domain ownership and WEX independence. Footer on real pages and adapters for other themes are not built. No production or wider deployment.

## Handover / next action

The authoritative [roadmap](https://github.com/CodeByNath/qldscubadive/blob/main/docs/roadmap.md) is already reconciled at `8477247`. QSD remains the primary delivery target; keep the approved website construction sequence and all existing exclusions. Builder cleanup only: use authenticated Git to verify the topic still equals main at `8477247`, delete only `wex-studio-staging-package`, verify the three permanent remote branches, and report the result in this work file. If the topic has moved, stop for Reviewer inspection. Then Owner chooses the next bounded QSD package. No new implementation or topic branch until cleanup is verified. Do not advance work automatically.

## Builder report: topic branch cleanup (31 December 2026)

- Before deletion, remote `wex-studio-staging-package` and `main` were both at `847724769e2b00e52d8bce2135b8c8f33953dfe3`; the topic held no commit missing from `main`.
- Deleted remote `wex-studio-staging-package` only, with a lease on that exact commit. The merged local copy was also removed.
- Remote branches verified afterwards: `main` at `847724769e2b00e52d8bce2135b8c8f33953dfe3`, `staging` at `758b1870399152651155dc35e5a1e97bb2085d08`, and `Project-work-instructions`. No other remote branch exists.
- No source change, no deployment and no WEX change. The standing safeguards above still apply.

Next action: Owner chooses the next bounded QSD package. No Builder work is assigned.
