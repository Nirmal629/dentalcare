# Database Schema Assessment

## Applied schema

- `counter_payment_simulations`: local/testing simulated counter outcomes with one row per visit, unique synthetic reference, amount in paise, integration execution and tenant/clinic/patient/visit composite foreign key. It is separate from `visit_payments` and financial totals. The additive migration was applied to the confirmed local MariaDB database on 2026-12-29.
- `payment_day_closings.combined_paise`: the net daily total is signed BIGINT because a refund-only day can be negative even though each collected/refunded amount is nonnegative. Migration `2026_12_29_000002_allow_negative_payment_day_net.php` was applied to isolated and configured local MariaDB; the local table had zero closing rows before and after migration. Historical production reconciliation remains an operational gate.
- `editorial_articles`: organization/clinic-scoped private article drafts with author, independent reviewer, `draft`/`pending_approval`/`approved`/`rejected`/`published` state, timestamps, review notes and tenant-unique slugs. Composite foreign keys constrain clinic and author/reviewer membership. Migration `2026_12_29_000003_create_editorial_article_workflow.php` applied to isolated SQLite and configured local MariaDB on 2026-12-30; Doctor roles receive draft/view grants and Super Admin roles receive review/publish grants.
- `users`: authenticated accounts, password reset fields, `must_change_password`.
- `organizations`, `clinics`: tenant hierarchy; clinic slug unique within organization.
- `roles`, `permissions`, `permission_role`, `organization_user`: organization roles, permission catalog/grants and active membership with optional clinic scope. Composite foreign key protects organization/clinic consistency.
- `security_audit_logs`: actor, action, subject, metadata and IP; organization scoped.
- `appointment_requests`: consent timestamp, preferred date/time, status, handler, assigned doctor, confirmation and check-in timestamps; organization/clinic scoped. Nullable `booking_duration_minutes` and `booking_timezone` snapshot booking policy; legacy null duration uses 30 minutes. Migration applied locally on 2026-12-29.
- `patients`: organization/clinic scoped patient number, name, phone, email and status; no clinical notes are stored here. Appointment requests link with a composite tenant/clinic foreign key.
- `leads`, `lead_call_logs`: consented website enquiries, source URL, caller assignment/status, append-only call outcome notes and selected clinic; organization and clinic/user relationships use composite tenant constraints.
- `notifications`: Laravel database notifications; doctor receives check-in event.
- Existing Laravel cache, jobs and sessions tables remain configured.

The original Tranche 01 snapshot reported sixteen migrations and predates the later booking, invoice and ledger tables. Current migrations through `2026_12_29_000002` are applied to configured local MariaDB. No destructive schema operation was run for the counter or signed-net additions.

## Integration management — 2026-12-27

Three incremental migrations add `integration_configurations` and `integration_executions`, grant `integrations.manage` to organization Super Admin roles, and add `last_simulation_at`. Configuration records are unique by organization, scope key (`organization` or `clinic:{id}`) and provider key; clinic scope has a composite organization/clinic foreign key. Encrypted provider settings are stored as long text. Execution rows retain sanitized operation/result metadata, simulation marker, retryability, synthetic reference, actor and timestamps. Lookup/history indexes cover organization/provider/time and organization/status/time.

Migration `2026_12_27_000004_add_payment_simulation_records.php` adds `mode` and `is_simulated` to `gateway_links` and creates `simulated_payment_transactions`. Each simulation transaction is unique per gateway link, references its integration execution and tenant-scoped completed visit, and stores amount, status, synthetic receipt reference and timestamp. Simulated rows are separate from `visit_payments` and are excluded from cash totals, receipts and day close. The gateway migration default leaves existing links non-simulated.

Messaging outboxes remain separate from provider execution. `message_outbox` retains consented campaign queue state, attempt/retry information and a synthetic outcome; `consultation_message_outbox` tracks transactional summary status; `appointment_reminder_deliveries` records reminder attempts and status. Simulation updates these statuses and creates `integration_executions` without setting an actual sent timestamp or writing a payment/collection record. Recipient and consent eligibility is rechecked before campaign simulation.

The four integration-management/payment-simulation migrations were applied to isolated SQLite UAT databases and are exercised by the in-memory suite. The patient-order-attempt migration is also covered by those isolated databases and tests. None of these migrations were applied to configured local MySQL.

## Patient product orders and simulation attempts

`patient_orders` and `patient_order_items` persist tenant-, clinic- and patient-scoped product orders with integer-paise amount snapshots, a checkout idempotency key, stock reservation expiry, invoice/credit references and sandbox payment reference. The order service records stock movements and audit events transactionally. Migration `2026_12_27_000005_add_patient_order_simulation_attempts.php` adds independent payment/refund attempt counters for synthetic retries. Synthetic statuses are `simulated_paid` / `simulated_refunded`; actual `paid_at` and `refunded_at` remain null, and product orders are not inserted into `visit_payments`. The UAT browser database and automated test databases were isolated SQLite; this migration has not been applied to configured MySQL.

## REQ-029/030 social video publishing

Migration `2026_12_27_000006_create_social_publishing_workflow.php` adds `social_posts` and `social_publication_targets`. Posts retain organization/clinic ownership, creator, separate approver, consent confirmation, descriptive content, a private video path, lifecycle timestamps and a unique tenant slug. Composite foreign keys constrain both tenant and clinic ownership. Target rows are unique by post/target and retain per-target status, attempt count, simulation marker, provider reference, public destination/path, sanitized error and attempt/completion timestamps. Row locks and the unique target constraint make repeated publication requests idempotent; authorized retry operates on one unfinished target.

Uploaded source video is kept on Laravel's private `local` disk. Only an approved website target copies the video to the public disk, and the public blog queries only completed website targets for the current mapped website organization. `youtube` and `instagram` target rows are connected to `IntegrationManager` in simulation mode only and record `external_request_made=false`; no live adapters or provider credentials are available. The migration and browser workflow have been exercised on isolated SQLite only, not configured MySQL.

## Consultation records

`consultations` stores one record per appointment request (`appointment_request_id` unique), organization, clinic, assigned doctor, diagnosis, recommendations, medicine notes, structured prescription items, treatment items, completion state and timestamp. Indexes support organization/doctor and organization/clinic views. Clinical content is intentionally excluded from security audit metadata. Prescription items are stored on the consultation, not as separate prescription entities.

## Follow-up appointment request

Appointment requests now have `request_type` (`standard` or `follow_up`) and an optional self-referencing parent request. A follow-up is linked to its completed visit's request and begins `pending`, with explicit consent timestamp, preferred date/time, clinic and assigned doctor. A composite index supports doctor follow-up queues. Confirmation remains a Front Desk action; no slot reservation or collision enforcement exists.

Follow-up requests also hold reminder action/time and token version state for one-time patient self-service actions. `appointment_reminder_deliveries` records organization, request, reminder type, channel, scheduled date, status, attempt count, queue/attempt/sent timestamps and a non-sensitive error code. A unique appointment/type/channel/date constraint provides idempotency. Stale `sending` records become `unknown` instead of being automatically retried because transport outcome may be uncertain.

Patient profiles are created manually or from appointment details when an authorized staff member confirms a request. Staff can explicitly link an appointment to an existing profile in the same clinic. No automatic identity merge is performed. Historical requests created before this migration remain unlinked until staff reconciles them.

### REQ-033 through REQ-035 ? clinic caller preferences

Super Admins with leads.view and leads.manage can update their permitted clinics from Leads > Automatic caller assignment via PUT /workspace/{organization}/leads/routing/{clinic}. Organization.settings.lead_routing stores ordered caller IDs by clinic. No migration required. New enquiries use the first eligible caller or the shared queue. Eligibility depends on active membership, clinic, role and both permissions. This resolves the caller settings portion of OD-007. Website domain administration remains open.

LeadPipelineTest covers fallback after clinic reassignment, notification exclusion, unauthorized settings changes and invalid clinic selection. SQLite in memory, vendor/bin/phpunit --stop-on-failure, 48 passed, 379 assertions, zero failed or skipped. Browser UAT and concurrent MySQL requests remain unverified.
### Website analytics (REQ-028, 037, 038, 039)

Migration 000014 adds website_events with unique tenant/event IDs. POST /website/events requires consent, CSRF and a signed page URL. The shared footer opts in to link clicks and views. Reach estimates distinct monthly session hashes. Organization-wide Super Admins see /superadmin reports and can PUT /superadmin/analytics to audit changes to the 20% default threshold and time zone for future events. Unmapped hosts only fall back for one unconfigured tenant.

LeadPipelineTest covers duplicate submissions, invalid signature, consent, role denial, tenant totals and threshold changes. SQLite in-memory vendor/bin/phpunit passed 49 tests and 397 assertions with no failures or skips. Vite production build passed and MySQL migration applied. Browser UAT, retention policy and production traffic quality remain open.

## Public website CMS datasets — 2026-12-26

No schema migration was needed. Existing `clinic_content` records hold organization ID, optional clinic ID, unique content key, JSON content, publication status and updater. Public-site bootstrap records use `site.homepage`, `site.pages`, `site.clinic`, `site.navigation` and `site.copy`; the latter holds shared public headings, labels, form copy and accessibility text. Website branding uses `site.logo`, `site.favicon`, `site.icon_192`, `site.apple_touch_icon` and `site.shortcut_icon`. The JSON `value` preserves nested configuration types. Existing `clinic_content_revisions` stores a copy of each CMS save. CMS media remains in `cms_media` with public storage paths and required alt text.

`cms:backfill-static {organization-slug}` inserts missing baseline records, merges newly added `site.copy` defaults, and imports legacy bundled website images into tenant-scoped `cms_media` rows. It preserves saved copy/content edits; image path conversion is limited to known local public image assets and produces content revisions. `cms_media` stores metadata, tenant ownership and public-disk storage paths; image bytes are stored on the configured public filesystem, not in MySQL. The public website uses `storage/...` references resolved through Laravel's public storage link. Public runtime reads published organization-level snapshots only; the local host mapping is stored in `organizations.settings.website_domains`. No patient or appointment data was altered by this website-content work.
### Staff MFA

Migration 000015 adds users.mfa_secret (encrypted), mfa_step and mfa_recovery (hashed single-use codes). Apply before enabling the new routes. Production requires time-based authenticator verification for any active non-patient role. STAFF_MFA=true enables the same policy locally. Enrolled users must verify in all environments. Dashboard Account security opens /account/mfa. Save the eight recovery codes during enrollment. Preserve the application encryption key and synchronize server clocks.

AuthenticationAndTenantRoutesTest covers direct access, enrollment, replay rejection, recovery and auditing. After Composer autoload generation completed, vendor/bin/phpunit passed 53 tests and 434 assertions with zero failures or skips. Migration applied to local MySQL. Physical authenticator and browser UAT, recovery after loss of all codes, and production deployment remain outstanding.
### REQ-013 to REQ-015 cash counter

Migration 000016 applied locally. visit_payments links a completed visit to its clinic and patient with a composite key. Payments in the workspace requires payments.view and posting also requires payments.collect. Existing front-desk and super-admin roles receive both. New custom roles require explicit grants. The ledger records integer paise, a clinic cash account, a UTC timestamp and a receipt snapshot. Each visit accepts one full cash payment. Daily totals default to Asia/Kolkata unless organization settings specify billing_timezone.

PatientDirectoryTest covers duplicate and conflicting amounts, receipt access, clinic isolation and daily cash totals. SQLite vendor/bin/phpunit passed 54 tests and 456 assertions without failures or skips. Browser printing, concurrent MySQL posting, fee approval, refunds, split payments, gateway reconciliation and formal day closure remain open. No real payment was processed.
### REQ-011 patient billing foundation

Migration 000017 applied locally. Patient profiles store portal_user_id with one link per clinic and account. PatientDirectoryController requires patients.view and patients.manage plus explicit identity confirmation to link or revoke an active patient login. VisitPaymentController requires payments.view and payments.collect to issue a fixed appointment charge in paise. The patient dashboard lists linked charges and recorded cash payments. The general workspace now checks appointments.view before querying recent visits.

PatientDirectoryTest covers ownership, staff-account rejection, revocation, payment amount mismatch and workspace privacy. SQLite vendor/bin/phpunit passed 55 tests and 481 assertions without failures or skips. Online payment, invoice corrections, browser UAT and operational identity checks remain outstanding.
## Visitor reviews — 2026-12-27

No migration or existing-database mutation was needed for this change. Existing cms_reviews fields store display_name, rating, review_text, reviewed_on, source_label=Website visitor, consent_confirmed=true, organization_id and nullable clinic_id. Guest submissions always have pending/draft status and no updater. Existing organization/clinic/publication index is retained. Moderation audit records contain status transitions and record identifiers, without review text. Row locks are used for submission deduplication and moderation; production MySQL concurrency has not been load-tested.

## 2026-12-30 financial workflows REQ-019, REQ-024, REQ-036, REQ-043
Implemented local counter discounts and consolidated accounting export. Migration 2026_12_30_100000 applied locally adds discount_points and discount_paise with zero defaults to visit_payments and product_invoices. Organization-wide loyalty managers set eligible bill types, inclusive dates, conversion and cap. Discounts are opt-in, require collection and loyalty management grants and positive remaining cash. Redeem at payment instead of standalone deductions. Refund restores product points. Existing earning uses net visit receipts. Product tax applies after discount. Doctor share uses net visit cash rounded half up to paise with configured doctor membership validation. No payout or live rate change.
Daily finance report and GET /workspace/{organization}/finance/export require payments.view and export also requires payments.export. CSV includes local dates, clinic, visit, references, channel, product tax, discounts, shares and signed totals. Credit uses refund date. Blank tax or share rate indicates no recorded allocation. No separate treatment tax breakdown exists. Audit stores report scope and digest.
Initial isolated SQLite run had 24 passes and one test session redirect. After clearing session between roles, php artisan test --filter=ConsolidatedBillingTest passed 2 tests / 23 assertions including export denial, credit reconciliation, discount cap and share limits. Blade cache and Vite build passed. Browser and concurrent MySQL acceptance pending. Accountant approval of tax basis, filing columns and credit rules and owner approval of offer and split rules remain pending. PARTIALLY IMPLEMENTED.

## User international phone — 2026-12-31
Added nullable users.phone via additive local migration 2026_12_31_100000_add_user_phone. New admin-created users, updates, public patient registrations and initial organization-admin provisioning require +country-code phone strings, normalized by removing spaces/parentheses/dots/hyphens. Admin provisioning accepts --phone or prompts. User List displays/searches phone and edit modal captures it. Patient registration stores the number in account/profile; account updates synchronize the linked patient profile and audit the changed field. Shared-account identity restrictions retained. Existing users remain intact without fabricated numbers, with missing numbers shown as Phone required. No SMS verification is claimed.
Validation: first migration syntax issue corrected before successful local application. Registration and auth suite subsequently ran 36 passed / 1 failed because one clinic-isolation fixture lacked the newly required phone. Corrected that fixture and final focused run passed 5 tests / 36 assertions. Phone normalization, missing country code rejection, patient registration, clinic isolation and user phone persistence covered. Pint and Blade cache passed. Browser visual acceptance pending.
