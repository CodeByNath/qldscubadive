# Roadmap and handover

Current state, open work, and the decisions behind them. Update this file as work lands; move finished items into a Project History milestone (ask the owner first).

## Current work — Owner hold (2 January 2027)

**QSD is on hold pending a concrete WEX backend/adapter requirement and explicit Owner approval of the next bounded package.** The accepted website delivery package is integrated at `c23fc74982307f73de5004b1f6c54b941643d48b` on main and staging; the Owner confirmed staging runtime acceptance and the completed topic branch was retired. Main CI passed; no production deployment. The [active coordination file](https://github.com/CodeByNath/qldscubadive/blob/f522815c5ecf3b3ff8af26745fc2062c5754c402/project-work/wex-website-delivery.md) records the independent closeout and Owner hold. Its verdict remains Proceed with safeguards.

WEX design, templates, components and booking-flow work continue independently. QSD retains its business data, credentials, identities, storage, API and runtime authority. Existing approved adapters remain available for normal Studio use. No QSD implementation, speculative backend work, refactoring, new topic branch, Shell migration, release or deployment is assigned. All earlier roadmap assignments below are historical or deferred, not current authorisation. When WEX identifies a concrete missing capability or adapter contract, the Owner must approve the bounded QSD work through the existing role-based cycle before it starts. A WEX release alone is not permission to restart.

**Production remains blocked:** require script route cache bypass without conflicting cache lifetime, real proxy HIT/invalidation and revoked/old URL denial evidence. Preserve hover compatibility for stored templates, private script storage, fail-closed settings and Owner-approved repair safeguards. No WEX repository changes or business data mutations are authorised by this hold.

## Current state (October 2026)

- Extracted from CompuZign and renamed to QSD: Service and Category Stations, Platform Identifier Station (`QSDS`/`QSDC`), lifecycle engine, drawer kit and notifications, Station Manager, Admin Station at `/station/`, QSD Shell theme.
- Verified on a real WordPress (local) and on staging2: login gate, create → Overview Save → children → Publish → Disable/Enable → Archive/Trash, restore and permanent delete through the API.
- Phase 6 lifecycle completion and the Settings foundation are accepted on `main`. Security Phase 2's connection-owned credential guard (`cee882c`) is integrated to `main`; its live WordPress/Rezdy runtime validation remains explicitly deferred (see below), never claimed as passed.
- Account Station (singleton Account → Settings → Tools → Profile/Brand, Phases A–E) is merged into `main` and deployed to `staging`/staging2 — see "Account Station" below. A staging-only persistence defect (Brand Save 503) and a drawer-composition defect found after deployment are both fixed on `main`; live Rezdy/WordPress authenticated runtime validation remains deferred.
- `npm test` and CI pass. Pushing `staging` deploys to staging2 only.

## Decisions (do not undo without the owner)

- **WordPress is runtime and storage only.** The QSD Admin Station remains at `/station/`; the separately hosted WEX Studio is at `/studio/`; the public website is a separate front end that reads the API.
- **Entities are private to WordPress** (`public: false`, no `/wp/v2`, archives, search or sitemaps). Public reads will go through `qsd/v1` routes that return `active` records and settled content only — never drafts.
- **Platform IDs are the public key.** Prefixes are permanent once records exist; new Stations add their own `QSD…` prefix.
- **npm stays on developer machines and CI.** The server receives built files only; `dist/` is not committed.
- **"Service" stays the internal name** (`qsd_service`, `/admin/services`, `QSDS`) for courses, dives, snorkelling and trips. Admin labels (e.g. "Experiences") are a later cosmetic change. Retail gear will be its own **Product** Station; public URL wording is decided by the front end, not by these internal names.
- **The platform never creates accounts.** Business users get the `qsd_platform_manager` role in WordPress.
- **Staging safety.** The deploy refuses any `STAGING_WP_PATH` other than `/home/customer/www/staging2.qldscubadive.com.au/public_html`, and writes only `wp-content/plugins/qsd-platform/` and `wp-content/themes/qsd-shell/`. The SSH account can reach the live site too — never add a deploy target, command, or `--delete` scope outside those two folders without the owner's explicit approval. There is no production deploy yet.

## Phase 6 — lifecycle completion (done)

1. **Bin surface — done (Phase 6.1, accepted).** Service Home's `Bin` lane (`service-station/presentation/ServiceBinLane.tsx`, `surface/serviceHomeBin.ts`) lists archived and trashed Services and Categories — name, Platform ID, Archived/Trash pill, one split action (Restore first; Move to Trash on archived rows; Permanently delete), and an All / Archived / Trash filter — through the existing restore/trash/delete endpoints, with `useInlineConfirm` for destructive actions. Owner decision: permanent delete is legal from either Bin state (`StationLifecycle::canDelete`).
2. **Reachable Categories — done (Phase 6.2, accepted).** Service Home's Connections lane lists every live Category with an All / Connected / Unassigned filter (default All) over the already-loaded rows; View opens the existing Category drawer by native id.
3. **Server-side transitions — done (Phase 6.3, accepted).** Both `/status` routes resolve targets through `StationLifecycle::statusRouteTransition` (the permissive `applyStatus` is removed): `active` = Publish and needs a complete, settled Overview; `archived`/`trashed` follow archive/trash; a direct `disabled` and illegal sources get a 422 that writes nothing; Service's legacy `is_active` follows the same rules.
4. **Atomic Publish — done (Phase 6.4, accepted) as stop-on-settle-failure.** `publishService` and `publishCategory` stop when settle fails: no activation request, no success, record unchanged (`regression:publish-activation-guard`). No new server `publish` route was added; the two-request gap stays in the lifecycle Code Map's *Known gaps*.
5. **Trash confirmation — done (Phase 6.5, accepted).** A saved Service's drawer Move to Trash opens a confirmation in `ServiceDrawerDialogs` (lifecycle contract §11); Cancel sends nothing, Confirm trashes once, failure keeps the dialog open. The local `new` discard is unchanged.
6. **Regression closeout — done (Phase 6.6, accepted).** `regression:drawer-trash-confirm` covers Service and Category drawer Trash confirmation; `drawer-module-entry` pins the dialog wiring; Bin, reachable-Category, Publish-guard, and PHP transition tests remain in `npm test`.

## Account Station (merged to main, deployed to staging)

Owner-authorised port/adapt from `CodeByNath/compuzign-platform` (reference only, read-only; nothing from it was copied verbatim — see [Account Station](code-map/account-station.md) for the exact mechanism). Phases A–E plus two Reviewer-ordered correction rounds are accepted and merged to `main`; the topic branch was retired after merge. Deployed to `staging`/staging2, where the Owner found and reported two defects, both fixed on `main` (not yet re-deployed as part of this fix):

- **Brand Save 503.** `AccountRepository::commit()` treated a 0-affected-rows `UPDATE` as always meaning a lost race. Real MySQL also reports 0 affected rows when the `UPDATE`'s `SET` value exactly matches the row's current bytes — WordPress's `$wpdb` never requests `CLIENT_FOUND_ROWS` — so a repeat or idempotent Brand Save burned the full retry budget and failed closed with a 503 even though nothing was wrong. Fixed with an identical-bytes short-circuit before the write is attempted; `tests/support-account-repository.php`'s double now reproduces the real affected-rows quirk, and a new `tests/account-station.php` scenario proves the failure without the fix and the fix against it.
- **Drawer composition divergence.** The Account drawer (`AccountDrawerHost.tsx`) had been implemented as a simplified direct `ReadBlock`/`InlineEditorShell` composition rather than the platform's established `EntityDrawer`/Station Manager kit, producing visibly wrong status/notification behaviour on staging. Restored to the same composition shape Service and Category use — `entity-drawers/account/` (controller, footer, dialogs), `entity-drawers/schema/{entities,bindings}/account.*`, `entity-drawers/editors/AccountBrandEditor.tsx` — including a Publish-confirm dialog the simplified version never had. Permanent singleton behaviour (no Archive/Trash/Restore/Delete) is unchanged; `regression:account-mounted` re-verifies Save/Publish/Disable/Enable and the absent travel actions through the real rendered DOM.

- **Phase A — foundation.** Four permanent Platform ID prefixes (`QSDA`/`QSDAS`/`QSDAST`/`QSDASTP`) added to `PlatformIdentifierPolicy`. `AccountRepository` (one options-row aggregate, `$wpdb` compare-and-swap commit loop) and `AccountIdentity` (idempotent, resumable bootstrap of the four singleton nodes through the existing `PlatformIdentifierStation::ensure()`) are new; no parallel identity mechanism.
- **Phase B — Brand lifecycle.** `AccountBrand` computes Publish/Disable by calling the shared `StationLifecycle` engine directly (`statusRouteTransition`, `isLive` — the same calls Service's `/status` route makes), restricted to the `active`/`disabled` subset of its vocabulary. `AccountMedia` is content-hash-addressed logo/favicon storage, not the WordPress Media Library.
- **Phase C — frontend/Admin integration.** `resources/ts/account-station/` registers with Station Manager exactly as Service does; the Home card is one `ReadBlock` (singleton, not a catalogue); the drawer mounts the shared `EntityDrawer`/Station Manager kit (see the post-deployment drawer-composition fix above); the footer is `EntityActionFooter` directly (Disable/Enable, Publish) — not `CanonicalEntityFooter`, whose non-bin branch always places Archive/Trash in its overflow with no suppression option.
- **Phase D — Settings relocation (corrected).** Tools (Rezdy importer) and Security (API Keys) are reachable from Account **only** (`settings-station/register.ts`'s `stationIds: ['account']`) — the actual relocation; Services' own Settings tab presents General only. Service fields stays Services-only. The Settings/Security backend, credential broker, keyring, rotation and `qsd/v1` routes are completely untouched — only the `stationIds` array moved.
- **Phase E — validation and handover, plus Reviewer correction.** Docs/roadmap updated; full `npm test` green. A Reviewer audit of the pushed branch found Phase B's lifecycle calls and Phase D's "additive" reading did not match the batch's intent, and ordered bounded corrections: AccountBrand now delegates to `StationLifecycle` (above) instead of reimplementing its guards inline, Phase D became the real relocation (above), and two new mounted-DOM regressions were added — `regression:account-mounted` (Home card + drawer, Save/Publish/Disable/Enable, and proof that no Archive/Trash control is reachable in the rendered footer on any status) and `regression:account-settings` (the detailed Tools/Security behavioural suite, re-mounted through Account instead of Services).

**Open exception, not yet decided:** whether Account's omission of Archive/Trash/Restore/Delete should instead become full travel-table conformance for a true singleton is a proposed deviation awaiting an explicit Reviewer/Owner decision — not a self-granted exemption. `npm run contract:account-registration` enforces the current (no-travel-actions) state at the source level either way.

**Not done:** the live WordPress/Rezdy credential-guard validation deferred under Security Phase 2 (above) is expected to run through the Account Settings UI once it exists on staging2; it has not run yet and must never be described as passed until it has.

## Settings presentation model (current)

```text
Services Station              Account Station
├─ Details                    └─ Settings
├─ Connections                   ├─ Tools (Rezdy importer, future tools)
└─ Settings                      └─ Security (API keys, credentials,
   └─ General                       encryption, broker, rotation, audit)
      └─ Service fields
```

`Settings` is a tab pattern inside a Station, not a separate Station. Other Stations may surface `General`, `Tools`, and/or `Security` where relevant — the pattern is reusable, not fixed to these two. Shared data is owned once by the platform authority; screen placement never creates duplicate persistence or transfers domain authority.

The current standalone Settings navigation/deck is an accepted foundation implementation but is now a **transitional presentation**. The backend Settings module remains the configuration/security authority while presentation is migrated into the Services Station Settings tab.

### Security Phase 2A — real runtime/API validation

Complete the accepted Security backend against a real non-production WordPress runtime while preserving the existing platform boundary:

- all browser-facing operations remain behind `qsd/v1`; the database is storage/validation infrastructure, not a new query API;
- authenticated WordPress user and caller/component authority are derived server-side;
- provider credentials are encrypted at rest and never projected back to the client;
- request keys are short-lived, bound, hash-only at rest, atomically single-use, replay/expiry/binding safe;
- permissions, safe audit output, fail-closed behavior and key rotation/re-seal are validated on the real runtime;
- one controlled read-only provider authentication/connection check may be used only for Phase 2 evidence.

Do not begin importer/product mapping here.

**Credential flow (Owner direction, 2026-10-06).** An authorised administrator manages provider API keys (Rezdy, Stripe, …) entirely through `Services → Settings → Security → API Keys`. They are never readable back. QSD owns the secure-storage machinery: a QSD-generated data key, sealed under a wrapping key derived from the site's existing WordPress secret keys, and admin-run rotation. Normal use needs no server-file edit, shell access, hosting setup or database work. This supersedes the earlier operator-provisioned master-key model. See the [Credential broker contract](architecture/credential-broker-contract.md#key-ownership).

**Status: built and deployed to staging2 (`81f749d`); runtime evidence is collected through API Keys.**
- The broker refuses any caller not on the server-side allow-list.
- Rezdy declares one read-only `connection.verify` scope (`RezdyConnectionCheck`), bound to the Rezdy staging API.
- An administrator-only `POST qsd/v1/admin/settings/security/broker-validation` route runs one server-side validation on the real install, started from **Test connection** in API Keys. It covers storage, rotation readiness, the request-key lifecycle and audit, and makes the single provider call.
- See the [Credential broker contract](architecture/credential-broker-contract.md).

**Runtime/deployment:** use the existing QSD staging2 WordPress at `staging2.qldscubadive.com.au` and its `/station/` Admin Station. Do not create a second local WordPress/database stack for this phase. When real runtime/browser evidence is required, an exact reviewed candidate may be promoted to `staging` and deployed by the existing GitHub Actions workflow to the guarded staging2 WordPress path. Do not alter the deployment workflow/path/scope. Production remains prohibited.

### Security Phase 2B — Services Station Settings placement

**Status: built with 2C; placement accepted by the Owner (2026-10-06).**
- `Services → Settings` presents `General | Tools | Security` through a Station Manager station-settings registry. Each panel's owner registers it, and the shared `StationSettings` presentation renders it.
- General holds Service's creation launchers and the Settings-owned Service fields; Tools holds the Rezdy importer slot; Security holds API Keys.
- The standalone Settings navigation, destination and deck are retired; the backend and `qsd/v1` routes are unchanged.

Migrate the configuration presentation into:

`Services Station → Settings → General | Tools | Security`

Requirements:

- do not create a second Settings Station, settings store, security broker, notification system or API family;
- `Services → Connections` remains Service-domain relationships and must not be repurposed for provider credentials;
- `Tools` is the home for operational tools/importers;
- `Security` is the home for API keys and credential/security controls;
- preserve existing Settings backend ownership and `qsd/v1` routes unless a narrowly reviewed route change is required;
- remove/retire the standalone Settings presentation only when its replacement has parity.

### Security Phase 2C — Security → API Keys UI

**Status: built; placement accepted by the Owner (2026-10-06), credential flow corrected as below.** `SecurityApiKeysPanel` covers the list below, plus Test connection, which runs the 2A validation route.

Build the administrator-facing Security surface in the Station shell.

The API Keys area must provide safe provider credential management without ever reading a secret back into the browser:

- provider identity/name and environment;
- configured / not configured state;
- secure-storage available/unavailable state, in plain words and with no setup steps;
- administrator permission state;
- write-only add/replace credential flow;
- explicit clear/disconnect flow with confirmation;
- safe success/failure notifications;
- no plaintext secret, request key, request-key hash, encryption key or key fingerprint in browser state, REST payloads, audit display or logs;
- ordinary `manage_qsd` users may see only safe state; secret mutation remains administrator-authorised.

Rezdy belongs under `Tools` when importer work begins; its API credential belongs under `Settings → Security → API Keys`.

### OWNER UI GATE — mandatory stop

As soon as `Services Station → Settings → Security → API Keys` is browser-ready:

1. stop implementation;
2. set the active coordination file to `BLOCKED — OWNER UI REVIEW REQUIRED`;
3. notify the Owner that the Security UI is ready for visual/interaction review;
4. provide the exact candidate SHA and the browser/runtime surface used;
5. do **not** advance by a normal `run the cycle`, `continue the work`, or equivalent instruction.

Work may continue past this gate only after the Owner explicitly accepts the UI or gives corrections. Reviewer/Builder automation must not infer acceptance from another cycle request.

**Passed 2026-10-06:** the Owner accepted the Security/API Keys placement and corrected the credential flow (above).

### Security Phase 2D — QSD-owned rotation/re-seal

Rotation is a normal QSD operation, run by an administrator from **Rotate encryption key** in API Keys (`POST qsd/v1/admin/settings/security/rotation`). It replaces the QSD data key; no key material is entered, shown or sent. This supersedes the earlier shell-only `wp qsd credentials reseal` model by Owner direction (2026-10-06).

Backend guarantees remain mandatory:

- key material stays out of the database in usable form: the data key is stored only sealed under a wrapping key that is never stored;
- every credential is planned/readable before any write;
- re-seal uses a fresh nonce and preserves provider/field binding;
- unreadable/malformed credentials fail the whole operation without partial writes;
- the old generation is retired only after every secret is re-sealed and stored;
- output/audit exposes slot/count/status metadata only, never secret material.

### Security Phase 2E — closeout and reusable Settings contract

After runtime validation, UI acceptance and rotation closeout:

- update the Settings/Security Code Map to the landed presentation and backend reality;
- update the credential-broker contract if an accepted implementation boundary changed;
- formalise the reusable Station `Settings → General | Tools | Security` presentation rule without duplicating persistence;
- remove stale `Settings Station` / `Connections/Security` presentation wording where the implementation no longer uses it;
- run `npm test` and `npm run docs:check`;
- Reviewer accepts Phase 2 before any Phase 3 Service Manager work starts.

### Phase 3 — Tools and Service Manager

Only after Security Phase 2 is accepted:

- audit the Owner's pre-built Rezdy importer before designing the QSD importer;
- build the Rezdy importer under `Services Station → Settings → Tools`;
- keep provider credentials in Security; Tools request controlled broker authority and never own/read long-lived credentials;
- continue Service Meta / Service Elements / Service Options only after the existing Element-definition identity gate is resolved.

## Studio host

The `/studio/` host and the staging release consumer (Phases 1–1L) are deployed to `staging` and accepted. Phase 2, website storage, is **accepted on staging** at `a1d3ea1d2d9358f8e2915f0f1c6920e8c2b4f673` (27 December 2026; CI/staging run 52034204997). The Owner authorised its integration into `main` on 31 December 2026, with the later packages below. Remaining live picture and Foundation-colour mutations are deferred to genuine Owner use.

- Templates and Foundation colours: `StudioRecordController` + `StudioRecordStore`, one `qsd_studio_*` options row per record, separate saved and published copies.
- Template pictures: `StudioMediaController`, `uploads/qsd-studio/`. They are public by URL, including those used only in drafts, and need an https upload address.
- Limits: 256 KiB a record, 4 MiB of live templates, 200 live templates. Each staging deploy prints command-line memory, database, lock and picture-directory facts (`StudioStorageDiagnostic`). The web server's own memory limit is still unknown, so the template list checks its own request's memory and returns an error when it will not fit (`StudioMemoryGuard`, accepted and deployed on staging).
- Recovery: one step. The copy last replaced is kept in a `qsd_studio_prev:` row, written in the same transaction. An administrator restores it in the database; there is no screen for it.
- Picture library thumbnails show at natural size until WEX supplies a presentation for them.
- WEX connection: `app/modules/studio-host/js/studio-host-adapters.js`.
- Checked: CI, and a local WordPress 7.2 with MariaDB. On staging, signed-out and bad-nonce requests are refused, and the Reviewer created, published, reloaded and reopened a Header in a signed-in browser. The Builder subsequently reported signed-in read-only confirmation of the Account logo and the persisted Header. Real colour writes and picture uploads remain unverified.
- Not in this phase: page routing, menus, forms, live service data.

### Website delivery (Owner direction, 27 December 2026)

Contract: [WEX ADR 0051 for QSD](https://github.com/CodeByNath/WEXdesigns/blob/a95bad394ea45fd39295036996e662721f711784/docs/integration/qsd-website-delivery.md). Code Map: [Website Delivery](code-map/website-delivery.md).

- **Built (sections 1–5):** a Publish that carries a website version, its check and writer, QSD's own copy of a release's CSS and fonts, and `/website-test/` with a `header` slot, off by default. Staging only.
- **Release:** WEX released the Studio that sends versions (pointer 518, source `a95bad394ea45fd39295036996e662721f711784`). QSD copied its website files; all 2 style sheets and 72 fonts served from staging match the release's manifest (27 December 2026).
- **Connected:** both adapters offer `website()` while the website and the Studio use the same release.
- **The Header's identity:** without Display Conditions the slot shows template `header`, which the Studio's own Header editor saves. `header-el-244ag2iciu4ufga7` ("QSD Audit Header 2026-12-27") is an added header. It stays as it is and is not shown; no id is changed and the contract stands.
- **Not decided or built:** connecting any theme but `qsd-shell`, production, and values that change by visitor or date.

### Display Conditions and menus (Owner package, 28 December 2026)

Contracts pinned at WEX `2c34f75a65bcffcd5b268443a19bb5bc16b638ed` (pointer 525). Code Map: [Display Conditions](code-map/display-conditions.md).

- **Built, for staging:** conditions stored beside their template and deleted with it, the template overview, the website's places and their search (Services by Platform ID), the choice of a Header and a Footer by exactness, a `footer` slot on `/website-test/`, and a setting for the page the test page stands for.
- **Menus:** the closed check has WEX's four menu elements and pairs each button with its panel. The Studio may publish menus while the website draws with a release from pointer 524 on.
- **Done since:** the Owner published the menu Header, and it shows on staging's own pages (next section).
- **Open question for WEX, for the Owner to pass on:** section 3 of the contract puts a direct sort before `-child` and `-any-child` when each has a chosen item, then says "the same without an `item`". It does not say whether that order holds there too, nor how `-child` and `-any-child` compare. ADR 0053, rule 8, has no such order. QSD keeps them equal, the one saved last first, until WEX answers. No template of the Owner's is affected today.
- **To raise with WEX:** `website.json` does not say whether a release draws menus, so QSD goes by the pointer's sequence; a rollback, under a higher number, to an old release this site never used would be misjudged.
- **Service ownership verified (28 December 2026):** the Service adapter only reads; see [Project History 001](project-history/001-studio-display-conditions-and-menus.md).
- **Known:** the bare test page has the browser's own 8 px margin around it, as neither WEX's CSS nor QSD sets one.

### The Header on the website's own pages (Owner package, 31 December 2026)

Code Map: [Website Delivery](code-map/website-delivery.md#the-websites-own-pages).

- **Built, for staging:** every page the theme draws shows the published Header whose Display Conditions fit it best, by the same matching as the test page. No template, page or rule is named in code. Pages that nothing fits, and any failure, stay as they were.
- **Template `header` without conditions** still shows on `/website-test/` only. It needs a rule in the Studio, such as Entire Site, to reach other pages.
- **Connected theme only:** `qsd-shell` names the file and the place for the Header. Any other theme gets neither HTML nor CSS, so no second header can appear.
- **Switch:** the existing Header switch covers the test page and the website's own pages together. It was already on, so the deployment of 31 December 2026 put the Header on staging's pages at once. Off takes it from both and changes no record.
- **Cache:** every change that can alter a page clears the whole site through SiteGround's plugin, called without an address as it documents. Not proven on a running cache: the staging reports up to 27 December found no such plugin active.
- **Hover text (31 December 2026):** Save and Publish accept a text's optional `hover` words (WEX ADR 0061), which QSD had refused since WEX's Studio began to send them. Once a template with them is stored, QSD must not go back to a release before this one: that release would answer 500 for the template, though the stored record would stay intact.
- **Not built:** the Footer on the website's own pages, and adapters for other themes.
- **Still open:** the precedence question for WEX above; the order is unchanged.

### Connections and the moving Header (Owner package, 31 December 2026)

Code Map: [Studio Connections](code-map/studio-connections.md). Authority: [Architecture Standards §9](architecture/platform-architecture-standards-v1.md#9-wex-integration-boundary-owner-approved-28-december-2026).

- **Built, for staging:** an administrator approves once, in the Studio, what a WEX release may do on this website. The first is WEX's script for a Header that stays on screen, shrinks, moves down or hides, and for a full screen menu. Later design changes and compatible releases need neither QSD code nor a new approval.
- **Until it is approved** such a Header can be saved but not published, as before. Everything else is unchanged.
- **The script** is checked like the rest of the release and copied when a manager opens the Studio.
- **Corrected after review (1 January 2027):** the script is kept in the database and no longer in the public uploads directory, where its file address answered without an approval; copies there are removed with the first request. It is sent `private, no-store`. A release without a script is refused while a stored template needs one, also when the script in use is damaged. The dialog now says that it is a trusted script and not shut off from the page; because that text changed (`terms` 2), an approval given before is asked for again.
- **To stop it:** Connections, *Stop using it*. The Header then stands still; no record changes. A QSD from before this ignores the approval and shows the Header standing still too.
- **Seen in a local WordPress 7.2 with WEX release 537:** the Studio's own Publish refused, approved in the open editor, then accepted; every movement and menu in Chrome at three widths. Not run: Safari, Firefox, a real phone.
- **For WEX, for the Owner to pass on:** the Studio's notice "Saved, but not published" stays after a later Publish succeeds, until it is closed.
- **Since WEX release 539** the Studio has its own screen for this, and QSD's dialog and button are only there for an earlier release (next section). That also ends the button under the Studio, which made its page 22 pixels taller.

### Website settings and the Studio's own Connections (Owner package, 1 January 2027)

Code Maps: [Website Settings](code-map/website-settings.md), [Studio Connections](code-map/studio-connections.md#asking). Contracts: WEX ADR 0064 and 0065.

- **Built, for staging:** in Account, Settings an administrator switches WordPress's toolbar, the theme's own page title and the Studio's way to WordPress. All three are on, as today, until the Owner changes them; no update does.
- **Connections** are shown by the Studio itself from release 539 on. What was decided, the terms and the offers are unchanged, so nobody is asked again because of this.
- **Going back:** a QSD from before this ignores the settings, so the toolbar and the title return; the stored row stays.
- **Damaged stored settings** change no page and are not overwritten, so the Studio cannot repair them: the `qsd_website_settings` row has to be removed by hand.
- **Seen in a local WordPress 7.2 with the real releases 538, 539 and 540** in Chrome. Not run: Safari, Firefox, a real phone.

### Foundation profile version 2 (QSD Builder, 27 December 2026)

**Status:** accepted and on `staging` at `66a7fb01d1ba5da8b569e1bafb4786555f4537ca` (run 52041800282). QSD accepts versions 1 and 2 and checks only the shape of `settings`. Version 1 over a stored version 2 is refused with status 409, separately for the saved and published copies, and changes nothing. The limit stays 256 KiB a record. Once a version 2 record is stored, QSD must not go back to a release before this one: that release would answer 500 for the profile, though the stored record would stay intact. Tests: `tests/studio-foundation-profile.php`, with WEX's shared fixtures copied unchanged. The assignment follows.

The Owner's direction is to establish the website-build pipeline first, then use direct WEX instructions without routine cross-repository review loops. QSD owns storage and host delivery; WEX owns design registration, controls and CSS. The one-time QSD compatibility work is next. The accepted WEX contract is pinned to `efed38b233b921d55fe2aa3bdbc3a316678b282e`:

- [ADR 0050](https://github.com/CodeByNath/WEXdesigns/blob/efed38b233b921d55fe2aa3bdbc3a316678b282e/docs/decisions/0050-wex-foundation-settings-contract.md)
- [QSD integration contract](https://github.com/CodeByNath/WEXdesigns/blob/efed38b233b921d55fe2aa3bdbc3a316678b282e/docs/integration/qsd-foundation-profile-v2.md)
- [Shared fixtures: 27 record and 6 write cases](https://github.com/CodeByNath/WEXdesigns/blob/efed38b233b921d55fe2aa3bdbc3a316678b282e/docs/integration/foundation-profile-fixtures.json)

WEX reports Phase 1B built on `foundation-settings` at `7cad8bf417e082cb06279ecb2a3e24ccc46decdc` but not released. This is an external dependency report, not QSD runtime evidence.

**Builder assignment:** reuse the existing QSD topic `wex-studio-staging-package` based on the accepted staging source. Read the active coordination file on `Project-work-instructions`, the Studio Host Code Map, architecture skill, relevant PHP/adapter source and tests. Extend the existing Foundation validator/store/controller only as necessary. Accept strict version 1 and version 2 shapes, retain existing colours/custom swatches, validate bounded target/scope/property/code structure, preserve unknown well-formed registered-in-future settings, and reject malformed inputs. WEX alone validates registered styling choices. Do not hardcode current WEX properties or introduce a generic API, new table, identity family or storage mechanism.

Refuse a version 1 write over version 2 in the same saved or published slot, **inside the existing per-site lock and compare-and-swap transaction**, before changing recovery or stored bytes. Preserve the original JSON bytes in storage, object shape and values in REST readback, existing 256 KiB limit, site scope, capability and nonce checks, revisions, recovery, and independent saved/published copies. No silent downgrade, no automatic migration and no changes to template/media/Station behaviour. Follow ADR 0050's explicit rollback constraints.

**Evidence and completion:** run all 33 shared cases (both slots for write cases), tests for exact stored bytes, decoded readback including empty objects, v1 compatibility, no side effects on downgrade refusal, concurrent/serialized writes, byte limit and auth/site isolation; use isolated test data, never replace or reset the real staging singleton for a test. Run `npm test` and `npm run docs:check`. Record exact candidate SHA, results, refusal status and limitations; update the Studio Host Code Map and this roadmap as appropriate. Complete one bounded package; no intermediate routine review gates. Submit for exact-candidate staging promotion under existing QSD deployment safeguards; do not deploy to production, merge to main or widen deployment scope. Report staging deployment and runtime facts separately. Real staging writes remain deferred to genuine Owner use unless explicitly authorised.

**Release dependency:** WEX must not release a v2 writer until QSD compatibility is proven and the ADR 0050 read-compatible rollback release is available. After compatibility, WEX can release the Foundation editors/CSS kit; public website delivery/real Header proof is a separate subsequent host contract, not part of this task.

### Phase 1 record (historical snapshot; superseded by the Studio host status above)

Separate `/studio/` host route for the independently built WEX Admin Dashboard, coexisting with `/station/` without changing it. Backend-only; no WEX bundle, UI, or business data is part of this phase.

- `src/Modules/StudioHost/StudioHostModule.php` — its own rewrite rule/query var/document, gated on the same `PlatformAccess::CAP` capability `/station/` uses; a visitor who needs to sign in is pointed at `/station/`'s real sign-in rather than a duplicated login form.
- `src/Modules/StudioHost/StudioAssetGateway.php` — enqueues a WEX-supplied `studio-assets/manifest.json` bundle only on `/studio/` for an authorized caller; the host works standalone with nothing enqueued until WEX supplies one.
- `src/Modules/StudioHost/StudioStorage.php` + `Http/StudioStorageController.php` — the host-private writable identity-space root, requiring an administrator-confirmed `QSD_STUDIO_PRIVATE_ROOT` constant rather than any inferred path position; initialized only by an explicit `POST /qsd/v1/studio/storage/init` action, never automatically; one bounded identity-blob read/write resource, not a generic business-data API.
- Not done: no WEX bundle exists yet; not deployed to `staging`/staging2; no browser/runtime verification; live WEX-side integration is a later, separately released phase.

## Website construction — Owner-approved final direction (28 December 2026)

Authority: [QSD integration boundary](architecture/platform-architecture-standards-v1.md#9-wex-integration-boundary-owner-approved-28-december-2026); [WEX ADR 0052](https://github.com/CodeByNath/WEXdesigns/blob/main/docs/decisions/0052-wex-template-kits.md). QSD is the first adopter of WEX; QSD remains the business-domain authority. The core sequence is Header → Footer → Sections → 404 → Search/Archives → Single template → managed WordPress Pages → complete scuba kit → second business and kit library. Individual templates arrive as drafts first. Footer is independent of QSD Header work; plan the typed data contract during steps 2–4. Existing Services, forms, storage, IDs and lifecycle are locked.

**Verified Git state at audit:** main before this documentation change `c0fd5032` includes the earlier Studio host integration; staging/topic `99b1eafcbc81b8ac4bce9aa80c70b57a5e9b4ade` implements separate saved/published records, version validation and one fixed Header on `/website-test/`; [CI/deploy 52078488541](https://github.com/CodeByNath/qldscubadive/actions/runs/52078488541) succeeded. Not integrated to main; not production. WEX released the new Header in pointer 525, source release publication `2c34f75a65bcffcd5b268443a19bb5bc16b638ed`; remote WEX brief was verified. WEX reports earlier simple Header proof at pointer 520; the new menu-bearing Header, Foundation mutations, rollback and full parity are not independently re-proven in this audit. Whole Foundation sending is reported local to WEX and awaits authorised release.

**State, 31 December 2026:** Display Conditions, menus and the Header on the website's own pages are on staging, accepted by the Reviewer with safeguards at `758b1870399152651155dc35e5a1e97bb2085d08`, and integrated into `main` on the Owner's authorisation. They are not in production. Before production, cache clearing must be proven on a staging page that is really cached. First shown on real pages at `7bae964d2c95dba292ce430f4275b4a3352825d9` ([CI/deploy 52880032700](https://github.com/CodeByNath/qldscubadive/actions/runs/52880032700)); the Reviewer then required the cache and theme safeguards above. The evidence and what is still unproven are in the [active work file](https://github.com/CodeByNath/qldscubadive/blob/Project-work-instructions/project-work/wex-website-delivery.md); the earlier package is in the [prior coordination file](https://github.com/CodeByNath/qldscubadive/blob/a12ac4170abaa86dfd21e04e057ff7583a341de8/project-work/wex-website-delivery.md).

**Owner direction for that package (31 December; built and accepted on staging with safeguards):** complete the existing one-time website-side Display Conditions connection on staging. Use the current topic; reuse the existing condition matcher, published record/artifact validation, writer, release CSS/fonts and content adapters. Resolve actual public request context, select by existing rules, and replace the existing Header only when a matching eligible published artifact renders successfully; otherwise retain the existing Header. No hardcoded template IDs, pages or rules. Keep Header delivery reversible and the test route intact, invalidate affected public caches, and protect admin/API/private routes and domain eligibility. Design the connection so Footer and later template slots can use it without reimplementing matching; do not build later steps now. After initial adapter integration, the Owner must be able to set/reassign rules and publish from WEX Studio without site-side coding. **WEX work proceeds independently:** no WEX repository writes, new WEX release dependency, API/schema changes, release-pointer changes, design changes, new plugin or parallel system. Preserve all Owner records and QSD business functionality. No production or wider deployment. Review exact candidate, full validation and signed-out actual-page evidence; remaining runtime acceptance is carried forward. The [active QSD work file](https://github.com/CodeByNath/qldscubadive/blob/Project-work-instructions/project-work/wex-website-delivery.md) coordinates the package; reconcile the updated main handover with the topic's detailed history.

**Later safeguards:** step 5 defines one typed record/collection binding contract and public eligibility; step 7 implements managed native Page lifecycle under QSD, not a second generic lifecycle or Service rewrite. Before selling, generic runtime must be separable, stale editor updates rejected by revisions, compatibility/rollback protected, installation IDs and commercial/privacy decisions agreed. Do not build later steps or change the sequence without Owner approval.

## Later — scuba domain

- **New Stations** per [the AI index](ai-index.md#adding-a-station): e.g. Courses/Trips schedule, Dive Sites, Equipment, Staff. Each gets a prefix, a Code Map, and conformance with the lifecycle contract.
- **Public read API** by Platform ID for the front end, `active` + settled only.
- **Production deploy** — a separate, manually approved workflow with its own guard; not before staging sign-off.

## Working environment

- Clone `CodeByNath/qldscubadive`, then in `wp-content/plugins/qsd-platform/`: `npm ci`, `npm test`. Needs Node 20+ and a PHP 8 CLI.
- Browser checks: staging2 `/station/` with a Platform Manager test user, or a local WordPress with this repo's plugin and theme symlinked into `wp-content`.
- Deploy to staging: push to `staging` (e.g. `git push origin main:staging`). Watch the run in the repo's Actions tab.
