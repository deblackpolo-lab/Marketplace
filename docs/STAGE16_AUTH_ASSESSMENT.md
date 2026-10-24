# Stage 16: source-based authentication readiness plan

Source review dated 2026-10-24 UTC, canonical
`C:\Users\Nana Kwadwo\Documents\Marketplace`, `main`, HEAD
`c4c1ee59413e10fdd96614b6418668af0324610a` with existing uncommitted Stage 15
preparation preserved. The Stage 15 handoff owner request authorizes this
source-based readiness update, not Stage 16 implementation. The earlier findings
below are preserved and reconciled with the installed Laravel 13.38.0 source.
No authentication code, account, credential, dependency or database was changed
by this assessment. No login/reset/registration request or native authentication
test was executed. Storefront/Git handoff results belong to the coordinator's
current engineering-state closeout, not to authentication acceptance.

Stage 15's agreed fifteen-table development foundation passed native acceptance
on 2026-10-24: sixteen tables including the ledger, fifteen batch-1 migration
records, twenty-eight secondary indexes and seven fictional storefront records.
The identity tables are empty. The initialization approval is consumed; do not
rerun migrations or seeding for this assessment. `offre` is explicitly deferred
and its dependent product-deletion operation remains unapproved.

## Confirmed source findings

Priorities below describe source-supported risk and proposed repair order, not
an executed exploit or verified deployed exposure.

| Priority | Finding and direct source evidence | Consequence / required boundary |
| --- | --- | --- |
| Critical | `routes/web.php:23-29` exposes recovery/reset routes. `AuthentificationController::verifier` at 107-117 redirects a recognized email to a numeric-ID reset page. `resetpass` at 69-80 updates that client ID after only matching two MD5 values; no ownership token is checked. | Knowing an account identifier can reach an ownership-free password-change path. Keep public account operations disabled until a separately approved ownership-proving recovery flow and negative tests pass. CSRF is not identity proof. |
| Critical | `PermissionController::enre` at 63-132, `mod` at 136-191 and `suppper` at 222-230 write permissions without a method-level session/role/permission check. Their POST routes are inside the locale group at `routes/web.php:103-113`; web middleware supplies CSRF but no authentication/authorization gate is attached there. | Permission mutations must deny anonymous and unauthorized principals server-side. Display-only checks elsewhere do not protect these handlers. Full role/ownership policy belongs to Stage 17; its scope must be coordinated with Stage 16, not silently implemented here. |
| High | `AuthentificationController::Connecter` at 663-679 uses singular `user`; `Connecterclient` at 686-705 and `Conclient` at 711-725 use `client`. All compare MD5 password strings. Registration at 448-478 and password change at 173-177 also use MD5. | Replace new-password storage and verification through the approved Laravel hashing policy. Choose an explicit existing-hash migration/recovery policy before changing credentials. No default password or fabricated account seed. |
| High | Successful admin/customer login stores whole query rows in custom `session('user')` or `session('client')` at 669/694/717, without session-ID regeneration in those methods. Logout at 795-808 only assigns the relevant key NULL; no session invalidation/CSRF-token regeneration appears there. | Define guard/session compatibility, rotate on authentication, invalidate on logout and store only necessary identity data. Test admin/client identity separation and revocation rather than assuming framework guards already manage the custom sessions. |
| High | Registration generates `rand(1, 100000)` activation code at 469; `confirmpost` at 409-420 accepts ID/code, marks Actif and sets the session without consuming/expiring the code. The three login queries above do not filter `etat`. | Activation lifetime, retry/throttle, single use and inactive-account login behavior require an explicit policy. Do not assume the current code is a secure email-ownership or activation barrier. |
| High | `FournisseurController` at 134/177 hashes the same `LEGACY_SELLER_DEFAULT_PASSWORD` input on seller creation and profile edit. The expression throws when unset; edit writes the password again when configured. | Existing sanitation fails closed when unset, but setting a shared secret revives a shared credential/reset-on-edit path. Design individual seller invitation/recovery; profile editing must not silently reset passwords. Do not configure that variable to enable onboarding. |
| High | `AuthentificationController::detclt` at 326-332 and `faccmde` at 41-50 check only a client-session presence and query request-supplied order ID without matching the authenticated client. | Customer order/invoice ownership must be checked server-side. Add authenticated foreign-order denial tests in the later Stage 17/ownership scope; secure login alone will not repair this gap. |
| High | `config/auth.php:16-18,39-48,68-72` selects the users provider/`App\User`. `app/User.php` has no table override, so the scaffold model expects plural `users`; actual login queries use singular `user` and `client`. Stage 15 deliberately excludes scaffold users/password_resets migrations. | Decide identity authority and guard/provider mapping before using scaffold auth/reset APIs. Do not migrate starter tables or merge numeric IDs merely to make an auth helper run. |
| High | `routes/web.php:16-20` locale group and `app/Providers/RouteServiceProvider.php:61` web group have no login/reset-specific throttle. No throttle, Hash/Password API or session regeneration call was found in the reviewed custom handlers. API throttle in Kernel does not cover these web routes. | Add tested web login/recovery/activation throttling under a separately approved implementation. Missing results must fail closed without exposing which private accounts exist. |
| Medium | `app/Models/Permission.php:18-19` dereferences missing vue/type_permission lookup rows. Permission creation recovers the last table row at `PermissionController.php:97`; modification/deletion are multiple nontransactional operations at 152-178/226-228. | Empty newly created tables are not a working deny-by-default permission system. Plan safe missing-lookup handling, inserted-ID use and atomic mutations with Stage 17; no speculative role seeds or cascade constraints. |

The base controller and inspected controllers do not supply a constructor-level
authentication middleware that closes these particular gaps. These findings are
bounded source review; they do not certify every route, middleware or deployment.
Schema availability can make previously table-blocked unsafe paths usable.
Keep the application local and sensitive operations unenabled after initialization.

## Recommended Laravel-native identity architecture — proposal only

Use two ordinary Laravel session guards and Eloquent providers. The proposed
`client` guard/provider authenticates `client` by email for both customers and
sellers; the proposed `admin` guard/provider authenticates singular `user` by
login. Different roles in the same client identity do not by themselves require
a third seller guard. Owner confirmation of customer/seller role and status
semantics remains necessary. `seller` is a sales-counter table, not an identity
table. Preserve `profil`, `profile`, `roles`, string `user.role`, signed IDs and
existing product owner fields until their rules are approved. Do not create
scaffold `users`, import historic identities or install a new auth dependency.
This uses framework guards/providers rather than a custom auth mechanism.
[Laravel 13 authentication](https://laravel.com/framework/docs/13.x/authentication).

New identity models must explicitly map their singular tables, hide password
fields and disable automatic timestamps where the current schema lacks them.
Use framework guards as the only authentication authority; remove reliance on
serialized `session('client')`/`session('user')` database rows in the approved
authentication surfaces. Other consumers must use the correct guard or fail
closed during transition. Do not retain the old row-session keys as a second
independent way to authenticate. Preserve localization and current storefront
routes; an unrelated authorization or payment rewrite is not included.

Use `Hash::make`, `Hash::check`/the standard provider and `Hash::needsRehash` for
new passwords. The existing config selects bcrypt; confirm the approved cost
against the installed runtime rather than copying unrelated configuration.
Create only separately authorized fictional test identities with modern hashes;
no MD5 import or compatibility fallback is needed for the empty development
identity tables. Any future historical-account migration is a different approved
task. Disable remember-me initially: the current tables lack `remember_token`,
and persistent login/revocation policy has not been approved.
[Laravel 13 hashing](https://laravel.com/framework/docs/13.x/hashing).

Use a named native password broker for each enabled identity provider, with
separate database token repositories to prevent cross-guard token collisions.
Installed `PasswordBroker::reset` validates ownership proof before its callback
and deletes the token after a successful reset; `DatabaseTokenRepository` stores
hashed tokens and checks expiry/throttle. Broker operations delete and insert
token records, while password changes update the identity row. These writes
cannot run under the existing setup account's SELECT/INSERT/CREATE/ALTER grants.
Admin recovery is conditional: singular `user` has no email field. Keep admin
self-service recovery disabled until the owner approves a verified recovery
address/channel and the required schema. Do not treat login or tel as an email.
[Laravel 13 password recovery](https://laravel.com/framework/docs/13.x/passwords).

For client email verification, prefer Laravel's authenticated, signed, expiring
verification flow with `email_verified_at`, consistent guard selection and named
throttling. Native `EmailVerificationRequest::fulfill` marks an unverified email
once; it does not consume the signed URL as a separate one-use bearer token.
Repeated valid visits are idempotent. Password-reset/invitation tokens must be
consumed; a stricter single-use verification-URL requirement needs an explicit
additional policy rather than an invented claim about the built-in flow.
Do not authenticate merely because an ID/code URL was visited. Preserve a
verified/inactive distinction and require the approved active-account policy.
[Laravel 13 email verification](https://laravel.com/framework/docs/13.x/verification).

Apply named framework rate limiters to each login, registration, reset request,
reset submission and verification/resend route, keyed by normalized identifier
and IP without exposing private identities. Keep web CSRF. Rotate the session
on successful authentication and invalidate the browser session/regenerate CSRF
on logout; the proposed initial logout policy clears both guards, so another
identity cannot remain authenticated in that same invalidated session. Test it
explicitly. Cross-device revocation is a separate policy; clearing one browser
session does not prove every stored session is revoked.

Before any account enablement, remove or close the ownership-free reset path and
the public permission mutations identified above. Minimal deny-by-default route/
guard protection is a release prerequisite; complete role policies, permission
transactions and order/invoice ownership remain a separately scoped Stage 17
task unless explicitly included. Modern login alone does not repair them.

## Owner decisions and recommended defaults

Every row is a recommendation requiring explicit approval, not an inferred
business rule or authority to implement it.

| Decision | Recommended starting point | Approval consequence |
| --- | --- | --- |
| Identity/guards | Two session guards: client for customers/sellers, admin for singular user; no scaffold users or third seller guard. | Confirm client profil/roles and admin role meanings; reject self-assigned seller/admin elevation. |
| Account enablement/status | Clients must satisfy approved active/verified rules; admin creation is non-public and initially disabled. | Decide exact allowed status values and first-admin provisioning/invitation; no default administrator seed. |
| Development passwords | Modern Laravel hashes only; fictional test identities, no historical MD5 import/fallback. | Approve synthetic fixtures and hash policy; future historical data requires a separate plan. |
| Remember-me/logout | Remember-me off; logout clears both guards and invalidates the browser session. | Confirm expected simultaneous identities and whether later cross-device revocation is required. |
| Registration/verification | Self-registration produces a customer only; native signed expiring authenticated email verification and idempotent completion. | Decide verification-required access, seller invitation and expiry/throttle values. Strict one-use verification links need an additional policy. |
| Recovery | Separate native brokers/token tables; non-enumerating responses, isolated notification tests and no real delivery. | Approve client recovery settings and admin verified recovery email/channel before enabling admin recovery. |
| Uniqueness/normalization | Unique normalized client email and admin login after explicit case/trim/collision policy; retain signed IDs. | Approve exact MariaDB indexes/nullability and duplicate checks; current nonunique Stage 15 indexes are not this policy. |
| Test/database authority | Separate future least-privilege CRUD credentials for approved identity/token tables and explicit isolated test writes. | Existing setup account lacks UPDATE/DELETE; no account/grant change or database-changing auth test is authorized now. |
| Stage 16/17 boundary | Close critical public reset/mutation entry points before enabling accounts; define full authorization separately. | Approve exact route-gating scope and acceptance tests without silently expanding Stage 16 into all marketplace policies. |

Proposed schema changes, **not implemented**: nullable timestamp
`client.email_verified_at`; approved unique normalized `client.email` and
`user.login` indexes; `client_password_reset_tokens` with email primary key,
token VARCHAR(255) and nullable created_at TIMESTAMP. Only if admin email recovery
is approved, add the separately scoped `admin_password_reset_tokens` with the
same native token shape and an approved verified-address/status design for
singular `user`. Confirm collation, email normalization, required-address rules
and exact migration names before authoring. No new remember_token while
remember-me is off, scaffold users, speculative FK or edits to the fifteen
accepted migrations. Reset callbacks must not blindly copy a remember-token
write from an example when that field is deliberately absent.

## Proposed future file and schema ownership matrix

Backend's proposed names below are review targets, not files created by this
assessment. The coordinator must assign exact ownership, finalize the conditional
schema and reserve migration filenames in a separately approved Stage 16 task.

| Proposed files | Bounded responsibility / acceptance |
| --- | --- |
| `app/Models/Client.php`, `app/Models/Administrator.php` | Framework Authenticatable models mapping `client`/email and singular `user`/login; timestamps=false, hidden password, correct guard/provider/reset identity, no speculative scaffold relation. |
| `app/Http/Controllers/Auth/ClientSessionController.php`, `AdminSessionController.php` | Explicit client/admin guard login/logout, approved status rules, modern hash verification, regeneration and full browser-session invalidation; no second row-session authority. |
| `app/Http/Controllers/Auth/RegisteredClientController.php`, `app/Http/Requests/Auth/LoginRequest.php` | Validated customer-only registration/login credentials, normalized identifier, named throttling; reject submitted privilege/status elevation. Seller invitation remains decision-gated. |
| `app/Http/Controllers/Auth/PasswordResetLinkController.php`, `NewPasswordController.php`, `EmailVerificationController.php` | Named broker isolation, generic responses, valid/expired/reused/foreign proof handling and signed authenticated verification; no numeric-ID reset fallback or live notification delivery in tests. |
| `config/auth.php`, `config/hashing.php`, `app/Providers/AuthServiceProvider.php`, `app/Providers/RouteServiceProvider.php` | Explicit guards/providers/brokers, approved modern hash configuration and named rate limiters; no new auth package. |
| `routes/web.php`, `app/Http/Kernel.php`, `app/Http/Middleware/Authenticate.php`, `RedirectIfAuthenticated.php` | Correct explicit guard/guest/verified/signed/throttle routing, CSRF retained, admin/client redirect isolation, old tokenless reset closed; protect permission mutation entry points before accounts are enabled. |
| `app/Http/Controllers/AuthentificationController.php`, `FournisseurController.php`, `PermissionController.php` | Replace only approved legacy auth/session entry points, stop shared password/reset-on-edit behavior and close unauthenticated permission mutations. Preserve guest storefront and leave full permission/record policies to the separately agreed Stage 17 boundary. |
| Auth forms under `resources/views/login.blade.php`, `login_client.blade.php`, `register.blade.php`, `reset.blade.php`, related verification/recovery forms and identity references | Preserve English/French routes and CSRF; guard-backed identity display, no password values flashed/rendered; approve exact additional form/layout paths before edits. |
| New owner-approved Stage 16 migrations | Only approved verification field, uniqueness and broker-token definitions above; no migration now, no reapplication/edit of the accepted fifteen business migrations. |
| `tests/Feature/Auth/ClientAuthenticationTest.php`, `AdminAuthenticationTest.php` | Fictional modern-hash identities, correct/wrong passwords, inactive/unverified handling, registration validation, normalized duplicates, throttle and cross-guard denial. |
| `tests/Feature/Auth/PasswordRecoveryTest.php`, `ActivationInvitationTest.php` | Missing/invalid/expired/reused/foreign proof, token hashing/expiry/consumption, broker isolation and invalid signatures; idempotent native verification; faked notification assertions without external delivery. |
| `tests/Feature/Auth/SessionIsolationTest.php`, `LegacyAuthRouteBoundaryTest.php` | Session rotation, both-guard logout/invalidation, no stale row-session bypass, CSRF and anonymous/wrong-guard permission denials; direct legacy reset cannot change credentials. |

Cross-customer order/invoice checks and permission consistency remain required
Stage 17 acceptance. If included in Stage 16's minimum blocking closure, approve
their exact files/tests explicitly; do not claim the tests above cover the full
marketplace authorization model. The current setup account is insufficient for
native password/token operations: approve narrowly scoped future runtime/test
CRUD access and isolated write fixtures separately; do not grant broad database
rights or rerun Stage 15 provisioning merely because the auth code needs writes.

## Proposed implementation and regression milestones

| Order | Bounded later task | Required tests and evidence |
| --- | --- | --- |
| 1 | Approve identity/hash/recovery decisions and exact Stage 16 files/schema changes. | Reconcile all custom login, registration, change/reset, activation and logout paths; prove a single consistent identity contract without scaffold-table discovery. |
| 2 | Replace ownership-free reset, MD5 writes/verification and shared seller password behavior within that approved design. | Invalid/missing/expired/reused/foreign reset or activation proof cannot mutate credentials or authenticate; valid proof affects one intended identity only. No account enumeration; throttling; modern hashes; profile edits preserve credentials; no mail/provider delivery. |
| 3 | Apply session/guard lifecycle and web throttling. | Session ID rotates on login/confirmation; logout invalidates session and regenerates CSRF token; old session cannot reuse identity; wrong password, inactive account and over-limit requests deny access; admin/client identities cannot cross guards. |
| 4 | Close explicitly included mutation gates and hand remaining record policies to Stage 17. | Anonymous and wrong-role permission mutations denied even with valid CSRF; missing permission lookup denies safely; cross-client order/invoice reads denied; intended authorized access preserved; atomic permission failure behavior where approved. |
| 5 | Independent QA/Security review and bounded bilingual guest regression. | Real test results on an explicitly approved isolated database, synthetic identities only; preserved protected DB and storefront; no provider calls, production data or inferred payment acceptance. |

Current tests inventory contains Stage 15 pure/Feature safeguards plus scaffold
examples. No dedicated authentication regression suite was found. The scaffold
Feature example asserts only homepage 200; its RefreshDatabase import is unused.
Do not run the stock suite as an isolated auth harness or count Stage 15 mocks as
authentication acceptance. Future fixtures, database-changing tests, HTTP/runtime
and browser operations need exact approval and safe isolation before execution.

## Proposed shared-record wording and exact next task

The Stage 16 readiness assessment is complete as a source-based architecture,
decision and test plan, not authentication acceptance. Ownership-free reset,
MD5/custom sessions, reusable activation codes, shared configured seller
credentials, missing mutation guards,
order/invoice ownership and incompatible scaffold provider assumptions remain
confirmed blockers. No auth implementation or runtime test occurred. See
STAGE16_AUTH_ASSESSMENT.md for source evidence and decision-gated test plan.

Stage 15's native foundation and separately authorized bounded guest storefront
handoff passed; actual preservation/browser results and checkpoint status are in
ENGINEERING_STATE.md. Do not request another initialization or repeat its consumed
execution. Guest acceptance does not certify authentication or payments.
Then request a bounded Stage 16 implementation approval adopting or revising the
owner decisions above and naming exact source/schema changes, synthetic fixtures,
isolated database-write tests and any scoped credentials. No auth implementation,
new accounts/grants, authentication test writes, persistent connection switch,
production-readiness, licensing or payment-enablement claim is made here.
