# Integration Configuration and Simulation

## Current implementation

The Super Admin Integrations workspace is available at `/workspace/{organization}/settings/integrations`. Access requires an active organization membership, the organization Super Admin role, and `integrations.manage`.

The catalog currently covers Razorpay, counter QR, email, SMS, WhatsApp Business, YouTube, Instagram, e-commerce, website analytics and storage/CDN. Configuration may be organization-wide or clinic-specific; a clinic-specific record overrides its organization's default.

Provider settings are stored in `integration_configurations.settings` using Laravel's `encrypted:array` cast. The browser never receives saved values. Configuration-change audit records contain provider, scope, mode, activation state and configured field names only. Execution records contain safe operation metadata and a synthetic reference; request payloads and credentials are not logged.

## Mode behavior

- **Disabled:** no integration execution or external request.
- **Simulation:** in local/testing, supports clearly labeled connection checks, patient treatment-payment checkout, patient product-order payment/refund, e-commerce order/status sync, consented campaign delivery and transactional reminder/consultation email outcomes without external communication. Product-order simulations are marked `simulated_paid` / `simulated_refunded`, retain null actual settlement timestamps and never create `visit_payments`; e-commerce sync entries are synthetic execution history only. Treatment-payment simulations create a separate `simulated_payment_transactions` record and never create cash receipts, day-close amounts or settled balances. Message simulations create integration execution history and an outbox status; they never set `sent_at` or claim a real delivery. Local/testing defaults to simulation only when no explicit configuration exists. A persisted Disabled configuration remains disabled.
- **Live:** the UI has a guarded Live option, but activation is rejected until a provider-specific live adapter is implemented and reviewed. No live adapter is currently available.
- **Production:** no configuration defaults to Disabled, and simulation checks are rejected. Simulation results are never treated as actual collections, message deliveries or publications.

Simulation scenarios are success, pending, failure and transient failure/retry. A transient campaign failure can be retried up to the existing three-attempt policy; execution attempts are audited. A simulated success is not an actual payment, email, SMS, WhatsApp delivery or publication.

## Live credential activation and post-implementation runbook

Credentials alone do not make an integration ready or authorize live activity. A provider-specific adapter must exist, pass this runbook, receive the required business/security approval, and be enabled deliberately. At present no provider-specific live adapter is available, and the Live mode guard must remain in place.

### When a provider supplies credentials

1. **Record scope and approval first.** Identify the provider, supported requirement/workflow, organization and optional clinic scope, credential environment (sandbox or production), required API scopes, webhook/callback URLs, data exchanged, provider account owner, and approver. Confirm the provider account, terms, consent basis, allowed destinations, rate limits, retention and support/escalation contacts.
2. **Use sandbox credentials first.** Ask for test credentials and test recipients/accounts wherever the provider offers them. Separate sandbox and production secrets. Do not make real charges, send patient messages, publish content, or create external orders during development.
3. **Store secrets safely.** Enter credentials only through the authorized encrypted integration settings or the deployment secret manager after its access controls are reviewed. Never place credentials in source code, migrations, fixtures, logs, screenshots, tickets, chat, or committed `.env` files. Do not copy real values into this document. Verify that screens and audit/execution logs mask values. Restrict access and define rotation/revocation ownership.
4. **Implement the provider adapter.** Keep provider calls out of controllers and views; route operations through `IntegrationManager` and a provider-specific service. Use TLS, bounded connect/read timeouts, least-privilege scopes, input/output validation, safe error mapping and credential/PII redaction. Use provider idempotency keys for mutations; retry only documented transient failures and never blindly retry an uncertain payment or publication.
5. **Secure callbacks/webhooks.** Verify signatures over the raw request body with the provider secret, enforce timestamps/replay limits where supported, reject invalid or unknown events, and persist event IDs under a uniqueness constraint before applying business changes. Make duplicate and out-of-order event handling explicit. Never treat a browser redirect or client-supplied success status as trusted settlement evidence.

### Required validation before enabling Live

- **Automated tests:** cover success, pending, permanent failure, invalid/expired credentials, timeout, provider 4xx/5xx and rate limiting; idempotency under duplicate and concurrent requests; safe transient retry; organization/clinic isolation; authorization denial; and sanitized audit/error records. Assert that Disabled performs no provider call and Simulation never changes a real ledger, sent/delivered state, or publication state.
- **Provider-specific behavior:** payments must reconcile exact integer-minor-unit amounts, currency, patient/visit/invoice, provider transaction IDs, duplicate settlement, refunds and signed webhook replays. Messaging must enforce consent, approved templates, permitted frequency and opt-out, and must not send clinical data unnecessarily. Publishing must honor approval and target-account permissions and expose per-target results. Commerce must reconcile order, payment, cancellation/refund and inventory effects without duplicate records. Analytics/storage must minimize personal data and keep private documents on private storage.
- **UI and RBAC:** sign in with each intended role; exercise every relevant menu, route, action and error state; verify patient/clinic/organization boundaries server-side; confirm pending, failure, retry, success and disabled labels are truthful; verify no secret is returned to the browser.
- **Isolated UAT:** use a separate test database, synthetic records and provider sandbox. Exercise the complete browser workflow from initiation through callback/reconciliation and recovery. Confirm the actual provider sandbox received only the intended synthetic operation. Do not claim live validation from mocks or local simulation.
- **Operational checks:** verify secret backup/rotation/revocation, callback TLS/allowlists, queue health, monitoring/alerting, audit retention, support ownership, rate limits, incident response and a tested disable/rollback procedure.

### Fix-and-release gate

If any security, tenant-isolation, duplicate, financial, consent, reconciliation, or recovery criterion fails, keep the integration Disabled (or sandbox-only), record the defect and root cause in `KNOWN_ISSUES.md`, fix it, add a regression test, and rerun the focused tests, full relevant suite, and affected browser UAT. Re-review the change and all acceptance criteria before enabling Live. A production smoke test that could charge, message, publish, or create a real order requires explicit authorization and a designated test account; otherwise do not perform it. If an unintended external action occurs, disable the integration, preserve redacted evidence, notify the designated owner, and follow the incident procedure.

For each provider, record the adapter/version, configured scope, credential environment (never the credential value), approvals, webhook checks, test commands/results, browser/UAT evidence, open defects, rollback owner, and the actual status in `INTEGRATION_STATUS.md`, `TEST_RESULTS.md`, `SECURITY_REPORT.md`, and the relevant requirement row. Do not mark a requirement VERIFIED until all mandatory acceptance criteria pass.

## Database and migrations

- `2026_12_27_000001_create_integration_management_tables.php` creates configuration and execution-history tables, organization/clinic constraints, scoped uniqueness and lookup indexes.
- `2026_12_27_000002_add_integration_management_permission.php` grants the new permission to existing organization Super Admin roles.
- `2026_12_27_000003_add_last_simulation_at_to_integration_configurations.php` distinguishes simulated activity from actual provider success.
- `2026_12_27_000004_add_payment_simulation_records.php` marks new gateway links as live/simulated and creates isolated payment-simulation records.
- `2026_12_27_000005_add_patient_order_simulation_attempts.php` adds separate retry attempt counts for product-order payment and refund simulation.
- The migrations were applied to isolated SQLite browser-UAT databases and run in the in-memory automated suite. The configured local MySQL database was not modified.

## Important limitations / next work

Patient treatment checkout, product-order payment/refund, product-order e-commerce sync, opted-in campaign queue/simulation, follow-up reminders and consultation summaries now resolve mode through `IntegrationManager`. Campaign reads and queue operations respect clinic-scoped memberships; consent and opt-out are rechecked before simulation. Disabled and production email paths do not send. The product-order flow is a local application workflow plus synthetic provider history, not a live e-commerce adapter; publishing workflows still need implementation. No provider-specific live adapter is available; payment reconciliation and webhook processing fail closed, and a legacy non-simulated open link continues to block cash collection until it can be safely reconciled.

A simulated success must not be presented as a paid invoice, collected cash, delivered message, published post or settled transaction. Treatment checkout uses a separate simulation table; product-order UI explicitly states that no payment/refund was settled and leaves real settlement timestamps null. Finance exports and actual visit balances remain unchanged.

Keep the Laravel `APP_KEY` confidential and backed up; encrypted integration settings are unreadable without it. Rotate it using a planned re-encryption procedure, not by changing the key casually.

## Verification

- `php artisan test --filter=IntegrationManagementTest`: 10 passed, 63 assertions.
- Latest full in-memory SQLite suite: 117 passed, 953 assertions, 0 failures.
- Browser UAT: synthetic patient visit checkout and product order were tested on isolated SQLite. Product order payment/refund displayed simulated states; the order had null actual settlement timestamps, no `visit_payments` entry, and patient access to Integration Settings returned 403. No provider request or real payment was made.
- Messaging validation is recorded in `TEST_RESULTS.md`; it covers clinic-scoped recipients, disabled modes, retry behavior, transactional job suppression and isolated authenticated browser UAT. No external message was sent. Synthetic logins were invalidated and isolated servers/databases were stopped/removed.
