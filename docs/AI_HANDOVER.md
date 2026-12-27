# AI Handover

## Current state

Laravel application retains its existing architecture. All 43 supplied requirement IDs and wording are captured in `PRODUCT_REQUIREMENTS.md`; the original DOCX is not in the repository.

## Last completed task

Campaign messages, consultation summaries and follow-up reminders now use the central integration mode. Campaign queueing/listing respects clinic-scoped membership and consent/opt-out status; simulation creates synthetic execution history and never sends email/SMS/WhatsApp. Disabled/non-simulation jobs fail closed. The template queue route was corrected to use its route-bound template ID. Full suite: 114 passed / 914 assertions; messaging-focused suite: 12 passed / 60 assertions. Authenticated browser UAT used only synthetic data in an isolated SQLite database; the campaign reached Simulated with no sent timestamp. The temporary account was invalidated and port 8199 stopped.

## Current task / next action

Continue by connecting commerce and publishing workflows to the central manager, then execute their focused tests and authenticated browser UAT on isolated data. Keep provider calls disabled until reviewed adapters and credentials are explicitly authorized. Address legacy real Razorpay links only through safe provider reconciliation; they currently block cash collection and reconciliation/webhooks return 503. Continue remaining assigned requirements without advancing statuses until acceptance criteria pass.

## Relevant files

- `app/Services/IntegrationManager.php`
- `app/Http/Controllers/IntegrationManagementController.php`
- `app/Models/IntegrationConfiguration.php`
- `app/Models/IntegrationExecution.php`
- `app/Models/GatewayLink.php`, `app/Models/SimulatedPaymentTransaction.php`
- `app/Http/Controllers/GatewayController.php`
- `app/Http/Controllers/MessageController.php`
- `app/Console/Commands/SimulateMessages.php`
- `app/Jobs/SendConsultationSummary.php`, `app/Jobs/SendFollowUpReminder.php`
- `database/migrations/2026_12_27_000004_add_payment_simulation_records.php`
- `config/integrations.php`
- `database/migrations/2026_12_27_000001_create_integration_management_tables.php` through `...000003...`
- `tests/Feature/IntegrationManagementTest.php`
- `docs/INTEGRATION_CONFIGURATION.md`

## Database / execution notes

All four integration/payment-simulation migrations were applied to isolated SQLite UAT/test databases and run by the in-memory test suite. They have **not** been applied to configured local MySQL. Never use destructive migration commands. Latest full command: `php artisan test` — 114 passed, 914 assertions. Messaging targeted: `php artisan test --filter="MessageManagementTest|SandboxCampaignTest|AppointmentReminderTest|ConsultationSummaryDeliveryTest"` — 12 passed, 60 assertions.

## Known blockers

Live provider adapters and credentials are unavailable. Payment and messaging simulation are connected; commerce and publishing still need central-mode integration. The local website also has no authorized active clinic/availability configuration.
