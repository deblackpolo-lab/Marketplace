# Samass Market engineering state

Last Updated: 2026-10-23 (UTC)

## Project, source of truth, and business model

Samass Market is an existing general multi-vendor e-commerce marketplace, modernized from Laravel 7. Preserve useful features and existing data. It is not a pharmacy-specific application; legacy artwork is not a business-model decision.

Canonical repository: https://github.com/deblackpolo-lab/Marketplace (private). Clean workspace: sibling folder Marketplace under the developer's Documents directory. Primary branch: main. Stage 14A starts fresh history; legacy hashes below are provenance references only, never ancestors to push. Use git status, git log, and git rev-parse HEAD for the current exact revision.

Publication status: Stage 14A source publication VERIFIED on 2026-10-23. Initial clean source commit ac1405a319bebb175cde6003d187ebea7ed591ab was pushed normally to private origin/main (exit 0). Git remote SHA and authenticated GitHub API content checks matched AGENTS.md, this handoff, the roadmap and README. A documentation-only follow-up records this evidence; use git rev-parse HEAD / origin/main for the latest exact documentation commit.

Latest approved checkpoint: Stage 14C was accepted by the user. The two Stage 14B/14C
records alone were secret-scanned, staged/reviewed and committed as
f0236448fb3e15b196380234ef259a57ef2b25b6 (docs: record verified Stage 14B and 14C results).
Normal push exited 0 and remote main matched that SHA. Team workflow/configuration
and Stage 15 planning records below are newer documentation/configuration work;
inspect Git status/log for their separately reviewed checkpoint/publication state.

Stage 15 planning/team checkpoint e372d80af12e67e9fad24ab9076dfe3cad857289 was
committed and pushed through the prior reviewed permission flow. Stage 15A below
started from that clean main baseline. Its exact 17-file checkpoint was explicitly
authorized in the Stage 15B request and committed/pushed as
b8b3942dff85c67bfe344c1dd179c10fe2ba559f. New Stage 15B preparation remains
uncommitted; checkpoint authorization does not authorize publishing later changes.

## Stage 15B: controlled database rehearsal closeout (2026-10-23 UTC)

**PASS for the explicitly approved local disposable rehearsal.** Canonical
C:\Users\Nana Kwadwo\Documents\Marketplace, main, HEAD/origin-main
b8b3942dff85c67bfe344c1dd179c10fe2ba559f. The owner's latest request authorized
the bounded backup, two disposable databases, strict sessions, migration/Feature
and recovery scenarios, restoration and success-gated cleanup. That approval is
now consumed. No Stage 15C/16, protected-source writes or publication occurred.
Earlier preparation/provisioning statements below are historical and superseded
by this execution closeout; never replay their commands from documentation alone.

### Current execution evidence and preservation

- Actual configured samass_database, samass_backend, samass_security and samass_qa
  were reused as /root/stage15_database, /root/stage15_backend,
  /root/stage15_security and /root/stage15_qa. Maximum three concurrent subagents,
  no descendants. Database/backend independently reviewed exact source readiness;
  Security and QA independently reviewed source and actual sanitized execution
  records before cleanup. Coordinator alone executed native operations and owns
  these two permanent records. Agent reviews did not replay SQL or inspect secrets.
- Starting Git status was the expected six tracked modifications and two untracked
  driver/test files, index empty. All 433 inventoried project/source/.env/runtime
  files were byte-identical after execution and before documentation. Existing
  uncommitted implementation/configuration was retained; no application, migration,
  dependency, .env, agent configuration or global configuration change was needed.
- Mandatory native preflight PASS: TCP127.0.0.1:3306, MariaDB10.4.32-MariaDB,
  hostname King; both exact disposable names ABSENT. A separate existing-owner
  connection performed SELECT/SHOW-only full-inventory/object attestation and
  account/logging checks; it was never used for rehearsal writes or as fallback.
  No other protected-database connection or active InnoDB transaction was present
  at the final preflight. No test/application server was started or application
  provider executed.
  Existing XAMPP Apache processes were left untouched; no HTTP requests were made.
- Full protected samassmarketdb inventory: seven InnoDB BASE TABLEs, no hidden
  extra table/view, trigger, event, routine or FK. Expected columns/defaults/indexes,
  actual AUTO_INCREMENT schema hashes, ordered-record hashes and six migration
  IDs/names/batches matched the accepted baseline before, after tests and after
  cleanup. Counts remain categorie3/client0/information1/migrations6/produit3/
  seller0/similaire0. Metadata fingerprint remains
  8b528953fdf793d79aab6562d84322a84ca2a9635848b32d1676601904c6d7ee.
- Both fresh scoped TCP identities, NULL active roles and actual private SHOW GRANTS
  parsing PASS. Writer remains SELECT/INSERT/CREATE/ALTER/DROP on only the two
  literal database names; protected COUNT access was denied. Reader remains SELECT
  on the exact seven protected tables. No account, privilege or role was changed.
- Ambient/alternate URL/socket/cache overrides absent; cached application config
  absent. Isolated guards pass before vendor/application bootstrap and never load
  application .env/config/providers. Native credentials were decrypted from existing
  CurrentUser-DPAPI ciphertext in memory, passed only through child-process inputs,
  never argv, project files, output or plaintext credential storage. No admin fallback.

### Backup, native tests, recovery and restoration

Run ID: **20261023T231732Z-10f4a57f**. Private retained evidence directory:
C:\Users\Nana Kwadwo\.codex\backups\samassmarket\stage15b-20261023T231732Z-10f4a57f.
Fresh-directory native ACL/reparse/owner preflight PASS before archive bytes;
native per-file privacy checks PASS afterward. Only the current Windows user,
SYSTEM and Administrators have allowed access. No existing ACL was weakened.

1. Scoped-reader backup PASS: repeatable-read consistent READ ONLY transaction,
   two independent seven-table captures in the same snapshot and post-transaction
   drift check. Archive, manifest and checksums were written exclusively/private.
   An independent verifier checked all file hashes, canonical schemas/typed rows/
   counters/ledger, shared digest codec and equality to the separate preflight
   source fingerprint manifest BEFORE disposable database creation.
2. Scoped-writer CREATE PASS for exactly samass_stage15_rehearsal and
   samass_stage15_restore, utf8mb4/utf8mb4_unicode_ci, absent-name rechecks and
   own-run intent/per-database/final receipts. No IF NOT EXISTS or target reuse.
3. Scoped-writer restore PASS: exactly seven canonical CREATE definitions and
   explicit-column prepared record inserts into the empty restore target only.
   Original schema/counters, typed rows, seven counts and six ledger records matched
   the independently captured manifest exactly; restoreverified.json retained.
4. Native rehearsal Feature PASS: PHP8.4.27/PHPUnit12.5.40, exit0,
   **1 test / 418 assertions**, no warnings/skips/stderr. Used only the fifteen
   explicit business paths, installing six baseline definitions/fixtures then nine
   approved new definitions. Verified sixteen tables/fifteen ledger entries,
   signed IDs, DECIMAL(18,2), nullability, lengths, engine/collation, nonunique
   index order, optional payment fields, UTF-8/long proof values and strict overflow
   rejection. Compatibility permits documented negative/orphan/duplicate values;
   this is not business-integrity or payment acceptance.
5. Recovery assertions PASS: incompatible unledgered role conflicts; its own first
   synthetic role drop; injected ledger-log failure AFTER successful role DDL;
   six-entry ledger/six-table fixture preservation; retry conflicts with persisted
   unledgered DDL; its own second role drop; successful nine-path completion and
   fifteen-path second-run no-op with unchanged snapshots. These were intentional
   bounded failure scenarios. No unexpected workflow failure or uncontrolled repair.
6. Separate restored-backup Feature PASS: **1 test / 10 assertions**, exit0,
   no warnings/skips/stderr. Restore's seven schema/ordered-row/count digests and
   six migration records exactly matched the independent source manifest.
7. Each actual selected disposable driver/Feature/acceptance/cleanup connection
   checked exact account/grants/target before one fixed SESSION initialization and
   verified STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,
   ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION. No-database bootstrap
   connections handled only fixed schema CREATE/DROP. Global and protected-session
   modes stayed NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION. General/slow/
   binary/performance logging flags remained0, no audit plugin/settings changes.
8. Pure guards/source/fake-driver suite also PASS: **328 tests / 2,764 assertions**,
   exit0, PHP8.4.27/PHPUnit12.5.40. This is separate from the two native Feature runs.

Archive SHA-256: f700ab2732d6eedd6d9868293d115b89579204b9d6140897830f5553a5b6c59e.
Manifest SHA-256: 5eb59b9deadc5c2a1bc68e388bc80165259ba90e04af9eff4fdfe046bfd382fc.
checksums.json SHA-256: ac3177f1af01a93bf4c4c7342eaab79b21e7a0d8cb4e6f034ae62d082b562f17.
Use Guard::snapshotDigest's default slash escaping and typed PDO scalar values;
the historical Stage15A slash-unescaped row codec is not the restore manifest.

### Independent review, cleanup and exact next task

Database reconciled actual results with source: PASS. Security and QA independently
compared sanitized preflight/acceptance/restored fingerprints and native test
outputs: PASS, no cleanup blocker. After these actual reviews, coordinator prepared
the true success.json/test-result.json records and pinned their hashes under review
reference owner-controlled-stage15b-20261023/coordinator-security-qa-reviewed-
20261023T231732Z-10f4a57f. This refers to the owner's conditional cleanup approval
and coordinator/specialist result review; it is not a new human message or an
automatic cryptographic execution attestation.

Cleanup PASS, exit0: driver independently rechecked creation provenance, reviewed
test/restore/protected equality and complete final rehearsal snapshot including
post-boundary AUTO_INCREMENT counters, strict sessions and grants immediately
before each exact DROP DATABASE. Only the two approved disposable targets were
deleted. Own-run dropped-0.json/dropped-1.json retained. Post-cleanup full metadata,
scoped access/grants and protected fingerprints/ledger/count/global-mode/logging
checks PASS, both disposable names ABSENT. Thirteen driver evidence files passed
native privacy/read/hash and same-run creation/drop receipt verification. Backup,
manifest, checksums, success/test records and sanitized execution results remain
private outside Git; no evidence or account was deleted. Final Security/QA reviews
use independently inspected recorded evidence, not separate SQL execution.

Secret-free inspection/launcher/verifier code and sanitized test output retained at
C:\Users\Nana Kwadwo\AppData\Local\Temp\samass-stage15-execute-20261023T231732Z-10f4a57f;
execution-results-sanitized.json is also retained in the private backup directory.
No unexpected failure state remains. Future mismatch means stop/retain evidence,
never replay creates/cleanup, widen grants, reset data or use administrator fallback.

Current mission edits only ENGINEERING_STATE.md and PRODUCTION_ROADMAP.md. All
other431 inventoried files remain byte-identical, no new/missing project files;
index empty, same eight outstanding files, main/HEAD/origin-main b8b3942. No
commit/push, PHPUnit cache, PHP test process or new server remains. Full Stage15
is unfinished: offre and identity/ownership/currency/state/financial-history and
critical authentication/authorization/payment/TLS decisions remain open.

**Exact next task:** review a separate Stage15C protected-local migration proposal
for samassmarketdb, with explicit nine pending paths, maintenance/preservation,
fresh verified backup, appropriately scoped migration credentials/privileges,
strict-session and partial-DDL/ledger recovery authority. Existing test credentials
cannot access this protected database. Stage15B's technical rehearsal gate PASS
makes that proposal ready for separate review/approval; no protected-local SQL,
new grants/accounts, business enablement, Stage16 or publication is authorized.

## Stage 15B: preparation and scoped provisioning history (superseded above)

**PARTIAL.** Canonical C:\Users\Nana Kwadwo\Documents\Marketplace, branch main.
Stage 15A checkpoint PASS; disposable database execution remains UNAUTHORIZED and
UNEXECUTED. This section supersedes the historical Stage 15A next-task wording,
example target names and connector's former refusal to initialize session mode.
The owner's Stage 15B request explicitly requires a second target-specific human
approval after this preflight. Full Access / approval_policy=never is intentional
and does not replace that gate. Stage 15C, authentication and payment work excluded.

### Scoped credential provisioning closeout (2026-10-23 UTC)

**PASS for the specifically approved account step only.** The owner authorized
exactly the two CREATE USER and nine GRANT statements below, local pre/post
read-only verification and permanent record updates. Canonical Marketplace/main,
HEAD/origin-main b8b3942dff85c67bfe344c1dd179c10fe2ba559f. Existing eight outstanding
files were retained; no staging, commit or push. Overall Stage 15B remains PARTIAL.

Coordinator performed native execution after independent configured Database and
Security reviews of the exact SQL and temporary secret-free helpers. Both reviews
passed. At most three concurrent subagents, no nested delegation. Native execution
ran ONCE, exit 0, completed **11/11: two CREATE USER and nine GRANT**. No account
replacement, ALTER USER, revocation, deletion, privilege repair or extra statement.
QA and Security independently reviewed sanitized native results, preserved baseline
and the exact helper source: PASS, no scope mismatch. Their reviews did not replay
SQL or decrypt credentials. Security additionally verified the actual vault
directory's owner/protected inheritance, exactly three allowed identities and no
reparse ancestors through read-only ACL metadata, without reading ciphertext.

Preflight immediately before provisioning confirmed:

- TCP 127.0.0.1:3306, MariaDB 10.4.32-MariaDB, hostname King, server_id 1,
  C:\xampp\mysql\data\. Both account names absent across all host variants.
- Exactly seven protected InnoDB BASE TABLEs, no triggers/events/routines and both
  disposable names absent. Schema/index/default/counter/ordered-row hashes,
  counts and six original migration records matched the accepted baseline.
- general_log=0, slow_query_log=0, log_bin=0, performance_schema=0 and no audit
  plugins. No logging/global settings were changed; unsafe/unknown logging would
  have stopped execution. SQL mode was exactly the recorded nonstrict baseline.
- Independent normalized comparison of all 11 runtime templates against the
  approved document block passed; identifier pattern bytes retained one literal
  backslash before each underscore. PDO quoted only private password literals.

Credentials: two independent 32-byte cryptographic random values, printable encoded
in memory. Before the first CREATE USER, a fresh outside-Git vault was created with
inheritance disabled and allow rules only for current Windows SID, SYSTEM and
Administrators. Owner/reparse/ACL checks passed. Only CurrentUser-DPAPI ciphertext
was written; flush and decryption round-trip comparison passed before SQL began.
Plaintext reached PHP only through redirected stdin, never argv, environment,
project files, output, documentation or log streams. Raw grants/password hashes
were parsed privately and never printed or retained in unencrypted receipts.

Private credential recovery reference (never commit/copy its contents):
C:\Users\Nana Kwadwo\.codex\secrets\samass-stage15-20261023T230515Z-3f490a6a\credentials.dpapi.
It is bound to the same Windows user's DPAPI identity. Future approved operations
must decrypt in memory and pass only their scoped credentials through process-only
inputs; do not put them in .env or use the administrative account for tests.
Nonsecret progress/final receipts are retained in that same private directory.

Actual fresh TCP verification, WITHOUT database-changing tests:

- samass_stage15_test@127.0.0.1: exact CURRENT_USER, CURRENT_ROLE NULL; private
  SHOW GRANTS parser PASS for only SELECT/INSERT/CREATE/ALTER/DROP on the two
  literal escaped database scopes. SELECT 1 succeeded; SELECT COUNT(*) on protected
  samassmarketdb.information was denied with a permission error as required.
- samass_stage15_backup@127.0.0.1: exact CURRENT_USER, CURRENT_ROLE NULL; private
  SHOW GRANTS parser PASS for only seven individual table SELECT grants. SELECT 1,
  protected metadata/SHOW CREATE/counts/ordered-row digests and ledger reads passed;
  its complete visible approved snapshot matched the administrator baseline.
- Parser accepted the server's real SHOW GRANTS presentation without any source
  change; global USAGE only, no global access privilege, role/PROXY/GRANT OPTION,
  wildcard scope, extra table/schema or localhost identity fallback. Administrative
  read-only account inventory confirmed exactly these two new @127.0.0.1 rows.

Administrative post-verification confirmed full protected inventory/no extra
objects, every schema/row hash/counter/count and six ledger rows unchanged; global
SQL mode and all logging flags unchanged. Counts: categorie 3, client 0,
information 1, migrations 6, produit 3, seller 0, similaire 0. Metadata fingerprint
remains 8b528953fdf793d79aab6562d84322a84ca2a9635848b32d1676601904c6d7ee.
Global mode remains NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION. Both
samass_stage15_rehearsal and samass_stage15_restore remain ABSENT.

No CREATE/DROP DATABASE, strict/session/global SET, migration, seeder, application
bootstrap, backup/export/import/restore, cleanup, Feature test, business-record
write, payment/provider/production operation or installation occurred. Only the
approved account/privilege system records changed. Account access verification is
actual native evidence; CREATE/ALTER/DROP/INSERT capabilities on disposable data
are verified as grants only, never exercised in this approval.

Source regression before execution: PHP 8.4.27/PHPUnit 12.5.40, dedicated pure suite
PASS **328 tests / 2,764 assertions**, exit 0 (1.461 seconds / 22 MiB); temporary
PHP helper lint and PowerShell parser PASS. No project executable/test source was
changed. Temporary secret-free code/baseline/sanitized result evidence is outside
the repository under AppData\Local\Temp\samass-stage15-provision-4a0bc6f5455b4dc48f99a5972b2edf20.
These are provisioning evidence/helpers, not database backups or general SQL tools.

Final project preservation: all 433 starting files accounted for; 431 byte-identical
and only ENGINEERING_STATE.md/PRODUCTION_ROADMAP.md edited in this account step,
no added/missing project files. All six prior code/test/config changes retained
byte-for-byte. .env/runtime/migrations/application/agent configuration unchanged.
git diff --check PASS, staged index empty, HEAD/origin-main still b8b3942. Overall
working status remains the prior six tracked modifications plus two new files;
no commit/push, PHP process, PHPUnit cache or test server. Private vault and
temporary provisioning evidence are outside Git; no credential/plaintext export.

**Exact next task:** obtain separate explicit target-operation approval for the
bounded Stage 15B private backup/disposable creation/strict-session/rehearsal/
restore workflow below, with any successful cleanup separately included. Provisioning
approval is exhausted; do not rerun account SQL or begin that database execution.
Preserve ciphertext and accounts; later revocation/deletion needs its own approval.

### Previous owner decision: scoped access and driver source only

The owner accepted the preflight/preparation and authorized bounded driver source
implementation plus non-destructive tests. **The globally privileged account is
prohibited for migration, restoration, cleanup and automated database-changing
tests.** The earlier option to accept that account's risk is withdrawn. Credential
provisioning itself requires a new owner approval; no CREATE USER, GRANT, database
creation/deletion, restore, migrations, Feature writes or global changes are
authorized in this source-only continuation. No actual backup is authorized/run.

Current baseline: main/b8b3942dff85c67bfe344c1dd179c10fe2ba559f, with the five
accepted uncommitted preparation files preserved. A new 431-file source/.env/runtime
hash inventory was captured before this continuation. Coordinator owns XML and
permanent records, Backend owns the new driver and Guard integration, Database
prepares scoped SQL, Security reviews read-only and QA owns independent pure tests.
At most three concurrent specialists, no nested delegation, no database connection
or SQL execution in this continuation. Earlier database observations below are
accepted preflight evidence, not a new live check or newly provisioned access.

### Exact scoped account SQL approved and executed (DO NOT RERUN)

Provisioned distinct local accounts: samass_stage15_test@127.0.0.1 and
samass_stage15_backup@127.0.0.1. These identifiers are public operational names,
not credentials. Use distinct randomly generated private passwords, never examples
below. Check for pre-existing account/host identities before provisioning; stop
rather than replacing/reusing an existing account or appending unknown privileges.
No wildcard %, localhost fallback, shared administrator credentials or role grants.
Verify authenticated CURRENT_USER(), effective grants and role state on actual TCP
connections after authorized provisioning; host resolution must not be assumed.

| Account | Exact scope | Privileges | Reason |
| --- | --- | --- | --- |
| samass_stage15_test | Literal samass_stage15_rehearsal.* and samass_stage15_restore.* only | SELECT, INSERT, CREATE, ALTER, DROP | Metadata/digest reads, fixture/ledger/restore inserts, table/database creation, Laravel ALTER TABLE ADD INDEX, synthetic own-role drops and separately approved cleanup. |
| samass_stage15_backup | Seven individual samassmarketdb tables: categorie, client, information, migrations, produit, seller, similaire | SELECT only | Complete baseline read/SHOW CREATE/consistent snapshot; no schema wildcard or unrelated source tables. |

No UPDATE, DELETE, INDEX, TRIGGER, EVENT, ROUTINE, EXECUTE, FILE, PROCESS, SUPER,
global SHOW DATABASES or GRANT OPTION. ALTER already permits ALTER-created indexes;
the installed Laravel MySqlGrammar::compileIndex -> compileKey emits ALTER TABLE.
Do not add broader privileges to resolve a failed check without a reviewed reason.
USAGE on *.* is a no-privilege account declaration, not permission to access data.
SHOW GRANTS is inspected only in memory: authentication/hash clauses are private.

Administrative provisioning is a separately approved operation performed once by
the owner/DBA, never by the rehearsal driver. The exact 11-statement SQL template
below contains deliberately non-executable password placeholders. Generate/quote
private password literals in memory through an approved private provisioning path;
do not paste passwords into chat, shell argv, committed SQL or public command logs.
No IF NOT EXISTS, OR REPLACE, FLUSH PRIVILEGES, account deletion or grant repair.

```sql
CREATE USER 'samass_stage15_test'@'127.0.0.1'
  IDENTIFIED BY <private_writer_password_literal>;
CREATE USER 'samass_stage15_backup'@'127.0.0.1'
  IDENTIFIED BY <private_backup_password_literal>;

GRANT SELECT, INSERT, CREATE, ALTER, DROP
  ON `samass\_stage15\_rehearsal`.*
  TO 'samass_stage15_test'@'127.0.0.1';
GRANT SELECT, INSERT, CREATE, ALTER, DROP
  ON `samass\_stage15\_restore`.*
  TO 'samass_stage15_test'@'127.0.0.1';

GRANT SELECT ON `samassmarketdb`.`categorie`
  TO 'samass_stage15_backup'@'127.0.0.1';
GRANT SELECT ON `samassmarketdb`.`client`
  TO 'samass_stage15_backup'@'127.0.0.1';
GRANT SELECT ON `samassmarketdb`.`information`
  TO 'samass_stage15_backup'@'127.0.0.1';
GRANT SELECT ON `samassmarketdb`.`migrations`
  TO 'samass_stage15_backup'@'127.0.0.1';
GRANT SELECT ON `samassmarketdb`.`produit`
  TO 'samass_stage15_backup'@'127.0.0.1';
GRANT SELECT ON `samassmarketdb`.`seller`
  TO 'samass_stage15_backup'@'127.0.0.1';
GRANT SELECT ON `samassmarketdb`.`similaire`
  TO 'samass_stage15_backup'@'127.0.0.1';
```

Every underscore in database-level GRANT patterns is escaped even inside backticks;
backticks alone do not remove wildcard meaning. Database CREATE/DSN names remain
samass_stage15_rehearsal and samass_stage15_restore without those escapes. The
parser must verify stored effective scopes, not merely the proposed SQL's spelling.
Only USAGE may appear globally; reject roles/PROXY/GRANT OPTION, broader scopes,
unknown syntax, wildcard grants and duplicate/column-limited substitutes.

The original pre-execution contract was satisfied: sanitized account-existence/host
checks under the owner's authorized administrative provisioning authority, followed
by fresh scoped TCP connections with
SELECT CURRENT_USER(), CURRENT_ROLE(), VERSION(), @@port and SHOW GRANTS, without
printing raw identity/authentication clauses. Exact Windows/TCP account matching
and actual SHOW GRANTS presentation now PASS, as recorded above. A future attempt
encountering an existing account must stop without changing/reusing it. Do not
grant privileges to silence parser failures or run
write-based denial probes against protected data. No admin fallback in the driver.
Creating accounts does not authorize creating the two databases or running tests.

Visibility limit: seven table-level SELECT grants expose the approved tables,
not necessarily every protected-schema object or trigger. Their metadata cannot
prove there are no hidden/ungranted tables or triggers. The owner/DBA must separately
confirm complete protected inventory/no triggers in read-only metadata preflight
under specifically approved authority, and retain that attestation before backup.
The current provisioning pre/post attestation passed; reverify if the database
changes before a later approved backup. Do not widen the reader's grants to make
that claim. Driver evidence covers only the approved visible seven tables.
Writer schema-level privileges cover full visibility of its own two targets only.

Database specialist checked official MariaDB references for the proposal:
[GRANT privileges and scope patterns](https://mariadb.com/docs/server/reference/sql-statements/account-management-sql-statements/grant),
[SHOW CREATE TABLE requires SELECT](https://mariadb.com/docs/server/reference/sql-statements/administrative-sql-statements/show/show-create-table),
and [CREATE USER and host matching](https://mariadb.com/docs/server/reference/sql-statements/account-management-sql-statements/create-user).
Static references do not establish current account provisioning or live privilege
behavior. Future account removal/revocation requires its own explicit approval.

The account provisioning approval above is now consumed and verification passed.
The SQL block is retained as an exact historical execution record with placeholders,
not an instruction to run it again. No driver backup/create/restore/cleanup, strict
SET or Feature execution was included. The next approval is target-operation-specific.

### Scoped-driver continuation validation and handoff (2026-10-23 UTC)

- Re-read permanent records/current source, verified canonical Marketplace/main,
  HEAD and origin/main b8b3942, staged-empty and exactly the five accepted initial
  modifications. No commit/push or database connection in this continuation.
- Actual configured samass_database proposed the exact scoped SQL and corrected
  ALTER privilege requirements; samass_backend authored driver/Guard integration;
  samass_qa independently authored the new pure driver suite and extended Guard
  tests; samass_security independently reviewed actual source and provisioning
  plan. At most three simultaneous subagents, no descendants or overlapping writers.
- Coordinator final dedicated pure command:

      & 'C:\php84\php.exe' vendor/phpunit/phpunit/phpunit -c phpunit.stage15.xml --testsuite Stage15Pure --do-not-cache-result

  PASS, exit 0, PHP 8.4.27 / PHPUnit 12.5.40: **328 tests, 2,764 assertions**,
  0.628 seconds / 22 MiB, no failures/warnings. QA and Security independently matched counts;
  the new driver file contributes 116 tests / 635 assertions. All 16 relevant PHP
  files lint PASS; installed PHPUnit XML/XSD with LIBXML_NONET PASS; final changed
  PHP syntax rechecks and git diff --check PASS. XML lists three exact pure classes,
  still forces pure mode and excludes Feature/directory discovery/result caching.
- Pure adapters store records/artifacts only in memory. Passing cases include all
  four driver actions; denial cases include malformed approvals/ambient overrides,
  unrelated targets, globally privileged/role/PROXY/wildcard/localhost accounts,
  unsafe private store, malicious DDL/typed values, mismatched manifest/checksums,
  six-entry ledger drift, counter limits, strict-mode failure and changed identity.
  Partial CREATE/INSERT/DROP failures retain synthetic state and receipts. Missing
  or drifted cleanup review/source/target evidence prevents destructive fake calls.
- Independent ordinary findings corrected before final validation: matching
  localhost fallback, private-store error redaction, ambient MYSQL collection,
  native pure-mode enforcement, typed/counter/ledger validation, fixed absolute ACL
  executable with minimal child environment, and strict cleanup snapshots. Previous
  accepted preparation remains intact; no business rules or application changes.
- Proposed SQL remains unexecuted. No account/user/grant creation, privilege probe
  by DDL/DML, native PDO/ACL/file archive operation, SQL transaction/SET, database
  create/drop, migration up/down/pretend, Feature run, backup, restore or cleanup.
  No real database runtime PASS claimed. Actual Windows private-directory/ACL,
  scoped account matching, SHOW GRANTS/SHOW CREATE presentation, exhausted-counter
  behavior and restoration remain unverified until separately authorized execution.
- Remaining gate is credential provisioning and its read-only verification only.
  The administrative account may be used for that exact future owner-approved
  provisioning/metadata review, never migrations/restoration/tests/cleanup. No
  authentication/payment work, production/provider access, installs or Stage 15C.
- Final Security verdict: PASS for actual source/provisioning/test preparation,
  with no outstanding confirmed in-scope blocker. Native execution limitations,
  scoped metadata visibility, maintenance window and external human-review trust
  boundaries remain explicit. All four configured specialists completed.
- Final preservation: 431 starting files -> 433 current files, exactly the new
  driver and Unit test added, no missing files; 426 originals byte-identical.
  Only state/roadmap/XML/Guard/GuardTest differ from this continuation's baseline.
  The previously modified Feature file is byte-identical to its accepted initial
  content; previous preparation was extended, not reset. Application/migrations/
  .env/runtime/agent configuration unchanged. Credential-shape and trailing-space
  scans PASS; no PHP process or PHPUnit cache remains. No server started.
- Git closeout: main/HEAD/origin-main b8b3942 unchanged; six tracked modifications
  plus two new files, none staged, no commit or push. Tracked modifications are
  docs/ENGINEERING_STATE.md, docs/PRODUCTION_ROADMAP.md, phpunit.stage15.xml,
  tests/Support/Stage15DatabaseGuard.php, tests/Unit/Stage15DatabaseGuardTest.php,
  and the accepted prior tests/Feature/Stage15MigrationTest.php. Only the first
  five were edited in this continuation. New files are the driver/Unit test above.

### Checkpoint, team and safe validation

- Expected starting HEAD e372d80af12e67e9fad24ab9076dfe3cad857289 verified, with
  exactly nine new migrations, six new dedicated testing/configuration files and
  two changed permanent documents; nothing already staged. No unexpected work.
- Reused actual configured samass_database, samass_backend and samass_security
  for independent read-only checkpoint reviews, then samass_qa for guard/test
  preparation. At most three concurrent subagents, no nested delegation.
  Database and backend approved the nine compatibility definitions; security
  found no new checkpoint credential/data exposure or permission weakening.
- Coordinator reran the pure suite before checkpoint: PHP 8.4.27 / PHPUnit
  12.5.40, 147 tests / 1,905 assertions PASS; 14 new PHP syntax checks and
  installed PHPUnit XSD validation PASS. No Feature or migration execution.
- Staged only the 17 approved files, checked staged contents against reviewed
  working blobs, scanned token/key shapes, reviewed the staged diff and passed
  git diff --cached --check. Deliberately synthetic test values are not credentials.
  No active Git hooks or unexpected push destination were found.
- Commit b8b3942dff85c67bfe344c1dd179c10fe2ba559f, message
  "feat: prepare Stage 15A database foundation safeguards", normal push exit 0.
  HEAD, origin/main and a fresh remote refs/heads/main query matched. Tree was
  clean immediately afterward. No force push, escalation or permission bypass.

### Actual read-only preflight

- Verified 127.0.0.1:3306, MariaDB 10.4.32-MariaDB, server hostname King,
  server_id 1, lower_case_table_names 1, datadir C:\xampp\mysql\data\.
  Local listener process 2148 is c:\xampp\mysql\bin\mysqld.exe. Listener is
  bound to ::; no network/server configuration was changed. Test DSNs pin loopback.
- Exact proposed names samass_stage15_rehearsal and samass_stage15_restore are
  ABSENT in information_schema.SCHEMATA. Sanitized SHOW GRANTS review confirms
  global ALL PRIVILEGES, sufficient visibility to establish current absence;
  absence must be rechecked immediately before creation. No account/hash printed.
- **Privilege limitation:** the available local account is globally privileged,
  with no separate exact-target-scoped grants. Guard instructions are not database
  privilege isolation. No account/grant changes were made or authorized. Prefer
  owner/DBA-provided SELECT-only backup credentials and a writer scoped to these
  two disposable schemas (exact SELECT/INSERT/CREATE/ALTER/DROP, no
  global privileges, GRANT OPTION or access to samassmarketdb). The current owner
  decision prohibits using the broad account for test writes; no acceptance bypass.
- Existing .env safely inspected in memory: mysql, 127.0.0.1:3306/samassmarketdb;
  no DB_URL, DATABASE_URL, DB_SOCKET or APP_CONFIG_CACHE override. No ambient
  DB_ / DATABASE_ / MYSQL_ / APP_CONFIG_CACHE keys; bootstrap/cache/config.php
  absent. Credentials remain private. No .env/global configuration edits.
- Application config/database.php still defines mysql, sqlite, pgsql and sqlsrv
  and uses DATABASE_URL. The isolated runner never loads this file, Laravel
  Application/providers, .env, default test config or an alternate resolver.
- Protected inventory remains exactly categorie/client/information/migrations/
  produit/seller/similaire, all InnoDB; no triggers. Counts respectively
  3/0/1/6/3/0/0. Six ledger entries 000001-000006 retain IDs/batches 1-6.
  Types, indexes, defaults, schema and row digests match Stage 15A. Metadata
  fingerprint: 8b528953fdf793d79aab6562d84322a84ca2a9635848b32d1676601904c6d7ee.
- Server/global/current preserved-connection mode remains
  NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION. It lacks STRICT and was
  not changed. Current connection charset utf8mb4, connection collation
  utf8mb4_general_ci; protected database collation utf8mb4_unicode_ci. Preserve
  presentation settings for exact SHOW CREATE/row digest comparisons.

### Source preparation and runtime boundary

QA modified only Guard, its Unit test and the dedicated Feature file; the other
three dedicated files and all migrations/application/dependency/config files stay
unchanged from checkpoint. Final exact scenario/name mapping:
rehearsal -> samass_stage15_rehearsal; verify-restored-backup ->
samass_stage15_restore, always 127.0.0.1:3306 and utf8mb4_unicode_ci.
Process scenario and approval scenario must agree. A JSON approval value is an
execution input, never evidence of human approval by itself.

The proposed connection policy requires named set_session_sql_mode approval:
verify driver/database/version/port/charset/collation BEFORE one fixed
SET SESSION sql_mode = 'STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION',
then reread and verify the exact mode token set and target identity. No GLOBAL
statement, caller SQL, options/init command, unrelated connection, or later SET
through Laravel's query hook is allowed. Pure-mode native connection denial stays.
Only disposable sessions may receive this initialization after owner approval;
backup/preserved sessions remain read-only and their mode unchanged.

The final guard hardpins port 3306, version 10.4.32-MariaDB and collation
utf8mb4_unicode_ci even when approval/config agree on another value; independent
coordinator/backend/security review caught and corrected that earlier mismatch.
Native PDO multi-statements are disabled. Pure spies verify zero callbacks for
wrong target/missing session approval/pure mode, setter ordering/failure and exact
post-mode/identity; shared snapshotDigest tests pin Unicode/slashes/scalar types.

Coordinator final pure suite: exit 0, 176 tests / 1,994 assertions, 0.614 seconds,
22 MiB. QA and independent Security obtained the same passing counts. All 14
relevant PHP files lint PASS and dedicated PHPUnit XML/XSD PASS. Backend separately
passed three changed-PHP lints and final source/test-strategy review; Security
passed final source/procedure/privacy review, retaining the GLOBAL privilege
approval limitation. git diff --check passed. No real SET, transaction control, backup exporter, import,
CREATE/DROP DATABASE, migration up/down/pretend or Feature test has run.

### Exact proposed operations requiring owner approval

1. Recheck this local server/process identity, both names' absence and protected
   baseline. Fail if either proposed target already exists; never reuse/drop a
   pre-existing database. Record databases created by this run in private evidence.
2. On a standalone protected-source PDO, verify exact seven-table inventory,
   InnoDB/no triggers, schema/counter metadata and unchanged baseline; execute
   SET TRANSACTION ISOLATION LEVEL REPEATABLE READ followed by
   START TRANSACTION WITH CONSISTENT SNAPSHOT, READ ONLY for a consistent backup
   read. SELECT each exact table ORDER BY id; SHOW CREATE TABLE each; COMMIT ends
   the read-only transaction (ROLLBACK only to end a failed read). No source
   DDL/DML, locks, grants, mode changes or migrations. Stop if schema/counters
   change during capture; do not assume transactional DDL protection.
3. Capture a narrow logical JSON archive containing only those seven tables'
   exact CREATE definitions, complete ordered typed rows and original
   AUTO_INCREMENT counters. Store outside Git in a fresh private directory
   C:\Users\Nana Kwadwo\.codex\backups\samassmarket\stage15b-<UTC-run-id>\,
   with inherited access checked to exclude other ordinary users. Never print
   rows/passwords or put credentials in argv/archive. Independently capture
   the verifier manifest directly from the same consistent source snapshot, not
   derived only from the archive. Save archive SHA-256, manifest SHA-256 and capture references.
   Exact snapshot codec: Guard::snapshotDigest(SHOW CREATE result[1], PDO_ASSOC
   SELECT * ORDER BY id rows), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE,
   default slash escaping and preserved PDO scalar types/column order. The
   earlier Stage 15A slash-unescaped row hashes are NOT restore manifest inputs.
4. Create only these two databases, WITHOUT IF NOT EXISTS, via an individually
   reviewed bootstrap connection after server/absence checks:

       CREATE DATABASE `samass_stage15_rehearsal` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
       CREATE DATABASE `samass_stage15_restore` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

   Never issue USE or accept arbitrary/qualified caller SQL. Creation connection
   has no selected business database. Reverify target identity on dedicated PDOs.
5. Restore the checksum-verified archive ONLY to the empty exact restore target
   under the fixed approved strict session. Validate archive shape/table/column
   inventory and one CREATE TABLE statement per table against independently
   captured source metadata, not a general SQL script. Disable multi-statements;
   execute the seven reviewed unqualified CREATE definitions and parameterized
   INSERT statements with explicit columns. Preserve nulls/decimal strings/IDs,
   dates/text, all six migration rows/batches and actual AUTO_INCREMENT values
   from SHOW CREATE (never MAX(id)+1). No routines/events/triggers/users/grants,
   DEFINER, USE, mode directives or cross-schema statements. Recheck exact
   target/config before every DDL/DML. Verify full seven-table schema/count/row
   and ledger manifest; stop/retain partial target if any mismatch occurs.
6. On the separate EMPTY rehearsal database, run the explicit Feature scenario
   below, using only Guard::MIGRATIONS' 15 paths, never general artisan migrate.
   It creates a migrations ledger, applies existing six business definitions,
   inserts synthetic fixtures, exercises incompatible role-table failure and
   post-DDL ledger-log failure/retry, drops its own synthetic role table twice,
   then applies the nine new files and checks all 16 tables/15 ledger records.
   It tests second-run no-op, types/index order/precision/boundaries and six-table
   preservation. No scaffold migrations, seeders, fresh/reset/refresh/rollback.
7. Run separate restored-backup verifier against samass_stage15_restore with
   independently captured seven-table manifest and backup/restoration references.
   Verifier SELECT/metadata only after its explicitly approved session mode.
   Repeat protected-source snapshots afterward; require same schema/rows/counts/
   ledger/global mode, reconcile partial-DDL evidence with Security and QA.
8. Only if separately included in the owner's approval, after successful review
   and private evidence retention, verify exact identity and this run's creation
   records, disconnect target users and execute individually:

       DROP DATABASE `samass_stage15_rehearsal`;
       DROP DATABASE `samass_stage15_restore`;

   No IF EXISTS, wildcard cleanup, automatic finally/teardown drops or deletion
   on failure. Retain failed targets/archive for diagnosis and obtain a new exact
   recovery decision if the bounded plan cannot complete. Never restore/migrate
   samassmarketdb; recovery here means retained evidence and disposable targets.

The source-only continuation implements tests/Support/Stage15RehearsalCommand.php,
tests/Unit/Stage15RehearsalCommandTest.php and explicit third pure-test registration
in phpunit.stage15.xml, extending Guard/GuardTest without discarding prior work.
The driver imports no application, .env, vendor autoloader or SQL dump. Importing
it declares classes only; the native CLI activates only for direct execution with
separately approved per-action process inputs. Pure mode hard-denies native PDO
and filesystem adapters. Current implementation/review evidence below is source
and in-memory testing only, not an executed backup or rehearsal.

Driver commands exist in source but MUST NOT be run before later operation approval:

    & 'C:\php84\php.exe' tests/Support/Stage15RehearsalCommand.php backup
    & 'C:\php84\php.exe' tests/Support/Stage15RehearsalCommand.php create
    & 'C:\php84\php.exe' tests/Support/Stage15RehearsalCommand.php restore
    & 'C:\php84\php.exe' tests/Support/Stage15RehearsalCommand.php cleanup

Inputs: STAGE15_DRIVER_MODE=approved-driver and STAGE15_DRIVER_APPROVAL_JSON with
exact keys approval_id,run_id,host,port,server_version,charset,collation,
evidence_directory,action,operations,evidence_sha256,review. Run ID is
YYYYMMDDTHHMMSSZ-<eight lowercase hex>; directory is exactly EVIDENCE_ROOT plus
stage15b-<run-id>, already created privately by the owner under separate file-operation
authorization. Driver does not create/repair directories or ACLs. Credentials are
only STAGE15_BACKUP_USERNAME/PASSWORD and STAGE15_WRITER_USERNAME/PASSWORD,
using the exact two scoped account names above. Never read .env or use admin fallback.
Reject cached config, ambient DB_/DATABASE_/MYSQL_/APP_CONFIG_CACHE overrides,
malformed/action-mismatched envelopes and source-only native activation.

Exact ordered operations per action:

- backup: connect_backup,read_only_snapshot,write_private_evidence.
- create: connect_writer,create_databases,write_private_evidence.
- restore: connect_writer,set_session_sql_mode,restore,write_private_evidence.
- cleanup: connect_backup,connect_writer,set_session_sql_mode,cleanup,write_private_evidence.

Backup requires empty evidence_sha256 and null review. Later actions pin the SHA-256
of checksums.json returned by backup, validating archive/manifest bytes and run
references before connection. Only cleanup accepts review: exact keys
human_review_reference,success_sha256,test_result_sha256. No JSON value itself
supplies human authorization. No SQL/name/path argument, default action, credential
argv, automatic cleanup or execution on import.

Implementation safeguards:

- Standalone backup uses only the scoped reader, identity/grant/role checks, one
  read-only consistent transaction, two independent captures within that snapshot,
  fixed seven-table schema/ledger validation and private exclusive evidence writes.
  Source SQL mode stays unchanged; no source DDL/DML. Transaction exit uses COMMIT
  or read-only ROLLBACK on failure. Hold an owner-controlled maintenance window:
  transactional rows do not make concurrent DDL/metadata atomic.
- Archive format samass-stage15-v1 contains exact source/run/table keys, typed
  complete rows, original CREATE text and counters. Validation compares exact
  columns/defaults/types/indexes to the six existing migration definitions and
  unsigned-INT migration ledger. It renders new canonical statements; archive SQL
  is never executed. Reject comments, extra/qualified statements, foreign objects,
  unknown options, incompatible values and malformed/changed evidence. Preserve
  signed IDs/DECIMAL strings/NULLs/UTF-8/counters and exact six ledger records.
  Zero primary IDs and invalid/zero dates are unsupported under this fixed session
  policy and fail before target writes; do not silently convert them or change mode.
- Native PDO pins loopback/port/names/account profiles, native prepares, typed
  fetches and disabled multi-statements. Actual scoped CURRENT_USER/CURRENT_ROLE/
  SHOW GRANTS checks precede fixed strict SET, repeat before sensitive operations,
  and reject broader access or unknown syntax. Selected disposable restore/cleanup
  connections and the separate Feature harness verify the complete strict mode
  token set. No-database create/drop bootstrap handles fixed schema DDL only.
- Restore requires checksum provenance, this run's creation receipts and an EMPTY
  exact restore target. Execute only canonical CREATE and explicit-column prepared
  INSERT, then compare all seven SHOW CREATE/typed ordered-row/count hashes with
  the independently captured source manifest, including counters and ledger.
- Private evidence is only under the fixed outside-Git root. Native Windows audit
  checks real paths, every ancestor for reparse points, current-user ownership and
  allow ACEs limited to current SID/SYSTEM/Administrators before access and before
  writing protected bytes. It pins absolute Windows PowerShell, passes a minimal
  OS-only environment, creates files exclusively, refuses overwrites and performs
  no ACL repair. Actual native filesystem/ACL behavior remains UNEXECUTED.
- Failures redact driver chains, query bindings, authentication clauses and record
  contents; disconnect and retain partial schema/files. Partial create/drop receipts
  remain for diagnosis; no rollback/reset/finally cleanup or automatic privilege repair.
- Cleanup requires exact creation/restore receipts and separately human-reviewed
  success.json/test-result.json hashes, actual Feature PASS evidence and matching
  protected/restored/full rehearsal snapshots. Recheck targets immediately before
  exact drops; stop on drift. These review files must be prepared from actual future
  results and approved by the coordinator/owner, not fabricated by the driver.
  That external human-review provenance is a trust boundary, not an automated test
  attestation. Exclusive maintenance is required against concurrent privileged DDL.

### Exact future test commands (DO NOT RUN before target approval)

From canonical Marketplace, prepare process-only STAGE15_MODE=approved-disposable,
STAGE15_DB_HOST=127.0.0.1, STAGE15_DB_PORT=3306, private STAGE15_DB_USERNAME/PASSWORD,
exact STAGE15_DB_DATABASE and matching STAGE15_SCENARIO. Preserve/restore ambient
variables in finally; never modify .env or print approval/credentials. Provide
STAGE15_APPROVAL_JSON with owner-approval reference, exact scenario/target/server
version 10.4.32-MariaDB/charset utf8mb4/collation utf8mb4_unicode_ci and operations:
rehearsal connect,set_session_sql_mode,migrate,fixtures,drop_tables;
restore verifier connect,set_session_sql_mode,restore. For restore verification
also pass STAGE15_RESTORE_MANIFEST_JSON, hashes/references only, never data rows.

    & 'C:\php84\php.exe' vendor/phpunit/phpunit/phpunit --no-configuration --bootstrap tests/stage15-bootstrap.php --do-not-cache-result --fail-on-warning --fail-on-risky --fail-on-skipped --fail-on-empty-test-suite --filter testExplicitDisposableRehearsalPreservesSixTablesAndExercisesRecovery tests/Feature/Stage15MigrationTest.php
    & 'C:\php84\php.exe' vendor/phpunit/phpunit/phpunit --no-configuration --bootstrap tests/stage15-bootstrap.php --do-not-cache-result --fail-on-warning --fail-on-risky --fail-on-skipped --fail-on-empty-test-suite --filter testSeparatelyRestoredBackupMatchesApprovedManifest tests/Feature/Stage15MigrationTest.php

These commands do not export/import/create/drop databases. Those separately
approved driver operations must precede/follow them in the order above. A nonzero
exit, wrong identity, drifted config/mode/manifest, unexpected table/ledger/data,
existing target, broader-than-approved operation or inability to protect archive
privacy stops execution; no repair shortcut. Current critical auth/payment/TLS/
ownership/currency/offre blockers remain; no business-route bootstrap is permitted.

At the accepted preflight closeout, read-only protected snapshots matched exactly:
schema/rows/counts/ledger/metadata fingerprint unchanged, both proposed target
names still absent and global SQL mode unchanged. No backup or restoration exists
from Stage 15B and no disposable runtime PASS is claimed. Five tracked files remain
modified, none staged: this document, roadmap, Guard, Guard Unit test and Feature
test. New Stage 15B edits are not committed/pushed. Final SHA-256 comparison against
the 431-file starting inventory confirms 426 files byte-identical and only these
five approved files changed, with no additions/missing files; .env, runtime,
migrations, application and agent configuration are preserved. Final token-shape
scan and git diff --check passed, staged index empty, and a fresh remote main query
matched b8b3942. That preparation's specialists completed; no server was started.
This is historical preflight-closeout evidence. The scoped-driver continuation
does not reconnect to the database and will record its own source/test/file evidence.

**Exact next task:** scoped provisioning/read-only verification passed as recorded
at the top. Obtain separate exact-target operation approval before any backup,
strict SET, database creation/restoration/cleanup or Feature execution. Stage 15B
remains PARTIAL; never treat the account grants as permission to execute tests.

## Stack and local requirements

- Windows; standalone PHP 8.4.27 at C:\php84\php.exe, x64 NTS; Composer 2.10.3. Keep XAMPP unchanged. No Docker, Podman, WSL, or VMs.
- Laravel/framework locked at 13.38.0; 120 locked packages including development packages. Blade, Query Builder, Bootstrap, jQuery, Toastr, Lightbox, English/French localization.
- Local XAMPP MariaDB 10.4.32 at 127.0.0.1:3306; approved database samassmarketdb. No account names, passwords, keys, or connection URLs are stored here.
- Main packages: DomPDF 3.1.2, localization 2.4.2, PayPal 3.2.0, Stripe PHP 17.6.0, PHPUnit 12.5.40. Frontend build declarations still use Laravel Mix 5/Webpack; frontend modernization is pending.
- PHP extensions: verify installed/locked requirements with Composer; include pdo_mysql for local MariaDB plus the required XML, OpenSSL, curl, fileinfo, mbstring, gd, intl and zip capabilities. Never bypass platform checks.

## Latest verified milestone and evidence boundaries

Stage 14 completed and reported before this migration task, despite the Stage 14A prompt's older Stage 13 summary. Actual newer source includes its six-file storefront repair plus new similaire migration and local SVG/JavaScript assets. Do not repeat Stage 14 repairs as if unfinished.

Historical Stage 1–14 evidence belongs to the original workspace. Stages 14B/14C supply canonical-workspace installation, console, anonymous HTTP and targeted real-browser evidence originally at main/f09b108b9f53f938e4801bad5276464f039567ce, now documented in approved checkpoint f0236448fb3e15b196380234ef259a57ef2b25b6. Stage 14B's browser blocker is resolved by Stage 14C: the previous procedure clicked during asynchronous Bootstrap modal transitions. Correctly synchronized tests pass without application-source changes. Stage 14B and Stage 14C are PASS and user-approved within their bounded local acceptance scopes; this is not production readiness. The ignored local .env, vendor and generated manifests/views exist here; no customer uploads or database copy were imported. The README's initial clean-workspace warning describes the pre-bootstrap snapshot; current evidence and limits are recorded here.

## Progress and original local checkpoints

| Stage | Verified result / limits |
| --- | --- |
| 1 | Deferred information-table queries to view rendering; fixed conflicting mail class names. |
| 2 | Validated Stage 1 and committed ec283f1774a0c45b8b2cddf3d407f12a8db7d2fa. Framework upgrade plan reviewed. |
| 3 | Proposed PHP 8.4 / Laravel 13 Composer requirements without changing features. |
| 4 | Native CORS/trusted-proxy/maintenance middleware; DomPDF alias updated; obsolete image registration removed. Trusted proxies default to none. |
| 5 | Standalone PHP 8.4.27 configured separately; XAMPP left unchanged. |
| 6 | Dependency-resolution dry run passed (exit 0) without installation. |
| 7 | New lockfile validated, platform checks and security audit accepted. Historical result; audit not rerun during Stage 14A. |
| 8 | 120 locked packages installed without plugins/application scripts; Laravel 13.38.0 verified. |
| 9 | Legacy package/service manifests regenerated; first console bootstrap accepted. Generated manifests are excluded here. |
| 10 | Safe original local environment/key prepared; file sessions, array cache, log-only mail, debug false. No secret values copied here. |
| 11 | SQL/schema/source reconciliation; local database previously confirmed empty. |
| 12 | Five ordered storefront migrations and explicit local-only synthetic seeder prepared, statically validated. |
| 13 | Five migrations and seeder passed (exit 0 each); 17 initial HTTP checks ended in 200. Missing similaire and image issues identified. |
| 14 | New similaire migration passed; 16 storefront HTML pages, six popup requests and four invalid-ID checks passed. English/French popup controls clicked in browser; fallback images loaded; language-aware links verified. |
| 14A | Clean private GitHub source snapshot published and remote-verified; permanent instructions, state and roadmap established. Clean-workspace runtime remains pending. |
| 14B | Initially PARTIAL after an English browser-switch timeout; canonical installation/console/DB/HTTP checks passed. Final status PASS with Stage 14C's corrected browser procedure and regression evidence. |
| 14C | PASS: reproduced the modal-transition test race, verified all five corrected desktop scenarios plus four mobile scenarios, bilingual popups and locale-aware links. No application repair required. |
| Post-14C team setup | Approved 14B/14C records committed/pushed as f023644. Initial parser/loader and role-directed probes passed; the original native-activation limitation is historical. Current configured-role invocation evidence is recorded in the Stage 15 planning section below. |
| Stage 15 planning | User-approved static schema reconciliation in canonical Marketplace on 2026-10-23. Ten source-referenced missing tables identified, nine with a proposed definition and offre unresolved. Implementation, database metadata revalidation and migration execution remain pending. |
| Stage 15A | PASS for approved source/test preparation on 2026-10-23 at main/e372d80. Nine new migration files and six dedicated guard/test/config files authored. Coordinator pure suite: 147 tests, 1,905 assertions PASS; 14 new PHP files lint and PHPUnit XSD PASS. Two approved read-only database snapshots match. No migration execution or database-changing tests; Stage 15B remains unauthorized. |
| Stage 15B | PASS for bounded local disposable execution, 2026-10-23, canonical main/b8b3942. Scoped backup7/independent manifest/create2/restore7 PASS; native rehearsal1test418assertions and restoreverifier1test10assertions PASS; pure328/2764 PASS. Both synthetic role recovery drops/partial-DDL-ledger retry/no-op PASS. QA/Security recorded-evidence review PASS, exact2DB cleanup PASS, protected7/globalmode unchanged and targets absent. Evidence/limits/next Stage15C approval gate are at the top. |

Original local checkpoints: bce145d2e3195b638b7f10f16e1d1987a5ce43ea (six dependency/bootstrap files) and e5406b5f6eb1291ab35fa9021e2eb93af939bc7a (five migrations and seeder). Stage 14 repairs were uncommitted in the original folder and are included here. The original repository/history is preserved locally and must never be pushed to this canonical repository.

## Database and synthetic records (original local database)

Seven tables exist: information (1 row), categorie (3), client (0), produit (3), seller (0), similaire (0), migrations (6). Six approved business migrations create signed INT auto-increment identifiers; references use compatible signed INTs. Price uses DECIMAL(18,2). Product descriptions use TEXT; dateent uses DATE. Relationships have indexes, with foreign keys deferred until the full legacy schema/deletion rules are reconciled.

Fixtures: Canvas Bag / Cabas en toile; Notebook / Livre de notes; Wireless Speaker / Sonorisateur sans fil. Prices 15000.00, 2500.00 and 30000.00 in the application's unresolved FCFA display convention. Category IDs and product IDs are 1, 2, 3. Publication/availability: Publié, Oui, Vente; date 2026-10-23; statent Nouveau. No login accounts, orders, payment records, vendor accounts or fabricated sales counters were created. Product owners and image fields remain NULL.

LocalStorefrontSeeder is explicit and unregistered, in database/seeds (existing Composer classmap). It refuses unsafe destinations or nonempty fixture tables, verifies local samassmarketdb/InnoDB, and uses atomic inserts with fixed identifiers. It must not be rerun on this existing database. Its fully qualified CLI class name is \LocalStorefrontSeeder.

Migration order: information, categorie, client, produit, seller, similaire. Never run all scaffold migrations indiscriminately; only approved explicit paths. Do not import the legacy SQL dump. No database operation is authorized by this document alone.

The dump omitted client.photo; produit.fou_id/client_id/dispo/dateent/statent; similaire.typefichier; transaction.tx_reference/tel/message/updated_at. The first seven fields relevant to migrated tables are now present. The transaction fields and missing offre table still require reconciliation. profil and profile remain different fields. fou_id and client_id are not interchangeable. seller is a sales-counter table, not the vendor-account model; legacy vendors use client.profil=Vendeur.

## Working public functionality (historical Stage 14; canonical retest below)

Anonymous GET checks passed for / and /fr, /boutique and /fr/boutique, /articles-par-categorie2/{1,2,3} and French equivalents, /produits/{1,2,3} and French equivalents. English /en redirects to /. Session-based language switching was exercised in the browser.

/Produits/{1,2,3} and /fr/Produits/{1,2,3} return translated produ and an empty similaires array. Non-numeric, zero and missing product IDs return 404. Existing admin response fields were preserved. Popup strings are escaped, URLs use Laravel's locale-aware named routes, and empty/broken images use the local neutral SVG. Phone icons use asset(). Optional lightbox initialization is guarded when its CDN is unavailable. Browser tests used a loopback proxy that blocked external resources; real galleries/CDN availability were not tested.

PHP source and compiled Blade syntax, inline JavaScript syntax, image fallback/path/escaping checks, and repair whitespace checks passed. Fixture hashes and existing business schema hashes were unchanged after browsing. Both test servers were stopped. Old generated-cache whitespace was a separate legacy artifact, excluded from this snapshot.

## Security blockers and untested functionality

This is NOT production-ready. Never enable live payments or public account operations on the basis of storefront checks.

- Password reset does not prove ownership; MD5 password storage and custom sessions remain. Legacy seller editing resets credentials; secure invitations and password hashing are required. Login throttling/session rotation need review.
- Route-level authentication/authorization and ownership checks are incomplete, including mutations and customer order/invoice access. CSRF is not authorization. Public product data lacks complete publication/access filtering.
- The public /clear-cache GET route still invokes configuration cache clearing/regeneration without route-level authentication. It was inspected but never requested; remove or restrict it in an explicitly authorized security task before public exposure.
- Upload authorization, content/MIME/size validation and filenames require hardening. Only the currently tested popup templates were hardened against HTML injection; do not assume all legacy views are safe.
- Payment amounts/order IDs/status can be supplied by the browser; success GETs can finalize orders repeatedly; provider/webhook verification and idempotency are incomplete. PayGate TLS verification is disabled in legacy paths and its status mapping conflicts internally. Do not execute these integrations.
- Currency decisions (XAF vs XOF/FCFA, PayPal USD conversion and provider amount units) are unresolved. DECIMAL storage alone does not repair payment arithmetic.
- Authentication, administration, seller workflows, carts, checkout, payments, commissions/payouts, delivery/refunds and real uploaded-media galleries lack complete functional verification. Some English labels/titles remain French. Existing catalogue links enter legacy cart/login flows; these were excluded from tests.
- Review legacy frontend dependencies, package compatibility outside guest routes, asset provenance/licensing, production secrets/rotation, logs, backups and operational controls before launch.

## Stage 14A security and preservation decisions

Copy application source, public static application assets, six business migrations, scaffold migrations, tests, dependency manifests/lock and runtime directory skeletons into a NEW sibling workspace. Do not copy original Git objects/history, .env, original .env.example, raw dumps/records, uploaded customer files, dependencies, logs, sessions, compiled views or generated bootstrap manifests.

Exclude diagnostic/non-business entry points test.php (phpinfo), public/testdns.php, public/testssl.php (including disabled TLS), public/laravel_symlink.php (old hosting path), and the duplicated xampp log tree. The old PROJECT_ASSESSMENT.md is retained only in the original backup: it has obsolete versions; its relevant findings are reconciled here. No business controller/template was silently removed.

Credential-only sanitation in the new copy: config/bank.php keeps all six existing keys but reads blank-default BANK_* environment settings; no bank recipient/account/contact literal is copied. Two hard-coded vendor default-password expressions become LEGACY_SELLER_DEFAULT_PASSWORD lookups that fail closed when unset. This does not fix MD5 or the insecure seller workflow: it preserves its configured path for future repair without publishing a usable default credential. Do not set a shared production password to enable it.

Preserve published source/third-party author attribution and static brand/marketing assets. No customer-upload directory is copied. Static artwork licensing still needs Stage 26 review. The sanitized .env.example has no credentials/key; database access starts disabled, mail is log-only, APP_DEBUG=false. Generated runtime directories contain only ignore skeletons.

During Stage 14 browsing, Laravel GC deleted 38 expired sessions already tracked in the OLD repository; they were restored byte-for-byte from hash-verified original Git blobs. This clean repository starts with no session files. Never copy those restored sessions into it.

## Business decisions and unresolved questions

General marketplace, bilingual English/French, Laravel/Blade preservation, Windows/native PHP/XAMPP development are accepted. Still decide authoritative vendor ownership, category/product publication rules, stock/reservations, marketplace commission/tax/shipping models, settlement/ledger/payout rules, currency, provider support, returns/refunds and legal/geographic scope. Do not invent these business rules in migrations or payment code.

## Exact next task and resuming work

Stage 14C resolves Stage 14B's browser blocker; both local acceptance scopes are PASS and user-approved, with records committed/pushed as f0236448fb3e15b196380234ef259a57ef2b25b6. No application-source repair was required. Preserve the explicit English switch links and wait for modal transitions in browser tests; do not repeat installation, key generation, schema creation or fixtures.

The user approved Stage 15 planning and actual configured-agent invocation on
2026-10-23. Current activation and the reviewed proposal are recorded below;
earlier trust/activation limitations describe the initial setup session only.
Seven custom role names are available in this session, with three subagent slots
in addition to the coordinator. Global Codex settings remain unchanged.

Stage15A checkpoint b8b3942 is pushed. Stage15B bounded local execution PASS is
recorded at the top: private backup/independent manifest, exact two disposable
targets, strict sessions, nine new migrations, both Feature/recovery scenarios,
restoration, independent QA/Security evidence review and success-gated cleanup.
Both disposable names are now absent; protected samassmarketdb remains unchanged.
The eight existing outstanding source/config/document files are uncommitted.
Exact next task is review/approval of a separate Stage15C protected-local migration
proposal, including exact nine pending paths, fresh backup/preservation checks,
appropriately scoped credentials and partial-DDL/ledger recovery authority. The
current test account cannot access samassmarketdb; no administrator fallback.
No future SQL is authorized by this handoff or consumed Stage15B approval.
offre and security/business enablement remain separate gates. Commit/push requires
separate explicit user approval regardless of the host's Full Access setting.

New Codex/ChatGPT sessions: read AGENTS.md, this file and PRODUCTION_ROADMAP.md; inspect main/HEAD/status/current files; establish which workspace has actual runtime evidence; state the next bounded task and obtain any required operation-specific authorization. There is no .env or vendor in GitHub, so clone alone is not a runnable installation.

## Chronological progress log

- Stages 1–13: accepted legacy-preserving bootstrap, framework/runtime modernization, schema reconciliation, synthetic fixtures and first public GET evidence (summarized above; original report dates not reconstructed).
- 2026-10-23: Stage 14 completed, two local legacy checkpoints created; similar-media table/public popups/images repaired and tested, without authentication/payment changes.
- 2026-10-23: Stage 14A verified target private/empty and existing Git push permission. Connected GitHub app could not see it; Git's credential-backed API lookup succeeded without printing credentials. Fresh snapshot preparation and permanent documentation started.
- 2026-10-23: Stage 14B canonical bootstrap executed at main/f09b108b9f53f938e4801bad5276464f039567ce; partial browser acceptance and preservation evidence recorded below. Only the two handoff/roadmap documents changed among tracked files; no commit or push.
- 2026-10-23: Stage 14C reproduced the browser-test timing defect and completed desktop/mobile regression checks without modifying source. Stage 14B's final local acceptance status becomes PASS; Stage 15 remains unstarted and requires approval.
- 2026-10-23: User approved Stage 14C and requested permanent multi-agent development. Committed/pushed only its two approved records as f0236448fb3e15b196380234ef259a57ef2b25b6. Configured project roles/workflow, validated installed loaders and collected three independent read-only probes; new setup remains uncommitted for review.

## Post-14C engineering team setup and probe

The complete durable contract, inventory, ownership table, activation instructions,
official references and source-backed probe findings are in docs/AGENT_TEAM.md.
The coordinator owns shared files, delegates only independent bounded work to at
most three concurrent subagents, integrates/reviews/tests ordinary in-scope changes,
and returns one consolidated milestone report. Human approval remains necessary
for destructive/unapproved database execution, financial/provider operations,
production access, deployments/public exposure, major architecture/business
decisions and publication not already authorized. Role instructions are not OS
sandboxes and cannot override host policy.

Verified installation: running Codex 0.163.0-alpha.10.2, separate PATH CLI 0.145.0,
Windows package 26.1013.4894.0. No personal custom-agent directory or project agent
configuration existed initially. Reused useful ECC/superpowers/Laravel skill
responsibilities; avoided PostgreSQL-specific and unsupported model assumptions.
Seven project role files plus .codex/config.toml parse. Strict config/read in an
isolated validation home loaded all seven registrations, coordinator instructions
and cap three in both binaries (exit 0). At that initial validation, real unchanged
user configuration reported the canonical project untrusted and skipped its layer.
That activation limitation is historical; current invocation evidence follows below.

Actual collaboration test: samass_database_probe, samass_security_probe and
samass_backend_qa_probe independently read canonical project/role instructions,
inspected relevant source and returned completed reports. All three finished;
no delegated file edits/conflicts, SQL/database connections, application bootstrap,
tests, installs or provider requests occurred. Coordinator spot-checks agreed:
nine source-referenced tables lack migration coverage; transaction fields and
offre need reconciliation; fou_id/client_id and user/users identity remain distinct;
critical password-reset/payment/ownership defects affect schema decisions; scaffold
tests do not enforce database isolation. RefreshDatabase is imported but unused,
so the present example test must not be described as automatically resetting data.
This bounded probe is not the complete Stage 15 matrix or implementation.

Remaining gates at that initial probe: review/uncommitted setup publication approval,
canonical workspace trust/fresh-session activation, separately approved Stage 15 scope, authoritative
identity/ownership/currency/state/deletion decisions, and safe isolated database
test infrastructure before later write tests. Production security blockers remain.
No business code, .env, dependency manifests, original backup or database records
were modified. No application test suite or new DB checksum run is claimed here;
preservation evidence is file hashing plus no application/DB execution in this task.

## Stage 15 planning and configured-agent activation (2026-10-23 UTC)

### Scope, workspace and evidence

User authorization covers read-only application/database planning, actual custom
agent reviews and documentation updates. It does not authorize application edits
or database operations. Baseline: C:\Users\Nana Kwadwo\Documents\Marketplace,
main, HEAD f0236448fb3e15b196380234ef259a57ef2b25b6. Initial changes were modified
AGENTS.md/state/roadmap and untracked AGENT_TEAM.md plus eight .codex TOML files.
All were retained. A SHA-256 baseline covers 342 tracked/untracked source/team files.

The host now declares workspace-write permissions, restricted network access and
user-reviewed escalation support; .git and .codex have read-only protection in the
managed permission profile. The literal approval_policy/reviewer fields were not
independently returned by a runtime-config API; do not misreport them as queried.
The active role registry exposes all seven samass_* roles. Project max_threads=3
agrees with four total runtime slots including the coordinator. No nested agents.

Actual invocations selected the named role through agent_type, not a generic agent
with a specialist label: /root/stage15_database used samass_database,
/root/stage15_backend used samass_backend, and /root/stage15_security used
samass_security concurrently. samass_qa reviews the reconciled strategy after those
three finish. Frontend/docs/coordinator roles are advertised but are not claimed
individually invocation-tested. Specialists have no write ownership in this mission.

Team setup review: config contains role registrations, feature enablement and
instructions only; seven role files preserve inherited host authority and forbid
nested delegation. No executable hook, credential value, provider/MCP/model or
sandbox/approval override was observed in the proposed checkpoint files. Local
.git/hooks contains sample files only (zero active files), and effective
core.hooksPath is unset. This is a bounded file review, not an audit of all host software.

### Reconciled source/schema coverage

Six business migrations cover information, categorie, client, produit, seller and
similaire. The historical local database additionally has migrations (six entries).
Counts last verified in Stage 14C: information 1, categorie 3, produit 3,
client/seller/similaire 0. No connection or fresh metadata/count/hash check was made
in this mission; current live schema remains to be compared with this proposal.
All six existing migration files and three scaffold migrations remain unchanged.

Complete app/model/Blade inspection identifies 16 literal business table names.
Ten lack business migration coverage: commande, ligne_commande, transaction, user,
role, permission, ligne_permission, vue, type_permission and offre. The earlier
nine-table probe omitted template queries of role: permission.blade.php:40,
modifier_permission.blade.php:102 and permissions.blade.php:102 under
resources/views/parametre. Nine missing tables have dictionary definitions; offre
has only an existence lookup on produit_id (AuthentificationController.php:831).
Do not invent an offre stub, columns, owner, default state or lifecycle.

| Existing table | Source responsibilities / preserved differences |
| --- | --- |
| information | Shared view data and InfoController CRUD; nullable strings/TEXT from migration 000001. |
| categorie | Category CRUD, product joins, en/fr label lookups; migration 000002. |
| client | Customer/vendor identity, contacts, credentials and notifications; profil/profile are distinct; roles is signed INT default 1, not an approved role mapping. Migration 000003 includes photo. |
| produit | Catalogue/CRUD, category, price, publication, stock-like flags and dates; fou_id and client_id have inconsistent ownership use and both remain. Migration 000004 has DECIMAL(18,2), TEXT descriptions and signed nullable references. |
| seller | Sales counters using produit_id/qte_vendu/commande_id, not seller accounts. Product aggregate versus order-specific meaning is unresolved. Migration 000005. |
| similaire | Product media img/typefichier and produit_id, migration 000006. |

Scaffold App\\User defaults to users, separate from custom singular user admin
queries and client customer/vendor queries. Scaffold users uses unsigned BIGINT;
do not join or merge it with signed legacy IDs. App\\Models\\Permission uses static
DB calls to vue/type_permission/ligne_permission; it is not evidence of an active
plural permissions-table workflow. Keep users/password_resets/failed_jobs scaffold
migrations outside the future explicit business-path execution allowlist.
No dynamic table names or Eloquent relationship methods were found in the inspected
application; locale-dependent libelle/designation/description aliases are not extra
physical columns. mes_pub.blade.php:95 expects designation without a matching alias;
this is a later application mismatch, not a reason to add produit.designation.
The API token guard has no scaffold api_token column; decide its intended identity
contract in Stage 16 rather than silently adding another Stage 15 business column.

### Nine-table compatibility schema approved for Stage 15A source authoring

Every defined new table: InnoDB; id SIGNED INT NOT NULL AUTO_INCREMENT PRIMARY KEY.
All other columns below are NULL DEFAULT NULL, without automatic state values or
timestamps. I = SIGNED INT, Vn = VARCHAR(n), D = DECIMAL(18,2). Match actual approved
server charset/collation after metadata comparison. Exact singular names matter.
These are proposed definitions, not claims of existing constraints or live schema.

| Table | Proposed columns in addition to id |
| --- | --- |
| role | lib V255 |
| vue | lib V255 |
| type_permission | lib V255 |
| user | login V255, password V255, role V255, nom_user V255, prenom V255, sexe V255, adresse V255, photo V255, tel V255 |
| commande | reference V255, client_id I, etat V100, etat1 V100, datecmde DATE, montant D |
| ligne_commande | commande_id I, produit_id I, client_id I, qte I, etat V100, somligne D, etat1 V100 |
| transaction | commande_id I, client_id I, montant D, datecmde DATE, stripe_id V255, email V255, status V50, nom V255, datepaie DATE, heurepaie TIME, payment V255, paypal_id V255, fichier_preuve TEXT, zelle_id V255, tel V100, tx_reference V255, message TEXT, updated_at DATETIME |
| permission | role_id I |
| ligne_permission | permission_id I, vue_id I, role_id I, typepermission_id I |

Explicit proposed deviations from the dictionary: new monetary columns use exact
DECIMAL(18,2) instead of DOUBLE, matching produit.prix without deciding currency;
transaction.email widens 100 to 255 to match client.email; fichier_preuve widens
255 to TEXT because PaymentController.php:284/:388 writes JSON-encoded paths.
tel/tx_reference/message/updated_at are required by current payment writes
(PaymentController.php:34-75/:155-166) but absent from the dictionary. DATETIME NULL
accepts now() without inventing created_at or automatic timestamp behavior. These
choices require implementation approval; no existing values are converted.

Nullable compatibility is deliberate: the new-cart line insert omits etat1
(ProduitController.php:693), unlike the existing-cart insert (:652). Parent montant
is not reliably populated at creation. Do not invent defaults to mask the mismatch.
The resulting compatibility schema is insufficient for secure checkout acceptance.

### Execution order, indexes and deferred constraints

Future files under database/migrations, in this explicit order (names reserved as
proposals only; verify no collision before authoring):

1. 2026_10_23_000007_create_role_table.php
2. 2026_10_23_000008_create_vue_table.php
3. 2026_10_23_000009_create_type_permission_table.php
4. 2026_10_23_000010_create_user_table.php
5. 2026_10_23_000011_create_commande_table.php
6. 2026_10_23_000012_create_ligne_commande_table.php
7. 2026_10_23_000013_create_transaction_table.php
8. 2026_10_23_000014_create_permission_table.php
9. 2026_10_23_000015_create_ligne_permission_table.php

The six existing business migrations precede these on an empty disposable target;
an existing six-table target receives only the nine approved pending paths.
user.role remains a string with no inferred FK. Ordering is parent-before-dependent
preparation, not a claim that new FKs are already authorized. offre is excluded.

| Table | Proposed initial nonunique indexes and query justification |
| --- | --- |
| commande | (client_id,etat) active cart/client history; etat1 fulfillment lookup. |
| ligne_commande | (commande_id,client_id,produit_id) order/duplicate lookup; (client_id,etat) cart listing; produit_id deletion guard. |
| transaction | commande_id attempt/order lookup; (client_id,status,id) client payment history; status admin summaries; tx_reference callbacks/polling. |
| user | login custom admin lookup. |
| vue / type_permission | lib authorization-name lookup. role needs its primary key only for confirmed current queries. |
| permission | role_id permission-header lookup. |
| ligne_permission | permission_id header child lookup; (role_id,vue_id,typepermission_id) authorization lookup. |

Foreign keys, cascades, enums, additional NOT NULL/CHECK constraints and uniqueness
remain decision-gated. Signed FK types must match parent size/sign; no default
foreignId/unsigned-BIGINT substitution. Do not silently add duplicate standalone
indexes already covered by a composite prefix. Additional provider/reference
indexes require actual lookup evidence. Monetary/quantity positivity, role/header
consistency, one-active-cart, unique order lines/grants/logins/emails/references and
seller aggregation need explicit rules plus duplicate/orphan checks first.
paypal_id stores payer_id (PaymentController.php:412), not a unique payment event.
Nonunique tx_reference lookup is compatibility only; it supplies no replay safety.

### Security and business decisions before enablement

- Critical: ownership-free MD5 reset (AuthentificationController.php:69-80), custom
  sessions/weak identity separation, incomplete record ownership and permission
  enforcement remain blockers. No accounts, credentials, role seeds or default
  grants are created. Permission::can dereferences missing lookup rows; empty
  tables do not constitute deny-by-default authorization.
- Critical: request-supplied amounts/customer/order IDs, browser-supplied PayPal
  status, unsigned callback assumptions, repeatable GET finalization and disabled
  PayGate TLS verification remain (PaymentController.php:25-62/:151/:400/:554/:718).
  Schema additions can make currently table-blocked unsafe paths usable. Keep the
  application local and customer/payment operations unenabled until Stages 16/17/
  20/21 are separately repaired and verified; schema tests must bypass these flows.
- Financial history: lines only preserve qte/somligne; invoice product names and
  dispatch vendor/current price come from mutable produit (facture_commande.blade.php:
  171-183; PaymentController.php:656-674; app/Mail/CommandeVendeur.php:29). Approve
  immutable item/price/vendor/customer/currency snapshot and retention contracts
  before checkout. Do not claim the compatibility schema supplies a financial ledger.
- Currency: UI uses FCFA, Stripe hardcodes xaf and multiplies by 100, while PayPal
  sends the labelled input unchanged as USD (payment-paypal.blade.php:51/:109-110).
  No current conversion was found. Prior wording about USD conversion is not
  verified conversion behavior. Decide currency, minor units, rounding and exchange
  policy before payments or money constraints/backfills.
- Ownership: product creation/dispatch uses fou_id and client.profil=Vendeur;
  publications use client_id (AuthentificationController.php:815). Decide authority
  without merging fields or assigning current ownerless fixtures. Preserve profil,
  profile, client.roles, user.role and users until identity migration is approved.
- Lifecycle: separate payment attempts, verified provider events, order fulfillment,
  stock/reservations and immutable transition history. Event identity uniqueness,
  collision-safe transaction references, atomic locked finalization and retry-safe
  sales updates are required before payments; table names/columns for that later
  architecture are intentionally not invented in this compatibility plan.
- Integrity: order/permission inserts recover the last matching ID instead of the
  inserted ID (ProduitController.php:686-688; PermissionController.php:97). Permission
  deletion removes parent before children (:226-228); RESTRICT would reject it.
  Repair atomically in later approved code work; never choose cascade to hide it.
  Decide financial retention/deletion/anonymization before enforcing relationships.
- offre: obtain authoritative schema/lifecycle or explicitly approve retirement
  after impact review. Until then full Stage 15 remains unfinished.

### Preservation, testing and recovery contract

Before any future connection, approve the exact loopback MariaDB target and
metadata/digest operations. Verify actual server/database identity, version, port,
SQL mode, charset/collation, engine, migration ledger, columns/indexes/constraints,
row counts and deterministic ordered digests. Hold credentials in memory; output
only metadata/counts/digests, never rows or connection secrets. Stop on unexpected
existing tables or mismatches; do not use hasTable to accept incompatible schemas.

Before preserved-local writes, separately authorize a complete outside-Git backup
of schema/data/migration ledger and restoration into an explicitly named distinct
disposable database. Verify restored metadata/count/digest equivalence. Approve
that target's create/write/restore/teardown operations explicitly; a proposed test
name is not authorization to create it. samassmarketdb and the original project
must never be disposable targets. No LocalStorefrontSeeder rerun or raw SQL import.

Future test files proposed for Stage 15A: tests/Support/Stage15DatabaseGuard.php,
tests/Unit/Stage15DatabaseGuardTest.php, tests/Unit/Stage15MigrationDefinitionTest.php,
tests/Feature/Stage15MigrationTest.php, tests/stage15-bootstrap.php and a dedicated
phpunit.stage15.xml. The coordinator owns test config/bootstrap integration. Keep
the stock suite out of the migration test allowlist; do not weaken its protections.
The guard must run before application bootstrap, reject the preserved
database/unapproved host/port/URL/socket/prefix/replicas and require explicit approved
test-target identity. Reject cached application configuration (including alternate
APP_CONFIG_CACHE paths) before bootstrap, and reject DATABASE_URL/DB_URL,
environment/config disagreement and migration/alternate-connection overrides. Do
not clear caches to make tests pass. Laravel may skip .env
when cached config exists. Validate the resolved runtime connection configuration
again before connecting, and actual selected server/database identity before DDL;
repeat validation whenever connection selection/configuration changes.
Pure guard tests must assert unsafe inputs cause zero bootstrap, connection and
migration/teardown calls; rejecting after those side effects is a failure. APP_ENV=testing
alone is insufficient. Existing phpunit.xml:
24-25 comments out database overrides; RefreshDatabase is imported but unused in
Feature/ExampleTest. No stock suite, migrate-all or destructive reset trait is run.

Required future evidence: PHP 8.4 lint; actual MariaDB signed-ID/precision/nullability/
index assertions; clean six-plus-nine explicit-path deployment; synthetic six-table
upgrade preservation; approved column read/write coverage; oversized email/path/
UTF-8 and DECIMAL boundary/overflow tests; retry/no-pending behavior; injected
partial-DDL/ledger failure and recovery; approved constraint negative cases; verified
backup restore. Synthetic test data only, no provider/mail/HTTP financial execution.
The initial schema does not reject all negative quantities/money, duplicate
business keys or orphan references. Test that approved compatibility behavior
honestly; negative constraint assertions apply only to actual approved constraints
(primary keys, signed range, strict-mode overflow). New business constraints need
separate approved rules and tests. No stock phpunit.xml/CreatesApplication change
is included in the dedicated-harness allowlist. Prefer installed migration
components without application-provider bootstrap; review any necessary shared
bootstrap change separately if that isolation cannot be achieved.
Cart GET updates commande.montant (liste_cart.blade.php:160); admin product GET
updates dateent/statent (produit/liste.blade.php:101). Exclude these from
read-only HTTP checks. Preserve runtime sessions before any separately approved
guest browser regression, bind 127.0.0.1 and stop servers afterward.

MariaDB CREATE/ALTER can commit implicitly, so a transaction wrapper cannot undo a
failed schema batch. Record each completed DDL and ledger entry, stop on first
failure, inspect before forward repair, and restore only under the exact approved
recovery plan. Never broadly roll back the existing six-table/scaffold migrations;
their down methods drop tables. Disposable rollback/drop tests require explicit
target approval and must prove existing fixtures/ledger are untouched.

Primary references checked for planning on 2026-10-23:
[MariaDB implicit commits](https://mariadb.com/docs/server/reference/sql-statements/transactions/sql-statements-that-cause-an-implicit-commit),
[foreign-key requirements](https://mariadb.com/docs/server/ha-and-performance/optimization-and-tuning/optimization-and-indexes/foreign-keys),
and [exact versus floating money storage](https://mariadb.com/docs/server/mariadb-quickstart-guides/database-applications/database-design).
Installed Laravel Blueprint.php:921 confirms signed integer defaults; do not copy
PostgreSQL concurrent-index syntax or newer MariaDB online-DDL guarantees to 10.4.

### Mission closeout and next authorization

All four configured specialists completed. samass_qa's independent static review
is PASS for the bounded planning strategy with the guard/configuration/constraint
corrections above incorporated; it is not runtime acceptance. Its five read-only
inspection commands exited 0, and it executed no PHPUnit assertion. The initial
three specialists likewise executed no application/database tests. Coordinator
spot-checks confirmed role queries, cart insert optionality, parent-first permission
deletes, payment field writes, financial-history joins and installed signed-integer
definitions. Corrected incidental search/patch quoting/context failures did not
change application files or execute application/database code.

The coordinator changed only ENGINEERING_STATE.md, PRODUCTION_ROADMAP.md and the
current/historical activation wording in AGENT_TEAM.md. Rehashing the 342-file
baseline found 339 byte-identical files, only those three documents changed, and
no added/missing files. Existing AGENTS.md and all eight .codex files are preserved.
The proposed checkpoint is exactly these twelve
team/instruction/documentation files; no application/dependency/runtime/data file
belongs to it. A bounded credential-shape/trailing-whitespace scan found zero
matches; Git diff whitespace checks passed. Final byte-preservation and staged
review results belong to the approved checkpoint verification, not to a claimed
database checksum. No test server was started and no process needs cleanup.

Stage 15 planning is complete within source-only limits. Stage 15 implementation
remains NOT COMPLETE, including unresolved offre and missing live metadata checks.
Baseline commit is f0236448fb3e15b196380234ef259a57ef2b25b6; any later configuration/
documentation checkpoint is identified by Git log/final report. Commit/push must
use the normal protected-Git user approval flow; no bypass/global config changes.

Exact requested Stage 15A approval: read-only metadata/count/deterministic-digest
comparison on local MariaDB 127.0.0.1:3306/samassmarketdb and source authoring of
the nine migration files plus six dedicated test/config/guard files listed above,
with coordinator documentation updates. Accept the proposed new DECIMAL(18,2),
email V255/proof TEXT, NULL optionality and nonunique indexes as compatibility
choices, not a secure business model. Guard/lint/source-only tests may run without
DB access. No DB writes, database creation, application/auth/payment edits, providers
or business enablement are covered. Later disposable testing needs its exact
database name/operations approved; preserved-local migration/backup/recovery needs
another explicit operation approval after successful disposable evidence.

## Stage 15A database foundation source implementation (2026-10-23 UTC)

Historical closeout below records the state before checkpoint publication. Current
checkpoint, exact target names, source preparation and next task are in the Stage
15B section at the top; its approval gate supersedes Stage 15A's example proposal.

### Authorization, baseline and actual team

User approved the exact nine-table plan and six-file safeguards, allowed coordinator
SELECT/metadata checks only on 127.0.0.1:3306/samassmarketdb, and prohibited migration
execution, database/business writes, database creation/deletion, provider/production
access, application/auth/payment changes, dependency changes and unapproved Git
publication. The initial permissions-only stop made no file changes. The owner then
explicitly accepted danger-full-access/approval_policy=never for local Stage 15A;
this supersedes the earlier restricted-session prerequisite and is not a failure.
Full Access does not expand task authorization. No global/agent settings changed.
Prior workspace-write statements above are historical planning-session evidence.

Canonical workspace: C:\Users\Nana Kwadwo\Documents\Marketplace. Branch main,
HEAD e372d80af12e67e9fad24ab9076dfe3cad857289, initially clean/staged-empty.
Re-read AGENTS.md and the three project records plus role/config/source/test files.
Used the existing actual configured-role agents, with no model overrides/children:

| Actual agent | Stage 15A responsibility / result |
| --- | --- |
| /root/stage15_database (samass_database) | Sole author of nine new migrations; 9/9 PHP 8.4 lint PASS; exact approved schema/index contract. |
| /root/stage15_backend (samass_backend) | Independent read-only source/controller/model/route/Blade comparison against all nine actual migrations: PASS, no discrepancy. |
| /root/stage15_qa (samass_qa) | Sole author of six new test/config/guard files, including explicit serial ownership of dedicated config/bootstrap. Final pure suite PASS. |
| /root/stage15_security (samass_security) | Independent read-only review of actual migrations/harness and corrected code; final static PASS, including baseline/full restore-manifest followup. |

Database/backend/QA ran first (three subagents); security ran after the first two
completed. Later QA/security correction passes stayed below the same cap. Only the
coordinator performed database checks and edited permanent records. No overlapping
writers or nested delegation. AGENT_TEAM.md is unchanged: team requirements did
not change; the current host/user authorization is recorded here instead.

### Exact new files and source compatibility

Created under database/migrations, in approved order:

1. 2026_10_23_000007_create_role_table.php
2. 2026_10_23_000008_create_vue_table.php
3. 2026_10_23_000009_create_type_permission_table.php
4. 2026_10_23_000010_create_user_table.php
5. 2026_10_23_000011_create_commande_table.php
6. 2026_10_23_000012_create_ligne_commande_table.php
7. 2026_10_23_000013_create_transaction_table.php
8. 2026_10_23_000014_create_permission_table.php
9. 2026_10_23_000015_create_ligne_permission_table.php

Exact columns and nonunique indexes match the approved table/index matrices above.
InnoDB and signed auto-increment INT identifiers/references are preserved; optional
fields are nullable. New money storage is DECIMAL(18,2); transaction.email is
VARCHAR255, fichier_preuve/message TEXT and updated_at nullable DATETIME. No
speculative FK, cascade, uniqueness, enum, automatic state, identity merge or offre.
All nine down() methods explicitly drop their corresponding new table only; their
existence grants no permission to execute destructive rollback. No migration up(),
down() or pretend was invoked. Existing six business/three scaffold migrations,
business code, Composer manifests/lock and stock test/bootstrap config are untouched.

Created exactly these six dedicated files:

- phpunit.stage15.xml
- tests/stage15-bootstrap.php
- tests/Support/Stage15DatabaseGuard.php
- tests/Unit/Stage15DatabaseGuardTest.php
- tests/Unit/Stage15MigrationDefinitionTest.php
- tests/Feature/Stage15MigrationTest.php

Default XML explicitly lists only the two pure test classes, forces source-only
mode and disables result caching. No application TestCase, .env, providers or
application bootstrap is loaded. Source definition tests parse/token-check the
migration files without including, instantiating or executing them. PDO identity
tests use mocks with native constructors disabled; no real connection/SQL there.

Disposable mode requires independent human approval expressed through exact
process-only STAGE15_* inputs; an approval JSON/string does not itself grant human
authorization. Guard rejects samassmarketdb, non-allowlisted targets, unexpected
host/port/version, URL/socket/prefix/replica/alternate connections, changed resolved
configuration, cached config/APP_CONFIG_CACHE and conflicting environment sources.
Native openPdo additionally hard-rejects source-only/missing mode. Future queries
recheck the exact verified PDO/config/server/database identity and strict SQL mode.
Errors omit driver SQL/bindings/chains; dedicated bootstrap enforces private trace
arguments through process-only zend.exception_ignore_args=1, without php.ini edits.

Future Feature scenarios are EXCLUDED from default execution and were not run.
Prepared coverage: clean explicit business-path installation, synthetic six-table
upgrade preservation, actual types/engine/collation/index order, optional transaction
combinations, nullable fields/negative compatibility, signed-ID and exact decimal/
email/path boundaries, second-run no-op, incompatible tables and DDL-before-ledger
failure/retry. Recovery drops only a role table that the isolated rehearsal itself
created, and requires explicit drop_tables approval; failure teardown only disconnects.
No reset/fresh/refresh trait, application HTTP/provider flow or seeder is used.

Restore scenario verifies an independently captured/restored manifest; it performs
no backup/import/restore/database creation. Pure manifest validation accepts exactly
the sorted baseline seven-table or complete sixteen-table inventory, with exact
snapshot keys, backup/restoration references, SHA-256 digests and integer counts.
It rejects arbitrary subsets/extra tables, including scaffold tables/offre.

### Actual local database evidence and preservation

Coordinator used standalone PHP 8.4/PDO and array-backed Dotenv to read existing
local credentials in memory, without application bootstrap or config changes.
Exactly the approved target was selected. Only SELECT and SHOW CREATE TABLE metadata
operations were used; no unrelated database was queried and no raw record/secret
was emitted. Before/after checks confirmed:

- MariaDB 10.4.32, port 3306, database samassmarketdb; utf8mb4/utf8mb4_unicode_ci.
- Exactly information, categorie, client, produit, seller, similaire and migrations;
  all InnoDB, existing signed business IDs, expected columns/defaults/index shapes,
  no foreign keys or unexpected tables.
- Counts: information 1, categorie 3, produit 3, client/seller/similaire 0 each,
  migrations 6. Ledger IDs/batches 1 through 6 contain exactly existing business
  migrations 000001 through 000006. No new migration was applied.
- Metadata fingerprint before and after:
  8b528953fdf793d79aab6562d84322a84ca2a9635848b32d1676601904c6d7ee.
  SHOW CREATE TABLE hashes and ordered-row SHA-256 hashes for every table, counts,
  metadata and ledger matched exactly across the two current snapshots.

Schema/ledger/counts match current existing migration sources and documented fixture
baseline. This does not claim a new comparison to unavailable historical row-hash
files. Current ordered rows were hashed in memory, never logged/exported. Metadata
fingerprint hashes ordered table/column/index arrays; per-table row hashes use PDO
associative rows ordered by id and JSON with unescaped Unicode/slashes.

Observed SQL mode: NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION. There is no
STRICT mode. It was not changed. Future guard deliberately fails until an explicitly
approved strict disposable session/server setup is available. The native test
connector does not issue SET sql_mode; a new database alone cannot change this.
No global setting or current samassmarketdb session repair is implicitly authorized.

A 416-file baseline covered all 342 tracked files plus existing .env/runtime files.
After implementation/pure tests and before documentation, all 416 were byte-identical,
with no missing/new files in those existing paths. Existing sessions/manifests/logs,
.env and source were preserved; no .phpunit runtime artifact appeared. Only the
fifteen approved new source/test files were added before the two doc edits. The
original marketsamassgroup folder was not operated on. No test server was started.

### Validation, independent review and remaining limits

Coordinator independently executed:

    C:\php84\php.exe vendor/phpunit/phpunit/phpunit -c phpunit.stage15.xml --testsuite Stage15Pure --do-not-cache-result

PHP 8.4.27 / PHPUnit 12.5.40: exit 0, 147 tests, 1,905 assertions, no failures or
warnings (reported 0.561 seconds, 22 MiB). QA separately obtained the same counts.
All 14 new PHP files passed individual PHP 8.4 syntax checks (exit 0); dedicated XML
validated against installed PHPUnit XSD with LIBXML_NONET (exit 0). No stock suite,
Feature scenario, migration execution or database-changing test was run.

Backend/source compatibility and security static review PASS. Corrected ordinary
in-scope test issues before final review: preserve composite index column order;
distinguish provider string IDs from signed reference IDs; assert complete runtime
types/engine/collation; sanitize driver errors and trace arguments; support exact
seven/sixteen-table restore evidence. Security re-reviewed the corrections. Static
review does not establish actual MariaDB DDL, backup/restore or recovery execution.

Final change-scope check: exactly 15 intended untracked files plus the two modified
permanent documents, with no staged changes; HEAD remains e372d80. git diff --check
and explicit trailing-whitespace checks over all 17 files passed. Credential-shape
review produced one candidate in a pure unit test: the deliberately synthetic
changed-password placeholder, not a usable credential. Independent security review
found no real secret/data exposure in the new files. No php.exe test process or
.phpunit cache/result artifact remained after validation. No commit/push/merge.

Unresolved offre, owner/identity mappings, currencies/minor units, state transitions,
immutable financial snapshots, safe deletion, verified provider events and payment
idempotency remain as previously recorded. Critical MD5/reset/authorization/payment/
TLS defects remain production blockers. Nullable/nonunique compatibility is not a
secure account/checkout contract. Stage 15A PASS means source/test preparation only;
full Stage 15 and all database execution acceptance remain unfinished.

### Historical next task at Stage 15A closeout (superseded by Stage 15B above)

1. Review this 17-file source/documentation set. No staging, commit, push or merge
   is authorized; obtain separate publication approval if a checkpoint is desired.
2. Approve the exact disposable target, e.g. 127.0.0.1:3306 /
   samass_stage15_test_stage15b (rehearsal) and samass_stage15_test_restore15b
   (restore verification), and operations separately: database creation if
   absent, test DDL/DML/migration ledger, synthetic fixtures, the rehearsal's
   role-table drops, backup restoration/import, and any later teardown. The name
   is a proposal, not a created/verified target. Do not create users/grants implicitly.
3. Approve a concrete isolated strict SQL-mode setup. Current harness requires it
   and refuses SET/session changes; if per-test session initialization is chosen,
   review a narrowly permission-gated harness change before execution. Do not
   silently modify the XAMPP server's global defaults or the preserved connection.
4. Under explicit backup/restore approval, capture the preserved seven-table
   schema/data/ledger outside Git, restore to a separately named approved target,
   and compare metadata/count/digests using an independently captured baseline
   manifest. The verifier reads only; it cannot itself prove backup creation.
5. On an approved EMPTY rehearsal target, execute only the explicit six-plus-nine
   migration paths through the isolated Feature scenario; verify synthetic upgrade,
   boundaries, retry/partial-DDL/ledger recovery and preserved-local fingerprints.
   Use another approved empty target if the restoration target is already populated.
   Retain failure state for inspection; no automatic broad rollback/reset/cleanup.
6. Only after disposable/restore gates pass, request a distinct exact-path backup/
   migration/recovery approval for writes to samassmarketdb. Stage 15B disposable
   permission alone must not authorize preserved-local or production operations.

## Stage 14B canonical execution evidence (2026-10-23 UTC)

- Baseline: C:\Users\Nana Kwadwo\Documents\Marketplace; private origin https://github.com/deblackpolo-lab/Marketplace.git; main; HEAD f09b108b9f53f938e4801bad5276464f039567ce; clean tree, no vendor or .env. Read AGENTS.md, this state, roadmap and README before implementation.
- Tools: C:\php84\php.exe reports PHP 8.4.27 x64 NTS; Composer 2.10.3 uses that executable. pdo_mysql, mbstring, curl, fileinfo, gd, intl, zip, OpenSSL, DOM, XML, XMLReader and XMLWriter loaded. XAMPP MariaDB process verified locally. No permanent PATH, PHP or XAMPP settings changed; temporary install PATH restored.
- Dependencies: manifest/lock validation exited 0. Ran composer install --prefer-dist --no-plugins --no-scripts --no-interaction --no-progress under PHP 8.4; exit 0, 120 installs, zero updates/removals. vendor/autoload.php exists. Installed names, versions and source references match all 120 locked packages, including Laravel 13.38.0. Composer check-platform-reqs exited 0. composer audit --locked --abandoned=fail --no-plugins --no-scripts --no-interaction exited 0; no vulnerability advisories or abandoned-package failures reported. No incomplete advisory lookup was reported. This does not establish application security.
- Private local configuration: created ignored .env from sanitized .env.example with a fresh PHP random_bytes(32) key. Old .env/key were not copied. APP_ENV=local, APP_DEBUG=false, URL http://127.0.0.1:8000, file sessions, array cache (both CACHE_DRIVER/CACHE_STORE), sync queue and log-only mail. Payment/bank/shared seller credentials remain blank. Key loading and encryption/decryption round-trip passed without displaying the key.
- Bootstrap: reviewed providers, legacy Kernel/bootstrap, console routes, guest handlers and views for side effects. Runtime directories were present/writable; bootstrap/cache initially contained only .gitignore. With process-only DB_CONNECTION=stage10_disabled, package:discover, artisan --version and route:list --except-vendor --json each exited 0. Package/service manifests generated without deleting caches or running migrations/seeders. Only explicitly approved console operations and a read-only connection/key verification were executed.
- Database: independently verified existing local credentials from XAMPP configuration in memory, without copying unrelated old secrets or printing credentials. Confirmed samassmarketdb at 127.0.0.1:3306, MariaDB 10.4.32 with XAMPP data directory. All seven table names, schema hashes and ordered record hashes matched Stage 14 before connecting Laravel. Counts: information 1, categorie 3, produit 3, client/seller/similaire 0 each, migrations 6. Configured only this new .env's DB settings, preserved its fresh key and verified Laravel selected the expected database/port. Read-only post-test hashes/counts matched pre-test exactly; no writes, privileges, imports, migrations or seeders.
- HTTP: started PHP 8.4 artisan serve bound to 127.0.0.1:8000. All 16 HTML GETs returned 200: English/French home and catalogue; all three categories and all three product details in both languages. Six /Produits/{1,2,3} popup GETs returned 200 with translated product names and empty similar-media arrays. Eight missing/invalid checks returned 404: /Produits/{0,999999,1abc} and /produits/999999 in each language. /en returned 302. Phone icon, placeholder markup and 18 nonempty local CSS/JS/image asset responses passed. Product links were locale-aware in rendered JavaScript. A temporary test initially assumed unescaped URLs and failed; inspection confirmed Blade's correct escaped URL, and the corrected test passed. No application code changed to accommodate the test.
- Actual browser interaction: used an anonymous in-app browser through a loopback GET-only path-restricted proxy on port 8001. Test-only CSP blocked external resources and forms; optional external CDN availability was not tested. Clicked French Cabas en toile: popup displayed its translated name, price, fictional description, loaded local SVG and /fr/produits/1 share target. Closed it and clicked English. Page remained at http://127.0.0.1:8001/fr; waiting for the exact Canvas Bag link timed out with Playwright selector deadline exceeded / no_matches. Root cause remains unconfirmed. Stopped further storefront tests as instructed; English popup and category-popup browser clicks remain unverified. Captured browser error/warning logs were empty; no Laravel error log was generated. This is not full browser acceptance.
- Evidence: failure-state screenshot stored outside the repository at C:\Users\Nana Kwadwo\.codex\backups\samassmarket\stage14b-browser-language-check.png. Closed the test tab and stopped the verified PHP/proxy processes; neither test port remains listening.
- Preservation: composer.json/lock and all business source remain unchanged. The original workspace's 572 inventoried non-vendor files match the Stage 14A hashes and original HEAD remains e5406b5f6eb1291ab35fa9021e2eb93af939bc7a. Original dependencies were not operated on. New vendor, .env, package/service manifests, compiled views and sessions are ignored. No real email, payment/provider, production, Git commit or push operation occurred. SHA-256 comparison of all 333 baseline tracked files found changes only in docs/ENGINEERING_STATE.md and docs/PRODUCTION_ROADMAP.md. Git status confirms those two changes and no staged changes; git diff --check passed (exit 0). Ignore verification found no unexpected unignored runtime files.
- Historical result at the end of Stage 14B: PARTIAL; installation/console/HTTP checks passed, but browser acceptance was incomplete. Stage 14C below resolves that blocker and establishes final local acceptance PASS. Production security blockers and all previously excluded business workflows remain unresolved.

## Stage 14C language-switch investigation and verification (2026-10-23 UTC)

- Baseline: canonical C:\Users\Nana Kwadwo\Documents\Marketplace, main, HEAD f09b108b9f53f938e4801bad5276464f039567ce. Exactly the two intended Stage 14B documentation changes were present and preserved. PHP 8.4.27 and Laravel 13.38.0 verified. Local DB table names, schema hashes, ordered record hashes and counts matched Stage 14B before testing. Saved hashes of all 333 tracked files and .env, and backed up 81 existing runtime files outside the repository before browsing.
- Classification: **Confirmed browser-test defect**. No application defect requiring repair was established. Inspected layout language anchors, localization configuration/middleware, routes, popup handlers, main.js and installed Bootstrap 4.6.0. No language-selector click cancellation was found. Layout line 276 deliberately calls getLocalizedURL with the fourth argument true: /en is the explicit switch destination, whereas / is the final English URL. LocaleSessionRedirect records en before LaravelLocalizationRedirectFilter removes the default-language prefix. Category switching likewise uses /en/articles-par-categorie2/1 then redirects to /articles-par-categorie2/1. Replacing the switch link blindly with / could preserve an existing French session and redirect back to French.
- Reproduction: /fr -> click English without a popup succeeded. Then /fr -> click Cabas en toile -> popup visible -> click Close -> immediately click English reproduced the failure. Immediately after Close, the modal still had show/display:block and one backdrop; the English link did not receive the pointer. The trace contained /fr/Produits/1 (200) and no subsequent /en request during the failed attempt. After the transition, the modal/backdrop disappeared normally. A second overly fast sequence tried Close during opening and timed out waiting for hidden; Bootstrap's bundled show/hide implementation guards _isTransitioning, explaining that separate test race. These are temporary transition states, not a persistent leftover overlay or a failed localization redirect.
- Corrected testing approach: observe the fully displayed/settled popup first, then use the normal Close control. Wait until #Detailmodal is hidden and .modal-backdrop is detached before the normal language-link click. Await the expected final URL and translated headings/content. Use no force clicks, arbitrary fixed sleeps, application event-handler changes or weakened security. Offscreen hit-point checks alone are insufficient after a product click scrolls the page; normal locator clicks scroll the header link into view.
- Source changes: NONE. Only the temporary browser procedure was corrected. Layout, JavaScript, middleware, localization configuration, routes, dependencies, environment and credentials remain unchanged. No source syntax check was needed because no source file changed; Git whitespace and SHA-256 preservation checks passed.

| Scenario | Actual switch href and final navigation | Localized browser evidence | Result |
| --- | --- | --- | --- |
| A: /fr, English, no popup | /en -> 302 -> / -> 200 | Our shops / All categories | PASS desktop and mobile |
| B: /fr, French popup, settled close, English | /en -> 302 -> / -> 200 | French popup first; English homepage after cleanup | PASS desktop and mobile |
| C: English home -> French -> English | /fr -> 200; /en -> 302 -> / -> 200 | Nos boutiques, then Our shops | PASS desktop and mobile |
| D: French category -> English category -> French | /en/articles-par-categorie2/1 -> 302 -> /articles-par-categorie2/1 -> 200; /fr/articles-par-categorie2/1 -> 200 | Product categories / Canvas Bag, then Catégories de produits / Cabas en toile | PASS desktop and mobile |
| E: fresh application session, French popup-close, English | localhost /fr -> 200; /en -> 302 -> / -> 200 | First request had no application-session cookie; translated popup and English home verified | PASS desktop |

- Browser context/limits: desktop scenarios A–D used 1366x900; E used 1280x720. Mobile A–D used 390x844. E used a new tab on previously unused localhost rather than 127.0.0.1; the first request was verified cookie-free, providing a fresh anonymous application session in the same browser process. No completely separate browser profile or physical mobile device was tested. All tests used only loopback anonymous GETs through a path-restricted logging proxy; test-only CSP blocked external services/resources and forms. CDN availability and real uploaded-media galleries remain untested.
- Regression: all nine corrected scenario runs ended at the expected localized page with zero backdrops, hidden modal and no modal-open body class. French/English home popups and French/English category popups opened and closed. Product share targets retained /fr/produits/1 versus /produits/1; tested popup placeholder images loaded. Captured error/warning logs in both tabs were empty, and no Laravel error log appeared. Proxy trace recorded 602 local responses: 592 status 200, ten status 302, zero failed local responses. Recorded /en requests prove the corrected clicks reached the application; status/Location entries show the expected chains. This is targeted browser coverage, not full workflow or production-security acceptance.
- Evidence outside Git: C:\Users\Nana Kwadwo\.codex\backups\samassmarket\stage14c-2026-10-23T18-28-31-475Z contains baseline/runtime preservation evidence, http-trace.jsonl, http-summary.json, browser-results.json, desktop-french-popup.png, desktop-english-after-switch.png, mobile-french-popup.png and mobile-english-popup.png. Traces retain public paths/status/redirects and a session-cookie-present boolean, never cookie values or credentials. Existing runtime sessions were backed up without printing their contents.
- Preservation: post-test schema/record hashes and counts match pre-test exactly (information 1, categorie 3, produit 3, client/seller/similaire 0, migrations 6). No writes, migrations, seeders, imports, privileges, authentication, cart, admin, checkout, payment or mail operations. All 333 tracked files and .env were byte-identical before the authorized documentation update. Existing runtime files were unchanged and none disappeared; one new ignored anonymous session was created. All 572 original-project inventory hashes matched. Browser tabs closed, temporary viewport overrides reset, and verified PHP/proxy processes stopped; no listeners on test ports 8000/8001. No Composer operations, configuration edits, installations, commits or pushes.
- Final status: Stage 14C PASS; Stage 14B final local bootstrap acceptance PASS with this follow-up evidence. Only docs/ENGINEERING_STATE.md and docs/PRODUCTION_ROADMAP.md change among tracked files. Ready for separately approved Stage 15 read-only schema reconciliation; no Stage 15 implementation performed. Existing authentication/authorization/payment/upload defects still block production; the pre-existing html lang=zxx and French document titles on English pages remain localization/accessibility work for Stage 25.

## Sanitized legacy schema reference for Stage 15

This data dictionary contains column definitions only, extracted from the old schema for continuity. It includes no records, credentials or historical auto-increment counters. Current migrations take precedence for migrated tables. The old schema is incomplete and is not permission to create all these tables.

- **categorie**: `id: int(11) NOT NULL`; `libelle_fr: varchar(255) DEFAULT NULL`; `libelle_en: varchar(255) DEFAULT NULL`; `image_categorie: varchar(255) DEFAULT NULL`
- **client**: `id: int(11) NOT NULL`; `nom: varchar(255) DEFAULT NULL`; `prenom: varchar(255) DEFAULT NULL`; `password: varchar(255) DEFAULT NULL`; `email: varchar(255) DEFAULT NULL`; `profil: varchar(255) DEFAULT NULL`; `code: varchar(255) DEFAULT NULL`; `adresse: varchar(255) DEFAULT NULL`; `raison_sociale: varchar(255) DEFAULT NULL`; `profile: varchar(100) DEFAULT NULL`; `ville: varchar(100) DEFAULT NULL`; `pays: varchar(255) DEFAULT NULL`; `etat: varchar(100) DEFAULT NULL`; `tel: varchar(100) DEFAULT NULL`; `roles: int(11) NOT NULL DEFAULT 1`
- **commande**: `id: int(11) NOT NULL`; `reference: varchar(255) DEFAULT NULL`; `client_id: int(11) DEFAULT NULL`; `etat: varchar(100) DEFAULT NULL`; `etat1: varchar(100) DEFAULT NULL`; `datecmde: date DEFAULT NULL`; `montant: double DEFAULT NULL`
- **information**: `id: int(11) NOT NULL`; `adresse: varchar(255) DEFAULT NULL`; `telephone1: varchar(255) DEFAULT NULL`; `telephone2: varchar(255) DEFAULT NULL`; `email: varchar(255) DEFAULT NULL`; `slogan: text DEFAULT NULL`; `nom_logo: varchar(255) DEFAULT NULL`; `logo: varchar(255) DEFAULT NULL`
- **ligne_commande**: `id: int(11) NOT NULL`; `commande_id: int(11) DEFAULT NULL`; `produit_id: int(11) DEFAULT NULL`; `client_id: int(11) DEFAULT NULL`; `qte: int(11) DEFAULT NULL`; `etat: varchar(100) DEFAULT NULL`; `somligne: double DEFAULT NULL`; `etat1: varchar(100) DEFAULT NULL`
- **ligne_permission**: `id: int(11) NOT NULL`; `permission_id: int(11) DEFAULT NULL`; `vue_id: int(11) DEFAULT NULL`; `role_id: int(11) DEFAULT NULL`; `typepermission_id: int(11) DEFAULT NULL`
- **permission**: `id: int(11) NOT NULL`; `role_id: int(11) DEFAULT NULL`
- **produit**: `id: int(11) NOT NULL`; `designation_en: varchar(255) DEFAULT NULL`; `image_produit: varchar(255) DEFAULT NULL`; `nom_image_produit: varchar(255) DEFAULT NULL`; `categorie_id: int(11) DEFAULT NULL`; `designation_fr: varchar(255) DEFAULT NULL`; `description_fr: varchar(255) DEFAULT NULL`; `description_en: varchar(255) DEFAULT NULL`; `prix: double DEFAULT NULL`; `etat_dispo: varchar(100) DEFAULT NULL`; `etat_pub: varchar(100) DEFAULT NULL`
- **role**: `id: int(11) NOT NULL`; `lib: varchar(255) DEFAULT NULL`
- **seller**: `id: int(11) NOT NULL`; `produit_id: int(11) DEFAULT NULL`; `qte_vendu: int(11) DEFAULT NULL`; `commande_id: int(11) DEFAULT NULL`
- **similaire**: `id: int(11) NOT NULL`; `produit_id: int(11) DEFAULT NULL`; `img: varchar(255) DEFAULT NULL`
- **transaction**: `id: int(11) NOT NULL`; `commande_id: int(11) DEFAULT NULL`; `client_id: int(11) DEFAULT NULL`; `montant: double DEFAULT NULL`; `datecmde: date DEFAULT NULL`; `stripe_id: varchar(255) DEFAULT NULL`; `email: varchar(100) DEFAULT NULL`; `status: varchar(50) DEFAULT NULL`; `nom: varchar(255) DEFAULT NULL`; `datepaie: date DEFAULT NULL`; `heurepaie: time DEFAULT NULL`; `payment: varchar(255) DEFAULT NULL`; `paypal_id: varchar(255) DEFAULT NULL`; `fichier_preuve: varchar(255) DEFAULT NULL`; `zelle_id: varchar(255) DEFAULT NULL`
- **type_permission**: `id: int(11) NOT NULL`; `lib: varchar(255) DEFAULT NULL`
- **user**: `id: int(11) NOT NULL`; `login: varchar(255) DEFAULT NULL`; `password: varchar(255) DEFAULT NULL`; `role: varchar(255) DEFAULT NULL`; `nom_user: varchar(255) DEFAULT NULL`; `prenom: varchar(255) DEFAULT NULL`; `sexe: varchar(255) DEFAULT NULL`; `adresse: varchar(255) DEFAULT NULL`; `photo: varchar(255) DEFAULT NULL`; `tel: varchar(255) DEFAULT NULL`
- **vue**: `id: int(11) NOT NULL`; `lib: varchar(255) DEFAULT NULL`

## Snapshot formatting and validation record

Initial-history whitespace checks apply to all copied files, including legacy lines. The clean snapshot normalizes trailing whitespace, extra blank EOF lines, and mixed space-before-tab indentation in 112 copied text files. Original files and binary assets are untouched. All other copied source compares exactly after this documented whitespace normalization, apart from the two credential-only sanitation files above. No feature rewrite or Stage 14 repair was started during Stage 14A.

Stage 14A pre-publication checks: 318 original source files accounted for; 333 intended staged files reviewed; 208 text files scanned for credential shapes and original sensitive literals with no findings; 38 static image metadata checks found no GPS metadata. All 87 standalone PHP source files passed syntax checks after formatting; Composer manifest/lock validation and standalone storefront JavaScript syntax passed. Actual sanitized seller credential expressions refused unset values and retained their configured hash path in isolated checks; no application/database code was executed. The staged whitespace check passed. New-workspace runtime and a new dependency-advisory audit were not run.

- 2026-10-23: Stage 14A initial source commit ac1405a319bebb175cde6003d187ebea7ed591ab published to private main with no original Git ancestors. Remote document contents matched the committed blobs. All 572 original non-vendor files and original HEAD e5406b5 were verified unchanged; no database connections/writes or application bootstrap occurred in this task. The new workspace has a clean source tree and no .env/vendor. Next task remains separately authorized clean-workspace bootstrap, not repeat migrations or Stage 14 repairs.
