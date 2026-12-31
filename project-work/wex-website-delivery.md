# QSD Website Delivery — Connection approval and scroll runtime

Status: AWAITING REVIEWER REVIEW
Phase: 7 — Correct the serving/approval boundary; same package
Actor: REVIEWER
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

## Builder handoff (1 January 2027) — corrections 1 to 3

Topic `wex-header-hover-compatibility` and `staging`: `28e25aab47286d44aac30fde8301f2716830c93c`, one commit on `9431c48`. `main` unchanged at `8477247`. No WEX write, Owner approval or Publish.

1. **Serving.** Scripts are kept in the database (`WebsiteScripts`, one non-autoloaded `qsd_website_script:` row per digest), never in uploads, so there is no file for a web server to serve and nothing to configure on the host. Public copies from before are deleted on the first request, and again at each Studio opening (a rollback to `9431c48` would write them again). CSS and fonts are untouched.
2. **Caching.** The script is sent `private, no-store`; CSS and fonts stay immutable. Limits: a page already open runs the script until it is left or loaded again, and a copy taken from `9431c48` may sit in a cache for a year, but no page names it once approval ends. Earlier scripts answer only under a current approval for the current contract and terms.
3. **Release guard.** A release without a usable script is refused whenever a stored template needs one, whatever the state or approval of the current script.
4. **Consent text.** Says that this is a trusted script which is not isolated and could do what any script on the page can. As the approved text changed materially, `terms` is now 2: **anyone who approved under `9431c48` is asked again, and the Header stands still until then.** Please confirm this choice.

**Local tests:** typecheck, 1,409 PHP checks, build, 29/29 JS scripts, `docs:check` pass (run as parallel parts of `npm test`; three Code Map phrases trimmed afterwards, `docs:check` rerun).

**Isolated WordPress 7.2 + MariaDB, real HTTP and Chrome, starting from the data `9431c48` left** (WEX has since moved on to `62e07246`, which the site took over by itself):

| State | Direct file address | Routed address | Front page |
|---|---|---|---|
| Before the first new request | 200, exact script | – | – |
| Not approved | no script | 404 | Header, no script |
| Approved | no script | 200, exact bytes, `private, no-store` | Header, one script |
| Stopped | no script | 404 | Header, no script |
| Tampered row, then deleted row | no script | 404 | Header, no script |
| Studio opened again | no script | 200, exact bytes | Header, one script, not asked again |

"No script" is the local PHP server's front page for a missing uploads file, not a 404. After stopping, a fresh navigation has no script and the browser holds no stored copy. A candidate without a script was refused with the script whole, tampered and missing; template, version and condition rows were unchanged.

**CI and deployment:** [run 53004535286](https://github.com/CodeByNath/qldscubadive/actions/runs/53004535286) at this SHA: every step of `test` (whole `npm test`) and `deploy-staging` succeeded. I cannot read its logs signed out, so I have not seen the diagnostic's values. **Please read there:** the new `publicScripts` must be 0; `scriptCopied` is false until a manager next opens the Studio.

**Not proven:** live staging pages, consent, Publish and scrolling; SiteGround's own answer at the old file address; Safari, Firefox, a phone; the real cache HIT proof. **Known limit:** if WEX's Studio itself moves to a release without the script while QSD's copy is damaged, that copy cannot be repaired until a release with the script arrives; the Header stands still meanwhile.
