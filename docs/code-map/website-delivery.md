# Website Delivery

How a template published in the Studio reaches a visitor, on staging: the Header on the website's own pages, and Header and Footer on one test page. WEX decides the look and sends a finished *website version* with a Publish; QSD checks it, stores it with its record, and writes it out as HTML and CSS. Contract: WEX ADR 0051.

Backend root: `wp-content/plugins/qsd-platform/src/Modules/StudioHost/Website/`

## Ownership

- `WebsiteVersion.php` — the closed check of `wex-website-part@1` and `wex-website-foundation@1`: tags, attributes, value shapes, limits, a menu's buttons and panels in pairs (WEX ADR 0055), and the digest of the exact record text it was made from.
- `WebsiteWriter.php` — writes a checked version, byte for byte as WEX does.
- `WebsiteRelease.php` — which WEX release the website draws with. When the Studio opens on a verified release that has a `website.json`, its CSS, fonts and script are copied and each digest is checked before the website changes to it. A copy without its script is completed. One without a script is refused while a stored template needs it, even if the current script is damaged. Any failure keeps the copy in use. It never goes back to a release it has left. `drawsMenus()` is true from staging pointer 524 on.
- `WebsiteFiles.php` — `uploads/qsd-website/`, public: a release's CSS and fonts, and CSS named by its digest. Nothing is changed or removed but an earlier QSD's scripts.
- `WebsiteScripts.php` — scripts, by digest, in `qsd_website_script:` options rows, never public.
- `WebsiteParts.php` — which published template a slot shows on a page, and that template written out with its styles.
- `WebsiteSite.php` — the website's own pages, below.
- `WebsitePage.php` — `/website-test/` with its `header` and `footer` slots, plus `/qsd-website/css/…` and `/qsd-website/release/…`. Its own document.
- `WebsiteCache.php` — clears the whole website after a Publish, a removal, or a change of conditions, switch or release; a failure is tried again.
- `WebsiteSettings.php` — [Website Settings](website-settings.md).
- `WebsiteDiagnostic.php` — the `website` part of the staging diagnostic.
- `Http/StudioWebsiteController.php` (one level up) — what is published, the slots' switches (`PUT studio/website/header` or `footer` with `{"on": true}`), and which page the test page stands for.
- `StudioRecordStore::put()` / `published()` — record and version in one transaction, see [Studio Host](studio-host.md).

## Flow

1. The adapter's `publish(record, made)` sends `{record, version}` as two texts.
2. `StudioRecordController` checks both; the store keeps both or neither. A Publish without a version is refused with 409 where the slot has one.
3. The page reads the published pair, checks it again, writes it, and links the release's styles, the Foundation's CSS and the part's CSS, and loads WEX's script while [approved](studio-connections.md).

When anything is missing or wrong, the slot shows what it had before and the reason is logged.

## The website's own pages

`WebsiteSite` filters `template_include` last. Only for a connected theme file does it choose and write the template, then add the styles at the end of `wp_head` and the HTML at the theme's `qsd_website_header`.

- **Left alone:** `/station/`, `/studio/`, `/website-test/`, the API, feeds and the WordPress admin.
- **Rollback:** `PUT studio/website/header` off, for these pages and the test page together. Records stay.
- **Connected:** `qsd-shell` names its `index.php` with `add_theme_support('qsd-website-header', …)`. Others stay unchanged.
- **Another slot:** `WebsiteSite::SLOTS` and the same two lines in the theme. `footer` is not connected.

## When the Studio sends versions

Both adapters offer `website()` (from `GET studio/website`) only while `WebsiteRelease::matches()` says that the website draws with exactly the release the Studio runs. Otherwise a slot that has a version refuses Publish with 409.

`websiteDraws` is offered with it: `menus` while that release can draw menus, `scroll` while its script is in use. Without them the Studio refuses what needs them.

Which template a slot shows: [Display Conditions](display-conditions.md).

## Boundaries

No record has a public address. Both slots are off by default. Nothing may filter the written HTML or add CSS over WEX's. QSD never reads a template's choices to decide a look, and takes no HTML or CSS from a browser.

## Tests

`tests/studio-website.php`; the website's own pages in `tests/studio-conditions.php`; WEX's shared cases in `app/cli/website-version-fixtures.json` (WEX's own file: replace it whole), run by `app/cli/studio-website-contract.php` in the tests and on the staging server.
