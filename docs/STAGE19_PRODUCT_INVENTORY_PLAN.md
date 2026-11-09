# Stage 19: seller product ownership and inventory foundation plan

## Current Stage19B readiness outcome (2026-11-09 UTC)

**Stage19B READINESS PASS; native execution unperformed.** The separate
[Stage19B native execution packet](STAGE19B_NATIVE_EXECUTION_PACKET.md) is now the
exact proposed next milestone. Owner51f8f0b7 authorized fresh read-only inspection,
database-disabled support and reviewed publication, not migrations/test writes.
Source44856ab and handoff dbe3d7d were verified published with clean matching main
before preparation. The historical A-L plan below does not widen the current scope.

Fresh12:35:46 UTC King/MariaDB10.4.32/TCP127.0.0.1:3306 read-only assessment
matches all seven retained preservation sections. Original7/55/6 ledger/13 records;
development19/135/20/42; test19/135/20/30. Recommended native target is the EXISTING
samass_stage16_auth_test and scoped samass_stage16_test account: SELECT,INSERT,
UPDATE,DELETE,CREATE,ALTER,INDEX on that exact database, no DROP/global grants/
GRANT OPTION. No new database/account/privilege changes are proposed for19B.

The unchanged two migration definitions yield21 tables/149 columns/21 PKs/
39 secondary indexes/8 RESTRICT FKs/22 ledger rows. Use one normal two-path
Laravel invocation; preserve old19 schemas/records and20 ledger rows. New pure
Stage19DatabaseManifest pins explicit19/21 columns, keys and20/22 source hashes;
Stage19BackupPlan composes inert secondary mysqldump args and verifies typed
archive/full-DDL content against an independent receipt. Neither executes backup,
connects, imports or restores. Fresh independently verified19 pre-DDL and21
post-DDL backup gates remain mandatory; post21 capture needs a thin reviewed
adapter, not widened old hard-pinned tooling. Caller provenance/quiet source,
object/FK checks, path/ACL safety and restoration proof remain external gates.
The installed dump version/help was checked without a database connection;
no actual current backup/export or restore was performed.

Packet fixture protocol proposes21 exact fictional rows: clients225-229,
reviewer39, applications/profiles7-11, products3-5 and sidecars3/4. Eight movements
produce A4/B23,61 total records and next counters client230/user40/product6/
apps12/profiles12/movement9/ledger23. Real-worker/barrier/observed-lock races,
rollback and native constraint failures are planned only. Fully accepted and
separately authorized29-row child-first cleanup leaves32 records,21 tables/22
ledger rows and consumed counters. Any unexpected failure retains state/evidence;
no automatic repair/retry/replay/DROP/admin fallback.

Actual guarded source verification97/494 plus current Stage19 regression146/1203
=243 tests/1697 assertions; no database-writing/native/browser acceptance.
Backend, Database, Frontend, Security, QA and Documentation participated with
at most three concurrent specialists and no descendants. UI/routes/current source
and permanent flags false/false/[]/null remain unchanged. Test-only whole units/
authorities still require owner approval; production policies remain unresolved.

Final independent Security/QA readiness/publication GO and Documentation review
PASS. Syntax4 PHP/XML XSD/whitespace and machine JUnit checks pass;516 other prior
tracked files,166 UI files,83 runtime files and .env unchanged. No owner
server action. Only ten reviewed readiness support/document paths were published.

Publication VERIFIED **2026-11-09 13:01 UTC**: readiness checkpoint
9079ed43790058c065d39c36a9077cb9199b8df3 is on private main, local HEAD/fresh
remote matched and tree was clean. This subsequent documentation-only record
names observed publication, not its own future hash; inspect actual Git for the
latest handoff revision. Native execution remains separately gated.

**Exact next task:** Review and separately authorize this bounded19B execution
packet, with fresh preflight/backups/private adapter review, exact two migrations,
fixture/counter/concurrency protocol, read-only observer and conditional cleanup.
This readiness publication does not complete19B native acceptance or authorize19C.

## Historical Stage19A source outcome (2026-11-09 UTC)

Owner d051ce27-477e-4c30-bc88-4b15dafc0421 authorized the default-off source
foundation and conditional publication. The accepted four planning documents were
reviewed by Security/Documentation, committed and pushed FIRST as
5e523f70a73b2cf5667b4f4ce31ecf5557af05b4; private local/remote main matched and
Git was clean before implementation. Initial baseline was fc8050a.

**Stage19A source acceptance PASS.** Final Security, QA, Frontend and
Documentation reviews accepted the bounded source, tests and current records.
Implemented: Product/SellerProduct/ProductStockMovement models, ProductPolicy,
ownership-only SellerProducts, ProductInventory transaction/idempotency service,
pure ProductStockAdjustment validation, two additive migration DEFINITIONS, a
separate default-off configuration and one Product policy mapping. See the exact
inventory and future packet in [Stage19 plan](STAGE19_PRODUCT_INVENTORY_PLAN.md).
No routes/controllers/UI, CRUD/create/claim/backfill APIs, catalogue filtering,
price/category/media/deletion changes, runtime profile/backup manifest or grants
were added. The narrower current owner restrictions supersede the earlier plan's
broader prospective19A file list; those integration components remain deferred.

Permanent config/seller_products.php: enabled=false, stock_adjustments_enabled=false,
stock_adjuster_client_ids=[], stock_unit=null. Existing config/seller.php remains
unchanged. All feature/authority/unit gates deny before queries/transactions. The
whole_units algorithm is hypothetical test-only configuration, not an approved
business-unit decision. Policy creation/content/publication/transfer/deletion and
administrator/reviewer override remain denied. Ownership follows freshly read
active verified client -> approved application -> store -> matching sidecar;
legacy fou_id/client_id and labels never grant authority.

Inventory source validates canonical nonzero signed delta, reason and UUID;
locks client -> application -> profile -> product -> sidecar -> movement; rechecks
ownership/authority, compares replay payload, and uses one transaction attempt for
conditional balance UPDATE plus movement INSERT. Injected failures roll back the
synthetic rows. Model event hooks protect ordinary ownership/history mutations;
Query Builder/bulk SQL can bypass hooks and still needs later runtime column grants.
No native locking, concurrency, FK/unique enforcement or database rollback proof
is claimed. Duplicate ownership is a recorded primary-key/relationship contract,
not a native insertion test. No real stock transaction or product record was written.

Actual guarded PHP8.4.27/PHPUnit12.5.40 results: Stage19 source146 tests/1203
assertions; existing Stage18 source regressions255/2352. Total401/3555, excluding
repeated runs; Backend62/342 is a subset of146, not additional credit. The first
Stage19 run had two recording-test expectation failures (Fluent FK references are
scalar); four assertions corrected, actual compiled SQL/application source unchanged,
then full suite passed. Final machine JUnit receipts confirm errors/failures0.
Syntax17 PHP files PASS; new PHPUnit XML validates against installed XSD; whitespace
and sensitive-data review required before publication. New tests bootstrap no app;
Stage18 regressions use database-disabled in-process Kernel/private TEMP runtimes.
CLI disables PDO/mysqli/SQLite3, native connector/socket/cURL functions and remote
file streams. No MariaDB/PDO connection, executed SQL, migrator, seeder, database fixture insertion,
real server/browser request or provider operation occurred. Blueprint callbacks
were recorded/compiled only. No fresh database health/fingerprint/grant claim.

Preservation check:492 prior non-document source files unchanged; the only existing
application source edit is AuthServiceProvider's Product policy mapping. All166 UI
files,83 canonical runtime files and .env remain byte-identical. Routes, existing
controllers/middleware/helpers/onboarding, product behaviour and filesystem settings
are untouched. User-owned port8000 was not contacted or controlled. Stage18C99
acceptance/recovery history remains preserved; no new browser acceptance is claimed.

Private machine-generated receipts: stage19a-source-20261109T115312Z outside Git,
stage19-junit.xml, stage18-junit.xml and validation.json. Credentials, logs, sessions,
uploads, raw database evidence and backups remain excluded from publication.
Stock units/precision, adjuster assignment, publication/moderation, unknown legacy
visibility, pricing/currency/categories, media limits and admin scope remain owner
decisions. Existing financial/TLS production blockers stay behind denied routes.

Stage19B is NOT execution-ready merely because source passes. It needs reviewed
migration-purpose19/runtime-purpose21 manifests/profiles, current19 pre-DDL and21
post-DDL backup verification, fresh authorized read-only server/identity/grants/
preservation checks, and exact fictional IDs/counter budgets/concurrency fixtures.
Existing17-table backup and Stage18 hard-pinned fixture/profile/CSRF contracts cannot
be blindly widened. Test/setup accounts lack DROP; preserve partial DDL/ledger on
failure, no replay/admin fallback/automatic recovery. Any shared fixture commit or
cleanup needs a concrete separately authorized protocol. No19B/19C execution yet.

Publication VERIFIED 2026-11-09 12:01 UTC: source checkpoint 44856ab3e75966fb3187a3943d54873f38ce8359
was committed and pushed to private main after all independent reviews and exact22
staged checks. Local HEAD and fresh remote matched; working tree was clean at
verification. Planning checkpoint5e523f70 was published first. This subsequent
documentation-only record captures observed publication, not its own future
containing hash; verify actual Git for the latest handoff revision.

**Exact next task:** Review and separately authorize Stage19B readiness preparation: resolve stock units and explicit adjustment authority, prepare the fixed-target native profile/19-to-21 manifest, current backup verification and bounded fictional fixture/counter/concurrency protocol. Do not connect to MariaDB or execute either migration until an exact target/operation proposal has separate owner approval.

### Exact implemented source and test inventory

- `app/Models/Product.php`
- `app/Models/SellerProduct.php`
- `app/Models/ProductStockMovement.php`
- `app/Policies/ProductPolicy.php`
- `app/Services/SellerProducts.php`
- `app/Services/ProductInventory.php`
- `app/Support/ProductStockAdjustment.php`
- `app/Providers/AuthServiceProvider.php`
- `config/seller_products.php`
- `database/migrations/2026_11_09_000021_create_seller_product_table.php`
- `database/migrations/2026_11_09_000022_create_product_stock_movement_table.php`
- `tests/stage19-bootstrap.php`
- `phpunit.stage19.xml`
- `tests/Support/Stage19ProductFixtures.php`
- `tests/Unit/Stage19FoundationTest.php`
- `tests/Unit/Stage19OwnershipTest.php`
- `tests/Unit/Stage19InventoryTest.php`
- `tests/Unit/Stage19MigrationTest.php`

The four permanent documents are also updated. All other paths in sections E–H
remain future proposals. The original planning record below is preserved with its
original facts and unapproved execution limits.

---

Planning date: 2026-11-09 UTC. Canonical workspace:
`C:\Users\Nana Kwadwo\Documents\Marketplace`; branch `main`.
Verified planning baseline: `fc8050a7b8ae56720da2ceb2417f75982d5f3556`, matching
the coordinator's fresh remote check, with an empty index and clean working tree
before this documentation task. This packet is a proposal, not implementation or
database-operation authorization. Stage 19 code, migrations, grants, fixtures,
uploads, activation and native/browser execution have not run in this review.

The owner authorized repository-grounded planning in attachment
`8a8f03fb-b594-4919-95f8-265ce27b54cf`. Actual configured Backend, Database,
Frontend, Security, QA and Documentation specialists participated under the
coordinator, with at most three concurrent subagents and no nested delegation.
The coordinator owns the permanent state, roadmap and portable handoff; this
document is the dedicated implementation packet. Independent review and any
remaining qualifications are recorded by the coordinator in those shared records.

## Evidence contract and preserved Stage 18 result

**Verified source** below means inspected at the baseline above. File/line anchors
refer to that baseline and may move after later edits. **Retained database
evidence** means the last accepted snapshot, not a fresh connection or current
server-health assertion. **Proposed** means unimplemented and unapproved for
execution. Business choices remain owner decisions even where this packet offers
a conservative recommendation.

Stage 18C retains 99 unique PASS browser case IDs: 78 accepted prior cases plus
21 French-mobile cases in the final continuation, five retained supplements and
two separate icon observations. The final21 performed 146 assertions: 123 case,
six uncredited setup and 17 final-audit assertions. This planning task did not
rerun those cases or grant them new credit. The acceptance checkpoint is
`5fdb25b8372ce49931431113ffbd7a24ad00d976`; its publication/handoff checkpoint
is the current baseline `fc8050a7b8ae56720da2ceb2417f75982d5f3556`.

The private final21 evidence directory remains outside Git under
`.codex/backups/samassmarket/stage18c-final21-20261109T101340Z`. The coordinator
and QA independently reconciled its retained78 and final21 receipts and verified
the original three source-receipt hashes. Useful evidence pins are:

| Private evidence basename | SHA-256 | Meaning and limit |
| --- | --- | --- |
| `final-reconciliation.json` | `79e267ad2d2e255f519f6d35400d385a17004f67e2f9b653437c7ae4905bea81` | Accepted99, final audit and preservation reconciliation; historical local evidence |
| `browser-results.json` | `4ddb64b2eab93b20ffc1965c2061890bc386db09f64b958c8d3c77876df9c281` | Actual final21 PASS, not Stage19 testing |
| `postflight.json` | `9e35d3bfbb85aed34443770ee0b1c860208e0b5a2df3d08546f30dd014c80109` | Read-only 2026-11-09 10:29:07 UTC snapshot and seven-section comparison |

Historical MariaDB/Aria recovery records, protected-runner source and failed-attempt
evidence remain intact. Historical request269's missing-DOM-event physical cause
is unproved; the later accepted native corroboration does not retroactively prove
it. Current-text redaction of a private fictional administrator identifier did
not sanitize earlier Git history. No credential, record dump or session is copied
into this packet. Local acceptance does not resolve the documented payment,
currency, history or broader production-security blockers. Historical reset
findings must not be presented as currently reachable MD5 recovery: modern
Stage16 recovery has its own accepted scope, and the inspected legacy reset
methods explicitly deny403. Stage19 must not reopen those methods.

## A. Confirmed legacy product and data model

| Concern | Verified evidence | Architectural conclusion |
| --- | --- | --- |
| Product storage | `database/migrations/2026_10_23_000004_create_produit_table.php:11–39` | Singular `produit`, 16 columns, signed INT identity/references, bilingual names/TEXT descriptions, nullable DECIMAL(18,2) `prix`, image/category/publication/availability/date fields. No numeric stock or SKU. No Product Eloquent model currently exists. |
| `produit.fou_id` | `ProduitController.php:611–618,768,794,819,839,860`; `PaymentController.php:656–674` | Legacy create/edit accepts the form's `boutique` value from clients labelled `profil='Vendeur'`; shop/dispatch joins use it as a client reference. This does not prove approved-store ownership. |
| `produit.client_id` | `AuthentificationController.php:517–529` | Separate legacy “my publications” filter. Inspected create/edit paths do not populate it. Its authoritative relationship to `fou_id` is unresolved; do not merge or backfill them. |
| Suppliers | `FournisseurController.php:22–35,48–54` | Legacy supplier screens operate on labelled client rows. No supplier account, administrator ID or label implies modern seller capability. Current supplier create/update deny403. |
| Approved stores | `SellerStoreProfile.php:15–25`; migrations `000019` and `000020` | Authoritative identity chain is store profile → seller application → client. Unique application/client and profile/application references already prevent duplicate store identities; FKs use RESTRICT. |
| Availability/publication | `ProduitController.php:29–43,343–398,491–593` | `etat_pub`, `dispo` and `etat_dispo` are string states, not stock. Existing public filters differ and do not enforce approved-store/client status. `etat_pub` should remain the single product-publication field. |
| Price | Product migration; `ProduitController.php:662–674,704–714` | Existing storage is DECIMAL(18,2); cart uses current product price and requested quantity. Currency units, conversion, rounding and settlement are not established by this field. Preserve precision and stored values. |
| Sales counters | `000005_create_seller_table.php:12–23`; `PaymentController.php:742–773,878–903` | `seller(produit_id,qte_vendu,commande_id)` is sales-counter history, not seller identity, available stock or a reliable unique product balance. Never repurpose it. |
| Order dependency | `000012_create_ligne_commande_table.php:11–25`; `ProduitController.php:634–758` | Lines have nullable product/order/client references, signed INT quantity and DECIMAL(18,2) total; product references are indexed without product FKs. Existing cart writes lack stock enforcement and a complete transaction. Checkout remains Stage20. |
| Product media | `000006_create_similaire_table.php:11–18`; `ProduitController.php:86–103,255–259,763–845` | Cover paths are on `produit`; gallery/video paths are on `similaire`. Original-name public uploads and submitted media labels are not a safe seller-upload service. Photo deletion removes only a database row. |
| Deletion and `offre` | `ProduitController.php:267–280`; `AuthentificationController.php:534–556` | One delete path checks order lines; another queries undefined `offre` and then lines. No approved `offre` schema/lifecycle exists. Neither path proves safe ownership or complete historical/media dependencies. Keep deletion denied. |
| Effective HTTP boundary | `routes/web.php:27`; `DenyLegacyBusinessAccess.php:13–22`; `EnforceMarketplaceRouteBoundary.php:14–170` | Legacy business actions remain denied except nine audited public reads/searches. New actions need explicit method and resolved-middleware contracts; route registration alone does not authorize them. |
| Administrator capabilities | `AuthServiceProvider.php:70–75` | Product/category/upload and other administrator business capabilities are deny-by-default. A Stage18 onboarding reviewer is not a product manager or stock operator. |

Retained 10:29:07 UTC metadata: development has 19 InnoDB tables, 135 columns,
19 primary indexes, 35 secondary indexes, four onboarding FKs, 20 migration records
and 42 records. Products/categories have three records each; applications/profiles
have four each. Development order, line, sales-counter and secondary-media tables
are empty. Original `samassmarketdb` has seven tables/55 columns/13 records; the
isolated authentication test database has 19 tables/135 columns/20 migrations/30
records. `offre` is absent from the retained development/original inventories.
The retained three development products were authored with null `fou_id` and
`client_id` (`DevelopmentStorefrontSeeder.php:79–96`). No present-day row query,
general orphan-cleanliness claim or fresh server-health check was performed here.

## B. Recommended minimal seller ownership model

Add a one-to-one `seller_product` record keyed by existing `produit.id`. It holds
an explicit `seller_store_profile_id` and the stock balance. Absence means
**unmanaged/unknown ownership**, not a zero balance or an implicitly owned product.
This sidecar is preferred over adding nullable owner/stock columns to `produit`:
it preserves all 19 existing schema fingerprints and avoids interpreting old data.
Do not implement both designs.

Only a newly created, authorized seller product receives a sidecar. Insert the
product and sidecar in the same Laravel transaction. Resolve the store from the
fresh authenticated client/application/profile, never from request fields,
serialized legacy sessions, `profil`, `profile`, `fou_id`, `client_id`, a supplier
selection or an administrator identity. Keep legacy owner fields untouched and
unset on new managed records unless a separately approved compatibility rule
later requires otherwise. No automatic claim, import, transfer or reassignment.

Policy/service checks require a currently eligible client and internally valid
approved application, the matching store and the exact sidecar/product relation.
Scope collection and object lookups by that store before returning information.
Prohibit owner IDs, legacy identities, stock balance, movement actor and lifecycle
fields in ordinary product-form input. A foreign key is integrity protection,
not cross-seller authorization; the shared MariaDB application account provides
no row-level seller isolation.

Default-deny management for unknown, missing, mismatched, pending, rejected,
suspended or inactive ownership. Preserve stock/history on suspension. The
conservative foundation has no administrative override, physical deletion or
transfer endpoint; any future override needs a separately assigned capability,
fresh administrator authorization, attributed before/after values and reason.

### Publication and read-mode invariant

New products start unpublished, with `produit.etat_pub` as the only publication
source. Owner approval must choose draft-only foundation versus self-publication
or administrator moderation. All managed public reads must also require a current
eligible owner, approved application and valid store relationship. Decide whether
stock zero hides a listing or displays it unavailable; zero must never imply a
checkout promise.

Implement one shared `ProductCatalog` query for managed visibility before any new
managed product write is enabled. Cover all nine public actions, homepage lists,
bestseller subqueries, category/shop/search, detail, popup and ancillary Blade
product lookups. A detail-only filter is bypassable. Unknown legacy management
always denies; grandfathering already-public legacy catalogue rows versus
quarantining them is an explicit owner decision. The accepted three fictional
products must not silently disappear, acquire owners or become migrated fixtures.

Reuse the existing process-only development-profile pattern: a trusted
`product_integration` read-schema mode is separate from `products_enabled` mutation
permission. Pre-schema/default mode remains off and makes no new-table query;
protected seven-table operation remains the existing read-only legacy scope, with
managed writes impossible. Future runtime/native-worker/browser integration must verify the exact21-table
schema, scoped grants and connection before runtime bootstrap, then set integrated
read mode. Migration-purpose bootstrap instead starts from the freshly attested19
baseline and performs only the two approved paths; see section J. In integrated runtime read mode, disabling mutations must keep managed
visibility filtering active; missing expected schema fails closed, never falls
back to treating managed records as legacy. The existing exact-grant verifier detects unexpected grants; it does NOT itself
detect extra tables while grants are unchanged. Add an explicit per-purpose
19/21 schema contract. The post-install protocol must exclude/refuse old unaware
profiles even before new runtime grants are applied; never infer schema safety
from the old grant checker alone. No
per-request schema-existence fallback, global configuration switch or new large
migration runner is proposed. Test profile downgrade and mutation-off reads.

## C. Recommended inventory foundation

Use `produit.id` as the product identifier; no independent SKU field/table is
demonstrably required. The proposed balance is whole units, unsigned storage,
initial zero for new managed products and service limit 0…2147483647, consistent
with existing signed order quantities. Whole units and the operating limit are
owner-review assumptions. Unknown legacy products have no balance. No stock is
derived from `dispo`, historic sales counters or empty order tables.

An append-only `product_stock_movement` is justified because manual stock changes
need actor attribution, a reason, before/after evidence and duplicate protection.
It is not a financial ledger or a general audit framework. New zero-balance
product creation needs no artificial nonzero movement. Every subsequent nonzero
adjustment inserts one movement and updates the sidecar in one transaction.

Use delta adjustments, not an unprotected absolute “set stock” overwrite. Validate
canonical integer input, nonzero delta, bounds, reason and normalized request UUID.
Lock in the Stage18-compatible order: **client → application → store profile →
product → seller_product**, then movement lookup/insert. Recheck client status,
approval and ownership while locked. Suspension uses the same first locks, so it
serializes with product/stock changes. Calculate before/after under the sidecar
lock; reject underflow/overflow and commit balance/history atomically. Use one
transaction attempt, not hidden deadlock retries or an automatic repair loop.

Under lock, the same product/idempotency key with identical actor, delta and reason
returns the existing movement without a second adjustment; conflicting reuse
returns409. A key is not ownership authority. Separate connections must prove
concurrency, lost-update prevention and suspension races; mocks do not prove it.
No balance change occurs merely because a seller is suspended or rejected.

This stage does not reserve stock, deduct on cart actions, implement overselling
guarantees, order settlement, refunds or payments. Those require the later trusted
checkout/order lifecycle. No variants, warehouse/location model or reservation
table is justified for this foundation.

## D. Exact proposed schema and migration order

**Proposal only; neither migration file has been created.** Use Laravel anonymous
migrations, InnoDB, utf8mb4/utf8mb4_unicode_ci and explicit signed INT references.
Do not use default `foreignId()` BIGINT types for existing business keys.

1. `database/migrations/2026_11_09_000021_create_seller_product_table.php`
2. `database/migrations/2026_11_09_000022_create_product_stock_movement_table.php`

| `seller_product` column | Definition |
| --- | --- |
| `produit_id` | Signed INT NOT NULL, primary key, FK to `produit.id` |
| `seller_store_profile_id` | Signed INT NOT NULL, FK to `seller_store_profile.id` |
| `stock_quantity` | UNSIGNED INT NOT NULL DEFAULT0; service enforces proposed maximum |
| `created_at`, `updated_at` | Standard Laravel timestamps; service-authored |

Index `(seller_store_profile_id,produit_id)` supports owned listing and the store
FK; the primary key supports product identity/FK. Both FKs use ON UPDATE RESTRICT
and ON DELETE RESTRICT. No redundant surrogate ID or extra owner index.

| `product_stock_movement` column | Definition |
| --- | --- |
| `id` | BIGINT UNSIGNED auto-increment primary key; independent movement identity, not a legacy FK target |
| `produit_id` | Signed INT NOT NULL, FK to **`seller_product.produit_id`**, so unmanaged products cannot receive movements |
| `actor_client_id` | Signed INT NOT NULL, FK to `client.id`; seller-only foundation |
| `quantity_before`, `quantity_after` | UNSIGNED INT NOT NULL; server-authored |
| `delta` | Signed INT NOT NULL; bounded nonzero adjustment |
| `reason` | VARCHAR(500) NOT NULL; normalized bounded text, escaped on output |
| `idempotency_key` | CHAR(36), ASCII/`ascii_bin`, NOT NULL; normalized canonical UUID |
| `created_at` | Timestamp; server-authored, no mutable `updated_at` |

Indexes: UNIQUE `(produit_id,idempotency_key)`, history `(produit_id,id)` and actor
`(actor_client_id)`. Both movement FKs use RESTRICT. No ledger UPDATE/DELETE;
there is no dual-guard actor column because administrative overrides are excluded.
The movement BIGINT choice is independent of the signed INT referenced business
keys and does not require changing them. No speculative CHECK builder API is
assumed: strict unsigned storage, validated bounds and atomic service arithmetic
are required; any additional MariaDB CHECK proposal must be proved/tested before
inclusion rather than silently changing this schema.

With exactly these definitions, empty additive migrations would produce **21
tables, 149 columns, 21 primary indexes, 39 secondary indexes, eight FKs and 22
migration records** from the retained baseline. These are conditional acceptance
expectations, not executed results. Fresh ledger inspection determines the actual
batch; retained max batch4 would ordinarily make these two rows batch5 when run
together. Do not hardcode an unverified future batch. All existing table definitions,
prices, IDs, legacy references, business rows and counters remain unchanged;
only the migration ledger receives the two expected records. No backfill or new
SKU, `offre`, order, financial or media table is proposed.

## E. Backend, route and privilege packet

Use conventional Laravel models, policies, Form Requests, Query Builder/Eloquent
transactions and `lockForUpdate()`. Keep controllers thin and preserve the current
global deny boundary. Proposed source paths are files to review in a future
authorization, not a claim they exist or have been edited:

| Proposed new files | Responsibility |
| --- | --- |
| `app/Models/Product.php` | Map `produit`, `timestamps=false`, guarded attributes and explicit sidecar relation |
| `app/Models/SellerProduct.php` | Non-incrementing `produit_id` primary key, store relation and guarded balance |
| `app/Models/ProductStockMovement.php` | Append-only movement, correct BIGINT identity and guarded server fields |
| `app/Policies/ProductPolicy.php` | Fresh approved-owner rules; deny unknown ownership/admin override/delete/transfer |
| `app/Services/SellerProducts.php` | Resolve current owner; transactional product/sidecar creation and allowed content updates |
| `app/Services/ProductInventory.php` | Ordered locks, bounded deltas, idempotency and atomic movement/balance |
| `app/Queries/ProductCatalog.php` | Shared managed public-read and compatibility predicates |
| `app/Http/Requests/Seller/StoreProductRequest.php` | Approved content/category/price validation and prohibited authority fields |
| `app/Http/Requests/Seller/UpdateProductRequest.php` | Bounded content changes; no owner, balance or publication escalation |
| `app/Http/Requests/Seller/AdjustProductStockRequest.php` | Delta/reason/idempotency validation; reject fabricated before/after/actor |
| `app/Http/Controllers/Seller/ProductController.php` | Owner list/create/store/edit/update only |
| `app/Http/Controllers/Seller/InventoryController.php` | Owner history and stock adjustment |
| `app/Http/Middleware/EnsureSellerProductsAvailable.php` | Default-off foundation gate before product queries |
| `routes/seller-products.php` | Explicit localized route contracts in the existing locale group |

Future optional image scope, after owner media rules: new
`app/Services/ProductImages.php`,
`app/Http/Requests/Seller/StoreProductImageRequest.php`,
`app/Http/Controllers/Seller/ProductImageController.php` and
`app/Http/Controllers/ProductMediaController.php`. Reuse existing image-reference
columns; do not create a media abstraction/table without a proven need.

Coordinator-owned future edits: `routes/web.php` includes the new route file;
`config/seller.php` retains defaults off; `AuthServiceProvider.php` maps policy and
defines bounded product/stock limiters without enabling administrator capabilities;
`app/Http/Kernel.php` registers the product middleware alias;
`EnforceMarketplaceRouteBoundary.php` lists only the new approved controller,
method and effective middleware contracts. `Stage16DevelopmentProfile.php` may
receive the minimal reviewed product-integration setting/manifest extension, with
old defaults and evidence retained. Public-read integration touches
`ProduitController.php`, homepage assembly in `AuthentificationController.php`
and the product/bestseller lookup in `resources/views/accueil.blade.php`; move
queries out of Blade where necessary without changing its design.

Proposed route contract (EN canonical and `/fr` equivalents):

| Method/path | Name/action | Boundary |
| --- | --- | --- |
| GET `/seller/products` | `seller.products.index` | Fresh approved own store only |
| GET `/seller/products/create` | `seller.products.create` | Gate before schema/data access |
| POST `/seller/products` | `seller.products.store` | CSRF, content validation, transactional derived owner |
| GET `/seller/products/{product}/edit` | `seller.products.edit` | Scoped product lookup and policy |
| POST `/seller/products/{product}` | `seller.products.update` | Same owner/lock contract; no owner/stock mutation |
| GET `/seller/products/{product}/inventory` | `seller.products.inventory` | Scoped balance/history |
| POST `/seller/products/{product}/stock-adjustments` | `seller.products.stock-adjustments.store` | CSRF, idempotency, ordered locks |

Require current `auth.headers`, `auth.foundation`, seller onboarding/product gates,
`auth:client`, `auth.session`, `client.active`, route-specific throttle and normal
session/CSRF/legacy-session protections. Missing/excluded/aliased middleware or a
re-registered action must deny. Use strict signed business-ID parsing and scoped
binding/query; do not rely on binding alone for authorization. No delete, transfer,
publish, administrator product or stock-override route is part of this base packet.
Optional future private owner-image GET/POST and public published-image GET routes
need separately enumerated parent-scoped contracts before inclusion.

### Future least-privilege delta — no GRANT is authorized here

Retained runtime `samass_dev_v2_app` has product/gallery SELECT only. Thus new
writes/new tables genuinely need reviewed privileges; do not bypass the exact
grant verifier at `Stage16DevelopmentProfile.php:345–402`.

| Exact development object | Proposed runtime privilege delta |
| --- | --- |
| `samassmarket_dev_v2.seller_product` | SELECT; INSERT `(produit_id,seller_store_profile_id,stock_quantity,created_at,updated_at)`; UPDATE `(stock_quantity,updated_at)` only |
| `samassmarket_dev_v2.product_stock_movement` | SELECT; INSERT `(produit_id,actor_client_id,quantity_before,delta,quantity_after,reason,idempotency_key,created_at)` only; no explicit identity insert |
| `samassmarket_dev_v2.produit` | Keep SELECT. Candidate draft-content INSERT `(designation_en,designation_fr,description_en,description_fr,categorie_id,prix,etat_pub,etat_dispo,dispo)` and UPDATE `(designation_en,designation_fr,description_en,description_fr,categorie_id,prix)` only, conditional on owner content/price/category rules |
| Product/media fields, if approved | Only then add exact necessary cover/gallery INSERT/UPDATE columns; no blanket table UPDATE, publication UPDATE, physical product DELETE or arbitrary image deletion |

The content INSERT's lifecycle fields are authored as fixed safe unpublished/sale/
unavailable defaults by the service, not accepted from input. Those defaults are
recommendations requiring owner scope approval; currency/category choices may keep
priced creation disabled. Do not grant `id`, `fou_id`, `client_id`, sidecar owner
UPDATE, ledger UPDATE/DELETE, DDL, global privileges, GRANT OPTION, new roles or
unrelated database access. Column privileges supplement policy; they cannot enforce
per-seller ownership. Preserve the existing reset-token DELETE capability as its
separate authentication scope, not permission to delete products/history.

Retained setup account already has exact development-schema SELECT/INSERT/CREATE/
ALTER. The test account has exact authentication-test-schema SELECT/INSERT/UPDATE/
DELETE/CREATE/ALTER/INDEX. Neither has DROP or GRANT OPTION; neither needs a proved
additional privilege merely for these two CREATE migrations. The test account
intentionally has schema-wide UPDATE/DELETE for approved fixture lifecycle; it
does not provide database-enforced per-column owner or ledger immutability.
Native tests prove application authorization/SQL shape and atomicity under that
account. Later dev runtime effective-grant inspection, plus only separately
authorized negative permission probes, establishes the narrow column boundary. Reverify future
effective TCP grants and literal database matching before execution. Do not create
accounts, widen privileges, use administrator credentials or assume automatic
migration-down/cleanup rights. Exact SQL must be reviewed only after the approved
field/media/publication scope is fixed.

## F. Reusable screens and locked UI

Reuse visual markup and accepted `auth.stage16.layout` conventions, not legacy
business handlers or whole templates. Proposed future views are
`resources/views/seller/stage19/index.blade.php`, `form.blade.php`,
`inventory.blade.php` and optional `images.blade.php`, with
`resources/lang/en/sellerstage19.php` and `resources/lang/fr/sellerstage19.php`.
Use the existing form/grid/table-responsive/alert/pagination/button classes,
escaped text, CSRF and localized named URLs. Direct URLs initially match the
Stage18 approach; no global header/navigation/dashboard/CSS/branding change.

| Existing screen | Safe reuse and required functional difference |
| --- | --- |
| `produit/nouveau_produit.blade.php:80–108` | Reuse bilingual field-grid appearance; controller supplies category options. Replace editable supplier selector with display-only derived store. No Blade database query. |
| `produit/modification.blade.php:78–148` | Reuse field presentation only; remove duplicate `prix` controls/IDs in the new form, not by altering the legacy screen here. |
| `produit/liste.blade.php:97–113` | **Never include/render it:** it executes per-row UPDATE of `dateent`/`statent` during GET rendering. Extract responsive table markup into a query-free new view. |
| `mes_pub.blade.php:73–127` | Table classes may be reused; legacy session/profile navigation and delete/offer actions remain denied. |
| `produit/nouveau_photo.blade.php:81–118` | Optional image-only form appearance; no inherited Video selector or original-name storage. Dynamic add control must be a normal non-submit button. |
| `produit/liste_photo.blade.php:177–189` | Do not reuse root-origin AJAX or image-ID-only authorization; generate localized parent-scoped routes. |
| `seller/stage18/profile.blade.php:1–19` | Reuse safe translated/escaped form conventions and unchanged layout; keep onboarding/profile behavior unchanged. |

No ownership hidden input, speculative SKU field or administrator shortcut. Stock
quantity/history and an adjustment delta/reason form are the necessary new
functional controls. Price entry is enabled only under the owner-approved storage
unit rule. Category administration remains denied; `categorie` has no existing
publication-status column, so do not invent a published-category predicate.

## G. Security boundaries and threat cases

| Threat | Required protection before enabling the relevant operation |
| --- | --- |
| Cross-seller product/media/history IDOR | Store-scoped query, strict ID parsing, policy and fresh locked ownership; image must belong to the same managed parent |
| Forged legacy role/owner/publication/balance fields | Prohibited input and explicit server assignment; no mass assignment, supplier lookup authority or role-ID trust |
| Suspension or inactive-owner race | Shared client/application/profile lock order and fresh checks; deny management and managed public visibility without deleting balance/history |
| Product draft/suspended media bypass | New files on private local storage; authorized owner preview or fresh published-media read route, no direct `/storage` URL for managed files |
| Unsafe uploads and paths | Server-generated relative names; byte/MIME/type/dimension/size/count validation; reject SVG/script/polyglot/path traversal, remote URLs and unsupported video; no original filename or submitted media-type authority |
| File/DB atomicity mismatch | Stage to private storage; reauthorize under locks before attaching references; retain diagnostics on failed attach, no uncontrolled orphan cleanup or deletion of an old/shared path |
| Stock forgery, underflow, overflow and replay | Ordered transaction locks, integer/range checks, append-only movement and unique normalized request key; exact replay is no-op, conflicting replay409 |
| Legacy mutation/GET side effects | Keep legacy management/cart/payment denied; query-free new views; zero-DML GET tests |
| Route aliases/middleware omission | Extend existing exact action/method/effective-middleware boundary and prove denial of missing/excluded protections |
| Administrative impersonation or override | Product/stock capabilities stay denied; reviewer status is insufficient; future attributed override requires separate owner-approved design |
| Mutation disabled after products exist | Integrated public read rules remain active; no flag/schema fallback or old-unaware profile/code rollback |

New media must be non-executable private files, served with a verified MIME and
safe response headers; no external fetch or remote fallback. Existing public files
and references remain untouched. Existing public URLs cannot be retroactively
claimed revocable by a new controller; privacy acceptance is limited to newly
managed files. The initial source packet may defer upload/gallery activation
entirely until explicit format/count/size, storage and failure-lifecycle rules are
approved. No notification, real seller activation, order or provider side effect.
The managed private root must be a dedicated subdirectory outside
`storage/app/public` and its `/storage` exposure; merely choosing the existing
`local` disk rooted at `storage/app` does not prove that separation. Reject
symlink/reparse/path escapes and server-generated paths outside that root. Any
future `config/filesystems.php` disk addition belongs only to the approved image
scope and must preserve current public storage.

Public catalogue visibility is not historical-order authorization.
`app/Http/Controllers/Auth/ClientRecordController.php:43–67` checks order ownership
before joining lines/current product labels and prices. Preserve that accepted
Stage17 read; do not hide authorized historical lines because a seller later
suspends or blindly apply `ProductCatalog`'s public predicate there. Immutable
order item/price/vendor snapshots remain later checkout/history work. Inventory
and order mutation paths stay denied until their own stage approval.

## H. Future native and browser acceptance matrix

These are planned tests, **not results**. Do not run a database-changing or browser
scenario under the planning authorization. Reuse existing fixed-target/source-only
bootstrap, strict connection, guard, Laravel Kernel and browser components where
their contracts actually match; preserve earlier hard-pinned tests and evidence.

| Layer/scenario | Required positive/negative evidence |
| --- | --- |
| Source-only defaults | Products/integration off; disabled paths deny before PDO; no dotenv/private input; model key/type/guard mappings and exact routes/middleware |
| Migration grammar | Exactly two paths; five/nine columns; signed referenced keys versus unsigned movement identity/quantities; engine/collation/index order/four RESTRICT FKs; no old schema/DML/backfill |
| Approved seller | Own list/create/edit/history/adjustment allowed under explicit process gate; store derived from fresh actor; unrelated store absent |
| Other identities/states | Anonymous, other seller, pending/rejected/suspended/inactive client, legacy Vendeur label, forged session and administrator/reviewer default deny; invalid IDs/not-owned objects do not leak contents |
| Product content | Approved bilingual/category/decimal validation; rejected authority fields; immutable owner; one product+sidecar transaction; GET zero-DML; no legacy row alteration |
| Stock and history | Initial zero; positive/negative bounded delta; underflow/overflow/zero/malformed input reject; valid reason required; ledger and balance agree; history owner-only/immutable |
| Idempotency | Same key/actor/payload applies once; conflicting payload409; independent request cannot borrow another product/actor key |
| Real concurrency | Independent verified PDO workers: concurrent increments, competing overdraw, duplicate key, failure between balance/movement and stock/edit versus suspension; no lost update or partial committed history |
| Public visibility | Every nine-action/home/bestseller/detail/popup/category/shop/search path obeys managed publication/client/application/profile predicates; no direct-link or nested-query bypass; mutation-off still filters |
| Media, if approved | Fake valid image succeeds only for own product; wrong parent/owner, malformed bytes, MIME/extension mismatch, oversized/pixel-bomb/SVG/video/traversal/remote URLs reject; private draft/suspended file denial; no alteration/deletion of old files |
| CSRF/HTTP method | Actual Laravel Kernel419 for new mutations without token; correct token path passes; GET never adjusts stock; aliases, wrong verbs and removed/excluded middleware deny |
| Profiles/privileges | Every actual native/worker TCP connection verifies target/account/strict mode and its migration19/runtime21 contract; old unaware profile is refused. Scoped fixture accounts prove application policy/SQL shape, not column-denial; dev runtime must prove no owner UPDATE or ledger UPDATE/DELETE. No DROP/admin fallback. |
| Preservation/failures | Old rows/schemas/ledger prefix and protected databases/grants/global mode preserved except exact authorized changes. Review per-attempt identity/counter budgets: only declared auto-increment advances may occur, even after rollback; untouched counters stay unchanged and none reset. Preserve partial DDL/ledger mismatch; no automatic replay/down/reset/restore. |
| EN/FR browser | Canonical `/en` redirects, localized forms/errors/links, approved/cross-owner/state denials, create/edit/history/adjustment and optional media; desktop1366×900/mobile390×844, no overflow, safe focus/keyboard and escaped content |
| Existing storefront | Retained fictional products/categories, popup-close/locale/share/local icons and current design; wait normal modal/backdrop closure, no force clicks; no unexpected console/page/CSP/network failure |

Proposed future test files: `tests/Unit/Stage19ProductOwnershipTest.php`,
`Stage19InventoryTest.php`, `Stage19MigrationTest.php`,
`Stage19ProfileSourceTest.php`; `tests/Feature/Stage19ProductBoundaryTest.php`,
`Stage19NativeProductTest.php`; `tests/Support/Stage19ProductFixtures.php`,
`Stage19InventoryWorker.php`; `tests/stage19-bootstrap.php` and
`phpunit.stage19.xml`. Scope any new native entry/profile narrowly to this stage
and authorization; retain previous profiles untouched unless an explicit serial
compatibility edit is justified and reviewed.
The concrete proposed support files are
`app/Support/Stage19DatabaseManifest.php` (explicit19/21 table/key/column/ledger
contracts for reuse by backup/preservation tests) and
`app/Support/Stage19NativeProfile.php` (unregistered fixed-target native profile
using the accepted lifecycle and connection safeguards). This is a small stage
adapter/manifest, not a replacement migration/backup/browser framework. The
exact future authorization/evidence directory and fixture protocol must be filled
from the new owner decision, not copied from old native receipts.

Specific reuse limits discovered during planning:

- `Stage16DevelopmentBackup::tables(true)` is the old **17-table** pre-seller
  contract; its verifier pins 118 columns/18 migrations. It is not current19 or
  proposed21 backup coverage. Reuse primitives with an explicit reviewed manifest,
  not an unexplained widened allowlist.
- `Stage18NativeFixtures` pins19 tables and commonly assumes the business primary
  key is `id`. A `produit_id` sidecar primary key requires an explicit per-table key
  manifest, not replacement of19 with21 in old assertions.
- Existing Stage18 fixtures prohibit commits and assume initially empty onboarding
  tables. Cross-process browser/concurrency fixtures need separately approved
  shared synthetic commits and exact cleanup, or an alternative explicitly proved
  isolation arrangement; a single rollback transaction cannot prove all of them.
- `Stage18NativeProfile` hard-pins the prior authorization/checkpoint/evidence
  prefix and restricts second PDO. Do not change old receipts/identities to pretend
  Stage19 execution was approved; each future worker needs its own verified strict
  scoped connection.
- `Stage18CsrfTransport.cjs` permits exactly six Stage18 URLs. It does not cover
  Stage19 by reuse. Prefer actual Kernel419 and normal browser form behavior; any
  future API adapter needs its own exact reviewed route contract, without widening
  the accepted six-URL helper or unrelated CSP tooling.

## I. Backup and preservation requirements before future writes

Freshly attest King/MariaDB10.4.32 at127.0.0.1:3306, exact database/account/grants,
global and actual-session SQL modes, object inventory and no competing business
writes. Targets remain **proposals**: native acceptance on
`samass_stage16_auth_test`, subsequent development integration on
`samassmarket_dev_v2`; never write `samassmarketdb`. Obtain operation-specific
approval for each target and synthetic fixture/commit/cleanup protocol.

Before DDL, independently capture the actual current19-table/20-migration schema,
data and ledger snapshot. After successful DDL, the current state is21 tables/22
migrations: capture and independently verify that21-table baseline before fixture
or runtime-write phases; do not attempt a19-table backup against it. Each private
consistent snapshot/manifest includes counts, ordered record digests, declared
primary keys, column/index/FK definitions, counters and relevant database objects.
Account for zero-row tables and foreign-key order. Verify the backup against an
independently captured source baseline; a successful export or hash of one file
alone is insufficient. Restoration verification needs a separately authorized
exact isolated target/account and schema/record comparison; planning or historic
Stage15 restoration does not prove a current19/21 restore.

Keep credentials, snapshots, uploads and native/browser/runtime evidence outside
Git with private permissions. Protect source, `.env`, application key, sessions,
compiled views and caches; process-only test runtime must be separate from the
user-owned port8000 server. Do not stop/take over that server or restore its files.
After approved execution compare old table schemas/rows and the original20-row
migration-ledger prefix. Only two approved ledger rows and declared fictional/new
managed records may differ. Before each native/browser attempt approve exact IDs,
starting/expected next counters and maximum consumption; inserts may consume IDs
even when their records roll back. Reconcile those declared advances, leave all
untouched counters unchanged and never reset/rebase a counter to hide consumption. Compare protected/test targets,
grants/global variables and runtime to the freshly approved baseline, not just
retained10:29 evidence. Preserve the original products and their null/unknown
owner fields without reclassification.

## J. Migration, rollback and failure handling

Keep migration purpose separate from runtime purpose to avoid a circular gate.
The approved setup/migration lifecycle first attests the exact19-table/20-ledger
baseline, two target tables absent, scoped DDL identity and strict connection,
then uses ordinary Laravel migration bootstrap with no HTTP requests or fixtures.
Execute only the two explicit new paths after fresh safeguards and verified19
backup; independently verify the resulting21-table/22-ledger state before any
runtime/native-worker/browser bootstrap. Runtime purpose requires that21 contract
and its approved runtime grants. Both purposes enforce the same exact target and
account boundaries; neither auto-accepts a partial20-table state. No new general
migration runner or old-profile bypass is needed. Never migrate all starter files,
`fresh`, `refresh`, `reset`, `wipe`, seed or replay completed migrations as a repair.
Create sidecar first, movement second; verify each complete schema and corresponding
ledger entry before enabling writes. Do not silently skip an existing partial table
with `hasTable()` and then record its migration as complete.

MariaDB DDL implicitly commits. Existing recording tests demonstrate that Laravel
Blueprint CREATE can be followed by separate ALTER FK statements
(`Stage18SellerMigrationTest.php:70–117`); a later FK failure can leave a table
without its migration row. At unexpected failure stop the affected workflow,
disable only owned test activity, preserve partial schema/ledger/fixtures/files and
sanitized diagnostics, and perform approved read-only preservation checks. Do not
retry, drop, edit the ledger, auto-restore, widen grants or switch to an administrator.
Prepare a concrete forward repair or separately approved destructive reversal.

Ordinary deactivation switches mutations off while retaining integrated read
filtering, tables, balances and history. Do not deploy old catalogue code that
cannot distinguish managed products; use maintenance/denial until a reviewed
recovery path is approved. A schema `down()` is destructive, not normal application
rollback: movement table would precede sidecar, but only after explicit owner
approval, verified data export and historical-reference review. No cleanup DROP
is possible under the currently retained scoped accounts, and no privilege expansion
is implied. Never delete stock history or old media merely to restore a clean test.

## K. Owner business decisions and recommended conservative defaults

| Decision | Conservative proposal and implementation gate |
| --- | --- |
| Public treatment of unknown legacy products | No seller management or ownership inference. Owner must choose grandfathered existing public reads versus quarantine before integrating catalogue predicates; no silent change to the three accepted fictional products. |
| Product publication authority | Start draft-only/unpublished. Self-publishing, moderation and administrator publish capability require explicit rules/approval and later exact routes/grants. |
| Stock units/limit/zero visibility | Whole units, initial0, maximum2147483647 and manual delta+reason; no reservation. Decide whether zero stock stays visible unavailable or is hidden. No checkout guarantee. |
| Pricing/currency | Keep DECIMAL(18,2) storage, no conversion/backfill. Confirm storage unit, allowed zero/positive values and display semantics before enabling priced product creation/publication; no settlement/tax logic. |
| Seller-selectable categories/content | Identify permitted existing category IDs/rules; no category publication column or administration exists. Approve allowed bilingual fields and validation bounds. |
| Media | Decide cover/gallery scope, safe image types/count/byte/pixel limits and private serving. Recommend no SVG/video/remote upload and deferral if rules are not ready. |
| Suspended access | Deny management/stock and managed public availability by default; preserve records/history. Any read-only suspended-owner exception needs explicit policy. |
| Administration, transfer and deletion | All denied/deferred. Future override needs a distinct trusted capability and attributed audit; no transfer or hard product deletion in the foundation. |
| SKU/rental/variants/reservations | Product ID suffices; these are not proved foundation requirements. Existing rental flags do not authorize a rental inventory model. |
| Native/development execution | Separately approve exact DDL/DML target, scoped privilege changes, backup/restore verification, shared fictional fixtures/counter effects and cleanup/recovery operations. |

Approval of a technical recommendation is distinct from approval to execute SQL,
enable seller operations or publish a checkpoint. An owner may approve the
default-off source packet while keeping unresolved branches denied. Do not fill
business gaps with invented defaults and describe them as existing requirements.

## L. Practical implementation order and checkpoints

| Proposed milestone | Bounded work and acceptance checkpoint | Separate authority needed |
| --- | --- | --- |
| **19A — source foundation** | After owner scope/decision review, define the two additive migrations, models/policy/services/requests/routes and default-off gates; query-free locked-design views/translations; shared managed-read contract and minimal profile/backup-manifest changes. Source/grammar/DB-disabled tests and independent Security/QA/Frontend review. No SQL, fixtures or activation. Publishing/media/admin branches remain denied when unapproved. | Explicit coding authorization for this packet and approved business-field scope; commit/push only if separately authorized. |
| **19B — isolated native acceptance** | After fresh backup/isolation/privilege preflight, execute only two paths in the approved test database; verify expected21/149/22 schema, old19 preservation, real Kernel authorization/CSRF, atomic stock/idempotency and independent-worker concurrency/failure cases. Retain actual evidence and obtain Security/QA acceptance. | Exact target migrations/test writes, fixture protocol/counters, any necessary shared commits and exact cleanup; recovery remains a separate decision on failure. |
| **19C — controlled development integration and browser acceptance** | Fresh approved development backup; reviewed exact scoped runtime grants/profile manifest; two-path migration and verified read integration before first managed write. Only approved fictional managed products/stock/private images; EN/FR desktop/mobile and storefront regression, final independent acceptance, owned shutdown/preservation and records. | Development DDL/grants/fixture/file operations and browser protocol, explicit publication/legacy/media decisions; no permanent real-seller activation, production or financial scope. |

Do not turn these checkpoints into dozens of independent approval prompts inside
an already approved bounded milestone. Conversely, 19A source approval does not
authorize19B/19C database writes. Shared browser fixtures and cleanup need a concrete
reviewable protocol before that operation-specific approval. Preserve all prior
Stage18 evidence and reuse accepted tooling where compatible; no unrelated browser
harness development is part of Stage19.

**Exact next task:** Owner reviews the proposed default-off 19A source packet and
chooses the required business decisions (or explicitly keeps those branches
denied), then separately authorizes that bounded implementation. Database/native
and development integration operations remain unapproved. This planning document
does not mark Stage19 implemented, initialized, browser-tested or complete.

## Planning closeout and independent review

Planning PASS, 2026-11-09 UTC; Stage19 implementation remains unapproved and
untested. Configured Backend, Database and Frontend source investigations were
reconciled by the coordinator. Security and QA independently accepted this A–L
packet after clarifying migration19 versus runtime21 bootstrap, explicit schema
versus grant proof,19/21 backup phases, fixture versus runtime privileges and
reviewed counter advances despite rollback. Documentation authored this packet;
shared-record integration and the final corrections belong to the coordinator.

Read-only validation at11:21 UTC confirmed12 A–L sections,493 non-document tracked
files unchanged,83 canonical runtime files unchanged, .env unchanged and four
retained Stage18 evidence pins intact. No proposed migration file exists. Only
this document and ENGINEERING_STATE.md, PRODUCTION_ROADMAP.md and
CHATGPT_PROJECT_HANDOFF.md are intended local changes. No application/native/
browser tests, new database connection, SQL, fixture, image operation, commit or
push was performed. These validation facts are planning evidence, not operational
acceptance. Local/remote baseline remains fc8050a; inspect actual Git before the
next approved task. Owner decisions in section K and explicit19A source authority
remain the next gate. Historical recovery and Stage18 evidence are preserved.
