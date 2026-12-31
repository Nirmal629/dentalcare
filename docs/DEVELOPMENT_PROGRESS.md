# Development Progress

## REQ-027 editorial workflow — 2026-12-30

Replaced the previous “no dedicated editorial lifecycle” gap with tenant/clinic-scoped editorial article records and a distinct Doctor → independent Super Admin review → explicit publication lifecycle. Draft, submission, review, rejection/resubmission, approval and publication are transactional and audited; self-approval is denied. Public listing/detail queries expose only `published` articles and set article-specific title/description metadata. Blog counts, category/search filter and mobile layout include editorial entries.

Validation: `php artisan test --filter='EditorialArticleTest|ContentPageTest'` passed 8 / 158 after the final metadata and cross-tenant test additions; full `php artisan test` passed 172 / 1,547 before those final additions. `php artisan view:cache`, changed-file Pint and `git diff --check` passed. Isolated browser UAT used a freshly migrated synthetic SQLite database and synthetic Doctor, Super Admin and Front Desk accounts. The Doctor draft was not public before publication, the independent Super Admin approved and separately published it, the published page/listing rendered, article title/description metadata matched content, Front Desk received 403 with no Editorial menu, search/category worked, and a 390px viewport had no horizontal overflow. Migration `2026_12_29_000003` also applied to configured local MariaDB after status confirmed it was the only pending migration. No real content, payments or external publishing occurred. Clinic policy approval and product-owner acceptance remain operational.

## Counter payment simulation — 2026-12-29

Local/testing Front Desk simulation records success separately from actual receipts and leaves the visit unpaid. It rechecks active membership and payment permissions under the organization lock, scopes the clinic/visit, prevents live-checkout and paid-visit conflicts, and rolls back on storage failure. Four focused tests and synthetic Front Desk browser replay passed; the full SQLite suite passed 169 tests / 1,492 assertions. The additive migration was applied locally. This is not a QR, real payment or settlement; concurrent InnoDB testing and full REQ-010 acceptance remain open.

## Payment closing and signed refunds — 2026-12-29

Ran four close/post and close/refund orderings on a new isolated MariaDB 10.4.32 database. Clinic locks serialize both orderings: close-first rejects the late posting/refund; posting/refund-first includes exact amounts in closing. Found and fixed a data-integrity issue by making net closing signed; refund-only close stores/displays a negative net. Related payment suites: 23 passed / 306 assertions. Read-only local check found zero existing closings, then signed-net migration was applied to configured local `dental`; its closing row count remained zero. Production historical timezone reconciliation remains open. See `TEST_RESULTS.md`.

## Per-doctor booking continuation — 2026-12-28

Per-doctor public booking, shared follow-up collision checks, arrival/cancellation/no-show rules and organization-first authorization coordination are implemented. Synthetic SQLite browser UAT and targeted isolated InnoDB contention checks passed; see `TEST_RESULTS.md` for exact scenarios and limitations. Full isolated SQLite suite: **158 passed / 1,372 assertions**. Configurable policy, actual membership-controller and follow-up race tests, broader follow-up/RBAC browser acceptance and real clinic setup remain open. No real clinic schedules or providers were changed.

## Booking, check-in and notification — 2026-12-28

Implemented transactionally revalidated public slots and scheduled-doctor confirmation, consistent clinic locks for schedule/closure and follow-up writes, and atomic check-in/database-notification/audit with visible storage-failure retry. Schedule administration now resolves doctors by organization and rejects non-doctor or wrong-clinic assignments. Confirmation requires a configured active schedule; this intentionally replaces the previous no-schedule fallback. No schema migration was added.

Isolated SQLite focused tests passed **27 / 158** and the full suite passed **154 / 1,335** after the tenant-doctor and date-normalization fixes. Isolated MariaDB races passed for simultaneous public requests and same-doctor confirmation before those last fixes; synthetic browser UAT passed schedule → booking → confirmation → check-in → doctor queue, forbidden Front Desk settings, notification failure/retry, and slot-error recovery. See `TEST_RESULTS.md` for exact scope and remaining gaps. REQ-001–003 remain PARTIALLY IMPLEMENTED pending clinic policy and broader acceptance; no real provider or configured database was touched.

## Reported 403 and access-control UX — 2026-12-27

The user identified Front Desk as the role in the screenshot and did not know the navigation path. The temporary server was no longer running; default/repaired Front Desk grants do not allow Users & Roles. Fixed confirmed navigation/control mismatches against existing RBAC checks, added a clear 403 page without changing status or permissions, and restored mobile dashboard sign-out/account security. Affected SQLite tests: **43 passed / 332 assertions**. Isolated browser UAT covered Front Desk denial and dashboard return, Super Admin Users & Roles access, custom-reader read-only controls, and 390px denial/sign-out. No configured database/provider was used. Full suite was not rerun.

## Payment closing and sampled role UAT — 2026-12-27

Closed-day guards coordinate cash receipt, product sale and refund writes with the clinic row lock; duplicate/future closes and blocked postings return visible validation errors. Closure is audited; billing fallback is aligned with the counter. Staff dashboard Overview state and accountant day-close control visibility were corrected. Affected isolated SQLite suites: **47 passed / 485 assertions**; full suite **147 passed / 1,258 assertions**. Synthetic browser UAT verified a zero day close, blocked cash/sale with visible messages and unchanged ledger/stock; refund denial was automated, not browser-tested. Seven roles had sampled permitted/forbidden routes checked, not exhaustive action or tenant acceptance. MySQL concurrent closing/posting and historical timezone reconciliation remain open, so financial close is not production-verified.

## REQ-029/030 approved video publishing workflow — 2026-12-27

Added private tenant/clinic-scoped reel drafts, rights confirmation, an explicit separate-author approval gate, and per-target publication status/attempt/audit history. Approved content fans out to YouTube, Instagram and the website. The central integration manager controls YouTube/Instagram simulation, which records synthetic provider outcomes only; no external APIs or publication are called. The website copies approved media to public storage and exposes only completed website targets through the tenant blog list/detail. Duplicate publication requests are idempotent and target retry is isolated.

Validation: `SocialPublishingTest` — **4 passed / 62 assertions**; full `php artisan test` — **121 passed / 1,015 assertions / 0 failures**. Pint, Blade cache, Vite production build, route listing and `git diff --check` passed. Isolated authenticated browser UAT verified synthetic draft upload/private review, submit, separate reviewer approval, simulated YouTube/Instagram, website publication and public video HTTP 200. The synthetic asset had an MP4 signature but no encoded frames, so playable media was not verified. UAT signed out and stopped the local server, then removed only the exact synthetic media and SQLite files. No configured MySQL or provider was used. REQ-029/030 remain PARTIALLY IMPLEMENTED pending playable-media/provider-policy validation, live provider adapters, credentials, receipts and production UAT.

## Patient product-order simulation — 2026-12-27

Connected patient cart/order creation to the e-commerce simulation log and payment/refund transitions to the central Razorpay integration mode. New transitions use `simulated_paid` and `simulated_refunded`, preserve null actual settlement timestamps, and never create a `visit_payments` entry. Disabled payment simulation blocks the action; disabled external commerce sync does not block an internal order. Transient synthetic failure can be retried through the patient order action, with attempt counts persisted. Migration `2026_12_27_000005_add_patient_order_simulation_attempts.php` adds payment/refund attempt counters.

Validation: `php artisan test --filter=PatientCartTest` — **5 passed / 60 assertions**; full `php artisan test` — **117 passed / 953 assertions / 0 failures**. Changed PHP files passed Pint and `git diff --check`. Authenticated browser UAT on an isolated temporary SQLite database verified patient login, Products → Cart → order review/reservation → simulated payment → simulated refund → Orders history. Patient access to Integration Settings returned 403. Database inspection confirmed `paid_at`/`refunded_at` were null, no visit payment was posted and all integration executions were marked simulated with no external request. Temporary SQLite file and local test server were removed. No MySQL migration or external provider call occurred.

## Third-party live credential activation runbook — 2026-12-27

Documented the steps to take when provider credentials become available: record provider/scope/approval, start with sandbox secrets, store credentials only in approved encrypted configuration/secret management, implement a reviewed adapter and signed/idempotent webhooks, validate provider and business behavior, run isolated role-based browser UAT, fix defects with regression tests, and require explicit authorization before any real charge, message, order or publication. Live activation remains blocked until the adapter and release criteria pass. Documentation-only update; no credentials or external actions were used.

## Centralized campaign and transactional messaging simulation — 2026-12-27

Campaign listing and queueing now honor clinic-scoped membership, consent and opt-out state, active patient/clinic, and organization/clinic integration configuration. Fixed the template queue route to use its route-bound template ID instead of expecting an absent form field. The simulation command rechecks tenant and consent eligibility under row locks, respects Disabled/Simulation mode, logs sanitized `integration_executions`, and records synthetic success/pending/failure/retry states without sending to an external provider. Consultation-summary and follow-up reminder jobs use the central email mode and keep `sent_at` empty for simulation; Disabled or non-simulation environments do not send.

Validation: focused messaging/reminder suite — **12 passed / 60 assertions**. Authenticated browser UAT on a fresh isolated SQLite database: synthetic Front Desk opened Messages, saw only its clinic's synthetic opted-in patient, queued the campaign and saw a simulated outcome; database inspection confirmed an execution record and null `sent_at`. No external message was sent. Full `php artisan test` — **114 passed / 914 assertions / 0 failures**. Changed PHP syntax checks, Blade cache and `git diff --check` passed. The temporary login was invalidated and port-8199 server stopped.

## Patient treatment-payment simulation — 2026-12-27

Connected patient checkout to central integration configuration. Local/testing checkout creates a clearly labeled simulated gateway link, then records pending/failed/success outcomes in `simulated_payment_transactions` plus `integration_executions`. It never creates an actual `visit_payments` ledger row or clears the patient balance. Payment activity is shown separately from cash totals. Cash collection can proceed while a simulation is open.

Removed all outbound HTTP calls from `GatewayController`; legacy non-simulated open links block cash and reconciliation/webhook routes fail closed with 503. This avoids pretending an unreviewed live adapter can reconcile existing gateway transactions.

Validation: `php artisan test --filter="PatientDirectoryTest|IntegrationManagementTest"` — **22 passed / 202 assertions**; full `php artisan test` — **109 passed / 893 assertions / 0 failures**. Changed PHP syntax checks, `php artisan view:cache`, `php artisan route:list --name=patient.checkout` and final `git diff --check` passed. Isolated browser UAT used a synthetic patient login for pending/failure/success, verified the charge remained due, and received 403 on staff Payments. No external request or real payment occurred. Temporary login was invalidated and simulation configuration returned to Disabled.

## Central integration configuration and simulation foundation — 2026-12-27

Added Super Admin integration settings for ten provider categories with organization defaults, clinic overrides, encrypted settings, masked fields, authorization, security audit records and scoped execution history. Local/testing defaults to simulation only when no saved configuration exists; production defaults to disabled. The control plane supports connection-check success, pending, failure and one safe retry, with explicit simulation markers and no outbound request. Live activation remains blocked until provider adapters are implemented.

Validation at that checkpoint: `IntegrationManagementTest` — 10 passed / 63 assertions; full in-memory SQLite suite — **108 passed / 868 assertions / 0 failures**. Blade cache, integration route listing, syntax checks and `git diff --check` passed. Browser UAT saved synthetic Razorpay settings, verified masking, exercised a transient simulation retry and cleared the synthetic credentials. Payment checkout is now connected; messaging, commerce and publishing remain unwired.

## Authenticated browser UAT and regression fixes — 2026-12-27

The product owner supplied the original 43-point Development Points content; the requirements and numbering are captured in `PRODUCT_REQUIREMENTS.md`. The original DOCX is not committed, but its absence no longer blocks requirement mapping.

Synthetic browser UAT on an isolated SQLite database verified the consented contact enquiry → in-app alert → Lead Executive assignment → call outcome and clinic-choice flow. A synthetic patient opened appointment, consultation, treatment history, prescription, invoice, product and order sections; an attempted patient request to open staff payments returned 403. Super Admin homepage CMS content was saved and restored with the original content verified in SQLite. CMS media UAT uploaded a synthetic PNG, verified its alternative text and success state, then deleted that test asset and confirmed the media library returned to empty. SEO UAT added a keyword and competitor signal and moved the signal to Reviewed without calling an external ranking service. At 390px, the contact navigation and form were visible with no horizontal overflow.

Browser UAT found and fixed two defects. Demo Super Admin memberships were seeded with a clinic scope, causing organization-level CMS saves to return 404; seeding now makes Super Admin organization-wide, and user management rejects clinic-limited Super Admin assignments. SEO signal pagination passed `signals` as a selected column, and signal review used `whereKey` against the query builder; pagination now selects `*` and review uses an organization-scoped ID lookup. Tests cover both fixes and the SEO record/list/review workflow.

Validation on 2026-12-27: full isolated `php artisan test` — **98 passed, 805 assertions, 0 failures**; `AuthenticationAndTenantRoutesTest` — **20 passed, 147 assertions**; `SeoPipelineTest` — **1 passed, 11 assertions**; changed PHP syntax checks and `git diff --check` passed. Product ordering, payment posting, provider delivery and production browser acceptance remain unverified. No real payment, live message or external provider call was made.

## Database-backed public website CMS — 2026-12-26

The public website now stores the configured homepage, page catalog, clinic details and navigation in organization-scoped `clinic_content` snapshots. `cms:backfill-static` is non-destructive (`firstOrCreate`) and populates missing content for an organization. CMS editors can update the complete JSON datasets, branding asset paths, and standard content fields; snapshot saves validate JSON shape and HTTP(S) URL fields and preserve revisions.

`HomeController`, public content/product/booking controllers and sitemap resolution now use the tenant snapshots, while the existing config remains the initial fallback/seed source. Header/footer navigation, brand logo and favicon variants use CMS records. The local host `127.0.0.1` was mapped to the user-selected `endocare` organization; the demo organization was not mapped.

Validation on 2026-12-26: `php artisan test` — 85 passed, 723 assertions, 0 failures; `php artisan view:cache` passed. CMS targeted cases cover dataset save/revision, malformed or unsafe URL rejection, backfill without overwrite, CMS page output and public route rendering. Browser smoke test confirmed the local homepage title, navigation, logo, footer logo and favicon links. Authenticated browser editing/media UAT is pending. Some literal template copy remains outside the CMS and full copy parity is not claimed.

## Tranche 01 â€” Existing application audit and requirement analysis

Status: BLOCKED for requirement analysis; repository audit and safe baseline checks completed.

The original 43-point Dental Clinic Management System Development Points document was not found in the workspace or available attachments. The only attachment available was the master instruction. All identifiers REQ-001 through REQ-043 are reserved in `REQUIREMENT_TRACEABILITY_MATRIX.md` as BLOCKED. No requirement wording or acceptance criteria were inferred.

Repository audit findings are in `ARCHITECTURE.md`. The project is Laravel 12.78.0 / PHP 8.2.12, Blade + Vite, and local MySQL. Existing functionality is a public marketing site with static/config-driven content and client-side appointment handoff. No patient, appointment persistence, billing, payment, administration or RBAC module exists.

Actual baseline checks:

- `php -v` â€” PHP 8.2.12.
- `php artisan --version` â€” Laravel 12.78.0.
- `php artisan about` â€” local, debug enabled; MySQL, database sessions/cache/queue; storage link absent.
- `composer validate` â€” passed.
- `composer audit` â€” not completed; Packagist unreachable from environment.
- `php artisan route:list` â€” passed; 12 routes including framework storage and health routes.
- `php artisan migrate:status` â€” passed; 3 migrations applied.
- `$env:DB_CONNECTION='sqlite'; $env:DB_DATABASE=':memory:'; php artisan test` â€” passed, 7 tests and 103 assertions. Environment overrides were process-scoped and the configured MySQL database was not used by the suite.
- `npm run build` â€” failed to start because Node could not resolve the restricted `C:\Users\Nimisha` home path in this environment.
- `node node_modules/vite/bin/vite.js build` â€” passed with Vite 6.4.6.

No business functionality, database schema or route was modified in this tranche. Only audit documentation was added. Requirement coverage: 0/43 mapped, 43/43 identifiers represented as blocked placeholders.

Next action: obtain the original 43-point document, then extract exact wording, split acceptance criteria, map existing behavior and resolve dependencies/business decisions before assigning implementation tranches.

## Product direction update â€” 2026-12-25

The owner supplied `Dental Clinic Management System â€” Development Points.docx` and directed development to cover all listed features. The owner further confirmed that clinic rules must be flexible through a Super Admin dashboard and that the product should be built as SaaS. The initial proposed tenancy hierarchy is Organization â†’ Clinic. This resolves the prior absence of the functional source and SaaS product direction. Detailed booking, financial, consent and operational decisions remain open and should be configurable or explicitly resolved before workflows that depend on them.

The owner confirmed the SaaS/configurable-admin direction. All 43 source features are now mapped in `REQUIREMENT_TRACEABILITY_MATRIX.md`. Added Organization â†’ Clinic tables, organization memberships with role and optional clinic, configurable role/permission tables, permission lookup and a composite clinic ownership constraint. Added synthetic two-organization tests. Authentication UI, policy/middleware integration, administration dashboard, audit log and business-record tenant scoping remain unimplemented. Isolated SQLite tests: 9 passed, 109 assertions. Additive migration applied to local MySQL. See `TEST_RESULTS.md`, `SECURITY_REPORT.md` and `RBAC_MATRIX.md`. Foundation status is PARTIALLY IMPLEMENTED and not production-ready. All 43 features remain unverified.

## Appointment workflow continuation â€” 2026-12-25

Implemented public appointment requests, organization/clinic-scoped staff queue, doctor assignment and confirmation, front desk check-in, database notification to the assigned doctor, and a doctor waiting queue. Check-in updates are row-locked and audit logged. Doctor assignment now rejects doctors scoped to a different clinic; clinic-scoped front desk dashboard counts are filtered. The doctor dashboard and all new operational paths are behind role/membership middleware; action routes additionally check permissions.

Configured MySQL migration state was checked: all six project migrations are applied. Automated isolated suite last completed at 24 passed / 173 assertions before the latest added clinic assignment test; rerun status pending. Vite production build passed before the latest PHP-only changes. Browser workflows remain unverified. Appointment request is still a pending request, not a slot-reservation engine; availability and collision checks are not implemented.

## Doctor consultation slice â€” 2026-12-25

Added `consultations` records linked one-to-one to an appointment request and scoped by organization, clinic and assigned doctor. Doctors can open the checked-in patient from their queue, record diagnosis, recommendations and medicine notes, and complete the visit. Completion timestamps and changes are audited without copying clinical text into audit metadata. Appointment row locking and the unique visit constraint protect duplicate visit creation. Doctor-only route middleware plus organization membership, `consultations.manage`, and assigned-doctor checks enforce access.

REQ-004 through REQ-008 and REQ-042 are now PARTIALLY IMPLEMENTED. Structured prescription details, patient email completion, delivery tracking, patient history, schedule and follow-up remain outstanding. Latest suite: 26 passed, 183 assertions. Vite build passed. Both new migrations are applied to local MySQL (12 total migration entries Ran). Browser workflow remains unverified.

## Follow-up request slice â€” 2026-12-25

Consultation completion now accepts an optional preferred follow-up date/time after an explicit patient agreement is recorded. It creates one linked, clinic-scoped follow-up appointment request for the same patient and doctor; subsequent saves update the existing pending request rather than duplicate it. Front Desk can confirm or decline it through the existing request queue, while the doctor dashboard displays its date and confirmation state. The workflow is transactional and audit logged.

REQ-009 is PARTIALLY IMPLEMENTED. The request does not reserve a slot, run availability/collision checks, send patient communications, or schedule the five-day reminders in REQ-016. Latest isolated SQLite suite: 26 passed, 201 assertions. New migration 000009 is applied to local MySQL; all 13 migration entries show `Ran`. Vite production build passed. Browser workflow remains unverified.

## Dashboard design consistency pass â€” 2026-12-25

Unified Organization Overview, Clinics, Users & Roles, Appointment Requests and Security Activity under the same persistent workspace sidebar/topbar and compact page header used by role dashboards. Rebuilt user/role forms and permission controls into aligned responsive grids, converted users/audit/appointment lists to consistent tables, and tightened spacing and headings. Added responsive breakpoints and mobile sign-out/navigation. `OrganizationDashboardController` now provides scoped metrics and recent requests. Check-in action visibility follows the allowed role and `appointments.checkin` permission, and the server accepts only Front Desk or Super Admin roles with that permission.

Latest validation: 28 isolated SQLite tests passed / 226 assertions; Vite build passed; 12 workspace routes listed. Browser screenshot validation was not performed. The supplied reference URL was not accessible through the web fetch tool; the redesign followed the user-provided screenshots.

Dashboard visual consistency validation update: 28 isolated SQLite tests passed with 231 assertions. The built CSS includes compact desktop spacing, responsive sidebar navigation, mobile sign-out, aligned admin forms, permission grids, clinic rows and scroll-contained tables. Existing local application root still returns HTTP 200 on its current port. The reference URL itself was not reachable by the web retrieval tool, so the attached screenshots were the visual reference.

## Role-specific dashboard panel pass â€” 2026-12-25

Expanded the role dashboards beyond the shared shell. Super Admin retains real organization summary and queue data. Front Desk now shows scoped request, confirmed-today, checked-in and follow-up counts plus both request queues. Doctor shows real assigned waiting and follow-up counts and lists. SEO shows the configured public service-page inventory and metadata while explicitly marking keyword/reach tools unavailable. Patient sees active clinic booking entry points without fabricated personal appointment history. Lead Executive and Chartered Accountant get deliberate, clearly labeled module-unavailable states rather than fake data; Accountant also sees the actual clinic directory. All six non-Super-Admin role routes were added to shared-shell rendering tests.

Latest isolated SQLite result: 29 tests passed, 255 assertions, 0 failed, 0 skipped. Vite production build passed. No migrations or external integrations were added in this UI slice. Browser screenshot review remains pending.

## Five-day follow-up reminder and patient self-service slice â€” 2026-12-25

Added a daily 09:00 scheduler command that selects only confirmed, consented follow-ups with an email address due in five days. It creates an idempotent delivery record and queues a mail job. The job rechecks eligibility, records attempts/outcomes, suppresses changed appointments and avoids automatically retrying an uncertain stale `sending` state. The email includes clinic/date/time/reference and an expiring signed management link, with no clinical details.

Patients can cancel a confirmed follow-up once or request another date/time through the signed link. Both actions use row locking and audit records. Rescheduling invalidates the old token version, updates the requested slot and returns the request to pending so Front Desk must confirm. Provider availability and collision detection remain unimplemented.

REQ-016 and REQ-017 remain PARTIALLY IMPLEMENTED because production email transport/UAT and availability-aware rescheduling are outstanding. Isolated SQLite suite: 35 passed, 286 assertions, 0 failed, 0 skipped. `php artisan migrate --force` applied migrations 000010 and 000011 to configured local MySQL; all 15 migration entries report `Ran`. `php artisan route:list --path=follow-up -v`, `php artisan schedule:list` and Vite production build passed. No patient email was sent; mail behavior was faked in tests. Browser workflow was not run.

## REQ-018 patient database slice â€” 2026-12-25

Added organization- and clinic-scoped patient profiles with generated patient numbers, editable contact details, directory search and visit history. Appointment confirmation creates a profile or allows Front Desk to link an existing profile from the same clinic. The appointment-to-patient composite foreign key prevents cross-organization and cross-clinic linkage. Doctor consultation pages now show prior linked consultations assigned to the same doctor; front-desk and Super Admin profile screens do not display clinical notes. Patient directory routes enforce `patients.view` and `patients.manage` independently of navigation.

REQ-018 is PARTIALLY IMPLEMENTED. Existing visits from before this migration remain unlinked, and identity matching/merge policy is not automated. No birth date or other extra sensitive demographic fields were invented. Isolated tests cover profile creation/update, appointment linkage, cross-organization denial, clinic-scoped directory access and doctor-scoped clinical history. See latest test report.

Patient database validation: complete isolated PHPUnit suite â€” 41 passed, 314 assertions, 0 failures. `php artisan migrate --force` applied migration 000012 to configured local MySQL and `migrate:status` reports all 16 entries `Ran`. Patient and follow-up routes were listed and Vite production build passed. No browser workflow or historical production patient data migration was performed.

## Website lead workflow slice â€” 2026-12-25

Replaced the contact page's client-only WhatsApp form with a server-posted, consent-required enquiry form. The application resolves an organization by exact `website_domains` host or by the single-active-organization fallback, then validates the selected clinic belongs to that tenant. Name, contact, message, consent time, source path and clinic are persisted under rate limiting. Active Lead Executives and Super Admins receive an in-app database notification after commit.

Lead Executives have a live dashboard and tenant/clinic scoped queue. Authorized users assign leads to active Lead Executives; assignees log call outcome, notes and caller-selected clinic. Call history and status are audited. Super Admins can view/manage the organization queue. External messaging is not sent.

REQ-032â€“035 are PARTIALLY IMPLEMENTED: website domain and primary/backup caller settings have no admin UI, alerts are in-app only without live push or external delivery monitoring, and browser/UAT and retention policy remain open. Isolated full suite: 46 passed, 355 assertions, 0 failed. Migration 000013 applied to configured local MySQL; all 17 migration entries report `Ran`. Lead routes listed. No live external notifications were sent.

REQ-032â€“035 implementation update: consented public enquiries now persist under a resolved website tenant, with same-tenant clinic and source attribution. Call assignment/outcomes, clinic choice and in-app alerts are implemented. Requirement statuses remain PARTIALLY IMPLEMENTED pending configurable domain/backup assignment, delivery operations, policy decisions and UAT.

Final lead slice validation update: isolated SQLite suite passed 47 tests / 362 assertions; Vite build passed; lead route list passed. Existing port 8193 serves `/contact/` with HTTP 200. The local MySQL database currently has one active organization and zero active clinics, so the contact form displays its configured-clinic fallback until a Super Admin activates/adds a clinic. Migration 000013 is applied and all 17 migration entries report `Ran`. No browser interaction beyond the local GET check or external delivery was performed.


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
### Razorpay sandbox checkout
Historical implementation superseded on 2026-12-27. The earlier hosted Razorpay test-link/reconciliation flow made direct HTTP requests and has been removed. Current patient checkout is a non-payable local/testing simulation; reconciliation and webhook routes fail closed. Historical test counts below this heading are not current validation results.
REQ-036 progress. Chartered Accountant dashboard now offers an audited CSV export of authorized cash receipts for a selected date range. Migration 000019 adds payments.export to existing CA and Super Admin roles. The export checks organization and clinic scope, validates dates, escapes spreadsheet formulas, and sums integer paise. Isolated suite passed 58 tests and 519 assertions. Filing format, tax rules, gateway settlement, and browser UAT remain open.
REQ-021 catalogue update. Migration 000020 adds organization products with unique tenant SKU and indexed availability. ProductController supports authorized create, update, listing and audit records. The dashboard has a Products navigation item for users with products.view. Tests passed 59 cases and 532 assertions in isolated SQLite. Local MySQL migration applied. Inventory quantity, product billing, storefront integration and browser UAT remain open.
REQ-022 storefront progress. /our-products/ uses resolved website tenant and lists only available products with prices. Navigation is connected to the public site. It does not accept orders or payment. Isolated suite passed 60 tests and 540 assertions, and Vite production build passed. ProductCatalogueTest covers tenant and availability boundaries.
REQ-023 and REQ-024 progress. Migration 000021 creates separate product invoices linked to a completed visit, patient, product and cashier. Cash sale uses integer paise and a saved product price snapshot. Staff access is scoped by clinic and payments permissions. The product sales screen is linked from Payments. Full isolated suite passed 61 tests and 552 assertions. Migration applied locally. Multi-item invoices, inventory, tax rules, refunds and consolidated day closing remain open.
Product invoice retry protection. Migration 000022 adds a unique request key per organization. Repeating the same submission returns the original invoice without a second cash posting. Reusing a key with changed visit, item, quantity or cashier returns a conflict. Isolated suite passed 61 tests and 556 assertions. Migration applied to local MySQL.
Cash reporting update. The Payments daily report now shows visit cash, product cash, invoice count and combined cash. The authorized accountant CSV includes both receipt types with a type column and exact combined total. Organization, clinic and date filters apply to both sources. The full isolated suite passed 61 tests and 561 assertions.
REQ-019 loyalty progress. Migration 000023 adds clinic-linked loyalty accounts and idempotent award transactions. Super Admin and Front Desk roles receive loyalty permissions. Super Admin can configure points per INR and redemption value, and Payments awards points from cash visit receipts. The Loyalty dashboard lists tenant-scoped balances. Redemption, discount approval and product-payment awards remain open. Full suite passed 61 tests and 562 assertions. Migration applied locally after clearing only the failed migration's two named empty tables.
REQ-020 messaging foundation. Migration 000024 adds consent-aware message preferences, approved templates and an idempotent outbox queue. Staff can save approved templates, queue only opted-in recipients and expose a one-use unsubscribe token. Queueing is a dry run and sends no external messages. Local MySQL migration applied. Full suite remains 61 tests and 562 assertions. Provider delivery, scheduler and browser UAT remain open.
REQ-026 SEO pipeline foundation. Migration 000025 adds keyword and competitor signal records. Authorized SEO users can record keywords, target pages, evidence and proposed actions. No autonomous publishing or unsupported search changes are performed. Migration applied locally and the full suite passed 61 tests and 562 assertions. Doctor contribution workflow, ranking provider and browser UAT remain open.
REQ-041 response loop update. SEO signals now support reviewed, action planned and closed statuses with an audited review route. The application does not publish autonomous SEO changes. Full suite remains 61 tests and 562 assertions.
REQ-043 provider capacity update. Organization access now enforces two active doctors per clinic by default, with a clinic settings doctor_limit override. The staffing test passed and the full isolated suite reached 62 tests and 566 assertions. Revenue split and browser UAT remain open.
SEO review UI update. Competitor signals now expose a permission-gated status and action review form for reviewed, action planned and closed workflow states. The full isolated suite remains green at 62 tests and 566 assertions.

### REQ-021 catalogue continuation
ProductController and organization/products.blade.php support scoped name or SKU search, availability, stable pagination and full-catalogue totals on organization.products.index. Managers can edit descriptions. The existing products.view and products.manage checks remain in place. Vite rebuilt the tracked assets. No migrations or external services changed. PARTIALLY IMPLEMENTED. Browser UAT and inventory remain open.

### REQ-001/REQ-042 availability integrity continuation
Public booking now rejects duplicate held clinic date/time slots. Staff confirmation now rejects assigning a doctor to a simultaneous confirmed or checked-in visit in the same clinic. AppointmentRequestTest passed 9 tests and 60 assertions. Full availability calendars, configurable provider schedules, and browser UAT remain open.

### Public CMS copy and tabbed editor completion — 2026-12-26

Added the organization-scoped `site.copy` snapshot and wired public page labels, section copy, forms, accessibility names and interactive menu/appointment/carousel messages to it. CMS now uses keyboard-accessible tabs with labeled form controls, collapsible groups and repeatable cards for homepage, pages/services, copy, navigation/footer and clinic data. Branding/theme, visibility and media use grouped forms and organization-scoped media selectors; saves create revisions. `cms:backfill-static` merges newly added copy defaults without overwriting existing copy and imports legacy bundled images into `cms_media`. The local `endocare` and `demo-endocare` records were backfilled, with 43 media records in each tenant; the public storage link was created.

The public browser check confirmed logo and homepage image files load from tenant CMS storage. CMS feature coverage is 13 tests / 75 assertions; homepage regression tests are 3 / 20 assertions. Blade cache and Vite production build passed. Authenticated CMS browser UAT is pending because the route redirected to staff sign-in. Full suite: 88 passed / 741 assertions / 2 failed. The failures are existing payment-export UTC-vs-Asia/Kolkata date fixtures; no payment code was changed.

## Visitor review delivery — 2026-12-27

Implemented the explicitly requested guest-review and admin-publication workflow using existing Laravel/Blade and cms_reviews storage. Added the homepage form, POST /reviews, validation/consent/spam controls, pending defaults, deduplication, secure tenant binding, admin Reviews navigation and CMS link, approve/publish/hide/reject controls, organization/clinic authorization and transactional status audits. Public cards now render actual reviewer names, ratings and sources without marking website reviews as Google reviews. No schema changes, new dependencies, external integrations, live patient data or production deployment.

Automated review coverage: 10 tests / 69 assertions passed. CMS/public-page regressions: 19 tests / 172 assertions passed. Blade cache, changed-file Pint and direct Vite build passed. Full-suite results are recorded in TEST_RESULTS.md after completion. Browser UAT and real MySQL concurrent-load validation remain pending. Do not mark the supplementary feature fully verified or accepted. Next execution: browser guest-submit, staff-publish/hide/reject and responsive checks.

Visitor review regression checkpoint: full suite passed 131 tests / 1,082 assertions, with zero failures/skips. Final focused rerun passed 10 tests / 69 assertions after the validation anchor refinement. Browser UAT remains pending.

## 2026-12-27 migration and blog incident follow-up

`php artisan migrate:status --no-interaction` found all ten patient-order/integration/social workflow migrations pending in the configured local `dental` MySQL schema. The reported `/blog` SQL exception named missing `social_posts`/`social_publication_targets`, created by `2026_12_27_000006_create_social_publishing_workflow`. The additive Laravel migrations 2026_12_26_000001, 000106, 100001, 200001 and 2026_12_27_000001 through 000006 were reviewed; `php artisan migrate --no-interaction` applied those ten pending migrations successfully (batch 39). No rollback, fresh, seed or destructive command was run. `migrate:status` then showed the social publishing migration Ran and no remaining Pending migration lines. This also applied preceding patient-order/payment and integration schema migrations that were already pending, so only the social table was not the full migration delta.

`php artisan route:list --path=blog` confirmed GET /blog and /blog/reels/{slug}. `php artisan test --filter=ContentPageTest` and `php artisan view:cache` results are recorded after execution. Browser HTTP validation and test-DB integration coverage remain pending. A tinker schema probe was attempted after migration but PsySH was unable to write its profile history under the sandbox account; migration status is the confirmed schema evidence. No application data was intentionally modified by the migration, though applying pending additive migrations changes database schema and records migration history.

### Local blog route and CMS guide continuation � 2026-12-27
Configured two local article slugs and authored tenant-backed article bodies. Added GET `/blog/{slug}/`, resolver normalization for legacy absolute guide URLs, and `cms:normalize-guides` for targeted tenant data repair. Homepage/blog cards use local URLs. CMS guide records render as repeatable article fields. Publishing navigation identifies the video draft/review/publish section. Tests: 24 focused CMS/content/social tests passed with 246 assertions; local HTTP homepage, listing and both article pages returned 200; Blade cache, Pint and diff check passed. REQ-027 is still PARTIALLY IMPLEMENTED because Doctor draft and Super Admin article approval/history are not present. Social API publishing remains simulation-only. Authenticated CMS browser UAT pending.

### Patient portal navigation � 2026-12-27
The public header resolves the current website organization and links active patient members to `patient.dashboard`; guests see `patient.login`, while staff do not see a patient-only link. Patient dashboard already links back to `home`. Feature test: AuthenticationAndTenantRoutesTest passed 20/157. No database changes. Authenticated browser UAT not run in this phase.

Patient navigation follow-up � 2026-12-27: changed public-header role detection to use the active membership selected by authentication rather than requiring a website-domain mapping. Added public header logout action (CSRF-protected POST /logout) for patients on desktop and mobile. Focused patient/staff test pair passed 2 / 27; Blade cache, Pint, Vite build and diff check passed.
Patient header icon refinement � 2026-12-27: dashboard and logout controls now use custom dashboard/sign-out SVG icons with accessible names and titles. Patient feature test passed 1 / 17; Blade cache, Pint, direct Vite production build and diff check passed.

## RBAC and sidebar repair � 2026-12-27
Confirmed local database defect: every built-in non-admin role in demo-endocare had almost the entire staff permission catalogue. The original writer of these grants is not established. Applied `php artisan rbac:repair-workspace-grants demo-endocare`: Patient 0, Front Desk 11, Doctor 3, Lead Executive 2, SEO Executive 2, Accountant 2 grants. Transactional security audit entries preserve before/after keys. Custom roles and Super Admin grants are preserved. Runtime authorization reads database membership/role/permission relationships, requires role organization equality, and denies staff permissions for patient roles even when erroneously attached. No runtime grants are read from config. Built-in seed assignment now uses an explicit permission-key filter.
Sidebar construction now uses the database membership role consistently across all dashboard pages; patient pages retain personal navigation, staff pages resolve their own overview and database-permitted modules. This is a correction to cross-cutting RBAC behavior, not acceptance of all 43 requirements. No schema migration or external call. Automated validation results follow in TEST_RESULTS.md; browser UAT remains pending.

## Patient cart missing profile � 2026-12-27
Read-only local investigation confirmed the patient account in demo-endocare has zero linked patient profiles. `OrderController::context` used firstOrFail and returned an unexplained 404. Added a private patient-shop unavailable page with profile-linking guidance and dashboard return. GET cart/orders now show guidance; mutations remain forbidden (403), with no automatic linking or patient-data writes. Linked-patient cart behavior remains unchanged. Checkout for the reported account is BLOCKED until staff links the correct active patient profile within the assigned active clinic. Validation results recorded in TEST_RESULTS.md.

## Shared organization logo � 2026-12-27
Public header/footer/login already resolved published organization CMS branding. Shared dashboard layout now resolves the same database `site.logo` for every role. Follow-up manage/result screens use the shared database logo partial instead of a fixed image; result redirects preserve organization identity in the session. Missing logo falls back to organization identity without a config image. Logo/favicon save paths and branding revision rollback now require organization Super Admin; organization-wide branding cannot be saved under clinic scope. Website CMS ? Logo & colors provides the existing media picker; its save button is disabled for non-Super Admin editors. No schema or application-data modifications.

## User management and patient registration — 2026-12-27

Fixed nullable clinic scope for user creation/editing and exposed the actual organization membership role ID to the patient edit form. Public registration is mapped to the request host and only permits active clinics; it creates a patient-only membership, new linked profile and audit record without automatically merging an existing clinical record. Super Admin user operations preserve history and guard last-admin/self-deactivation and cross-organization identity changes.

Automated acceptance: focused authentication/registration suite **30 passed / 222 assertions**; final serial full suite **144 passed / 1,183 assertions / 0 failures** on isolated in-memory SQLite. Pint, Blade cache and diff check passed. Isolated browser UAT passed synthetic registration/login, staff settings denial (403), linked-account identity edit and deactivate/reactivate. Sessions were signed out and only the named temporary SQLite DB was removed.

The mapped local website still needs an authorized administrator to activate/configure a clinic before public signup is available there. No application DB change or real patient record was used. Account deletion remains unavailable; deactivation retains history. This does not close other source requirements or broad role-by-role UAT.

## Local demo patient/clinic setup completed � 2026-12-30
Owner explicitly selected the existing demo clinic for local testing. Read-only inspection found demo patient account ID 8 had no portal link, while exactly one active seeded DEMO-0001 profile matched its email, organization and clinic assignment. Restored that link transactionally with a patient.portal_linked audit entry; verified active patient role/membership, active organization and active Central Clinic first. No new patient or clinic was created and no clinical identity was guessed.
Mapped only local hosts 127.0.0.1 and localhost to demo-endocare, removing those local aliases from other organizations while preserving other settings/domains. Domain changes have before/after security audit entries. The real endocare organization remains separate and has no clinic; this is intentional for the requested demo setup, not production configuration. Local public content now comes from the demo tenant.
Validation: actual local authenticated HTTP-kernel GET /patient/cart returned 200 with Shopping cart and no missing-profile guidance. Public HTTP /, /patient/login and /patient/register returned 200; registration contains Central Clinic. Local resolver read-back confirms both hosts select demo-endocare and one active clinic. Isolated SQLite PatientCartTest and explicit portal-link/billing test passed 7 tests / 97 assertions / 0 failures. No orders, payments, registration submissions or external calls were made. No browser visual UAT claimed. An initial diagnostic bootstrap lacked request binding; corrected the diagnostic and the final authenticated cart check passed. Temporary diagnostic scripts removed.

## 2026-12-30 financial workflows REQ-019, REQ-024, REQ-036, REQ-043
Implemented local counter discounts and consolidated accounting export. Migration 2026_12_30_100000 applied locally adds discount_points and discount_paise with zero defaults to visit_payments and product_invoices. Organization-wide loyalty managers set eligible bill types, inclusive dates, conversion and cap. Discounts are opt-in, require collection and loyalty management grants and positive remaining cash. Redeem at payment instead of standalone deductions. Refund restores product points. Existing earning uses net visit receipts. Product tax applies after discount. Doctor share uses net visit cash rounded half up to paise with configured doctor membership validation. No payout or live rate change.
Daily finance report and GET /workspace/{organization}/finance/export require payments.view and export also requires payments.export. CSV includes local dates, clinic, visit, references, channel, product tax, discounts, shares and signed totals. Credit uses refund date. Blank tax or share rate indicates no recorded allocation. No separate treatment tax breakdown exists. Audit stores report scope and digest.
Initial isolated SQLite run had 24 passes and one test session redirect. After clearing session between roles, php artisan test --filter=ConsolidatedBillingTest passed 2 tests / 23 assertions including export denial, credit reconciliation, discount cap and share limits. Blade cache and Vite build passed. Browser and concurrent MySQL acceptance pending. Accountant approval of tax basis, filing columns and credit rules and owner approval of offer and split rules remain pending. PARTIALLY IMPLEMENTED.

### 2026-12-30 concurrent follow-ups (REQ-009 and REQ-017)
php tests/followup-race.php passed seven pairs using independent Laravel HTTP kernel workers, synthetic records and a newly created random local MariaDB schema removed after execution. A third connection held the organization row until both workers showed LOCK WAIT. Same-slot create/create, reschedule/reschedule, create/reschedule, create/public and reschedule/public each persisted one pending hold and rejected the other time with 422. Cancel/reschedule produced one cancellation and 409. Duplicate signed reschedule produced one pending change and 403. Checked losing records and follow-up audit counts. Existing locking passed without application changes. These results supersede earlier pending follow-up race notes for these cases only. Browser acceptance, membership changes and all possible lock orderings remain outside this run.

## Integration settings redesign � 2026-12-31
Inspected and resumed existing changes. Providers now have individual tabs, with Recent activity separate. Compact scope controls, responsive two-column credential fields, short inline action buttons and selected-provider status replace the long stacked form page. Desktop uses a vertical tab list and narrow screens use a horizontally scrollable list. JavaScript adds tab roles, keyboard navigation, URL selection and preserves entered fields while switching. Without JavaScript the links select the server-rendered provider. Update/test/retry responses flash the relevant tab. Live activation remains unavailable when no adapter exists. Credential encryption, clinic isolation and authorization continue through existing services. No database or credential change. Production Vite build, JavaScript syntax check, Pint and diff check passed. Browser visual acceptance has not been performed.
