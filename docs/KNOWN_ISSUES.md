# Known Issues and Incomplete Work

- Public and follow-up requests share per-doctor holds and availability; future check-in and early no-show are rejected, and confirmed visits can be cancelled before check-in. Current isolated InnoDB tests cover public-booking contention and a synthetic SQL doctor-deactivation-before-booking case, not actual membership-controller or follow-up races. Configurable slot/horizon/timezone policies, full follow-up UAT and clinic-owner acceptance remain open.
- Public patient self-registration and structured prescription fields exist. Historical identity reconciliation, some financial corrections/refunds/split payments, live settlement, message delivery and several external integrations remain incomplete.
- Privileged-account MFA is implemented; administrative session revocation beyond password/session invalidation remains incomplete.
- Local migration state is applied, but MySQL-specific migration behavior has not been exercised by the isolated automated suite.
- Full requirement-by-requirement browser UAT remains open. Authenticated CMS, portal navigation and a synthetic patient payment-simulation journey have been tested; real-account UAT and production acceptance remain outstanding.
- Public homepage, page catalog, clinic details, navigation, public labels and copy, logos, favicon references and legacy website images are organization-scoped CMS data after `cms:backfill-static`. Legacy bundled images are copied into `cms_media` and the public disk. Authenticated CMS edit/publish and media browser UAT passed with synthetic data; production acceptance remains open.
- CMS data is now edited through labeled, nested forms with repeatable cards and media-library selectors. Production-domain mapping, storage permissions/CDN configuration, and authenticated usability UAT remain outstanding.
- The default-UTC full test run currently has two unrelated payment-export assertions that depend on the Asia/Kolkata billing date (`PatientDirectoryTest` accountant export and `ProductCatalogueTest` product invoice export). They return zero rows when UTC has crossed 18:30 but the tests still choose UTC `today()`; the application export filters by the configured billing timezone. This test-fixture mismatch is outside the CMS change.
- Production web hosts still need explicit `organizations.settings.website_domains` mappings; only local `127.0.0.1` was mapped during this change.
- `composer audit` network access was unavailable in the earlier baseline; dependency vulnerability status is unknown.
- Current code is not production-ready until remaining requirements, deployment hardening, security and acceptance workflows are complete.

Follow-up requests remain pending until Front Desk confirmation. Creation and signed rescheduling check the shared active-doctor schedule and pending/confirmed/present overlaps; comprehensive race validation remains open. Five-day reminders and signed patient cancellation/reschedule links exist, but real mail delivery is not verified.

Local environment note: the configured MySQL database has one active organization but no active clinic. The public contact page therefore shows the call/WhatsApp fallback and does not accept leads until an active clinic is configured. The production readiness process must confirm a website-domain mapping for multi-tenant hosting.
Legacy non-simulated gateway links block cash collection. Reconciliation and webhooks fail closed with 503 because no reviewed live adapter exists; do not clear an open link based only on elapsed time because a late payment may still arrive.
Patient visit checkout and product-order payment/refund simulations are separately recorded and never clear a real balance or contribute to actual collection totals. Live settlement, signed webhook validation, e-commerce reconciliation, partial payments and provider refund handling remain unavailable.
REQ-029/030 have private approved-reel drafts, a local website publication path and per-target simulation/retry records. YouTube and Instagram are not live: adapters, provider credentials/channel account configuration, rate/media-policy validation and remote delivery receipts remain unavailable; no external content has been published. Migration 000006 and production-domain/storage validation are not applied/verified against configured MySQL/production.
The reel upload enforces MP4/WebM MIME and a 50 MB bound but does not inspect codec, duration or playability. Browser UAT verified storage and HTTP delivery using a synthetic container-signature file, not encoded frames. Define provider-specific media constraints and test with valid synthetic video before production publication.
Periodic message queueing is currently a dry run. It creates outbox rows for opted-in recipients and does not call email, WhatsApp or SMS providers. Provider credentials, templates, delivery retries, scheduling and message content review are required before activation.
## Sanity-check environment findings

- The installed PHP CLI does not have the `intl` extension enabled. Laravel schema-display commands that format numbers fail until `extension=intl` is enabled in the active PHP configuration.
- The configured MySQL-compatible server does not expose `performance_schema.session_status`, so `php artisan db:show` fails while normal application database connections and migrations work.
- PsySH cannot write its history file under the current Windows user profile; use a writable `PsySH` history location or run non-interactive diagnostics instead.

## Visitor reviews — known limits, 2026-12-27

Browser/mobile UAT and real concurrent MySQL submissions remain unverified. Existing CMS/config testimonials remain the fallback if no approved/published database reviews exist. This workflow does not import or synchronize Google reviews. Guests submit website-wide reviews for organization-wide moderation; clinic-assigned staff cannot moderate these unassigned records. Basic rate limiting and a honeypot are present; advanced bot detection is not implemented.

## Blog editorial limitations — 2026-12-27
Local guide/article links and pages work, and staff can edit configured guide records in Website CMS → Homepage and articles. REQ-027 remains PARTIALLY IMPLEMENTED: the CMS does not provide the required Doctor draft → Super Admin review/approval → publish history workflow or dedicated article records. Website video publishing is separately managed under Workspace → Publishing; YouTube/Instagram outcomes are simulation-only. Authenticated editor browser UAT remains pending.
2026-12-27 RBAC: broad built-in demo role over-grants repaired and audited; original source of existing grants remains unconfirmed. Patient staff-route bypass regression is covered. Authenticated multi-role sidebar browser UAT remains pending.

## Patient cart missing profile — 2026-12-27
Read-only local investigation confirmed the patient account in demo-endocare has zero linked patient profiles. `OrderController::context` used firstOrFail and returned an unexplained 404. Added a private patient-shop unavailable page with profile-linking guidance and dashboard return. GET cart/orders now show guidance; mutations remain forbidden (403), with no automatic linking or patient-data writes. Linked-patient cart behavior remains unchanged. Checkout for the reported account is BLOCKED until staff links the correct active patient profile within the assigned active clinic. Validation results recorded in TEST_RESULTS.md.
