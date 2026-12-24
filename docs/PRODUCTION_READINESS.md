# Production Readiness

Status: NOT READY FOR PRODUCTION.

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