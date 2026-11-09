# Stage 19B: native acceptance execution proposal

Prepared 2026-11-09 UTC in canonical
`C:\Users\Nana Kwadwo\Documents\Marketplace`, branch `main`.
Readiness began with clean local/remote main at
`dbe3d7dc9b8eedb7db72d687eae9676393685f20`; the unchanged Stage19A source checkpoint is
`44856ab3e75966fb3187a3943d54873f38ce8359`.

This is the bounded operational proposal requested by owner attachment
`51f8f0b7-3233-478f-99e7-a75c8f13c338`. It authorizes no database write.
Stage19B native acceptance has **not run**. A separate owner-approved execution
Goal must authorize the target, two migrations, fictional transactions and any
conditional cleanup described below. Stage19C remains excluded.

## 1. Verified readiness and evidence limits

The coordinator's fresh fenced read-only assessment at **2026-11-09 12:35:46 UTC**
confirmed King, MariaDB10.4.32, TCP127.0.0.1:3306. InnoDB is DEFAULT and Aria YES.
Independent Database review compared all seven preservation sections against the
retained final Stage18C receipt: databases, logging, global variables, stored
grants, effective privileges, accounts and routines. All match. No database
writes, migrations, account changes, backups or restoration ran in readiness.

| Database | Tables / columns | Migration rows | Total records | Purpose |
| --- | --- | --- | --- | --- |
| `samassmarketdb` | 7 / 55 | 6 | 13 | Protected original; no writes |
| `samassmarket_dev_v2` | 19 / 135 | 20 | 42 | Preserved development; no Stage19B writes |
| `samass_stage16_auth_test` | 19 / 135 | 20 | 30 | Proposed existing isolated native target |

Development retains four fictional clients, four seller applications and four
profiles from Stage18C; they must not be copied, updated or reassigned for this
protocol. The test database contains seven clients, one administrator, two role
rows and twenty migration rows; product, application/profile, order and payment
tables are empty. Its next counters retain prior test consumption, despite the
empty fixture tables. No absent-database or pristine-counter assumption is made.

The current nineteen-table inventory is:
`categorie`, `client`, `client_password_reset_tokens`, `commande`, `information`,
`ligne_commande`, `ligne_permission`, `migrations`, `permission`, `produit`, `role`,
`seller`, `seller_application`, `seller_store_profile`, `similaire`, `transaction`,
`type_permission`, `user`, `vue`.
There are19 primary indexes,35 secondary indexes and4 RESTRICT foreign keys.
No triggers, events, routines or CHECK constraints were found by the qualified
inspection. This is a dated observation; fresh full-object visibility is required
again before execution. Table visibility from a restricted account alone cannot
prove hidden objects are absent.

Actual TCP scoped identities were independently verified:
`samass_stage16_test@127.0.0.1`, `samass_dev_v2_setup@127.0.0.1` and
`samass_dev_v2_app@127.0.0.1`, with no active role. Credentials and raw grants stay
private. The test account has only exact-database SELECT, INSERT, UPDATE, DELETE,
CREATE, ALTER and INDEX, global USAGE, no GRANT OPTION and **no DROP**. No new
database, account or privilege is required for this proposed test-only route.
Development setup/runtime accounts are not native test executors.

Actual read-only sessions used:
`ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION`.
Global mode remains
`NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION`; never change it.
Every future actual migration/worker connection must SET SESSION and SELECT its
strict mode and identity before any write. Merely setting Laravel configuration
on an injected connection does not prove its underlying PDO session mode.

Stage19A domain/configuration/migration source remains unchanged. Permanent
product flags are OFF, adjusters empty and units NULL; existing seller/auth gates
remain unchanged. No product-management routes or UI are active. Frontend static
review preserved all166 UI files; this readiness does not claim browser testing.
QA's actual focused database-disabled readiness suite passed **97 tests /494
assertions**, PHP8.4.27/PHPUnit12.5.40, exit0, with its private final JUnit receipt.
Earlier93/480 and manifest25/100 runs are subsets, not additional coverage.
Current guarded Stage19 source regression also passed146/1203; distinct current
total243 tests/1697 assertions. Syntax4 PHP/XML XSD/whitespace passed. Final
independent Security and QA readiness/publication GO; Documentation accepted
portable consistency. All516 other prior tracked files,166 UI files,83 canonical
runtime files and .env remain unchanged. These are source/read-only results,
not native acceptance. Actual publication is recorded in State/Handoff.

## 2. Future execution gates and target isolation

Before the first write, require all of the following:

1. A separate owner Goal approves this exact native protocol, test-only
   `whole_units`, process-only authorities, shared fictional fixture commits,
   counters, read-only observer and any conditional exact cleanup.
2. Re-read instructions/state/handoff and actual source/Git. Verify the accepted
   readiness checkpoint, both migration hashes and default-off settings. Preserve
   any unexpected work and stop on unexplained source/database drift.
3. Establish an exclusive test-database maintenance window. Preserve the owner’s
   unrelated development server and runtime; no server/browser is needed here.
4. Fresh fenced read-only checks qualify King/TCP/server/version, actual accounts
   and exact grants, all nineteen schemas/engines/indexes/FKs/objects, ledger,
   records and counters, and protected/development preservation. Test counters
   must match section5 exactly. Do not silently select different IDs or a database.
5. Capture and independently verify the current nineteen-table backup in section3.
6. Review the smallest private native entry and post21 capture adapter with
   Security and QA before use. Bind the fixed test target before constructing any
   Laravel connection; reject cached, alternate, URL/socket, reconnect or ambient
   target overrides. Do not widen the Stage18 profiles/CSRF transport or enable
   arbitrary Artisan paths. Use real Laravel connections, container, Eloquent and
   services directly, without HTTP routes or a new web UI.

All proposed DDL/DML uses **only** `samass_stage16_test` on
`samass_stage16_auth_test`. The existing qualified privileged inspection connection
may run only the separately approved fenced SELECT/SHOW and read-only session
operations for full-object preservation and lock-wait observation. It must never
become the migration, fixture, repair or cleanup connection. No privilege widening
or administrator fallback is permitted.

## 3. Backup process, verification and preservation

Use a newly created owner-private directory outside the repository under
`C:\Users\Nana Kwadwo\.codex\backups\samassmarket\stage19b-native-<UTC-run-id>`.
Verify owner/SID, restrictive ACLs, canonical paths, reparse/hardlink ancestors and
fresh output filenames before writing. Do not overwrite old receipts or backups.
Credentials travel only through reviewed private in-memory channels or the
exclusive private credential file; never argv, environment logs, documentation
or Git. Archives contain private historical authentication rows and stay private.

The **primary verified backup** is a complete typed JSON archive containing each
table's full SHOW CREATE TABLE DDL, ordered column/index metadata, exact row count,
next counter and typed ordered rows. Independently capture a separate source
receipt through another qualified strict read-only connection in the quiet
maintenance window. Compare every table's DDL SHA, record SHA, counts, counters,
metadata digest and exact migration ledger. Prove complete object inventory and
all4 pre-DDL or8 post-DDL FK definitions separately. No same-capture assertion or
`full_objects_verified=true` input establishes provenance by itself.

The pure `Stage19DatabaseManifest` declares immutable pre19/post21 contracts;
`Stage19BackupPlan::verifyArchive()` compares supplied private content against a
supplied independent receipt without connecting, reading credentials or executing
SQL. It cannot prove who captured the receipt, a quiet source, ACLs or restoration.
For the test database, its historical metadata-digest contract omits index
COLLATION; raw archive metadata is retained, and independently matched DDL plus
the native exact index/FK checks remain mandatory. This normalization is not
proof that every raw index field was compared identically by the pure helper.
Existing Stage18 read-only capture is nineteen-table/id-oriented; a small reviewed
post21 capture adapter must explicitly use `seller_product.produit_id`, token
`email`, and lossless unsigned BIGINT movement counters. Do not mechanically widen
an old consumed helper or the seventeen-table Stage16 backup contract.

Supported local secondary tool is
`C:\xampp\mysql\bin\mysqldump.exe`, Ver10.19 Distrib10.4.32-MariaDB.
`Stage19BackupPlan::dumpArgv()` prepares an inert fixed argv array with:

- `--defaults-file=<private-dir>/client.cnf` as the FIRST option, not extra-file
  merging; the reviewed file contains only the private password in a supported
  client group and no additional options.
- TCP127.0.0.1:3306, fixed target-scoped account, one exact database and every
  explicit manifest table; no `--databases`, force, database creation or DROP.
- `--single-transaction --quick --skip-lock-tables --skip-add-locks
  --skip-add-drop-table --skip-disable-keys --hex-blob --complete-insert
  --order-by-primary --no-tablespaces --skip-comments --skip-dump-date
  --skip-triggers --skip-events --skip-routines`, and a fresh private result file.

The primary qualified inspection must first account for the skipped object
classes. The native SQL dump is a secondary portability artifact; a file hash
does **not** independently verify its content or prove restoration. Installed
mysqldump does not expose `--init-command`; `--single-transaction` is not proof of
a `tx_read_only` dump session. Only the primary PDO capture has the reviewed
strict read-only session fence. The proposed dump account itself has broader
fixture privileges, so command planning is not a read-only privilege guarantee.
Dump SQL may contain ordinary session SET directives; no import is authorized.

Require two fresh backup gates during future execution:

1. Verified pre19 backup immediately before the two migrations.
2. Verified post21 backup after schema/ledger acceptance and before fixture writes.

Save safe manifests, source pins, qualified preservation receipts and private
diagnostics. No backup was created by this readiness Goal. No restoration test,
restore permission, DROP privilege or automatic recovery is claimed.

## 4. Exact migration plan and schema expectations

Run one normal Laravel migration invocation containing **only** these two paths,
in order, through the reviewed fixed-target private entry and scoped connection:

| Migration definition | SHA256 |
| --- | --- |
| `2026_11_09_000021_create_seller_product_table.php` | `ea0b6b5d3c02e670470d7a2b6646dc327a9c8387f8275577996cb38ca88e2b8d` |
| `2026_11_09_000022_create_product_stock_movement_table.php` | `3e56ec49327d5e46b04810b6172297d5c527da7a16cdd99bd3eea2606ba10b71` |

Both remain under `database/migrations/`; use explicit paths, no directory-wide
migration discovery, legacy starters, replay, rollback/down, refresh, reset or wipe.

`seller_product`: signed INT `produit_id` PRIMARY KEY, signed INT
`seller_store_profile_id`, unsigned INT `stock_quantity` default0, nullable
timestamps. Index `(seller_store_profile_id,produit_id)`. RESTRICT update/delete
FKs to `produit.id` and `seller_store_profile.id`. One product has at most one
sidecar/store, while one store can have many products. No auto-increment sidecar ID.

`product_stock_movement`: unsigned BIGINT auto ID; signed INT product/actor IDs;
unsigned INT before/after; signed INT delta; VARCHAR(500) reason; CHAR(36)
idempotency key with ASCII/ascii_bin; non-null created timestamp. Unique
`(produit_id,idempotency_key)`, indexes `(produit_id,id)` and `actor_client_id`.
RESTRICT FKs to **seller_product.produit_id** and client.id. Both tables use
InnoDB, utf8mb4/utf8mb4_unicode_ci except the key's explicit ASCII collation.
Existing signed business IDs and DECIMAL(18,2) fields are unchanged.

| Accepted phase | Tables | Columns | PK / secondary / FK | Ledger rows |
| --- | --- | --- | --- | --- |
| Before migrations | 19 | 135 | 19 / 35 / 4 | 20 |
| After000021, diagnostic intermediate only | 20 | 140 | 20 / 36 / 6 | 21 |
| After both, required before fixtures | 21 | 149 | 21 / 39 / 8 | 22 |

Existing maximum batch is2; one invocation must append migration IDs21 and22 in
batch3, next ledger ID23. Two appended ledger rows make32 baseline records.
Compare all original nineteen table definitions/records unchanged except the
explicit ledger additions/counter, and independently inspect exact new index/FK
definitions, not only totals. Partial20 is not an accepted runtime/backup baseline.
There is no SQL CHECK for stock arithmetic or the service cap2147483647; unsigned
SQL storage permits up to4294967295. Service tests and SQL constraint tests must
report their different guarantees.

## 5. Exact fictional fixture inventory and counter budget

All fixture values are synthetic; no real customer, financial, media or production
records are copied. Let `T` be the future operator's recorded UTC timestamp.
Insert parent-first in one reviewed scoped fixture transaction:

| Order / table | Exact new identities | Required synthetic state |
| --- | --- | --- |
| 1 `client` | 225,226,227,228,229 | A/B/C/D/E; active, verified atT; roles1; nom=`Stage19B Client <id>`, email=`stage19b-<id>@example.test`; password/code and all other nullable legacy fields NULL |
| 2 `user` | 39 | nom_user=`Stage19B Reviewer 39`, auth_enabled1; all other nullable fields including login/password NULL; no login/session claim |
| 3 `seller_application` | 7→225,8→226,9→227,10→228,11→229 | A/B approved; C pending; D rejected; E suspended |
| 4 `seller_store_profile` | 7→app7 through11→app11 | store_name=`Stage19B Store <profile-id>`; description NULL; created/updatedT |
| 5 `produit` | 3=A,4=B,5=unmapped legacy case | designation_en=`Stage19B Product <id>`, designation_fr=`Stage19B Produit <id>`; unpublished `etat_pub='Non publié'`, `dispo='Non'`; all other nullable fields NULL except product5's stated legacy references |
| 6 `seller_product` | product3→store7,product4→store8 | stock0, timestampsT; no sidecar for product5 |

Approved apps7/8: reviewed_by39/reviewed_atT, rejection/suspension fields NULL.
Pending app9 has all review/suspension fields NULL. Rejected app10 has reviewer39,
review timeT and a bounded synthetic rejection reason, no suspension fields.
Suspended app11 has prior reviewer39/timeT and suspender39/timeT with bounded
synthetic reason. Use rejection_reason=`Stage19B synthetic rejection` and
suspension_reason=`Stage19B synthetic suspension` wherever applicable. All five
applications have created_at/updated_atT. Preserve valid approved-history fields
on E. No role row is
inserted. Product5 alone may carry both legacy fou_id/client_id225 to demonstrate
that these references do not grant ownership; existing product rows are untouched.

This is exactly **21 shared rows**:5 clients+1 reviewer+5 applications+5 profiles+
3 products+2 sidecars. NULL credentials are sufficient for direct service/policy
tests and must not be described as authentication acceptance or persistent activation.

Fresh preflight must match these observed test counters:

| Table | Before | After accepted protocol |
| --- | --- | --- |
| client | 225 | 230 |
| user | 39 | 40 |
| produit | 3 | 6 |
| seller_application / seller_store_profile | 7 / 7 | 12 / 12 |
| product_stock_movement | absent before DDL;1 after DDL | 9 |
| migrations | 21 | 23 |

Other observed next counters remain unchanged: categorie2, commande3,
information2, ligne_commande4, ligne_permission1, permission1, role3, seller1,
similaire1, transaction1, type_permission1 and vue1. Token and sidecar counters
are NULL. A rollback does not promise to rewind AUTO_INCREMENT. This protocol
avoids failing auto-ID INSERT probes; any unexpected allocation or counter drift
must STOP, not silently enlarge the budget.

Only future private native processes may set auth.foundation_enabled,
seller.onboarding_enabled, seller.activation_enabled, seller_products.enabled
and seller_products.stock_adjustments_enabled true, reviewer_ids[39],
stock_adjuster_client_ids[225,226], stock_unit='whole_units', after explicit owner
approval for this isolated test. Permanent configuration and .env stay unchanged.
Reviewer authority does not confer product-management override. No browser,
real login, seller notification, payment or real approval is part of this test.

## 6. Ordered native acceptance and expected movements

First prove permanent OFF/unit/authority gates deny before query/transaction.
Within the explicitly approved private test configuration, prove A owns product3,
B owns product4, cross-store attempts fail, and product5 is unmapped even though
its legacy fields reference225. Call `SellerProducts::own()` directly for C/D/E
seller-state denial; calling adjust with actors absent from its allowlist would
only prove the separate authority gate. Rollback-only fresh inactive/unverified
client probes and private authority-revocation probes must preserve records and
counters. Cached actor/relations cannot override fresh database state.

Use UUID prefix `51f8f0b7-0000-4000-8000-` with twelve-digit suffixes below;
these are synthetic test identities, not secrets. Use fixed bounded synthetic
movement reason `Stage19B synthetic <UUID-suffix>`; same-key attempts use the
same reason, and conflicting-payload probes deliberately alter one asserted
field. Suspension service calls use `Stage19B synthetic suspension`. Check exact
replay payload including actor, delta and reason.

| Step | Operation / UUID suffix | Expected native result |
| --- | --- | --- |
| 1 | A+10 / `000000000001` | movement1, A10 |
| 2 | B+20 / `000000000002` | movement2, B20 |
| 3 | A−3 / `000000000003` | movement3, A7 |
| 4 | Concurrent A+4 and+6 / `000000000004`,`000000000005` | movements4/5 in either serialized worker order, valid chained before/after, A17 |
| 5 | Same-key concurrent A+2 / `000000000006` | exactly movement6, second result replays it, A19 |
| 6 | Concurrent A−15/A−15, distinct `000000000071`,`000000000072` | exactly movement7 from either winning key, one underflow409, A4 |
| 7 | Inject failure / `000000000081` | after conditional balance UPDATE, throw in dedicated worker's movement-creating hook before INSERT; transaction rolls back, A4, no movement ID consumed |
| 8 | Controlled suspension-first A / `000000000091` | actual suspension acquires client225 lock, adjustment demonstrably blocks; suspension commits, adjustment403; no movement |
| 9 | Controlled adjustment-first B+3 / `000000000008` | adjustment holds client226 lock, actual suspension demonstrably blocks; commit movement8/B23, then suspendB |

Dispose the dedicated injected-failure worker normally; do not flush all model
events and remove permanent model guards. Test exact late replay of movement1
before suspension: it returns original movement1 without resetting the current
A4 balance. Conflicting same-key payload must409 without DML. After suspension,
fresh authorization denial takes precedence; do not expect replay to bypass it.
Probe replay/denial without creating extra movement IDs or changing fixture state.

Before A suspension, after step7, add a rollback-only service-cap probe: in an
owned scoped transaction set only fictional sidecar3 stock to2147483647, then
call A+1 with unused UUID suffix `000000000082` and its fixed synthetic reason.
Expect409 before balance/movement writes; roll back the owned transaction and
independently verify A4 and next movement ID8 unchanged. No auto-ID INSERT or
extra counter consumption is permitted. This proves the real service's narrower
cap separately from SQL unsigned storage, without adding a committed movement.

Final A=4, B=23. A/B applications are suspended; C pending, D rejected and E
suspended. Row arithmetic is **30 original+2 ledger+21 fixtures+8 movements=61**.
No movement is created by underflow, before-INSERT injection, failed ownership,
authority denial or replay. Verify every movement chain and summed delta against
its sidecar, all exact keys/payloads and next movement ID9.

### Real locking evidence

Each worker must have a separately verified actual scoped TCP PDO connection ID,
strict SQL mode and correct target before DML. Use framework transactions and
lockForUpdate with attempts1; no automatic deadlock retry. ProductInventory locks
client→application→profile→product→sidecar→movement. SellerOnboarding suspension
locks reviewer first, then the same client→application→profile prefix.

Use controlled barriers only after the real first client FOR UPDATE is acquired.
Record the second worker entering the operation and actual waiting lock. The
separately approved fenced read-only observer queries INNODB_LOCK_WAITS joined to
INNODB_TRX for the exact registered requesting/blocking connection IDs. Timing,
sleeping or launching two processes alone is not concurrency proof. No GET_LOCK,
global setting change, PROCESS grant widening or administrative write is needed.

### Native constraints and unauthorized mutation

Record SQLSTATE and MariaDB driver codes, using rollback-only exact fictional
rows. A PHP query guard or mock failure is not database enforcement:

- Duplicate non-auto sidecar INSERT product3→store8:1062/23000, proving the
  already-owned product cannot be associated with a second store; no counter advance.
- UPDATE sidecar3 store FK to2147483647:1452/23000.
- UPDATE movement1 actor FK to2147483647:1452/23000.
- UPDATE movement1 product to unmapped product5:1452/23000, proving its FK reaches
  the sidecar, not merely the product table.
- UPDATE movement2 onto product3 with movement1's key:1062/23000 composite unique.
- UPDATE sidecar3 stock to−1 under actual strict mode:1264/22003.

Assert complete rollback after each expected negative probe. Test normal Eloquent
ownership/history mutation guards separately. The fixture account intentionally
has broad scoped UPDATE/DELETE and can bypass model events through raw SQL; do
not claim runtime column immutability from this account. Future development
runtime column grants and web integration are Stage19C decisions. SQL does not
enforce before+delta=after or the narrower service quantity cap; test those in the
real service and label their guarantee accurately.

## 7. Preservation, failure, recovery and cleanup

Before and after each phase, independently compare protected/development complete
preservation and the test's original nineteen-table schemas/records, allowing
only declared ledger additions, exact fixtures/counters and new-table state.
SHOW CREATE TABLE includes AUTO_INCREMENT: after fixture insertion/rollback or
cleanup, an old table's raw DDL hash may legitimately differ only by its approved
counter consumption. Compare structural columns/indexes/FKs and the exact counter
budget separately, or account for precisely that counter difference in expected
DDL. Preserve exact raw DDL in backups and independently match each backup's raw
schema digest; never strip counters from the archive to conceal consumption.
Retain private source hashes, per-connection identity/mode evidence, accepted SQL
errors, lock-wait evidence, transaction results and independent backup manifests.
Security and QA must independently accept the actual native results and final
preservation before cleanup or Stage19B PASS.

At the **first unexpected execution failure**, stop the affected workflow. Roll
back only its currently owned uncommitted transaction through normal transaction
handling; retain committed rows, schema, ledger, counters and diagnostic evidence.
Do not automatically retry, replay migrations, repair, down/drop, restore, change
privileges, switch to administrator or clean up. Planned assertions above are
expected test outcomes only when their exact code, rollback and preservation
checks pass. An unexpected code, connection, counter or timeout is a STOP.

MariaDB DDL may persist a table/FK before a migration ledger entry. Retain that
partial state and inspect it read-only. Never use hasTable skipping, fake ledger
rows, manual completion or replay as automatic reconciliation. Any continuation,
repair or restoration needs a new owner decision against the retained evidence.
Existing account lacks DROP; destructive migration down methods cannot be a
recovery shortcut. This protocol authorizes no destructive restoration rehearsal.

Only if the future owner Goal **explicitly approves cleanup**, all acceptance,
independent reviews, preservation and owned worker shutdown pass, and retained
evidence is complete, delete exactly these29 fictional rows child-first:

1. Eight movements IDs1–8, with exact product/actor/key/payload matching.
2. Two sidecars for products3/4, with store7/8 mappings and accepted balances.
3. Three products3/4/5, matching the fictional manifest.
4. Five store profiles7–11, matching applications7–11.
5. Five applications7–11, matching clients225–229 and accepted audit state.
6. Reviewer user39, matching the service-only manifest.
7. Five clients225–229, matching exact synthetic identities.

First verify the exact child set, counts, joins and lack of unrelated references;
use bounded predicates and assert affected-row counts8/2/3/5/5/1/5 within the
reviewed cleanup transaction. Any mismatch rolls back that transaction and STOPs.
Do not delete old role/client/admin records, migration rows, tables or databases.
After accepted cleanup expect21 tables,149 columns,22 ledger rows and32 total
records; all approved next counters stay monotonic at section5's final values.
Independently verify protected/development preservation again. Cleanup is not
authorized by this readiness document and is forbidden after an unexpected failure.

## 8. Decisions and exact next authorization

Before DDL, the owner must approve the exact test target, two pinned additive
migrations, backup/private-entry gates, preserved baseline, no-DROP/partial-DDL
failure protocol and native test/cleanup boundaries, including acceptance of
these integer storage definitions without backfill. Before native fixtures and
stock calls, approve test-only whole units, the explicit two adjusters, synthetic
reviewer and exact21-row/8-movement/counter budget. These approvals can be one
bounded Goal; no business policy is silently activated by SQL storage definitions.

The following broader decisions may wait until Stage19C because this protocol
adds no UI, catalogue filter, pricing/category/media mutations or public products:

| Owner policy | Proposed discussion default; not approved |
| --- | --- |
| Product publication/moderation | Unpublished until explicit reviewed transition |
| Legacy catalogue visibility | Preserve historical behavior until every public/nested read has an approved rule; never infer ownership |
| Business stock unit/precision | Confirm whole units or redesign deliberately before enabling real stock; isolated whole-unit tests decide no business policy |
| Price/currency/categories | No price/category writes until authoritative validation and money rules |
| Media/privacy | No new uploads; approve protected storage/access/limits before managed product media |
| Suspended-seller access | Deny management; separately decide catalogue and historical-order access |
| Administrator authority | No product override; reviewer39 exists only for these synthetic suspension tests |

**Exact next task:** separately authorize one controlled Stage19B native
acceptance on King/127.0.0.1:3306/`samass_stage16_auth_test`, using only the existing
scoped account for writes, fresh independently verified pre19/post21 backups,
reviewed fixed-target native entry, the two migrations once in one invocation,
exact fictional fixtures and eight-movement/concurrency/negative protocol above,
and explicitly conditional29-row cleanup if desired. Permit the existing fenced
read-only observer for preservation and actual lock waits. Stop at the first
unexpected failure and preserve evidence. No protected/development writes, grants,
new databases/accounts, migration replay, persistent flags, UI, provider/production
operations or Stage19C follows from that bounded approval.

Readiness source tests, source review and the dated read-only assessment are not
native migration/locking/constraint/backup-restoration acceptance. Publication of
this proposal does not mark Stage19B implementation complete.
