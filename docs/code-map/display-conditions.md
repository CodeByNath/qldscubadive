# Display Conditions

Where on the website a Header or a Footer is shown: chosen in the Studio, stored beside the template, and applied on staging: on the website's own pages (the Header) and on the test page (both). WEX owns the record and its screen (WEX ADR 0053); QSD owns the places and which template a page gets.

Backend root: `wp-content/plugins/qsd-platform/src/Modules/StudioHost/`

## Ownership

- `StudioConditionsValidator.php` — the strict shape of `wex-template-conditions@1`.
- `StudioRecordStore.php` — `putConditions()`, `conditions()` and `overview()`. Two small rows stand beside a template: `qsd_studio_conditions:` (with the time saved) and `qsd_studio_about:` (when last saved or published, by which user). `remove()` deletes both in the template's own transaction. The template's row keeps its shape, so an earlier QSD still reads it.
- `Http/StudioConditionsController.php` — `studio/overview`, `studio/conditions`, `studio/places` and `studio/places/search`. Capability and nonce on each. Exactly WEX's fields, as WEX refuses a whole answer for one it does not know.
- `Website/WebsiteConditions.php` — plain matching: which templates fit, the most exact first, then the one saved last. No WordPress, database or QSD in it.
- `Website/WebsitePlaces.php` — the list of places, the search, and every place that one page is.
- `Website/WebsiteContent.php` — one ordinary WordPress content type. `Website/ServiceContent.php` — QSD's Services, read only.
- `Website/WebsiteParts.php` — `chosen()` picks the template for a slot on one page, for the test page and the website's own pages alike; see [Website Delivery](website-delivery.md).

## Places

Listed in the contract's order, each only if the website has it. Media appears only while WordPress gives pictures a page of their own. Another plugin's public content type gets a group under its own name, unless its code already means something else. Services have no archive, so they are under Singular only.

Services and their categories are kept by **Platform ID**, never by WordPress number. Those in a bin are not offered, and only an active Service counts as a page. To add another Station's content, give `WebsitePlaces` one more `WebsiteContent`.

## Which template a page shows

1. Every template whose conditions fit the page, none excluded, by the most exact include: one page, front page, 404 or search; one category, tag, author or parent; the same through `-child`; the same without a chosen one, and dates; a whole type; all; the entire site.
2. The first of them that is published, has a website version and is of the slot's kind.
3. On the test page only: for the header, template `header` while it has no conditions.
4. Otherwise what the slot had before.

One that is chosen but fails its check shows what the slot had, never another template. A page that is deleted or not public fits nothing.

## The website's own pages

`WebsitePlaces::addressOf()` turns WordPress's main query into the same address that the test page is given by hand, in the order in which WordPress picks a template. A preview, a page that is not public and a type that is not among the places have no address or fit nothing, so they keep what they had. A page number, or a second category in one address, makes no difference.

## The test page stands for a page

`PUT studio/website/page` with one page: `{"where": "singular", "type": "page", "id": "42"}`, or without `id` for `front-page`, `not-found`, `search`, `date` and a type's archive. The front page is the default. `GET studio/website` says what it stands for and which template each slot shows.

## Limits

50 conditions a template (WEX's), 256 KiB a request, 2 MiB for all together. A damaged row is left out of the list, never overwritten, and goes with its template. Conditions have no recovery copy.

## Tests

`tests/studio-conditions.php`; the contract's table in `app/cli/website-conditions-contract.php`, which every staging deploy also runs on the server.
