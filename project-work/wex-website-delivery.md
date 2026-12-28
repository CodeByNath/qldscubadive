# QSD Website Delivery — Display Conditions, then menus

Status: AWAITING REVIEWER REVIEW
Phase: 4 — Complete Header delivery on staging, Display Conditions then menus
Actor: REVIEWER; the Owner may publish the new Header now
Builder: CODER — Claude Code in QSD

Owner approved the final WEX/QSD direction and safeguards, 28 December 2026. This is one bounded package, not authority to change the nine-step sequence. Read QSD main roadmap and [architecture standards](https://github.com/CodeByNath/qldscubadive/blob/main/docs/architecture/platform-architecture-standards-v1.md); read Studio Host/Website Delivery Code Maps on the exact staging topic. WEX is independent; QSD owns business data, identities and lifecycle. Services are locked.

## Assignment

1. Reuse `wex-studio-staging-package` at `99b1eafcbc81b8ac4bce9aa80c70b57a5e9b4ade` (also staging; [CI/deploy 52078488541](https://github.com/CodeByNath/qldscubadive/actions/runs/52078488541) passed; not on main). Read [WEX brief](https://github.com/CodeByNath/WEXdesigns/blob/181a3d7a8f1be1158f26c7f325f4e2fcb4b3ef2f/docs/integration/qsd-brief-conditions-and-menus.md), its contracts and fixtures pinned at `2c34f75a65bcffcd5b268443a19bb5bc16b638ed` (pointer 525).
2. Implement Display Conditions first: storage/atomic deletion, overview, typed places/search and conditions adapter, deterministic Header/Footer resolution on the isolated test page and cache invalidation. Use stable authoritative identities; validate shape, permission and nonce. Advertise each capability only after its complete contract works.
3. Implement menus second: exact closed version validation and shared fixtures, checked writer and compatible release CSS/fonts, then advertise `websiteDraws: ['menus']`. No script, shortcode, PHP or invented presentation. Preserve current site Header/Footer, staging route only.
4. Test with isolated records (not Owner content): all contract rows, rejected inputs, concurrent writes, deletion, signed-out route refusal, responsive and keyboard/menu behaviour; actual devices/browsers where available. Run `npm test` and `npm run docs:check`; report untested cases. Preserve revision, atomic artifact binding, site isolation, recovery and lifecycle. Editor-observed stale-write rejection is a separate pre-commercial safeguard, not licence to widen this package.
5. Provide one final report per brief, with exact candidate SHA, CI/staging deployment evidence and runtime findings separated. Owner publishes the new real Header and Foundation; verify save/draft isolation, published reload, responsive parity, overrides, security headers, slot-off fallback. Actual site cutover remains separately authorised. Reconcile the main roadmap/architecture documentation with topic history without losing either before future reviewed main integration.

Footer WEX work proceeds independently. Plan typed data contract during Steps 2–4, but no managed Pages, data repeaters, full kit, generic plugin extraction, production, wider deployment, change to Services or WEX repository changes in this package.

## Prior evidence (27 December)

The existing fixed `header` test slot and `website()` adapters were deployed at the exact base above; release 518 checks confirmed CSS/fonts, signed-out refusal and isolated slot toggling. Real WEX simple Header proof at pointer 520 is reported by WEX; new pointer 525 menu Header is not yet proven here. Preserve prior reports at the previous coordination commit `b8ada19a30d7b5f798dd7a57799ffbb78b1d0caf`. No inference of production readiness.

## Builder report (28 December)

**Candidate:** `78a331ade28bdfaf19abbd1d3528c47b125f0fac` on `wex-studio-staging-package` and `staging`; [CI and staging deploy 52211735538](https://github.com/CodeByNath/qldscubadive/actions/runs/52211735538) passed. It includes `main` `13dca427` by merge; both roadmap histories are kept. Not on `main`, not in production. Website CSS: pointer 525. PHP and WordPress versions are in that run's summary.

**Built:** conditions storage deleted with the template, overview, places, search, Header and Footer choice, cache clearing, the test page's setting for which page it stands for, a `footer` slot (off), the menu check, `websiteDraws: ['menus']` from pointer 524. Code Map: `docs/code-map/display-conditions.md`.

**CI:** `npm test` and `docs:check`. WEX's version file: 98 of 98 checks. Conditions table and order: 104 of 104. Refusals, failed writes and access: `tests/studio-conditions.php`.

**Local WordPress 7.2 and MariaDB, WEX's real Studio (pointer 525):** all seven table rows with real pages; 12 saves at once; a delete against 6 saves; the real Header published through the Studio over the former "Test 1", which stayed public until then.

**Staging, own records, removed after; a snapshot of the Owner's records was identical:** all seven rows, with the one post in place of page 42 as staging has no pages; 8 saves at once; refusals 400 and 409; footer on and off; slot off; every new address 401 signed out. The real Header under a test id: HTML the same bytes as locally, no script or inline style, security headers unchanged.

**Menus on staging, signed out, Playwright's Chromium, Firefox and WebKit at 1440, 900 and 390 px:** pointing (desktop), click or tap, one open at a time, Escape, click outside, Tab, Enter, Space, menu under the bar at the bar's width, entries opening in place: all pass.

**Not run:** a real iPhone or Android phone; the Safari and Firefox applications themselves; staging with the Owner's Foundation published (none is stored); page rows on staging.

**Theme or plugin CSS and HTML filters on the test page:** none; it is its own document. The browser's 8 px body margin shows around it. Firefox reports its own favicon request as blocked.

**Question for WEX (open; the Owner passes it on):** contract section 3, step 3, rank 2 puts "a direct one before `-child` and `-any-child`" for a chosen item. Rank 3 is "the same without an `item`". (a) Does that order hold in rank 3 too? Example: template A includes `post-in-category` and B includes `post-in-category-child`, neither with an item, and a post is in both sorts. (b) Are `-child` and `-any-child` equal in rank 2? ADR 0053, rule 8, names no such order. QSD now: (a) equal, last saved wins; (b) equal, last saved wins. QSD suggests confirming both, and changes nothing until WEX answers. Also: `website.json` does not say whether a release draws menus.

**Service adapter audit (28 December): ownership preserved.** Local WordPress and database: 17 queries, all reads; posts, terms, metadata and options identical before and after. Bin records not offered; only an active Service is a page; WordPress numbers and category IDs refused as Service ids; signed out 401. No Service, Category, Platform Identifier or Admin frontend file differs from `main`. For the Reviewer: the Service domain has no reader for other modules, so `ServiceContent` reads the stored status and Platform ID with the domain's own keys and rule.

**Project History:** Owner approved; `docs/project-history/001-studio-display-conditions-and-menus.md` at topic commit `fe8eac395c5a0f3f7413eef04a64821dd0434c5d`. Documents only, `docs:check` passed; not deployed, so staging stays at the candidate. Final runtime acceptance is pending.

**Next:** Owner publishes the Header; Reviewer audits. No later roadmap step was started.
