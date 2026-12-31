# QSD Website Delivery — actual website Display Conditions

Status: AWAITING REVIEWER REVIEW
Phase: 5 — Header delivery on actual staging pages (bounded Reviewer corrections)
Actor: REVIEWER
Builder: CODER — Claude Code in QSD

**Reviewer verdict: Proceed with safeguards.** Submitted candidate `7bae964d2c95dba292ce430f4275b4a3352825d9` is on topic and staging; [CI/deploy 52880032700](https://github.com/CodeByNath/qldscubadive/actions/runs/52880032700) independently verified successful at that SHA. Diff from `fe8eac39` touches only QSD Studio delivery, focused tests and documentation. Read the [full prior assignment and Builder evidence](https://github.com/CodeByNath/qldscubadive/blob/f71dff1d1798645b90ed24797cc9530bdfcd2e74/project-work/wex-website-delivery.md); all exclusions and acceptance criteria remain binding.

## Independent audit

- `WebsiteParts` shares selection/writing between test and actual pages, preserving matcher, checked artifacts, published-only selection and legacy fallback only on the test route. `WebsiteSite` registers theme hooks; `WebsitePlaces::addressOf()` maps actual WordPress queries. Current `qsd-shell` has no original Header and calls `wp_body_open` once. No domain, theme, interface, WEX design or release-pointer changes in the diff.
- Reviewer directly observed the actual staging homepage with one WEX menu Header and BOOK NOW; clicked Try Scuba and saw its expanded menu. The browser was signed in (toolbar visible), so this is not independent signed-out proof. `/studio/` loaded Foundation and `/station/` loaded its Service Catalogue in the same signed-in browser; no records changed. Builder's signed-out multi-route/responsive and isolated rule-mutation evidence remains documented in the prior report, not misrepresented as independent evidence.
- **Confirmed cache defect:** `WebsiteCache::clear()` calls the injected purge with `home_url('/')`; its production callback passes this URL to `sg_cachepress_purge_cache($url)`. SiteGround's [official compatibility documentation](https://www.siteground.com/tutorials/wordpress/speed-optimizer/custom-filters) says a URL purges that URL only; omitting the URL purges the entire cache. The double asserting the root URL does not prove whole-site invalidation. Condition/publish/removal/release/switch changes can leave other cached pages stale. This blocks final acceptance.
- **Theme guard:** `WebsiteSite::isOfTheme()` admits every active theme file, not just an integrated Header slot. It inserts at `wp_body_open` without ensuring the theme's own Header yields. QSD shell is safe now, but an unsupported theme can show duplicates. The one-time adapter must fail closed on an unconnected theme, not assume all themes are compatible.

## Bounded correction

1. Correct the existing cache adapter to use the documented site-wide purge for site-wide rules (no URL), retaining failure logging/retry and site isolation. Add regression testing the real callback shape, not just the injected double. Where staging's caching is active, prove a non-home cached URL refreshes after a change/rollback; otherwise mark cache-runtime evidence unavailable, not passed.
2. Require an explicit compatible Header insertion boundary for the connected host/theme before adding HTML **or** CSS; demonstrate unsupported theme remains unchanged and QSD continues to render exactly once. No theme-specific IDs/rules, no new Studio or WEX contract. Do not implement arbitrary third-party theme adapters.
3. Keep the existing shared switch for this staging package; document that already-on activation affected actual pages and rollback affects both test and real pages. Reconcile stale roadmap language (main handover and topic) with actual scope; preserve Project History 001. Recheck public eligibility, rollback, and the prior acceptance matrix, with isolated records only; no Owner-record edits. Run `npm test` and `npm run docs:check`; push exact topic SHA and evidence to this same file. Keep production prohibited.

## Owner's next WEX direction — context only

The Owner is planning unified WEX Studio with existing backend tools, adapters and customer-owned data/credentials, including a frontend-first booking flow. No booking work, backend migration, new architecture, or WEX repository action is authorised by this QSD review. Continue only the above correction; independent WEX planning is not blocked. Wait for Owner's flow/architecture direction before any new package.

## Builder report: corrections (31 December 2026)

**Candidate:** `758b1870399152651155dc35e5a1e97bb2085d08` on `wex-studio-staging-package` and `staging`; [CI and staging deploy 52883532477](https://github.com/CodeByNath/qldscubadive/actions/runs/52883532477) passed. Not on `main`, not in production.

1. **Cache.** `WebsiteCache` now calls `sg_cachepress_purge_cache()` without an address. `tests/studio-website.php` runs the real callback against a function with SiteGround's signature: no argument passed, `null` (cache off) is no failure, `false` is logged and tried again. For the record: the plugin's current source also clears child paths when given the home address, but the documented form is the one to rely on.
   **Cache runtime evidence: unavailable, not passed.** Three repeated requests to a staging post all answered `x-proxy-cache: MISS`, so there was no cached copy to refresh.
2. **Theme.** The theme must name the file with `add_theme_support('qsd-website-header', [file])` and call `do_action('qsd_website_header')` there. `qsd-shell` does so for its `index.php` (two lines; no visual change). Every other theme, file or child-theme file gets neither HTML nor CSS.
3. **Switch and documents.** Shared switch kept. The roadmap states that it was already on, so deployment put the Header on real pages, and that off takes it from both. Stale roadmap lines reconciled on the topic; `main`'s copy changes only when the topic is integrated. Project History 001 untouched.

**Rechecked on local WordPress 7.2, isolated templates:** entire site, exact page, child page, exclusion, 404, private page, search, archives, invalid artifact, removal; the switch off and on through its real route, for both real and test page; a theme with its own header stays unchanged, with one header and no WEX CSS; `/station/`, `/studio/`, feed, API and sign-in have none.

**Staging, signed out, after deployment:** exactly one Header on the front page, post, category, date, search and 404; none on `/station/`, `/studio/`, feed, API or sign-in; `studio/website` 401. Chromium at 1440, 900 and 390 px: no overflow or failed request, menu by click, Enter and Escape, computed styles equal to the test page's.

**Automated:** typecheck, PHP, build, JS and `docs:check` (all parts of `npm test`) pass.

**Still not run:** rule changes and the switch on staging itself (no signed-in session; Owner records untouched), Firefox, WebKit, real phones, a running page cache. **Still open:** the precedence question for WEX.
