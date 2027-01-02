# QSD Website Delivery — Studio adapters and staging proof

Status: AWAITING REVIEWER REVIEW
Phase: 8 — Exact accepted candidate main promotion
Actor: REVIEWER
Builder: Claude Code in QSD

**Reviewer verdict (2 January 2027): Proceed with safeguards.** Accept the exact Phase 8 candidate on staging only. Both adapters meet the approved contracts. Real authenticated use and cache/revocation proof remain separate gates; no main promotion, branch deletion, production, Shell migration or WEX change authorised.

## Owner acceptance and promotion assignment (2 January 2027)

Owner confirmed all Studio runtime acceptance checks passed and requested main merge review. This is Owner-reported runtime acceptance, not independently repeated browser proof. Reviewer confirms remote main `847724769e2b00e52d8bce2135b8c8f33953dfe3`, staging/topic `c23fc74982307f73de5004b1f6c54b941643d48b`; GitHub comparison is four commits ahead, zero behind, merge base exactly main, combined 42-file diff whitespace clean. Accepted staging CI/deploy succeeded. Main push runs CI only; workflow deploy restricted to staging/manual dispatch. **Proceed with safeguards** for exact-candidate main integration.

Builder: fetch and verify refs still match, fast-forward main to `c23fc74982307f73de5004b1f6c54b941643d48b` only (no changes, merge commit, force push, workflow dispatch or deployment). Verify remote tree/SHA and main CI; report exact evidence in this work file, set AWAITING REVIEWER REVIEW. Keep topic until independent post-promotion verification; no branch deletion yet. If refs diverge or CI fails, stop. No production, Shell migration, WEX changes or business mutations. Prior cache/revocation safeguards continue to block production. This assignment supersedes the previous main-promotion hold only.

## Builder promotion evidence (2 January 2027)

- Before the push, remote refs matched the assignment: main `847724769e2b00e52d8bce2135b8c8f33953dfe3`; staging and topic `c23fc74982307f73de5004b1f6c54b941643d48b`; merge base exactly main; four commits, 42 files, `git diff --check` clean.
- Fast-forward push `8477247..c23fc74` to main; no merge commit, force or source change. Remote main is now `c23fc74982307f73de5004b1f6c54b941643d48b`, tree `0cdfd9ab74889304e7f0e1b9f9867c56bab43559`, the candidate's own tree.
- [Main CI 53225181003](https://github.com/CodeByNath/qldscubadive/actions/runs/53225181003), push event, exact SHA: `test` succeeded in every step, including `npm test`; `deploy-staging` skipped. No deployment or workflow dispatch by the Builder.
- A first push command failed locally on a mistyped ref and changed nothing remotely.
- Topic `wex-header-hover-compatibility` kept, as is staging, both at the same SHA. Production safeguards below remain open.
- Next, Reviewer: independent post-promotion verification, then decide on topic deletion.

## Independently verified

- Remote coordination `7b9ae900f1be27902851bdd98797a1256eb064ab`; topic and staging `c23fc74982307f73de5004b1f6c54b941643d48b`, direct successor of accepted `28e25aa`; main `847724769e2b00e52d8bce2135b8c8f33953dfe3` unchanged. Diff: 25 files, whitespace check clean, scoped adapters/tests/docs/theme placeholder. [Assignment and full Builder evidence](https://github.com/CodeByNath/qldscubadive/blob/7b9ae900f1be27902851bdd98797a1256eb064ab/project-work/wex-website-delivery.md).
- Website Settings: authenticated bounded routes, manage_options/nonce write guard; exact boolean/ID/revision checks; site-local CAS option row, no default writes; stale writes rejected. Page title suppression only after actual Header selection on connected QSD Shell; metadata unchanged. Admin bar filter and exit-link presentation preserve administrator recovery. Cache clear after title change. Damaged row fails closed to writes, public page defaults/logs; never auto-delete or repair. Any repair needs backup and separate Owner approval.
- Connections: existing routes/terms 2/offer/history and private script store retained; fixed about keys/nulls; QSD updates websiteDraws in place, legacy dialog waits for mounted/ready markers and remains available on 538 fallback. No WEX modification or wider permissions. Source/tests preserve Phase 7 revocation/digest gates and compatibility.
- [CI/deploy 53135724322](https://github.com/CodeByNath/qldscubadive/actions/runs/53135724322) independently checked: exact SHA, test and deploy-staging jobs/steps success, npm test (29/29 JS scripts) and docs:check success. SSH diagnostic: verified Studio and website both release 540 (`768af747`); 101 website/104 conditions cases zero failures, transactional; Header on/Footer off; drawsMenus and scriptCopied true, publicScripts=0, scroll active. Settings revision "0", all three true. This proves deployment and initial state, not an Owner save.
- Builder's isolated real WordPress/Chrome tests and signed-out staging observations support implementation; Reviewer inspected tests/logs, did not repeat browser/manual PHP runs or mutate staging. Authenticated staging saves, Foundation save UI, Safari/Firefox/phone, real proxy HIT not independently proven.

## Owner runtime check

Open staging Studio (preserve unsaved design first), Account → Settings: verify all three controls, turn bar/title/exit off as desired and verify actual public pages, no toolbar gap, correct H1 and admin recovery. Tools → Connections: verify native WEX screen, existing approved state, no duplicate QSD prompt. Publish Header and check scroll on test page and actual eligible page; verify Foundation and conditions remain usable. No agent consent, revocation, setting changes or live Publish on Owner's behalf. Owner confirms before deciding exact-candidate main promotion.

## Standing safeguards

The Builder observed SiteGround appending max-age=2592000 alongside QSD's private,no-store on approved script (MISS). Application emits no-store and revokes routed bytes correctly; hosting cache behavior is not proven. Accept staging only; require explicit script-route cache bypass/no conflicting cache lifetime, real cache-hit/invalidation and old URL denial evidence before any production activation. Do not restore public script storage (9431c48) or roll back before hover compatibility if stored. Preserve [Phase 7 gates](https://github.com/CodeByNath/qldscubadive/blob/16af2306367978e9168a93986f1139a6edcfa72a/project-work/wex-website-delivery.md). WEX remains independent, no pointer/release changes, no new topic or main promotion.
