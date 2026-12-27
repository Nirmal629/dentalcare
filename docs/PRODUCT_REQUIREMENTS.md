# Dental Clinic Management System — Product Requirements and AI Work Instructions

## Document control

- **Source:** *Dental Clinic Management System — Development Points*, supplied by the product owner; document date 24 December 2026.
- **Source status:** Draft. The source describes 43 development features in 12 modules; the clinic must confirm the open decisions below.
- **Working source:** The supplied requirement content and numbering are preserved in this file. The original DOCX is not committed to the repository; use this transcription as the source and do not add requirements by inference.
- **Purpose:** This is the in-repository product brief for developers and AI coding agents. Preserve source requirement IDs `REQ-001` through `REQ-043`.
- **Status authority:** The current implementation/status register is [REQUIREMENT_TRACEABILITY_MATRIX.md](./REQUIREMENT_TRACEABILITY_MATRIX.md). Do not infer a requirement's completion from this brief or from code presence alone.
- **Owner's additional delivery instruction:** Most features may already have been developed. Inspect and test the existing application before changing it. Complete all safely implementable pending work; only live third-party credential/provider actions may remain blocked for lack of credentials or authorization. Perform browser UAT by signing in as each available role and exercising its authorized menus and actions, including unauthorized-access checks. Build and maintain production-quality, responsive, accessible UI/UX with server-enforced RBAC. Report clearly when real clinic configuration, a user decision, credentials, or an authorized account is still needed; never simulate it as a completed live integration or clinic sign-off.

## 1. Purpose, scope, and product principles

Build one connected system in which appointments, arrivals, consultations, payments, follow-ups, patient history, product sales, website enquiries, content, marketing activity, accounts, and analytics can be managed without manual reconciliation. The system must support clinic staff in daily work, give the organization Super Admin appropriate organization-wide visibility, and allow doctors and later clinics to be added without rebuilding the core.

### In scope

- Online appointment requests, booking/confirmation, arrival check-in, and waiting notifications.
- Doctor consultation records, diagnosis, recommendations, medicines, completion communication, and follow-ups.
- Razorpay payment options, payment ledger, counter collection, receipts, and end-of-day totals.
- Automated follow-up reminders and patient cancellation/rescheduling.
- Patient/customer records, treatment history, consent, loyalty, and periodic messages.
- In-house product catalogue, separate product invoices, and online product ordering.
- Website services/specialities, SEO work, blogs, reach/click analytics, and marketing content.
- YouTube/Instagram publishing and opted-in WhatsApp Business communications.
- Consent-based website leads, assignment, prompt follow-up, and clinic selection.
- Accounts/CA access and export, Super Admin analytics, and doctor-specific workspaces.

Commercial and pricing arrangements are outside this brief. Do not invent treatment prices, tax rules, offers, provider credentials, or clinic policies.

### Product principles

1. Keep the existing Laravel application, database, frontend framework, and working behavior unless a demonstrated requirement needs a change.
2. Make the patient journey easy on mobile and understandable for patients with limited technology experience. Keep the counter workflow minimal and fast; give clinical users adequate context; make administration and reports clear on desktop and usable on mobile.
3. Every role has an individual login and only the navigation, records, and actions it needs. Menu hiding is not authorization: enforce organization, clinic, record ownership, role, and permission rules on the server.
4. All payment settlement belongs to the clinic account; a treating doctor does not receive or collect clinic money personally.
5. Use organization and clinic isolation throughout. A new doctor should be configurable without code changes to the core. A second clinic should not expose another clinic's records.
6. Protect health, identity, contact, and payment information. Collect only necessary data and record consent for the purposes described.
7. Preserve an auditable history for sensitive record edits, role/access changes, payments, exports, consent, and patient communication.
8. Use integer minor currency units or exact decimal arithmetic, database constraints, transactions, idempotency, and concurrency controls where applicable.
9. Show actionable validation, empty, loading, success, and failure states. Do not use disconnected/demo behavior in a production workflow or report a mocked integration as live.
10. Source feature statements are draft requirements, not confirmation of clinic policy. Resolve or safely configure the decisions in Section 10 before relying on them.

## 2. Users and responsibilities

| User / role | Required work and access boundary |
|---|---|
| Chandan / Doctor (role to confirm) | Receives a waiting-patient notification; opens an assigned patient/visit, records diagnosis, recommendations, medicines and treatment, completes consultation, and manages follow-ups. Confirm whether Chandan is the dentist before assigning a real account. |
| Archana / Front Desk | Uses a logged-in counter workspace to find arrivals, mark a patient present, assist patients with payment, issue receipts, and see the end-of-day total for permitted clinics. |
| Laxmi / Lead Executive | Sees new website leads promptly, calls the visitor, records outcome and chosen clinic, and books/requests an appointment. Configure an authorized backup caller. |
| Organization Super Admin | Manages permitted organization operations, content, accounts, access, settings and analytics; sees organization-wide data subject to platform/tenant boundaries; prepares for CA walkthrough. |
| Chartered Accountant (CA) | Has read/export-only access to authorized accounting data or uses a filing-ready spreadsheet; must not gain unrelated patient/clinical access. |
| SEO Executive | Works on approved website keywords, services, editorial queue, competitor observations and performance; doctor supplies keywords. SEO changes remain human-reviewed; do not promise automated ranking recovery. |
| Doctor / content author | Writes clinical records and may draft blogs/keywords. Clinical and editorial permissions are separate; publication requires the configured approval workflow. |
| Patient / Customer | May request a booking, view their own linked records/invoices/orders, pay through supported channels, and manage a follow-up. Can opt into/out of non-essential communications. |
| Platform Administrator (SaaS operation) | If required, provisions organizations through a separately authorized platform function. It is not the clinic Super Admin and must not receive routine clinical access by implication. |

Do not use personal names in seeded production accounts, hardcode names in business logic, or grant one role another role's permissions for convenience.

## 3. End-to-end patient journey

1. **Discover and enquire:** A visitor arrives through the website, search, blog, reel, or WhatsApp. An enquiry captures only details the visitor submits or consents to share, including source and requested clinic. The lead is persisted and promptly surfaced to the assigned caller and configured backup/team.
2. **Choose clinic and book:** The patient can choose an active clinic and submit an online booking request. The system confirms only when configured clinic/provider availability and booking rules permit; a request must not be presented as a confirmed reserved slot until it is actually confirmed.
3. **Arrive:** Front Desk finds the confirmed appointment and records arrival. The assigned doctor is notified that the patient is waiting.
4. **Consult:** The authorized doctor opens the assigned visit and records diagnosis, recommendations, medicines, treatment performed/processes, and any agreed follow-up.
5. **Complete:** Completion saves the clinical record and, when configured and consented, sends the patient a consultation summary. Delivery recipient, time, and outcome are recorded without leaking clinical details into unrelated logs.
6. **Schedule follow-up:** A follow-up is created from the recorded patient agreement and clinic rules. It is confirmed only after availability and collision rules are satisfied.
7. **Pay:** The patient can use available patient checkout or assisted counter collection. A QR/payment link is associated with the correct patient/visit/invoice. Each successful payment posts once to a traceable ledger and settles to the clinic account.
8. **Buy products:** In-visit and online product sales create a distinct product invoice. Online order/payment status and totals reconcile with the ledger; treatment and product invoices remain distinct.
9. **Follow up and retain:** An eligible patient receives a reminder five days before the follow-up date. A valid patient action cancels or requests rescheduling and updates the appointment workflow. Loyalty and periodic messages go only to eligible, opted-in recipients using approved templates and opt-out.
10. **Review and operate:** Authorized staff use role-specific dashboards, auditable reports, export, and analytics to manage operations. All user-facing outcomes and failed integrations are visible and recoverable.

## 4. Functional requirements — 43 features

The requirement IDs and feature names below preserve Appendix A numbering. The source's draft requirement statements and acceptance checks are elaborated here for testability; the traceability matrix records code references, routes, data, authorization, actual tests, status, and gaps.

### 4.1 Appointments & Booking

| ID | Feature | Requirement / minimum observable outcome | Primary role |
|---|---|---|---|
| REQ-001 | Online patient booking | A patient selects an active clinic and available appointment details, submits valid contact information, and receives a clear persisted confirmation/request state. The system enforces the configured booking horizon, slot duration, availability, duplicate, cancellation, and no-show rules; never overbooks a slot. | Patient |
| REQ-002 | Patient arrival check-in | Authorized Front Desk finds a confirmed appointment and marks the patient present at arrival; status and timestamp persist, scoped to the user's clinic. | Front Desk |
| REQ-003 | Waiting notification | The assigned doctor is notified when their patient is checked in; the notification/queue state is visible, idempotent, and failures can be inspected/retried. | System → Doctor |

### 4.2 Consultation

| ID | Feature | Requirement / minimum observable outcome | Primary role |
|---|---|---|---|
| REQ-004 | Doctor's consultation screen | An authorized doctor opens an assigned checked-in patient and visit, with only clinically permitted history/context. | Doctor |
| REQ-005 | Diagnosis entry | Doctor records and saves the visit diagnosis against the correct patient, appointment, clinic, and doctor. | Doctor |
| REQ-006 | Recommendations entry | Doctor records recommendations given to the patient against the visit. | Doctor |
| REQ-007 | Medicines entry | Doctor records medicines prescribed; any structured prescription requirements must be confirmed before assuming dose, frequency, duration, or format. | Doctor |
| REQ-008 | Consultation completion (email + record) | On completion, the system persists the visit date, treatment/processes, recommendations, diagnosis and medicines; sends the configured patient email only when eligible; records delivery status and avoids duplicate completion/email. | Doctor / System |
| REQ-009 | Follow-up auto-scheduling | When a patient agrees to follow-up, completion creates or updates one linked follow-up using clinic/provider availability and configured rules; staff can confirm it and the patient sees the real status. | System |

### 4.3 Payments & Ledger

| ID | Feature | Requirement / minimum observable outcome | Primary role |
|---|---|---|---|
| REQ-010 | Counter payment — Archana's portal | Logged-in authorized Front Desk initiates the correct patient's/visit's QR payment. The QR identifies a clinic-owned payment request and never exposes another patient's data. | Front Desk / Patient |
| REQ-011 | Self payment — patient login | Authenticated patient can view and pay only their own eligible invoice/charge; payment status is confirmed by trusted provider evidence. | Patient |
| REQ-012 | Razorpay integration | UPI/card payment uses provider APIs and verified signed webhooks; retries and duplicates are idempotent. Store a card only through Razorpay tokenization with explicit patient consent; never store raw card data. Live merchant operations require credentials and authorization. | System / Razorpay |
| REQ-013 | Payment ledger | Each successful payment appears once with patient, appointment/time slot, integer-minor-unit amount, channel, method, destination clinic account, invoice/reference, provider transaction where applicable, and audit trail. | System |
| REQ-014 | Counter payment for non-tech-savvy patients | Front Desk has a short, accessible assisted workflow for configured counter methods, patient matching, confirmation and receipt. Never record cash for a pending/paid gateway charge or silently duplicate a payment. | Front Desk |
| REQ-015 | End-of-day payment receipt | Authorized user can see/export the day's totals across channels, with channel-level amounts, timezone/day boundary, outstanding/failed/refund state, and reconciliation differences visible. | System / Front Desk |

### 4.4 Follow-ups & Reminders

| ID | Feature | Requirement / minimum observable outcome | Primary role |
|---|---|---|---|
| REQ-016 | Automated follow-up reminder | Eligible confirmed follow-ups are queued for delivery five days before the due date using approved content and the patient's consent/preferences. Delivery attempts/outcomes are logged; duplicate sends are prevented. | System |
| REQ-017 | Cancel / reschedule from reminder | An expiring, one-time patient action allows cancellation or reschedule request; authorization and replay are checked, availability/conflicts are enforced, and the appointment calendar/status updates accurately. | Patient / System |

### 4.5 Customer Database & Loyalty

| ID | Feature | Requirement / minimum observable outcome | Primary role |
|---|---|---|---|
| REQ-018 | Customer database | One protected patient record links the patient, permitted contact details, clinic preference, appointment/consultation/treatment history, loyalty state and message consent. Matching/merging must not guess identity. | System |
| REQ-019 | Loyalty program | Authorized users configure offer rules; earn/redeem/discount calculations are auditable and apply only within configured eligibility, validity, and product/treatment rules. | System |
| REQ-020 | Periodic messages | Festival, next-visit and loyalty messages use approved templates, schedule/idempotency, consent and opt-out; failures are visible. | System |

### 4.6 In-house Products & E-commerce

| ID | Feature | Requirement / minimum observable outcome | Primary role |
|---|---|---|---|
| REQ-021 | In-house product catalogue | Authorized clinic staff manage approximately ten product entries (examples include toothbrushes), price, SKU, availability and, after decision, stock. Product names/prices are clinic configuration, not hardcoded assumptions. | Clinic staff |
| REQ-022 | E-commerce integration — Our Products | The public store lists only available tenant products; a customer can order remotely when a supported checkout/shipping/pickup workflow is configured. Orders and payment state synchronize without duplicate ledger entries. | System / Customer |
| REQ-023 | In-visit product billing | An in-visit product sale records patient, visit, product, quantity, and immutable price snapshot; inventory is updated if stock control is enabled. | System |
| REQ-024 | Separate product invoice | Product sale creates an invoice separate from treatment and links its total/payment/refund state to the ledger and authorized export. | System |

### 4.7 Website, SEO & Advertising

| ID | Feature | Requirement / minimum observable outcome | Primary role |
|---|---|---|---|
| REQ-025 | Services & specialities on website | CMS-managed public pages list the approved services, specialities, clinic equipment/products (source examples: iTero machine, dental chairs/beds), relevant clinic keywords, accurate contact details, metadata and accessible content. | Website / SEO |
| REQ-026 | SEO pipeline | SEO Executive manages a continuous, auditable keyword/work queue; doctor can provide keywords; approved changes and outcome evidence are recorded. No ranking guarantee or unapproved autonomous edits. | SEO Executive |
| REQ-027 | Blogging section | Doctor can draft content and authorized Super Admin reviews/approves/publishes systematically with author, status and publication history. | Doctor / Super Admin |
| REQ-028 | Click / reach tracking | Authorized users can view privacy-conscious, consent-respecting blog/page reach and clicks, with date range and source where available. | System |

SEO is the immediate priority in the source brief. Strengthen the existing website's technical SEO and metadata first without fabricating medical claims, clinic credentials, locations, equipment, or keyword performance.

### 4.8 Social Media Marketing

| ID | Feature | Requirement / minimum observable outcome | Primary role |
|---|---|---|---|
| REQ-029 | YouTube reels | Authorized user prepares and publishes an approved short video to the configured clinic YouTube channel; provider result and failure are recorded. | Clinic |
| REQ-030 | Cross-posting to Instagram & website | One approved reel fans out to configured Instagram and website destinations with separate delivery status, retry/idempotency and content review. | System |
| REQ-031 | WhatsApp Business API broadcasts | Approved templates send only to opted-in contacts with permitted frequency and working opt-out; delivery/failure is auditable. | System |

### 4.9 Lead Capture

| ID | Feature | Requirement / minimum observable outcome | Primary role |
|---|---|---|---|
| REQ-032 | Website visitor capture | A visitor's submitted/consented details, clinic preference, source page/campaign and receipt time are securely persisted; collect no covert visitor identity. | System |
| REQ-033 | Lead follow-up call | Assigned Lead Executive sees new leads promptly and logs call time, outcome, notes and booking next step; backup behavior is configurable and auditable. | Lead Executive |
| REQ-034 | Clinic choice on the call | Caller records the clinic the patient selects (source examples: Ajalganj or this clinic); only active clinics in the same organization are selectable. | Lead Executive |
| REQ-035 | Instant lead details on website click | On a consented enquiry/click-to-contact action, the system immediately alerts the configured caller and backup/team with only provided details, source, time and selected/preferred clinic; alert failures are visible. | System |

Click-to-call or messaging intent alone does not authorize covertly collecting a visitor's identity. Capture details only when the visitor provides them or grants the required consent.

### 4.10 Accounts & CA Filing

| ID | Feature | Requirement / minimum observable outcome | Primary role |
|---|---|---|---|
| REQ-036 | Accounts & CA filing | CA receives permission-limited read/export access to a filing-ready, auditable report (including Excel-compatible output if agreed), with totals and invoice/payment references that do not need manual re-entry. | Super Admin / CA |

Tax treatment, invoice format, export columns, gateway settlement, refund accounting and CA workflow require confirmation; do not infer tax advice.

### 4.11 Analytics & Monitoring (Super Admin)

| ID | Feature | Requirement / minimum observable outcome | Primary role |
|---|---|---|---|
| REQ-037 | Daily website clicks | Super Admin sees daily website click/event counts for the selected organization and timezone, with the metric definition visible. | Super Admin |
| REQ-038 | Monthly website clicks | Super Admin sees monthly counts for a stated date range and comparable period. | Super Admin |
| REQ-039 | Previous-month comparison | Current and previous-month counts are compared on equivalent date ranges; configured drops (source example 100 to 90) are flagged and linked to evidence. | Super Admin |
| REQ-040 | Super admin sees everything | One Super Admin workspace brings together the modules they are authorized to administer and meaningful operational/analytics summaries, with organization boundaries and least privilege preserved. | Super Admin |
| REQ-041 | Competitor SEO response loop | SEO Executive records evidence of competitor changes, proposes keyword/content action, and receives human review/approval. This is a continuous workflow, not an unsupported claim of automatic search-ranking repair. | SEO Executive |

### 4.12 Multi-Doctor Expansion

| ID | Feature | Requirement / minimum observable outcome | Primary role |
|---|---|---|---|
| REQ-042 | Dashboard per doctor | Each doctor has an individual dashboard showing their permitted daily appointments, waiting patients, consultation entry and follow-ups; an authorized admin can add a doctor through configuration without changing core code. | System / Doctor |
| REQ-043 | Two doctors appointed | The system supports the two initially appointed doctors and later additions; doctor activity is attributed correctly while all money settles to the clinic account. The actual roster and business rules are configuration, not seed data. | Clinic |

## 5. Data and relationships

| Record | Required source fields / relationships |
|---|---|
| Patient / customer | Name; contact details; clinic preference; treatment history; loyalty status; purpose-specific message opt-in/withdrawal. Link to an account only after identity confirmation. |
| Appointment | Patient, organization, clinic, doctor, date/time slot, state (`booked`, `present`, `completed`, `cancelled`, `rescheduled` or explicitly defined workflow states), timestamps and status history. |
| Consultation | Patient, appointment, clinic, doctor, date, diagnosis, recommendations, medicines, treatment done/processes, agreed follow-up, completion and audit. |
| Payment / ledger entry | Patient and appointment/invoice, slot, integer-minor-unit amount, channel (`portal QR`, patient login, counter), method (UPI/card/cash only if configured), clinic account, provider/invoice reference, idempotency key and timestamps. |
| Product sale | Product, quantity, price snapshot, separate product invoice, linked patient/visit where applicable, order, payment/refund and stock movements if enabled. |
| Lead | Visitor-provided details, consent, source page/campaign, receipt time, tenant/clinic, assigned caller, backup/notification state, call outcome and clinic chosen. |
| Content | Services, specialities, keywords, clinic-approved blogs and publication history, reels/destinations/status, website content and image/media references. |
| Analytics | Consent-appropriate daily/monthly website events and blog reach/click measures, comparison periods, timezone, drop alerts and source provenance. |

Patient, appointment, consultation, payment and product sale must be linked to enable a complete authorized patient history and reconcilable daily money trail. Enforce tenant/clinic ownership and referential constraints in the database as well as application code. Avoid cross-clinic identity linking unless the owner approves an explicit policy.

## 6. Integrations and provider boundaries

| Integration | Required behavior | Verification boundary |
|---|---|---|
| Razorpay | UPI/card checkout, consented provider tokenization only, signed webhooks, idempotency, reconciliation, refunds and clinic settlement references. | Unit/feature/sandbox verification may proceed without live credentials. Live payment, webhook, settlement, refund, or card-token validation requires owner-supplied sandbox/live credentials and explicit authorization. Never use real money during development. |
| Email | Consultation summary and reminders; record recipient, template/version, queued/sent/failed times and provider response; exclude unnecessary clinical details. | Fake/local mail proves application behavior only. Live transport/delivery needs approved sender and credentials. |
| Meta WhatsApp Business API | Approved templates, opted-in recipients, frequency control, opt-out and delivery results. | Provider setup/template approval and real sends are credentialed external operations; do not send without explicit authorization. |
| YouTube / Instagram | Approved one-upload fan-out, per-destination status and safe retry. | Sandbox/stub is not actual publication. Live publishing requires account authorization and explicit approval. |
| E-commerce | Public catalogue and order/payment state synchronization with separate product invoice and ledger. | Local order test is not a live third-party store integration. Provider and fulfillment choice must be confirmed. |
| Website analytics | Daily/monthly clicks, blog reach and lead-source attribution with consent/privacy safeguards. | Clearly distinguish first-party event tracking from verified external analytics provider data. |
| Excel-compatible export | CA-readable, scoped and audited financial export with documented columns/totals. | Confirm CA's required format and tax/accounting conventions before asserting filing acceptance. |

Keep integrations behind existing interfaces/adapters. Missing credentials must cause explicit, inspectable blocked/unavailable states, not fake success. Do not put secrets in source, documentation, test fixtures, logs, browser evidence, or screenshots.

## 7. Dashboards, menus, RBAC, and UI/UX acceptance

| Workspace | Minimum authorized menu/workflow |
|---|---|
| Doctor | Own appointments and waiting queue; assigned consultation and history; recommendations/medicines; completion; follow-ups; content draft only if separately granted. |
| Front Desk | Permitted clinic arrivals/check-in; patient lookup limited to operational need; counter payment/receipt and day totals; appointment/follow-up queue. No unrestricted clinical notes or admin access. |
| Lead Executive | Permitted new/assigned leads; caller/clinic choice; call outcome and booking follow-up. No unrelated patient clinical/payment data. |
| Super Admin | Organization-wide permitted overview and administration: clinics, users/roles, appointments, patients, payment/accounting, products, leads, content, analytics, audit and settings, according to individually granted permissions. |
| SEO Executive | SEO keywords/work queue, services/content and blog publication workflow only as authorized; competitor evidence and click/reach reporting. |
| Chartered Accountant | Read/export-only financial and invoice records needed for filing; no edit, clinical or unrelated lead access. |
| Patient | Own appointments, linked history, consultation summaries when available, invoices, checkout, product orders and follow-up actions. No access to another patient. |

### Required UI quality

- Preserve the existing UI stack and shared design system. Deliver a professional, consistent hierarchy, clear labels, descriptive navigation, readable forms/tables and role-appropriate dashboards.
- Responsive layouts must support patient/staff mobile tasks and doctor/admin desktop work without hidden required actions or horizontal overflow.
- Meet accessible keyboard navigation, focus visibility, headings/labels, form error association, contrast, screen-reader names, semantic controls and non-color-only status indication.
- Make counter tasks minimal and resilient; make the doctor encounter flow focused; make financial reports reconcilable; make admin configuration explicit and safe.
- For every menu/action, provide contextual empty/loading/success/error states, validation, safe confirmation for consequential actions, and feedback that identifies what changed.
- Only show a menu when the signed-in user has access, but also test direct URL, HTTP verb, altered IDs, another tenant/clinic, role and permission denial at the server.
- Do not show seeded/sample business data as real clinic activity. Label synthetic UAT accounts/data conspicuously and keep them isolated from production/local clinic data.

## 8. Security, privacy, reliability, and operational quality

The source describes these as proposed standards to confirm/improve, not clinic-specific rules:

- Individual authentication, session protection, least-privilege role/permission checks, organization and clinic isolation, and an audit trail for payment, record changes and exports.
- Encryption in transit and at rest; private access-controlled storage for medical documents; regular backups and a demonstrated restore test.
- Purpose-specific, recorded consent for card tokenization, WhatsApp, email/marketing and analytics where required; easy opt-out and retention/deletion policy.
- Handle payment failure, duplicate callback, timeout, refund, reversal and recovery without corrupting ledger totals. Each gateway entry is traceable to a provider transaction where applicable.
- Idempotent notification/reminder delivery, delivery attempt/failure logs, retry policy and visible operational monitoring.
- Transactional persistence, concurrency protection, database uniqueness/foreign keys/indexes, precise money, safe exports and no sensitive data in URLs/logs.
- Validate positive, negative, boundary, unauthorized, duplicate, concurrent and provider-failure scenarios where applicable. No destructive command against an existing or production database.
- Deployment checks, dependency/security checks, backups/recovery runbook, monitoring, HTTPS/cookie/session/secret configuration and rollback plan before production acceptance.

## 9. Suggested phasing from source

SEO strengthening begins first and may proceed in parallel with core workflows; phases must be dependency-driven and no feature is accepted merely because its phase is done.

1. **Phase 1:** Website services/keywords and SEO strengthening; booking, check-in and waiting notification; consultation record and patient email; Razorpay payments and ledger; follow-up scheduling and five-day reminder.
2. **Phase 2:** Patient database and loyalty; in-house products, separate invoice and e-commerce; instant lead capture/alerts/call follow-up; accounts and CA export.
3. **Phase 3:** Social cross-posting and WhatsApp broadcasts; Super Admin analytics/month comparison and competitor SEO workflow; per-doctor dashboard scaling.

Prioritize complete safe, credential-independent functionality first. Preserve the original REQ IDs and document dependencies, blockers, and re-phasing in the traceability matrix and progress records.

## 10. Decisions to confirm; never silently assume

1. Clinic names, addresses, branding and website domains; whether patient clinic choices are Ajalganj and another clinic; active clinic hours.
2. Doctor roster, specialties, working days, slot length and whether Chandan is the dentist.
3. Booking lead time, cancellation/reschedule cutoff, no-show behavior, provider availability and conflict policy.
4. Razorpay merchant and settlement account; invoice numbering/format, tax/GST treatment, refunds, partial/split payment and day close.
5. Loyalty eligibility, 10%/15% offer rules, validity and applicability to treatment versus products.
6. Product list (about ten), actual prices, stock rules, fulfillment, delivery/pickup and commerce provider.
7. Website domain/hosting; approved services/equipment claims and starting keywords; blog author/reviewer/publisher permissions.
8. Lead data/consent wording, primary and backup caller, response SLA, retention and notification channels.
9. WhatsApp Business account/number, approved templates/frequency, opt-out; approved email sender.
10. Patient-facing languages (e.g. English/Hindi) and approved translations.
11. Existing patient/appointment/payment migration scope, identity reconciliation and retention; CA's export template.
12. SaaS tenant onboarding, platform administrator boundary, domain ownership, tenant isolation/backup model, and production hosting/cost/support.

Until resolved, keep the relevant policy configurable or mark the feature blocked/partial. Do not activate a clinic, invent a schedule/doctor/charge, create patient business data, send messages, execute payment, or deploy solely to make a test pass.

## 11. Developer / AI agent operating contract

For each explicitly assigned tranche or user-authorized continuation:

1. Read `AGENTS.md`, this file, the traceability matrix, task tracker, progress, issues, architecture, open decisions, test cases/results and current Git changes before acting. Inspect the actual routes, middleware, requests, controllers, services, models, migrations, views, assets, integrations and tests for the assigned behavior.
2. Treat the supplied 43-feature brief as the source of requirement wording. Preserve IDs. Do not claim unsupported functionality. Update actual implementation references, screens/routes/tables, authorization, tests, result and blocker in the matrix.
3. Check existing behavior and tests before editing. Implement the smallest complete Laravel-conventional change; do not replace working libraries/frameworks or expand scope.
4. For each role, verify navigation and every relevant menu/action with a logged-in account, plus direct unauthorized route/action attempts. Use isolated synthetic accounts/data for automated UAT; never repurpose real patient records.
5. Perform browser UAT for user-facing paths at desktop and mobile widths: sign in, inspect each role's visible menu, open each accessible workflow, submit valid/invalid actions, verify persisted state/results, and confirm forbidden records/actions are denied. Keep screenshots/notes free of secrets and patient data.
6. Run targeted tests, then appropriate regression/build/accessibility checks; iterate on failures. State exact command and actual pass/fail/skipped counts. Browser or source inspection does not substitute for executed behavior.
7. Third-party live credentials are the only blanket external dependency exclusion in the owner's instruction. Complete local workflows, interface/adapters, sandbox or fake tests, configuration/error handling and documentation without secrets. Mark live provider interactions separately as `BLOCKED`/`UAT PENDING`; do not claim them complete.
8. For unresolved clinic decisions, ask the owner when required to safely implement; otherwise use explicitly configurable behavior and record the unresolved impact. Do not mark requirements `VERIFIED` or `ACCEPTED` without all applicable criteria and actual evidence.
9. Update persistent records after each phase: `TASK_TRACKER.md`, `PROGRESS.md`, `ISSUES_LOG.md`, `docs/DEVELOPMENT_PROGRESS.md`, `docs/REQUIREMENT_TRACEABILITY_MATRIX.md`, `docs/TEST_CASES.md`, and `docs/TEST_RESULTS.md`; update architecture/security/integration/deployment decisions when affected.
10. End with a concise tranche report: IDs; existing/new/changed behavior and files; schema/data changes; screens/routes; RBAC/security; integrations; exact test/browser commands and counts; defects fixed/open; verified vs unverified; blockers; next safe action.

### Allowed requirement status values

Use only: `NOT STARTED`, `PARTIALLY IMPLEMENTED`, `IMPLEMENTED BUT NOT VERIFIED`, `VERIFIED`, `FAILED`, `BLOCKED`, `UAT PENDING`, `ACCEPTED`.

- `VERIFIED` requires applicable implementation, automated tests, authorization/tenant checks, and browser workflow evidence where user-facing; do not treat provider mocks as live provider verification.
- `ACCEPTED` additionally requires clinic-owner/UAT sign-off against clinic rules and data. The source asks for end-to-end checks with real clinic data; synthetic UAT proves application behavior but is not clinic acceptance.
- Keep separately credential-blocked live integration checks explicit; do not hold unrelated local behavior incomplete because an external account is unavailable.

## 12. Developer deliverables described in source

- Module-by-module estimate/timeline for the 12 modules; Phase 1 estimate separately (commercial arrangements remain separate).
- Proposed technology stack, hosting, recurring infrastructure cost and maintenance/support terms.
- Approach, dependencies and third-party charges for Razorpay, WhatsApp Business API, social cross-posting, e-commerce and analytics.
- Decisions/proposals for Section 10 that affect cost, schedule or workflow.
- How doctors and later clinics are added without rebuilding core, with cost handled outside this development brief.
- Testing, role-specific training (Front Desk, Doctor, Lead Executive, Super Admin) and safe go-live plan.

## Appendix A. 43-feature sign-off checklist

Tick a feature only after its real acceptance criteria and evidence are met. For code verification use isolated synthetic data; reserve clinic-data sign-off for authorized UAT.

| # | ID | Module | Feature | Owner |
|---:|---|---|---|---|
| 1 | REQ-001 | Appointments & Booking | Online patient booking | Patient |
| 2 | REQ-002 | Appointments & Booking | Patient arrival check-in | Front Desk |
| 3 | REQ-003 | Appointments & Booking | Waiting notification | System / Doctor |
| 4 | REQ-004 | Consultation | Doctor's consultation screen | Doctor |
| 5 | REQ-005 | Consultation | Diagnosis entry | Doctor |
| 6 | REQ-006 | Consultation | Recommendations entry | Doctor |
| 7 | REQ-007 | Consultation | Medicines entry | Doctor |
| 8 | REQ-008 | Consultation | Consultation completion (email + record) | System |
| 9 | REQ-009 | Consultation | Follow-up auto-scheduling | System |
| 10 | REQ-010 | Payments & Ledger | Counter payment — Archana's portal | Front Desk / Patient |
| 11 | REQ-011 | Payments & Ledger | Self payment — patient login | Patient |
| 12 | REQ-012 | Payments & Ledger | Razorpay integration | System / Razorpay |
| 13 | REQ-013 | Payments & Ledger | Payment ledger | System |
| 14 | REQ-014 | Payments & Ledger | Counter payment for non-tech-savvy patients | Front Desk |
| 15 | REQ-015 | Payments & Ledger | End-of-day payment receipt | System |
| 16 | REQ-016 | Follow-ups & Reminders | Automated follow-up reminder | System |
| 17 | REQ-017 | Follow-ups & Reminders | Cancel / reschedule from reminder | Patient / System |
| 18 | REQ-018 | Customer Database & Loyalty | Customer database | System |
| 19 | REQ-019 | Customer Database & Loyalty | Loyalty program | System |
| 20 | REQ-020 | Customer Database & Loyalty | Periodic messages | System |
| 21 | REQ-021 | In-house Products & E-commerce | In-house product catalogue | Clinic |
| 22 | REQ-022 | In-house Products & E-commerce | E-commerce integration — Our Products | System |
| 23 | REQ-023 | In-house Products & E-commerce | In-visit product billing | System |
| 24 | REQ-024 | In-house Products & E-commerce | Separate product invoice | System |
| 25 | REQ-025 | Website, SEO & Advertising | Services & specialities on website | Website |
| 26 | REQ-026 | Website, SEO & Advertising | SEO pipeline | SEO Executive |
| 27 | REQ-027 | Website, SEO & Advertising | Blogging section | Doctor / Super Admin |
| 28 | REQ-028 | Website, SEO & Advertising | Click / reach tracking | System |
| 29 | REQ-029 | Social Media Marketing | YouTube reels | Clinic |
| 30 | REQ-030 | Social Media Marketing | Cross-posting to Instagram & website | System |
| 31 | REQ-031 | Social Media Marketing | WhatsApp Business API broadcasts | System |
| 32 | REQ-032 | Lead Capture | Website visitor capture | System |
| 33 | REQ-033 | Lead Capture | Lead follow-up call | Lead Executive |
| 34 | REQ-034 | Lead Capture | Clinic choice on the call | Lead Executive |
| 35 | REQ-035 | Lead Capture | Instant lead details on website click | System |
| 36 | REQ-036 | Accounts & CA Filing | Accounts & CA filing | Super Admin / CA |
| 37 | REQ-037 | Analytics & Monitoring (Super Admin) | Daily website clicks | Super Admin |
| 38 | REQ-038 | Analytics & Monitoring (Super Admin) | Monthly website clicks | Super Admin |
| 39 | REQ-039 | Analytics & Monitoring (Super Admin) | Previous-month comparison | Super Admin |
| 40 | REQ-040 | Analytics & Monitoring (Super Admin) | Super admin sees everything | Super Admin |
| 41 | REQ-041 | Analytics & Monitoring (Super Admin) | Competitor SEO response loop | SEO Executive |
| 42 | REQ-042 | Multi-Doctor Expansion | Dashboard per doctor | System |
| 43 | REQ-043 | Multi-Doctor Expansion | Two doctors appointed | Clinic |

## Appendix B. End-to-end acceptance checks

1. Patient submits a valid booking; Front Desk checks them in; the assigned doctor is notified and records diagnosis, recommendations and medicines; completion persists and sends the eligible email; a follow-up is scheduled without a duplicate or availability conflict.
2. Counter QR, patient login and counter-assisted payment each appear once in the ledger with patient, slot, amount and clinic destination; daily totals reconcile against trusted provider settlement data where available. Sandbox results are not real settlement.
3. An eligible reminder is queued/sent five days before follow-up; cancel/reschedule action is secure, one-time, updates the appointment workflow/calendar, and reports availability conflicts.
4. In-clinic and online product purchases create distinct product invoices and reconcile to orders, inventory (if enabled), payment/refund state and ledger.
5. Website enquiry alerts the assigned lead caller/backup promptly with consented details/source; the caller logs outcome and patient-selected clinic.
6. Super Admin sees daily/monthly clicks, comparable previous-month range, metric source/timezone, and a clear configured drop flag.
7. Admin adds a doctor through configuration; doctor sees only their own assigned work and revenue still settles to the clinic account.
8. CA reviews/exports an agreed filing format and can reconcile totals without manual re-entry.
9. Each role signs in and sees only its permitted menus; each menu's permitted workflow works; direct unauthorized URLs/actions, altered tenant/clinic/record IDs, and cross-user patient access are denied and audited where applicable.
10. Desktop and mobile browser checks confirm responsive navigation/forms/tables, keyboard and focus usability, accessible labels/errors/statuses, and no critical console/network errors.

## Visitor review workflow � owner request, 2026-12-27

Additional explicit scope: visitors submit display name, 1�5 rating, review and publication consent. New submissions remain pending/draft. An authorized organization-wide administrator sees submissions and decides to approve/publish, hide or reject them. Only approved/published database reviews appear publicly, with escaped text and their actual name/rating/source. Existing CMS/config testimonial fallback remains when there are no published database reviews; no Google import was added. This request supplements the public CMS scope; original REQ-001 through REQ-043 wording and statuses are unchanged.

Acceptance: validate inputs and consent; derive organization from website host; ignore client publication/tenant fields; reject inactive/unmapped websites; deduplicate retries; throttle spam; require active membership and clinics.manage; enforce organization/clinic scope; audit moderation atomically; verify pending/hidden/rejected reviews stay private; preserve public CMS behavior. Browser UAT remains pending.


REQ-027 current implementation note (2026-12-27): Homepage and blog guide links resolve to local tenant-backed article pages, and configured guides are editable in Website CMS ? Homepage and articles. The required Doctor draft and Super Admin approval/publication history workflow remains open; status stays PARTIALLY IMPLEMENTED.

## Patient registration and account management — owner-requested cross-cutting scope

This supplementary request does not add or renumber any source requirement. A guest should be able to create a patient portal account on the website for a host-mapped organization with an active clinic, then sign in and access only their own linked patient portal. Registration must validate tenant and clinic scope, create a patient-only membership and a new linked profile, and never silently merge with an existing clinical record.

Organization Super Admins need organization-scoped user/role administration. Identity and membership edits must preserve linked profile consistency, protect the last active Super Admin, prevent self-deactivation, audit changes, and retain clinical, financial and audit history when access is revoked. Patient role/clinic access remains managed through patient-profile linking. Hard deletion is not provided for linked/historical accounts.

Verified with synthetic isolated SQLite feature and browser UAT. Registration, patient sign-in, patient-to-staff 403, Super Admin identity edit and deactivation/reactivation passed. The mapped local website still requires an authorized administrator to configure an active clinic before public signup is available there; clinic-owner acceptance and broader role-by-role browser UAT remain pending.
