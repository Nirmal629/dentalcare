# Integration Configuration and Simulation

## Current implementation

The Super Admin Integrations workspace is available at `/workspace/{organization}/settings/integrations`. Access requires an active organization membership, the organization Super Admin role, and `integrations.manage`.

The catalog currently covers Razorpay, counter QR, email, SMS, WhatsApp Business, YouTube, Instagram, e-commerce, website analytics and storage/CDN. Configuration may be organization-wide or clinic-specific; a clinic-specific record overrides its organization's default.

Provider settings are stored in `integration_configurations.settings` using Laravel's `encrypted:array` cast. The browser never receives saved values. Configuration-change audit records contain provider, scope, mode, activation state and configured field names only. Execution records contain safe operation metadata and a synthetic reference; request payloads and credentials are not logged.

## Mode behavior

- **Disabled:** no integration execution or external request.
- **Simulation:** in local/testing, supports clearly labeled connection checks, patient treatment-payment checkout, consented campaign delivery and transactional reminder/consultation email outcomes without external communication. Payment simulations create a separate `simulated_payment_transactions` record and integration execution; they never create `visit_payments`, cash receipts, day-close amounts or settled balances. Message simulations create integration execution history and an outbox status; they never set `sent_at` or claim a real delivery. Local/testing defaults to simulation only when no explicit configuration exists. A persisted Disabled configuration remains disabled.
- **Live:** the UI has a guarded Live option, but activation is rejected until a provider-specific live adapter is implemented and reviewed. No live adapter is currently available.
- **Production:** no configuration defaults to Disabled, and simulation checks are rejected. Simulation results are never treated as actual collections, message deliveries or publications.

Simulation scenarios are success, pending, failure and transient failure/retry. A transient campaign failure can be retried up to the existing three-attempt policy; execution attempts are audited. A simulated success is not an actual payment, email, SMS, WhatsApp delivery or publication.

## Database and migrations

- `2026_12_27_000001_create_integration_management_tables.php` creates configuration and execution-history tables, organization/clinic constraints, scoped uniqueness and lookup indexes.
- `2026_12_27_000002_add_integration_management_permission.php` grants the new permission to existing organization Super Admin roles.
- `2026_12_27_000003_add_last_simulation_at_to_integration_configurations.php` distinguishes simulated activity from actual provider success.
- `2026_12_27_000004_add_payment_simulation_records.php` marks new gateway links as live/simulated and creates isolated payment-simulation records.
- The migrations were applied to the isolated SQLite browser-UAT database and run in the in-memory automated suite. The configured local MySQL database was not modified.

## Important limitations / next work

Patient checkout, opted-in campaign queue/simulation, follow-up reminders and consultation summaries now resolve mode through `IntegrationManager`. Campaign reads and queue operations respect clinic-scoped memberships; consent and opt-out are rechecked before simulation. Disabled and production email paths do not send. Commerce and publishing workflows still need central mode integration. No provider-specific live adapter is available; payment reconciliation and webhook processing fail closed, and a legacy non-simulated open link continues to block cash collection until it can be safely reconciled.

A simulated success must not be presented as a paid invoice, collected cash, delivered message, published post or settled transaction. The patient checkout uses explicit simulation labeling and a separate data table; finance exports and actual balance remain unchanged.

Keep the Laravel `APP_KEY` confidential and backed up; encrypted integration settings are unreadable without it. Rotate it using a planned re-encryption procedure, not by changing the key casually.

## Verification

- `php artisan test --filter=IntegrationManagementTest`: 10 passed, 63 assertions.
- Latest full in-memory SQLite suite: 114 passed, 914 assertions, 0 failures.
- Browser UAT: a synthetic patient logged in, opened a visit checkout, selected pending/failure/success, and saw the balance remain due. The patient received 403 on the staff payments page. The test configuration was disabled and synthetic login invalidated afterward. No provider request or real payment was made.
- Messaging validation is recorded in `TEST_RESULTS.md`; it covers clinic-scoped recipients, disabled modes, retry behavior, transactional job suppression and an isolated authenticated browser UAT. No external message was sent. The synthetic login was invalidated and the isolated server stopped.
