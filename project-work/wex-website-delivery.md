# QSD Website Delivery — a published template on a staging test page

Status: AWAITING REVIEWER REVIEW
Phase: 4 — Website delivery, sections 1 to 5 of the WEX contract
Actor: REVIEWER; the next product step is the Owner's Studio release
Builder: CODER — Claude Code in QSD

Owner direction, 27 December 2026 (in chat): build sections 1 to 5 of [the contract](https://github.com/CodeByNath/WEXdesigns/blob/a95bad394ea45fd39295036996e662721f711784/docs/integration/qsd-website-delivery.md) **on staging**, then report each "Done when" item that can be tested before the new Studio release. Do not touch the site's present header. Check first that the release loader accepts extra files. Leave `website()` off the adapters until the Owner has released the new Studio. The staging deployment was made under this direction, before Reviewer review.

## Delivered

- **Commit:** `78763a8fd067d939f612cc4b97f63757890715b3` on the topic branch and `staging`. [Run 52075218239](https://github.com/CodeByNath/qldscubadive/actions/runs/52075218239) succeeded; the live marker names it. Not on `main` or production.
- **Code Map:** `docs/code-map/website-delivery.md` in that commit.
- **Release loader:** accepts more files, and a release without `website.json`. No change was needed.
- **Server:** PHP 8.5.14 (web and CLI), WordPress 7.2, options table InnoDB.
- **Page cache:** none in use: no SiteGround cache plugin, and responses say `x-proxy-cache: MISS`.
- **Website release:** none yet. No WEX release has `website.json`; staging's Studio is on pointer 517.
- **Page headers:** CSP `default-src 'none'; style-src 'self'; font-src 'self'; img-src <the pictures' hosts, else 'none'>; base-uri 'none'; form-action 'none'; frame-ancestors 'none'`, plus `nosniff`, `Referrer-Policy`, `noindex` and `Cache-Control: no-cache`. The host adds a second `Cache-Control: max-age=0`.

## Done when

| # | Result |
| --- | --- |
| 1 | **Pass on staging.** All 84 checks from the shared cases on the server's PHP CLI. Byte-for-byte storage of every accepted pair: automated tests |
| 2 | **Pass on staging.** Wrong digest and another template's part 400, missing version 409; record and version unchanged |
| 3 | **Pass.** Staging: six at once left one whole pair. Local MariaDB: connection killed before each of 11 statements, always one whole pair; 360 racing publishes, none broken |
| 4, 5 | **Wait** for the Studio release. Shown locally with WEX's test Header |
| 6 | **Locally:** real WEX CSS and 72 fonts served by QSD, header drawn, no font failed. On staging it waits, including the host's effect on the CSS and font cache headers |
| 7 | **Partly.** No cache to clear on staging; a failed clearing is logged and retried in tests |
| 8 | **Partly.** On staging the slot was turned on and off, and the page showed what it had. With a header drawn: tests only |
| 9 | **Pass on staging.** Signed out: 401 on state, switch, read, publish and delete. Another business: capability tests only |
| 10 | **Pass on staging.** Home and signed-out `/studio/` are identical before and after; `/station/` differs only in its CSS version stamp |

Test records: one throwaway template, removed. Its revision marker (no content) stays, as after any delete. No Foundation was written.

## For the Owner

1. The slot shows the template named `header`, as the contract says. The only template on staging is `header-el-244ag2iciu4ufga7`, which would **not** appear. Publish the Header under the id `header`, or WEX changes the contract.
2. After the Studio release: open the Studio once, check QSD's copy, then assign the Builder to add `website()` and turn the slot on.

## Limits

- Once versions are stored, an older QSD would publish without them. The page then shows no header, never a wrong one.
- If WEX publishes a rollback to a release QSD never copied, the website would take it. It refuses only releases it has already left.
