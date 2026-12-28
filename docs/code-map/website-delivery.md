# Website Delivery

How a template published in the Studio reaches a visitor, on one staging test page. WEX decides the look and sends a finished *website version* with a Publish; QSD checks it, stores it with its record, and writes it out as HTML and CSS. Contract: WEX ADR 0051.

Backend root: `wp-content/plugins/qsd-platform/src/Modules/StudioHost/Website/`

## Ownership

- `WebsiteVersion.php` — the closed check of `wex-website-part@1` and `wex-website-foundation@1`: tags, attributes, value shapes, limits, a menu's buttons and panels in pairs (WEX ADR 0055), and the digest of the exact record text it was made from. It never lists WEX's marks or value names.
- `WebsiteWriter.php` — writes a checked version, byte for byte as WEX does. Only for what `WebsiteVersion` has just accepted.
- `WebsiteRelease.php` — which WEX release the website draws with. When the Studio opens on a verified release that has a `website.json`, its CSS and fonts are copied and each digest is checked before the website changes to it. Any failure keeps the copy in use. It never goes back to a release it has left. `drawsMenus()` is true from staging pointer 524 on.
- `WebsiteFiles.php` — `uploads/qsd-website/`: release copies, and CSS named by its digest. Nothing is changed or removed, so addresses are cached for good.
- `WebsitePage.php` — `/website-test/` with its `header` and `footer` slots, plus `/qsd-website/css/…` and `/qsd-website/release/…`. Its own document and security headers, no scripts, nothing inline. Staging only.
- `WebsiteCache.php` — clears the page after a Publish, a removal or a change of conditions; a failure is logged and tried again.
- `WebsiteDiagnostic.php` — the `website` part of the staging diagnostic.
- `Http/StudioWebsiteController.php` (one level up) — what is published, the slots' switches (`PUT studio/website/header` or `footer` with `{"on": true}`), and which page the test page stands for.
- `StudioRecordStore::put()` / `published()` — record and version in one transaction, see [Studio Host](studio-host.md).

## Flow

1. The adapter's `publish(record, made)` sends `{record, version}` as two texts.
2. `StudioRecordController` checks both; the store keeps both or neither. A Publish without a version is refused with 409 where the slot has one.
3. The page reads the published pair, checks it again, writes it, and links the release's styles, the Foundation's CSS and the part's CSS.

When anything is missing or wrong, the slot shows what it had before and the reason goes to the PHP error log.

## When the Studio sends versions

Both adapters offer `website()` (from `GET studio/website`) only while `WebsiteRelease::matches()` says that the website draws with exactly the release the Studio runs. After a failed copy or a Studio rollback it is not offered, and a slot that has a version refuses Publish with 409 until they match again.

`websiteDraws: ['menus']` is offered with it only while that release can draw menus; without it the Studio does not publish a template with a menu.

Which template a slot shows: [Display Conditions](display-conditions.md).

## Boundaries

No record has a public address. Both slots are off by default. A menu needs no script; nothing may filter the written HTML or add CSS over WEX's. The site's own pages and header are untouched. QSD never reads a template's choices to decide a look, and takes no HTML or CSS from a browser. Values that change by visitor or date are not built.

## Tests

`tests/studio-website.php`; WEX's shared cases in `app/cli/website-version-fixtures.json` (WEX's own file: replace it whole), run by `app/cli/studio-website-contract.php` in the tests and on the staging server.
