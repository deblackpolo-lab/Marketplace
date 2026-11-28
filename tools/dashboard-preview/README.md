# Local dashboard visual fixtures

## Current Super Admin implementation (2026-11-27)

All20 Admin destinations are implemented in EN/FR using the eleven approved
references. Exact pages, safety boundaries,37-file inventory and selected screenshots:
design/admin-reference-notes.md. Dashboard body and all50 customer/seller fixture
outputs are preserved. No new image asset, dependency or backend capability.

Native pages stay on the existing guarded /admin/account?view= route; unknown and
array view values fall back to Dashboard. No fake data is imported by controllers.
Fiction requires CLI, SAMASS_ADMIN_REFERENCE_RENDERER and an injected demo model.
The renderer uses the existing database_access=false isolated profile and checks
zero native connections. Native fields remain unavailable when no authorized feed
exists; session/authentication/CSRF/authorization behavior is unchanged.

After the existing customer/seller preparation steps, prepare Admin fixtures:

    node tools/dashboard-preview/admin-content.cjs
    & 'C:\php84\php.exe' tools/dashboard-preview/admin-pages.php
    node tools/dashboard-preview/render.cjs
    node tools/dashboard-preview/verify.cjs

Current build:90 HTML fixtures (40 Admin,22 Seller/compatibility,28 Customer).
Each Admin slug is dashboard/overview/sellers/customers/products/orders/reviews/
reports/categories/promotions/banners/content/transactions/payouts/commissions/
invoices/settings/roles/audit/backup with-en.html or-fr.html.
Start review at http://127.0.0.1:8053/admin-dashboard-en.html; no login.

Sidebar, submenus, local table filters/sorting/pagination/example details and
chart/campaign tabs work. Administrative/financial/publication/security/backup
mutations remain disabled. No provider connection or backup/2FA success is claimed.
Native logout remains CSRF POST; fictional logout is disabled. All previews and
mapped assets are denied outside the guarded local process configuration.

Current evidence/owned process record: storage/app/private/admin-pages-20261127/.
PID17880 was restored after HTTP guard QA; historical PIDs below are not current.
Leave the owned loopback server available for owner review. Before stopping it,
reverify the current PID, executable, canonical command and127.0.0.1:8053 listener;
stop only that verified preview process. Do not stop user-owned servers or MariaDB.

## Current seller reference refinement (2026-11-27)

Seven supplied references now drive Sales, Promotions, Reviews, My Store,
Reports, Payouts and Settings; exact paths and status are in
design/seller-reference-notes.md. Dashboard, Products, Orders and the genuine
product detail body are preserved. The Samass Market logo/header is now a
keyboard-accessible sidebar toggle; the existing footer keeps storefront access.

seller-content.cjs preserves the three established content fragments and supplies
the seven new pages with seller-reference-data.cjs models only in this CLI pipeline.
seller-pages.php renders the actual shared Blade reference components. Fiction
requires CLI, the explicit SAMASS_SELLER_REFERENCE_RENDERER constant and an injected
demo model. HTTP query parameters cannot activate it; native views use unknown
values and unavailable states. No renderer or model is imported by controllers.

New UI interactions are local-only chart/campaign tabs, table search/status/rating
filters, sorting/pagination and section links. Save, export, reply, profile/media
mutations, withdrawals and security changes stay disabled. Fictional bank methods
are explicitly unlinked/unverified; payout policy and real2FA status are not invented.
Existing artwork is reused; no additional image generation or framework is needed.

The build commands below remain current (52 files). Current private evidence and
fresh owned-server PID: storage/app/private/seller-references-20261127/.
Historical packets stay intact. Never stop a PID from an older report without
freshly verifying its ownership. UI QA is not live authenticated acceptance.

Owner brief: 1d185d2a (2026-11-27). Four visual previews, EN/FR, with deterministic
fictional data. These files are development tooling, outside public and outside
Laravel routes/autoloading. The subsequent customer-account navigation milestone
adds genuine protected read-only account destinations; their Blade content is
also rendered here with in-memory fiction. No login, database, mail, payment,
ownership or inventory operations are performed by this preview.

Every page displays **SAMPLE DATA — VISUAL PREVIEW ONLY**. Names, emails
(example.invalid), addresses, order identifiers, amounts, stock and metrics are
fictional. Existing demonstration product photographs are reused as artwork;
PV-/DEMO-/SAMPLE- identifiers do not refer to real catalogue ownership or records.
All business buttons are disabled. Search/filter/sort/pagination and drawer
controls affect local DOM presentation only.

From canonical Marketplace PowerShell:

    & 'C:\php84\php.exe' tools/dashboard-preview/customer-pages.php
    node tools/dashboard-preview/seller-content.cjs
    & 'C:\php84\php.exe' tools/dashboard-preview/seller-pages.php
    node tools/dashboard-preview/render.cjs
    node tools/dashboard-preview/verify.cjs
    & 'C:\php84\php.exe' tools/dashboard-preview/guard-test.php

Build creates90 HTML files and manifests ONLY in ignored
storage/app/private/dashboard-samples-20261127/site/. No source reference or
existing asset is overwritten. The shared CSS/font/icon source is reused unchanged.

Start only when8053 is free; keep the working directory canonical:

    & 'C:\php84\php.exe' -S 127.0.0.1:8053 -t public tools/dashboard-preview/server.php

For longer review sessions, redirect stdout/stderr to private files or use a hidden
Start-Process with private output files. Never bind publicly. Stop only the verified
owned preview when review finishes, or Ctrl+C in its launch terminal.

Pages at http://127.0.0.1:8053/:

- customer-account-en.html / customer-account-fr.html
- seller-dashboard-en.html / seller-dashboard-fr.html
- seller-management-en.html / seller-management-fr.html
- admin-dashboard-en.html / admin-dashboard-fr.html

Seller navigation milestone30b5bd0f adds ten separate destinations, each in EN/FR:
seller-{dashboard,products,orders,sales,promotions,reviews,store,reports,payouts,settings}
with-en.html/-fr.html. seller-management remains an alias of Products for old links.
The sidebar and shell are rendered from the actual seller Blade components, with
fictional content injected only by the CLI-only seller-pages.php renderer. Its
existing isolated profile has database_access=false and verifies zero connections.
No fake values or fixture modules are loaded by authenticated application pages.
The native pages use the existing guarded seller.products.index route with a
whitelisted ?view= value; no controller, policy, route or service is expanded.
Its SimplePaginator exposes a current-page count, never a fabricated total.

Seller desktop collapse retains a76px icon-only rail with labels/tooltips; mobile
uses an inert closed drawer, backdrop, focus containment and Escape. Report
shortcuts open the two Reports sections. Only local product/order DOM search,
filters, sorting and pagination work in samples; all business actions and fixture
logout remain disabled. Native logout preserves its existing CSRF POST form.
Real orders, revenue, coupons, review feeds, analytics and settlements remain
unintegrated. Real My Store links the existing separately guarded profile only
outside the restricted product-read runtime; that runtime keeps it unavailable.
Language links preserve the selected page. Admin components are untouched.

Customer sidebar destinations use customer-orders, customer-wishlist,
customer-addresses, customer-details, customer-password, customer-notifications
and customer-support with -en.html / -fr.html. Four separate fictional order
details and explicit empty order/address variants are included for QA.
The existing dashboard body is preserved; its sidebar now navigates these pages.

customer-pages.php is CLI-only. It boots the existing isolated development profile
with database_access=false, a synthetic key/password and private temporary runtime.
It renders actual account Blade views without dotenv/native connections, verifies
each sidebar and exports content fragments. It never serves authenticated pages
or impersonates an actual session. Native account routes retain their foundation,
client guard, session, active-account and self-view policy checks; the existing
Stage19 product-read runtime still refuses these additional routes.

Customer routing refinement c31a20ad: Home/logo, catalogue, shops, contact and the
unavailable-cart page link ONLY to the verified READ ONLY preview on127.0.0.1:8052,
using explicit /en or /fr prefixes so a previous language session cannot redirect
English links to French. Account navigation stays on8053. Deals/About/settings,
password recovery, logout, newsletter and unavailable business actions stay
disabled in fixtures. Red3/2 badges are labelled sample counts, not routing errors.

Before using the8052 destinations, verify its existing PHP router process and run:

    & 'C:\php84\php.exe' storage/app/private/approved-pages-20261126/preview-router.php --preflight

Its existing profile must report King/MariaDB10.4.32, actual READ ONLY connection,
private sessions/lottery0 and unchanged disabled feature flags. Never substitute
the user-owned8000/8051 servers or ordinary artisan serve. No public/production
host is permitted. If8052 is unavailable, verify its existing approved mechanism
before restoring those links; do not bypass its guards.

Static header search remains disabled with an explanation and catalogue link.
The genuine8052 header keeps its existing CSRF POST search, verified read-only in
EN/FR; no search backend was added. In actual Blade pages, existing routes remain.
Profile/address/wishlist/notification
mutations and in-account password changes remain unavailable. Existing secure
recovery, contact and logout handlers, CSRF/session protections and feature gates
are preserved; no actual login/reset/logout/message or real-data mutation ran.
Cards use natural height,48px desktop/32px mobile bottom spacing and aligned
full-width footer content. Disabled controls retain their attributes and use a
normal cursor, clear unavailable styling and explanatory text.

The fixture router runs only under PHP cli-server, requires loopback peer,
literal127.0.0.1:8053 Host/port, local .env APP_ENV and local/unset process APP_ENV.
It rejects cached Laravel config, forwarded identity headers and production/FPM.
Only GET/HEAD and the exact pages/asset map are served; no arbitrary private files,
application routes or PHP execution. CSP rejects forms, connections, frames,
inline scripts/styles and outside resources. The HTTP server loads no
Laravel/bootstrap/vendor/DB code. Guard tests and local production-mode denial
evidence must pass; this is not a real production deployment test.

References, measured screenshot evidence, exact changed files and test limits are
recorded in design/approved-pages-review.md and the current engineering handoff.
This presentation is not authenticated acceptance or approval to enable features.
No new artwork or framework/dependency was added. Owner visual approval is next.
