# Production Readiness

Status: NOT READY FOR PRODUCTION.

## REQ-029/030 social video publication update — 2026-12-27

The local workflow now enforces private drafts, rights confirmation, a different reviewer, tenant/clinic authorization and audited per-target state. Website publication uses the configured public storage disk. YouTube and Instagram remain simulation-only; no live adapter, account/channel mapping, provider response or external publication exists. The upload checks MIME and a 50 MB limit but not media codec/duration; browser UAT used a synthetic container signature, not playable frames. Production release requires valid-media playback testing, provider-specific adapters/credentials and policy validation, delivery receipt handling, security review, authorized live acceptance and configured storage/domain validation. Migration 000006 has only been tested on isolated SQLite and has not been applied to configured MySQL.

## Messaging integration update — 2026-12-27

Campaign queue/simulation, consultation-summary jobs and follow-up reminder jobs use the central integration control. Local/testing is synthetic only; Disabled or non-simulation operation sends no message. Clinic scope and consent/opt-out checks are enforced and automated/browser-tested. Production email/SMS/WhatsApp delivery remains unavailable pending reviewed provider adapters, credentials/authorization, provider template/frequency approval, monitoring, retention and operational failure handling. No external message was sent.

## Payment integration update — 2026-12-27

Patient treatment-payment checkout now uses centralized Disabled/Simulation controls. Local/testing simulation outcomes are stored separately from actual visit payments and do not clear balances or enter collections. All Razorpay HTTP checkout, reconciliation and webhook handling is disabled; legacy non-simulated links block cash collection. A reviewed live adapter, signed webhook handling, reconciliation policy and authorized credentials are required before online payments can be activated. Migration 000004 is applied only to isolated SQLite UAT/test databases and has not been applied to configured MySQL. No real payment or external request was made.

Patient product orders now have a separately labeled local simulation path for payment/refund and synthetic e-commerce sync. Simulated order statuses keep real settlement timestamps null and are excluded from the visit-payment ledger. This does not implement live e-commerce sync or payment settlement; provider adapters, webhook/reconciliation behavior and production authorization remain release blockers. Migration 000005 was tested only on isolated SQLite.

## Current CMS release audit — 2026-12-26

CMS automated coverage is green at 73 tests / 631 assertions. Implemented CMS capabilities include tenant-scoped content, revisions/rollback, media upload/update/delete protection, page presets, theme publication, reviews, visibility, public branding/theme rendering, robots.txt and sitemap endpoints. Browser UAT has not been executed. Live provider verification is blocked pending credentials and authorization. Production deployment remains NOT READY until browser/UAT, configuration checks, backup/restore validation, security review, and provider verification are complete.

The app has an applied SaaS tenant foundation and a partially implemented appointment request, confirmation, check-in and doctor notification flow. Automated tests pass in isolated SQLite memory and Vite builds. Remaining work includes most of the 43 functional requirements, privileged MFA, full module RBAC, browser/UAT workflows, dependency audit, production deployment hardening, operational monitoring, backup/restore validation and recovery procedures. Do not use this status as approval for production deployment.

Reminder slice update: five-day email reminders, delivery logging and expiring patient action links are implemented and isolated-tested. Production readiness remains NOT READY: SMTP/provider delivery and monitoring are not configured, provider availability and collision checks are absent, and browser/UAT remains outstanding.

Patient database update: clinic-scoped profiles and appointment linkage are implemented with tenant constraints and role checks. Historical appointment rows have not been automatically reconciled to profiles; staff can link current pending requests by patient number. Patient identity matching/merge, patient self-service access and production/UAT privacy review remain outstanding.

Lead workflow readiness update: database-only lead alerts are covered by isolated tests, and no live email/SMS/WhatsApp is sent. Production still needs tenant website-domain administration, primary/backup caller configuration, alert delivery monitoring, retention rules and user acceptance testing.

### Session and release hardening

Laravel auth.session validates protected sessions after password changes. Workspace roles are checked against the requested organization. Password reset requests return a uniform message. PHPUnit forces SQLite memory and TestCase checks configuration before database refresh. AuthenticationAndTenantRoutesTest covers stale logins, expired tokens and generic reset responses. DeploymentCheckTest covers unsafe settings and secret redaction.

vendor/bin/phpunit passed 52 tests and 414 assertions with zero failures or skips. composer audit --locked --format=summary and npm.cmd audit --audit-level=high reported zero advisories. php artisan deployment:check correctly returned 1 on local XAMPP with seven configuration failures covering environment, debug, HTTPS, cookie security, session encryption, MySQL password and mail transport. No production deployment or live provider validation. Production remains blocked pending the release checklist and outstanding product requirements.
### Staff MFA

Migration 000015 adds users.mfa_secret (encrypted), mfa_step and mfa_recovery (hashed single-use codes). Apply before enabling the new routes. Production requires time-based authenticator verification for any active non-patient role. STAFF_MFA=true enables the same policy locally. Enrolled users must verify in all environments. Dashboard Account security opens /account/mfa. Save the eight recovery codes during enrollment. Preserve the application encryption key and synchronize server clocks.

AuthenticationAndTenantRoutesTest covers direct access, enrollment, replay rejection, recovery and auditing. After Composer autoload generation completed, vendor/bin/phpunit passed 53 tests and 434 assertions with zero failures or skips. Migration applied to local MySQL. Physical authenticator and browser UAT, recovery after loss of all codes, and production deployment remain outstanding.
### REQ-013 to REQ-015 cash counter

Migration 000016 applied locally. visit_payments links a completed visit to its clinic and patient with a composite key. Payments in the workspace requires payments.view and posting also requires payments.collect. Existing front-desk and super-admin roles receive both. New custom roles require explicit grants. The ledger records integer paise, a clinic cash account, a UTC timestamp and a receipt snapshot. Each visit accepts one full cash payment. Daily totals default to Asia/Kolkata unless organization settings specify billing_timezone.

PatientDirectoryTest covers duplicate and conflicting amounts, receipt access, clinic isolation and daily cash totals. SQLite vendor/bin/phpunit passed 54 tests and 456 assertions without failures or skips. Browser printing, concurrent MySQL posting, fee approval, refunds, split payments, gateway reconciliation and formal day closure remain open. No real payment was processed.

## Visitor reviews — acceptance remaining, 2026-12-27

No migration or provider integration required. Before production acceptance, exercise guest submission, admin approval/hide/reject, CSRF failures and mobile/desktop layouts in a browser. Validate MySQL concurrent identical posts and deployment rate-limiter configuration under load. Existing configured testimonials remain a public fallback when no database reviews are published. No browser automation tool was available for this task; no production deployment was performed.

Blog readiness: local homepage/blog/detail routes and tenant guide editing pass focused tests and HTTP smoke checks. REQ-027 remains PARTIALLY IMPLEMENTED because article draft/review/publish history is not implemented. Complete that lifecycle and perform authenticated CMS browser UAT before claiming full blog workflow readiness. Live social providers remain blocked pending adapters and authorization.
