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

Historical Stage 1–14 evidence belongs to the original workspace. Stages 14B/14C now supply canonical-workspace installation, console, anonymous HTTP and targeted real-browser evidence at main/f09b108b9f53f938e4801bad5276464f039567ce. Stage 14B's browser blocker is resolved by Stage 14C: the previous procedure clicked during asynchronous Bootstrap modal transitions. Correctly synchronized tests pass without application-source changes. Stage 14B and Stage 14C are PASS within their bounded local acceptance scopes, awaiting human review; this is not production readiness. The ignored local .env, vendor and generated manifests/views exist here; no customer uploads or database copy were imported. The README's initial clean-workspace warning describes the pre-bootstrap snapshot; current evidence and limits are recorded here.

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

Stage 14C resolves Stage 14B's browser blocker; both local acceptance scopes are PASS, awaiting review. No application-source repair was required. Preserve the explicit English switch links and wait for modal transitions in browser tests; do not repeat installation, key generation, schema creation or fixtures.

The smallest next task, after separate user approval, is Stage 15 read-only reconciliation of controller/model table and column usage against the seven existing local tables and the sanitized legacy dictionary, producing a reviewed migration/ownership plan. Do not import SQL, migrate, seed or change data during that first reconciliation task. Stage 15 has not begun; this handoff grants no database-write authorization.

New Codex/ChatGPT sessions: read AGENTS.md, this file and PRODUCTION_ROADMAP.md; inspect main/HEAD/status/current files; establish which workspace has actual runtime evidence; state the next bounded task and obtain any required operation-specific authorization. There is no .env or vendor in GitHub, so clone alone is not a runnable installation.

## Chronological progress log

- Stages 1–13: accepted legacy-preserving bootstrap, framework/runtime modernization, schema reconciliation, synthetic fixtures and first public GET evidence (summarized above; original report dates not reconstructed).
- 2026-10-23: Stage 14 completed, two local legacy checkpoints created; similar-media table/public popups/images repaired and tested, without authentication/payment changes.
- 2026-10-23: Stage 14A verified target private/empty and existing Git push permission. Connected GitHub app could not see it; Git's credential-backed API lookup succeeded without printing credentials. Fresh snapshot preparation and permanent documentation started.
- 2026-10-23: Stage 14B canonical bootstrap executed at main/f09b108b9f53f938e4801bad5276464f039567ce; partial browser acceptance and preservation evidence recorded below. Only the two handoff/roadmap documents changed among tracked files; no commit or push.
- 2026-10-23: Stage 14C reproduced the browser-test timing defect and completed desktop/mobile regression checks without modifying source. Stage 14B's final local acceptance status becomes PASS; Stage 15 remains unstarted and requires approval.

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
