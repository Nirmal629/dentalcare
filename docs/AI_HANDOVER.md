# AI Handover

## Current state

Laravel application retains its existing architecture. All 43 supplied requirement IDs and wording are captured in `PRODUCT_REQUIREMENTS.md`; the original DOCX is not in the repository.

## Latest completed task

2026-12-29 counter simulation: local/testing-only Front Desk success, scoped authorization, duplicate replay, rollback/retry and separate simulation history are implemented. The additive migration was applied to local MariaDB `dental` without changing the existing appointment count. Synthetic Front Desk browser replay verified one simulation and no real payments; isolated focused tests passed 4 / 43 and full suite passed 169 / 1,492. No QR or real settlement exists, and InnoDB counter concurrency remains untested. Continue with the remaining requirement gaps, especially payment-day concurrency and real QR/provider adapter design, without treating simulations as payment.

Current checkpoint 2026-12-29: configurable duration, public horizon and timezone with appointment snapshots are implemented; the additive snapshot migration was applied to the local MariaDB database, with appointment count unchanged. Signed-follow-up contention and membership-deactivation-before-cancellation races passed on isolated MariaDB; reverse ordering and other combinations remain open. Synthetic booking browser checks are recorded in `PROGRESS.md`. Payment-export tests now freeze and assert the correct billing-local date. Consultation now supports treatment entry, optional rows and atomic message-outbox creation; current doctor clinic scope is enforced on visits and history. Focused booking/consultation tests: 39 passed / 272 assertions. Synthetic consultation UAT covered save/reopen/print, other-doctor denial and simulation-only dispatch; test fixtures removed. Full isolated suite passed 165 tests / 1,448 assertions; real email and broader acceptance remain open.

Current booking work remains **IN PROGRESS**. Per-doctor public slots and follow-up collision checks share 30-minute holds; organization-first locks and in-transaction permission rechecks were added, including role/membership administration and grant repair. Latest isolated SQLite full suite: **158 passed / 1,372 assertions**; focused booking/reminder: **30 / 192**. Synthetic browser checks covered two doctors at one time, conflicting reassignment, confirmation, early check-in/no-show, cancellation and Front Desk 403. Isolated InnoDB public-booking contention and a synthetic SQL doctor-deactivation-before-booking test passed; actual membership-controller/staff-role/scope, follow-up and reverse-order races remain open. Full follow-up UAT, configurable duration/horizon/timezone and real authorized schedules also remain open. The user requested synthetic schedules for testing only; the isolated test databases have been removed. See `TEST_RESULTS.md` and `PROGRESS.md`.

REQ-001–003 booking/check-in slice: `BookingSlots` and staff confirmation revalidate availability under a clinic row lock; schedule/closure and follow-up writes participate. Dates are normalized, schedule administration uses organization-scoped doctor roles, and confirmation requires a real active-doctor schedule. Database notification failure rolls back check-in/audit and presents a retry message. Isolated InnoDB races passed for two simultaneous public bookings and two same-doctor confirmations before the final date/tenant fixes; synthetic browser UAT covered schedule, booking, confirmation, check-in, doctor queue, 403, notification failure/retry, and slot-load failure/recovery. Latest focused booking/reminder suite: 27 passed / 158 assertions; full suite: 154 / 1,335. Test processes and session-only data were removed. See `TEST_RESULTS.md` for limits.

Investigated the reported port-8204 Users & Roles 403; the server/session was gone. The user identified Front Desk as the role and did not know the navigation path. Default/repaired Front Desk grants do not allow Users & Roles. Corrected access navigation/mutation controls to match existing server checks, added a safe explanatory 403 page, and restored mobile dashboard account/security controls. No grants were expanded. The affected in-memory SQLite suite passed 43 tests / 332 assertions; synthetic Front Desk, Super Admin and custom-reader browser checks passed, including 390px sign-out. The isolated port-8210 server and named DB were stopped/removed. The full suite was not rerun after this change.

Payment closing now coordinates new cash receipts, product sales and refunds with the clinic lock and rejects closed-day postings; a duplicate close and closed-day actions show safe form validation errors instead of debug pages. The close writes an audit event, and fallback billing timezone is aligned with the cash counter. Sampled seven-role navigation UAT also led to dashboard active-state and day-close visibility fixes. Affected suites passed 47 tests / 485 assertions; the full suite passed 147 tests / 1,258 assertions after the feedback changes. Synthetic browser UAT verified close, rejected cash and product sale, visible feedback and unchanged SQLite ledger/stock; refund feedback was automated only. Isolated port 8205 and its named database were stopped/removed.

User management and public patient registration were implemented and verified with synthetic isolated SQLite tests and browser UAT. Registration → patient login/dashboard worked; patient access to staff settings returned 403. Super Admin identity edit and deactivate/reactivate worked, including linked-profile synchronization. Targeted tests: 30 passed / 222 assertions; final serial full suite: 144 passed / 1,183 assertions / 0 failures. Changed-file Pint, Blade cache and diff check passed. The browser sessions were signed out, the server stopped and only the named isolated database was removed.

Cash counter and product invoice browser UAT is also now verified: a synthetic INR 250 visit charge was issued and collected by a separately authenticated Front Desk user; the receipt and daily totals were checked. A synthetic INR 125 product invoice reduced stock from 10 to 9; refund posted a credit note and restored stock to 10. UAT used the isolated SQLite DB/server on port 8202, which were stopped and removed. No configured database or live provider was used; no payment day was closed.

Visitor review browser acceptance is now verified in a separate isolated SQLite run: guest submission stayed private pending moderation; Super Admin publish/hide/reject changed public visibility as expected and produced four audit entries. Front Desk direct access was 403 with no Reviews menu entry. The 390px public form and moderation screen had no horizontal overflow. The isolated server/database were removed. MySQL concurrency and product-owner acceptance are still open.

## Next action

The user’s broader completion request remains open; these verified slices do not mark the product complete. Finish booking policy and remaining race/acceptance gaps in `ISSUES_LOG.md`; the next source-requirement tranche is REQ-004–009 consultation and follow-up, but do not start it automatically. Payment close/post concurrency and historical timezone reconciliation also remain open. Resolve the seeded versus repaired Doctor/Front Desk permissions using an authorized least-privilege policy. The mapped local website still needs an authorized administrator to configure an active clinic and real schedule. Never run destructive commands against configured data or claim clinic-owner acceptance/live provider success from synthetic tests.

REQ-029/030 remain PARTIALLY IMPLEMENTED until reviewed YouTube/Instagram adapters, provider channel/account configuration, delivery receipts and production UAT are available. Commerce provider settlement/reconciliation and live payment remain unavailable. Keep provider calls disabled until reviewed adapters and credentials are explicitly authorized. Address legacy real Razorpay links only through safe provider reconciliation; they currently block cash collection and reconciliation/webhooks return 503.

When provider credentials become available, follow the Live Credential Activation and Post-Implementation Runbook in `INTEGRATION_CONFIGURATION.md`; credentials alone do not authorize Live mode.

## Relevant files

- `app/Services/IntegrationManager.php`
- `app/Http/Controllers/IntegrationManagementController.php`
- `app/Models/IntegrationConfiguration.php`
- `app/Models/IntegrationExecution.php`
- `app/Models/GatewayLink.php`, `app/Models/SimulatedPaymentTransaction.php`
- `app/Http/Controllers/GatewayController.php`
- `app/Services/OrderCheckout.php`, `app/Services/SandboxOrderGateway.php`
- `app/Http/Controllers/Patient/OrderController.php`, `resources/views/patient/shop.blade.php`
- `database/migrations/2026_12_27_000005_add_patient_order_simulation_attempts.php`
- `tests/Feature/PatientCartTest.php`
- `app/Http/Controllers/SocialPublishingController.php`, `app/Services/SocialPublishingService.php`
- `app/Models/SocialPost.php`, `app/Models/SocialPublicationTarget.php`
- `database/migrations/2026_12_27_000006_create_social_publishing_workflow.php`
- `tests/Feature/SocialPublishingTest.php`, `resources/views/organization/publishing.blade.php`
- `app/Http/Controllers/MessageController.php`
- `app/Console/Commands/SimulateMessages.php`
- `app/Jobs/SendConsultationSummary.php`, `app/Jobs/SendFollowUpReminder.php`
- `database/migrations/2026_12_27_000004_add_payment_simulation_records.php`
- `config/integrations.php`
- `database/migrations/2026_12_27_000001_create_integration_management_tables.php` through `...000003...`
- `tests/Feature/IntegrationManagementTest.php`
- `docs/INTEGRATION_CONFIGURATION.md`

## Database / execution notes

The user-management/registration, payment-closing and booking phases added no migration. Latest browser UAT used a temporary isolated MariaDB instance and synthetic accounts; test processes and the session-only database were removed. The latest full command was `C:\xampp\php\php.exe artisan test` — 154 passed / 1,335 assertions; PHPUnit forces SQLite `:memory:`. Integration/payment-simulation, patient-order-attempt and social publishing migrations have not been applied to configured local MySQL. Never use destructive migration commands.

## Known blockers

Live provider adapters and credentials are unavailable. Payment/messaging and patient product-order simulations are connected; social publishing supports website publication but keeps YouTube/Instagram simulated. The local application website's production domain configuration, broader active-clinic/availability acceptance and remaining requirements are still open.
