# Samass Market engineering state

Last Updated: 2026-10-23 (UTC)

## Project, source of truth, and business model

Samass Market is an existing general multi-vendor e-commerce marketplace, modernized from Laravel 7. Preserve useful features and existing data. It is not a pharmacy-specific application; legacy artwork is not a business-model decision.

Canonical repository: https://github.com/deblackpolo-lab/Marketplace (private). Clean workspace: sibling folder Marketplace under the developer's Documents directory. Primary branch: main. Stage 14A starts fresh history; legacy hashes below are provenance references only, never ancestors to push. Use git status, git log, and git rev-parse HEAD for the current exact revision.

Publication status: Stage 14A source publication VERIFIED on 2026-10-23. Initial clean source commit ac1405a319bebb175cde6003d187ebea7ed591ab was pushed normally to private origin/main (exit 0). Git remote SHA and authenticated GitHub API content checks matched AGENTS.md, this handoff, the roadmap and README. A documentation-only follow-up records this evidence; use git rev-parse HEAD / origin/main for the latest exact documentation commit.

## Stack and local requirements

- Windows; standalone PHP 8.4.27 at C:\php84\php.exe, x64 NTS; Composer 2.10.3. Keep XAMPP unchanged. No Docker, Podman, WSL, or VMs.
- Laravel/framework locked at 13.38.0; 120 locked packages including development packages. Blade, Query Builder, Bootstrap, jQuery, Toastr, Lightbox, English/French localization.
- Local XAMPP MariaDB 10.4.32 at 127.0.0.1:3306; approved database samassmarketdb. No account names, passwords, keys, or connection URLs are stored here.
- Main packages: DomPDF 3.1.2, localization 2.4.2, PayPal 3.2.0, Stripe PHP 17.6.0, PHPUnit 12.5.40. Frontend build declarations still use Laravel Mix 5/Webpack; frontend modernization is pending.
- PHP extensions: verify installed/locked requirements with Composer; include pdo_mysql for local MariaDB plus the required XML, OpenSSL, curl, fileinfo, mbstring, gd, intl and zip capabilities. Never bypass platform checks.

## Latest verified milestone and evidence boundaries

Stage 14 completed and reported before this migration task, despite the Stage 14A prompt's older Stage 13 summary. Actual newer source includes its six-file storefront repair plus new similaire migration and local SVG/JavaScript assets. Do not repeat Stage 14 repairs as if unfinished.

Runtime evidence below belongs to the original local workspace, not this clean workspace. This workspace intentionally has no .env, vendor, runtime caches, customer uploads, or database copy. Only static validation is authorized for Stage 14A. Do not claim clean-workspace runtime success until separately tested.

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

Original local checkpoints: bce145d2e3195b638b7f10f16e1d1987a5ce43ea (six dependency/bootstrap files) and e5406b5f6eb1291ab35fa9021e2eb93af939bc7a (five migrations and seeder). Stage 14 repairs were uncommitted in the original folder and are included here. The original repository/history is preserved locally and must never be pushed to this canonical repository.

## Database and synthetic records (original local database)

Seven tables exist: information (1 row), categorie (3), client (0), produit (3), seller (0), similaire (0), migrations (6). Six approved business migrations create signed INT auto-increment identifiers; references use compatible signed INTs. Price uses DECIMAL(18,2). Product descriptions use TEXT; dateent uses DATE. Relationships have indexes, with foreign keys deferred until the full legacy schema/deletion rules are reconciled.

Fixtures: Canvas Bag / Cabas en toile; Notebook / Livre de notes; Wireless Speaker / Sonorisateur sans fil. Prices 15000.00, 2500.00 and 30000.00 in the application's unresolved FCFA display convention. Category IDs and product IDs are 1, 2, 3. Publication/availability: Publié, Oui, Vente; date 2026-10-23; statent Nouveau. No login accounts, orders, payment records, vendor accounts or fabricated sales counters were created. Product owners and image fields remain NULL.

LocalStorefrontSeeder is explicit and unregistered, in database/seeds (existing Composer classmap). It refuses unsafe destinations or nonempty fixture tables, verifies local samassmarketdb/InnoDB, and uses atomic inserts with fixed identifiers. It must not be rerun on this existing database. Its fully qualified CLI class name is \LocalStorefrontSeeder.

Migration order: information, categorie, client, produit, seller, similaire. Never run all scaffold migrations indiscriminately; only approved explicit paths. Do not import the legacy SQL dump. No database operation is authorized by this document alone.

The dump omitted client.photo; produit.fou_id/client_id/dispo/dateent/statent; similaire.typefichier; transaction.tx_reference/tel/message/updated_at. The first seven fields relevant to migrated tables are now present. The transaction fields and missing offre table still require reconciliation. profil and profile remain different fields. fou_id and client_id are not interchangeable. seller is a sales-counter table, not the vendor-account model; legacy vendors use client.profil=Vendeur.

## Working public functionality (original workspace only)

Anonymous GET checks passed for / and /fr, /boutique and /fr/boutique, /articles-par-categorie2/{1,2,3} and French equivalents, /produits/{1,2,3} and French equivalents. English /en redirects to /. Session-based language switching was exercised in the browser.

/Produits/{1,2,3} and /fr/Produits/{1,2,3} return translated produ and an empty similaires array. Non-numeric, zero and missing product IDs return 404. Existing admin response fields were preserved. Popup strings are escaped, URLs use Laravel's locale-aware named routes, and empty/broken images use the local neutral SVG. Phone icons use asset(). Optional lightbox initialization is guarded when its CDN is unavailable. Browser tests used a loopback proxy that blocked external resources; real galleries/CDN availability were not tested.

PHP source and compiled Blade syntax, inline JavaScript syntax, image fallback/path/escaping checks, and repair whitespace checks passed. Fixture hashes and existing business schema hashes were unchanged after browsing. Both test servers were stopped. Old generated-cache whitespace was a separate legacy artifact, excluded from this snapshot.

## Security blockers and untested functionality

This is NOT production-ready. Never enable live payments or public account operations on the basis of storefront checks.

- Password reset does not prove ownership; MD5 password storage and custom sessions remain. Legacy seller editing resets credentials; secure invitations and password hashing are required. Login throttling/session rotation need review.
- Route-level authentication/authorization and ownership checks are incomplete, including mutations and customer order/invoice access. CSRF is not authorization. Public product data lacks complete publication/access filtering.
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

After Stage 14A publication is verified: authorize a controlled bootstrap of this NEW workspace only. Install exact locked dependencies under PHP 8.4 with plugins/scripts disabled, create a private .env with a fresh key, regenerate only approved package/service manifests, and verify console/guest routes against the existing approved local database using read-only checks. Do not import, migrate or seed the already initialized database. Never copy the old .env/key automatically. Only then begin Stage 15 schema reconciliation as a separate approved task.

New Codex/ChatGPT sessions: read AGENTS.md, this file and PRODUCTION_ROADMAP.md; inspect main/HEAD/status/current files; establish which workspace has actual runtime evidence; state the next bounded task and obtain any required operation-specific authorization. There is no .env or vendor in GitHub, so clone alone is not a runnable installation.

## Chronological progress log

- Stages 1–13: accepted legacy-preserving bootstrap, framework/runtime modernization, schema reconciliation, synthetic fixtures and first public GET evidence (summarized above; original report dates not reconstructed).
- 2026-10-23: Stage 14 completed, two local legacy checkpoints created; similar-media table/public popups/images repaired and tested, without authentication/payment changes.
- 2026-10-23: Stage 14A verified target private/empty and existing Git push permission. Connected GitHub app could not see it; Git's credential-backed API lookup succeeded without printing credentials. Fresh snapshot preparation and permanent documentation started.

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
