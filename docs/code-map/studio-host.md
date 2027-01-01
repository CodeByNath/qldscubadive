# Studio Host

Studio Host is the QSD backend for the independently built WEX Admin Dashboard at `/studio/`, alongside `/station/`. It owns no WEX markup, presentation or identity semantics.

Backend root: `wp-content/plugins/qsd-platform/src/Modules/StudioHost/`

## Ownership

- `StudioHostModule.php` — the `/studio/` rewrite rule (query-var fallback `?qsd_studio=1`), document template, noindex/no-toolbar marking, and access gate, reusing `Core\PlatformAccess::CAP`. A signed-out/uncapable visitor sees a bare access-denied state linking to `AdminStationModule::url()` (public URL only).
- `StudioReleaseLock.php` — the QSD-owned pin (release id, manifest URL, expected SHA-384 digest, `contract`) for one approved, immutable WEX release, committed from a reviewed WEX closeout record. With no explicit pin (production), the constructor resolves it once through `StudioStagingPointer`, falling back to `staticFallback()` whenever that collaborator has nothing newer. `verifiedRelease()` delegates to `StudioManifestVerifier::verify()`, cached only after full verification; switching the pin is never an asset copy — `tests/studio-release-lock.php`.
- `StudioManifestVerifier.php` — the fetch-and-verify routine shared by `StudioReleaseLock`/`StudioStagingPointer`: https/host check, non-200/network, digest mismatch, unexpected `contract`/`releaseId`, malformed/missing `files` inventory, or a missing `entry`/`styles` path all fail closed to `null`.
- `StudioStagingPointer.php` — the allowlisted fetch of WEX's `staging-pointer.json`, consulted only when the staging gate is active (elsewhere a no-op): `wp_get_environment_type() === 'staging'` OR a CI-written deployment-proof marker (below) — never a browser URL/Host header. Validates the exact key set, `schema`/`contract`, an integer `sequence`, an allowlisted `change`, a naming-shape `releaseId`, a *derived* `manifestPath`, a well-formed `manifestDigest`, and — per WEX ADR 0025 — a `previous` that is `null` only at `sequence` 1, otherwise an object of `sequence`/`releaseId`/`manifestDigest`. A strictly higher sequence is adopted once its manifest passes `StudioManifestVerifier` (Phase 1L: `previous` no longer chains to stored, so a skipped sequence still catches up); a lower or conflicting-equal sequence is rejected. The durable record is re-validated on every read, including a derived `manifestUrl`. A higher sequence may still roll back to an earlier release. Every call re-fetches (Owner directive). `describeGate()`/`storedSequence()`/`inspectStoredState()` expose this state for diagnostics only — `tests/studio-staging-pointer.php`.
- `StudioStagingDiagnostic.php` — one non-secret report (environment type, deployment-proof status, gate state, stored sequence, release id, manifest-verified, fallback reason), run over SSH via `app/cli/studio-staging-diagnostic.php` by `deploy-staging` — real-server proof, no browser/wp-admin; `app/cli/studio-staging-pointer-state.php` is its read-only sibling — `tests/studio-staging-diagnostic.php`.
- `StudioStorageDiagnostic.php` — that script's `storage` facts — `tests/studio-storage-diagnostic.php`.
- `StudioAssetGateway.php` — enqueues only what `StudioReleaseLock` verified, only on `/studio/` for a signed-in platform manager, adding `integrity`/`crossorigin="anonymous"` to each tag. Never copies the WEX bundle; enqueues nothing until a release is verified. Writes `window.QSDStudioConfig` and `globalThis.wexStudioHostOptions` (`profile.logo` → `imageUrl`, via `AccountRepository`/`AccountMedia`; `null` when unpublished).
- `StudioStorage.php` — the host-private writable root for WEX's identity storage. Never inferred from `ABSPATH`; requires an explicit `QSD_STUDIO_PRIVATE_ROOT` constant confirmed outside the document root — `root()` returns `''` and every operation fails closed until defined. `.htaccess`/`index.php` are defence in depth. Holds one size-capped, JSON-validated `identity.json` blob.
- `Http/StudioStorageController.php` — init status/action, readback/write of the one identity blob, every route gated on `PlatformAccess::CAP`.
- `app/modules/studio-host/templates/` — `studio-document.php` (theme-independent), `access-denied.php` (bare), `studio-mount.php` (mount div). No Admin Station templates.
- `StudioRecordValidator.php`, `StudioRecordStore.php`, `StudioMemoryGuard.php`, `Http/StudioRecordController.php` — templates and Foundation profiles (v1, v2) as exact JSON, one options row each; bounded writes and list — `tests/studio-records.php`, `tests/studio-hover-text.php`, `tests/studio-foundation-profile.php`.
- `Connections/`, `Http/StudioConnectionController.php` — [Studio Connections](studio-connections.md).
- `Http/StudioMediaController.php` — pictures in `uploads/qsd-studio/` — `tests/studio-media.php`.
- `app/modules/studio-host/js/studio-host-adapters.js` — WEX adapters and picture events — `scripts/studio-host-adapters-contract.mjs`.
- `studio-assets/` — retired plugin-local delivery location; git-history rollback reference only, never a live fallback.

## Resource organisation

GitHub (`WEXdesigns`) publishes each immutable release, fetched (never copied); QSD media/uploads owns business media; the site database holds Studio records; `QSD_STUDIO_PRIVATE_ROOT` is the one private WEX identity root, separate from both.

## Boundaries

Studio Host never touches `/station/`'s rewrite rule, document, `AssetLoader`, or `window.QSDConfig`, and never mints identity through `PlatformIdentifierStation`. No generic business-data API: REST resources are the bounded identity blob and typed template, colour and picture routes. WEX owns all markup, presentation and tokens. `wexStudioHostOptions` carries the read-only logo URL and the storage, settings and Connections adapters. The release pin is never browser-controlled or a mutable `main`/`latest` alias — on staging it advances only via `StudioStagingPointer`'s validated, chained fetch; production always resolves to the fixed constants.

## Deployment-time verification

`QSD_STUDIO_PRIVATE_ROOT` must be confirmed non-public: request its would-be URL live and get a 403/404/connection failure, not file content. `deploy-staging` also writes a deployment-proof marker (`qsd-studio-staging-deploy.json`, under the server's `wp-content`, never committed) and runs the diagnostic plus read-only pointer-state check over SSH, writing reports to the run's public Summary, not the sign-in-gated log.

## Related Code Maps

[Admin Station](admin-station.md) (sibling host, consumed only via `url()`), [Website Delivery](website-delivery.md), [Display Conditions](display-conditions.md), [Platform Identifier Station](platform-identifier-station.md) (untouched).
