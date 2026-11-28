# Seller-owned draft products — functional implementation

Last verified: 2026-11-28 UTC. Owner scope: attachment
`5a7de4d2-bbf8-4b21-9457-4c89d84aeac2`. Direct Codex, ZERO subagents.

**Status: isolated MariaDB/native/browser acceptance PASS at10:45:20 UTC,
2026-11-28; owner functional and visual approval now received for this isolated scope.
This is not completed Stage19,
retained-environment activation or production acceptance.**
Source started clean on main/849aee44ef19ceb62379b2944cfa7a0ae5e335c8.
That seven-commit checkpoint was actually pushed to private GitHub main and
verified at 05:13:43 UTC. Local commits are now owner-authorized and recorded below;no push or environment switch.


## Local checkpoint execution — owner authorized (2026-11-28)

Owner explicitly authorized staging the reviewed50-file allowlist and THREE LOCAL
commits only. No GitHub push,production deployment,retained-database activation,
migration/grant execution or feature activation is authorized. Direct Codex,ZERO
subagents. Seller Draft Product Management is functionally and visually approved
within its isolated acceptance scope;publication,payments and checkout stay disabled.

Observed on main at2026-11-28T15:02:25.066Z,before committing this record:
- Commit1: b477edea197c7607a1fd24a35e7bd4119fc10aea
  feat(seller): add secure draft products, private media and audited stock
  Exactly18 approved backend/private-media/inventory/schema-source/route files.
- Commit2: 78dca582665c5bbf86accb1d7d46b14c8f52636b
  feat(ui): add approved seller and read-only admin product management
  Exactly18 approved Seller/Admin UI,translation and asset files.
- Observed HEAD is commit2 above;14 approved test/documentation files remain,
  with nothing staged at this observation. They form the authorized third commit:
  test(seller): document accepted draft workflows and add focused regressions

This record is included in commit3;its own future hash is deliberately not invented.
On continuation,resolve the actual three hashes and clean-tree status with local
git log/status;newer verified Git facts supersede this pre-commit observation.
Exact18/18/14 assignments remain in SELLER_DRAFT_PRODUCTS.md. The parent checkpoint
849aee44ef19ceb62379b2944cfa7a0ae5e335c8 remains the latest known published HEAD;
local origin/main still points there. No fetch,push or other network operation ran.

Each of the first two staged groups passed exact-path/index-content/source-hash,
sensitive-file/literal and whitespace checks. Commit3 receives the same checks
before execution. Application,test and approved-interface source remains unchanged
from the reviewed checkpoint;only these four engineering records receive current
authorization/observed-commit status. Historical99 native checks,334 browser checks
and218 native-closeout/187 final-UI regression cases were reused,not replayed.
Private credentials,account-specific SQL,backups,evidence,uploads,runtime files,
sessions/logs/caches and dependencies remain excluded. No database operation or
server/login occurred;last actual DB preservation proof remains10:45:20 UTC.
Preserve .env,all retained databases,the isolated acceptance target,catalogue/126
media,approved interfaces and historical evidence.

**ONE next action after the three-commit verification:** wait for the owner's next
bounded instruction. Do not push,deploy,enable retained environments or begin a
new feature. Any publication needs separate owner authorization.

## Git checkpoint preparation — owner approved,2026-11-28

Owner has functionally and visually APPROVED Seller Draft Product Management
within the completed isolated acceptance scope. Preparation ONLY is authorized:
no staging,committing,pushing,retained-database activation or production deployment.
Direct Codex,ZERO subagents. Main/HEAD849aee44ef19ceb62379b2944cfa7a0ae5e335c8;
local origin/main matches that HEAD (no fresh remote fetch). All50 pending paths
are assigned exactly once below;staged0. No application source changed in this
preparation. Database access,migrations,grants,fixture/status changes and test
campaign replays are prohibited. Preserve all retained databases,the isolated
acceptance target,.env,existing catalogue/126 approved media and prior evidence.

Native evidence remains the completed99-check authenticated MariaDB campaign and
218 tests/3,094 assertions at10:45:20 UTC. The subsequent presentation milestone
passed334 focused browser checks and187 database-disabled tests/2,954 assertions;
all6 approved Edit captures remained byte-identical. These are distinct results,
not new executions in this checkpoint. The latest actual DB preservation proof is
still10:45:20 UTC; no database verification is implied by file preservation checks.

Production and retained-database activation are NOT approved. Product publication,
payments,checkout,real notifications and other uncompleted operations remain
disabled. The public8052 READ ONLY preview cannot authenticate sellers;the prior
isolated8047 runtime is stopped. No new server or manual session is authorized.

Exclude .env/credentials,all storage/app/private artifacts,backups/dumps,uploads,
sessions/logs/cache/compiled views,bootstrap manifests,vendor and node_modules.
Local disposable account names,identity/counter mappings and executed provisioning
SQL are retained only in private evidence. Portable synthetic unit-test fixtures
are source code,not exported local account records or working credentials. The
original documentation was preserved privately before this publication cleanup.

Focused checkpoint checks:41 PHP8.4 syntax checks and JavaScript syntax pass;
all50 candidate files pass whitespace checks,including26 untracked files checked
without staging. Candidate additions pass the sensitive-literal/account scan.
All18 backend files match native source pins;accepted UI/test source is unchanged,
so prior campaigns remain applicable and were not replayed. File hashes preserve
.env,index,240 original runtime/media files and30 final management screenshots.
This is source/file evidence,not a fresh database preservation check.

Commit order is1→2→3. Group1 adds default-OFF backend/schema/route capabilities;
group2 supplies their translated views/assets;group3 supplies the focused tests
and accepted-scope records. Treat the three as one reviewed checkpoint;do not
activate or deploy an intermediate group. Migration023 is SOURCE ONLY in this
checkpoint;including its definition does not authorize execution anywhere.

### Proposed commit1 —18 files

`feat(seller): add secure draft products, private media and audited stock`

```text
app/Http/Controllers/Admin/ProductReviewController.php
app/Http/Controllers/Auth/AdminSessionController.php
app/Http/Controllers/Seller/ProductController.php
app/Http/Middleware/EnforceMarketplaceRouteBoundary.php
app/Models/DraftProductMedia.php
app/Policies/ProductPolicy.php
app/Providers/AuthServiceProvider.php
app/Services/AdminProductReview.php
app/Services/DraftProductMediaStore.php
app/Services/ProductInventory.php
app/Services/SellerDraftProducts.php
app/Services/SellerProducts.php
app/Support/DraftProductImage.php
app/Support/DraftProductInput.php
config/filesystems.php
config/seller_products.php
database/migrations/2026_11_28_000023_add_private_draft_product_support.php
routes/seller.php
```

### Proposed commit2 —18 files

`feat(ui): add approved seller and read-only admin product management`

```text
public/assets/css/draft-products.css
public/assets/js/draft-products.js
resources/lang/en/draftproducts.php
resources/lang/fr/draftproducts.php
resources/views/auth/stage16/admin/layout.blade.php
resources/views/auth/stage16/admin/products/index.blade.php
resources/views/auth/stage16/admin/products/show.blade.php
resources/views/seller/stage19/form.blade.php
resources/views/seller/stage19/index.blade.php
resources/views/seller/stage19/layout.blade.php
resources/views/seller/stage19/show.blade.php
resources/views/seller/stage19/partials/draft-detail.blade.php
resources/views/seller/stage19/partials/history.blade.php
resources/views/seller/stage19/partials/images.blade.php
resources/views/seller/stage19/partials/inventory.blade.php
resources/views/seller/stage19/partials/management.blade.php
resources/views/seller/stage19/partials/notices.blade.php
resources/views/seller/stage19/partials/product-status.blade.php
```

### Proposed commit3 —14 files

`test(seller): document accepted draft workflows and add focused regressions`

```text
tests/Feature/SellerDraftProductTest.php
tests/Feature/Stage17AuthorizationBoundaryTest.php
tests/Feature/Stage18SellerBoundaryTest.php
tests/Support/DraftProductFixture.php
tests/Unit/DraftProductMigrationTest.php
tests/Unit/Stage19FoundationTest.php
tests/draft-products-bootstrap.php
tests/README.md
design/admin-reference-notes.md
design/seller-reference-notes.md
docs/SELLER_DRAFT_PRODUCTS.md
docs/ENGINEERING_STATE.md
docs/PRODUCTION_ROADMAP.md
docs/CHATGPT_PROJECT_HANDOFF.md
```

**ONE next action:** obtain owner authorization to stage the exact groups and make
the three local commits. Pushing remains separately unauthorized. Before staging,
recheck the allowlist,source hashes,secrets/exclusions and actual index.

## Final product-management UI refinement — historical verification,2026-11-28

Owner has visually APPROVED the English/French Edit Draft design. This bounded
continuation refines the remaining existing product-management views; the isolated
native backend acceptance remains historical and was not replayed. ZERO subagents.

- Live Seller list keeps the approved card/table layout and working current-page
  search/sort/pagination/create/edit links. Consistent Draft badges replace plain
  status text; unsupported metrics,disabled filters/import/export and technical
  backend explanations are hidden. Counts describe only the current page.
- Existing product-detail anchors now provide progressively enhanced Details,
  Images,Inventory and History panels,with keyboard tab navigation. No routes or
  server capabilities were added. Without enhancement the sections remain ordinary
  anchored content. Secure private image endpoints and all native form actions,
  payload fields,CSRF/revision/idempotency handling are unchanged.
- Images have thumbnail cards,dimensions,Replace shortcuts,existing Remove forms,
  an organized add/replace upload area,requirements and per-field validation feedback.
  There is NO primary-image setting in current authorized metadata,so none is
  fabricated. The blue thumbnail is the existing80×60 synthetic acceptance image.
- Inventory displays the provided current quantity and positive/negative guidance.
  A clearly labelled,unsaved estimate uses only that displayed value and the typed
  delta; it never submits a new balance or changes server stock rules. Reason,
  preview and action layout are improved. History retains every passed audit value,
  reason,timestamp and row order,with signed adjustment indicators and Account#ID
  labels. No actor names were invented or fetched.
- Native Admin product review uses existing green Admin components,a read-only
  notice,product/store sections,private thumbnails and organized stock history.
  Unsupported header actions/search are hidden only on actual review views. Store
  names come from the existing DTO; category names are not supplied there,so the
  honest fallback is Category#ID. No new query or identity lookup was added.
- Existing French labels already use Vendeur; the presentation fixture's English
  Seller placeholder is now localized on these views. Actual account names/statuses
  are unchanged. Dashboard and unrelated pages retain their original branches.

At14:09:10 UTC,334 focused Chrome checks passed across5 interfaces × EN/FR ×
1440/768/375. Zero console/page/network errors and zero POST requests. Coverage
includes search/sort,private images,replace selection,upload transport/feedback,
stock estimates/invalid ranges,payload invariants,original audit values,keyboard
navigation,read-only states and no page overflow. Six additional Edit captures are
byte-identical to the six approved screenshots. Current regressions:187 database-
disabled source/route tests,2,954 assertions,all passing. No SQLite/native suite was
replayed. The source-only renderer produced14 real-Blade fixtures with zero native
connections; browser GETs were fulfilled from an exact local file map. No HTTP
server,login,credentials,database operation or new framework. These screenshots
are labelled fictional presentation evidence,not new authenticated acceptance.
The design detector reports advisory palette/type/radius comparisons against the
homepage map only; existing Seller/Admin component scales are intentional. No
global design/skill configuration was repaired or changed.

New private screenshots: storage/app/private/product-management-ui-20261128/screenshots/
- products-{en,fr}-{1440,768,375}.png
- images-{en,fr}-{1440,768,375}.png
- inventory-{en,fr}-{1440,768,375}.png
- history-{en,fr}-{1440,768,375}.png
- admin-review-{en,fr}-{1440,768,375}.png
- approved-edit-{en,fr}-{1440,768,375}.png (comparison captures,unchanged design)

The30 management images are full-page captures,including the requested five
desktop views and mobile Images/Inventory/Admin Review. The six comparison captures
and all old native/UI evidence are preserved separately. No assets were generated.

Exact UI files in this continuation:
```text
public/assets/css/draft-products.css
public/assets/js/draft-products.js
resources/lang/en/draftproducts.php
resources/lang/fr/draftproducts.php
resources/views/auth/stage16/admin/layout.blade.php
resources/views/auth/stage16/admin/products/index.blade.php
resources/views/auth/stage16/admin/products/show.blade.php
resources/views/seller/stage19/index.blade.php
resources/views/seller/stage19/layout.blade.php
resources/views/seller/stage19/show.blade.php
resources/views/seller/stage19/partials/management.blade.php
resources/views/seller/stage19/partials/draft-detail.blade.php
resources/views/seller/stage19/partials/history.blade.php
resources/views/seller/stage19/partials/images.blade.php
resources/views/seller/stage19/partials/inventory.blade.php
resources/views/seller/stage19/partials/product-status.blade.php
```
Six affected Markdown records: this file,ENGINEERING_STATE.md,PRODUCTION_ROADMAP.md,
CHATGPT_PROJECT_HANDOFF.md,and design/{seller,admin}-reference-notes.md. Main/HEAD
849aee44ef19ceb62379b2944cfa7a0ae5e335c8;50 pending paths,staged0,no commit/push.
All44 entry paths are preserved. The approved form,all backend/security/config/
routes/migrations,.env,index,126 media and original runtime files are unchanged.
The latest actual DB preservation proof is still10:45:20 UTC below; no database
was accessed during either UI milestone. Permanent activation/payment/publication
restrictions remain. ONE next task: owner visual approval of the five refined
interfaces; any fresh authenticated manual session is a separate bounded request.

## Focused draft UI polish — completed; Edit Draft visually approved,2026-11-28

Owner accepted the responsive native screenshots and requested a bounded form
refinement. The Edit/Create draft forms now group product information,descriptions
and category/pricing,show a Draft/Brouillon badge beside the heading,hide unavailable
header search only on those forms,and use clearer save/back actions and private-draft
guidance. FCFA help is seller-friendly; the French intro uses actions instead of
the incorrect commandes. Exact server validation,HTML price bounds,field names,
CSRF/revision handling and all backend/security files remain unchanged.

Edit forms link to the existing product detail route at #draft-images and
#draft-inventory; no separate management GET route or capability was added.
Language links retain the current draft/edit or create destination. Dashboard
and unrelated Seller views keep their existing shell and styles.

UI files changed: resources/views/seller/stage19/{form,layout}.blade.php,
resources/views/seller/stage19/partials/draft-detail.blade.php,
public/assets/css/draft-products.css,and resources/lang/{en,fr}/draftproducts.php.
The approved visual authority remains design/reference-pages/seller/products-orders.png
and the existing Inter/navy/green product-management components. No new assets,
framework,authentication logic or application feature.

At11:50:25 UTC,120 focused Chrome checks passed with zero console/page/network
errors or POSTs. They cover EN/FR1440/768/375 layouts,hierarchy,status,hidden search,
price constraints,keyboard focus,help/status contrast and existing fragment/language
navigation. Ten current Blade views were rendered through the existing isolated
database_access=false profile,with PDO/mysqli/SQLite3 and network connectors disabled;
zero native connections. Browser requests were fulfilled from a local page/asset
map. No HTTP server,login,credential access,database operation or native acceptance
replay occurred. These are labelled fictional presentation fixtures,not fresh
authenticated/native evidence. No full WCAG/performance certification is claimed.

Current source/route regressions:187 tests/2,954 assertions,all passing. The accepted
31 SQLite tests and native database campaign remain historical evidence and were
not replayed under this no-database scope. The mechanical design scan has no blocking
findings;13 advisories compare Seller sizes/status tints against the homepage-only
DESIGN map. Existing Seller type/control scales and a restrained gold Draft badge
are intentional here; the global design system and skill configuration are unchanged.

New screenshots are separate from the six original native captures:
storage/app/private/draft-ui-polish-20261128/screenshots/
- edit-en-1440.png,edit-en-768.png,edit-en-375.png
- edit-fr-1440.png,edit-fr-768.png,edit-fr-375.png
- product-list-en-1440.png,media-management-en-1440.png,inventory-en-1440.png,
  stock-history-en-1440.png,admin-read-only-en-1440.png

The latter images render the existing list/detail/media/stock/history/Admin views
with synthetic acceptance-shaped data; they are not new operational results.
The last actual database preservation check remains10:45:20 UTC below. All three
retained databases and the new acceptance target were not accessed by this UI task.
Permanent flags,.env,126 approved media,old screenshots and native evidence are
preserved. No commit/push. Next: owner visually reviews these11 captures; any fresh
authenticated manual session requires its own bounded runtime preparation.

## Current native acceptance — completed; do not replay

The owner explicitly authorized the exact packet below. ZERO subagents. Fresh
read-only preflight passed at10:34:51 UTC on King/MariaDB10.4.32,127.0.0.1:3306;
the target and both account names were absent. Independent schema/record checks
and DPAPI-encrypted backup read-back matched prior retained evidence before writes.

- Created only the dedicated isolated acceptance database. Separate bounded
  setup and runtime identities were provisioned and independently verified over
  TCP. Setup privileges were limited to that literal schema;runtime privileges
  were restricted to the required tables/columns. Strict sessions,effective
  privileges and denied retained-schema access passed. No global privilege,
  wildcard database access or GRANT OPTION. Exact local accounts and executed
  provisioning details remain in private evidence,excluded from the checkpoint.
- Setup alone created the target, ran business migrations001–023 once, and inserted
  the eight authorized synthetic setup rows. Actual result:22 tables/160 columns,
  23 ledger records. Schema/index/FK metadata and DECIMAL(18,2) were captured;
  the new relationships use RESTRICT. No old starter migration or retained data import.
- One real authenticated loopback Chrome campaign passed99 checks. Both sellers
  created their own drafts; A's one edit, PNG/JPEG replacement/removal/WebP sequence
  and +5 stock operation ran through actual forms. Forged/foreign/invalid/stale
  operations and missing CSRF were refused; replay created no duplicate movement.
  Two independent Laravel/MariaDB workers then applied +2/+3 exactly once. Read-only
  observation proved an actual owned InnoDB LOCK WAIT, not timing-only overlap.
- Final state is exactly41 rows including23 ledger rows. The two fictional
  drafts retained the approved price,stock and revision values. Three media
  records/two tombstones/one active WebP and three attributed stock movements
  matched expectations. Independent comparisons checked every product field,
  identity/profile/category baseline,counter and seller status;nothing was
  restored. Exact local identity/counter mappings remain in private evidence.
- EN/FR product views/forms passed375/768/1440 overflow checks and six screenshots;
  read-only Admin list/detail/media worked in both locales. Actual native public
  home/catalogue/category/search/detail queries exclude the drafts. These functional
  screenshots have no prior pixel baseline; full visual regression, accessibility,
  performance, fault injection and backup restoration are not certified.
- Two ordinary private-helper corrections were made without new mutations: accept
  public detail's intended HTTP404 exception and allow only the hash-pinned existing
  public logo in the isolated router. The original campaign recorded five blocked
  logo403 requests and one expected foreign404 console event; four focused GET-only
  EN/FR auth-page checks then passed with zero network/console errors. Historical
  diagnostic STOP files remain intact. Offline Windows path/ACL failures were fixed
  before SQL through the normal host permission flow; no permission rule was weakened.
- Final fresh regression:218 tests/3,094 assertions, all passing (31 SQLite-only,
  180 database/network-disabled source/security,7 route/template checks). These
  tests are separate from the99 live campaign checks.
- Final read-only preservation at10:45:20 UTC: samassmarketdb7tables/139rows,
  samassmarket_dev_v221/44, samass_stage16_auth_test21/61. Schemas, all captured rows,
  counters/ledgers, relevant objects, pre-existing account/grant metadata and global
  SQL mode match preflight. Encrypted before/after retained backups and the isolated
  final backup passed private read-back verification. .env,126 approved media and
  all240 original runtime/media files remain unchanged. The owned8047 server was
  identity-checked and stopped; MariaDB/user-owned servers were left untouched.

Private credentials, manifests, JUnit, lock/HTTP evidence and screenshots remain
ignored under `storage/app/private/draft-native-20261128/`. No credentials, exports
or real records are in Git. No database/account/record cleanup, restore, existing
grant change, publication/payment/notification/provider operation or production
access occurred. New target/accounts/fixtures remain for owner review. Main/HEAD
849aee44ef19ceb62379b2944cfa7a0ae5e335c8 and43 pending paths are preserved; staged0,
no commit/push. Only this document and the three permanent records changed among
Git-visible project paths in this continuation; application implementation remains pinned.
Private ignored helpers were added under the evidence directory: common.php,
native.php,router.php,verify.php,worker.php,concurrency.php,browser.cjs,
audit-final.php,visual-readonly.cjs,closeout.php,preservation.cjs,final-files.cjs.
They and encrypted credentials/backups are local acceptance artifacts, not a new
application framework or committed runtime. Do not publish the private directory.

## Implemented

- Authenticated own-store draft create/list/detail/edit. Fresh active verified
  client -> approved application -> store is authoritative; browser ownership,
  legacy vendor fields, claiming and transfers are refused. Existing products
  are not adopted into editing. Store/client/application/product/ownership locks
  follow the existing suspension-compatible order; edits use a revision check.
- English/French names and descriptions; existing category selection; whole
  nonnegative FCFA validated as strings, bounded by DECIMAL(18,2)'s 16 integer
  digits. No floating-point currency calculations. Zero is permitted draft
  metadata, not authorization for a free sale. Commercial pricing policy remains
  separate from the physical storage bound.
- Private JPEG/PNG/WebP upload, add/replace/remove. Limits: 2 MiB (matches current
  PHP upload limit), 4096 pixels/side, 8,000,000 pixels, five active images/product.
  Content is inspected, decoded and re-encoded; original names/metadata are not
  retained. Generated UUID keys live only under the private `draft_products` disk.
  Every media read reauthorizes the graph and verifies size/hash. UUID/path checks,
  non-public storage, no-store/nosniff headers and immutable metadata prevent
  browser-supplied paths and cross-store access.
- File rollback callbacks are registered before writing, including outer rollback.
  Replacement/removal tombstones revoke reads and delete old bytes only after
  commit. A deletion failure retains its tombstone/critical diagnostic for scoped
  operator investigation; no sweeping cleanup/retry. Power-loss/file-system-fault
  recovery and operational reconciliation are not certified by these tests.
- Existing ProductInventory is reused: explicit stock-adjuster authority, whole
  units, nonnegative/capped balance, actor/time/before/delta/after/reason, exact
  idempotency replay and conflict handling, conditional balance update plus audit
  insertion in one transaction. No sales/order movements are invented. The new
  HTTP endpoint permits these operations on new editable drafts only.
- Explicitly assigned, enabled Admin reviewers can read managed products,
  authoritative store/account IDs, publication state and stock history. Every
  service read reauthorizes; no approval/publication/rejection/delete/owner-edit
  Admin endpoint exists. Unmapped legacy products are not presented as owned.
- Existing approved Seller/Admin appearance is retained. Only functional forms,
  feedback and links replace completed demo controls. Other dashboards and
  unsupported controls remain unchanged. References stay at `design/reference.png`
  and `design/reference-pages/{customer,seller,admin}/`; no assets were generated.

## Schema and activation dependency — applied only to the new isolated target

A fresh native target requires the approved business migrations001–022 in order
(excluding unrelated Laravel starter migrations), followed by023. No retained
records or uploads are to be copied implicitly. New forward-only migration:
`database/migrations/2026_11_28_000023_add_private_draft_product_support.php`.

1. Add nullable unsigned `seller_product.draft_revision`. Existing rows remain
   NULL and uneditable; no backfill, legacy claim or record update.
2. Create InnoDB/utf8mb4 `draft_product_media`: UUID primary `id`, signed INT
   `produit_id` referencing seller_product with RESTRICT, unique `storage_key`,
   `mime`, unsigned `bytes/width/height`, SHA256, explicit-default `created_at`,
   nullable `deleted_at`, and `(produit_id, deleted_at)` index. `down()` refuses
   automatic destructive recovery. Partial MariaDB DDL must be retained, not retried.

A fully initialized isolated copy has22 tables/160 columns/23 migration records,
verified above. No existing migration, retained database/account/grant, global setting or .env
was changed. Current root .env still points to protected samassmarketdb; never
enable these features there. New write services reject that name and hidden
URL/read/write connection overrides as an additional safeguard.

All permanent feature defaults remain OFF. Native integration needs an approved
target with migration023, GD/fileinfo/private writable storage, strict MariaDB
sessions, an appropriately scoped runtime identity, approved seller identities
and separately assigned stock/reviewer capabilities. Existing C1's read-only
profile is preserved and rejects all eleven new draft/review routes before queries;
do not widen it or replay historical acceptance. No fake seller activation occurs.

Reviewed isolated runtime SQL uses SELECT on the relevant auth,
category, product, application/profile, ownership, movement and media tables;
INSERT on produit/seller_product/product_stock_movement/draft_product_media;
only content/category/price UPDATE columns on produit, stock/revision/time UPDATE
columns on seller_product, and deleted_at UPDATE on draft_product_media.
No runtime DDL, DELETE, DROP, global privileges or GRANT OPTION. Setup/fictional
identity provisioning is separate; never use the administrator as the application.
The exact isolated grants were executed and independently compared with effective
TCP privileges;existing accounts were not changed. Account-specific SQL is retained
only in the private acceptance packet.

## Verification and limits

- PHP8.4.27/PHPUnit12.5.40: 31 isolated SQLite persistence/media tests, 140 assertions;
  180 existing/new source/security/grammar/presentation tests, 1,841 assertions;
  seven actual-Kernel route/template checks, 1,113 assertions. Total unique final
  cases: **218 tests / 3,094 assertions**, errors/failures zero.
- SQLite suite loads only pdo_sqlite under `-n`, disables networking, uses no .env
  or application bootstrap, and uses in-memory records/private temporary files.
  Twelve required migration callbacks execute there; no native ledger is created. Test-only binary ASCII UUID collation
  and REGEXP callbacks do not emulate MariaDB's complete semantics. The new
  migration also compiles with actual Laravel MySQL/MariaDB grammar without PDO.
- Proven: own create/edit, immutable ownership, stale edit rejection, field/price/
  category refusal, suspended/foreign/anonymous denial, private image formats,
  tamper/size/pixel limits, replacement/removal and failed/outer rollback cleanup,
  stock audit/replay/conflicts/failed-audit rollback, explicit Admin authority,
  public detail/home/catalogue/category/search draft exclusion, EN/FR escaping,
  middleware removal denial, actual CSRF rejection, all154 registered boundaries.
- Initial source-only phase did not prove native execution. The current acceptance
  above now proves fresh isolated migration/ledger/FK/DECIMAL, real concurrent
  MariaDB sessions, signed-in browser operations and responsive geometry. Retained
  environment activation and production remain pending;owner functional acceptance
  has now been granted within the isolated scope only.
- During that initial phase browser checks could not run: Chrome QA reported an existing profile lock;
  the browser security policy blocked file:// offline rendering. No browser was
  stopped, security rule bypassed, screenshot claimed or form submitted. Structural
  EN/FR rendering is tested; responsive CSS is provided but geometry is unverified.

Read-only before/after at King/MariaDB10.4.32,127.0.0.1:3306:
samassmarketdb7 tables/139 rows, development21/44, test21/61, development ledger22.
At06:31:36 UTC all captured schema/counters/counts/record fingerprints/ledgers,
inspection grants and global SQL mode matched the 05:41:22 baseline. This does
not certify uncaptured server objects or other accounts' privileges. All retained
test statuses remain represented in the unchanged fingerprints; no restoration.
Private receipts, failed iterations and source renderings remain ignored under
`storage/app/private/draft-products-20261128/`; no secrets/record contents printed.

## URLs and exact next gate

Registered EN paths: `/seller/products`, `/seller/products/create`,
`/seller/products/{id}`, `/seller/products/{id}/edit`, `/admin/products`,
`/admin/products/{id}`; French paths use `/fr` prefix. POST paths and private media
routes are in routes/seller.php. These worked with synthetic authentication at
http://127.0.0.1:8047 during the completed isolated campaign. That owned server is
now stopped; these are not currently available URLs or retained-environment enablement.

**Current next gate:** local staging/commit authorization for the exact groups
above. Owner functional and visual approval is recorded. Prepare a fresh isolated
manual-review session only on separate request. Preserve the isolated target and
its existing records/accounts;do not replay provisioning,migrations or mutations.
Any retained-environment activation, cleanup/account revocation, publication or
another milestone requires separate authorization. Keep all three retained databases unchanged.
Do not jump to publication, checkout, payments or another functional milestone.
Actual browser review also requires an available permitted HTTP preview surface.

Publication, product approval, seller reassignment/deletion, real notifications,
checkout/payments/payouts and other uncompleted operational features stay disabled.
Existing financial/TLS/provider/trusted-total release blockers remain unchanged.

## Completed native execution packet — private evidence only

The executed operation-by-operation provisioning and fixture packet is preserved
in ignored local evidence,including the original pre-checkpoint documentation.
It is deliberately excluded from this source checkpoint:it contains local
disposable-account and identity mappings. Its completed99-check campaign,scope,
preservation outcome and limits are summarized above. Do not replay it. Fresh
runtime/database operations require their own target-specific authorization.

## Original draft implementation inventory —43 paths,historical

This inventory records the initial implementation before the two UI refinements.
The current continuation's exact files and Git state are listed above; private
artifacts remain excluded from Git.

```text
app/Http/Controllers/Admin/ProductReviewController.php
app/Http/Controllers/Auth/AdminSessionController.php
app/Http/Controllers/Seller/ProductController.php
app/Http/Middleware/EnforceMarketplaceRouteBoundary.php
app/Models/DraftProductMedia.php
app/Policies/ProductPolicy.php
app/Providers/AuthServiceProvider.php
app/Services/AdminProductReview.php
app/Services/DraftProductMediaStore.php
app/Services/ProductInventory.php
app/Services/SellerDraftProducts.php
app/Services/SellerProducts.php
app/Support/DraftProductImage.php
app/Support/DraftProductInput.php
config/filesystems.php
config/seller_products.php
database/migrations/2026_11_28_000023_add_private_draft_product_support.php
docs/CHATGPT_PROJECT_HANDOFF.md
docs/ENGINEERING_STATE.md
docs/PRODUCTION_ROADMAP.md
docs/SELLER_DRAFT_PRODUCTS.md
public/assets/css/draft-products.css
resources/lang/en/draftproducts.php
resources/lang/fr/draftproducts.php
resources/views/auth/stage16/admin/layout.blade.php
resources/views/auth/stage16/admin/products/index.blade.php
resources/views/auth/stage16/admin/products/show.blade.php
resources/views/seller/stage19/form.blade.php
resources/views/seller/stage19/layout.blade.php
resources/views/seller/stage19/partials/draft-detail.blade.php
resources/views/seller/stage19/partials/history.blade.php
resources/views/seller/stage19/partials/management.blade.php
resources/views/seller/stage19/partials/notices.blade.php
resources/views/seller/stage19/show.blade.php
routes/seller.php
tests/Feature/SellerDraftProductTest.php
tests/Feature/Stage17AuthorizationBoundaryTest.php
tests/Feature/Stage18SellerBoundaryTest.php
tests/README.md
tests/Support/DraftProductFixture.php
tests/Unit/DraftProductMigrationTest.php
tests/Unit/Stage19FoundationTest.php
tests/draft-products-bootstrap.php
```
