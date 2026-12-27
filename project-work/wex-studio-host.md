# QSD Studio — website persistence integration

Status: ACCEPTED
Phase: 2 — staging storage implementation accepted; residual live checks explicitly deferred
Actor: OWNER — no pending Builder/Reviewer cycle
Owner approval: 26 December 2026 — one package, reuse existing infrastructure, QSD only, staging only.

## Final Reviewer decision — 27 December 2026

**Verdict: Proceed with safeguards.** Phase 2 is closed for ordinary staging website construction. Exact topic and staging `a1d3ea1d2d9358f8e2915f0f1c6920e8c2b4f673` are identical, reviewed before deployment. No source changes after approval. Independent [CI and staging run 52034204997](https://github.com/CodeByNath/qldscubadive/actions/runs/52034204997) inspection: test job 160887608311 and deploy job 160887925034 succeeded, all steps including npm test (typecheck/PHP/build/JS/docs:check), marker, activation, and read-only pointer state. Actual log confirms marker exact SHA, gate active, sequence 515, manifest verified, nonMutating true, full-list estimated 60 MiB fits CLI headroom (~729.5 MiB), DB packet 32 MiB, dedicated lock works. CI log proves guard exact-fit/refusal/cumulative/concurrent-growth tests, Foundation profile replacement/validation, and media upload/library/invalid-content/HTTPS failure tests. Reviewed actual media controller, tests and adapter consent source. No production proof or universal memory guarantee.

Reviewer independently created/published/reloaded/reopened isolated Header on prior staging SHA; Builder's signed-in read-only report after guard deployment confirms same saved record, normal list response, Account logo, empty colours and pictures, signed-out denial. Builder browser results are reported evidence (not independently repeated on latest SHA). The stock Header card is not a persisted record; no earlier Owner layout restoration is claimed.

## Explicit deferrals — not cycle blockers

- Real staging picture upload/consent runtime (public by address; no deletion UI); Foundation colour save/publish (one singleton, no delete). Source/tests pass, live mutation unverified. Defer to first genuine Owner-directed use, not an additional test-only cycle. Do not upload a permanent dummy image or save default colours without Owner direction.
- Effective web-process limit, cross-session lock exclusion, web directory write and disk quota remain unknown on staging; bounded memory guard, existing caps and advisory lock protect ordinary use; stress/refusal/concurrency evidence is tests/Builder lab only. Avoid large staging stress tests, raise no hosting limits. Reopen on an actual fault or before production readiness review.

No more Builder/Reviewer ping-pong for these deferred checks. Owner may create and save real site layouts now at /studio/; if first real upload/colour save fails, record specific error and reopen only that defect. No mandatory additional Owner approval just to close Phase 2; no irreversible test action has been authorized.

## Next project boundary

Owner can proceed with next intended website work (generated CSS kits/public rendering and real Header proof), under separate explicit scope and correct repo ownership. No source implementation authorized by this closure; no main integration, production deployment, or cross-repo action. Existing topic stays until separately approved integration/cleanup; do not delete it or create a fifth branch. On next separately authorized source work, reconcile roadmap/Code Map acceptance wording; source roadmap was not modified by Reviewer. The active work file stays accepted, not another handoff.

[Immutable full Builder deployment/closeout report and prior Reviewer approval](https://github.com/CodeByNath/qldscubadive/blob/3b327030ca3a88085389a65fcce67435d672973d/project-work/wex-studio-host.md). [Original contract/scope](https://github.com/CodeByNath/qldscubadive/blob/40da7c8ab33669933c26d187d84bf0b75f478b85/project-work/wex-studio-host.md).
