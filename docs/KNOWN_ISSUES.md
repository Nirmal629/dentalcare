# Known Issues and Incomplete Work

- Appointment requests do not reserve slots or detect schedule conflicts; availability configuration and concurrency-safe booking are absent.
- Patient login/self-service history, historical patient identity reconciliation, structured prescriptions, billing, payment, ledger, configurable lead alert fallback, SEO workflows, marketing messaging and external integrations remain unimplemented. Website lead capture/calls and appointment requests, consultations, patient profiles and follow-up reminders exist.
- Privileged-account MFA and administrative session revocation are not implemented.
- Local migration state is applied, but MySQL-specific migration behavior has not been exercised by the isolated automated suite.
- Full browser UAT remains open; a public homepage smoke check was performed, but authenticated CMS and patient workflows were not run.
- Public homepage, page catalog, clinic details, navigation, public labels and copy, logos, favicon references and legacy website images are organization-scoped CMS data after `cms:backfill-static`. Legacy bundled images are copied into `cms_media` and the public disk. Authenticated CMS editing/media browser UAT remains unverified because no editor session was available.
- CMS data is now edited through labeled, nested forms with repeatable cards and media-library selectors. Production-domain mapping, storage permissions/CDN configuration, and authenticated usability UAT remain outstanding.
- The default-UTC full test run currently has two unrelated payment-export assertions that depend on the Asia/Kolkata billing date (`PatientDirectoryTest` accountant export and `ProductCatalogueTest` product invoice export). They return zero rows when UTC has crossed 18:30 but the tests still choose UTC `today()`; the application export filters by the configured billing timezone. This test-fixture mismatch is outside the CMS change.
- Production web hosts still need explicit `organizations.settings.website_domains` mappings; only local `127.0.0.1` was mapped during this change.
- `composer audit` network access was unavailable in the earlier baseline; dependency vulnerability status is unknown.
- Current code is not production-ready until remaining requirements, deployment hardening, security and acceptance workflows are complete.

Follow-up appointment requests require Front Desk confirmation and do not check provider availability or appointment conflicts. Five-day reminders and signed patient cancellation/reschedule links are implemented, but real mail transport delivery is not verified. Rescheduling returns the request to pending for Front Desk confirmation.

Local environment note: the configured MySQL database has one active organization but no active clinic. The public contact page therefore shows the call/WhatsApp fallback and does not accept leads until an active clinic is configured. The production readiness process must confirm a website-domain mapping for multi-tenant hosting.
An open hosted payment link blocks cash collection for its visit. If a gateway expiry webhook is delayed or lost, staff need a reconciliation workflow before the visit can be paid by another channel. Do not clear an open link based only on elapsed time because a late payment may still arrive.
The Payments screen can now reconcile an open sandbox link using Razorpay's status API. Paid sandbox links remain blocked from cash collection because no production ledger posting exists. Delayed paid events, partial payments, refund handling, and live merchant settlement still need a complete reconciliation policy.
Periodic message queueing is currently a dry run. It creates outbox rows for opted-in recipients and does not call email, WhatsApp or SMS providers. Provider credentials, templates, delivery retries, scheduling and message content review are required before activation.
## Sanity-check environment findings

- The installed PHP CLI does not have the `intl` extension enabled. Laravel schema-display commands that format numbers fail until `extension=intl` is enabled in the active PHP configuration.
- The configured MySQL-compatible server does not expose `performance_schema.session_status`, so `php artisan db:show` fails while normal application database connections and migrations work.
- PsySH cannot write its history file under the current Windows user profile; use a writable `PsySH` history location or run non-interactive diagnostics instead.
