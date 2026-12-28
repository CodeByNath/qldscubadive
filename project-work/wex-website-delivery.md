# QSD Website Delivery — Display Conditions, then menus

Status: BUILDER ACTION REQUIRED
Phase: 4 — Complete Header delivery on staging, Display Conditions then menus
Actor: BUILDER:CODER
Builder: CODER — Claude Code in QSD

Owner approved the final WEX/QSD direction and safeguards, 28 December 2026. This is one bounded package, not authority to change the nine-step sequence. Read QSD main roadmap and [architecture standards](https://github.com/CodeByNath/qldscubadive/blob/main/docs/architecture/platform-architecture-standards-v1.md); read Studio Host/Website Delivery Code Maps on the exact staging topic. WEX is independent; QSD owns business data, identities and lifecycle. Services are locked.

## Assignment

1. Reuse `wex-studio-staging-package` at `99b1eafcbc81b8ac4bce9aa80c70b57a5e9b4ade` (also staging; [CI/deploy 52078488541](https://github.com/CodeByNath/qldscubadive/actions/runs/52078488541) passed; not on main). Read [WEX brief](https://github.com/CodeByNath/WEXdesigns/blob/181a3d7a8f1be1158f26c7f325f4e2fcb4b3ef2f/docs/integration/qsd-brief-conditions-and-menus.md), its contracts and fixtures pinned at `2c34f75a65bcffcd5b268443a19bb5bc16b638ed` (pointer 525).
2. Implement Display Conditions first: storage/atomic deletion, overview, typed places/search and conditions adapter, deterministic Header/Footer resolution on the isolated test page and cache invalidation. Use stable authoritative identities; validate shape, permission and nonce. Advertise each capability only after its complete contract works.
3. Implement menus second: exact closed version validation and shared fixtures, checked writer and compatible release CSS/fonts, then advertise `websiteDraws: ['menus']`. No script, shortcode, PHP or invented presentation. Preserve current site Header/Footer, staging route only.
4. Test with isolated records (not Owner content): all contract rows, rejected inputs, concurrent writes, deletion, signed-out route refusal, responsive and keyboard/menu behaviour; actual devices/browsers where available. Run `npm test` and `npm run docs:check`; report untested cases. Preserve revision, atomic artifact binding, site isolation, recovery and lifecycle. Editor-observed stale-write rejection is a separate pre-commercial safeguard, not licence to widen this package.
5. Provide one final report per brief, with exact candidate SHA, CI/staging deployment evidence and runtime findings separated. Owner publishes the new real Header and Foundation; verify save/draft isolation, published reload, responsive parity, overrides, security headers, slot-off fallback. Actual site cutover remains separately authorised. Reconcile the main roadmap/architecture documentation with topic history without losing either before future reviewed main integration.

Footer WEX work proceeds independently. Plan typed data contract during Steps 2–4, but no managed Pages, data repeaters, full kit, generic plugin extraction, production, wider deployment, change to Services or WEX repository changes in this package.

## Prior evidence (27 December)

The existing fixed `header` test slot and `website()` adapters were deployed at the exact base above; release 518 checks confirmed CSS/fonts, signed-out refusal and isolated slot toggling. Real WEX simple Header proof at pointer 520 is reported by WEX; new pointer 525 menu Header is not yet proven here. Preserve prior reports at the previous coordination commit `b8ada19a30d7b5f798dd7a57799ffbb78b1d0caf`. No inference of production readiness.
