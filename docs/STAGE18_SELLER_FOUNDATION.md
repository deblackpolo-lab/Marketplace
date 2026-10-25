# Stage18A seller-onboarding foundation and Stage18B acceptance plan

Prepared2026-10-25 UTC in canonical
`C:\Users\Nana Kwadwo\Documents\Marketplace`, branch `main`, observed baseline
`98656c20e29b789eda51290a048c62b235b3a42c`. The owner attachment
`a643cc3d-2c17-437d-ad30-8b2afb2083dc` names the older d19680e source checkpoint;
actual98656c2 includes its accepted Stage17 native closeout and takes precedence.
Preserve both checkpoints, all historical source and private execution evidence.

**Stage18A source PASS; full Stage18 PARTIAL pending Stage18B.** Actual current
source tests, independent Security/QA/Frontend review and preservation checks pass.
These are source/mock results, not deployed tables or native seller acceptance.
No SQL, migration, real seller approval, credential/grant, persistent activation,
provider or production operation ran. Stage18B requires separate exact operation
approval; this plan does not authorize execution.

## Source of truth and accepted scope

Read [AGENTS](../AGENTS.md), [team](AGENT_TEAM.md),
[State](ENGINEERING_STATE.md), [Roadmap](PRODUCTION_ROADMAP.md),
[portable Handoff](CHATGPT_PROJECT_HANDOFF.md) and
[Stage17 matrix](STAGE17_AUTHORIZATION_MATRIX.md). Their complete historical
records were read and reconciled with actual repository state before this draft;
the four large records were319,300/101,356/51,335/29,173 bytes respectively at that
audit. New dated evidence supersedes old next-task wording, not historical facts.
Earlier statements that Stage18 was unstarted or needed owner decisions describe
their original cutoffs: this request now adopts the bounded policies below.
Earlier no-restore, no-production and consumed-native-run restrictions remain.

The actual configured Backend, Database, Security, QA, Frontend and Documentation
roles participate in coordinator-assigned waves, maximum three concurrent/no
descendants. Documentation owns only this new file during its assigned window;
the coordinator owns shared records/configuration and integrates final evidence.
Role instructions are coordination rules, not independent OS sandboxes.

Approved business policies:

- Samass Market remains a general English/French multi-vendor marketplace.
- Verified-active native `client` accounts may apply; customer and seller share
  that identity. Applying never creates a separate login or grants seller access.
- Only explicitly authorized enabled native administrators review applications.
  A logged-in administrator or legacy role label alone is insufficient.
- Pending/rejected/suspended applications grant no seller-only capability.
  Approved status also needs explicit activation and continued client eligibility.
- Ownership derives from authenticated client→application→profile, not submitted
  IDs, old serialized sessions, `profil`, `profile`, `roles` or product-owner labels.
- Existing `seller` sales counters are preserved. `produit.fou_id` and
  `produit.client_id` remain distinct and do not establish mutation ownership.
- Product management/deletion, payouts, financial operations, live notifications,
  unresolved `offre` deletion and Stage19 remain closed. No real seller is approved.

## Minimal additive schema: prepared, not executed

Two **singular** tables, both InnoDB, preserve existing signed INT parent keys.
They do not rewrite the eighteen accepted earlier migration sources or backfill
any legacy identity/role. The first eighteen are the existing business/auth definitions;
the two new definitions follow them in order.

| New table | Exact columns and intended meaning |
| --- | --- |
| `seller_application` | `id` signed INT auto-increment primary; `client_id` signed INT NOT NULL; `status` VARCHAR20 NOT NULL default `pending`; nullable signed INT `reviewed_by`; nullable TIMESTAMP `reviewed_at`; nullable TEXT `rejection_reason`; nullable signed INT `suspended_by`; nullable TIMESTAMP `suspended_at`; nullable TEXT `suspension_reason`; nullable framework TIMESTAMP `created_at`,`updated_at`. Eleven columns total. |
| `seller_store_profile` | `id` signed INT auto-increment primary; `seller_application_id` signed INT NOT NULL; `store_name` VARCHAR150 NOT NULL; nullable TEXT `description`; nullable framework TIMESTAMP `created_at`,`updated_at`. Six columns total. |

Application indexes: unique `client_id`; nonunique `(status,id)`, `reviewed_by`,
`suspended_by`. Profile index: unique `seller_application_id`. Four explicit
foreign keys use RESTRICT on update/delete: application.client_id→client.id,
application.reviewed_by→user.id, application.suspended_by→user.id,
profile.seller_application_id→seller_application.id. Existing supporting unique/
nonunique indexes cover these references; no duplicate index is intentionally
added. Review actual MariaDB metadata in Stage18B, not mock expectations alone.

Exactly these new paths, in order:

1. [000019 application migration](../database/migrations/2026_10_25_000019_create_seller_application_table.php)
2. [000020 profile migration](../database/migrations/2026_10_25_000020_create_seller_store_profile_table.php)

The intended isolated upgrade is **17 existing tables +2 =19 total tables**, not
20. Expected totals:135 columns,19 primary indexes,35 secondary indexes (old30
plus five), four new RESTRICT foreign keys and20 migration-ledger rows. If fresh
auth-test preflight confirms the accepted18 entries/all batch1/next19, the two
new entries should be IDs19–20/batch2/next21. These are future acceptance targets,
not actual native results or permission to repair an unexpected ledger.

The migrations' down methods are destructive source declarations, not authorized
recovery commands. Never execute them automatically after partial MariaDB DDL.

## Authority, ownership and state transitions

[config/seller.php](../config/seller.php) sets literal safe defaults:
`onboarding_enabled=false`, `activation_enabled=false`, `reviewer_ids=[]`.
No environment variable automatically assigns reviewers or enables these flags.
Ordinary authentication/notification defaults and `.env` remain unchanged.

[SellerApplicationPolicy](../app/Policies/SellerApplicationPolicy.php) requires
exact-boolean auth foundation and onboarding enablement. Customer eligibility
uses the maintained verified-active `Client` policy. Reviewer eligibility requires
an actual enabled `Administrator`, canonical positive signed-INT ID and membership
in the trusted configuration list; malformed lists deny. The default empty list
grants nobody review authority. Client/admin IDs occupying the same numeric space
are not interchangeable identities. Public users cannot assign this capability.

[SellerOnboarding](../app/Services/SellerOnboarding.php) contains the bounded
operations, using native transactions and row locks, with no automatic retries:

| Operation | Required authority and resulting state |
| --- | --- |
| Own application/status | Fresh eligible client; application query scoped by authenticated client ID. Customer response projects only application id/status and its own profile id/store_name/description, excluding reviewer IDs/times/internal reasons. |
| Submit | Fresh eligible client locked before writing; existing application conflicts409. One transaction inserts the pending application plus its profile. The unique client index also prevents duplicate submission. No second current application or legacy backfill. |
| Reviewer list/detail | Enabled trusted administrator, explicit Gate/policy, freshly reloaded; canonical target ID. The review collection contains applications across statuses, ordered newest first/paginated20. No customer-owned route becomes an administrator list. |
| Pending→approved | Fresh trusted reviewer, pristine pending record, matching locked client/application/profile; the client must still be verified-active at the actual lock. Review identity/time are set by the service, never request fields. |
| Pending→rejected | Same authorized review/locked pristine record; required reason, maximum1,000 characters. An inactive client may be rejected without granting seller authority. Approval metadata is not overwritten later. |
| Approved→suspended | Same trusted reviewer and locked coherent approved record; required reason. Separate suspension identity/time/reason preserve prior review metadata. Suspension is allowed for an inactive client and prevents further seller-only profile operations. |
| Own profile read/edit | Activation flag true, fresh verified-active client, fresh coherent approved application and linked own profile, explicit native policy. Updates write only store_name/description. Pending/rejected/suspended or foreign application/profile IDs never substitute for this chain. |

All mutations use consistent reviewer/client/application/profile locking where
applicable. Review/suspension and profile edits serialize on the client/application
chain. This is implemented source ordering, **not native deadlock/concurrency
acceptance**. Final stored statuses and lock behavior need real MariaDB tests.

The application state column is a compatibility string; no speculative database
enum/CHECK is introduced. Unknown, inconsistent or metadata-spoofed states deny
capability. No overwrite, resubmission after rejection, reactivation after
suspension, transfer or deletion lifecycle is implemented. These require separate
business decisions rather than an implicit retry of submission/review.

Profile input validates required store_name≤150 and optional description≤2,000
characters with disallowed control-character checks. Writes explicitly project
only these fields. Owner/application IDs, roles/statuses, enablement and review/
suspension metadata are prohibited input. Decision requests accept only their
review decision/reason; service-generated identities/timestamps are authoritative.
An approved application is not automatic activation: profile operations additionally
require the separately default-false activation flag. Existing nine Stage17
business-management/seller-activation Gates remain denied; no product/payment
operation is reopened by these onboarding policies.

## Eight new localized route contracts

[routes/seller.php](../routes/seller.php) is required only inside the existing
locale group. All eight routes require auth response protections, auth foundation,
seller-onboarding middleware and the common action/effective-middleware boundary.
Missing/excluded protection on a known alias must still fail closed. The existing
matched-event fence continues to reject unreviewed/package/diagnostic actions.

| Method | Path, without existing locale prefix | Controller action | Further requirements |
| --- | --- | --- | --- |
| GET/HEAD | `/seller/application` | `Seller\ApplicationController@show` | Client guard, session/status, `seller.application` throttle; own projection. |
| POST | `/seller/application` | `Seller\ApplicationController@store` | Same plus web CSRF, validated pending submission. |
| GET/HEAD | `/seller/profile` | `Seller\StoreProfileController@show` | Client guard/session/status, `seller.profile` throttle and activation/approved ownership policy. |
| POST | `/seller/profile` | `Seller\StoreProfileController@update` | Same plus CSRF, whitelisted own edit and locked eligibility. |
| GET/HEAD | `/admin/seller/applications` | `Admin\SellerReviewController@index` | Admin guard/session/enabled, `can:review-seller-applications`, `seller.review` throttle. |
| GET/HEAD | `/admin/seller/applications/{id}` | `Admin\SellerReviewController@show` | Same plus canonical target and review policy. |
| POST | `/admin/seller/applications/{id}/decision` | `Admin\SellerReviewController@decision` | Same plus CSRF and locked one-time pending decision. |
| POST | `/admin/seller/applications/{id}/suspend` | `Admin\SellerReviewController@suspend` | Same plus CSRF and locked approved→suspended transition. |

Named per-minute throttles in the current source are application10, profile60,
review30, using the relevant guard identity and IP. Neither a route count nor
prepared middleware proves native request acceptance. With defaults false the
onboarding middleware refuses before onboarding queries; missing tables must not
be worked around by enabling flags or running all migrations.

## Source map and locked UI

| Source | Bounded responsibility |
| --- | --- |
| `app/Models/SellerApplication.php`, `SellerStoreProfile.php` | Explicit singular tables, guarded attributes, linked client/application/profile; review metadata hidden from ordinary serialization. |
| `app/Policies/SellerApplicationPolicy.php`, `SellerStoreProfilePolicy.php` | Trusted reviewer/eligible client, state coherence, explicit own-profile capability; unsupported mutation abilities deny. |
| `app/Services/SellerOnboarding.php` | Native validation, fresh identities, transactions, fixed lock order, one-time review/suspension and owner-derived writes. |
| `app/Http/Controllers/Seller/{ApplicationController,StoreProfileController}.php`, `Admin/SellerReviewController.php` | Bounded validated request projections and existing-style view responses. |
| `app/Http/Middleware/EnsureSellerOnboardingAvailable.php`, `config/seller.php` | Literal default-off feature flags and empty trusted reviewer list. |
| `routes/seller.php`, existing web include, Kernel/provider/common boundary changes | Eight localized routes, native policy/Gate registration, throttles and mandatory effective middleware contracts. |
| Four `resources/views/seller/stage18/` views and `resources/lang/{en,fr}/sellerstage18.php` | Essential application/status, profile, review list/detail forms; existing auth layout/local assets and34 matching locale keys. |
| Dedicated `phpunit.stage18.xml`, bootstrap and explicitly listed Stage18 tests | Source/mock-only validation; final actual commands/counts belong in permanent closeout. No stock/native discovery or destructive reset trait. |

The existing246 tracked UI files are locked; no old template, asset, navigation,
branding or responsive layout is assigned for redesign. Four new forms reuse the
existing auth layout/classes. Source/compiled rendering and independent Frontend/
QA review are distinct from native browser or pixel acceptance. No such Stage18B
runtime result is asserted here.

## Stage18B: exact proposed native acceptance and approval gate

The next milestone requires separate owner authorization. Its only proposed
write target is **existing `samass_stage16_auth_test`**, King/MariaDB10.4.32 at
TCP127.0.0.1:3306, PHP8.4.27/Laravel13.38.0. `samassmarketdb` and
`samassmarket_dev_v2` remain strictly unchanged. No new database/account,
privilege widening, global setting or administrator migration fallback is proposed.

The owner must explicitly approve all of these bounded operations before any
native write; source completion does not authorize them:

1. **Fresh qualified preflight/preservation:** inspect actual Git/HEAD/migration
   hashes, all three database schemas/objects/counts/ordered typed records/counters/
   ledgers, server/version/TCP identity, actual restricted account/grants and no
   competing writers. Verify accepted Stage17 counter advancement; do not demand
   the older counters or reset them. Stop any unexpected state. Privilege-filtered
   invisibility is not authoritative object absence.
2. **Private recoverable baseline and independent verification:** read-only backup
   of the entire current auth-test schema/records/ledger/counters outside Git,
   privately checked Windows owner/ACL/reparse paths, independently captured
   manifest/full lossless content and archive re-read/hash verification before DDL.
   Clearly distinguish verified source equality from any unexecuted restoration.
   Protected/development snapshots must remain equal to their fresh baselines.
3. **New minimal process profile:** ordinary Laravel config/bootstrap/ConsoleKernel,
   one exact scoped PDO per process/request, private runtime/key/sessions/cache/views, native fake mail/
   notifications and outbound HTTP denial. Verify cached and alternate URL/socket/
   replica/environment/config sources cannot redirect. The ONLY writing principal
   is existing `samass_stage16_test@127.0.0.1`: global USAGE and only
   SELECT/INSERT/UPDATE/DELETE/CREATE/ALTER/INDEX on the escaped literal
   `samass_stage16_auth_test`, no GRANT OPTION, roles, other-database or global
   privileges. Verify actual grants and FK authority; do not automatically add
   REFERENCES or any privilege. Missing authority means stop and propose exact
   minimal changes for separate approval. Concurrent workers each need their own
   independently verified sole PDO; they cannot share a process-local transaction.
   Do not
   repin/replay consumed Stage16/17 native profiles, approvals or launchers.
4. **Exactly one two-path migration invocation:** apply only000019 then000020 on
   the existing isolated target with `--database=mysql --no-interaction` through
   the verified private profile. Require all six strict SESSION modes on the
   actual writing connection before first DDL and every verified connection:
   ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,
   ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION. Global mode unchanged.
   No default discovery, first18 replay, schema import, --seed, --force, --step,
   down/reset/fresh/refresh/wipe or migration retry. The migrations ledger alone
   is not proof that every CREATE/index/FK succeeded.
5. **Independent schema/ledger acceptance before fixtures:** verify19 total
   tables/135 columns/19 primary/35 secondary indexes, exact four RESTRICT FKs,
   nullable/default/length/sign/type/collation definitions and two ordered ledger
   additions; original18 entries, records and existing business counters unchanged
   by schema installation. Verify no unapproved objects/tables or identity seeds.
6. **Only specified fictional process-local authority and fixtures:** choose private
   fictional reviewer/customer identities on auth-test only. Explicit trusted
   reviewer list and auth/onboarding/activation booleans are process configuration
   for acceptance; no real reviewer assignment or persistent `.env`/flag change.
   Use maintained Hash and no legacy role/profile mapping. Predeclare minimal
   canonical-positive IDs, transaction fixture writes and expected monotonic
   counter advances. Protect pre-existing records; verify actual rollback/cleanup
   and preserve diagnostics. Rollback does not reset AUTO_INCREMENT automatically.
7. **Positive and negative native/real HTTP acceptance:** client submission+profile
   atomicity/uniqueness; fresh pending status; trusted reviewer approval/rejection;
   inactive-client approval denial but permitted rejection/suspension; status
   metadata coherence; terminal duplicate/reapply/reactivate refusal; approved own
   profile read/edit with activationtrue and denial when false; foreign IDs/query
   substitution; guard collision, unauthorized/self-client review, spoofed fields,
   suspended access, CSRF, limits and escaped English/French rendering. Verify
   concurrent submission, review conflict and suspension versus profile update
   using native transactions/locks; do not describe source mocks as race proof.
   Before native approval/execution, specify a reviewed barrier/fixture-visibility
   protocol and exact rows/IDs for each concurrent worker. A separate PDO cannot
   see uncommitted fixtures. Any temporary fixture COMMIT and exact row-level
   DML cleanup needed for shared visible race fixtures require EXPLICIT owner
   approval, separate from ordinary fixture transaction rollback; do not infer it
   from this plan or broaden cleanup to old records, tables or databases.
8. **Real browser/public preservation and independent review:** bilingual desktop/
   mobile forms/status/review/profile plus existing public catalogue/popup/locale
   regression on loopback only. State precisely how each HTTP connection sees
   only its approved fictional fixtures and verifies rollback; do not assume a
   separate browser PDO sees another process's uncommitted data. Security and QA
   independently review actual native/browser/fixture preservation, and Frontend
   confirms the locked design. Stop owned processes and privately retain evidence.
9. **Final qualified read-only acceptance:** original/protected and development
   full schema/records/counters/ledger/objects identical to preflight; isolated
   target has only the approved two-table/FK/ledger delta and declared counters,
   original rows unchanged and no retained transient fixture writes. Verify exact
   grants/global mode/logging, source/runtime/.env preservation and stopped server.
   Publication remains subject to exact-file independent source/data/security
   review; no future checkpoint hash is supplied by this plan.

This is an acceptance plan using standard Laravel facilities, not authority to
build another migration framework. Optional table/database/account cleanup is
**not authorized**. Exact fixture transaction rollback is normal approved test
handling; dropping newly migrated tables or restoring the archive is a different
target/operation decision.

## Stop, recovery and remaining decisions

Before first DDL, any baseline/grant/identity/strict/configuration/object/backup
failure stops without writes. After DDL starts, the first unexpected database
failure stops the affected workflow and retains new tables, completed statements,
ledger prefix, backup and diagnostics. MariaDB DDL is not rolled back by an outer
transaction. No automatic down/drop, database recreation, ledger repair, restore,
counter reset, retry, privilege widening or administrator fallback. A specific
forward repair or destructive restore requires a new reviewed target/operation
approval after examining actual partial state. Preserve prior failure receipts.

Remaining owner decisions beyond this bounded source foundation: assigning real
reviewers; resubmission and reactivation/appeal rules; public store presentation,
business/KYC/privacy retention; authoritative product/vendor ownership; financial
and payout capabilities. Keep their unapproved operations denied. Stage18B native
acceptance may enable flags only within its separately approved fictional process;
it is not automatic operational seller activation or permission for Stage19.

## Verified Stage18A source evidence and checkpoint

The actual configured Backend, Database, Security, QA, Frontend and Documentation
roles completed bounded work in waves, maximum3 concurrent/no descendants. The
coordinator integrated shared files, collected every result and reviewed all
source changes. Final Security source review found no essential blocker; QA's
independent run and the coordinator's rerun both passed137 tests/2,005 assertions.
Both-owner reads/updates and forgery denial are SERVICE tests; the two-owner
ordinary Kernel case proves separate synthetic sessions and query isolation.
The existing Kernel lifecycle also tests one owner's update. No native HTTP/SQL
identity or transaction/race proof is inferred from these synthetic fixtures.

Exact safe profiles with PHP8.4.27 in canonical Marketplace:

| PHPUnit configuration | Tests | Assertions | Result |
| --- | ---: | ---: | --- |
| phpunit.stage18.xml | 137 | 2,005 | PASS, coordinator exit0/14.008s and independent QA exit0. |
| phpunit.stage15.xml --testsuite Stage15Pure | 924 | 8,093 | PASS. |
| phpunit.stage16.xml --testsuite Stage16Pure | 175 | 2,179 | PASS. |
| phpunit.stage16c.xml --testsuite Stage16CSource | 144 | 1,277 | PASS. |
| phpunit.stage17.xml --testsuite Stage17Source | 127 | 1,401 | PASS. |
| Total source/pure | 1,507 | 14,955 | PASS; no stock/native discovery. |

Twenty-seven changed/new non-Blade PHP sources lint. All four new Blade templates
compile/parse; both locale files have34 matching keys. Dedicated XML/XSD and
whitespace checks pass. Additional independent inert MariaDB grammar check passed
32 assertions across11 prepared SQL strings, not real database statements.
The actual route collection now has129 application declarations plus3 denied
package routes =132. Existing Stage16/17 tests were surgically updated to require
the new effective protections/exact eight action contracts, not to bypass fences.

QA found one genuine integration issue: the global storefront composer attempted
business-table reads for static seller forms. Its existing auth-view exclusion now
also excludes seller.stage18.* only. Regression/source tests pass after this fix.
Synthetic fixture corrections and earlier failed test receipts are retained as
source-test diagnostics; no native database failure, recovery or repair occurred.

All246 original UI files match their fresh private hashes, aggregate
852fb94c3e43ed836b2dba9a38f7735660a54c7a5a8e02f25052fb479af33864.
Frontend reviewed actual escaping, CSRF, limits and action visibility; QA renders
both locales, including approved-only suspension and terminal states with no
mutation forms. Existing assets/screens/layouts were not changed. No Stage18
browser, pixel, accessibility, native constraint or concurrency claim is made.

The baseline manifest covers452 source/local-configuration paths. Only eleven
existing source/test/documentation files are intentionally modified; all other
original paths, including .env, eighteen earlier migration definitions, dependencies,
AGENTS and agent configuration, match. All80 original runtime files and their
private copies match; no runtime addition or test server. Source-only constants,
denied connection factories, PDO throwers and inert recording grammar prevent
actual database access. There was NO native inspection or DB fingerprint capture;
Stage17 receipts are historical. Authentication/notifications stay OFF; seller
onboarding=false/activation=false/reviewers=[] remain literal safe defaults.

Private preservation/context/test evidence is under the Stage18A directory named
in ENGINEERING_STATE. No credential, session, customer record or backup content is
included in this checkpoint. Exact37-file manifest follows (26 new,11 modified).
The owner's conditional checkpoint prerequisite is independent source acceptance;
inspect the containing Git/remote revision for actual publication status rather
than assuming a future self-referencing commit hash. Stage18A source completion
does not complete Stage18 or authorize the native operation plan above.

## Exact Stage18A changed-file manifest


```
app/Http/Controllers/Admin/SellerReviewController.php
app/Http/Controllers/Seller/ApplicationController.php
app/Http/Controllers/Seller/StoreProfileController.php
app/Http/Kernel.php
app/Http/Middleware/EnforceMarketplaceRouteBoundary.php
app/Http/Middleware/EnsureSellerOnboardingAvailable.php
app/Models/SellerApplication.php
app/Models/SellerStoreProfile.php
app/Policies/SellerApplicationPolicy.php
app/Policies/SellerStoreProfilePolicy.php
app/Providers/AppServiceProvider.php
app/Providers/AuthServiceProvider.php
app/Services/SellerOnboarding.php
config/seller.php
database/migrations/2026_10_25_000019_create_seller_application_table.php
database/migrations/2026_10_25_000020_create_seller_store_profile_table.php
docs/CHATGPT_PROJECT_HANDOFF.md
docs/ENGINEERING_STATE.md
docs/PRODUCTION_ROADMAP.md
docs/STAGE17_AUTHORIZATION_MATRIX.md
docs/STAGE18_SELLER_FOUNDATION.md
phpunit.stage18.xml
resources/lang/en/sellerstage18.php
resources/lang/fr/sellerstage18.php
resources/views/seller/stage18/admin-index.blade.php
resources/views/seller/stage18/admin-show.blade.php
resources/views/seller/stage18/application.blade.php
resources/views/seller/stage18/profile.blade.php
routes/seller.php
routes/web.php
tests/Feature/Stage17AuthorizationBoundaryTest.php
tests/Feature/Stage18SellerBoundaryTest.php
tests/stage18-bootstrap.php
tests/Support/Stage18SellerFixtures.php
tests/Unit/Stage16AuthRouteBoundaryTest.php
tests/Unit/Stage18SellerFoundationTest.php
tests/Unit/Stage18SellerMigrationTest.php
```
