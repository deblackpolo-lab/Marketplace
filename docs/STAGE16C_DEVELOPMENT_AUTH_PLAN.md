# Stage16C: development authentication integration plan

Prepared 2026-10-25 UTC in canonical `C:\Users\Nana Kwadwo\Documents\Marketplace`.
Published Stage16B checkpoint: `main/12e15374d1ba97a49a91f64673b2fd7f1bf0aba7`.
**Planning/readiness only. No SQL, provisioning, backup, migration, administrator
creation, authentication enablement or persistent environment switch was executed
in this closure goal.** This file and the six companion handoff/instruction
changes remain uncommitted for review. Roadmap text does not authorize execution.

## Evidence and intended result

Use existing fictional development database `samassmarket_dev_v2` on
King / TCP127.0.0.1:3306 / MariaDB10.4.32. Preserve `samassmarketdb` and the retained
`samass_stage16_auth_test` database/account. No new database is proposed.
Fresh source checks at the published checkpoint passed175/2,043 authentication
pure tests and924/8,093 Stage15 pure tests. Prior native72/717 and28 cumulative
browser cases prove isolated Stage16B behavior, not this development integration.
Database numbers below are recorded25October acceptance, not fresh SQL inspection
in this planning goal. New execution must first establish the current baseline.

| Item | Required preflight development baseline | Required post-migration result, before fixtures |
| --- | --- | --- |
| Tables, including migrations | 16 | 17 |
| Columns, including migrations | 112 | 118 |
| Primary indexes | 16 | 17 |
| Secondary indexes | 28 nonunique | Same28 plus2 unique |
| Ledger | IDs1–15/batch1; nextID16 | Original15 unchanged; IDs16–18/batch2; nextID19 |
| Fictional storefront data | information1,categorie3,produit3; all12 other business tables empty | Same seven records/values and original business counters |
| Identity/role tables | client0,user0,role0 | Still0 until separately approved fixtures |

New final inventory: categorie, client, client_password_reset_tokens, commande,
information, ligne_commande, ligne_permission, migrations, permission, produit,
role, seller, similaire, transaction, type_permission, user and vue.
Preserve signed INT identifiers/references, nullable compatibility fields,
distinct profil/profile and fou_id/client_id, and DECIMAL(18,2) in produit.prix,
commande.montant, ligne_commande.somligne and transaction.montant.
No offre definition, new FK/cascade/CHECK, role seed, starter table or baseline
seeder replay is included. Seller is a sales-counter table, not a login identity.

## Exact migration scope and standard Laravel command

Only these unchanged files, in order, after approved preflight and backup:

1. `database/migrations/2026_10_24_000016_add_client_authentication_fields.php`:
   nullable client.email_verified_at TIMESTAMP; auth_status VARCHAR(20) NOT NULL
   DEFAULT pending; `client_email_unique(email)`. Original16columns become18;
   original three nonunique indexes remain.
2. `database/migrations/2026_10_24_000017_add_administrator_authentication_fields.php`:
   user.auth_enabled TINYINT(1) NOT NULL DEFAULT0; `user_login_unique(login)`.
   Original10columns become11; original nonunique login index remains.
3. `database/migrations/2026_10_24_000018_create_client_password_reset_tokens_table.php`:
   InnoDB/utf8mb4_unicode_ci; email VARCHAR(255) primary key, token VARCHAR(255)
   NOT NULL, created_at nullable TIMESTAMP. No administrator broker is created.

Reviewable future command, **not authorized to run now**:

```powershell
& 'C:\php84\php.exe' artisan migrate --database=mysql --no-interaction `
  --path=database/migrations/2026_10_24_000016_add_client_authentication_fields.php `
  --path=database/migrations/2026_10_24_000017_add_administrator_authentication_fields.php `
  --path=database/migrations/2026_10_24_000018_create_client_password_reset_tokens_table.php
```

The command is valid only inside the reviewed process-specific configuration and
verified existing connection described below. Do not paste it into the ordinary
current environment. Preconnect/verify the existing database before invoking
Laravel migration, preventing any missing-database helper from creating a target.
No default migration discovery,15baseline paths, --seed, --step, --force, schema
dump loading, legacy runner or reset/fresh/refresh/wipe command. Batch2 is based
on fresh confirmation of batch1/nextID16; unexpected ledger state stops execution.

## Credential boundaries and proposed provisioning

Existing `samass_dev_v2_setup@127.0.0.1` has SELECT,INSERT,CREATE,ALTER on the
literal escaped `samassmarket\_dev\_v2` schema, no global access/GRANT OPTION/role.
Freshly verify these grants and private credential usability. Do not persist
this DDL-capable account in web configuration or widen it.
Installed Laravel MySqlGrammar emits ALTER TABLE ADD UNIQUE for these two indexes;
MariaDB permits that through ALTER. Extra INDEX or DROP is unnecessary for these
exact migrations; INDEX is needed for standalone CREATE INDEX.
[MariaDB GRANT reference](https://mariadb.com/docs/server/reference/sql-statements/account-management-sql-statements/grant).

Two proposed new accounts require explicit owner approval and authoritative
all-host absence checks. Stop on any existing account; no IF NOT EXISTS,
replacement, revoke, deletion, silent adoption or administrator fallback.
Passwords must be distinct, securely generated and privately stored/verified;
never arguments, reports, handoff text, logs or tracked files. Display only safe
grant summaries because SHOW GRANTS can contain authentication hashes.

### Runtime account: one CREATE USER plus ten table/column GRANT statements

Provision only after all three migrations pass and the token table exists.
This is a proposed development profile, not production authority. Table-qualified
identifiers below are literal; there is no database wildcard pattern.

```sql
CREATE USER 'samass_dev_v2_app'@'127.0.0.1'
  IDENTIFIED BY <private_generated_password_literal>;
GRANT SELECT ON `samassmarket_dev_v2`.`information` TO 'samass_dev_v2_app'@'127.0.0.1';
GRANT SELECT ON `samassmarket_dev_v2`.`categorie` TO 'samass_dev_v2_app'@'127.0.0.1';
GRANT SELECT ON `samassmarket_dev_v2`.`produit` TO 'samass_dev_v2_app'@'127.0.0.1';
GRANT SELECT ON `samassmarket_dev_v2`.`similaire` TO 'samass_dev_v2_app'@'127.0.0.1';
GRANT SELECT ON `samassmarket_dev_v2`.`seller` TO 'samass_dev_v2_app'@'127.0.0.1';
GRANT SELECT, INSERT ON `samassmarket_dev_v2`.`client` TO 'samass_dev_v2_app'@'127.0.0.1';
GRANT UPDATE (`password`, `email_verified_at`, `auth_status`)
  ON `samassmarket_dev_v2`.`client` TO 'samass_dev_v2_app'@'127.0.0.1';
GRANT SELECT ON `samassmarket_dev_v2`.`user` TO 'samass_dev_v2_app'@'127.0.0.1';
GRANT UPDATE (`password`) ON `samassmarket_dev_v2`.`user` TO 'samass_dev_v2_app'@'127.0.0.1';
GRANT SELECT, INSERT, DELETE ON `samassmarket_dev_v2`.`client_password_reset_tokens`
  TO 'samass_dev_v2_app'@'127.0.0.1';
```

The fifth guest SELECT on seller preserves homepage sales-counter reads in
AuthentificationController::accueil. It allows no seller mutations/onboarding.
Client UPDATE columns support native verification/password changes; user password
UPDATE supports automatic native rehash. Client INSERT cannot constrain inserted
role/status values by itself: retain the existing validated fixed-customer
registration and all authorization boundaries. Runtime has no user INSERT,
auth_enabled UPDATE, client DELETE, migrations access, role/permission mutation,
financial-table access, DDL, global privileges or GRANT OPTION.
These grants are source-derived proposals, not actual-runtime-tested credentials.
Verify native provider row-lock/rehash/token statements under the exact approved
account before enablement; insufficient privilege stops the workflow rather than
authorizing an improvised grant.

### Backup account: one CREATE USER plus sixteen exact SELECT grants

Proposed `samass_dev_v2_backup@127.0.0.1`, different private credential. The exact
pre-migration sixteen tables are information,categorie,client,produit,seller,
similaire,role,vue,type_permission,user,commande,ligne_commande,transaction,
permission,ligne_permission,migrations. The operation proposal is one CREATE USER
and one SELECT-only GRANT for each listed qualified table,17 statements total;
no schema wildcard, global, FILE, LOCK TABLES, RELOAD, SHOW VIEW, DML or DDL rights.
The exact proposed17 statements are:

```sql
CREATE USER 'samass_dev_v2_backup'@'127.0.0.1'
  IDENTIFIED BY <different_private_generated_password_literal>;
GRANT SELECT ON `samassmarket_dev_v2`.`information`
  TO 'samass_dev_v2_backup'@'127.0.0.1';
GRANT SELECT ON `samassmarket_dev_v2`.`categorie` TO 'samass_dev_v2_backup'@'127.0.0.1';
GRANT SELECT ON `samassmarket_dev_v2`.`client` TO 'samass_dev_v2_backup'@'127.0.0.1';
GRANT SELECT ON `samassmarket_dev_v2`.`produit` TO 'samass_dev_v2_backup'@'127.0.0.1';
GRANT SELECT ON `samassmarket_dev_v2`.`seller` TO 'samass_dev_v2_backup'@'127.0.0.1';
GRANT SELECT ON `samassmarket_dev_v2`.`similaire` TO 'samass_dev_v2_backup'@'127.0.0.1';
GRANT SELECT ON `samassmarket_dev_v2`.`role` TO 'samass_dev_v2_backup'@'127.0.0.1';
GRANT SELECT ON `samassmarket_dev_v2`.`vue` TO 'samass_dev_v2_backup'@'127.0.0.1';
GRANT SELECT ON `samassmarket_dev_v2`.`type_permission` TO 'samass_dev_v2_backup'@'127.0.0.1';
GRANT SELECT ON `samassmarket_dev_v2`.`user` TO 'samass_dev_v2_backup'@'127.0.0.1';
GRANT SELECT ON `samassmarket_dev_v2`.`commande` TO 'samass_dev_v2_backup'@'127.0.0.1';
GRANT SELECT ON `samassmarket_dev_v2`.`ligne_commande` TO 'samass_dev_v2_backup'@'127.0.0.1';
GRANT SELECT ON `samassmarket_dev_v2`.`transaction` TO 'samass_dev_v2_backup'@'127.0.0.1';
GRANT SELECT ON `samassmarket_dev_v2`.`permission` TO 'samass_dev_v2_backup'@'127.0.0.1';
GRANT SELECT ON `samassmarket_dev_v2`.`ligne_permission` TO 'samass_dev_v2_backup'@'127.0.0.1';
GRANT SELECT ON `samassmarket_dev_v2`.`migrations` TO 'samass_dev_v2_backup'@'127.0.0.1';
```

The execution approval must include these exact17 statements; this plan is not
authority to improvise grants. An already-existing correctly scoped backup
account may be used only after separate authoritative verification and approval;
do not create a duplicate account unnecessarily. The existing protected7-table
backup account and fixed Stage15 driver do not cover this16-table development DB.
Do not widen/repoint them. Postmigration token-table backup access is not included;
review an additional explicit table grant only if a later backup requires it.

## Future preflight, backup and execution order

1. Approve the exact operation bundle below. Use a maintenance window, quiesce
   writers and retain before-state evidence. Inspect actual Git/source/migration
   hashes and protect .env/APP_KEY/runtime files before any browser/config activity.
2. Verify King,version10.4.32,TCP127.0.0.1:3306, DATABASE(), CURRENT_USER(), NULL
   CURRENT_ROLE() and effective grants on each actual account connection. Check
   the three database inventories with qualified visibility; invisibility is not
   absence. No credentials from the isolated Stage16B account may be repointed.
3. Establish the development baseline above and unchanged original/test snapshots.
   Check exact18 intended source hashes, exclude the three legacy starters and
   schema dumps, verify15old ledger rows/nextID and missing auth fields/indexes/
   token table. Count null/blank/length/case/trim/actual-collation identity collisions
   without printing rows. Since accepted client/user/role tables are empty, any
   new record is unexpected and requires review; never merge/delete/backfill it.
4. Account authoritatively for views,triggers,routines,events,FKs/CHECKs and all
   table engines/collations. Accepted state has no extra objects. Stop on new
   objects: SELECT-only backup visibility cannot prove hidden objects absent.
5. Provision/verify only the approved backup account using provisioning authority,
   with negative access checks to original/auth-test/unrelated databases. Confirm
   logging configuration cannot record private passwords or proof-bearing inputs.
6. Make a consistent private backup of all16tables, ledger included, while writers
   remain quiescent. Prefer bundled native MariaDB dump with --single-transaction,
   --quick, --skip-lock-tables and exact table enumeration; skip triggers only
   after authoritative zero-object confirmation. No global lock/log/settings or
   administrator dump fallback. Credential options belong in a private protected
   temporary defaults file or secure stdin-capable launcher, never plaintext argv.
   Retain private schema,ordered rows,counters,counts,ledger and SHA256 manifest.
7. Independently compare backup artifact CREATE definitions and decoded records
   with the canonical source snapshot for every table, including empty tables and
   seven existing fictional rows. Exit0/file hash alone is insufficient. Review
   the checker and its private failure handling before use; no new checker was
   implemented/tested in this goal. If verification cannot be established, stop
   before DDL. Do not claim a restore rehearsal without a separately authorized
   restore target and actual evidence. Preserve recovery instructions and backup.
8. Configure a private one-shot standard Laravel process with the existing setup
   account. Resolve exact mysql target before first PDO: no DATABASE_URL/DB_URL,
   socket, replicas, alternate connections, prefix, stale config/route caches or
   schema dump. Use normal configuration/bootstrap/ConsoleKernel support, not a
   new migration framework or changes to old protected runners. Preconnect and
   verify the existing target; do not invoke migration before the following
   strict-session gate succeeds on its actual connection.
9. Enforce/verify six SESSION modes on every actual setup/runtime/reconnected PDO:
   ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,
   ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION. Compare global mode unchanged;
   strict=true alone is not evidence of actual connection/session configuration.
   Only after this gate succeeds may the single three-path migrate invocation
   execute on that verified setup connection. Recheck any reconnected writing
   connection before subsequent statements; no first DDL may precede this gate.
10. Verify exact schema/index/default/ledger deltas and original-column data,
    counters,DECIMAL definitions and original/test DB equality before fixtures.
    Provision/verify runtime account only after schema acceptance; no privilege
    widening to cure failed tests. Negative reads of other DBs must remain denied.
11. Under separate explicit fictional-record authority, register a unique
    example.test customer through the actual flow. Use a private standard Laravel
    Hash::make/model transaction under the existing setup account for at most one
    fictional administrator, with an explicit identity/enablement choice. No
    default/shared password, raw-secret output, administrator seeder/public route,
    historical account import or role seeds. Runtime cannot provision administrators.
12. Test process-only local integration first, with the profile below, independent
    Security/QA review and preserved evidence. Stop owned processes and compare
    original/test DBs and intended development changes. Retain approved fictional
    fixtures; no automatic DELETE/database/account cleanup. Only after acceptance
    may a separately approved persistent development switch be proposed/applied.

## Development configuration and private notification choice

No application controller, view, route or auth architecture rewrite is inherently
needed. The smallest future source addition is a reviewed thin local process
profile/launcher using existing Laravel configuration and mail/notification fakes,
plus focused target-specific integration tests. Do not repoint the Stage16B native
test environment: it hardpins samass_stage16_auth_test and retained evidence.

- APP_ENV local, APP_DEBUG false, APP_URL one exact127.0.0.1 origin/approved port;
  retain APP_KEY, private runtime backups and loopback-only binding. No public URL.
- Dedicated runtime credentials; exact mysql/samassmarket_dev_v2; resolve effective
  config before connection. Source config/database.php uses DATABASE_URL, so
  checking only DB_URL is insufficient. Check all cached/ambient alternatives.
- `CACHE_DRIVER=file` is required by current config/cache.php. Merely setting
  CACHE_STORE does not change this project’s default. Reconcile both when present
  and prove real cross-request limits; never use array cache for web throttling.
- File sessions, distinct development cookie/cache identity and private session/
  cache/view paths; back up original runtime before browsing and avoid garbage
  collection of original sessions. Keep HttpOnly/SameSite and native CSRF intact.
- Foundation true only inside the approved development process after schema and
  account checks. Notifications remain false until an approved fake/private local
  capture process is installed and reviewed. Native Notification::fake/array mail
  avoids real delivery, but array mail alone is not a persistent usable inbox.
- Recommended developer flow: native notifications fake within the bounded local
  process; retrieve only fictional verification/reset action URLs through private
  operator tooling/memory. No public HTTP proof endpoint, ordinary log mail, shared
  screenshots, proof-bearing argv or raw server/proxy/access logs. Local capture
  and proof use are a prerequisite to claiming manual recovery usability.
- Session notification settings do not globally sanitize exception/access logs.
  Handler suppression covers matched auth routes; debugfalse/null-or-reviewed
  redacted application logs and proof/query omission in owned server logs must be
  verified before browsing. Block real mail, payment and other external services.
- Persistent .env database/flag changes are a later explicit switch operation,
  never implicit in passing process-only tests. No global MariaDB/Codex changes.

## Proposed acceptance and owner decisions

QA acceptance must include exact target/privilege/strict-mode identity; schema and
ledger delta; original seven fixture values/counters and protected/test DB equality;
native registration/duplicate/invalid input, modern hashes, pending restrictions,
signed verification ownership/expiry/tampering, active/suspended login, generic
recovery, invalid/expired/foreign/reused reset proofs, changed-password login,
session rotation/current-browser logout/other-device password revocation, guard
isolation, actual CSRF and cross-request IP+collation-identity throttling. Include
private fictional administrator login/logout/no public provisioning/recovery and
seller/legacy/permission/payment denials. No RefreshDatabase or existing suites
that write/reset development fixtures. New tests must explicitly enumerate their
permitted target/owned records and any transaction cleanup before execution.

Browser checks: existing English/French guest storefront, categories/details/
popups/locale links plus auth forms and approved fictional flows at desktop/mobile.
Normal clicks with completed modal/locale navigation, no force-click/sleep repair.
Existing Blade/jQuery layouts/assets/copy/features must remain preserved.
Independent Security/QA acceptance and all final preservation checks are required.

| Owner decision | Recommended bounded development choice; not implemented |
| --- | --- |
| Historical MD5 | No import or login fallback. Empty fictional development identities use modern hashes. Any historical transition requires a separate identity-verified recovery plan. |
| Identity/status | Preserve client pending+unverified, active+verified and suspended/inconsistent denial; no legacy etat/profil/profile/roles backfill or automatic activation. |
| Administrator | Explicitly approve one fictional identity and whether auth_enabled=true. Nonpublic private Hash-backed provisioning; no runtime INSERT/user-enable privilege. |
| Trusted administrator recovery | Keep public recovery absent. Owner-operated out-of-band identity verification/credential replacement remains a separately approved, audited process; login/tel is not email. |
| Notifications/privacy | Approve native fake/private local proof capture; no real mail or log transport. Specify the one trusted origin and private evidence/operator access. |
| Seller/business authority | Keep seller approval disabled until Stage18 and full business authorization until Stage17. Customer/admin authentication does not open denied legacy routes. |
| Persistent integration | Approve process-only testing first; any .env runtime/database/flag switch remains explicitly separate and reversible. |

## Stop/recovery and exact next approval

MariaDB10.4 DDL and migration-ledger inserts are not an atomic application
transaction. Any unexpected server/account/data/grant/cache/object/schema/ledger,
backup validation failure, DDL error or preservation mismatch stops the affected
workflow. Keep authentication OFF, stop owned servers, preserve private evidence,
backup and partial tables/ledger. No automatic retry, down/rollback, ledger repair,
DROP/recreate, restore, cleanup, account replacement or administrator fallback.
Restoring prior private configuration stops runtime access; it does not undo DDL.
Any data restoration needs a separately reviewed exact target/operation proposal.

**Exact next milestone requiring owner authorization: Stage16C bounded development
integration execution** on existing samassmarket_dev_v2: fresh read-only preflight,
reviewed exact backup account17statements/runtime account11statements if absent,
verified private16-table backup, one three-path migration invocation, specified
fictional customer/administrator writes and loopback-only fake-delivery integration
tests. Review the required thin process profile and backup checker before those
writes; this plan is not evidence that either has been implemented. Accept or
revise the decision table. Exclude persistent switching unless it is separately
named in the approval. No original/test DB writes, new databases, production,
real mail/payments, cleanup, further publication, Stage17 or UI redesign.

See [engineering state](ENGINEERING_STATE.md), [production roadmap](PRODUCTION_ROADMAP.md)
and [portable ChatGPT handoff](CHATGPT_PROJECT_HANDOFF.md) for current publication
and evidence. Specialist findings were reconciled by the coordinator; all future
SQL and operational steps in this file are proposals only.
