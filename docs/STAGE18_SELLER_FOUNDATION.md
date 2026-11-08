# Stage18A seller-onboarding foundation and Stage18B acceptance plan

## Current Stage18C source preparation and execution gate (2026-11-08 UTC)

The owner authorized Stage18C **SOURCE PREPARATION**, safe source tests and
independent reviews after the bounded MariaDB recovery. Database migrations,
grants/accounts, seller fixtures, native/browser execution and persistent seller
activation remain outside this authorization. This record supersedes the older
Stage18C next-task wording below; all historical results and consumed approvals
remain preserved.

Canonical workspace: `C:\Users\Nana Kwadwo\Documents\Marketplace`, branch `main`.
Observed source-preparation HEAD:
`354348df04113a3cfe69e45fcea7ce6ca68b543c`. This three-document recovery checkpoint
was committed and pushed normally; local and remote main were independently read
and matched on2026-11-08 UTC. Stage18C source preparation is complete in the working
tree and remains uncommitted/unpublished. Its final containing revision must be inspected in Git;
do not invent a future commit hash.

### Recovery baseline and verification limits

The accepted November8 recovery evidence in [State](ENGINEERING_STATE.md) records
one `mysql.proc` QUICK repair returning statusOK without warnings, then readable
matching empty routine inventories and seven consistent observable accounts.
All three marketplace databases matched their accepted logical schema, index,
record, ledger, counter and relevant object baselines. Existing private backups
and evidence remain preserved. Historical account/routine survival, full physical
health and backup restorability are not established by that result. No recovery
repair or database inspection was repeated for this documentation assignment.

The retained development baseline is `samassmarket_dev_v2` on
King/MariaDB10.4.32/TCP127.0.0.1:3306:17 tables,118 columns,17 primary and30 secondary
indexes,18 migration entries and28 total records. These comprise seven fictional
storefront records, two fictional clients, one fictional administrator and18
ledger rows. Client/user next counters are3/2; migrations next19. Both seller tables
are absent. Protected `samassmarketdb` and retained `samass_stage16_auth_test`
remain preservation targets, never substitute execution targets. These are
accepted retained observations, not a fresh Stage18C database preflight.

### Prepared source contract and source map

| Source | Current preparation responsibility and limits |
| --- | --- |
| `app/Support/Stage16DevelopmentProfile.php` | Optional explicit `seller_integration` boolean, defaultfalse; separate `seller_activation_enabled=false` and `seller_reviewer_ids=[]`. Reviewer IDs require a distinct canonical positive signed-INT list. Setup rejects activation/reviewer assignment. Seller-mode runtime enables onboarding only inside that process, keeps notifications OFF, and retains mail/notification fakes and outbound HTTP denial. No persistent config edit or database execution. |
| Same profile, `sellerMigrationPaths()` / `migrationArguments()` | Seller setup selects only000019 then000020. Historical authentication defaults and16–18 selector remain available; no automatic execution/replay. |
| Same profile, exact grant verifier | Explicit seller runtime mode requires the existing narrow auth/storefront map plus exactly the two seller-table column-scoped deltas below. Missing/broad/ownership/id/DELETE/DDL/extra-table grants deny. Setup retains its separate four database privileges. The runtime principal must not be reused as setup. |
| `app/Support/Stage16DevelopmentBackup.php` | Explicit `capture($pdo, true)` selects fixed authenticated pre-seller format `samass-stage18c-preseller-v1`:17 tables/118 columns/18 ledger entries/28 records, auth uniqueness and preserved counters. Token table uses email primary ordering and a null auto-increment counter. Historical default remains the16-table pre-auth contract. Reads use an already supplied approved PDO; no connection/SQL authority is created. |
| `app/Support/Stage16BackupVerifier.php` | Explicit `sourceSnapshot($pdo, true)` independently reads reversed rows/columns and metadata through a different inventory path, compares typed full content, and rereads the private archive/manifest. Receipt retains `hidden_objects_verified=false`, `native_provenance_asserted=false`, `restoration_tested=false`; visible metadata absence is not qualified DBA completeness or restoration proof. |
| `tools/stage16c-dev.php` | Existing `--check` plus explicit seller `--check-seller`; source hashes/readiness only. Neither CLI option connects, migrates, grants or authorizes execution. |
| `phpunit.stage18c.xml`, `tests/Unit/Stage18Development{Profile,Backup}Test.php`, explicit historical development tests | Dedicated source-only profile/privilege/backup/CLI regression coverage using connection refusal and constructor-free PDO doubles, including token email/null counter, auth unique indexes, typed tinyint, fixed ledger, archive tampering and unsafe settings. Verified results are recorded below. |
| `tests/Feature/Stage18DevelopmentRenderingTest.php` | QA-owned real Laravel Kernel configuration/rendering checks with synthetic identities/data and denied database connections. Bilingual forms, guest/reviewer boundaries and disabled-mode refusal are source-process evidence; no native PDO, actual browser or database acceptance is implied. |
| Existing seller policies/service/controllers, `config/seller.php`, views/locales/routes | Preserved Stage18A/B application contracts. Committed seller defaults remain false/false/[]; the existing customer identity, direct localized routes, native policies and locked visual design remain the integration surface. No new business capability, navigation link, UI redesign or Stage19 implementation. |

**Source preparation PASS (2026-11-08 UTC):** independent QA ran the dedicated
`Stage18CSource` suite under PHP8.4.27: **215 tests/1,967 assertions PASS**. This includes
new profile44/196, new backup17/229 and new process/Kernel rendering6/246 coverage;
the historical backup50/269 also passes. The coordinator freshly ran unchanged
`Stage18Source`: **255 tests/2,352 assertions PASS**, including compiled Blade
rendering and existing lifecycle/authorization regressions. The source-only CLI
returned the two exact migration hashes without app bootstrap/DB connections;
PHPUnit XML-XSD and whitespace checks passed. Security independently accepted the
actual implementation/proposal with no new blocking finding. Frontend verified
all252 tracked resources/public files byte-identical to the checkpoint (plus166
narrow frontend files),34 EN/FR seller keys matching/nonempty, no redesign needed.
All six configured specialists participated in bounded waves/max3/no descendants.
Stage18B's94 browser cases/618 assertions/186 requests remain historical evidence;
they were NOT rerun or relabelled as dev_v2 acceptance. No database connection,
actual backup capture, migration, grant, fixture write, server or browser was run
for this source preparation. Private runtime/archives in tests contained synthetic
data and were removed. Future live runtime readiness and restoration are untested.

### Exact proposed dev_v2 migration and permission delta — NOT executed

Future execution requires separate target/operation approval and fresh gates.
Reverify these unchanged source SHA256 values immediately before any invocation:

| Order / exact migration | SHA256 |
| --- | --- |
| `database/migrations/2026_10_25_000019_create_seller_application_table.php` | `874796420b6a1345f369264be6bbfee4b95b754779ffae708ccc5615ddd936f9` |
| `database/migrations/2026_10_25_000020_create_seller_store_profile_table.php` | `bc30bf33579a3e40034c354b32a75e29c7306b8b07d99b2128f13ff6143cbde6` |

Use the separately approved private setup process, actual scoped setup identity
and verified strict writing PDO; only the standard Laravel arguments below:

```text
php artisan migrate --database=mysql --path=database/migrations/2026_10_25_000019_create_seller_application_table.php --path=database/migrations/2026_10_25_000020_create_seller_store_profile_table.php --no-interaction
```

Retain setup `samass_dev_v2_setup@127.0.0.1` with only its existing exact-schema
SELECT/INSERT/CREATE/ALTER. No added INDEX/REFERENCES is presumed necessary: inspect
the installed Laravel-generated SQL and actual current authority before execution.
A missing grant stops the workflow; it does not authorize a privileged fallback.

Only the following proposed runtime deltas to
`samass_dev_v2_app@127.0.0.1` require separate grant approval/execution by an
authorized grant administrator; no new principal or automatic grant operation:

```sql
GRANT SELECT,
 INSERT (`client_id`, `status`, `reviewed_by`, `reviewed_at`, `rejection_reason`,
         `suspended_by`, `suspended_at`, `suspension_reason`, `created_at`, `updated_at`),
 UPDATE (`status`, `reviewed_by`, `reviewed_at`, `rejection_reason`,
         `suspended_by`, `suspended_at`, `suspension_reason`, `updated_at`)
ON `samassmarket_dev_v2`.`seller_application`
TO 'samass_dev_v2_app'@'127.0.0.1';

GRANT SELECT,
 INSERT (`seller_application_id`, `store_name`, `description`, `created_at`, `updated_at`),
 UPDATE (`store_name`, `description`, `updated_at`)
ON `samassmarket_dev_v2`.`seller_store_profile`
TO 'samass_dev_v2_app'@'127.0.0.1';
```

Keep existing auth/storefront grants unchanged. Do not grant seller/client/user
DELETE, seller primary-key INSERT, ownership UPDATE, schema/global rights, roles
or GRANT OPTION to runtime. Existing password-reset-token DELETE is historical
token-repository scope, not authority to clean seller/client fixtures. Confirm
effective privileges are not widened by inherited database/global grants or roles.

Expected after one successful two-path invocation, if the fresh baseline matches:
19 tables/135 columns/19 primary/35 secondary indexes, four exact RESTRICT FKs,
ledger IDs19–20/batch3/next21. Preserve original18 ledger rows and all28 original
records; two ledger additions produce30 total records. Client/user counters stay3/2;
application/profile start1/1. Verify actual DDL, nullability/defaults/types/signs/
indexes/foreign keys and ledger independently; a ledger entry alone proves none of
the other acceptance conditions. No default migration discovery,16–18 replay,
seed/reset/fresh/refresh/wipe/down/force/step or automatic retry.

### Concrete fictional fixture candidate — owner choice still required

The existing enabled fictional administrator1 is a **candidate only** for trusted
reviewer list `[1]` during a named temporary acceptance process. It is not assigned
by this source work or inferred from administrator login. The alternative is no
reviewer authority until the owner explicitly chooses a different exact fictional
identity/protocol. Do not create an additional administrator or select a real one
without approval. Retain both original clients1/2 and their statuses/records.

Proposed shared visible fixture set, subject to fresh counter checks and explicit
owner approval of exactly12 committed synthetic rows on dev_v2:

| Fictional client | Application / profile | Initial state and coherent metadata |
| --- | --- | --- |
| 3, newly verified-active | 1 / 1 | pending; review/suspension metadata null |
| 4, newly verified-active | 2 / 2 | approved; explicit fictional reviewer/time; rejection/suspension metadata null |
| 5, newly verified-active | 3 / 3 | rejected; explicit fictional reviewer/time and non-secret synthetic rejection reason; suspension metadata null |
| 6, newly verified-active | 4 / 4 | suspended; preserved approval reviewer/time plus explicit suspension reviewer/time/reason; rejection reason null |

Each new client has a unique fictional identity and privately supplied Laravel
hash; each application has one synthetic store profile. No passwords, actual email
delivery, customer records or secret values belong in this document/evidence.
Use the existing scoped setup authority only to insert the four approved fictional
clients, outside the web process. Then use the scoped runtime/application service
to create their four pending application/profile pairs and the explicitly chosen
reviewer process to approve/reject/suspend into the table's final states. This
tests the runtime INSERT/UPDATE grants through the existing business service.
Runtime inserts omit primary IDs and verify actual allocated IDs; source grants
do not permit explicit seller primary-key INSERT. Do not alter an existing identity
to manufacture a scenario. These transitions retain the same12 fixture rows and
allocate no additional auto-increment IDs.

At the committed fixture boundary:30 original/post-migration records +12 fixtures
=42 total; next client/user/application/profile/ledger are **7/2/5/5/21**. These are
fixture-phase targets, not permission for later unlimited counter advancement.
Any additional valid or failed INSERT, native uniqueness/submission race or rolled
back insert needs its exact per-case row/ID/counter budget approved before execution.
InnoDB rollback does not restore AUTO_INCREMENT. Prefer update/read-only rollback
branches for already-covered transitions, and reuse Stage18B submission/constraint/
race evidence unless a confirmed integration gap justifies a separately bounded
new case. No counter reset or scenario recreation by implication.

Committed shared fixtures make states visible to independent HTTP/browser/PDO
processes. Native update/decision/suspension branches may run inside a verified
outer Laravel transaction and roll back to the42-record fixture baseline; prove fingerprints
and counters before/after every branch. Never assume another PDO/browser can read
uncommitted fixture or state changes. Any concurrent native test requires distinct
verified connections, a reviewed lock/barrier/visibility protocol and an explicit
approved final-state/retention plan. Expected denial responses are assertions;
an unexpected failure retains actual state/evidence and stops without retry.

**Recommended retention choice:** retain exactly these12 synthetic rows after
acceptance, with the42-record/declared-counter final baseline and private fixture
manifest. Existing setup/runtime accounts have no seller/client cleanup DELETE.
Cleanup is a separate owner alternative: identify the exact authorized cleanup
principal and approve deleting only profiles1–4, then applications1–4, then
clients3–6 (4/4/4), inside one verified child-first transaction. Verify original
records/protected/test targets before COMMIT; expected final count30, counters
remain advanced. Do not add DELETE automatically, use an administrator fallback,
drop tables, delete administrator1 or assume Stage18B cleanup authority transfers.

### Future preservation, native/browser acceptance and stop protocol

1. **Fresh qualification before writes:** confirm canonical HEAD/diff/migration
   hashes; exact King/TCP/server/target/accounts/privileges and quiescence; strict
   actual session modes; schemas/typed records/objects/ledgers/counters for all
   three databases; unchanged global modes/logging and persistent defaults. A
   separately authorized qualified DBA metadata inspection must prove object
   visibility/completeness, including routines/triggers/events/views/checks/FKs/
   partitions. Restricted archive metadata cannot substitute for it. Do not replay
   recovery repairs, old Stage16/17/18B launchers or consumed database approvals.
2. **Fresh complete private backup:** capture all17 development tables, exact DDL,
   typed rows, indexes/counters/18-entry ledger, and independently compare a second
   approved read-only source capture. Verify owner/ACL/no-reparse/private paths,
   archive/manifest reread and hashes. Preserve existing backups. Record qualified
   object proof separately and restoration as untested unless separately executed
   under its own target/operation authorization. Backup verification alone does
   not authorize restoring or certify recoverability.
3. **Migrations, acceptance, grants, fixtures:** apply only the approved two-path
   sequence once, independently accept the19-table/30-record delta, then execute
   only the separately approved grant and fixture steps in the reviewed order.
   Recheck actual runtime PDO/grants before using any seller process. No fixture
   insertion before schema acceptance, no setup credential in the runtime.
4. **Temporary process settings/readiness:** approve `seller_integration=true`,
   activationtrue only for own-profile acceptance, and the exact fictional reviewer
   IDs/lifetime. Notifications remain OFF; fake mail/notifications, blocked outbound
   HTTP, private sessions/file cache/views/runtime/key and strict sole runtime PDO
   are mandatory. Verify all required private runtime children and actual local
   startup before mutations. Changes to `.env`, committed defaults or persistent
   seller operation are excluded. Ordinary flags-off process must still deny.
5. **Native integration delta:** test current PDO target/strict/grant enforcement,
   auth-to-onboarding process configuration, default-OFF and empty reviewer denial,
   explicit reviewer authority/revocation, inactive client checks, all four states,
   approved owner presentation read/edit and foreign/forged ownership refusal.
   Preserve Stage17 denials. Scope any new transaction/lock/submission test to the
   exact reviewed fixture/counter protocol; historical evidence is not dev_v2 proof.
6. **Browser acceptance:** use existing direct EN/FR localized application/status,
   approved own-profile and reviewer list/detail forms on desktop/mobile. Cover
   guest redirects; ordinary-admin403 in a separate reviewer-empty process;
   pending/rejected/suspended profile denial; approved owner edit; forged fields/
   foreign IDs; required review/suspension reasons; CSRF and locale/canonical
   redirects. Predeclare safe per-identity pacing and expected responses. Reuse
   Stage18B94/618 evidence for covered UI/behavior and add actual dev_v2 integration
   coverage only after separate authorization. Source Kernel rendering is not a
   browser result. Preserve unchanged account/navigation/layout/assets; any future
   entry link requires its own functional approval and Frontend/QA review.
7. **Final acceptance/preservation:** collect actual Security/QA/Frontend results;
   verify exact approved retained-fixture or cleanup baseline, schema/ledger/
   objects/counters, original record fingerprints, protected/test databases,
   grants/global settings, runtime/source and persistent configuration. Stop owned
   loopback servers/browsers and retain private safe receipts. No provider/financial/
   production work, Stage19 or source publication follows from local acceptance.

Before the first write, any mismatch stops without writes. After DDL begins,
MariaDB may retain completed schema statements before ledger insertion. On the
first unexpected DDL/data/security/native/browser failure, preserve actual schema,
ledger prefix, rows, counters, grants, archive and diagnostics; stop the affected
workflow. No down/drop/recreate/reset/ledger repair, privilege widening, automatic
retry or restore. Any forward repair, changed fixture protocol or restoration
needs a concrete new target/operation approval based on the retained state.

### Exact remaining owner decisions and next task

The next approval must select: dev_v2-only000019→20 execution after fresh backup/
qualification; the exact two scoped grant deltas and authorized grant operator;
fictional reviewer1 (or another explicitly approved protocol) and temporary process
lifetime; the12-row fixture/state/visibility plan and exact native insert/counter
budget; retention (recommended) or separately authorized exact4/4/4 cleanup with
its named capable principal; and the bounded native/browser acceptance protocol.
These are proposed choices, not executed facts or a blanket database approval.

Real reviewer assignment, seller eligibility beyond the accepted verified-active
rule, reapplication/reactivation/appeals, KYC/privacy/retention for real identities,
public stores, authoritative product ownership and financial operations remain
separate business decisions. Do not invent them to make fixtures convenient.

**One exact next task:** obtain owner approval of this concrete dev_v2 execution/fixture/retention
protocol. Preserve the prepared uncommitted source and all history; perform no
Stage18C database, grant, fixture or persistent activation operation before it.

## Historical closure: Stage18B PASS; Stage18C readiness proposal only (2026-10-27 UTC)

Owner objectiveb3bff306 authorizes independent closure review, publication of the
exact13 reviewed Stage18B paths and documentation follow-up, and the proposal below.
Canonical Marketplace/main began at d56d0fd with13 unstaged paths/empty index.
That baseline is now superseded by the verified publication below. No Stage18C source,
database, privilege, reviewer or persistent-activation change was performed here.

### Verified Stage18B checkpoint publication

Stage18B implementation/documentation checkpoint `b07ec501506ab6d70d0162e9d06dee4a69b62af3` was
pushed normally to private `deblackpolo-lab/Marketplace` `origin/main` and independently
matched local/remote at **2026-10-27 17:03:22 UTC**. The reviewed13-path commit has
parent d56d0fd; worktree/index were clean immediately after publication. No force
push, sensitive-history import, database operation or Stage18C implementation.

This documentation-only closeout records that observed publication. Its own exact
revision/publication state is identified by the containing Git commit: inspect
current HEAD and remote main rather than inventing a self-referencing hash. The
initial13-pending/no-publication snapshots below describe their dated cutoffs.


### Stage18C: smallest proposed development integration

Target ONLY `samassmarket_dev_v2`, King/MariaDB10.4.32/TCP127.0.0.1:3306.
Retained independently reviewed Stage18B final evidence shows17 tables/118 columns/
17 primary/30 secondary indexes/18 ledger entries/28 records:7 fictional storefront
records,2 verified fictional clients,1 fictional administrator and18 ledger rows.
Client/user next counters3/2. Both seller tables are absent. This closure reviewed
retained receipts, not a new live database inspection; fresh preflight must requalify
every value before future execution. Original `samassmarketdb` remains isolated.

Only these approved definitions are needed, in this order:

1. `database/migrations/2026_10_25_000019_create_seller_application_table.php`:
   signed INT auto-increment `id`; signed INT `client_id`; VARCHAR(20) `status`
   default pending; nullable signed INT `reviewed_by`,`suspended_by`; nullable
   TIMESTAMP `reviewed_at`,`suspended_at`,`created_at`,`updated_at`; nullable TEXT
   `rejection_reason`,`suspension_reason`.11 columns.
2. `database/migrations/2026_10_25_000020_create_seller_store_profile_table.php`:
   signed INT auto-increment `id`; signed INT `seller_application_id`;
   VARCHAR(150) `store_name`; nullable TEXT `description`; nullable TIMESTAMP
   `created_at`,`updated_at`.6 columns.

InnoDB/utf8mb4/utf8mb4_unicode_ci; preserve existing signed client/user keys and
monetary fields. New secondary indexes: unique application.client_id, composite
application(status,id), application.reviewed_by, application.suspended_by, unique
profile.seller_application_id. Named FKs are the default `_foreign` names on these
four columns: application.client_id→client.id; reviewed_by/suspended_by→user.id;
profile.seller_application_id→application.id. All UPDATE/DELETE RESTRICT.

Proposed invocation, NOT executed, inside a separately approved scoped setup process:

```text
php artisan migrate --database=mysql --path=database/migrations/2026_10_25_000019_create_seller_application_table.php --path=database/migrations/2026_10_25_000020_create_seller_store_profile_table.php --no-interaction
```

No default discovery/seed/auth16–18 replay/force/step/reset/fresh/refresh/wipe/down.
If fresh baseline matches retained IDs1–18/batches1–2, one invocation should add
IDs19/20 in batch3,next21. Verify19 tables/135 columns/19 primary/35 secondary/
4 exact RESTRICT FKs/20 ledger entries and original28 records preserved except the
two new ledger rows:30 total before seller fixtures. New seller counters start1;
client/user stay3/2. Never reset counters or infer success from ledger alone.

### Proposed identities, permissions and process configuration

Existing setup `samass_dev_v2_setup@127.0.0.1` has retained database-scoped
SELECT/INSERT/CREATE/ALTER; reverify exact grants and generated SQL. Installed
Laravel emits CREATE TABLE/ALTER TABLE for these indexes/FKs, so no automatic INDEX
or REFERENCES grant is justified. Stage18B FK execution succeeded without REFERENCES.
Any missing authority or privilege failure stops; no administrator write fallback.

Existing runtime `samass_dev_v2_app@127.0.0.1` has no seller-table rights. Proposed
minimum delta below requires separate explicit owner approval; it is NOT executed:

```sql
GRANT SELECT,
 INSERT (`client_id`, `status`, `reviewed_by`, `reviewed_at`, `rejection_reason`,
         `suspended_by`, `suspended_at`, `suspension_reason`, `created_at`, `updated_at`),
 UPDATE (`status`, `reviewed_by`, `reviewed_at`, `rejection_reason`,
         `suspended_by`, `suspended_at`, `suspension_reason`, `updated_at`)
ON `samassmarket_dev_v2`.`seller_application`
TO 'samass_dev_v2_app'@'127.0.0.1';

GRANT SELECT,
 INSERT (`seller_application_id`, `store_name`, `description`, `created_at`, `updated_at`),
 UPDATE (`store_name`, `description`, `updated_at`)
ON `samassmarket_dev_v2`.`seller_store_profile`
TO 'samass_dev_v2_app'@'127.0.0.1';
```

No explicit primary-key INSERT, identity/ownership UPDATE, runtime DELETE/DDL,
global privileges, GRANT OPTION or new accounts. Existing narrow auth grants stay
unchanged. Database permissions and application reviewer authority are independent.
Cleanup, if chosen, needs separately approved scoped authority; current setup/runtime
contracts must not be assumed to permit deleting fixture clients/applications.
Privileges are additive: keep setup and runtime principals separate and verify
no inherited database/global grants or roles override these column restrictions.

Keep committed seller flags false/false/[] and ordinary application defaults OFF.
Use a new owner-approved local process scope with auth foundation/onboarding and
approved-owner profile access explicitly enabled; notifications OFF, fake mail/
notifications and denied outbound HTTP, private runtime and strict actual PDOs.
Retained fictional administrator1 is only a reviewer CANDIDATE until owner selects
exact IDs/process lifetime. Ordinary admin login or legacy role labels never grant
review authority. Retained client2 is verified/active; client1 is suspended. Do not
alter their identity/status or assign real reviewers by inference.

### Recommended policies for owner consideration

- Verified active customers may apply; approval is manual through explicitly
  assigned reviewer authority. No implicit authority from administrator login.
- Pending/rejected/suspended applicants gain no seller-profile or business capability.
  Approved verified-active owners gain only their own presentation read/edit when
  the separate development flag permits it; ownership follows client→application→profile.
- Resubmission/reactivation/KYC remain deferred. No new lifecycle is invented to
  reuse fixtures. Product ownership/inventory belong to Stage19; payments/payouts
  and real notifications remain disabled. Stage17 business Gates remain denied.
- Use existing direct localized seller/reviewer URLs and unchanged client account
  first. No navigation, page, layout, brand or responsive redesign; adding account
  entry links needs separate functional approval and Frontend/QA review.

Existing services/policies already support these boundaries; no business-controller/
model/policy change is presently justified. Recommendations are not implementation.

### Required preparation, acceptance and recovery plan

Future source preparation should minimally adapt the optional development process
contract and matching tests, preserving historical auth execution authority:
`app/Support/Stage16DevelopmentProfile.php`, its profile/source/command tests,
`app/Support/Stage16DevelopmentBackup.php` and its tests, plus dedicated Stage18C
source/native/browser tests and private launch configuration. Do not retarget or
repin historical auth-test-only `Stage18NativeProfile` or replay old launchers.

Three confirmed legacy limits must be addressed before execution: the development
profile fixes migrationPaths to16–18 and an exact old grant map; its notifications
setting is true and needs an explicit safe seller-process override; its backup
contract fixes the OLD16-table pre-auth inventory/15-ledger baseline. Current backup
must cover all17 tables including `client_password_reset_tokens`,28 records,
complete DDL/index/FK/object/counter/18-ledger metadata, two independently compared
read-only captures, private archive/manifest reread/hash and owner/ACL/no-reparse.
Do not replay the old15-business/16-total storefront seeder/guard or import protected,
historic payment or real customer data. Reuse maintained Laravel facilities rather
than expanding another custom framework.

Before any write: fresh qualified server/account/grants/configuration/quiescence/
schema/records/objects/counters/global-mode preservation, independently verified
full17-table backup and complete private runtime readiness. Then exactly two DDL
paths, independent schema/ledger checks and only separately authorized grant delta.
Future fixtures must predeclare exact IDs, counter consumption, visibility commits,
rollback/retention and any child-first cleanup. One existing active customer cannot
represent all four states durably; another browser/PDO cannot see uncommitted
rows. Owner must choose rollback branches versus additional fictional/shared fixtures
before a concrete execution protocol is approved; no open-ended fixture authority.

Acceptance: default-OFF refusal; process-only opt-in; verified-active application/
atomic unique pending pair; manual approve/reject/suspend; ordinary-admin403;
all four states/terminal denials; owner/foreign-ID/forgery isolation; fresh revoked/
inactive checks; Laravel origin-or-token behavior and explicit API fallback419;
throttles/audit metadata/strict sessions/rollback fingerprints/genuine lock races;
EN/FR desktop/mobile forms, normal locale/canonical redirects, unchanged account/
UI and zero external providers. Source/static evidence must remain distinct from
actual SQL/HTTP/browser results. Preserve original data and independently review
Security/QA/Frontend results and stopped processes.

MariaDB DDL is not transactionally undone. On unexpected partial DDL/data/security
failure retain schema/ledger prefix/records/evidence and stop. No automatic rollback,
drop, recreation, ledger repair, counter reset, privilege widening or restore.
Any forward repair or restore requires exact new target/operation approval; backup
verification alone does not claim restoration has been tested.

### Exact next Stage18C owner decisions

Approve the policy defaults; identify the exact fictional reviewer IDs and temporary
process scope; authorize reviewed source preparation and the two dev_v2 migration
paths only after fresh backup; approve the exact two scoped grant deltas and verifier
changes; choose a concrete fixture/counter/visibility/retention-or-cleanup protocol
with necessary scoped authority before execution. Keep direct URLs/locked account UI
unless a functional entry-link change is separately approved. These are outstanding
decisions, not permission to execute Stage18C now. No Stage19, production or provider work.

## Verified Stage18B execution and cleanup before closure publication (2026-10-27 UTC)

Owner objective0209 authorized correcting the existing18 required runtime children,
non-destructive pre-write readiness and one workflow continuation. Fresh private
context preserves every old STOP/source/backup. All six children in each of three
runtime trees passed canonical/owner/ACL/reparse checks, PHP69 and Node18 real
writable probes. Actual Laravel/Chromium startup succeeded under verified strict
SESSION READ ONLY before seller-record writes. No application/profile/framework,
middleware or UI change. Ordinary pre-write probe byte-count/newline corrections
were source/preparation checks, not database-changing workflow retries.

| Acceptance | Actual current result |
| --- | --- |
| Fresh preservation/backup | King/MariaDB10.4.32/TCP127.0.0.1:3306, exact scoped account/grants/strict sessions; original30+7/37rows, protected/dev preserved;19-table private backup independently decoded/verified. |
| Live startup/CSRF |2 cases/25 assertions over6 actual READ ONLY HTTP requests; real fictional login/profile read, explicit cross-site missing/wrong-token419×2, zero writes/equal19-table guards. |
| Approved browser |52 cases/364 assertions/108 requests, EN/FR desktop/mobile;4 successful own-profile forms/1 actual SQL update+3 same-value no-ops;8 API419 and8 validation422 denials. |
| Inactive-owner suspension |5 Kernel requests/2 updates/302; outer rollback preserves all19 record hashes. |
| Final race |5+5 Kernel requests, distinctPDO1763/1764, actual held client224 lock/observed contender/release→acquisition; profile edit then suspension302/302, finalB suspended. |
| Suspended browser |40 cases/229 assertions/72 requests; EN/FR desktop/mobile terminal states/denials/reviewer/locale checks, zero writes. |
| Regression |Safe dedicated Stage18Source255/2,352 PASS both before and after runtime; PHP8.4.27. Source proofs283/116/58/771/10 PASS. |
| Cleanup/preservation |All independent reviews/regression/precleanup/shutdown PASS first; exact7 child-first deletion2/2/2/1 with original30 verified before COMMIT. Final original30/0fixtures/both seller tables empty, schema/objects/20ledger/grants/global mode/counters/protected/dev exact. |

Current browser total **94 cases/618 assertions/186 requests**, strict sole PDO and
record guards throughout, zero JS/external/unexpected methods. API-context fallback
checks do not certify real browser cross-origin attack transport; no catalogue,
popup, pixel, production or full-product claim. Historical accepted source/native/
guest/submission-review races/pending/inactive-rejection evidence remains separately
pinned; none was replayed. Existing migrations000019/000020 remain installed once.

Security and QA final independent acceptance PASS (592/597 file checks); Frontend
accepted the completed functional scope and252 unchanged UI files. Actual six
configured roles/max3/no descendants. No unexpected native failure/retry, broader
cleanup or counter reset. Final schema19tables135columns19primary35secondary/
4RESTRICTFKs/20ledger; counters225/39/7/7/21. Owned processes0/8048closed.

Current evidence `stage18-native-20261027T155929Z-32e1f052`, full private path and
receipt hashes in State. Final preservation SHA256
`f8529cec9fb2c04a68947fb9f069873f6f9cce2b2bd60a5bd8b72a5af38da66f`;
cleanup `11ff743e40bf6e4f7bb45b32be47cfada5fbcb89588403bfaae37ffc8edd78ec`.
Frozen508 source remained exact through execution; four later closeout documents
are authorized drift, never repinned evidence. Private data/runtime stays out of Git.

### Exact next task after Stage18B PASS

Owner review of the consolidated handoff and existing13-path uncommitted checkpoint.
Index remains empty, main/d56d0fd, no commit/push. This continuation changes only
four repository documents; the prior nine source/config/test changes are preserved.
No subsequent development, database operation, persistent activation, publication,
Stage18C orStage19 is automatically authorized. Operational reviewer/resubmission/
reactivation/KYC/privacy/store/product ownership/financial decisions remain open.

The following preparation/correction proposals and STOP records are historical;
they do not authorize re-running completed scenarios or provisioning fixtures again.

## Historical controlled continuation bootstrap STOP before objective0209 correction

Latest owner approved ONE execution of the reviewed correction below; this attempt
is now consumed. Canonical Marketplace/main/d56d0fd; six configured specialists,
maximum3 concurrent/no descendants. Fresh read-only preflight/independent private
37-row backup/schema PASS, original30/protected/dev exact, A/B approved/fixed
counters225/39/7/7/21. Current255-test/2,352-assertion regression and inert
CSRF58/pacing771/worker283/database112/argument10 proofs PASS.

At12:00:52 UTC first browser request STOPPED at `Stage18NativeProfile.php:276`,
bootstrap phase. Coordinator omitted the existing profile's required six child
directories in each of three runtime bases. This readiness guard precedes Laravel
application/PDO creation. No new browser case completed, no new live CSRF/workflow
result, no database test write, counter allocation, retry, directory repair or cleanup.
Security/QA source acceptance had not exercised complete filesystem readiness.
Owned server/browser stopped/8048 absent; UI252 unchanged. This is a test-harness
preparation defect, not application/CSRF vulnerability evidence.

Reviewed read-only failure inspection PASS: full test37 equals fresh preflight,
all protected/dev/original30/schema/objects/ledger/grants/global mode exact;
seven fictional rows remain, A/B approved, unchanged counters. B presentation
was privately verified, with no literal values published. Current evidence
`stage18-native-20261027T115247Z-32c496e4`, full path/hashes in State;
failure-preservation SHA256
`d0ab82a000eef45fd56e299cf3d7df49cc429a89b5ecf8ae24fecdcd8d47865d`.
Security and QA independently accepted preservation (QA531 checks), not unfinished
acceptance. All prior evidence/STOPs/frozen506 source retained; never repin/replay.
Thirteen project paths remain unstaged, index empty, no commit/push orStage19.

### Exact next correction and decision — no new execution authority

The owner's first-unexpected-failure rule requires another decision. The smallest
correction is ordinary private filesystem preparation, without any application,
profile, middleware, migration or privilege change:

1. In ONE fresh private context, prepare each of `browser-runtime`,
   `worker-one-runtime`, `worker-two-runtime` with the six already-required children
   `bootstrap`, `storage`, `sessions`, `cache`, `views`, `no-environment`. Preserve
   the failed context unchanged. Verify canonical paths, owner/ACL/no reparse,
   empty no-environment/config-cache boundaries. Add a source-only/inert readiness
   check that rejects a missing child and accepts the complete prepared tree,
   before source freeze/server launch. Do not add another runtime framework.
2. Reuse the reviewed fixed-target/shared-cookie/cross-site API CSRF correction
   below, unchanged Laravel origin/token protections, rate gates and no-write
   receipt verification. Fresh independent source/readiness Security/QA review,
   read-only preservation/account/permission checks, private37-row backup and
   actual B presentation capture must pass before scenario execution.
3. Same sequence: approved52 (five old UI groups reverified plus47 unfinished),
   inactive-owner suspension rollback, final suspension/profile-edit race,
   suspended40. Existing clients223/224, reviewer38, applications/profiles5/6,
   A/B approved; no allocation/counter advance. No pending/rejection/A-race or
   B-approval replay, migrations/provisioning/grants/protected/dev writes.
4. Exact7 cleanup2/2/2/1 only after ALL acceptance, independent Security/QA and
   Frontend review, qualified preservation and shutdown. Stop/retain again on any
   unexpected failure; no repair/retry/cleanup under a failed attempt. No automatic
   commit or push. Stage18B remains PARTIAL; Stage19 unstarted.

The preserved corrected transport plan below now describes source preparation
already verified, not new authority or live HTTP acceptance.

## Historical retained continuation after429: approved302 expectation STOP

Canonical Marketplace/main/d56d0fd. Owner call5e03822dbe184affbeef4ed5e36a2723
approved ONE corrected retained-state continuation after429. Fresh37-row preflight,
independent private backup/schema PASS. Actual pending EN/FR desktop/mobile
**40 cases/234 assertions/72 requests PASS**, no record writes, each strict single
PDO/full preservation guard. Inactive-owner rejection **PASS**, five Kernel requests,
two fixture updates rolled back with all19 record fingerprints equal.

Approved browser then **STOPPED after6 completed cases/19 requests**, assertion61:
B's real review-form approval completed; same-origin tokenless profile POST
returned302 where the test incorrectly expected419. Forged identity422 passed.
All19 strict-PDO/preservation guards passed, no SQL exception/500. The test's
token-only expectation was incorrect: installed Laravel13 accepts verified
same-origin Fetch Metadata OR a valid token. Security source review and QA's12
inert middleware assertions support this distinction; historical request headers
were not captured, so exact origin-branch attribution remains inferred. A302 here
does not itself demonstrate a CSRF vulnerability. Existing middleware stays intact.

Fresh fenced read-only failure preservation PASS, independently reviewed: protected/
dev and original30 records/schema/objects/ledger/grants/global mode unchanged;
**37 rows, seven retained fixtures, A/B approved**, counters225/39/7/7/21. Exact
B profile presentation is not projected/verified; its final302 request recorded
one owned-profile update. Do not silently repair it or
assume its old store-name prefix. No later test, retry or cleanup. Owned processes
stopped/8048 absent. Six configured specialists worked max3/no descendants.
No application/UI edits, persistent activation, migration replay, commit/push orStage19.
Full current evidence directory/hashes are recorded at the top of ENGINEERING_STATE;
latest failure-preservation SHA256
`985de633dc3a97a03f5455b4c02cca70e0b1c8a97ea4fb944b33e2cae692d10d`.
All earlier STOPs/manifests/source/backups remain immutable. Current13-path source
manifest below is unchanged; four permanent records receive this closeout.

### Concrete remaining correction and execution proposal — NOT authorized to run

The original first-unexpected-failure STOP rule requires a new owner decision after
this302 expectation failure. Prefer maintained framework/Playwright facilities,
not expansion of the custom migration/profile machinery. Proposed source change:

1. Replace the missing-token negative check implemented with same-origin
   `page.evaluate(fetch(...))` by Playwright `BrowserContext.request` calls sharing
   the real fictional cookie jar. Bind exactly loopback8048, POST and the owned
   profile route; use explicit cross-site Fetch Metadata,
   no `_token`/token headers for the missing-token case, wrong token for the other,
   `maxRedirects:0`, and expect419 with unchanged fingerprints. Assert the HTTP
   request-context settings directly; do not label it real browser cross-origin
   acceptance. Add forbidden foreign identity fields to both corrected negative
   payloads: if CSRF unexpectedly passes, validation must reject422 before record
   mutation and the test must STOP. Preserve the separate valid-token forgery422
   as the validation-layer control. Dispose responses without printing contents.
   Add the wrong-token assertion inside the same existing profile-guards case,
   retaining52 total approved case groups to reverify and normal browser/token
   positives; absent-metadata behavior currently has only inert middleware proof.
2. Explicitly call the existing rate-budget gate before each API request: browser
   route interception does not cover APIRequestContext. Fixed URL/method and all
   before/after scoped strict-PDO/no-mutation guards remain; no throttle/cache
   weakening, retry, provider call or middleware exception. Source-only review
   must cover both fallback negatives and unchanged same-origin behavior before
   new live execution. QA's existing12 inert assertions are source evidence only.
3. Fresh read-only server/account/protected/dev/original30/retained37 preservation
   and independently verified private37-row backup. Verify actual B presentation
   before deriving assertions; do not repair/revert it. Only existing clients223/224,
   reviewer38 and application/profile5/6, A/B approved, counters225/39/7/7/21.
4. Skip consumed B approval, pending40, inactive rejection and both A races.
   Reverify the approved52 browser cases (five previously passed UI cases plus47
   previously unfinished cases; consumed B approval excluded), rollback-only inactive-owner
   suspension, final suspension/profile-edit race, then suspended40. Preserve
   actual overlap evidence, private credentials/runtime and ordinary auth controls.
   No new fixtures, counter advances, provisioning, DDL, grants or protected/dev writes.
5. Independent Security/QA acceptance, Frontend locked-UI review, full qualified
   preservation and owned-process shutdown must ALL pass before exact seven-row
   cleanup. One locked transaction deletes profiles5/6, applications5/6,
   clients223/224, reviewer38, affected counts2/2/2/1 and original30 equality before
   COMMIT. No counter reset, broad deletion or restore. Any unexpected failure
   stops and retains fixtures/evidence again; no automatic repair/retry/cleanup.

No new execution context or authority is created by this plan. Stage18B remains
PARTIAL; conditional all-acceptance Git publication remains unavailable. No Stage19.

Final independent QA and Docs review accept this source-only proposal; Security
accepts preservation and the supported request-context approach. Frontend accepts
only the completed subsets and252 unchanged UI files. Final rehash preserves all80
original runtime files/private copies, all478 original workspace paths (five
intended modifications/eight additions), and500 unchanged frozen-source paths;
only four authorized closeout documents differ from the504-path execution manifest.
Index empty, owned processes/8048 absent, whitespace PASS. No live test correction,
new continuation authority or full acceptance is asserted by these reviews.

## Historical shared races and429 STOP before the consumed retained continuation

Canonical Marketplace/main/d56d0fd; configured six specialists/max3/no descendants.
Owner call917 approved the exact seven-row protocol and conditional cleanup.
Fresh qualified19-table/135-column/four-RESTRICT-FK/20-ledger/30-record baseline,
two-connection independent private backup and schema verification PASS. No migrations
were replayed. Three identities committed; normal workflows created both pairs.
Submission and decision races PASS302/409 with distinct strict scoped PDOs and
observed contender SQL while the first connection held the actual contested lock.

Authenticated pending browser STOP after22 cases/42 requests: ENdesktop11,
FRdesktop10 and ENmobile login1 passed, then application GET429. The stale stage
label names login, but the actual failure URL is `/seller/application`.
Application throttles remained unchanged/enforced. Actual receipts show11 application
hits versus8 paced interceptions; three follow-up GETs were omitted because
Playwright routing handles only the first URL of a redirect chain. The earlier
743-assertion inert pacing proof did not simulate those redirect chains.
No approved/suspended matrix, inactive-owner subcase or final suspension/edit race ran.

Full fenced READ ONLY failure-preservation PASS: all30 original test records and
protected/dev full receipts/schema/objects/ledger unchanged. Seven approved rows
remain/37 total: clients223/224, reviewer38, applications/profiles5/6; A approved,
B pending. Counters225/39/7/7/21, all others unchanged. No retry/cleanup/restoration;
owned browser/server stopped,8048 absent. Security/QA accept preservation and
completed races only; Frontend accepts22 cases and252 unchanged UI files.

Evidence `stage18-native-20261027T035312Z-506d64e2`, under the private State path:
failure-preservation SHA256 `c3b73cdd3a965a7b6bbef75f2a252387db89100943468ad856220003f51b3f2e`;
browser STOP `155ba6ff844e79ff9bd76a049d71c8a4d1e91660224bf8a5109927d6cc19cfc1`;
frozen505-path source `9ea89c960711e70ba70282e4700e90f36f48287571a3330bc5cd2a1ceb9c990d`.
Earlier032834 preflight STOP occurred before connection (empty optional CLI argument),
and was independently corrected in the fresh context without replaying that STOP.
Both failure contexts/manifests remain immutable. Subsequent four-document closeout
does not repin consumed launchers. Private artifacts/credentials/records stay out of Git.

Earlier sequential native1/491/105, anonymous48/80 and source1,625/15,302 remain
accepted subsets. Exact13-path Git manifest below remains current:8 new/5 modified,
all unstaged, no commit/push. Conditional full-acceptance publication remains unmet.
Persistent auth/notification/seller flags OFF/reviewers empty, no Stage19.

### Remaining retained-state continuation — requires new owner authorization

Requalify the exact37-row retained state, protected/dev preservation and a fresh
independently verified private backup. Independently review the proposed atomic
redirect-aware pacing correction and receipt-replay proof before new execution.
No corrected browser run has passed yet. Do not create more fixtures, replay A's
completed races or resubmit B; IDs, markers and counters remain exactly as above.

Proposed order: pending40 browser cases without resubmission; rollback-only
inactive-owner rejection before B approval; approved53 cases including normal
B approval and own-profile guards; rollback-only inactive-owner suspension;
final suspension/profile-update race; suspended40 cases last. Preserve actual
overlap evidence, ordinary session/CSRF transport and unchanged UI/throttles.
No additional counter consumption, DDL, grants, persistent activation or production.

Conditional exact7-row cleanup remains blocked until ALL remaining acceptance,
independent Security/QA reviews, qualified preservation and shutdown pass under
the reviewed continuation. Lock/verify exact markers, then one transaction deletes
profiles5/6, applications5/6, clients223/224, reviewer38 with affected counts2/2/2/1
and original baseline fingerprints before COMMIT. On any new unexpected failure,
stop and retain fixtures/diagnostics; no automatic retry, repair or cleanup.

Source-only correction is prepared in private `failure-review/browser-proposed.cjs`
under operator directory
`C:\Users\Nana Kwadwo\AppData\Local\Temp\samass-stage18-shared-20261027T035312Z-506d64e2`
(new files outside the frozen505-path execution manifest).
Driver SHA256 `8bd4ee5a8188ce5a4d6a4719157ad2c9e4a095dc41e54241dfa7c046315654e9`;
and `redirect-budget-proof.cjs`
(`69f6f37a506505a1055dca8ec62c281f44ba00568ada2ff492dd4bc6c7611c3f`).
Backend and independent QA ran771 inert assertions PASS: replay42 safe request
receipts, reproduce8/11 counting, mock corrected peak9 actual hits/60s, atomic
cost2 boundaries, concurrent reservations and persisted budgets. Known guarded
POST and `/en` redirect chains reserve both credits before proceeding. Existing
framework budgets/caches remain unchanged. The model assumes at most two requests
per chain and0–1000ms follow-up latency; it is not live browser acceptance.
Unconditional SOURCE_ONLY denial precedes imports; consumed approval is removed.
Security/QA accept the proposal only. No retry/native/browser/cleanup executed.

## Historical corrected native/anonymous browser subsets (2026-10-27 UTC)

Canonical Marketplace/main remains published Stage18A
`d56d0fd1b5888053ea78b8c1244a23810cae9e4d`. Actual configured six specialist
roles worked maximum3 concurrent/no descendants. This current section supersedes
the first-attempt/consumed continuation instructions retained below.

| Acceptance item | Actual current evidence | Limit |
| --- | --- | --- |
| Two migrations | Installed000019 then000020 ONCE through standard Laravel;19 tables/135 columns/19 primary/35 secondary indexes/four RESTRICT FKs/20 ledger records. New19–20/batch2,next21; original18 exact. | No replay/DDL in the continuation; no protected/dev migration. |
| Fresh continuation prerequisites | Qualified read-only preflight and independent private19-table30-row20-ledger backup PASS; two strict READ ONLY snapshots/decoded rows/schema/counters/archive/manifest/ACL checks. | Backup restoration NOT executed. |
| Corrected sequential native | PHP8.4.27/PHPUnit12.5.40:1 test/491 assertions/105 Kernel requests,one strict scoped PDO PASS. Real approval/own-profile/dual-owner/rejection/suspension/revocation/CSRF/guard/forged-field/replay and suspended-owner approval denial. | Common-row races and specifically inactive-owner rejection/suspension remain unverified. |
| Fixture preservation | Outer/savepoint rollback verifies19 record fingerprints; five fictional identities plus two application/profile pairs leave zero committed records. Both new tables empty. | Declared counters remain consumed:client223,user38,application/profile5,ledger21. No reset/cleanup. |
| Anonymous browser |48 English/French desktop1366×900/mobile390×844 cases PASS;80 GETs (40×200,24×302,16×401),each1 actual READ ONLY PDO and unchanged19-table baseline;0JS/external/non-GET/writes. | Login forms/locale/anonymous denials only; no authenticated seller/reviewer, catalogue/popup or race acceptance. |
| Final preservation/shutdown | Full protected/dev/test records/schema/counts/objects/20ledger/counters/global mode/logging equal accepted native final; owned server+worker stopped and8048 absent. Security/QA independent acceptance. | No restore/production certification or full Stage18B completion. |
| Source | Current255/2,352 independently repeated; same-goal safe regressions1,370/12,950; aggregate1,625/15,302 PASS. | Pure grammar/privacy/guard tests are not extra native execution. |

The owner approved ONE corrected rollback-only native continuation and separately
the existing fenced privileged READ ONLY preservation inspector. Actual fixture
writes used only `samass_stage16_test@127.0.0.1` on King/MariaDB10.4.32,
TCP127.0.0.1:3306, existing `samass_stage16_auth_test`. Original literal scoped
grants/denied protected reads/strict sessions remained verified. No accounts,
grants, databases, global settings, administrator write fallback or production.
Persistent onboarding/activation=false,reviewers=[] and ordinary auth/notifications
remain OFF. All252 UI files preserve the existing design; no business logic,
route/view/locale/migration-definition/dependency/`.env`/agent-config changes.

### Retained diagnostic history and exact evidence limits

The original native attempt failed after164 assertions at its first authorized
approval. Its generic assertion did not retain an exact HTTP status or Throwable;
earlier HTTP500 wording exceeded the evidence. Offline source reproduction
confirmed Eloquent's qualified updated_at incompatibility with the fixture guard;
the narrow same-table correction preserves ID/field/binding/audit/status authority.
Subsequent native success does not retrospectively establish the original cause.
Safe private diagnostics retain class/category/code/SQLSTATE/relative source and
integer response status, never messages/SQL/bindings/traces/session/credentials.

The first guest attempt completed0cases after one READ ONLY GET/client200.
Locked CSS capitalizes headings/labels; an inert Chromium reproduction confirmed
innerText versus literal translation incompatibility with0application/DB access.
The generic failed check still does not establish the precise original assertion.
The corrected guest uses textContent plus visibility/layout checks and preserves
CSS. A fresh READONLY-only context permits0native attempts/migrations/fixture
commits/writes; four copied prerequisites are explicit historical REFERENCES,
not fresh native/preflight/backup results. Both prior STOPs/manifests are retained.

Private continuation directory: `stage18-native-20261027T021759Z-28fcd4f5`
under the owner's `.codex/backups/samassmarket` location recorded in State.
Backup SHA256 `70dfd891a669498ff65c6a5c18c097cfdb2ab8c4c6840c04a61158feeebf7921`;
native `8d1a59e94c73411aa60031d8d3765b3f55a7d0209d53309129d2dde804e2ac8f`;
final after all browsing `7a62bd71b8a3f7f20436a01b87a676acf62f128af9309fb593b7a526298c2a44`.
Successful guest directory: `stage18-native-20261027T025848Z-f749d17e`;
browser SHA256 `78dc07e479f16dc4b74709511b9534ea51e3c8350c3132ab4d0e79c1ba8ea17f`.
Frozen native497-path and guest514-path manifests are evidence of the executed
source; later documentation does not overwrite/repin them. Keep raw archives,
credentials, sessions, operator/runtime files and HTTP evidence outside Git.

### Exact current thirteen-file manifest and checkpoint

Eight new files/five modified against d56d0fd, all unstaged/uncommitted; no push.
Conditional publication requires ALL acceptance, which remains unmet.

```
app/Support/Stage18NativeProfile.php
docs/CHATGPT_PROJECT_HANDOFF.md
docs/ENGINEERING_STATE.md
docs/PRODUCTION_ROADMAP.md
docs/STAGE18_SELLER_FOUNDATION.md
phpunit.stage18-native.xml
phpunit.stage18.xml
tests/Feature/Stage18NativeSellerTest.php
tests/Support/Stage18NativeFixtures.php
tests/Unit/Stage18NativeDiagnosticSourceTest.php
tests/Unit/Stage18NativeFixtureSqlTest.php
tests/Unit/Stage18NativeProfileSourceTest.php
tests/stage18-native-bootstrap.php
```

The optional profile fixes target/account/strict/private runtime and is never
registered in the ordinary application. Native XML/bootstrap list one guarded
native class. Fixtures enforce bounded owned writes/savepoints/no outer COMMIT
and verified rollback; they do not make uncommitted rows visible to other PDOs.
Three new pure Unit files cover profile refusal, real Eloquent SQL compatibility
and diagnostic privacy/handler delegation; source XML explicitly excludes native
execution. Private guest tooling is not in this Git manifest.

Final filesystem verification accepts478 original paths with only five intended
modifications,252 unchanged UI files and80 unchanged runtime files/private copies,
no runtime additions. Seven new PHP files lint, both XMLs validate against installed
PHPUnit XSD, whitespace and nonprinting credential-shape checks pass. Frozen
execution manifests remain retained; their four current documentation differences
are the subsequent authorized closeout, not source drift during execution.

### Historical seven-row protocol — approved by call917, execution stopped before completion

The following is the original reviewed proposal, subsequently authorized by the
owner and exercised as recorded at the current top. Its initial creation/race
steps are consumed. Its old future-approval wording is historical, not a current
request to reprovision or authority to replay after the429 STOP.

**One exact next task:** owner approval of this bounded protocol for remaining
authenticated seller/reviewer EN/FR desktop/mobile browser acceptance, common-row
concurrency and inactive-owner rejection/suspension. A separate PDO cannot see
another connection's uncommitted fixtures; passing sequential savepoints cannot
replace shared-row concurrency evidence.

1. Requalify the same server/account19-table baseline, grants/objects/global mode,
   protected/dev/test fingerprints and next counters223/38/5/5/21. Stop on drift,
   existing proposed IDs/logins or unrelated sessions. Create/independently verify
   a fresh private19-table backup before the first fixture COMMIT. No new database,
   grant, DDL, migration or old-launcher replay.
   Every actual worker/browser/cleanup PDO must independently verify TCP/server,
   exact scoped identity/grants and strict SESSION mode; preflight alone is not
   evidence for a later connection. Do not change global SQL mode.
2. Propose exactly **seven new fictional rows**: client223 and224 (verified-active,
   ordinary Client fields, reserved `stage18-shared-a@example.test` and
   `stage18-shared-b@example.test`), user38 (`stage18-shared-reviewer`, enabled,
   no legacy role grant), application5/6 owned respectively by those clients and
   profile5/6 linked respectively to those applications. Secure private credentials
   are generated only at execution, never in argv/docs/logs. Initial identity
   fixture INSERT/COMMIT is three rows; application/profile pairs are created by
   normal authorized submission workflows. Never adopt/update/clean original rows.
3. Reviewer38 and activation/onboarding are enabled ONLY in the private test
   processes; persistent defaults/files/real reviewers remain unchanged. Native
   account-status and inactive-owner rejection/suspension subcases use only these
   new rows after their creation, scheduled exactly as steps4–5 below, with rollback. No
   resubmission/reactivation/KYC/product-owner policy is invented.
4. First, two independently authenticated ordinary Kernel/PDO workers with
   distinct sessions must overlap on client223 using reviewed private barriers.
   Evidence must show overlap at the contested lock/transition, not only process
   launch times. Their duplicate submissions must CREATE application5/profile5 (one success,
   one409); do not precreate that pair. Then race pending approval versus rejection
   on application5 (one transition/one409), preserving either winning terminal
   state/audit. Never assume A approved or reactivate a rejected application.
5. Next, client224 submits normally in the browser, creating application6/profile6.
   Capture pending bilingual browser states and a same-PDO rollback-only inactive-
   owner rejection subcase BEFORE approval. Approve B normally, capture approved
   browser/reviewer/own-profile/forgery/cross-owner/CSRF cases and a rollback-only
   inactive-owner suspension subcase. Only AFTER these checks race suspension
   versus B's profile update (allowed before suspension or denied afterward,
   never foreign/terminal mutation), then capture suspended browser states LAST.
   Native subcases restore only through rollback; shared workflows commit only
   these planned fixture transitions. Do not inject deadlocks or retry a database
   error. Preserve worker overlap/identities/barriers/audit evidence privately;
   use real fictional sessions, fake providers, loopback and the locked UI.
6. Predeclare next counters **client225,user39,application7,profile7,ledger21**,
   all others unchanged. Stop if actual counter use differs; never reset counters
   or silently widen this plan. No rows beyond the three identities/two pairs.
7. The proposed owner approval includes conditional cleanup authority up front,
   exercisable ONLY after every required acceptance/preservation check passes,
   all workers/browsers stop and evidence is retained. Lock/freeze only the exact
   fixture rows with their linked IDs, owners and fixed login/email markers;
   refuse missing/foreign rows or extra references. One scoped transaction
   deletes exactly profiles5/6 linked to applications5/6, then applications5/6
   owned by clients223/224, then clients223/224 with the exact reserved emails,
   then user38 with its exact reserved login; verify affected counts2/2/2/1 and
   original baseline fingerprints before COMMIT. No cascade, bulk/old-row cleanup,
   DROP/TRUNCATE/down/restore. Final qualified protected/dev/test verification must
   show baseline records/objects/ledger restored and only approved counters consumed.
8. On ANY unexpected SQL/isolation/backup/authorization/preservation failure:
   stop the affected workflow, release owned processes/transactions safely and
   preserve committed fixture rows/diagnostics. NO automatic cleanup/repair/retry,
   privilege expansion, administrator fallback or destructive restoration.

This is a reviewable approval proposal, not executed SQL or an authority grant.
Its exact worker/browser source and cleanup predicates require independent
Security/QA review before any future COMMIT. If full acceptance then passes,
review the exact source/docs checkpoint under the owner's conditional publication
permission; current partial work remains uncommitted. Real reviewers, appeals/
reactivation, KYC/retention, product/vendor ownership and finance remain decisions.
No Stage19, protected/dev writes, persistent activation or production operation.

## Historical first Stage18B execution: PARTIAL and stopped (2026-10-27 UTC)

This dated record supersedes future/unexecuted wording in the preserved18A plan
below. Owner request `98a679d1-84a2-446b-b542-9433f7498ff3` approved the bounded
native attempt. Canonical Marketplace/main began CLEAN at published Stage18A
`d56d0fd1b5888053ea78b8c1244a23810cae9e4d`. Actual configured Backend, Database,
Security, QA, Frontend and Documentation roles participated; max3 concurrent,
no descendants. Full Access was intentional and did not expand target approval.

### Actual database results and failure boundary

1. Fresh qualified READ ONLY preflight PASS: King/MariaDB10.4.32/TCP127.0.0.1:3306,
   exact scoped account/grants, protected/dev/test metadata/records/ledger/counters
   equal history, protected access denied through test account, safe cached/URL/
   alternate settings, inactive ordinary flags, no global-mode change. Privileged
   metadata inspection was fenced to reads, never a migration/test fallback.
2. Independent private backup PASS:17 tables/28 rows/18 ledger entries, two distinct
   restricted consistent READ ONLY snapshots, independent projection/order/decoded
   typed records/schema/counters, manifest/archive rereads and restricted ACLs.
   No restore was run; a verified archive is not a restoration-test claim.
3. Exactly migrations000019 then000020 installed ONCE through standard Laravel,
   sole actual scoped strict-session PDO. Actual result19 tables/135 columns/
   19 primary/35 secondary indexes/four exact RESTRICT FKs/20 ledger rows. Original
   18 ledger entries remain exact; IDs19–20/batch2, next21. Original17 normalized
   schemas and records remain exact; both new tables were empty after migration.
4. Native test FAILED:1 test/164 assertions/one failure/exit1, first authorized
   approval POST returned a server error at Stage18NativeSellerTest.php:151
   (original exact status unretained, previously reported500). Pending A/B
   submissions, duplicate409, CSRF/guard/reviewer/forged-audit denials and private
   ownership/escaping ran. Approval and all subsequent positive profile, status,
   revocation, concurrency and actual English/French browser acceptance remain
   incomplete. No browser/server or concurrency worker was started.
5. Native outer rollback and independent final READ ONLY preservation PASS:
   all19 record fingerprints equal post-migration baseline, zero fixture COMMIT, seller tables
   empty; BOTH protected/dev receipts exactly equal preflight. Only predeclared
   client215→219,user36→37,application/profile1→3 counters advanced; ledger21 and
   other counters unchanged. No reset, cleanup, restore or migration replay.

Scoped principal `samass_stage16_test@127.0.0.1` has global USAGE only plus
SELECT/INSERT/UPDATE/DELETE/CREATE/ALTER/INDEX on the literal escaped
`samass\_stage16\_auth\_test`; no global data rights, roles, GRANT OPTION or
protected access. Each actual connection enforced ONLY_FULL_GROUP_BY,
STRICT_TRANS_TABLES, NO_ZERO_IN_DATE, NO_ZERO_DATE, ERROR_FOR_DIVISION_BY_ZERO,
NO_ENGINE_SUBSTITUTION. Global mode remained
NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION. No privilege widening occurred.

### Confirmed source defect; actual exception remains unclassified

Independent QA compiled installed Eloquent's real UPDATE using an inert MySQL
connection and intercepted it before PDO: Eloquent emits qualified same-table
`updated_at`, rejected by the attempted fixture's bare-column regex. Security
confirmed the source chain. This is a confirmed harness incompatibility and
plausible original server-error cause. Its Throwable was not captured, so actual SQL
failure cannot conclusively be excluded; the user STOP boundary remains active.

The original fixture/test/XML copies and493-path execution manifest are preserved
privately. A minimal source-only correction permits a qualified `updated_at` ONLY
for the currently matched seller table; other qualifiers/fields, duplicate columns,
foreign IDs, binding/audit/status changes remain rejected. A real installed
Eloquent/MySQL recording regression exercises accepted and rejected SQL definitions
without application bootstrap, native profile, private evidence or PDO. These
corrections are prepared for review, NOT a successful native retry.

### Source validation and preservation

Fresh source/pure regression PASS: Stage15Pure924/8,093; Stage16Pure175/2,179;
Stage16CSource144/1,277; Stage17Source127/1,401. Corrected Stage18Source225/2,276
PASS (including33/127 real-Eloquent guard regressions); aggregate1,595 tests/
15,226 assertions PASS. Native1/164 FAILED is separate evidence.
Pure migration recording proof29 assertions/11 DDL definitions/two actual framework
ledger insert definitions PASS, zero PDO; source predicate correction preceded DDL.

All252 baseline UI files match; no redesign or pixel/browser acceptance. All80
original runtime files/private copies match, no runtime additions;478 original
source/local-config paths have only the five intended modifications. Six new PHP
files lint; both XMLs validate against installed PHPUnit XSD; whitespace and
nonprinting credential-shape scans pass. Independent QA repeats225/2,276 PASS;
Security accepts the bounded correction/diff. Port8048 has no listener. Both auth
environment flags are absent and use their false defaults with no ambient override.
Ordinary auth/notifications and persistent seller flags
remain OFF/reviewer_ids=[]. Existing application business logic, routes/views/
locales,20 migration definitions, dependencies, `.env` and agent config are preserved.

Private execution evidence is in the Stage18-native20261027T012643Z-5a11e7b6
directory specified in State. Final preservation SHA256:
`8eba6e76bb32c20466fb32803362a86c7b1e5311439024fc843dc8c7ca009668`.
Original execution-source manifest:
`156372762579d6ed7756c72ae225f28ae976b32facfd3df8f26bd290d5a4ca6a`.
It pins the attempted source, not later source-only fixes. Retain it and the STOP;
do not overwrite, replay, repin or clear a consumed failure latch. No private
credentials, backup contents, record/session values or raw HTTP enter Git/docs.

### Exact Stage18B changed-file manifest and publication

Twelve intended paths against d56d0fd: seven new, five modified. Source helpers
are optional dedicated test facilities, never registered in ordinary application
bootstrap. The failed native test is explicitly isolated from source discovery.

```
app/Support/Stage18NativeProfile.php
docs/CHATGPT_PROJECT_HANDOFF.md
docs/ENGINEERING_STATE.md
docs/PRODUCTION_ROADMAP.md
docs/STAGE18_SELLER_FOUNDATION.md
phpunit.stage18-native.xml
phpunit.stage18.xml
tests/Feature/Stage18NativeSellerTest.php
tests/Support/Stage18NativeFixtures.php
tests/Unit/Stage18NativeFixtureSqlTest.php
tests/Unit/Stage18NativeProfileSourceTest.php
tests/stage18-native-bootstrap.php
```

**Git: main/d56d0fd, changes unstaged/uncommitted, no commit/push.** Conditional
owner publication requires ALL acceptance to pass; that condition is unmet.
Database/Security/QA independently accepted actual schema/preservation receipts,
not full native acceptance. Frontend accepted252-file UI source preservation,
not a browser run; Documentation reviewed source-of-truth/handoff consistency.

### One exact next task and required approval

Request owner authorization for ONE fresh rollback-only diagnostic/native
continuation on retained19-table `samass_stage16_auth_test` after reviewed narrow
source correction, fresh read-only preflight and private sanitized exception
capture. Preserve both migrations, archive, original source/receipts and STOP.
Do not replay migrations or silently repin/bypass the old launcher. A repeated
same-size fixture plan must predeclare client219→223,user37→38,application/profile
3→5, ledger21 unchanged, with outer rollback and final independent preservation.

Common-row multi-connection concurrency cannot share uncommitted outer fixtures
between connections. If it requires a committed shared fixture/reviewer/cleanup,
prepare and obtain SEPARATE exact approval before that case; none is included in
this continuation proposal. Browser cases must remain local/fictional without
unapproved persistent fixtures. Stop on the first unexpected execution failure,
retain state/evidence, no automatic retry/down/drop/restore/ledger repair/grant.

Remaining business decisions: real reviewers, reapplication/appeal/reactivation,
public store/KYC/retention, authoritative product/vendor ownership and financial
capabilities. No persistent activation, protected/dev_v2 writes, real notifications,
production or Stage19 follows from these results.

## Historical Stage18A plan and source acceptance (2026-10-25 UTC)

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
