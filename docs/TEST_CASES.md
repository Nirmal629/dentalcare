# Current Workflow Test Cases

## REQ-027 editorial article workflow — 2026-12-30

- Doctor can save a private clinic-scoped draft and submit it for review; drafts and pending articles are absent from public blog/detail routes.
- The author cannot approve/reject their own article. A separate Super Admin reviewer can approve or reject; approval remains private until the same reviewer explicitly publishes.
- A rejected author can edit and resubmit; reviewer/status timestamps and transition audit events are retained.
- Front Desk is denied the editorial menu and direct route. A clinic-scoped Doctor cannot view or mutate another clinic's article; a foreign organization cannot access it.
- Published content is HTML-escaped, appears on the public listing/detail only after publication, participates in the clinician-reviewed filter/search, and fits a 390px viewport without horizontal overflow.
- `EditorialArticleTest` covers workflow, error/authorization, audit and tenant cases. Browser UAT uses isolated synthetic SQLite only; no real article or external publication is used.

## Counter payment simulation — 2026-12-29

- A permitted clinic-scoped Front Desk user simulates success on an issued charge; repeated submission returns the same reference without another execution or real payment.
- Disabled or production integration mode, missing permissions, wrong clinic, no charge, existing payment and open live checkout prevent a new simulation. A storage failure rolls back the simulation, execution and audit and permits retry.
- The counter shows a separate simulation history and an unpaid balance, with no simulation included in cash receipts or totals. Browser replay was exercised on synthetic SQLite; concurrent InnoDB and actual QR payment remain untested.

## Booking, check-in and concurrency — 2026-12-28

- Public submission accepts only a currently open 30-minute schedule slot for an active same-clinic doctor; held, closed, stale, past and off-grid times are rejected. A validation return restores still-available date/time, and a slot-fetch failure is visible and recoverable.
- Confirmation requires a currently active clinic, assigned doctor, full schedule slot and no confirmed/present conflict; no schedule is no longer treated as unlimited availability. Schedule administration lists doctors from the correct organization and rejects other staff.
- Two simultaneous public requests for one slot and two simultaneous confirmations for one doctor/time serialize against the clinic row on isolated InnoDB.
- Failed database notification storage rolls back the check-in and its audit, displays a retry message, and allows one successful retry; subsequent check-in does not duplicate notification. Browser UAT shows the assigned doctor queue and denies unauthorized clinic settings.
- Follow-up pending-hold behavior, membership-change races, configurable duration/horizon, no-show/cancellation policy, arrival-date policy and comprehensive RBAC/owner acceptance remain open.

## 403 and access-control UX — 2026-12-27

- A forbidden workspace page retains HTTP 403, provides generic help and dashboard return, and does not expose protected content. JSON clients retain a 403 JSON response.
- A custom `users.manage` reader without Super Admin, `audit.view` or integration-role access sees no denied audit/integration navigation or mutation controls; direct mutations and protected pages remain forbidden.
- Super Admin shortcuts and role-creation controls follow the relevant route permissions. Dashboard account security and sign-out remain usable on a 390px viewport.
- Focused SQLite suite and synthetic browser checks passed; the reported Front Desk screenshot's navigation path and exhaustive cross-role acceptance remain unknown.

## Payment close and RBAC regression — 2026-12-27

- A closed billing day rejects new cash receipts, cash product invoices and cash refunds without changing ledger, invoice status or stock; matching prior receipt/sale replays remain idempotent.
- Future and duplicate closes show validation errors; the close is audited; the next open local day permits posting. Browser forms show the error and JSON returns validation details.
- Overview is current on each staff dashboard and alias; users lacking `payments.collect` cannot close a day or see its form.
- Sequential SQLite cases passed. Concurrent MySQL close/post, historical timezone reconciliation and exhaustive browser RBAC are not verified.

## Public CMS content tests — 2026-12-27

- Organization CMS presents labeled fields, collapsible groups and add/remove repeaters rather than raw website JSON.
- A complete form submission saves the typed website dataset and revision; repeater rows with removed indexes normalize into a valid ordered list.
- Malformed website data and non-HTTP(S) CMS-managed URLs are rejected.
- Branding, theme and visibility controls save as grouped transactions; a media path owned by another tenant is rejected.
- Image upload accepts JPG, PNG and WebP files; the media library exposes metadata editing and referenced images cannot be deleted.
- Backfill inserts homepage/pages/clinic/navigation/copy snapshots, imports local legacy images into organization media, rewrites references and retains existing edits.
- Organization CMS exposes keyboard-accessible tabs for homepage, pages/services, website text, menus/footer, clinic details, logo/colors, visibility, media and other content.
- When no CMS logo or favicon exists, public pages do not render bundled logo/favicon fallbacks. Mapped public pages render database-managed image and branding paths.
- Public content, service, location, blog, gallery, contact and product routes render with CMS data.
- Website content is resolved using the explicitly configured tenant host mapping; demo tenant content is not selected for `127.0.0.1`.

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

### REQ-033 through REQ-035 ? clinic caller preferences

Super Admins with leads.view and leads.manage can update their permitted clinics from Leads > Automatic caller assignment via PUT /workspace/{organization}/leads/routing/{clinic}. Organization.settings.lead_routing stores ordered caller IDs by clinic. No migration required. New enquiries use the first eligible caller or the shared queue. Eligibility depends on active membership, clinic, role and both permissions. This resolves the caller settings portion of OD-007. Website domain administration remains open.

LeadPipelineTest covers fallback after clinic reassignment, notification exclusion, unauthorized settings changes and invalid clinic selection. SQLite in memory, vendor/bin/phpunit --stop-on-failure, 48 passed, 379 assertions, zero failed or skipped. Browser UAT and concurrent MySQL requests remain unverified.
### Website analytics (REQ-028, 037, 038, 039)

Migration 000014 adds website_events with unique tenant/event IDs. POST /website/events requires consent, CSRF and a signed page URL. The shared footer opts in to link clicks and views. Reach estimates distinct monthly session hashes. Organization-wide Super Admins see /superadmin reports and can PUT /superadmin/analytics to audit changes to the 20% default threshold and time zone for future events. Unmapped hosts only fall back for one unconfigured tenant.

LeadPipelineTest covers duplicate submissions, invalid signature, consent, role denial, tenant totals and threshold changes. SQLite in-memory vendor/bin/phpunit passed 49 tests and 397 assertions with no failures or skips. Vite production build passed and MySQL migration applied. Browser UAT, retention policy and production traffic quality remain open.
### Session and release hardening

Laravel auth.session validates protected sessions after password changes. Workspace roles are checked against the requested organization. Password reset requests return a uniform message. PHPUnit forces SQLite memory and TestCase checks configuration before database refresh. AuthenticationAndTenantRoutesTest covers stale logins, expired tokens and generic reset responses. DeploymentCheckTest covers unsafe settings and secret redaction.

vendor/bin/phpunit passed 52 tests and 414 assertions with zero failures or skips. composer audit --locked --format=summary and npm.cmd audit --audit-level=high reported zero advisories. php artisan deployment:check correctly returned 1 on local XAMPP with seven configuration failures covering environment, debug, HTTPS, cookie security, session encryption, MySQL password and mail transport. No production deployment or live provider validation. Production remains blocked pending the release checklist and outstanding product requirements.
REQ-021 ProductCatalogueTest checks tenant totals, unavailable SKU search, second-page ordering with equal names, query preservation and invalid filters. Demo seeding twice must preserve seven memberships and the patient link, deny patient catalogue access and deny front desk role management.

## Patient product-order simulation — 2026-12-27

- Patient cart validates current availability, price, stock and clinic; duplicate checkout submission with the same key does not reserve stock twice.
- A local product order reserves stock and records a tenant-scoped order; simulated payment/refund use the central Razorpay mode and e-commerce simulation log without creating a `visit_payments` entry or setting actual settlement timestamps.
- Disabled Razorpay simulation hides the payment action and rejects a direct payment request; disabled e-commerce sync leaves the internal order available without provider execution.
- Transient payment/refund simulation fails once and succeeds on a later patient action; refund restores stock once, duplicate refund is rejected, and attempt counters persist.
- `PatientCartTest`: **5 passed / 60 assertions**. Browser UAT with an isolated SQLite DB verified patient login, Products, Cart, order review/reservation, simulated payment/refund, order history, and a 403 when the patient attempted to open Integration Settings. No external provider was contacted.

## REQ-029/030 approved video publishing — 2026-12-27

- `SocialPublishingTest` verifies authenticated, permission-gated draft upload, private source storage, separate non-self approval, no publication before approval, fan-out to YouTube/Instagram/website, per-target states, public website visibility, and security audit records.
- It also verifies one target failure can be retried without re-running completed targets, duplicate publish requests do not create additional provider executions, disabled targets make no execution/provider call, unauthorized roles and clinic-scoped cross-clinic access are denied, and unpublished reels remain private.
- YouTube and Instagram tests assert `is_simulated=true` and `external_request_made=false`; website video is public only after reviewer approval.
- Browser UAT uses synthetic media and isolated SQLite; no external publishing is permitted in this workflow.

## Visitor review acceptance cases — 2026-12-27

VisitorReviewTest exercises private-by-default submissions, host-based tenant binding despite forged fields, validation/length/rating bounds, consent acceptance/refusal, honeypot, identical retries, HTTP 429 throttling, inactive/unmapped hosts, admin listing, approve/publish/hide/reject transitions, actual rating/name display, audit persistence, anonymous/non-member/no-permission denial, organization and clinic isolation, invalid publication states, escaped script markup, and other-tenant public review exclusion. Isolated in-memory SQLite only. Real concurrent MySQL execution and browser/viewport checks remain pending.

## User management and patient registration — 2026-12-27

- Public registration resolves the organization from the request host and only presents active clinics from that organization.
- Registration rejects duplicate email, invalid clinic IDs, a clinic belonging to another tenant, and unavailable registration configuration; valid registration creates a patient-only membership, linked patient profile and audit record.
- Patient login opens the patient portal; direct staff settings access returns 403 even if patient role permissions are accidentally over-granted.
- Super Admin membership edits preserve the patient's role/clinic, synchronize linked patient identity fields, clear verification when email changes, and reject shared-account identity edits.
- Staff account creation/editing handles omitted clinic scope as organization-wide; clinic-scoped doctor capacity, organization scope and role ownership are enforced.
- Self-deactivation and removal/deactivation of the final active Super Admin are rejected. Deactivate/reactivate retains account/history and writes audit events.
- `php artisan test --filter="AuthenticationAndTenantRoutesTest|PatientRegistrationTest"`: 30 passed / 222 assertions. Final serial full suite: 144 passed / 1,183 assertions / 0 failures. Browser UAT exercised synthetic registration/login, staff-route denial, identity edit and deactivate/reactivate on isolated SQLite; no live provider call or real patient record.

RBAC repair validation — 2026-12-27: `php artisan test --filter='AuthenticationAndTenantRoutesTest|PatientDirectoryTest|ProductOrderTest'` ran 34 tests / 313 assertions, all passed, 0 failures. Matched suites were AuthenticationAndTenantRoutesTest and PatientDirectoryTest; no ProductOrderTest suite was present/matched. Tests use forced SQLite :memory: from phpunit.xml. Adversarial patient with every staff grant is denied staff products/sales/payments/access/CMS routes; Front Desk product-sales navigation excludes clinic/user administration. Existing role dashboards, tenant boundaries, linked patient billing, simulated checkout and accountant export cases passed. Blade cache, changed PHP Pint and git diff check passed. Local MySQL read-back: Super Admin 23, Front Desk 11, Doctor 3, Lead Executive 2, SEO Executive 2, Accountant 2, Patient 0 grants; six repair audit entries. No full-suite or browser UAT claimed. Exact next acceptance step: refresh patient dashboard, try direct staff-sales URL (403), and navigate staff modules to inspect consistent sidebars in browser.

### 2026-12-30 concurrent follow-ups (REQ-009 and REQ-017)
php tests/followup-race.php passed seven pairs using independent Laravel HTTP kernel workers, synthetic records and a newly created random local MariaDB schema removed after execution. A third connection held the organization row until both workers showed LOCK WAIT. Same-slot create/create, reschedule/reschedule, create/reschedule, create/public and reschedule/public each persisted one pending hold and rejected the other time with 422. Cancel/reschedule produced one cancellation and 409. Duplicate signed reschedule produced one pending change and 403. Checked losing records and follow-up audit counts. Existing locking passed without application changes. These results supersede earlier pending follow-up race notes for these cases only. Browser acceptance, membership changes and all possible lock orderings remain outside this run.
