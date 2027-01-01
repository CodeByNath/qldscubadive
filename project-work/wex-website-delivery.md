# QSD Website Delivery — Studio adapters and staging proof

Status: BUILDER ACTION REQUIRED
Phase: 8 — Website Settings and native Connections adapters
Actor: BUILDER:CODER
Builder: Claude Code in QSD

Owner approved 1 January 2027: complete both adapters and staging verification in one package. WEX delivery accepted and Studio 540 released (source `768af7473d5c42bc0c5eaf82c39c0622afc1a490`, [successful WEX deploy 53129509010](https://github.com/CodeByNath/WEXdesigns/actions/runs/53129509010)). WEX is read-only reference; no WEX changes, release or pointer change. QSD is primary.

## Baseline and authority

Reuse existing `wex-header-hover-compatibility`, staging `28e25aab47286d44aac30fde8301f2716830c93c`; main `847724769e2b00e52d8bce2135b8c8f33953dfe3` unchanged. No new branch. Preserve [Phase 7 accepted safeguards and outstanding Owner runtime gates](https://github.com/CodeByNath/qldscubadive/blob/16af2306367978e9168a93986f1139a6edcfa72a/project-work/wex-website-delivery.md). No main promotion authorised. QSD architecture standards §9, Studio Host, Studio Connections and Website Delivery Code Maps, current implementation and platform skill govern QSD. Implement the immutable WEX consumer briefs at `fa87d3b40834c74d42bd99a1fd9d421c3a332856`: [Website Settings](https://github.com/CodeByNath/WEXdesigns/blob/fa87d3b40834c74d42bd99a1fd9d421c3a332856/docs/integration/qsd-website-settings.md), [Connections](https://github.com/CodeByNath/WEXdesigns/blob/fa87d3b40834c74d42bd99a1fd9d421c3a332856/docs/integration/qsd-studio-connections.md). Do not import WEX architecture or create parallel UI/storage.

## Package

1. Implement `websiteSettingsAdapter.load/save` through bounded `qsd/v1` host routes; authoritative site-scoped storage, atomic revision check, authenticated read and `manage_options`/nonce write, strict IDs/booleans, meaningful errors. Existing installations read all three On without writing defaults. Apply admin-bar off on public requests (no layout gap), page-title off only to QSD Shell placeholder H1 where a published Header is actually shown, exit-link off only to Studio menu. Preserve admin recovery, title metadata/robots, other themes, Station and API. Cache invalidation; unreadable settings fall back safely.
2. Implement `connectionAdapter.load/decide` on existing approval routes/store. Map fixed `about` fields and unavailable nulls; preserve terms, offer, site/user permission and approval history. Update `websiteDraws` in place before resolving. Suppress legacy prompt/button only after WEX mount and usable adapter readiness; retain compatible fallback for earlier releases and unusable adapters. No duplicate prompts or automatic approval. Preserve digest-checked private script storage and revocation gates; no public JS copies.
3. Verify real WordPress and staging: admin/editor/signed-out, stale revision/offer, invalid input/nonces, no writes on load or adapter registration, readback, refused saves, 540, 539 (Connections only) and 538 legacy fallback, no reload or lost edits. Check Header Publish, Display Conditions, menus, scroll and Foundation regressions using isolated fixtures; cache invalidation, old script URL denial, no toolbar gap and no duplicate title where Header shown. Do not consent, revoke, change settings or publish Owner records on shared staging on Owner's behalf. Record blocked live checks separately and hand them to Owner; do not bypass bot challenge.

## Delivery and stop gates

Run `npm test` and `npm run docs:check` from plugin root; update affected maps/roadmap. Push existing topic; deploy exact candidate via existing staging-only workflow, verify CI and staging diagnostics (release/adapter/script state). No new deploy paths, credentials, WEX Shell migration, business changes, production or WEX modifications. Keep automatic compatible WEX staging releases intact; use pinned contracts for tests, not a permanent release pin. Record exact SHA, CI/deployment/runtime evidence, remaining Owner checks and limitations in this file. Set AWAITING REVIEWER REVIEW; stop.
