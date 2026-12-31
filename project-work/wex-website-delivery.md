# QSD Website Delivery — Connection approval and scroll runtime

Status: ACCEPTED
Phase: 7 — QSD connection approval and scroll support (staging code accepted; Owner runtime check)
Actor: OWNER — review revised consent, approve in Studio and publish the Header on staging
Builder: Claude Code in QSD

**Reviewer verdict (1 January 2027): Proceed with safeguards.** Accept the corrected implementation on staging only. The three prior correction requirements are satisfied for this scroll contract. Owner consent and actual live publishing remain separate gates. No main merge, branch removal or production deployment is authorised by this acceptance.

## Independently verified

- Main `847724769e2b00e52d8bce2135b8c8f33953dfe3` unchanged; staging and existing topic `wex-header-hover-compatibility` both `28e25aab47286d44aac30fde8301f2716830c93c`, direct successor of `9431c48`. 13-file correction diff, whitespace check clean. QSD website delivery, consent wording, tests/docs only. WEX untouched by Reviewer.
- `WebsiteScripts` stores bounded, manifest-checked script bytes by digest in non-autoloaded options, not uploads; read verifies SHA-384. `WebsiteFiles` removes legacy public JS/unfinished copies, retains CSS/fonts; initial cleanup retries failure and Studio open rechecks. `WebsitePage` approval-gated routed script sends `private, no-store`; other immutable assets unchanged. Cache invalidation retained. Terms/contract/site guard rejects all retained script requests under old approval; revised terms 2 accurately explain trusted same-origin code, not sandboxing. Reapproval is appropriate because the previous terms overstated isolation; it is not required for ordinary compatible releases.
- `WebsiteRelease::assertDrawsWhatIsStored()` now rejects unsupported/scriptless releases on stored artifact requirement regardless of approval or damage. Regression coverage includes tampering, missing bytes, cleanup, declined/revoked status, cache headers, shared digest retention, and stale terms. No changes to Owner records, hover validation or conditions logic in this correction.
- [CI/deploy 53004535286](https://github.com/CodeByNath/qldscubadive/actions/runs/53004535286) independently verified at exact SHA; test and deployment jobs/steps passed. Logs include Connection checks passed, JS contract, docs check and exact staging marker. Actual SSH diagnostic: **publicScripts=0**, 101 website and 104 condition cases, zero failures, transactional, Header on/Footer off. Verified Studio pointer 538 (`62e07246`); website still release 537 (`7f86632f`), so `drawsMenus=false`, `scriptCopied=false`, scroll unavailable at deployment. Expected copy/match on next manager Studio open, not yet proven live.
- Builder's isolated WordPress/MariaDB HTTP and Chrome observations support the corrections; Reviewer did not repeat live HTTP or mutate staging. SiteGround direct HTTP denial, real approval/Publish/scroll, Safari/Firefox/phone and real cache HIT remain unverified. [Full correction assignment and Builder evidence](https://github.com/CodeByNath/qldscubadive/blob/6208231ef883f1d35b9a7f4dc8c628f4ec1f6f3b/project-work/wex-website-delivery.md).

## Owner handover

Open staging `/studio/` signed in as site administrator (preserve unsaved edits before a fresh opening). Read and approve the revised **Connections** prompt if you agree; if previously approved, terms 2 asks again. Publish your existing Header, then check `/website-test/` and an eligible actual page; close any stale WEX failure notice. If copy or prompt unavailable, report the exact message rather than removing scroll or altering the design. No Reviewer/Builder consent or live Publish on Owner's behalf. After Owner confirmation, choose whether to promote this exact candidate.

## Standing safeguards

No WEX changes, new topic, main merge or production. Rollback must not restore `9431c48`'s public script storage; never rollback before `11a2086` if hover stored. Already running pages or old immutable cached URLs cannot be retroactively recalled. Before production verify direct old URL denial and real cache HIT invalidation; future material scope/contract changes must invalidate incompatible retained scripts, not reuse old grants. Same contract compatible releases need no new approval. WEX notice/button placement unassigned; website sequence unchanged.
