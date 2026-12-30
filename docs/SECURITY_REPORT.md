# Security Report — SaaS Foundation

## Implemented and tested

- Organization, clinic, role, permission, role-permission and organization-user tables.
- Composite foreign key prevents membership from referencing a clinic owned by another organization.
- Permission lookup requires active membership in the requested organization and a role owned by it or the global catalog.
- Session login/logout, per-email/IP attempt throttling, session regeneration/invalidation and active-membership workspace guard.
- Clinic settings routes require the `clinics.manage` permission server-side. Cross-tenant organization URLs return 404 and missing permission returns 403.
- CLI provisioning command creates an organization-scoped first Super Admin without public registration.
- Synthetic multi-organization tests cover permission denial and clinic ownership integrity.

## Outstanding

- Password reset and MFA workflows are implemented; production configuration, physical authenticator recovery and broader session-revocation operations remain to be verified.
- User/role management and audit screens exist. Fine-grained permissions are implemented for selected modules, but full authorization coverage and role-assignment review remain incomplete.
- Fine-grained policies for all business actions, clinical files and every module are not yet complete.
- Tenant isolation must be enforced on every future query and command. The current foundation does not provide complete business-record isolation.
- Platform provisioning and support access need a documented secure workflow.

This is not production-ready authentication or authorization.

## Payment simulation security update — 2026-12-27

Patient checkout routes require authentication and the patient workspace role; link access is further constrained to the patient's active profile, organization, clinic and completed visit. Simulation requires the central integration configuration to be enabled in local/testing. Each link has at most one separate simulation transaction, and retries update that transaction while preserving individual integration execution records. No simulated result enters the actual visit ledger, receipt, cash total or day close. The staff Payments route independently denies the Patient role (403).

Direct outbound HTTP calls were removed from `GatewayController`. Live checkout is unavailable; reconciliation and webhook routes fail closed with 503. Existing non-simulated open links continue to block cash collection rather than being cleared without provider verification. Automated tests cover ownership, disabled mode, idempotent replay, actual-ledger exclusion, cash availability with simulation links, and no outbound request for legacy gateway routes. Browser UAT used only synthetic data. Live adapter, security review and MySQL migration execution remain outstanding.

## Messaging integration security update — 2026-12-27

Campaign recipient listing/queueing is scoped to the active organization membership's clinic, and patient-scoped preferences are resolved only against patients in that organization/clinic. Consent, opt-out, active clinic and approved-template checks are revalidated before simulation. Outbox operations use locks and the existing unique recipient/template key; delivery history contains synthetic references and operation/scope metadata, not message body, contact destination or credentials. Consultation and reminder jobs use the central email mode and do not invoke a mail transport: local/testing outcomes are marked simulated with no sent timestamp, and Disabled/non-simulation paths stop without sending. Focused automated tests and authenticated browser UAT used synthetic records only. Live messaging adapters, provider consent/template policy, frequency enforcement, retention and delivery monitoring remain unverified.

## REQ-029/030 video publication security update — 2026-12-27

Publishing routes require authenticated active organization membership and `clinics.manage`; every staff query/action is organization-scoped and clinic-scoped memberships are filtered server-side. Source videos stay on private local storage and are streamed only through the authorized route with `no-store` and `nosniff`; only reviewer-approved website targets are copied to public storage. A draft author cannot approve their own post. Publication and target retry use row locks, unique post/target constraints and audit records. YouTube/Instagram execute through simulation-only central controls with `external_request_made=false`; no live provider call exists.

Automated security tests cover role denial, foreign clinic access, private/unpublished media, self-approval denial, duplicate publication and target retry. Browser UAT used synthetic content and isolated SQLite. Remaining review items: confirm provider-specific video constraints and content/consent policy, test a valid playable media file, configure production private/public storage and domains, apply/review migration 000006 on the deployment database, and perform a full production security review before any live publication.

## REQ-027 editorial workflow security update — 2026-12-30

Editorial routes require active organization membership and server-side `editorial.view`, `editorial.draft` or `editorial.review` permissions. Article queries and writes include organization and current clinic scope; the database enforces organization/clinic and organization/member foreign keys. Authors may update only their own draft/rejected content, cannot review their own submission, and cannot publish unless they were the approving reviewer. State changes are transactionally locked and audited; public queries expose only published records. Automated and isolated browser tests verified Doctor, Super Admin and Front Desk behavior and public privacy. Clinical claim validation, owner acceptance and production review remain outstanding.

## Appointment workflow update — 2026-12-25

Appointment request list, update and check-in verify organization membership and clinic scope. Confirmation requires an active doctor membership in the organization and clinic match (or an organization-wide doctor). Check-in accepts only confirmed assigned requests, takes a row lock, records actor/time, creates a database notification for the assigned doctor and records an audit event. Automated coverage includes cross-organization and cross-clinic denial plus wrong-clinic doctor assignment. MFA is implemented; administrative session revocation and production enrollment remain outstanding. Synthetic browser UAT now includes patient denial of staff Payments.

Consultation records require the Doctor role, active organization membership, `consultations.manage`, exact appointment assignment to the signed-in doctor, and the current clinic scope. Cross-organization and out-of-scope appointments return 404. Prior history is restricted to the doctor's current clinic scope. Writes lock the appointment row and enforce a unique consultation per request. Audit metadata excludes diagnosis and other clinical text. Consultation pages and route rendering have automated isolated SQLite tests; broader production privacy review remains outstanding.

Follow-up requests are created only when the doctor records patient agreement. Creation/update is within the locked consultation transaction, uses the original organization and clinic, retains the assigned doctor, and records consent and an audit event without patient contact details in audit metadata. The request remains pending for staff confirmation; availability/collision checks are not implemented.

Patient follow-up actions use expiring relative signed URLs, verify organization/request/type/version/status, lock the appointment request and apply each action once. Cancellation and reschedule outcomes are audited without storing clinical details. Reminder eligibility requires recorded consent and a patient email; the reminder template contains appointment logistics only. Stale uncertain mail delivery is not automatically resent. Production mail transport and browser privacy review remain outstanding.

The shared dashboard hides the check-in action unless the organization role is Front Desk or Super Admin and the user has `appointments.checkin`. The route independently enforces the same roles and permission. Automated test covers the Super Admin path.

Patient directory security update: patient profile reads and writes have distinct `patients.view` / `patients.manage` permissions. Queries are restricted to the active organization and assigned clinic. Appointment links are checked in the controller and constrained by a composite database foreign key on organization, clinic and patient. Clinical history is shown only within an assigned doctor's consultation and filtered to prior visits assigned to that same doctor. Legacy appointments remain unlinked pending controlled reconciliation; automatic patient matching is intentionally absent.

Website leads require explicit contact consent and are stored under a clinic belonging to the resolved website tenant. Public submission is rate limited and includes a honeypot. Lead queue and detail access require `leads.view`, assignments/call logging require `leads.manage`, and clinic-scoped members cannot read other clinic leads. Callers can only log on unassigned/self-assigned records; Super Admin can manage the organization queue. Source attribution accepts only same-host referrers. Lead events are audited without copying message/phone into audit metadata. Database notifications expose contact details only to active Lead Executives and Super Admins. Domain mapping and primary/backup caller configuration still need an administrative workflow and security review.

### REQ-033 through REQ-035 ? clinic caller preferences

Super Admins with leads.view and leads.manage can update their permitted clinics from Leads > Automatic caller assignment via PUT /workspace/{organization}/leads/routing/{clinic}. Organization.settings.lead_routing stores ordered caller IDs by clinic. No migration required. New enquiries use the first eligible caller or the shared queue. Eligibility depends on active membership, clinic, role and both permissions. This resolves the caller settings portion of OD-007. Website domain administration remains open.

LeadPipelineTest covers fallback after clinic reassignment, notification exclusion, unauthorized settings changes and invalid clinic selection. SQLite in memory, vendor/bin/phpunit --stop-on-failure, 48 passed, 379 assertions, zero failed or skipped. Browser UAT and concurrent MySQL requests remain unverified.
### Website analytics (REQ-028, 037, 038, 039)

Migration 000014 adds website_events with unique tenant/event IDs. POST /website/events requires consent, CSRF and a signed page URL. The shared footer opts in to link clicks and views. Reach estimates distinct monthly session hashes. Organization-wide Super Admins see /superadmin reports and can PUT /superadmin/analytics to audit changes to the 20% default threshold and time zone for future events. Unmapped hosts only fall back for one unconfigured tenant.

LeadPipelineTest covers duplicate submissions, invalid signature, consent, role denial, tenant totals and threshold changes. SQLite in-memory vendor/bin/phpunit passed 49 tests and 397 assertions with no failures or skips. Vite production build passed and MySQL migration applied. Browser UAT, retention policy and production traffic quality remain open.
### Session and release hardening

Laravel auth.session validates protected sessions after password changes. Workspace roles are checked against the requested organization. Password reset requests return a uniform message. PHPUnit forces SQLite memory and TestCase checks configuration before database refresh. AuthenticationAndTenantRoutesTest covers stale logins, expired tokens and generic reset responses. DeploymentCheckTest covers unsafe settings and secret redaction.

vendor/bin/phpunit passed 52 tests and 414 assertions with zero failures or skips. composer audit --locked --format=summary and npm.cmd audit --audit-level=high reported zero advisories. php artisan deployment:check correctly returned 1 on local XAMPP with seven configuration failures covering environment, debug, HTTPS, cookie security, session encryption, MySQL password and mail transport. No production deployment or live provider validation. Production remains blocked pending the release checklist and outstanding product requirements.
### Staff MFA

Migration 000015 adds users.mfa_secret (encrypted), mfa_step and mfa_recovery (hashed single-use codes). Apply before enabling the new routes. Production requires time-based authenticator verification for any active non-patient role. STAFF_MFA=true enables the same policy locally. Enrolled users must verify in all environments. Dashboard Account security opens /account/mfa. Save the eight recovery codes during enrollment. Preserve the application encryption key and synchronize server clocks.

AuthenticationAndTenantRoutesTest covers direct access, enrollment, replay rejection, recovery and auditing. After Composer autoload generation completed, vendor/bin/phpunit passed 53 tests and 434 assertions with zero failures or skips. Migration applied to local MySQL. Physical authenticator and browser UAT, recovery after loss of all codes, and production deployment remain outstanding.
### REQ-013 to REQ-015 cash counter

Migration 000016 applied locally. visit_payments links a completed visit to its clinic and patient with a composite key. Payments in the workspace requires payments.view and posting also requires payments.collect. Existing front-desk and super-admin roles receive both. New custom roles require explicit grants. The ledger records integer paise, a clinic cash account, a UTC timestamp and a receipt snapshot. Each visit accepts one full cash payment. Daily totals default to Asia/Kolkata unless organization settings specify billing_timezone.

PatientDirectoryTest covers duplicate and conflicting amounts, receipt access, clinic isolation and daily cash totals. SQLite vendor/bin/phpunit passed 54 tests and 456 assertions without failures or skips. Browser printing, concurrent MySQL posting, fee approval, refunds, split payments, gateway reconciliation and formal day closure remain open. No real payment was processed.
### REQ-011 patient billing foundation

Migration 000017 applied locally. Patient profiles store portal_user_id with one link per clinic and account. PatientDirectoryController requires patients.view and patients.manage plus explicit identity confirmation to link or revoke an active patient login. VisitPaymentController requires payments.view and payments.collect to issue a fixed appointment charge in paise. The patient dashboard lists linked charges and recorded cash payments. The general workspace now checks appointments.view before querying recent visits.

PatientDirectoryTest covers ownership, staff-account rejection, revocation, payment amount mismatch and workspace privacy. SQLite vendor/bin/phpunit passed 55 tests and 481 assertions without failures or skips. Online payment, invoice corrections, browser UAT and operational identity checks remain outstanding.
Product cash invoices now use an organization-unique request key and a locked visit row to reject repeated or altered submissions. Existing invoice authorization remains scoped by organization and clinic. Concurrent MySQL requests and cashier reversal workflow still need operational validation.

### Local demo provisioning
DatabaseSeeder now runs only in local and testing environments, applies scoped role grants, generates independent random passwords without printing them, and links the synthetic patient account. Existing demo organizations are skipped. If an earlier version was run, review existing privileges and rotate those credentials before using that environment. No existing accounts were modified during this change.
## CMS security audit — 2026-12-26

CMS writes, revisions, media actions, reviews, and theme publication are organization-scoped and protected by authenticated membership plus `clinics.manage` where applicable. Media deletion checks CMS references and records an audit event. Public rendering uses published CMS content only and retains static fallback values. Browser security/UAT, production headers, private-media deployment verification, and live provider security review remain outstanding.

## Visitor reviews security � 2026-12-27

Guest POST uses web CSRF middleware, request validation, affirmative publication consent, a honeypot and throttle:3,10. Organization is resolved from the host; no visitor-supplied tenant/clinic/status/updater fields are accepted. Pending/draft reviews are excluded from public queries. Moderation enforces membership, clinics.manage and organization/clinic scope, rejects publishing an unapproved status, and writes status-only audit metadata atomically. Display name and text are escaped by Blade. No contact or medical fields are collected; form advises against sharing private details. Rate limiting/honeypot reduce basic spam and do not claim advanced bot prevention. SQLite feature coverage does not prove real MySQL locking under concurrent load.

## RBAC and sidebar repair � 2026-12-27
Confirmed local database defect: every built-in non-admin role in demo-endocare had almost the entire staff permission catalogue. The original writer of these grants is not established. Applied `php artisan rbac:repair-workspace-grants demo-endocare`: Patient 0, Front Desk 11, Doctor 3, Lead Executive 2, SEO Executive 2, Accountant 2 grants. Transactional security audit entries preserve before/after keys. Custom roles and Super Admin grants are preserved. Runtime authorization reads database membership/role/permission relationships, requires role organization equality, and denies staff permissions for patient roles even when erroneously attached. No runtime grants are read from config. Built-in seed assignment now uses an explicit permission-key filter.
Sidebar construction now uses the database membership role consistently across all dashboard pages; patient pages retain personal navigation, staff pages resolve their own overview and database-permitted modules. This is a correction to cross-cutting RBAC behavior, not acceptance of all 43 requirements. No schema migration or external call. Automated validation results follow in TEST_RESULTS.md; browser UAT remains pending.

RBAC repair validation � 2026-12-27: `php artisan test --filter='AuthenticationAndTenantRoutesTest|PatientDirectoryTest|ProductOrderTest'` ran 34 tests / 313 assertions, all passed, 0 failures. Matched suites were AuthenticationAndTenantRoutesTest and PatientDirectoryTest; no ProductOrderTest suite was present/matched. Tests use forced SQLite :memory: from phpunit.xml. Adversarial patient with every staff grant is denied staff products/sales/payments/access/CMS routes; Front Desk product-sales navigation excludes clinic/user administration. Existing role dashboards, tenant boundaries, linked patient billing, simulated checkout and accountant export cases passed. Blade cache, changed PHP Pint and git diff check passed. Local MySQL read-back: Super Admin 23, Front Desk 11, Doctor 3, Lead Executive 2, SEO Executive 2, Accountant 2, Patient 0 grants; six repair audit entries. No full-suite or browser UAT claimed. Exact next acceptance step: refresh patient dashboard, try direct staff-sales URL (403), and navigate staff modules to inspect consistent sidebars in browser.
