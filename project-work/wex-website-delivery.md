# QSD Website Delivery — a published template on a staging test page

Status: BUILDER ACTION REQUIRED
Phase: 4 — Website delivery: connect and prove the publishing pipeline on staging
Actor: BUILDER:CODER, once the Owner has published a real Header (see "Waiting for the Owner")
Builder: CODER — Claude Code in QSD

Owner assignment, 27 December 2026 (in chat): complete the publishing connection as **one** Builder package, staging deployment included, with one final report for Reviewer. This continues the sections 1–5 candidate `78763a8`, which had not been reviewed; its evidence is in this file at `8be459d`. Excluded: WEXdesigns, the present public Header, production, managed Pages.

## Delivered

- **Commit:** `99b1eafcbc81b8ac4bce9aa80c70b57a5e9b4ade` on `wex-studio-staging-package` and `staging`. [Run 52078488541](https://github.com/CodeByNath/qldscubadive/actions/runs/52078488541) passed, test and deploy; the live marker names it. Not on `main`.
- **`website()`** on both adapters, offered only while `WebsiteRelease::matches()`: the website draws with exactly the Studio's release. After a failed copy or a Studio rollback it is not offered, and a slot with a version refuses Publish with 409.
- **Local checks:** typecheck, 33 PHP test files, build, 28 JS checks, docs. CI ran `npm test` whole.

## Results on staging

| Check | Result |
| --- | --- |
| Release 518 | Pointer, manifest digest and source `a95bad39…` confirmed. All 2 style sheets and 72 fonts that QSD serves match the manifest, with `nosniff`, right types and long cache times |
| Adapters | Signed in, on release 518: `website()` answers `[]` and `null`, as nothing has a version yet |
| Slot | Turned on, off, on. Fallback the same each time; records unchanged. **Now on**, showing "none shown" |
| Signed out | 401 on state, switch, read, publish and delete (8 routes) |
| Real Studio output | Publish pressed in the live Studio with every write held in the browser. The one request carried a version; QSD's own code, run locally, accepts and writes it, and refuses it with a changed record or another template's id. Nothing was stored |
| Site | Home page has nothing from this work |

## The Header's identity: no decision needed

The slot shows template `header`. The Studio's own **Header** card opens exactly that id, unused so far. `header-el-244ag2iciu4ufga7` is an added template, "QSD Audit Header 2026-12-27", with one line of text. It is not rekeyed, mapped or removed. The contract stands.

## Waiting for the Owner

1. Build a Header in the **Header** card, Save, then Publish.
2. Make one real Foundation change and Publish it. None is stored on staging yet.

## Still to prove, then one Reviewer handoff

Done-when 4, 5, 6 (security headers with a header drawn), 7 and 8 with real content: Save does not show; Publish does and survives reload; Desktop, Tablet and Mobile match the Studio; a Foundation change reaches the Header without changing its part; element overrides win; slot off with a real Header. Then the roadmap and Drive handover.

## Going back

Turn the slot off: `PUT studio/website/header` with `{"on": false}`. Records stay. To stop versions, redeploy `78763a8`; a slot that has a version then refuses Publish with 409. Never go below `66a7fb0` once a version 2 Foundation is stored.
