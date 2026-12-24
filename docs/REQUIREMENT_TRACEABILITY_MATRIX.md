# Requirement Traceability Matrix

Source: *Dental Clinic Management System â€” Development Points*, dated 24 December 2026. Requirements are draft as stated in the brief. Acceptance checks below decompose the feature into observable behavior without resolving clinic decisions silently.

| ID | Original requirement | Acceptance criteria | Existing implementation / gap | Dependencies | Proposed implementation | Tranche | Status |
|---|---|---|---|---|---|---|---|
| REQ-001 | Online patient booking | Patient submits valid clinic, doctor, date/time and contact; booking is persisted and confirmed | Public clinic-scoped request form persists a pending request; staff later assigns an active same-clinic doctor and confirms it. Availability conflict checking and a patient account are not implemented; requested time is not auto-confirmed. | Tenant, clinic, provider, configurable availability | Booking and availability service/UI | 04 | PARTIALLY IMPLEMENTED |
| REQ-002 | Patient arrival check-in | Authorized front desk marks a booked patient present and timestamp is recorded | `POST /frontdesk/{organization}/appointments/{appointmentRequest}/check-in`, server permission, org/clinic scoping, row lock and timestamp are implemented. | REQ-001, RBAC | Clinic-scoped check-in queue | 04 | PARTIALLY IMPLEMENTED |
| REQ-003 | Waiting notification | Assigned doctor receives a waiting notification after check-in | Database notification is persisted for the assigned doctor and waiting queue is shown in doctor dashboard. Delivery retry/queue monitoring and browser workflow remain unverified. | REQ-002, notification channel | Queue-backed notification and failure log | 04 | PARTIALLY IMPLEMENTED |
| REQ-004 | Doctor's consultation screen | Doctor sees authorized patient and visit context | Assigned checked-in patient context and consultation form are available to the assigned doctor only; richer medical history remains absent. | REQ-001â€“003, patient, RBAC | Doctor dashboard and consultation workspace | 05 | PARTIALLY IMPLEMENTED |
| REQ-005 | Diagnosis entry | Doctor saves diagnosis against visit/patient | Required diagnosis is persisted in an organization/clinic/doctor-scoped consultation with audit event. | REQ-004, clinical record policy | Consultation record | 05 | PARTIALLY IMPLEMENTED |
| REQ-006 | Recommendations entry | Doctor saves recommendations against visit | Optional recommendation text is persisted with the consultation. | REQ-004 | Consultation record | 05 | PARTIALLY IMPLEMENTED |
| REQ-007 | Medicines entry | Doctor records prescribed medicines | Optional medicine text is persisted in the consultation; structured dose/frequency/duration and prescription output are absent. | REQ-004, clinical privacy | Consultation record | 05 | PARTIALLY IMPLEMENTED |
| REQ-008 | Consultation completion (email + record) | Completion persists date/treatment/process/recommendations and emails patient; delivery outcome recorded | Visit completion timestamp and supplied diagnosis/recommendations/medicines persist and appointment is completed. No patient email or delivery status exists. | REQ-004â€“007, email | Transactional completion workflow | 05 | PARTIALLY IMPLEMENTED |
| REQ-009 | Follow-up auto-scheduling | Completion creates follow-up from doctor-entered date/rule | With recorded patient agreement, consultation completion creates or updates one clinic-scoped follow-up request for the same doctor; it appears to doctor and Front Desk. It remains pending until Front Desk confirms availability; collision checks and the doctor-entered interval rule are absent. Five-day reminders are tracked under REQ-016. | REQ-008, booking rules | Follow-up appointment workflow | 05 | PARTIALLY IMPLEMENTED |
| REQ-010 | Counter payment â€” Archana's portal | Authorized front desk initiates patient QR payment | None | Tenant, RBAC, Razorpay account | Payment intent + counter interface | 06 | NOT STARTED |
| REQ-011 | Self payment â€” patient login | Authenticated patient pays own invoice | None | Patient identity, invoice, payment gateway | Patient payment portal | 06 | NOT STARTED |
| REQ-012 | Razorpay integration | UPI/card; webhook verified; tokens only with explicit consent | None | Merchant credentials and account, consent, webhook | Gateway adapter and idempotent webhook | 06 | NOT STARTED |
| REQ-013 | Payment ledger | Each payment records patient, slot, amount, channel and clinic account | None | Invoice, payment integration, exact money rules | Append-only ledger | 06 | NOT STARTED |
| REQ-014 | Counter payment for non-tech-savvy patients | Front desk records supported counter payment with receipt | None | REQ-010/013, payment methods | Accessible counter workflow | 06 | NOT STARTED |
| REQ-015 | End-of-day payment receipt | Daily receipt totals all successful channels and reconciles ledger | None | REQ-013, timezone/close-day rules | Reconciliation report | 06 | NOT STARTED |
| REQ-016 | Automated follow-up reminder | Confirmed, consented follow-up with an email address is queued five days before due date; delivery attempts and outcomes are logged; no clinical details are included | Daily Laravel scheduler, idempotent delivery table, queued mail job, patient email template; real transport not verified | REQ-009, scheduler, approved templates, configured mail transport | `DispatchFollowUpReminders`, `SendFollowUpReminder`, `FollowUpReminderMail` | 07 | PARTIALLY IMPLEMENTED |
| REQ-017 | Cancel / reschedule from reminder | Patient uses an expiring signed link; cancellation or reschedule applies once and is audit logged; reschedule returns to Front Desk for confirmation | Signed patient management page and one-time action state; request dates update; no slot conflict/availability model, so changes require Front Desk confirmation | REQ-016, booking cut-off policy, provider availability | `PatientFollowUpActionController`, signed follow-up routes, appointment request state and audit log | 07 | PARTIALLY IMPLEMENTED |
| REQ-018 | Customer database | Patient profile and treatment history are linked and tenant-scoped | None | Tenant, clinical records, consent/privacy | Patient records | 05 | NOT STARTED |
| REQ-019 | Loyalty program | Configured offer rules apply correct discount and validity | None | Patient, pricing, approval rules | Configurable loyalty rules | 09 | NOT STARTED |
| REQ-020 | Periodic messages | Approved opted-in recipients receive scheduled messages and can opt out | None | Consent, templates, provider | Consent-aware messaging | 09 | NOT STARTED |
| REQ-021 | In-house product catalogue | Authorized staff configure approximately ten products, price and availability | None | Tenant, inventory/pricing rules | Product catalogue | 09 | NOT STARTED |
| REQ-022 | E-commerce integration â€” Our Products | Website lists products and orders return to tenant system | None | Product catalogue, selected commerce provider | Storefront integration | 09 | NOT STARTED |
| REQ-023 | In-visit product billing | Product sale links patient/visit, items, quantity and price | None | REQ-021, patient, exact money rules | Product sale workflow | 09 | NOT STARTED |
| REQ-024 | Separate product invoice | Product invoice is separate; amount is ledger-linked | None | REQ-013, REQ-023 | Separate invoice and ledger posting | 09 | NOT STARTED |
| REQ-025 | Services & specialities on website | Admin-configured services/specialties and keywords render publicly | Config-backed public pages | Tenant content ownership, SEO review | Tenant-aware CMS/catalog | 03 | PARTIALLY IMPLEMENTED |
| REQ-026 | SEO pipeline | SEO user manages keywords and ongoing work; doctor supplies keywords | Public metadata/content only | RBAC, content ownership, workflow | SEO workspace | 03 | NOT STARTED |
| REQ-027 | Blogging section | Doctor drafts; Super Admin reviews/publishes systematically | Static configured blog | RBAC, CMS, editorial approval | Blog workflow | 03 | PARTIALLY IMPLEMENTED |
| REQ-028 | Click / reach tracking | Content reach/click metrics recorded and viewable by authorized users | None confirmed | Analytics provider, consent/privacy, content IDs | First-party analytics integration | 10 | NOT STARTED |
| REQ-029 | YouTube reels | Clinic authorized user publishes reels to YouTube | None | Channel/API credentials, approval | YouTube publishing integration | 10 | NOT STARTED |
| REQ-030 | Cross-posting to Instagram & website | One approved reel fans out to Instagram and website with per-target status | None | REQ-029, Meta API, approval | Publishing orchestration | 10 | NOT STARTED |
| REQ-031 | WhatsApp Business API broadcasts | Approved templates sent only to opted-in contacts with opt-out | None | Meta account, consent, template approval | WhatsApp provider integration | 10 | NOT STARTED |
| REQ-032 | Website visitor capture | Consent-based enquiry persists provided details and source | Client-side WhatsApp/mail form only | Tenant, privacy/consent, lead model | Server-side lead capture | 08 | NOT STARTED |
| REQ-033 | Lead follow-up call | Assigned caller sees lead and records call outcome | None | REQ-032, RBAC, notification | Lead queue and call logging | 08 | NOT STARTED |
| REQ-034 | Clinic choice on the call | Caller records patient-selected clinic | None | REQ-033, clinic setup | Configurable clinic preference | 08 | NOT STARTED |
| REQ-035 | Instant lead details on website click | Consent-backed submit/click alerts team with provided details and source | None | REQ-032, notification, backup assignee | Alert pipeline with delivery log | 08 | NOT STARTED |
| REQ-036 | Accounts & CA filing | CA reads/exports authorized account data in agreed filing format | None | Ledger, invoice/tax rules, RBAC | Accounting workspace/export | 11 | NOT STARTED |
| REQ-037 | Daily website clicks | Super Admin sees daily click count | None | REQ-028, timezone | Analytics dashboard | 10 | NOT STARTED |
| REQ-038 | Monthly website clicks | Super Admin sees monthly click count | None | REQ-028, timezone | Analytics dashboard | 10 | NOT STARTED |
| REQ-039 | Previous-month comparison | Current and prior month compared; drop threshold configurable and flagged | None | REQ-037/038, threshold setting | Trend and alert rule | 10 | NOT STARTED |
| REQ-040 | Super admin sees everything | Organization Super Admin sees all authorized organization modules in one place | Shared Super Admin dashboard links to clinic, access, appointment and security modules and shows organization-scoped summary data; modules beyond implemented slices remain unavailable. | All modules, RBAC, tenant scope | Configurable organization dashboard | 03 and ongoing | PARTIALLY IMPLEMENTED |
| REQ-041 | Competitor SEO response loop | SEO user records competitor signals and keyword actions; no unsupported autonomous changes | None | SEO workspace, source/approval policy | Human-reviewed SEO action loop | 10 | NOT STARTED |
| REQ-042 | Dashboard per doctor | Each doctor gets own schedule/waiting/consultation/follow-up view; new doctor configurable | Doctor-scoped waiting queue and consultation workspace exist; schedule and follow-up features remain absent. | Provider, appointments, RBAC | Provider-scoped dashboard | 04â€“05 | PARTIALLY IMPLEMENTED |
| REQ-043 | Two doctors appointed | Two providers can work concurrently; revenue settles to clinic account | None | Provider/clinic setup, finance configuration | Multi-provider setup and clinic settlement | 03, 06 | NOT STARTED |

## Appendix B end-to-end acceptance mapping

1. Patient booking â†’ front desk check-in â†’ doctor notification â†’ consultation diagnosis/recommendations/medicines â†’ email and saved record â†’ follow-up: REQ-001â€“009.
2. Portal, patient-login and counter payments each appear once with patient, slot, amount and destination account; end-of-day total reconciles: REQ-010â€“015.
3. Five-day reminder cancel/reschedule changes calendar: REQ-016â€“017.
4. In-clinic and online product sales create separate invoice and ledger entries: REQ-021â€“024.
5. Enquiry instantly alerts caller, who records outcome and clinic choice: REQ-032â€“035.
6. Super Admin sees daily/monthly clicks, comparison and drop flag: REQ-037â€“040.
7. Additional doctor dashboard without core code change; settlements remain clinic-owned: REQ-042â€“043.
8. CA filing through system or export without manual re-entry: REQ-036.

All 43 requirements are represented. Their source is draft, and acceptance details involving business rules remain subject to Section 10 decisions. No feature is VERIFIED in this matrix.

