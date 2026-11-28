# Approved page implementation contract

Owner brief 0d70d27d, 2026-11-26 UTC; all eleven supplied page references under
design/reference-pages are fixed. Homepage reference and appearance stay intact.
Product-detail reference was not found; its shared shell and honest single-photo
gallery may be improved, but exact reference fidelity is not claimed.

## Direction contract

THESIS: extend the approved Samass Market storefront and dashboard compositions
directly. Customer discovery is browse-led; account/dashboard surfaces are Operate.
OWN-WORLD: existing Inter, royal/deep blue, white and restrained gold. Dashboard
reference green data accents remain accents; they never assert unavailable status.
STORY: browse existing catalogue/categories/shops; use existing authorized account
and seller capabilities; see explicit unavailable states for unapproved operations.
FIRST VIEWPORT: shared homepage header/footer; category pages use a wide image
banner, category sidebar, compact five-column catalogue and existing pagination.
Shops use banner/search/chips/four real cards. Account uses split blue artwork/form;
dashboards use dark sidebar, white header and the supplied cards/table hierarchy.
MOTION: quiet native hover/focus and reduced-motion support; no new entrances or
carousel. Preserve the homepage's approved interaction unchanged.
CONSTRAINTS: no database/backend/auth/security writes; no false reviews, verified
badges, sales figures, delivery/payment promises or completed orders. Missing
capabilities get honest disabled/empty layouts. Reuse real99/22/4 data and routes.
Seed: none (pinned). No subagents, dependencies or alternative concepts.

Implementation checked 2026-11-26 UTC; owner visual review is next. See
approved-pages-review.md for token extension,reference/capture mapping,capability
and test limits. Exact76-file manifest: approved-pages-files.md. Four decorative
assets inventoried; existing homepage tokens and .impeccable files unchanged.

## Route and evidence boundaries

Existing public catalogue/category/shop/search and protected auth/seller/admin
controllers keep their business logic/middleware. New public presentation-only
states may reuse the already-audited homepage GET action and its existing public
data; no legacy cart/checkout operation is enabled. Protected layouts remain behind
their original gates. Offline empty-state browser captures must be identified as
presentation evidence, never authentication/authorization acceptance.
