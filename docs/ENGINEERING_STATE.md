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
starts from that clean main baseline. Its source/test/documentation changes are
uncommitted; the current user expressly prohibits commit/push without new approval.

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

Stage 15A source/test preparation and local read-only metadata verification are
complete within the limits below. Exact next task: review its 17-file change set,
then approve Stage 15B's named disposable MariaDB target, strict-session setup and
backup/restore/rehearsal operations. A proposed name is
samass_stage15_test_stage15b on 127.0.0.1:3306; it has NOT been created or inspected.
No current samassmarketdb write or migration is included. Its preserved baseline
must remain outside disposable testing. Current server defaults are non-strict;
creating another database alone will not satisfy the harness's strict-mode gate.
Resolve the approved isolated session/server setup before any future execution.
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

### Exact next task: Stage 15B approval proposal (not begun)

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
