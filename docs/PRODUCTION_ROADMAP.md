# Samass Market production roadmap

Last Updated: 2026-10-23 (UTC)

Read ENGINEERING_STATE.md and AGENTS.md first. No percentages are assigned. This preserves the approved stage numbering; ordering may evolve when implementation reveals dependencies. Test and document continuously rather than waiting until Stage 27. No planned milestone authorizes its own implementation or production access.

Stage 14A: completed private GitHub source publication. Initial fresh root commit ac1405a319bebb175cde6003d187ebea7ed591ab was pushed and remote/document contents verified; details and validation limits are recorded in ENGINEERING_STATE.md. Its clean snapshot must receive a separately authorized local bootstrap before Stage 15 writes.

## Stage 14B: Canonical workspace bootstrap and verification

- Objective: Run the canonical Marketplace workspace locally without business-source or database changes.
- Status: Initially PARTIAL; final local acceptance PASS on 2026-10-23 with Stage 14C follow-up evidence, now user-approved. Original test baseline main/f09b108b9f53f938e4801bad5276464f039567ce; records committed/pushed as f0236448fb3e15b196380234ef259a57ef2b25b6 in canonical Marketplace.
- Completed evidence: 120 exact locked packages installed with plugins/scripts disabled (exit 0); Laravel 13.38.0, autoload, manifest/lock, platform checks and locked audit including abandoned-package policy passed. Fresh ignored environment/key and DB-disabled discovery/version/route-list boot passed. Read-only local DB schema/record hashes matched before and after testing. Sixteen bilingual HTML pages, six popup endpoints, eight expected 404s and 18 local assets passed HTTP checks.
- Historical browser blocker: after closing a French popup and immediately clicking English, page stayed at /fr. Stage 14C reproduced a modal-transition test race, corrected the procedure and verified bilingual home/category popups plus all five desktop switching scenarios and four mobile scenarios. No application-source repair was required. Browser error/warning capture was empty; no PHP exception log appeared. External resources were blocked by a test-only loopback proxy.
- Preservation: only engineering state/roadmap tracked edits; ignored vendor/.env/manifests/views/sessions created. Database hashes, original project inventory, composer files and business code preserved. Local servers stopped; no migrations, seeders, payment/mail requests, commits or pushes.
- Acceptance criteria: Local bootstrap and targeted guest tests now pass, including corrected browser interaction checks. Preserve all security protections and existing fixtures. Detailed commands, evidence and limits are in ENGINEERING_STATE.md; this does not establish production readiness.
- Exact next task: Stage 15A source/test preparation is recorded below; review its change set and approve the bounded Stage 15B disposable/recovery scope. Do not repeat installation, create another key or reinitialize data.

## Stage 14C: Language-switch investigation

- Status: PASS and user-approved on 2026-10-23; confirmed browser-test defect, no application-source changes. Two-record checkpoint f0236448fb3e15b196380234ef259a57ef2b25b6 pushed and remote-verified.
- Root cause/evidence: an immediate post-close click occurred while the modal/backdrop still covered the English link; no /en request reached the application. A too-early Close during opening was also ignored by Bootstrap's transition guard. Normal completed cleanup left no overlay. The existing /en selector link correctly updates the session and redirects to the canonical English /; category prefixes behave the same way.
- Procedure correction: observe the settled popup, click Close normally, await hidden modal and detached backdrop, click language link normally, then await final URL and translated content. No force clicks or fixed sleep workarounds.
- Verification: A–E desktop passed (1366x900; fresh-session E at 1280x720), A–D mobile passed (390x844). Fresh anonymous application session was verified by a cookie-free first localhost request; same browser process, no separate profile claim. Bilingual home/category popup content, locale-aware product links, placeholders and close cleanup passed. Trace: 592 local 200 responses, ten 302 responses, zero failed local responses; captured console errors/warnings empty.
- Preservation: local DB schema/record hashes unchanged, .env/source/dependencies unchanged, original 572-file inventory unchanged. Runtime backed up; tabs/servers stopped and viewport overrides reset. Only the two permanent documents modified; no migration, seeder, Composer operation, commit or push.
- Limits/next: external CDN, physical devices, authenticated/admin/cart/checkout/payments remain untested. Existing production-security blockers remain. Stage 15 may start only as a separately approved read-only reconciliation task.

## Post-14C: Permanent engineering team workflow

- Status: Actual named-role activation verified in Stage 15 planning; team/planning
  checkpoint e372d80af12e67e9fad24ab9076dfe3cad857289 was reviewed and pushed.
  Stage 15A source/test checkpoint b8b3942dff85c67bfe344c1dd179c10fe2ba559f was
  committed/pushed under Stage 15B authorization; no database implementation executed.
- Team: main coordinator plus Laravel backend, MariaDB database, Blade/frontend,
  independent security, QA and documentation specialists. At most three concurrent
  subagents, no nested delegation, exact file ownership and serial shared-file
  integration. See AGENTS.md and docs/AGENT_TEAM.md for the permanent contract.
- Verification: initial Codex 0.145.0 and 0.163.0-alpha.10.2 isolated loaders passed;
  the initial untrusted-layer limitation is historical. Current runtime advertises
  seven roles and four total slots (coordinator plus maximum three subagents).
  Actual samass_database/backend/security were invoked concurrently, completed
  read-only, then samass_qa was invoked for independent strategy review. Host is
  workspace-write with restricted network/user escalation support. No global
  settings, protected agent configuration or application/database files changed.
- Consolidated risks: missing order/payment/permission/account migration coverage,
  unresolved offre/transaction fields, identity/ownership mismatch, insecure
  password/payment/record-access flows and absent test DB isolation. The probe is
  limited preparation, not completion of Stage 15 reconciliation or security repair.
- Approval boundaries: milestone approval covers ordinary in-scope implementation
  and safe tests. Destructive/unapproved SQL, financial/provider actions, production,
  deployments, major architecture decisions and unapproved publication still need
  specific human approval. No workflow setting creates technical sandbox isolation.
- Next: Stage 15B preflight and exact approval proposal below supersede the earlier
  checkpoint task. New Stage 15B preparation remains uncommitted; do not publish it
  without authorization. No database writes before the required owner approval.

## Stage 14: Storefront repairs

- Objective: Storefront repairs.
- Status: Completed in ORIGINAL workspace; canonical HTTP retest passed in Stage 14B and targeted browser acceptance passed in Stage 14C.
- Acceptance criteria: Public bilingual browsing, valid/invalid popups, locale-aware product links, empty media and image fallbacks pass without fixture mutations.
- Dependencies/blockers: Canonical installation/console/browser checks verified; other legacy routes remain insecure.
- Verification/commit reference: Stage 14: 16 HTML, six popup, four invalid-ID checks; three browser popup interactions; original checkpoints bce145d/e5406b5 cover earlier work; clean source commit ac1405a319bebb175cde6003d187ebea7ed591ab includes the formerly uncommitted repairs.

## Stage 15: Complete business database

- Objective: Complete business database.
- Status: Overall Stage15 NOT complete. Stage15A source/test preparation and Stage15B controlled disposable rehearsal PASS in canonical Marketplace on 2026-10-23. Protected samassmarketdb still has only six business tables plus ledger; nine new migrations were executed only on the approved disposable rehearsal database, subsequently deleted. Stage15C protected-local execution needs separate approval. Historical planning/source-only limitations below are superseded only by the current Stage15B closeout.
- Source coverage: 16 literal business tables across controllers/models/Blade. Six exist in the protected database; Stage15A adds migration source for nine more and Stage15B verified them on disposable targets. role is actively queried in Blade (correcting the earlier nine-controller-table probe). offre has only a produit_id lookup and remains definition-blocked. Protected-local execution and application workflow acceptance remain unverified.
- Proposed source implementation: nine new explicit-path migrations, suffixes 000007-000015, ordered role, vue, type_permission, user, commande, ligne_commande, transaction, permission, ligne_permission. InnoDB/signed INT IDs, nullable legacy compatibility, new money DECIMAL(18,2), source-required transaction.tel/tx_reference/message/updated_at; proposed transaction.email VARCHAR255 and fichier_preuve TEXT. Exact columns/indexes/files and primary MariaDB references are in ENGINEERING_STATE.md.
- Integrity gates: do not rewrite the six applied migrations or run the scaffold set. Defer FKs/cascades/enums/uniqueness/NOT NULL tightening pending live orphan/duplicate/type/ownership/retention decisions. PayPal payer_id is not a unique payment event; multiple attempts per order must remain possible. Schema-only compatibility cannot certify authorization, historical snapshots, currency arithmetic or replay safety.
- Security/business blockers: ownership-free reset/MD5, incomplete authorization, browser-trusted payment data, TLS disabled, repeatable finalization; fou_id/client_id and user/users/client identity mappings; role 1/default grants; currency/minor units/rounding; order/payment/fulfillment states; immutable customer/item/vendor/price snapshots; seller granularity and offre lifecycle. Keep customer/payment operations unenabled; added tables can activate unsafe routes.
- Test/preservation strategy: dedicated phpunit.stage15.xml/bootstrap and pure guard rejection tests proving zero bootstrap/connection/migration/teardown calls. Reject samassmarketdb/unapproved targets, cached config/APP_CONFIG_CACHE, URLs, replicas and connection overrides before bootstrap; recheck actual target before writes. No reset traits. PHP 8.4 lint, actual signed types/precision/indexes, explicit-path clean install/synthetic upgrade preservation, optional transaction fields/long values, repeat/no-op/conflict/partial-DDL/ledger recovery and verified restore. Only approved constraints may be asserted; compatibility permits negative/orphan/duplicate business values pending later rules. Stock phpunit.xml does not isolate the DB and stays unchanged; cart/admin GETs can write and are excluded.
- Evidence: Stage15B actual scoped backup/create/restore/strict-session/migration/Feature/recovery/cleanup acceptance PASS; protected schema/rows/counters/ledger/globalmode unchanged. Scope and native versus pure review limits are in ENGINEERING_STATE.md. Stage15A checkpoint b8b3942 is pushed; Stage15B preparation/documents remain uncommitted.
- Exact next milestone requiring separate approval: Stage15C protected-local migration proposal, exact nine pending paths, scoped migration credentials, verified fresh backup, maintenance/preservation and partial-DDL/ledger recovery authority. No protected-local execution or production/business enablement is approved; offre remains definition-blocked.

## Stage 15A: Database foundation source and testing safeguards

- Status: PASS for the approved source/test-preparation scope, 2026-10-23. Canonical C:\Users\Nana Kwadwo\Documents\Marketplace, main/e372d80af12e67e9fad24ab9076dfe3cad857289, initially clean. No migration or database-changing test executed. Historical closeout below precedes the approved checkpoint b8b3942; current Stage 15B section supersedes its next-task wording/example target names.
- Permission evidence: owner explicitly authorized current danger-full-access/approval_policy=never for local work. Earlier restricted-permission statements describe the planning session. Scope/approval restrictions still apply; no global Codex changes and no unapproved commit/push.
- Actual team: configured samass_database authored nine migrations; samass_qa authored six dedicated files; samass_backend independently passed source compatibility; samass_security independently passed final migration/guard/recovery-evidence review. Database/backend/QA ran first, security after slots freed; at most three concurrent subagents, no descendants or shared-file races.
- Files: nine database/migrations/2026_10_23_000007 through 000015 files in the exact order above; phpunit.stage15.xml, tests/stage15-bootstrap.php, tests/Support/Stage15DatabaseGuard.php, tests/Unit/Stage15DatabaseGuardTest.php, tests/Unit/Stage15MigrationDefinitionTest.php and tests/Feature/Stage15MigrationTest.php. Only state/roadmap modified among existing files; AGENT_TEAM.md and stock application/migrations/tests/config/dependencies unchanged.
- Guard: default runner forces pure mode, lists two pure classes only and excludes Feature. No application/.env/bootstrap/providers or real PDO in those tests; native connector also rejects pure mode. Future exact target/config/PDO/server/strict-mode checks, cache/URL/replica/alternate connection rejection, explicit operation approval, private trace arguments and redacted driver exceptions are implemented. Human approval is independent of supplied approval JSON.
- Current DB: standalone coordinator PDO SELECT/metadata checks against approved 127.0.0.1:3306/samassmarketdb confirm MariaDB 10.4.32, utf8mb4_unicode_ci/InnoDB, expected columns/indexes/no FKs and six ledger records (000001-000006, IDs/batches 1-6). Counts information 1, categorie 3, produit 3, client/seller/similaire 0, migrations 6. Two complete snapshots have identical metadata/schema/ordered-row hashes/counts/ledger; no new tables or writes.
- Validation: coordinator independently ran PHP 8.4.27/PHPUnit 12.5.40 dedicated pure suite: exit 0, 147 tests, 1,905 assertions, no failures/warnings. All 14 new PHP files lint PASS; dedicated XML validates against installed XSD with network disabled. All 416 pre-existing tracked/.env/runtime baseline files were byte-identical before the two documentation edits. No server or .phpunit runtime artifact was created.
- Review corrections: composite index column order retained; provider string IDs distinguished from integer references; full actual metadata/engine/collation checks; private/redacted error paths; exact baseline seven-table and complete sixteen-table restore manifests with malformed-evidence regression cases. Backend and final security review PASS; no unaddressed new in-scope finding.
- Limits: Feature/DDL/precision/upgrade/recovery/restore scenarios are prepared but UNEXECUTED. Nullable/nonunique compatibility does not enforce safe business rules; offre and existing critical account/payment/ownership/TLS/currency/history blockers remain. down() methods drop tables and must not be run without exact-target approval. No backup/restoration was performed.
- Stage 15B prerequisite: current server mode is NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION, without STRICT. Guard refuses it and issues no SET sql_mode; another database alone will not fix this. Approve a concrete strict isolated setup or separately reviewed session-initialization change before executing anything. Never silently change global XAMPP defaults/current preserved connection.
- Exact Stage 15B proposal: approve separately named disposable rehearsal/restore targets (e.g. samass_stage15_test_stage15b and samass_stage15_test_restore15b at 127.0.0.1:3306), exact creation/DDL/DML/ledger/fixture/role-table-drop/backup-restore operations and any teardown. Back up preserved seven-table schema/data/ledger outside Git, prove restoration against an independent digest manifest, then run only explicit six-plus-nine paths on an EMPTY rehearsal target. Retain failures; no resets/automatic broad rollback/import into samassmarketdb. Preserved-local migration execution needs a later distinct approval after these gates pass.

## Stage 15B: Checkpoint and controlled database rehearsal

- Current status: **PASS for the approved local disposable rehearsal**, 2026-10-23
  UTC, canonical Marketplace/main at b8b3942dff85c67bfe344c1dd179c10fe2ba559f.
  This closeout supersedes historical pending/unexecuted wording below. No
  Stage15C/16, protected-source writes, account/grant changes or publication.
- Actual configured Database, Backend, Security and QA agents reviewed source;
  Database/Security/QA reconciled native recorded results. At most three concurrent
  subagents, no children; coordinator alone executed operations and edited records.
- Mandatory preflight PASS: King/127.0.0.1:3306/MariaDB10.4.32-MariaDB; exact two
  disposable names absent; full protected seven-table/no-extra-object attestation;
  existing schema/default/index/counter/record/ledger fingerprints unchanged;
  exact scoped TCP accounts/grants/NULL roles, writer protected-access denial;
  no ambient/alternate/cache overrides; no other protected connection/active InnoDB
  transaction at final preflight. Native fresh private Windows ACL gate PASS.
  Existing-owner SELECT/SHOW metadata attestation only; no administrator test writes.
- Backup PASS: SELECT-only account, consistent READ ONLY transaction, independent
  same-snapshot manifest and post-capture drift check; archive/checksums/typed rows/
  canonical schemas/counters/ledger independently verified against preflight BEFORE
  creation. Run20261023T231732Z-10f4a57f; private retained backup/artifacts at
  C:\Users\Nana Kwadwo\.codex\backups\samassmarket\stage15b-20261023T231732Z-10f4a57f.
  Exact SHA-256 values and helper/evidence paths are in ENGINEERING_STATE.md.
- Native scoped CREATE2 and restore7 PASS. Only samass_stage15_rehearsal and
  samass_stage15_restore, utf8mb4_unicode_ci, fresh-target/own-run receipt checks.
  Restore canonical DDL/prepared inserts preserved all seven source schemas,
  counters, ordered typed records/counts and six ledger entries exactly.
- Native Feature PASS, PHP8.4.27/PHPUnit12.5.40: rehearsal **1 test/418 assertions**;
  restored-backup verifier **1 test/10 assertions**, both exit0/no skips/warnings/
  stderr. Six-path baseline+fixtures then exact nine-path upgrade, sixteen tables/
  fifteen ledger records, runtime types/index order/precision/nullability/lengths,
  signed bounds/long text/strict overflow, baseline preservation and rerun no-op.
- Recovery PASS: incompatible-role failure, first own synthetic role drop,
  injected post-DDL ledger-log failure, persisted unledgered role/retry conflict,
  second own-role drop and successful completion; six fixtures/ledger preserved.
  No unexpected workflow failure, reset, general rollback or uncontrolled repair.
- Actual selected disposable driver/Feature/verification/cleanup connections
  verified exact fixed strict SESSION mode. No-database bootstrap did only fixed
  CREATE/DROP. Protected/global mode stayed NO_ZERO_IN_DATE,NO_ZERO_DATE,
  NO_ENGINE_SUBSTITUTION; logging unchanged. Pure suite separately PASS328/2764.
- Independent Security and QA pre/post-cleanup recorded-evidence reviews PASS.
  True success/test-result receipts followed actual test outputs and reviews;
  fresh source/target/grant/strict/provenance checks passed before exact2DROP.
  Cleanup PASS, both disposable names now ABSENT; thirteen driver artifacts passed
  native private-file ACL/hash/same-run creation/drop checks. Backup, receipts and
  sanitized execution results remain private; scoped accounts remain unchanged.
- Final protected preservation PASS before/after tests/after cleanup: categorie3,
  client0,information1,migrations6,produit3,seller0,similaire0; all schema/row/counter/
  metadata/ledger fingerprints/globalmode/logging unchanged. No source database
  writes, application/provider/payment/production activity, new server or PHP cache.
- Current mission changes only state/roadmap; all other431 of433 starting files
  byte-identical, no additions/missing project files. Existing eight dirty files
  remain, index empty, main/HEAD/origin-main b8b3942, no commit/push. Stage15B's
  consumed approval authorizes no repeat execution. Stage15C technical rehearsal
  prerequisite PASS; separate protected-local plan/credentials/recovery approval
  still required. Full Stage15/offre/business/auth/payment readiness unfinished.

### Historical preparation and scoped provisioning evidence

- Historical status before the controlled rehearsal: PARTIAL, 2026-10-23 UTC, canonical Marketplace/main. Checkpoint and
  source preparation completed; scoped account provisioning/read-only verification
  PASS under its explicit 11-statement approval. Disposable database execution still
  requires new target/operation approval. Stage 15C/auth/payment work excluded.
- Latest executed milestone: owner authorized ONLY two CREATE USER plus nine GRANT
  on King / 127.0.0.1:3306 / MariaDB10.4.32. Database and Security independently
  passed exact SQL/helper review; coordinator executed once, exit0, 11/11 complete.
  No repair/additional grant/account replacement/revocation/deletion or other DDL.
- Native account verification PASS: exact @127.0.0.1 CURRENT_USER and NULL role for
  each fresh TCP connection; actual private SHOW GRANTS parser accepted only the
  two literal escaped writer scopes/five privileges and seven reader SELECT table
  grants. SELECT1 succeeded; writer protected-table COUNT was permission-denied;
  reader full protected schema/count/ordered-record/ledger snapshot matched baseline.
- Native preservation PASS: full administrator pre/post inventory, no extra
  triggers/events/routines, all schema/counter/row hashes/counts/six ledger entries,
  global SQL mode and logging unchanged. Both disposable databases remain absent.
  General/slow/binary/performance logging off, no audit plugin; no settings changed.
- Credential handling: independent32byte random secrets persisted BEFORE CREATE
  as CurrentUser-DPAPI ciphertext outsideGit, private ACL/reparse checks and decrypt
  roundtrip PASS; plaintext stdin-only, no argv/env/project/log/document outputs.
  Recovery reference is in ENGINEERING_STATE.md; never copy its contents into Git.
- Post-results independent QA and Security reviews PASS on recorded native evidence
  and helper source. Security also directly verified vault-directory ACL metadata
  without reading secrets. They did not replay SQL or decrypt credentials.
- Provisioning-step source preservation: 433 starting project files retained,
  431 byte-identical and only state/roadmap edited, no new/missing project files.
  All prior code/test/config changes preserved; .env/runtime/application/migrations/
  agent config unchanged. main/HEAD/origin-main b8b3942, staged-empty, six tracked
  modifications plus two prior new files; no commit/push. Pure328/2764 regression,
  temporary PHP lint/PowerShell syntax and final whitespace checks PASS.
- Prior owner decision: accepted preparation and authorized bounded backup
  driver source plus pure tests. Globally privileged credentials are prohibited
  for migration/restore/cleanup/automated database-changing tests. The old risk
  acceptance alternative is withdrawn. The scoped provisioning authorization above
  is now consumed; no database/restore/Feature execution is included.
- Provisioned identities: samass_stage15_test@127.0.0.1 with SELECT,INSERT,CREATE,
  ALTER,DROP on literal samass_stage15_rehearsal.* and samass_stage15_restore.*;
  separate samass_stage15_backup@127.0.0.1 with table-level SELECT on the exact
  seven samassmarketdb baseline tables. No global privileges, roles, PROXY or
  GRANT OPTION. Escape every underscore in database-level GRANT patterns; backticks
  alone do not make them literal. Exact 11-statement private-password SQL template
  and verification/stop conditions are retained in ENGINEERING_STATE.md as the
  executed history. DO NOT rerun it; both accounts now exist.
- Checkpoint: exact nine new migrations + six dedicated files + two documents
  reviewed by configured database/backend/security roles, staged and token-scanned;
  staged diff/content/whitespace checks passed. Commit
  b8b3942dff85c67bfe344c1dd179c10fe2ba559f pushed normally; local HEAD,
  origin/main and fresh remote main matched. No force push or permission bypass.
- Team: actual samass_database/backend/security/qa reused; maximum three concurrent
  subagents, no children. QA implemented exact scenario/target metadata pins and
  fixed session-only strict initialization; backend, Security and coordinator
  reviewed the final changes. One metadata-pin mismatch was corrected before handoff.
- Read-only preflight: MariaDB 10.4.32-MariaDB at 127.0.0.1:3306, hostname King,
  server_id 1, C:\xampp\mysql\data\, local mysqld PID 2148. Both proposed names
  samass_stage15_rehearsal and samass_stage15_restore are absent, with sufficient
  metadata visibility. Recheck immediately before creation; no reuse/IF NOT EXISTS.
- Protected baseline: exactly six InnoDB business tables plus migrations, counts
  categorie3/client0/information1/migrations6/produit3/seller0/similaire0, six
  unchanged ledger entries 000001-000006, no triggers. Schema/ordered-row hashes,
  metadata/indexes and counts match Stage 15A; metadata fingerprint
  8b528953fdf793d79aab6562d84322a84ca2a9635848b32d1676601904c6d7ee.
- Configuration: no ambient DB_/DATABASE_/MYSQL_/APP_CONFIG_CACHE overrides,
  .env URL/socket/cache overrides absent, cached config absent. Isolated harness
  does not load .env/application/config/database.php or its alternate connections.
  No credentials, keys, raw rows or grants were displayed. Full Access is accepted;
  task authorization still applies and global Codex settings remain unchanged.
- Privilege risk: existing account has GLOBAL ALL, not target-only containment.
  Only the two approved scoped accounts/nine grants changed. Reader/writer
  credentials are now provisioned and mandatory; no
  fallback to the existing broad account. Guard policy supplements actual scoped
  privileges; actual scoped TCP/grant evidence is recorded above.
  Seven table-level reader grants cannot certify absence of hidden tables/triggers;
  owner/DBA must reverify full metadata inventory under separately approved read-only
  provisioning review authority. Do not broaden the reader to hide this limitation.
- Strict policy proposal: only after exact disposable identity and named
  set_session_sql_mode approval, one fixed SET SESSION for STRICT_TRANS_TABLES,
  NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION;
  verify full mode token set afterward and before subsequent queries. No global
  mode change, arbitrary SET/options/init command or protected-session change.
  Existing global mode remains nonstrict and unchanged.
- Proposed ordered operations: protected-source consistent read-only transaction
  backup of exact seven tables to private outside-Git JSON archive and independent
  same-snapshot manifest/checksums; create only two exact utf8mb4_unicode_ci DBs;
  restore validated one-table DDL/prepared inserts/actual counters to empty restore
  target; verify manifest; run explicit six-plus-nine migration Feature rehearsal
  on empty rehearsal target including two own-role-table recovery drops; verify
  restored data and protected baseline. After success only, optional exact two
  DROP DATABASE statements if explicitly approved. Retain all failure state/evidence.
- Exact SQL, commands, paths, process-only inputs, digest codec, future narrow driver
  source scope and stop/recovery conditions are in ENGINEERING_STATE.md's current
  Stage 15B section. The source-only continuation implements the bounded driver
  and independent pure tests; no actual operation is executed. Native access needs
  scoped provisioning/verification and later target-operation approval.
- Validation: coordinator final pure suite PASS, 176 tests / 1,994 assertions;
  QA and independent Security obtained matching counts. Fourteen PHP lints and
  dedicated XML/XSD PASS; final backend/security source/procedure reviews PASS
  with privilege/approval limitations. NO CREATE/DROP DATABASE, SET, backup/restore,
  transaction control, Feature or migration execution. No disposable runtime PASS.
  Final protected snapshots and global mode unchanged; proposed targets still absent.
- Source continuation: new tests/Support/Stage15RehearsalCommand.php and
  tests/Unit/Stage15RehearsalCommandTest.php, extended Guard/GuardTest, explicit
  third pure class in phpunit.stage15.xml and updated state/roadmap. Prior five
  preparation files preserved. No application, migrations, dependencies, .env,
  agent/global configuration or runtime changes; no staging/commit/push.
- Driver safeguards: exact scoped account/grant/role validation, fixed selected
  disposable strict sessions, canonical seven-table DDL renderer, independent
  archive/manifest/checksum/typed-row/counter/ledger checks, prepared inserts,
  private Windows ACL/reparse audit and exclusive evidence files. Partial failures
  retain targets/evidence. Cleanup needs actual reviewed PASS records and own-run
  creation receipts; no automatic drops or administrator fallback. Native ACL,
  archive ACL and actual disposable MariaDB operations remain untested. Credential
  vault ACL/DPAPI, scoped account matching/grant formatting and source reads now PASS.
- Source continuation validation: coordinator, QA and Security independently PASS **328 pure
  tests / 2,764 assertions** (new driver: 116 / 635). Sixteen PHP syntax checks,
  dedicated XML/XSD and whitespace checks PASS. Independent source/provisioning
  review and in-memory action/failure tests do not establish native DB/ACL/restore
  acceptance. No SQL connection or native database/filesystem driver operation
  was performed in this continuation; no account or test database was provisioned.
- Final source preservation: 426/431 starting files byte-identical; only five
  approved existing source/document/config files changed and two new driver/test
  files added, no missing files. Accepted Feature file unchanged from the start.
  Final Security source/provisioning review PASS with native-runtime limitations;
  all specialists completed. main/HEAD/origin-main remains b8b3942, six tracked
  modifications plus two new files, staged-empty, no commit/push or server/process.
- Exact next task: scoped provisioning/verification is complete. Obtain separate
  exact-target approval before backup/create/restore/strict sessions/rehearsal or
  cleanup. Do not rerun account SQL, migrate samassmarketdb, publish changes or
  begin Stage 15C. Account removal/revocation also needs separate approval.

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

Stage15B controlled disposable rehearsal PASS; both targets cleaned up, private backup/evidence retained and protected database unchanged. Review a separate Stage15C proposal for the exact nine pending migrations on samassmarketdb, appropriately scoped credentials/privileges, fresh verified backup, strict-session policy and partial-DDL/ledger recovery plan. Existing test writer cannot access the protected database; no administrator fallback. No Stage15C execution, new grants/accounts, account removal, Stage16, auth/payment/business enablement or publication is authorized. Do not replay consumed Stage15B operations, invent offre, merge identities/owners or rerun seeders. Update both permanent records after the next authorized task.
