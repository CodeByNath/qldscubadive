# QSD Website Delivery — actual website Display Conditions

Status: BUILDER ACTION REQUIRED
Phase: 5 — Header delivery on actual staging pages (bounded Reviewer corrections)
Actor: BUILDER:CODER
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
