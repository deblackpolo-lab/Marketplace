# Stage17 authorization and record-ownership matrix

Source and native review:2026-10-25 UTC, canonical
`C:\Users\Nana Kwadwo\Documents\Marketplace`, branch `main`, published Stage16C
baseline `e7374c5a0749ed2e8583332f4bfce16ea009ddf6`. This matrix describes the
current Stage17 source foundation, published as d19680e. Native acceptance below
supersedes its historical source-only execution limits. This is not production
readiness. Publication follows actual complete independent acceptance and exact-file
Git review; inspect the containing revision rather than inventing a future hash.

The owner request `eec809d1-da74-49d1-9c23-64f57b345fa2` authorizes this bounded
authorization milestone. The coordinator owns shared configuration and permanent
State/Roadmap/Handoff records; Documentation owns only this new matrix during its
assigned edit window. No credentials, private records, backup content or proofs
belong here. Historical Stage15/16 evidence remains in the permanent records.

## Stage18A source addendum (2026-10-25 UTC)

The Stage17 native milestone below is published as98656c2 and remains historical
evidence. Stage18A adds exactly eight source-reviewed seller actions to the121
Stage17 application declarations:129 app +3 denied package =132 actual routes.
Their exact action/method/effective middleware contracts and authority/state table
are in [Stage18 seller foundation](STAGE18_SELLER_FOUNDATION.md). The old124-route
counts and denied-seller-route observations below describe the Stage17 cutoff;
they do not certify the new eight actions over real SQL/HTTP/browser sessions.

Seller application/status requires the existing verified-active Client; private
profile also requires explicit activation and coherent approved owned application.
Admin review requires an enabled Administrator explicitly in the trusted reviewer
list and the native review Gate. No Stage17 business-management Gate is enabled.
New config defaults are onboarding=false/activation=false/reviewers=[]. Default-off,
effective exclusion, foreign-owner, spoofed audit, CSRF/guard and state-transition
contracts pass source/mock tests. New native acceptance requires separate Stage18B
approval; no current database connection/write or persistent seller enablement ran.

## Historical isolated Stage17 native acceptance PASS

Owner native request `f164b515-7d29-46b1-acd7-1d6bf3b46885` authorized the existing
auth-test target and fictional transaction fixtures. The121 declarations/124 actual
routes and policy/Gate rules below are unchanged from d19680e. Native **1/271 PASS**
exercised114 ordinary Kernel requests against real MariaDB records: positive own
profile/list/order reads for A/B, foreign/query/malformed denial, both parent/owner
line constraints and scoped totals, separate guards/admin self-status, suspended
denial, session/CSRF checks and blocked admin/seller/product/upload/financial/
permission/package-diagnostic entry points. Not every route was submitted over HTTP;
the complete source route-event contract remains separate coverage.

Browser **25/25 PASS** adds fresh en/fr desktop/mobile catalogue, published popup/
detail/unpublished404, normal locale switches and actual customer/admin/guest/
suspended/form419 interactions. All137 application responses used one verified PDO
per request,13 explicit fictional fixture rows and verified rollback to all17-table
record hashes before response delivery. No committed browser fixtures or identity
injection. ZeroJS errors/external requests; owned processes/listener stopped.

Security/QA independently accepted actual evidence and final complete protected
database preservation. Test rows/schema/ledger unchanged, ONLY seven predeclared
counter advances retained (State lists exact values). Original runtime and all246
UI files unchanged. Source127/1,389 and safe earlier924/8,093+175/2,043+144/1,277
PASS. No pixel/accessibility or restore execution claim. Failed pre-fixture profile
attempts and exact-byte source/diagnostic evidence remain privately preserved.

Stage17 is PASS in this approved isolated local scope. Ordinary flags remain OFF;
persistent dev_v2 grants/integration are separately excluded. All unresolved business
operations below stay denied. Exact next candidate is separately approved Stage18
seller eligibility/approval, capability/ownership decisions and onboarding planning;
no Stage18 implementation or seller activation is authorized here.

## Inventory and enforcement

Independent static enumeration of actual `Route::get`/`Route::post` declarations:

| Source | Declarations | Current classification |
| --- | ---: | --- |
| [routes/web.php](../routes/web.php) | 96 | Nine reviewed public actions;87 legacy declarations denied. |
| [routes/auth.php](../routes/auth.php) | 24 | Seven public form GETs; native proof/session branches; account and three scoped record reads. |
| [routes/api.php](../routes/api.php) | 1 | Legacy API identity closure denied. |
| Total | 121 | Nine public legacy declarations,24 auth/owned-record declarations,88 denied declarations. |

These are source declarations, not an Artisan/runtime route-list count. GET also
supports HEAD; write methods are POST only. Web/auth paths below are relative to
the existing localization group: English canonical paths omit `/en`; French uses
`/fr`; existing locale middleware can redirect. The API provider adds `/api`, so
its one declared `/user` becomes `/api/user`. Locale variants and implicit HEAD
do not add source declarations. No new download/private-file route is declared.

The normal-Kernel source/mock audit additionally discovers three registered
package routes from installed Spatie Laravel Ignition, for124 actual routes:

| Verb | Effective path | Package action | Authority |
| --- | --- | --- | --- |
| GET/HEAD | `/_ignition/health-check` | `Spatie\LaravelIgnition\Http\Controllers\HealthCheckController` | DENY |
| POST | `/_ignition/execute-solution` | `Spatie\LaravelIgnition\Http\Controllers\ExecuteSolutionController` | DENY |
| POST | `/_ignition/update-config` | `Spatie\LaravelIgnition\Http\Controllers\UpdateConfigController` | DENY |

These are not excluded merely because they come from a package. No diagnostic
solution or configuration handler is executed. No package/vendor file is edited.

[EnforceMarketplaceRouteBoundary](../app/Http/Middleware/EnforceMarketplaceRouteBoundary.php)
is common route middleware in both web and API groups in
[Kernel](../app/Http/Kernel.php), prioritized before foundation/authentication and
binding processing. It is not a pre-routing global HTTP firewall. It accepts only
the exact controller-action/method pairs from the nine public-action allowlist or
its explicit20 auth/record-action allowlist. Unknown actions, closures, methods or
new routes default deny403. Existing
[DenyLegacyBusinessAccess](../app/Http/Middleware/DenyLegacyBusinessAccess.php)
still fences the legacy group. A future route cannot inherit authority merely
from its location, a session, a route name or a matching numeric identifier.

[RouteServiceProvider](../app/Providers/RouteServiceProvider.php) also installs a
native `RouteMatched` listener invoking the same boundary before any matched
route's middleware/controller, including package and cached routes outside those
groups. Thus every actual matched action is checked. Effective middleware is
resolved with Laravel's `Router::gatherRouteMiddleware`, including aliases,
groups and `withoutMiddleware` exclusions. A known action re-registered without
its required session/CSRF/foundation/guard/status/signature/named-throttle
protections denies too. An explicit middleware-disable flag also denies.

The matched-event check denies unapproved matched actions403 before route CSRF.
Approved POSTs still require retained CSRF and can reject419; permission to reach
that check is not permission to bypass it. Denied means the sensitive handler
cannot execute, not that every unmatched URL has one unconditional status.
Unknown URLs may be routing404; unsupported methods may be405. Static files and
web-server configuration are outside this application-route inventory.

## Authority codes used in every route row

| Code | Who and what may execute | Additional constraints |
| --- | --- | --- |
| PUBLIC | Anonymous, client or administrator may use the reviewed public read/search. | Only declared method; POST search/filter retains web CSRF. No private-record or management authority. |
| FORM | Public authentication form rendering only. | `/login_client/{id}` does not select/authenticate that client. Reset form rendering does not validate or consume a proof. |
| CLIENT-LOGIN | Native client credential verification; no pre-existing client session required. | Explicit foundation enablement, CSRF, named limiter, modern Hash, eligible pending or verified-active status; no seller elevation. |
| ADMIN-LOGIN | Native administrator credential verification only. | Explicit foundation, CSRF/limiter, separate admin guard and enabled administrator; no business capability follows. |
| REGISTER | Public creation of an ordinary pending customer through native validated registration. | Explicit foundation, CSRF/limiter, fixed customer fields, modern Hash; no seller/admin role input. |
| RECOVERY | Native client recovery request with generic response. | Explicit foundation, CSRF/limiter, eligible client; no public administrator broker or delivered proof disclosure. |
| RESET | Native client password change after broker-owned proof validation. | Explicit foundation, CSRF/limiter, matching eligible identity, unexpired hashed token, serialized validation/change/consumption; no activation or login. |
| LOGOUT | Clear both guards in the current browser session. | Explicit foundation and CSRF; invalidate session/rotate token. No arbitrary-record mutation. |
| VERIFY | Authenticated eligible client verification lifecycle. | Foundation, `auth:client`, `auth.session`, `client.verification`; verification link additionally signed/expiring, throttled and ownership-bound. Active clients redirect/idempotently remain active; suspended/inconsistent clients deny. |
| CLIENT-SELF | Verified-active native client; own account/profile only. | Foundation, client guard, session/status checks and explicit `Gate::forUser(client)` ClientPolicy view; administrator is not a client substitute. |
| CLIENT-ORDERS | Verified-active native client; only own order collection/detail. | Same guard/session/status chain, OrderPolicy and server-side parent/child customer predicates; no invoice/payment/order mutation. |
| ADMIN-SELF | Enabled native administrator; own status screen only. | Foundation, admin guard, session/enabled checks and explicit `view-own-administrator-status` Gate. No business management grant. |
| DENY | No anonymous, customer, seller-labelled client or authenticated administrator authority. | Legacy business rules/capabilities remain unresolved or excluded. No controller/closure execution through these routes. |

All foundation-protected branches remain unavailable when the persistent default
flag is false; source authorization does not enable `.env` or select a database.
The ordinary application remains persistently disabled as recorded in Stage16C.
An authentication form GET is not an authorization bypass for a later POST.

## Public storefront, legacy accounts, orders and contact:21 declarations

Legacy action names below use the existing `App\Http\Controllers` namespace.

| Verb | Path | Controller action | Authority |
| --- | --- | --- | --- |
| GET/HEAD | `/reset/{id}` | `AuthentificationController@reset` | DENY |
| POST | `/resetPost/{id}` | `AuthentificationController@resetpass` | DENY |
| GET/HEAD | `/` | `AuthentificationController@accueil` | PUBLIC |
| GET/HEAD | `/accueil_admin` | `AuthentificationController@accueil_admin` | DENY |
| GET/HEAD | `/confirmation-de-compte/{id}` | `AuthentificationController@confirm` | DENY |
| POST | `/confirmation-de-compte-post` | `AuthentificationController@confirmpost` | DENY |
| POST | `/SupprimerprouPost` | `AuthentificationController@supprimer` | DENY |
| GET/HEAD | `/liste_commande` | `AuthentificationController@liste_cmde` | DENY |
| GET/HEAD | `/liste_transaction` | `AuthentificationController@liste_tran` | DENY |
| GET/HEAD | `/liste_client` | `AuthentificationController@liste_cli` | DENY |
| GET/HEAD | `/detail_commande/{id}` | `AuthentificationController@det` | DENY |
| GET/HEAD | `/Commande/{id}` | `AuthentificationController@Voirtraitement` | DENY |
| POST | `/traitcommandePost` | `PaymentController@traitecmde` | DENY |
| GET/HEAD | `/mes-publications` | `AuthentificationController@mespub` | DENY |
| GET/HEAD | `/compte` | `AuthentificationController@moncompte` | DENY |
| GET/HEAD | `/compte/tableau-de-bord` | `AuthentificationController@moncompte2` | DENY |
| GET/HEAD | `/paiement_commande_client` | `AuthentificationController@clt_paie` | DENY |
| GET/HEAD | `/facturation_commande/{id}` | `AuthentificationController@faccmde` | DENY |
| POST | `/savePost` | `AuthentificationController@somptesave` | DENY |
| GET/HEAD | `/contact-us` | `AuthentificationController@contact` | PUBLIC |
| POST | `/contactPost` | `AuthentificationController@envoi` | DENY |

## Permission management:seven declarations

| Verb | Path | Controller action | Authority |
| --- | --- | --- | --- |
| GET/HEAD | `/parametre/permission/{id}` | `PermissionController@perm` | DENY |
| POST | `/permissionPost/{id}` | `PermissionController@enre` | DENY |
| POST | `/modifpermissionPost/{id}` | `PermissionController@mod` | DENY |
| GET/HEAD | `/parametre/permissions` | `PermissionController@permis` | DENY |
| GET/HEAD | `/parametre/modifier_permission/{id}` | `PermissionController@modif` | DENY |
| GET/HEAD | `/Permission/{id}` | `PermissionController@VoirSuppressionper` | DENY |
| POST | `/Supprimerperpost` | `PermissionController@suppper` | DENY |

## Information and category management:fourteen declarations

| Verb | Path | Controller action | Authority |
| --- | --- | --- | --- |
| GET/HEAD | `/info/nouvel_info` | `InfoController@nouveau` | DENY |
| POST | `/nouvel_infoPost` | `InfoController@enregistrer` | DENY |
| GET/HEAD | `/info/liste` | `InfoController@liste` | DENY |
| GET/HEAD | `/info/modification/{id}` | `InfoController@modifier` | DENY |
| POST | `/modif_infoPost/{id}` | `InfoController@valider` | DENY |
| GET/HEAD | `/Informations/{id}` | `InfoController@VoirSuppression` | DENY |
| POST | `/SupprimerinfoPost` | `InfoController@supprimer` | DENY |
| GET/HEAD | `/categorie/nouveau_categorie` | `CategorieController@nouveau` | DENY |
| POST | `/nouveau_catPost` | `CategorieController@enregistrer` | DENY |
| GET/HEAD | `/categorie/liste` | `CategorieController@liste` | DENY |
| GET/HEAD | `/categorie/modification/{id}` | `CategorieController@modifier` | DENY |
| POST | `/modif_catPost/{id}` | `CategorieController@valider` | DENY |
| GET/HEAD | `/Categories/{id}` | `CategorieController@VoirSuppression` | DENY |
| POST | `/SupprimercatPost` | `CategorieController@supprimer` | DENY |

## Products, media, cart and public catalogue:24 declarations

| Verb | Path | Controller action | Authority |
| --- | --- | --- | --- |
| GET/HEAD | `/produits/{id}` | `ProduitController@show` | PUBLIC |
| GET/HEAD | `/produit/nouveau_produit` | `ProduitController@nouveau` | DENY |
| POST | `/nouveau_proPost` | `ProduitController@enregistrer` | DENY |
| GET/HEAD | `/produit/liste` | `ProduitController@liste` | DENY |
| GET/HEAD | `/produit/modification/{id}` | `ProduitController@modifier` | DENY |
| POST | `/modif_proPost/{id}` | `ProduitController@valider` | DENY |
| GET/HEAD | `/Produits/{id}` | `ProduitController@VoirSuppression` | PUBLIC |
| GET/HEAD | `/Photos/{id}` | `ProduitController@VoirSuppressionphoto` | DENY |
| POST | `/SupprimerproPost` | `ProduitController@supprimer` | DENY |
| POST | `/SupprimerproimgPost` | `ProduitController@supprimerphoto` | DENY |
| GET/HEAD | `/nouveau_photo/{id}` | `ProduitController@ajouterphoto` | DENY |
| POST | `/nouveau_photoPost/{id}` | `ProduitController@enregistrerphoto` | DENY |
| GET/HEAD | `/liste_photo/{id}` | `ProduitController@lphoto` | DENY |
| GET/HEAD | `/add_to_cart/{id}` | `ProduitController@add` | DENY |
| POST | `/addcartPost` | `ProduitController@ajouterpanier` | DENY |
| GET/HEAD | `/cart` | `ProduitController@listecart` | DENY |
| GET/HEAD | `/Lignecommande/{id}` | `ProduitController@VoirSupp` | DENY |
| POST | `/suppcartPost` | `ProduitController@suppcart` | DENY |
| POST | `/validercartPost` | `ProduitController@validercart` | DENY |
| GET/HEAD | `/boutique` | `ProduitController@boutique` | PUBLIC |
| POST | `/articles-par-categorie` | `ProduitController@boutique2` | PUBLIC |
| GET/HEAD | `/articles-par-boutique/{id}` | `ProduitController@bouti3` | PUBLIC |
| GET/HEAD | `/articles-par-categorie2/{id}` | `ProduitController@boutique3` | PUBLIC |
| POST | `/searchPost` | `ProduitController@search` | PUBLIC |

The case-distinct `/produits/{id}` HTML and `/Produits/{id}` public detail JSON
remain distinct routes. Public product queries require `etat_pub='Publié'`.
Single-product/detail/storefront-owner IDs are validated as positive signed INTs;
detail actions allow only `en`/`fr` dynamic columns. Public JSON selects approved
product/media fields instead of administrative rows; private photo/cart JSON
remains denied. The existing `seller.qte_vendu` read behavior is preserved.
Public category/seller search visibility is not seller activation or permission
to manage products. Publication and ownership policies beyond these read
restrictions remain later business decisions.
The home-page sales-counter query additionally restricts counter `produit_id` to
published product IDs before the unchanged template reads a product. The public
vendor catalogue requires an existing `client.profil='Vendeur'` label before its
template may display the name. Neither filter changes counters, grants seller
authority nor establishes product mutation ownership.

## Seller management:seven declarations

| Verb | Path | Controller action | Authority |
| --- | --- | --- | --- |
| GET/HEAD | `/fournisseur/nouveau` | `FournisseurController@nouveau` | DENY |
| POST | `/nouveau_fouPost` | `FournisseurController@enregistrer` | DENY |
| GET/HEAD | `/fournisseur/liste` | `FournisseurController@liste` | DENY |
| GET/HEAD | `/fournisseur/modification/{id}` | `FournisseurController@modifier` | DENY |
| POST | `/modif_fouPost/{id}` | `FournisseurController@valider` | DENY |
| GET/HEAD | `/Fou/{id}` | `FournisseurController@VoirSuppression` | DENY |
| POST | `/SupprimerfouPost` | `FournisseurController@supprimer` | DENY |

## Financial operations and diagnostics:23 declarations

| Verb | Path | Controller action | Authority |
| --- | --- | --- | --- |
| GET/HEAD | `/payment/choose_payment/{id}` | `PaymentController@choose` | DENY |
| GET/HEAD | `/payment/payment-stripe/{id}` | `PaymentController@pay` | DENY |
| POST | `/create-payment-intent` | `PaymentController@createPaymentIntent` | DENY |
| GET/HEAD | `/payment/payment-paypal/{id}` | `PaymentController@paypal` | DENY |
| POST | `/paypal/store-transaction` | `PaymentController@storeTransaction` | DENY |
| GET/HEAD | `/payment/virement-bancaire/{id}` | `PaymentController@vire` | DENY |
| POST | `/virementPost` | `PaymentController@virbanc` | DENY |
| GET/HEAD | `/payment/payment-zelle/{id}` | `PaymentController@zel` | DENY |
| POST | `/zellePost` | `PaymentController@zelpay` | DENY |
| GET/HEAD | `/Paiement/{id}` | `PaymentController@Voirpaie` | DENY |
| GET/HEAD | `/payment/payment-hors-ligne/{id}` | `PaymentController@horspaie` | DENY |
| POST | `/horspaiePost` | `PaymentController@hpaie` | DENY |
| GET/HEAD | `/payment/payment-tmoney/{id}` | `PaymentController@tmoneypaie` | DENY |
| GET/HEAD | `/payment/payment-flooz/{id}` | `PaymentController@floozpaie` | DENY |
| POST | `/paygatePost` | `PaymentController@paygatepaie` | DENY |
| POST | `/paygateFloozPost` | `PaymentController@paygatepaieflooz` | DENY |
| POST | `/paygate/callback` | `PaymentController@callback` | DENY |
| GET/HEAD | `/paygate/check/{tx_reference}` | `PaymentController@checkStatus` | DENY |
| GET/HEAD | `/merci/{id}` | `PaymentController@mer` | DENY |
| GET/HEAD | `/paygate/success/{id}` | `PaymentController@succes` | DENY |
| GET/HEAD | `/paygate/failed` | Closure returning legacy failure view | DENY |
| GET/HEAD | `/transaction/status/{tx}` | `PaymentController@checkStatus` | DENY |
| GET/HEAD | `/clear-cache` | Closure aborting403 | DENY |

No payment, transaction-status, proof-upload, invoice or cache-management action
is opened by native authentication. Financial amounts/currency/callbacks/TLS/
idempotency and private-file lifecycle remain unresolved and unexecuted here.

## Native authentication and owned-record reads:24 declarations

Action classes in this table use `App\Http\Controllers\Auth`.

| Verb | Path | Controller action | Authority |
| --- | --- | --- | --- |
| GET/HEAD | `/client` | `ClientSessionController@create` | FORM |
| GET/HEAD | `/login_client/{id}` | `ClientSessionController@create` | FORM |
| GET/HEAD | `/admin` | `AdminSessionController@create` | FORM |
| GET/HEAD | `/register` | `RegisteredClientController@create` | FORM |
| GET/HEAD | `/forgot-password` | `PasswordResetLinkController@create` | FORM |
| GET/HEAD | `/forgot_password` | `PasswordResetLinkController@create` | FORM |
| GET/HEAD | `/reset-password/{token}` | `NewPasswordController@create` | FORM |
| POST | `/clientPost` | `ClientSessionController@store` | CLIENT-LOGIN |
| POST | `/loginclientPost` | `ClientSessionController@store` | CLIENT-LOGIN |
| POST | `/loginPost` | `AdminSessionController@store` | ADMIN-LOGIN |
| POST | `/registerPost` | `RegisteredClientController@store` | REGISTER |
| POST | `/forgot-password` | `PasswordResetLinkController@store` | RECOVERY |
| POST | `/forgot_passwordPost` | `PasswordResetLinkController@store` | RECOVERY |
| POST | `/reset-password` | `NewPasswordController@store` | RESET |
| POST | `/Deconnexion_client` | `ClientSessionController@destroy` | LOGOUT |
| POST | `/Deconnexion` | `AdminSessionController@destroy` | LOGOUT |
| GET/HEAD | `/email/verify` | `EmailVerificationController@notice` | VERIFY |
| POST | `/email/verification-notification` | `EmailVerificationController@send` | VERIFY; resend limiter |
| GET/HEAD | `/email/verify/{id}/{hash}` | `EmailVerificationController@verify` | VERIFY; signed/expiring/limiter/identity proof |
| GET/HEAD | `/account` | `ClientSessionController@account` | CLIENT-SELF |
| GET/HEAD | `/detail_compte` | `ClientRecordController@profile` | CLIENT-SELF |
| GET/HEAD | `/client_commande` | `ClientRecordController@orders` | CLIENT-ORDERS; scoped collection |
| GET/HEAD | `/detail_commande_client/{id}` | `ClientRecordController@order` | CLIENT-ORDERS; scoped parent and children |
| GET/HEAD | `/admin/account` | `AdminSessionController@account` | ADMIN-SELF |

## Legacy API identity:one declaration

| Verb | Effective path | Action | Authority |
| --- | --- | --- | --- |
| GET/HEAD | `/api/user` | Closure aborting403 | DENY |

## Confirmed ownership and explicit capability limits

[ClientPolicy](../app/Policies/ClientPolicy.php) accepts only an actual verified-
active `Client` with a canonical positive signed-INT identifier. Own profile view
requires actor/target IDs equal without permissive numeric coercion. `viewAny`,
create/update/delete/restore/forceDelete all deny. This does not disable the
separate deliberately public validated registration or ownership-proving password
broker; those have their existing distinct proof contracts.

[OrderPolicy](../app/Policies/OrderPolicy.php) permits eligible-client `viewAny`
only in combination with a server-scoped query. `view` requires a valid order ID
and exact actor ID equal to `commande.client_id`; all mutation abilities deny.
The guarded [Order model](../app/Models/Order.php) maps singular `commande`, has
timestamps disabled and grants no mutation authority merely by existing.

[ClientRecordController](../app/Http/Controllers/Auth/ClientRecordController.php)
obtains only `$request->user('client')`, explicitly authorizes it through
`Gate::forUser`, and never trusts legacy row-session aliases or request customer
IDs. Profile returns that identity. Collection applies `commande.client_id` equal
to the authenticated ID. Detail rejects malformed/zero/negative/overflow IDs404,
then requires both order primary key and authenticated customer predicate before
reading any lines/products. A foreign or missing parent produces404 without a
foreign-record lookup response. Child reads additionally require both
`ligne_commande.commande_id` and `ligne_commande.client_id` match that parent and
customer, excluding inconsistent foreign children. Product read projection uses
only validated IDs from those already-scoped lines and allowed localized label/
current-price columns. This is a legacy order display, not an immutable invoice
or approved historical financial snapshot.

[AuthServiceProvider](../app/Providers/AuthServiceProvider.php) maps both policies
and defines `view-own-administrator-status`: an actual enabled Administrator with
a valid ID may see its own status. It deliberately defines these nine business
Gates to return false for every actor:

- `manage-marketplace-products`
- `manage-marketplace-categories`
- `manage-marketplace-information`
- `manage-marketplace-customers`
- `manage-marketplace-orders`
- `manage-marketplace-transactions`
- `manage-marketplace-permissions`
- `activate-marketplace-sellers`
- `manage-marketplace-uploads`

There is no blanket admin `Gate::before`, role-ID convention, string-role grant,
permission seed or assignment inferred from an authenticated guard. Administrator
status does not authorize another administrator's private records or business
operations. `profil`, `profile`, `roles`, `etat`, `user.role`, role/permission table
contents and seller labels do not establish approved capabilities. Stage18 seller
activation remains disabled. `produit.fou_id` and `produit.client_id` are not
equated; public seller filtering is not ownership for edits. `offre` is deferred
and both product-deletion entry points stay denied.

The compatibility `Permission::can` lookup now returns false without queries for
every legacy caller-supplied role/view/permission. Even matching or inconsistent
legacy rows cannot invent authority. The disabled application's broadcast provider
remains disabled; its existing `App.User.{id}` channel callback also always denies
instead of comparing cast IDs across unapproved identity types.

## UI contract and remaining denied links

The public storefront UI is LOCKED. Server enforcement does not redesign layouts,
navigation, styling, labels, product cards or responsive rules. The private
[order-detail view](../resources/views/commande_details_client.blade.php) now uses
the controller's already-scoped `productsById` projection rather than template
product queries. It preserves the existing visual markup and localized rendering;
Frontend/QA own independent visual/regression acceptance.

Existing private account templates still display controls for legacy dashboard,
profile save/password form, payment history and conditional invoice links. Their
routes (`/compte`, `/savePost`, `/paiement_commande_client`,
`/facturation_commande/{id}`) remain DENY even for an enabled administrator or the
record owner. Visible links/forms are not authorization, working features or
permission to reopen these flows. Public product/cart links may likewise lead
to deliberate legacy denials. No silent seller, upload, cart, financial or
administrator management feature is claimed.

## Historical source-only validation limits, publication and next task

The Documentation specialist independently prepared the complete static121-route
declaration inventory without application bootstrap, SQL, tests or browser use.
The coordinator reconciled the actual124-route package inventory and final source
corrections. Stage17Source95/1,323 PASS was independently repeated by QA; Security
accepted source coverage and Frontend accepted hash/markup preservation. Actual
scope and limitations are recorded in State. Overall Stage17 remains PARTIAL;
native database/runtime testing remains
pending unless a fresh verified recoverable `samass_stage16_auth_test` baseline,
actual scoped identity/grants, strict/alternate-configuration isolation and
transaction-backed cleanup are established. Auto-increment counters are not
rolled back merely because fixture DML uses transactions. Source/mock fallback is
expressly owner-authorized when these native prerequisites cannot be established.
The existing dev_v2 runtime account has no order/line SELECT privilege; no grant
is widened here. Native runtime integration needs separately reviewed privileges
and acceptance, not a claim inferred from mocked query results.

No Stage17 writes to `samassmarketdb` or `samassmarket_dev_v2`, migration, wipe,
account/grant, persistent flag/database switch, real mail/payment or production
operation is authorized by this matrix. Earlier Stage16C native1/177/browser29 and
database preservation are retained historical evidence, not fresh Stage17 native
acceptance. Do not repin or replay consumed old native runners. Final source/docs
publication is pending full acceptance; a future hash must not be invented here.

The source/mock foundation is PASS and eligible for the owner-authorized reviewed
source checkpoint; native/runtime acceptance remains pending. The exact next task
is a bounded Stage17 native integration plan: verified recoverable auth-test
baseline, canonical-positive fixture/counter disposition, scoped/strict isolated
connections and verified transaction cleanup; separately review any exact runtime
read-privilege/profile change. Do not execute grants or reopen an action by
inference. Stage18 seller onboarding stays unstarted until Stage17 acceptance and
separate owner scope; authoritative seller/product decisions are still required.
Full financial/private-file/admin capabilities remain explicitly unresolved.

See [engineering state](ENGINEERING_STATE.md),
[production roadmap](PRODUCTION_ROADMAP.md),
[portable handoff](CHATGPT_PROJECT_HANDOFF.md),
[authentication assessment](STAGE16_AUTH_ASSESSMENT.md) and
[permanent instructions](../AGENTS.md) for historical evidence and task boundaries.
