# Current Workflow Test Cases

- Public appointment request requires valid contact data, preferred date/time and contact consent; it persists as pending.
- Request reference page states requested time is not confirmed.
- Staff can confirm a pending request with an active doctor from the same organization and clinic; cross-clinic doctor assignment is rejected.
- Cross-organization clinic use and cross-organization request mutation are denied.
- Confirmation/cancellation applies only to pending requests.
- Clinic-scoped front desk cannot see or mutate another clinic request.
- Check-in only accepts a confirmed doctor-assigned request, persists present status and timestamp, notifies assigned doctor and records audit.
- Check-in route enforces Front Desk role, membership and `appointments.checkin` permission.
- All application tests run against process-scoped SQLite memory; no MySQL test database is used.

Latest automated run: 25 passed, 175 assertions. Browser workflows and concurrent database integration behavior remain to be validated in a dedicated environment.

## Follow-up reminder and patient self-service cases

- Only confirmed, consented follow-ups with an email address due in five days are queued; repeated scheduler execution does not queue an already queued delivery again.
- Delivery records move to sent after the mailable send succeeds; stale appointments are suppressed. Reminder email rendering is checked for the action link and absence of diagnosis content.
- Expired and cross-organization signed links are denied. Cancellation and rescheduling are audited and one-time; replay is denied.
- Rescheduling changes the requested date/time, invalidates the prior token version and returns the request to Front Desk confirmation.

Patient database test cases: confirming a new appointment creates and links a profile; existing same-clinic profile links by patient number; other-organization or other-clinic numbers are rejected; patient directory and profile routes require permission and clinic scope; staff create/update writes audit entries; doctors see only prior linked visits assigned to themselves.

Lead workflow cases: contact-page domain resolution shows only the matching tenant clinic; unmapped multi-tenant hosts do not display another clinic; contact submission requires consent; cross-tenant clinic IDs are rejected; source path is captured; active Lead Executives/Super Admins get in-app alerts; assignees log calls and clinic selection; cross-tenant lead URLs are denied.
