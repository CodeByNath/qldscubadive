# QSD Website Delivery — Connection approval and scroll runtime

Status: BUILDER ACTION REQUIRED
Phase: 7 — Correct the serving/approval boundary; same package
Actor: BUILDER:CODER
Builder: Claude Code in QSD

**Reviewer verdict (1 January 2027): Stop — architectural risk.** The consent model, scroll integration and staged deployment are substantially implemented; the script serving boundary is not yet fail-closed. No main promotion, branch deletion or live Owner approval/Publish requested until the bounded corrections are reviewed. This is not a WEX change.

## Independent evidence

- Exact remote main `8477247` unchanged; staging and existing topic `wex-header-hover-compatibility` both `9431c48e8b6dbc7670656de9fd8608c346405902`, one commit atop `11a2086`. 31-file diff, whitespace check clean. Changes are in QSD Studio host/delivery, tests and documentation. No WEX access or writes by Reviewer.
- Reviewed the actual closed capability registry, per-site CAS approval row with actor/time/terms, nonce + platform capability + administrator mutation gate, native dialog, live array update, immutable manifest verification, server Publish gate and shared website delivery. These preserve the intended architecture. Existing hover fix retained. No new Station/identity/credential store.
- [CI/deploy 52942477468](https://github.com/CodeByNath/qldscubadive/actions/runs/52942477468) at exact SHA: both jobs and all steps succeeded; logs include Connection checks passed, JS contract and docs check. Deployment marker exact SHA; actual SSH diagnostic: 101 website and 104 conditions cases, zero failures, transactional, Header on/Footer off, release 537, menus true, **scriptCopied=false, scroll unavailable** at deployment (copy attempted on next Studio open).
- Builder's actual local WordPress/Chrome evidence (consent, no-reload Publish, responsive scroll) is useful but not independently repeated; live staging consent/Publish/scroll not proven. SiteGround challenge was not bypassed. [Original assignment and full Builder evidence](https://github.com/CodeByNath/qldscubadive/blob/0d4972515659e42b707e0c887879ba69a7edf65f/project-work/wex-website-delivery.md).

## Required corrections — same topic, one bounded pass

1. `WebsiteFiles::keepScript()` copies executable JS into public uploads `qsd-website/releases/…/assets`, with no QSD direct-file access denial. `WebsitePage::file()` gates only the routed URL. Direct web-server access can bypass both consent and the per-request digest check; actual staging direct HTTP exposure unverified. Keep scripts in a proven non-public location or otherwise fail-closed against direct serving, using existing host security boundaries; no new hosting dependency or widened deploy/config. Secure only the script path, preserve CSS/fonts, and handle previously copied scripts safely. Prove direct URL denied before/after approval and tamper; approved routed URL alone serves verified bytes.
2. `WebsitePage::answer()` gives approved JS a one-year immutable public cache. A cached response can bypass a later Stop using it even if the routed endpoint now returns 404. Make approval-gated JS revalidate against current authorization (no reusable stale response); preserve immutable CSS/font caching. Invalidate affected cached HTML on changes as already implemented; demonstrate fresh navigation after revocation and document limits for already executing open pages/previous cached URLs. Keep earlier retained script access within the same approved contract/scope, not across expanded terms.
3. `WebsiteRelease::assertDrawsWhatIsStored()` decides whether a new release loses script using `script() !== null`. If current bytes are missing/tampered, a scriptless candidate can replace the release despite a stored scroll-dependent template. Guard using stored artifact requirement, independent of current script integrity/approval. Preserve existing release and records; test missing/damaged current script, scriptless candidate, and successful repair. Consent copy must describe actual trusted same-origin script contract without claiming technical sandbox isolation.

## Completion

Prove the above on isolated real WordPress HTTP requests plus regression tests; run `npm test`, `npm run docs:check`, push same topic and staging only under existing safeguards. Report exact SHA, CI/deploy and actual checks separately; update affected Code Maps/roadmap, return to REVIEWER. No WEX changes, new branch, Owner data/consent/Publish, production or main merge. Preserve initial approval workflow, no reload, hover, conditions, fallback, existing functionality. Prior real cache HIT proof remains required before production. Do not roll back below `11a2086` after hover is stored. WEX stale notice and button placement remain separately reported, not part of this correction.
