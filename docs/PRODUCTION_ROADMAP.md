# Samass Market production roadmap

Last Updated: 2026-10-23 (UTC)

Read ENGINEERING_STATE.md and AGENTS.md first. No percentages are assigned. This preserves the approved stage numbering; ordering may evolve when implementation reveals dependencies. Test and document continuously rather than waiting until Stage 27. No planned milestone authorizes its own implementation or production access.

Stage 14A: completed private GitHub source publication. Initial fresh root commit ac1405a319bebb175cde6003d187ebea7ed591ab was pushed and remote/document contents verified; details and validation limits are recorded in ENGINEERING_STATE.md. Its clean snapshot must receive a separately authorized local bootstrap before Stage 15 writes.

## Stage 14B: Canonical workspace bootstrap and verification

- Objective: Run the canonical Marketplace workspace locally without business-source or database changes.
- Status: Initially PARTIAL; final local acceptance PASS on 2026-10-23 with Stage 14C follow-up evidence, awaiting engineering review. Baseline main/f09b108b9f53f938e4801bad5276464f039567ce in C:\Users\Nana Kwadwo\Documents\Marketplace.
- Completed evidence: 120 exact locked packages installed with plugins/scripts disabled (exit 0); Laravel 13.38.0, autoload, manifest/lock, platform checks and locked audit including abandoned-package policy passed. Fresh ignored environment/key and DB-disabled discovery/version/route-list boot passed. Read-only local DB schema/record hashes matched before and after testing. Sixteen bilingual HTML pages, six popup endpoints, eight expected 404s and 18 local assets passed HTTP checks.
- Historical browser blocker: after closing a French popup and immediately clicking English, page stayed at /fr. Stage 14C reproduced a modal-transition test race, corrected the procedure and verified bilingual home/category popups plus all five desktop switching scenarios and four mobile scenarios. No application-source repair was required. Browser error/warning capture was empty; no PHP exception log appeared. External resources were blocked by a test-only loopback proxy.
- Preservation: only engineering state/roadmap tracked edits; ignored vendor/.env/manifests/views/sessions created. Database hashes, original project inventory, composer files and business code preserved. Local servers stopped; no migrations, seeders, payment/mail requests, commits or pushes.
- Acceptance criteria: Local bootstrap and targeted guest tests now pass, including corrected browser interaction checks. Preserve all security protections and existing fixtures. Detailed commands, evidence and limits are in ENGINEERING_STATE.md; this does not establish production readiness.
- Exact next task: Review Stage 14C, then separately approve Stage 15 read-only schema reconciliation. Do not repeat installation, create another key or reinitialize data.

## Stage 14C: Language-switch investigation

- Status: PASS on 2026-10-23; confirmed browser-test defect, no application-source changes.
- Root cause/evidence: an immediate post-close click occurred while the modal/backdrop still covered the English link; no /en request reached the application. A too-early Close during opening was also ignored by Bootstrap's transition guard. Normal completed cleanup left no overlay. The existing /en selector link correctly updates the session and redirects to the canonical English /; category prefixes behave the same way.
- Procedure correction: observe the settled popup, click Close normally, await hidden modal and detached backdrop, click language link normally, then await final URL and translated content. No force clicks or fixed sleep workarounds.
- Verification: A–E desktop passed (1366x900; fresh-session E at 1280x720), A–D mobile passed (390x844). Fresh anonymous application session was verified by a cookie-free first localhost request; same browser process, no separate profile claim. Bilingual home/category popup content, locale-aware product links, placeholders and close cleanup passed. Trace: 592 local 200 responses, ten 302 responses, zero failed local responses; captured console errors/warnings empty.
- Preservation: local DB schema/record hashes unchanged, .env/source/dependencies unchanged, original 572-file inventory unchanged. Runtime backed up; tabs/servers stopped and viewport overrides reset. Only the two permanent documents modified; no migration, seeder, Composer operation, commit or push.
- Limits/next: external CDN, physical devices, authenticated/admin/cart/checkout/payments remain untested. Existing production-security blockers remain. Stage 15 may start only as a separately approved read-only reconciliation task.

## Stage 14: Storefront repairs

- Objective: Storefront repairs.
- Status: Completed in ORIGINAL workspace; canonical HTTP retest passed in Stage 14B and targeted browser acceptance passed in Stage 14C.
- Acceptance criteria: Public bilingual browsing, valid/invalid popups, locale-aware product links, empty media and image fallbacks pass without fixture mutations.
- Dependencies/blockers: Canonical installation/console/browser checks verified; other legacy routes remain insecure.
- Verification/commit reference: Stage 14: 16 HTML, six popup, four invalid-ID checks; three browser popup interactions; original checkpoints bce145d/e5406b5 cover earlier work; clean source commit ac1405a319bebb175cde6003d187ebea7ed591ab includes the formerly uncommitted repairs.

## Stage 15: Complete business database

- Objective: Complete business database.
- Status: Ready for separately approved read-only reconciliation, not started. Six business tables and synthetic fixtures already exist locally; Stage 14B/14C local gates passed.
- Acceptance criteria: Reconcile every controller read/write and legacy table; design reviewed migrations, constraints/indexes, preservation and recovery tests; resolve offre and missing transaction fields.
- Dependencies/blockers: User approval of bounded reconciliation; ownership/business-rule decisions; no wholesale SQL import. Installation, local read-only DB connection and targeted browser verification already passed.
- Verification/commit reference: Current six migrations are present; remaining-table runtime evidence unavailable.

## Stage 16: Secure authentication

- Objective: Secure authentication.
- Status: Planned; critical blocker.
- Acceptance criteria: Laravel password hashing, ownership-proving reset/invitation flow, individual seller credentials, throttling, session rotation/invalidation and regression tests.
- Dependencies/blockers: Account/data migration policy; existing custom client/user/session logic.
- Verification/commit reference: Known reset/MD5/shared-default defects; no secure-auth acceptance evidence.

## Stage 17: Roles, authorization, and ownership

- Objective: Roles, authorization, and ownership.
- Status: Planned; critical blocker.
- Acceptance criteria: Deny-by-default policies/middleware for roles, record ownership and all mutations; anonymous/unpublished access tests; retain legitimate admin access.
- Dependencies/blockers: Stage 16 identity model and Stage 15 ownership decisions.
- Verification/commit reference: Legacy guards incomplete; no stage acceptance tests.

## Stage 18: Seller registration and dashboard

- Objective: Seller registration and dashboard.
- Status: Planned.
- Acceptance criteria: Verified individual onboarding, seller-only dashboard, scoped listings/orders and onboarding recovery tests.
- Dependencies/blockers: Stages 15–17 and approved vendor business model.
- Verification/commit reference: Legacy vendor screens exist; not fully tested.

## Stage 19: Product and inventory management

- Objective: Product and inventory management.
- Status: Planned.
- Acceptance criteria: Authorized validated CRUD/media uploads, category publication rules, inventory/reservation concurrency and safe file lifecycle.
- Dependencies/blockers: Stages 15–18; upload/publication security defects.
- Verification/commit reference: Guest product reads only tested; management not accepted.

## Stage 20: Cart and checkout

- Objective: Cart and checkout.
- Status: Planned.
- Acceptance criteria: Positive quantities, owned carts/orders, trusted server totals, stock/shipping/tax validation, atomic checkout and retry tests.
- Dependencies/blockers: Schema, authorization, inventory and currency decisions.
- Verification/commit reference: Legacy routes present; no complete functional evidence.

## Stage 21: Verified payments

- Objective: Verified payments.
- Status: Planned; live operations prohibited until approved.
- Acceptance criteria: Provider sandbox verification, signed callbacks/webhooks, TLS, trusted amounts/currencies, idempotent atomic finalization and replay/failure tests.
- Dependencies/blockers: Stage 20; actual provider documentation/credentials in approved sandbox; status/currency reconciliation.
- Verification/commit reference: Legacy success GET/browser-trust/TLS defects; no payment runtime acceptance.

## Stage 22: Commissions, ledger, and seller payouts

- Objective: Commissions, ledger, and seller payouts.
- Status: Planned.
- Acceptance criteria: Approved commission/settlement model, immutable auditable ledger, reconciliation, payout authorization and duplicate/failure tests.
- Dependencies/blockers: Stages 20–21; business/legal settlement rules.
- Verification/commit reference: No verified implementation or acceptance evidence.

## Stage 23: Delivery, returns, and refunds

- Objective: Delivery, returns, and refunds.
- Status: Planned.
- Acceptance criteria: Approved lifecycle/state transitions, ownership, provider refunds, inventory/ledger adjustments, delivery tracking and edge-case tests.
- Dependencies/blockers: Orders, verified payments and ledger; shipping/returns policy.
- Verification/commit reference: No stage acceptance evidence.

## Stage 24: Administrator operations and notifications

- Objective: Administrator operations and notifications.
- Status: Planned.
- Acceptance criteria: Authorized auditable operational tools; safe notifications/queues, no customer-data leaks, log-only tests and failure/retry handling.
- Dependencies/blockers: Stages 16–23; secure mail/queue configuration.
- Verification/commit reference: Legacy admin/mail/PDF code exists; unverified end-to-end.

## Stage 25: Frontend, responsive design, accessibility, localization, and SEO

- Objective: Frontend, responsive design, accessibility, localization, and SEO.
- Status: Planned; guest repair subset completed.
- Acceptance criteria: Supported frontend dependencies, responsive/accessibility checks, complete en/fr strings/URLs, safe UI rendering and SEO metadata.
- Dependencies/blockers: Stable secure workflows and asset/provenance review.
- Verification/commit reference: Stage 14 guest popup evidence only; no full responsive/accessibility acceptance.

## Stage 26: Security, privacy, and legal readiness

- Objective: Security, privacy, and legal readiness.
- Status: Planned; release gate.
- Acceptance criteria: Threat model and security findings resolved/accepted, credential rotation, least privilege, privacy/retention practices, asset licenses and business-specific legal review.
- Dependencies/blockers: All prior sensitive flows; launch jurisdictions and policies must be decided with qualified review.
- Verification/commit reference: This snapshot is exposure prevention, not production-security certification.

## Stage 27: Automated, integration, end-to-end, and performance testing

- Objective: Automated, integration, end-to-end, and performance testing.
- Status: Planned; tests added throughout earlier stages.
- Acceptance criteria: CI reproducible installs, meaningful business/regression/integration/browser tests, payment failure/replay tests and agreed performance/load thresholds.
- Dependencies/blockers: Test data/isolation and stable workflows; stock scaffold tests are insufficient.
- Verification/commit reference: Targeted original static/HTTP/browser evidence only; full suite not claimed.

## Stage 28: Production-like staging environment

- Objective: Production-like staging environment.
- Status: Planned.
- Acceptance criteria: Approved supported deployment runtime, isolated secrets/data/providers, repeatable deployment and acceptance tests matching production behavior.
- Dependencies/blockers: Stages 26–27; hosting architecture decision. Local no-container constraint remains.
- Verification/commit reference: No staging environment verified.

## Stage 29: Deployment, backup, monitoring, and recovery

- Objective: Deployment, backup, monitoring, and recovery.
- Status: Planned.
- Acceptance criteria: Release/rollback plan, tested backup restoration, least-privilege secrets, health/error/payment monitoring and incident/recovery runbooks.
- Dependencies/blockers: Staging, operational ownership and agreed recovery objectives.
- Verification/commit reference: Local backups only; production recovery not verified.

## Stage 30: Final acceptance and controlled production launch

- Objective: Final acceptance and controlled production launch.
- Status: Planned.
- Acceptance criteria: Business/security/operational sign-off, all stage gates met, smoke tests, controlled rollout, monitoring and explicit human launch approval.
- Dependencies/blockers: All release blockers closed and staging/recovery evidence accepted.
- Verification/commit reference: No production launch approval or readiness claim.

## Exact next approved-scope candidate

Review Stage 14C, then approve Stage 15 read-only reconciliation of every controller/model table and column against existing schema and the sanitized legacy dictionary, followed by a proposed migration/ownership plan. No database writes, imports, migrations, seeders or implicit implementation authorization in that initial reconciliation. Do not repeat bootstrap or change the working language selector. Update this roadmap and engineering state together after every authorized implementation task.
