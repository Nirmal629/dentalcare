# AI Handover

## Current state

Laravel application retains its existing architecture. All 43 supplied requirement IDs and wording are captured in `PRODUCT_REQUIREMENTS.md`; the original DOCX is not in the repository.

## Last completed task

REQ-029/030 now have an organization/clinic-scoped approved-reel workflow. Uploaded videos remain private until a different authorized user approves; the approved reel creates one YouTube, Instagram and website target with independent status/retry history. YouTube and Instagram are simulation-only with explicit no-external-request outcomes; website publication is local and public blog routes expose only successfully published website targets. Full suite: 121 passed / 1,015 assertions; `SocialPublishingTest`: 4 passed / 62 assertions. Authenticated browser UAT covered draft upload, review, separate approval, fan-out outcomes and public video HTTP 200 using isolated SQLite and synthetic content. The browser signed out, server stopped and exact temporary test files were removed. No external publication occurred.

## Current task / next action

Continue the next incomplete assigned requirement tranche only after checking the source requirements and progress records. REQ-029/030 remain PARTIALLY IMPLEMENTED until reviewed YouTube/Instagram adapters, provider channel/account configuration, delivery receipts and production UAT are available. Commerce provider settlement/reconciliation and live payment remain unavailable. Keep provider calls disabled until reviewed adapters and credentials are explicitly authorized. Address legacy real Razorpay links only through safe provider reconciliation; they currently block cash collection and reconciliation/webhooks return 503. Do not advance unrelated requirements without an explicit tranche assignment.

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

The integration/payment-simulation, patient-order-attempt and social publishing migrations were applied to isolated SQLite UAT/test databases and run by the in-memory test suite. They have **not** been applied to configured local MySQL. Never use destructive migration commands. Latest full command: `php artisan test` — 121 passed, 1,015 assertions. Social publishing targeted: `php artisan test --filter=SocialPublishingTest` — 4 passed, 62 assertions.

## Known blockers

Live provider adapters and credentials are unavailable. Payment/messaging and patient product-order simulations are connected; social publishing supports website publication but keeps YouTube/Instagram simulated. The local application website's production domain configuration, broader active-clinic/availability acceptance and remaining requirements are still open.
