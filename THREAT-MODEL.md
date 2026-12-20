# Threat model: SurpriseMoi backend
<!-- threat-model-format: 1 -->
<!-- draft: an owner has not read this file. Wanted entries are assumed. Not wanted is empty. -->

## System
Laravel 13 HTTP service and Inertia dashboard for the SurpriseMoi marketplace. It ships the PHP application under `app/`, `routes/`, `config/`, and `database/`, plus the dashboard assets built from this repository. Callers use Fortify session login on the web and Sanctum tokens on `routes/api.php` and `routes/api_rider.php`. PostgreSQL, Redis, queues, and Reverb are part of the running system (README). Tests, `database/factories/`, and local Docker tooling do not ship. The service is reachable from the internet (assumed). One operator runs one marketplace with many users (assumed). `bootstrap/app.php` trusts every proxy; whether a proxy is the only path to PHP is not in this repository.

## Principals
- P1 Anonymous client: anyone who can open a public route. Controls: request line, headers, and body on routes with no auth middleware. Trusted for: nothing.
- P2 Customer: a user with a Fortify session or a Sanctum token and role `customer`. Controls: profile, cart, order, chat, and payment fields the account routes accept. Trusted for: that account's own actions.
- P3 Vendor: role `vendor`. Controls: that vendor's catalog, offers, riders, and payout requests. Trusted for: that vendor's own shop.
- P4 Rider: a `rider` guard user. Controls: onboarding documents and, once approved, delivery actions. Trusted for: assigned delivery work after approval.
- P5 Partner: role `influencer`, `field_agent`, or `employee`. Controls: the fields on that role's dashboard and API. Trusted for: that account's own partner actions. A field-agent team member is the same role with `parent_user_id` set.
- P6 Staff: a user whose role slug is in `Role` and who is not a super admin. Controls: dashboard and admin API actions. Trusted for: the permission keys on that role.
- P7 Super admin: role `super_admin`. Controls: every staff permission and role management. Trusted for: staff administration.
- P8 Paystack: the payment provider. Controls: webhook body and `X-Paystack-Signature`. Trusted for: payment events only after the signature check.
- P9 Operator: the person or job that runs Artisan, the scheduler, `deploy.sh`, or GitHub Actions. Controls: host commands and environment. Trusted for: operating the deployment.

## Assets
- A1 Account credentials, Fortify sessions, and Sanctum or rider tokens.
- A2 Profiles, addresses, orders, and conversation contents of another person.
- A3 Payment records, vendor balances, payouts, and treasury data.
- A4 Vendor and rider onboarding documents.
- A5 The staff role and permission matrix.
- A6 Public catalog content and uploaded media.

## Wanted
- W1 A caller reads or changes another person's profile, order, message, balance, or document. Where: S2, S3, S4, S7. Why: those records are the marketplace's private data (assumed).
- W2 A staff user completes a dashboard or admin action without the permission that route names, or a non-staff user opens the dashboard. Where: S5. Why: staff authority is the permission matrix (assumed).
- W3 A payment, payout, or treasury change is accepted from a request that did not pass the Paystack signature check or the staff permission on that route. Where: S6, S5. Why: money movement is an asset (assumed).
- W4 A rider who is missing, suspended, or not approved completes a delivery action. Where: S8. Why: delivery actions are limited to approved riders (assumed).
- W5 A vendor reads or changes another vendor's catalog, balance, riders, or payouts. Where: S4. Why: a vendor is trusted only for their own shop (assumed).
- W6 Request text is concatenated into SQL, a shell command, or a job argument so the database or the host runs it. Where: S1, S2, S3, S4, S5, S6. Why: P1 through P6 choose that text (assumed).

## Not wanted

No owner has named an exclusion. Do not drop a candidate for lack of an entry here.

## Validation
- V1 A finding names the principal, the route or job, the handler, the control that was supposed to stop them, and the other principal or asset affected.
- V2 This review reads source and does not run the application. A later local check uses `php artisan test` against a local database. Do not send requests to a deployed host.

## Surfaces
### S1 Public HTTP
- paths: `routes/api.php`, `routes/web.php`, `app/Http/Controllers/Api/V1/ProductController.php`, `app/Http/Controllers/Api/V1/AuthController.php`, `app/Http/Controllers/ProductShareController.php`, `app/Http/Controllers/WawVideoShareController.php`, `app/Http/Controllers/FieldAgentRegistrationController.php`
- reached by: P1
- input: query, path, and body on routes that have no `auth` middleware, including catalog reads, registration, and share pages.
- invariants:
  - I1 Public product lookup by slug passes the slug as a bound parameter. Enforced: `app/Http/Controllers/Api/V1/ProductController.php` `showBySlug`.
  - I2 Share-page product slugs are restricted to a letter-or-digit pattern. Enforced: `routes/web.php` `products.share`.
- sinks: database reads, HTML or JSON responses, registration writes.

### S2 Sessions and tokens
- paths: `app/Providers/FortifyServiceProvider.php`, `app/Http/Controllers/Api/V1/AuthController.php`, `app/Http/Controllers/Api/Rider/V1/AuthController.php`, `config/fortify.php`, `config/sanctum.php`
- reached by: P1, P2, P4
- input: email, phone, password, reset and verification fields, and social-login tokens.
- invariants:
  - I3 Dashboard login compares the password with `Hash::check` after a bound email or phone lookup. Enforced: `app/Providers/FortifyServiceProvider.php` `authenticateUsing`.
  - I4 API login binds the email with a `?` placeholder and compares the password with `Hash::check`. Enforced: `app/Http/Controllers/Api/V1/AuthController.php` `login`.
- sinks: session creation, Sanctum token creation, password reset.

### S3 Customer API
- paths: `routes/api.php`, `app/Http/Controllers/Api/V1/OrderController.php`, `app/Http/Controllers/Api/V1/CartController.php`, `app/Http/Controllers/Api/V1/ProfileController.php`, `app/Http/Controllers/Api/V1/ChatController.php`, `app/Http/Controllers/Api/V1/PaymentController.php`, `app/Http/Controllers/Api/V1/AccountController.php`
- reached by: P2
- input: JSON bodies and identifiers on routes under `auth:sanctum` that are not inside a `role:` or `admin` group.
- invariants:
  - I5 Account routes for profile, orders, chat, and payments that sit in the Sanctum group require an authenticated user. Enforced: `routes/api.php` `auth:sanctum`.
- sinks: order and payment writes, profile updates, messages, account deletion.

### S4 Role APIs
- paths: `routes/api.php`, `app/Http/Middleware/EnsureUserRole.php`, `app/Http/Controllers/Api/V1/VendorBalanceController.php`, `app/Http/Controllers/Api/V1/VendorPayoutController.php`, `app/Http/Controllers/Api/V1/VendorRiderController.php`, `app/Http/Controllers/Api/V1/PayoutRequestController.php`
- reached by: P3, P5
- input: JSON on routes wrapped by `role:`.
- invariants:
  - I6 A route that names `role:` continues only when `users.role` is one of the named roles. Enforced: `app/Http/Middleware/EnsureUserRole.php` `handle`.
- sinks: vendor catalog and balance writes, partner payout requests.

### S5 Staff dashboard and admin API
- paths: `routes/web.php`, `routes/settings.php`, `routes/api.php`, `app/Http/Middleware/EnsureDashboardAccess.php`, `app/Http/Middleware/EnsurePermission.php`, `app/Http/Middleware/EnsureSuperAdmin.php`, `app/Http/Middleware/EnsureUserIsAdmin.php`, `app/Models/User.php`, `app/Http/Controllers/RoleController.php`, `app/Http/Controllers/TreasuryController.php`
- reached by: P5, P6, P7
- input: session-authenticated dashboard forms and JSON on `/api/v1/admin`.
- invariants:
  - I7 `/dashboard`, `/influencer`, `/field-agent`, and `/employee` require a logged-in user whom `canAccessDashboard` accepts. Enforced: `routes/web.php` `dashboard` and `app/Http/Middleware/EnsureDashboardAccess.php` `handle`.
  - I8 A route that names `permission:` continues only when `User::hasPermission` returns true for that key. Enforced: `app/Http/Middleware/EnsurePermission.php` `handle`.
  - I9 `User::hasPermission` returns true for every key when `users.role` is `super_admin`. Enforced: `app/Models/User.php` `hasPermission`.
  - I10 A route that names `super-admin` continues only when `User::isSuperAdmin` is true. Enforced: `app/Http/Middleware/EnsureSuperAdmin.php` `handle`.
  - I11 A route that names `admin` continues only when `User::isAdmin` is true. Enforced: `app/Http/Middleware/EnsureUserIsAdmin.php` `handle`.
- sinks: role edits, payout approval, treasury, user administration, order status.

### S6 Provider webhooks
- paths: `app/Http/Controllers/Api/V1/PaymentController.php`, `app/Services/PaystackService.php`, `app/Services/VendorOnboardingPaymentService.php`, `app/Services/TierUpgradePaymentService.php`
- reached by: P1, P8
- input: webhook body and signature header on the public payment webhook routes.
- invariants:
  - I12 The Paystack payment webhook rejects a body whose HMAC does not match the configured secret. Enforced: `app/Http/Controllers/Api/V1/PaymentController.php` `webhook` and `app/Services/PaystackService.php` `validateWebhookSignature`.
- sinks: payment state, balance release.

### S7 Realtime channels
- paths: `routes/channels.php`, `bootstrap/app.php`
- reached by: P2, P3, P6
- input: channel name and the Sanctum user on `POST /api/broadcasting/auth`.
- invariants:
  - I13 Broadcasting auth uses the `api` middleware and `auth:sanctum`. Enforced: `bootstrap/app.php` `withBroadcasting`.
  - I14 A user channel authorizes only when the channel id equals the user's id. Enforced: `routes/channels.php` `user.{userId}`.
  - I15 A conversation channel authorizes only participants. Enforced: `routes/channels.php` `conversation.{conversationId}`.
  - I16 The admin channel authorizes only `notifications.view`. Enforced: `routes/channels.php` `admin`.
- sinks: private event delivery.

### S8 Rider API
- paths: `routes/api_rider.php`, `app/Http/Middleware/EnsureRiderApproved.php`, `app/Http/Controllers/Api/Rider/V1/AuthController.php`, `app/Http/Controllers/Api/Rider/V1/DeliveryController.php`
- reached by: P1, P4
- input: rider registration, login, documents, and delivery updates.
- invariants:
  - I17 Delivery routes under `rider.approved` require an authenticated rider who is approved and not suspended. Enforced: `app/Http/Middleware/EnsureRiderApproved.php` `handle`.
- sinks: documents, delivery status, rider earnings.

### S9 Scheduler and deploy
- paths: `routes/console.php`, `deploy.sh`, `.github/workflows/build.yml`, `app/Jobs/ReleasePendingFundsJob.php`, `app/Jobs/VerifyPendingTransfersJob.php`
- reached by: P9
- input: no HTTP body. The clock and the operator start these.
- invariants:
  - I18 Pending-fund release and transfer verification are scheduled jobs, not public routes. Enforced: `routes/console.php` `Schedule::job`.
- sinks: balances, transfers, database backup email, image publish.

## Global invariants
- G1 A super admin is the role string `super_admin`. Enforced: `app/Models/User.php` `isSuperAdmin`.
- G2 Dashboard access is staff, influencer, field agent, or employee. Enforced: `app/Models/User.php` `canAccessDashboard`.
