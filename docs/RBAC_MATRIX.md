# RBAC Matrix â€” Current Implementation

| Module / action | Platform Administrator | Organization Super Admin | Doctor | Front Desk | Lead Executive | SEO Executive | Chartered Accountant | Patient |
|---|---|---|---|---|---|---|---|---|
| Tenant provisioning | CLI only, no platform UI | No | No | No | No | No | No | No |
| Organization/clinic settings | Not implemented | `clinics.manage` for own org | No | No | No | No | No | No |
| Integration configuration and execution history | No | `integrations.manage`, organization Super Admin only | No | No | No | No | No | No |
| Role and permission management | CLI only for provisioning | Organization Super Admin only; role permissions and organization memberships | No | No | No | No | No | No |
| Public patient account registration | No | No | No | No | No | No | No | Guest registration on the host-mapped website, limited to an active clinic; creates a patient-only membership |
| Appointment requests | No module | `appointments.view`; may confirm/cancel and assign active same-clinic doctor | Assigned waiting queue only | `appointments.view`; clinic-scoped queue; check-in requires `appointments.checkin` | No | No | No | Public request submission |
| Consultations/patient records | No | `patients.view/manage` for clinic profiles and appointment history; clinical notes are not shown | `consultations.manage`; prior linked visits assigned to self only | `patients.view/manage` for profiles in assigned clinic; no clinical notes | No | No | No | Own linked appointments, consultations, treatment history, prescriptions, invoices and orders only |
| Payments/ledger/exports | No module | `payments.view`, `payments.collect`; export if granted | No | `payments.view`, `payments.collect` | No | No | `payments.view`, `payments.export` when granted | Own linked visit charges; local/testing simulation only, never actual collection |
| Leads | No | `leads.view/manage`, organization-wide | No | No | `leads.view/manage`; unassigned and own assigned leads, call logging for own leads | No | No | Consent-based public enquiry submission only |
| Messages and campaigns | No | `messages.view/manage`, organization scope | No | `messages.view/manage`; recipient list and queue restricted to assigned clinic | No | No | No | No |
| Website/SEO/blog | Public site only | CMS/reel workflow via `clinics.manage`; editorial review/publish via `editorial.review` | Own clinic-scoped drafts via `editorial.view/draft`; cannot review or publish | No editorial access | No | SEO pipeline permissions | No | Published public articles only |
| Video reel author/review/publish | No | `clinics.manage` within active organization/clinic scope; creator cannot approve own draft | No | No | No | No | No | Published website reels only |
| Product catalogue and online orders | No module | Product catalogue controls depend on `products.view/manage`; no online-order management UI | No | Product catalogue permissions as granted; no online-order management UI | No | No | No | Own linked patient profile and assigned clinic only; cart/orders and local payment/refund simulation, never actual settlement |

Authentication requires an active organization membership for workspaces. Organization Super Admin-only account controls create and edit staff memberships, role permissions, and activate/deactivate access; deactivation retains historical records. Identity changes for accounts shared across organizations are blocked in this screen. Patient membership role and clinic scope can only be managed through patient-profile linking. Patient self-registration derives the organization from the website host, permits active clinics only, creates a new profile rather than auto-merging an existing clinical record, and never grants staff permissions. Public registration needs an active clinic configured for the mapped website. Matrix entries marked â€œNo moduleâ€ are unimplemented, not denied after a completed authorization design.

REQ-029/030 publishing screens and mutations require authenticated active organization membership and `clinics.manage`. Clinic-scoped memberships can access only their clinic's drafts and media; public pages resolve the organization from the configured website host and show only published website targets. Approval is a separate transition and the draft author is denied self-approval. Automated tests cover an unauthorized role, clinic scope, private media, reviewer separation, and public visibility.

REQ-027 editorial screens require authenticated active organization membership and `editorial.view`; draft mutations additionally require `editorial.draft`, and review/approval/publication require `editorial.review`. Authors can edit and submit only their own drafts in their active clinic scope. Authors cannot approve or reject their own articles. Approval does not publish; only the approving reviewer can publish. Public blog routes query only articles in `published` state for the host-mapped organization.


Appointment request routes require ppointments.view; check-in additionally requires ppointments.checkin. Role and user management screens exist. Organization and clinic scoping applies to request lists, updates, doctor assignment and check-in. Other matrix entries marked ‘No module’ remain unimplemented.


Implementation correction: user and role management screens are present under `/workspace/{organization}/settings/access`. Appointment request routes require `appointments.view`; check-in additionally requires `appointments.checkin`. Super Admin and organization-wide memberships can access all clinics in their organization. Clinic-scoped memberships are filtered for appointment lists, dashboard counts, check-in and doctor assignment.

| Consultations | No module | No module | `consultations.manage` plus exact assigned-doctor check | No | No | No | No | No |

Follow-up requests inherit appointment-request authorization: the assigned doctor sees their own follow-up queue; staff with appointment view permission see only authorized organization/clinic records and can confirm/cancel only pending requests. Direct actions still require server-side permission and clinic checks.

| Role dashboard panels | Super Admin: organization metrics and request queue | Assigned doctor queue, visit and follow-up requests | Clinic-scoped request and arrival queues | No lead records; clear unavailable state | Public service content inventory; no SEO editing | No ledger; clear unavailable state | Active clinic booking entry points; personal visit history not connected |

### REQ-033 through REQ-035 ? clinic caller preferences

Super Admins with leads.view and leads.manage can update their permitted clinics from Leads > Automatic caller assignment via PUT /workspace/{organization}/leads/routing/{clinic}. Organization.settings.lead_routing stores ordered caller IDs by clinic. No migration required. New enquiries use the first eligible caller or the shared queue. Eligibility depends on active membership, clinic, role and both permissions. This resolves the caller settings portion of OD-007. Website domain administration remains open.

LeadPipelineTest covers fallback after clinic reassignment, notification exclusion, unauthorized settings changes and invalid clinic selection. SQLite in memory, vendor/bin/phpunit --stop-on-failure, 48 passed, 379 assertions, zero failed or skipped. Browser UAT and concurrent MySQL requests remain unverified.
### Website analytics (REQ-028, 037, 038, 039)

Migration 000014 adds website_events with unique tenant/event IDs. POST /website/events requires consent, CSRF and a signed page URL. The shared footer opts in to link clicks and views. Reach estimates distinct monthly session hashes. Organization-wide Super Admins see /superadmin reports and can PUT /superadmin/analytics to audit changes to the 20% default threshold and time zone for future events. Unmapped hosts only fall back for one unconfigured tenant.

LeadPipelineTest covers duplicate submissions, invalid signature, consent, role denial, tenant totals and threshold changes. SQLite in-memory vendor/bin/phpunit passed 49 tests and 397 assertions with no failures or skips. Vite production build passed and MySQL migration applied. Browser UAT, retention policy and production traffic quality remain open.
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

Guests can submit for the active host-mapped website, never select tenant or publish directly. Reviews listing/moderation require authentication, active organization membership and clinics.manage. Organization-wide members can moderate website-wide submissions. Clinic-assigned members can only list/moderate reviews assigned to their clinic; website-wide reviews have no clinic and are excluded. Cross-organization record IDs return 404. Reviews navigation is exposed in the workspace and linked from Website CMS. No new permission grants.

## RBAC and sidebar repair — 2026-12-27
Confirmed local database defect: every built-in non-admin role in demo-endocare had almost the entire staff permission catalogue. The original writer of these grants is not established. Applied `php artisan rbac:repair-workspace-grants demo-endocare`: Patient 0, Front Desk 11, Doctor 3, Lead Executive 2, SEO Executive 2, Accountant 2 grants. Transactional security audit entries preserve before/after keys. Custom roles and Super Admin grants are preserved. Runtime authorization reads database membership/role/permission relationships, requires role organization equality, and denies staff permissions for patient roles even when erroneously attached. No runtime grants are read from config. Built-in seed assignment now uses an explicit permission-key filter.
Sidebar construction now uses the database membership role consistently across all dashboard pages; patient pages retain personal navigation, staff pages resolve their own overview and database-permitted modules. This is a correction to cross-cutting RBAC behavior, not acceptance of all 43 requirements. No schema migration or external call. Automated validation results follow in TEST_RESULTS.md; browser UAT remains pending.

## Shared organization logo — 2026-12-27
Public header/footer/login already resolved published organization CMS branding. Shared dashboard layout now resolves the same database `site.logo` for every role. Follow-up manage/result screens use the shared database logo partial instead of a fixed image; result redirects preserve organization identity in the session. Missing logo falls back to organization identity without a config image. Logo/favicon save paths and branding revision rollback now require organization Super Admin; organization-wide branding cannot be saved under clinic scope. Website CMS → Logo & colors provides the existing media picker; its save button is disabled for non-Super Admin editors. No schema or application-data modifications.
