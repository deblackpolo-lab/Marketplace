# Seller area references and implementation

## Final product-management UI refinement —2026-11-28

Owner approved Edit Draft EN/FR;all6 comparison captures remain byte-identical.
The remaining native list/detail surfaces reuse products-orders.png,Inter,navy
sidebar,green product actions,cards and responsive spacing. List metrics/filters
without data or behavior are hidden;private thumbnail/upload actions,stock preview
and original audit rows are clearer. Existing detail anchors form keyboard panels.
No overall Dashboard redesign,primary-image feature or backend/security change.
French account placeholders use the existing Vendeur translation;real names stay.

334 Chrome presentation checks/30 management captures and187 source tests pass;
zero database operations,credentials,logins,servers,subagents or publication.
Evidence:storage/app/private/product-management-ui-20261128/. Full paths,16 UI
files and data limits:docs/SELLER_DRAFT_PRODUCTS.md. Fictional actual-Blade previews
are visual evidence,not new native acceptance. Owner visual approval is received
within the isolated milestone;Git checkpoint authorization is the next gate.

## Focused draft form refinement — 2026-11-28

Owner accepted the six native captures' responsive layout and requested bounded
form polish using the existing products-orders.png reference and Seller components.
Edit/Create now show Draft status,three information sections,clear bilingual copy
and save/back actions,with unavailable search hidden only on draft forms. Links
target images and inventory on the existing product detail route. Inter,navy shell,
green product actions,cards and responsive columns are preserved; no Dashboard or
unrelated page redesign. Gold Draft tint and existing Seller type/control sizes
are intentional contextual variations from the homepage-only DESIGN map.

120 Chrome presentation checks/11 screenshots and187 database-disabled tests pass.
New captures: storage/app/private/draft-ui-polish-20261128/screenshots/; full inventory
and limits: docs/SELLER_DRAFT_PRODUCTS.md. They use real current Blade with labelled
fictional data and locally fulfilled browser GETs,not a new authenticated/native
campaign. No assets generated or replaced,no database operation,credentials,server
launch,backend/security change,subagents,commit or push. Owner visual review is next.

## Direction contract — 2026-11-27

THESIS: Extend the existing seller workspace with the seven supplied references; preserve the approved Dashboard, Products, Orders and product detail content. These are Operate screens: clarity, useful density and consistent controls carry the premium finish.

OWN-WORLD: Existing Inter, navy sidebar, blue actions, cool-white surfaces, four pastel metric tones, 12–16px cards, compact tables and restrained gold focus. No alternate design system.

STORY: Review sales, campaigns, feedback, storefront presentation, reports, payouts and settings. The local preview is fictional and read-only; genuine pages must never use its records or invented business rules.

FIRST VIEWPORT: Follow each reference’s metric row and multi-column panel structure, then responsive stacked cards and internally scrollable tables. Keep all ten navigation targets and add a semantic logo/header collapse toggle.

FORM: Owner-pinned seven-page extension; seed: none (precisely specified scope). References are guidance and are not flat images to embed. Use actual HTML controls, tables and data-driven chart geometry. Existing assets first; no cropped reference pixels.

SAFETY: No database writes, auth/authorization/inventory/payment changes, .env changes, subagents, framework additions, commits or publication. Financial actions, store saves, reviews/replies and security settings remain unavailable. Sample bank methods are not verified accounts; payout policy and 2FA must not be invented.

| Page | Visual authority | Implementation |
| --- | --- | --- |
| Dashboard | reference-pages/seller/dashboard.png | Existing content preserved |
| Products / Orders | reference-pages/seller/products-orders.png | Existing separate pages/detail preserved |
| Sales & Earnings | reference-pages/seller/sales-earnings.png | Implemented: four metrics, keyboard chart tabs, category distribution, transactions and status summary |
| Promotions & Coupons | reference-pages/seller/promotions-coupons.png | Implemented: coupon/campaign tabs, searchable/filterable tables, templates, performance and campaign summary |
| Reviews & Ratings | reference-pages/seller/reviews-ratings.png | Implemented: rating distribution, sentiment, trend and review table with rating/status filters |
| My Store | reference-pages/seller/my-store.png | Implemented: cover/identity, summaries, contact/hours/policy, performance, gallery and mini-store |
| Reports & Analytics | reference-pages/seller/reports-analytics.png | Implemented: five summaries, charts, category/source breakdown, products/inventory, regional table and reports |
| Withdrawals / Payouts | reference-pages/seller/withdrawals-payouts.png | Implemented: balances, disabled request/method, illustrative schedule/history and unconfigured policy |
| Settings | reference-pages/seller/settings.png | Implemented: section navigation, profile/cover, notifications, language/currency, payout, security and account preferences |

All nine reference images remain unchanged. Existing storefront/shopping artwork and product photographs are reused; no new image was required. Charts use SVG geometry from explicit fictional series. The regional table avoids inventing a map asset. Native pages retain unknown/unconfigured values; only the CLI-only preview may inject fiction. Payout rules await business approval; the demo bank is unlinked/unverified and no real 2FA state is asserted.

## Verified implementation and review limits

2026-11-27 UTC, canonical Marketplace, main HEAD d01559253c6fc4eca9799e8b5b69073d030491ea. Direct Codex; ZERO subagents. Installed Impeccable, ECC Design System and ECC Browser QA instructions read/used. Seven pages extend the existing Inter/navy/blue design; owner visual approval remains pending. No pixel-identical claim or flattened reference images.

- The logo/header is a semantic sidebar toggle: 264px expanded / 76px settled icon rail, keyboard activation and persisted desktop state; mobile drawer closure returns focus to the menu. Ten destinations, active state, language links and native CSRF logout are retained.
- Shared Blade components render both isolated fiction and honest native unavailable states. CLI + explicit renderer constant + injected demo model are all required for fiction. HTTP query attempts cannot enable it. No controller loads fixture models.
- Working preview interactions: chart/campaign tabs, search, rating/status filters, sort/pagination and section links. Creation, saves, uploads, replies, exports, withdrawals and security changes remain disabled. These are presentation demonstrations, not authenticated or operational acceptance.
- 90 PHP8.4 source-only tests / 2248 assertions pass with database/network connectors disabled before autoload; 20 zero-connection shared-shell renders, 52 deterministic fixtures, 18 pure guards and 123 HTTP guard assertions pass. Local production-mode denial is a simulation, not production certification.
- 60 Chrome checks: all ten pages, EN/FR, 1536/768/375px. Twenty actual bilingual sidebar navigations and 19 focused interaction groups pass; no observed page overflow, missing images, raw translation keys or console warnings/errors. Tables scroll internally. No full WCAG/screen-reader, other-browser, live-authentication or native database acceptance is claimed.
- Original Dashboard/Products/Orders EN/FR content fragments are byte-identical; product-detail source and base dashboard styles/scripts are unchanged. All 30 customer/Admin fixture HTML files are byte-identical. No database connection, credentials, migration, record/permission write, .env or backend behavior change in this batch.

Private evidence: storage/app/private/seller-references-20261127/. Use browser-matrix.json, interactions.json, source-tests-final.xml, shell-render-results.json, http-guard-results.json, source-audit.json and screenshot-manifest.json. The first desktop-collapse interaction records the pre-transition 264px observation; the separate settled check verifies 76px. Initial diagnostic images are excluded from the final screenshot manifest. Background screenshot-tool timeouts were handled by the existing native capture API; safeguards/timeouts were not weakened.

## Local review

http://127.0.0.1:8053/seller-sales-en.html (no login; clearly labelled SAMPLE DATA).
Use sidebar or seller-{sales,promotions,reviews,store,reports,payouts,settings}-{en,fr}.html.
Owned loopback PHP preview PID23584 was freshly verified and returned200 after guard checks. Ownership record: storage/app/private/seller-references-20261127/server-running.json. Leave available for the owner's review; stop only a freshly verified matching process when requested. Existing user servers, public read-only8052 and MariaDB remain untouched. Build/guards/shutdown: tools/dashboard-preview/README.md.

## Exact changed files (35)

17 existing files updated:

- public/assets/css/seller-pages.css
- public/assets/js/seller-pages.js
- public/assets/generated/ASSET_INVENTORY.md
- resources/views/seller/stage19/index.blade.php
- resources/views/seller/stage19/layout.blade.php
- resources/views/seller/stage19/partials/page.blade.php
- resources/views/seller/stage19/partials/sidebar.blade.php
- tests/Feature/Stage19ProductReadBoundaryTest.php
- tools/dashboard-preview/README.md
- tools/dashboard-preview/render.cjs
- tools/dashboard-preview/seller-content.cjs
- tools/dashboard-preview/seller-pages.php
- tools/dashboard-preview/verify.cjs
- docs/ENGINEERING_STATE.md
- docs/PRODUCTION_ROADMAP.md
- docs/CHATGPT_PROJECT_HANDOFF.md
- design/approved-pages-review.md

18 files added:

- design/seller-reference-notes.md
- public/assets/css/seller-reference.css
- public/assets/js/seller-reference.js
- resources/lang/en/sellerreference.php
- resources/lang/fr/sellerreference.php
- resources/views/seller/stage19/reference/actions.blade.php
- resources/views/seller/stage19/reference/chart.blade.php
- resources/views/seller/stage19/reference/distribution.blade.php
- resources/views/seller/stage19/reference/metrics.blade.php
- resources/views/seller/stage19/reference/payouts.blade.php
- resources/views/seller/stage19/reference/promotions.blade.php
- resources/views/seller/stage19/reference/reports.blade.php
- resources/views/seller/stage19/reference/reviews.blade.php
- resources/views/seller/stage19/reference/sales.blade.php
- resources/views/seller/stage19/reference/settings.blade.php
- resources/views/seller/stage19/reference/store.blade.php
- resources/views/seller/stage19/reference/table.blade.php
- tools/dashboard-preview/seller-reference-data.cjs

Entry206 pending paths / 694 Git-visible files and111 original global runtime files preserved. Final224 expanded pending paths / 712 Git-visible files, nothing staged; .env, Git index, old source assets and historical STOP evidence unchanged. No commit, push or deployment. Seven supplied images were pre-existing owner work, not generated by this batch.

Exact next task: owner visual review of the seven pages and logo toggle, followed only by authorized presentation feedback. Genuine seller orders, coupons, reviews, financial analytics, payouts and settings persistence remain unintegrated/security-disabled. Do not begin Admin work or a backend/database milestone without separate scope authorization.
