# Website Settings

What the website shows of WordPress, switched by an administrator in the Studio under Account, Settings. Contract: WEX ADR 0065; WEX has the words and the screen, QSD the values and what they do.

Backend root: `wp-content/plugins/qsd-platform/src/Modules/StudioHost/`

## Ownership

- `Website/WebsiteSettings.php` — the one `qsd_website_settings` options row, its compare-and-swap write, and the effect on a page.
- `Http/StudioWebsiteSettingsController.php` — `GET studio/website/settings` for a platform manager; `PUT studio/website/settings/{id}` with `{value, revision}` also needs `manage_options`. Clears the page cache after a change of `page-title`.
- `app/modules/studio-host/js/studio-host-adapters.js` — `websiteSettingsAdapter` (`load`, `save`).
- `Website/WebsiteSite.php` and the `qsd-shell` theme's `index.php` — the page title, through the `qsd_website_title` filter.

## The settings

All are on until an administrator changes one. Reading, installing and updating store nothing.

- `admin-bar` off: nobody has WordPress's toolbar on the website, whatever a profile or plugin says, and no space is left for it. The WordPress admin keeps its own.
- `page-title` off: the theme leaves out its `<h1>` only on a page that shows a published Header. The document title, metadata and robots stay. A theme that does not declare `qsd-website-title` gets `null` with the reason.
- `exit-link`: only stored, for the Studio's menu. No permission, sign-in or address changes.

## Rules

- `revision` counts changes. One made on an older revision gets 409 and stores nothing.
- A row that is damaged or cannot be read counts as all on for pages, and is logged. It is never overwritten: the Studio shows the error, and the row has to be removed by hand.
- Never answer a value that does nothing. A setting only a later QSD knows is kept.

## Related

[Website Delivery](website-delivery.md), [Studio Connections](studio-connections.md) (approvals, which are separate), [Studio Host](studio-host.md).

## Tests

`tests/studio-website-settings.php`, `scripts/studio-host-adapters-contract.mjs`, and the page title in `tests/studio-conditions.php`. The staging diagnostic prints the settings.
