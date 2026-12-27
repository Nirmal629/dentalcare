# Open Decisions Register — Tranche 01

| ID | Decision or blocker | Why it matters | Current evidence | Needed input | Status |
|---|---|---|---|---|---|
| OD-001 | Original 43-point Development Points document source | Required source of truth for functional scope, acceptance criteria, dependencies and tranche mapping | Product owner supplied the source content; IDs REQ-001–REQ-043 are captured in `PRODUCT_REQUIREMENTS.md` and mapped in `REQUIREMENT_TRACEABILITY_MATRIX.md`. DOCX itself is not committed. | None for current scope; preserve the captured wording and do not infer requirements | RESOLVED |
| OD-002 | Clinical and operational rules unknown | Cannot safely infer scheduling, patient record identity, billing, privacy, retention, cancellation or access rules | Appointment requests, consultation records and clinic-scoped patient profiles exist; identity reconciliation and clinical-record policy remain unresolved | Resolve against original requirements and clinic policy during requirement analysis | OPEN |
| OD-003 | Dependency advisory status unknown | Composer audit requires Packagist access | `composer audit` failed to reach Packagist | Run audit in a network-enabled environment | OPEN |
| OD-004 | SaaS tenancy direction | User has confirmed the product should support configurable settings through a Super Admin dashboard and be developed as SaaS | User message on 2026-12-25 | Treat Organization → Clinic as the tenancy hierarchy; make business rules configurable and keep cross-tenant isolation mandatory | RESOLVED — product direction |
| OD-005 | SaaS hosting and isolation model | A shared database with `organization_id` scoping and a database-per-tenant model have different operational and security properties | No hosting or isolation selection in the brief | Recommend shared database with strict tenant scoping for initial delivery, subject to security review | PROPOSED |
| OD-006 | Organization onboarding and platform operator | Brief defines Super Admin but does not define SaaS platform-level account ownership or tenant onboarding | User confirmed SaaS model | Define a Platform Administrator separate from each clinic organization's Super Admin; use controlled provisioning, no public tenant signup by default | PROPOSED |
| OD-007 | Public website domain and lead alert fallback | Public enquiries must resolve to exactly one tenant and reach an active caller when a primary assignee is unavailable | Website tenant matches `organizations.settings.website_domains`; a single active organization is a safe fallback. New leads notify all active Lead Executives and Super Admins, but no UI configures domains or primary/backup callers | Add reviewed domain mapping and primary/backup assignment settings with delivery monitoring | OPEN |

## Status correction — 2026-12-25

The original Development Points document has since been supplied. REQ-001 through REQ-043 are mapped in `REQUIREMENT_TRACEABILITY_MATRIX.md`; OD-001 is resolved. Important workflow decisions still open include appointment availability and collision policy, whether a doctor may edit a completed consultation, structured prescription format, patient communication consent and completion email behavior, retention/access policy for clinical records, and follow-up scheduling rules. Keep these configurable or resolve them before expanding dependent workflows.

Follow-up scheduling currently records patient-agreed preferred date/time as a pending request so clinic staff can confirm availability. The doctor-entered interval/date rule and conflict handling remain open. The current reminder policy sends email only to consented patients with an email address five days before the appointment; production provider, delivery monitoring and availability-aware patient rescheduling still need validation.

Patient identity policy remains open: no automatic merge is performed because shared phone/email and name collisions can link the wrong clinical history. Staff can explicitly choose an existing profile from the same clinic or create one at confirmation. Legacy appointment-to-patient reconciliation and any cross-clinic identity sharing need an approved clinic workflow before backfill.

Local setup note: lead tests use synthetic organizations, clinics and roles. The shared local MySQL workspace currently has no active clinic, so no real lead form can submit until one is configured. Do not seed clinic or patient data without owner-provided details.

### REQ-033 through REQ-035 ? clinic caller preferences

Super Admins with leads.view and leads.manage can update their permitted clinics from Leads > Automatic caller assignment via PUT /workspace/{organization}/leads/routing/{clinic}. Organization.settings.lead_routing stores ordered caller IDs by clinic. No migration required. New enquiries use the first eligible caller or the shared queue. Eligibility depends on active membership, clinic, role and both permissions. This resolves the caller settings portion of OD-007. Website domain administration remains open.

LeadPipelineTest covers fallback after clinic reassignment, notification exclusion, unauthorized settings changes and invalid clinic selection. SQLite in memory, vendor/bin/phpunit --stop-on-failure, 48 passed, 379 assertions, zero failed or skipped. Browser UAT and concurrent MySQL requests remain unverified.
### REQ-013 to REQ-015 cash counter

Migration 000016 applied locally. visit_payments links a completed visit to its clinic and patient with a composite key. Payments in the workspace requires payments.view and posting also requires payments.collect. Existing front-desk and super-admin roles receive both. New custom roles require explicit grants. The ledger records integer paise, a clinic cash account, a UTC timestamp and a receipt snapshot. Each visit accepts one full cash payment. Daily totals default to Asia/Kolkata unless organization settings specify billing_timezone.

PatientDirectoryTest covers duplicate and conflicting amounts, receipt access, clinic isolation and daily cash totals. SQLite vendor/bin/phpunit passed 54 tests and 456 assertions without failures or skips. Browser printing, concurrent MySQL posting, fee approval, refunds, split payments, gateway reconciliation and formal day closure remain open. No real payment was processed.
### REQ-011 patient billing foundation

Migration 000017 applied locally. Patient profiles store portal_user_id with one link per clinic and account. PatientDirectoryController requires patients.view and patients.manage plus explicit identity confirmation to link or revoke an active patient login. VisitPaymentController requires payments.view and payments.collect to issue a fixed appointment charge in paise. The patient dashboard lists linked charges and recorded cash payments. The general workspace now checks appointments.view before querying recent visits.

PatientDirectoryTest covers ownership, staff-account rejection, revocation, payment amount mismatch and workspace privacy. SQLite vendor/bin/phpunit passed 55 tests and 481 assertions without failures or skips. Online payment, invoice corrections, browser UAT and operational identity checks remain outstanding.