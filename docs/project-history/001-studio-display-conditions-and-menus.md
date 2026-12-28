# 001: Studio templates on the staging test page, with Display Conditions and menus

**Date:** 28 December 2026
**State when written:** implementation complete and on staging. **Final runtime acceptance is pending.** It waits for the Owner to publish and review the real Header on staging, and for the Reviewer's audit. Later decisions are recorded in the [roadmap](../roadmap.md), not here.

## Milestone

The WEX Studio at `/studio/` can publish a Header or Footer for the website, and QSD decides which of them a page gets. Until the Owner decides otherwise the result shows only on the staging page `/website-test/`. The website's own header and footer, and production, were not changed.

| | |
| --- | --- |
| Implementation | `78a331ade28bdfaf19abbd1d3528c47b125f0fac` on `wex-studio-staging-package` and `staging`; not on `main` |
| Tests and staging deployment | [Run 52211735538](https://github.com/CodeByNath/qldscubadive/actions/runs/52211735538) |
| WEX contract | `2c34f75a65bcffcd5b268443a19bb5bc16b638ed`, Studio pointer 525 |
| Approved boundary | [Architecture standards, section 9](../architecture/platform-architecture-standards-v1.md) |

## What was built

- **Display Conditions.** Include and exclude rules, stored beside their template and deleted with it in one transaction; an overview of the templates; the website's places and a search in them.
- **The choice of a template.** The most exact rule that fits a page wins, and an exclusion always counts. Of two alike, the one saved last. The test page has a Header and a Footer slot and a setting for the page it stands for.
- **Menus.** QSD's closed check of a website version accepts WEX's menu elements and pairs each button with its panel. Menus open without a script, so the security headers did not change.

It builds on earlier stages of the same branch: record storage, Foundation profiles, and the check and delivery of a website version.

## Decisions to keep

1. **WEX owns how it looks; QSD owns what exists and who may see it.** QSD checks and writes what WEX sends. It adds no presentation of its own.
2. **Conditions are a record beside the template, not part of it.** Changing where a template shows does not change the template, and an earlier QSD can still read the template's row.
3. **Services are named by Platform ID.** A WordPress number is never an id for a Service or its category.
4. **The matching rule knows no WordPress and no QSD.** What is QSD's own sits in one class, `ServiceContent`, so the rest can later be separated.
5. **Each capability is announced only when all of it works.** The Studio uses a member of the adapter as soon as it is there.
6. **A failure shows what the slot had before,** never an error, a draft or another template.

## Service ownership, verified

The Service content adapter was audited on 28 December 2026 against the source and on a local WordPress with a real database.

- It read names, Platform IDs, status and relationships. All 17 of its queries were reads, and the posts, terms, their metadata and the options were identical before and after.
- The rule for status, the storage keys and the list of bin states come from the Service and Category domains; ids are resolved by the Platform Identifier Station.
- Archived and trashed Services were not offered. Only an active Service counted as a page. A WordPress number, or a category's Platform ID, found no Service.
- Signed-out requests for the places and the search were refused. Services stayed private to WordPress.
- The branch changes no file of the Service module, the Category code, the Platform Identifier Station or the Admin Station frontend.

The Service domain has no reading function for other modules, so the adapter reads the stored status and Platform ID itself, with the domain's own keys and rule.

## Evidence

- `npm test` and `npm run docs:check`; WEX's shared version cases, 98 of 98; the conditions table and order, 104 of 104.
- On staging, with isolated records since removed: all seven rows of the contract's table (a post stood in for page 42, as staging has no pages), simultaneous saves, refusals, deletion and signed-out access.
- The real menu Header under a test id, signed out, in the Chromium, Firefox and WebKit engines at 1440, 900 and 390 px.

## Open when written

- **Final runtime acceptance:** the Owner's own publication of the Header and its Foundation colours on staging, and the review of it.
- **Not tested:** a real iPhone or Android phone, and the Safari and Firefox applications.
- **A question for WEX:** the order of a direct rule and a `-child` rule when neither names an item. QSD treats them as equal.
- **Conditions have no recovery copy.**
- **Replacing the website's own header or footer, and production,** each need the Owner's separate approval.
