# Open Decisions Register — Tranche 01

| ID | Decision or blocker | Why it matters | Current evidence | Needed input | Status |
|---|---|---|---|---|---|
| OD-001 | Original 43-point Development Points document unavailable | Required source of truth for functional scope, acceptance criteria, dependencies and tranche mapping | Workspace and available attachment directory contain no original points document; only master instructions were supplied | Provide the original document (paste, upload, or place in repository) | BLOCKED |
| OD-002 | Clinical and operational rules unknown | Cannot safely infer scheduling, patient records, billing, privacy, retention, cancellation or access rules | No related persisted modules exist | Resolve against original requirements and clinic policy during requirement analysis | OPEN |
| OD-003 | Dependency advisory status unknown | Composer audit requires Packagist access | `composer audit` failed to reach Packagist | Run audit in a network-enabled environment | OPEN |
| OD-004 | SaaS tenancy direction | User has confirmed the product should support configurable settings through a Super Admin dashboard and be developed as SaaS | User message on 2026-12-25 | Treat Organization → Clinic as the tenancy hierarchy; make business rules configurable and keep cross-tenant isolation mandatory | RESOLVED — product direction |
| OD-005 | SaaS hosting and isolation model | A shared database with `organization_id` scoping and a database-per-tenant model have different operational and security properties | No hosting or isolation selection in the brief | Recommend shared database with strict tenant scoping for initial delivery, subject to security review | PROPOSED |
| OD-006 | Organization onboarding and platform operator | Brief defines Super Admin but does not define SaaS platform-level account ownership or tenant onboarding | User confirmed SaaS model | Define a Platform Administrator separate from each clinic organization's Super Admin; use controlled provisioning, no public tenant signup by default | PROPOSED |

## Status correction — 2026-12-25

The original Development Points document has since been supplied. REQ-001 through REQ-043 are mapped in `REQUIREMENT_TRACEABILITY_MATRIX.md`; OD-001 is resolved. Important workflow decisions still open include appointment availability and collision policy, whether a doctor may edit a completed consultation, structured prescription format, patient communication consent and completion email behavior, retention/access policy for clinical records, and follow-up scheduling rules. Keep these configurable or resolve them before expanding dependent workflows.

Follow-up scheduling currently records patient-agreed preferred date/time as a pending request so clinic staff can confirm availability. The doctor-entered interval/date rule and conflict handling remain open. The current reminder policy sends email only to consented patients with an email address five days before the appointment; production provider, delivery monitoring and availability-aware patient rescheduling still need validation.
