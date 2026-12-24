# Known Issues and Incomplete Work

- Appointment requests do not reserve slots or detect schedule conflicts; availability configuration and concurrency-safe booking are absent.
- Patient login/self-service history, historical patient identity reconciliation, structured prescriptions, billing, payment, ledger, leads, SEO workflows, messaging and integrations remain unimplemented. Appointment requests, consultations, basic patient profiles and follow-up reminders exist.
- Privileged-account MFA and administrative session revocation are not implemented.
- Local migration state is applied, but MySQL-specific migration behavior has not been exercised by the isolated automated suite.
- Browser-level workflows were not run.
- `composer audit` network access was unavailable in the earlier baseline; dependency vulnerability status is unknown.
- Current code is not production-ready until remaining requirements, deployment hardening, security and acceptance workflows are complete.

Follow-up appointment requests require Front Desk confirmation and do not check provider availability or appointment conflicts. Five-day reminders and signed patient cancellation/reschedule links are implemented, but real mail transport delivery is not verified. Rescheduling returns the request to pending for Front Desk confirmation.
