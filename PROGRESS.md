# Progress

## 2026-12-27 — Repair reported CMS save 404

- Reproduced the reported root cause in the configured local database: the `demo-endocare` Super Admin still had a legacy clinic assignment (`clinic_id = 1`), so organization-level CMS forms without a clinic ID were rejected with 404.
- Ran the existing local-only `DatabaseSeeder` repair (`php artisan db:seed --class=DatabaseSeeder`); a read-only follow-up confirmed the Super Admin membership is now organization-wide. No migrations or clinic/patient data were changed.
- Recreated the stale membership in an isolated SQLite browser UAT, ran the same repair, then verified authenticated saves from Homepage, Pages & services, Website text, Menus & footer, Clinic details, Logo & colors, Sections shown and Other content. Each save returned HTTP 302 to its selected CMS section and displayed the success message; synthetic records persisted with `clinic_id = null`. Images tab navigation was checked; no upload was performed in this run.
- Browser validation also exposed an invalid HTML `pattern` regex on the custom-content key under modern regex semantics. Escaped the literal hyphen; the browser now reports a valid custom key and no pattern mismatch.
- `php artisan test --filter="AuthenticationAndTenantRoutesTest|CmsContentTest"` — **34 passed / 225 assertions / 0 failures**. No provider calls or real website content edits were made.

## 2026-12-27 — REQ-029/030 approved video publishing workflow

- Added tenant/clinic-scoped reel drafts, private MP4/WebM storage, rights confirmation, a non-self approval step and audited publishing outcomes. The Publishing screen is permission-gated and linked from organization navigation.
- Approved content fans out once to YouTube, Instagram and the website. YouTube/Instagram use central simulation mode only, with explicit `simulated`/`disabled` states and no external request. The website target copies the video to public storage; only published website targets appear on the tenant blog list/detail. Target-level retry, attempt history and transaction row locks protect retries and duplicate submission.
- `SocialPublishingTest`: **4 passed / 62 assertions**. Full `php artisan test`: **121 passed / 1,015 assertions / 0 failures**. Pint, Blade cache, production Vite build, route registration and `git diff --check` passed.
- Authenticated browser UAT on an isolated SQLite database verified creator login/menu, draft upload and private review, submission, refusal to self-approve, reviewer login/approval, simulation-only YouTube/Instagram outcomes, actual website publication, public listing/detail and an HTTP 200 `video/mp4` response. DB inspection verified exactly three targets and two simulated provider executions with `external_request_made=false`. Browser was signed out; server stopped; only the named synthetic database/media files were removed.
- Requirement status remains **PARTIALLY IMPLEMENTED** for both REQ-029/030: no live social adapter, credentials, provider delivery receipt or MySQL migration/UAT is available. The browser asset had only an MP4 signature; actual encoded-video playback and provider-specific duration/codec policy remain unverified. No external publication occurred.

## 2026-12-27 — Patient product-order simulation

- Connected patient order creation/status changes to the central e-commerce simulation log and payment/refund transitions to central Razorpay mode. Disabled payment simulation blocks the action; disabling external e-commerce sync leaves local ordering available without a simulated provider execution.
- Product payments/refunds now persist as `simulated_paid` / `simulated_refunded`; actual `paid_at` and `refunded_at` remain null, and the order never enters `visit_payments`. Synthetic transient failures can be retried by the patient order action; order/refund attempt counts are persisted.
- Added migration `2026_12_27_000005_add_patient_order_simulation_attempts.php` and focused tests for disabled mode, local-only order behavior, one-time retry and stock restoration.
- `php artisan test --filter=PatientCartTest`: **5 passed / 60 assertions**. Full `php artisan test`: **117 passed / 953 assertions / 0 failures**. Changed PHP files passed Pint and `git diff --check`.
- Authenticated browser UAT on a temporary isolated SQLite database: patient logged in, opened Products and Cart, reserved a synthetic order, simulated payment and refund, then saw it in Orders. Patient access to Integrations returned 403. Database inspection confirmed only simulated execution rows, null settlement timestamps and zero `visit_payments`. Signed out, stopped the local server and deleted the temporary SQLite database. No configured MySQL or external provider was used.
- Remaining: actual payment/e-commerce provider adapters and reconciliation remain blocked; social publishing is simulation-only until reviewed live adapters and authorized provider configuration exist.

## 2026-12-27 — Third-party live credential activation runbook

Added a provider activation and post-implementation checklist to `docs/INTEGRATION_CONFIGURATION.md`. It covers sandbox-first credential handling, secure secret storage, adapter/webhook requirements, provider-specific tests, role/tenant and browser UAT, operational readiness, defect remediation, explicit production authorization and the requirement to keep Live disabled until the release gates pass. Documentation-only change; no credentials were added and no integration was activated.

## 2026-12-27 — Centralized campaign and transactional messaging simulation

- Campaign recipient listing and queueing now honor the staff membership's clinic scope, consent/opt-out state, active patient/clinic, and organization/clinic integration configuration. Fixed the template queue route to use its route-bound template ID rather than requiring an absent form field.
- `messages:simulate` now checks the central email/SMS/WhatsApp mode and scenario, locks each outbox row, revalidates consent and tenant/patient state, records a sanitized `integration_executions` event, and stores `simulated`, `pending`, `failed`, `retry`, `disabled` or `suppressed` without sending externally. Disabled and non-local/testing paths fail closed.
- Consultation-summary and follow-up reminder jobs now use the central email mode. In local/testing they record simulated outcomes; when disabled or outside simulation they stop without sending email. Delivery records explicitly keep `sent_at` empty and mark the outcome as simulation-only. No direct `Mail::send` calls remain in application code.
- Added isolated tests for clinic-scoped message UI/queue, transient retry, disabled campaign mode, disabled and simulated reminder/consultation-summary jobs, and no email send. Focused command: `php artisan test --filter="MessageManagementTest|SandboxCampaignTest|AppointmentReminderTest|ConsultationSummaryDeliveryTest"` — **12 passed / 60 assertions**.
- Authenticated browser UAT on a new isolated SQLite database: synthetic Front Desk logged in, opened the Messages menu, saw only its clinic's opted-in synthetic recipient, queued a campaign, ran `messages:simulate`, and saw the simulated status. Database check confirmed one integration execution and `sent_at = null`. No external message was sent.
- Full `php artisan test`: **114 passed / 914 assertions / 0 failures**. Changed PHP files passed `php -l`; `php artisan view:cache` and `git diff --check` passed. The synthetic login was invalidated, browser session signed out, and isolated server on port 8199 stopped. No configured MySQL data was used or modified.

## 2026-12-27 — Central payment simulation and legacy gateway fail-closed

- Connected patient treatment checkout to the centralized Razorpay mode. Local/testing simulation now offers pending, failed and successful outcomes on an explicitly non-payable page.
- Added `gateway_links.mode` / `is_simulated` and a separate `simulated_payment_transactions` table. Simulated transactions never create `visit_payments`, receipts, day-close totals or settled balances; cash collection remains available while a simulation link is open.
- Removed outbound HTTP from `GatewayController`. Legacy non-simulated links remain open and continue to block cash; reconciliation and webhook endpoints return 503 until a reviewed live adapter is available.
- Added patient ownership checks, tenant/clinic checks, audit/execution history, an idempotent single transaction per simulated link, and explicit 403 denial of patient access to staff payments.
- Targeted tests: `php artisan test --filter="PatientDirectoryTest|IntegrationManagementTest"` — **22 passed / 202 assertions**. Full `php artisan test` — **109 passed / 893 assertions / 0 failures**. PHP syntax checks, Blade cache and payment route listing passed.
- Browser UAT on isolated SQLite: synthetic patient signed in, tested pending → failure → success, and dashboard continued to show the visit due; staff Payments returned 403. Config was restored to Disabled, credentials cleared, temporary patient login invalidated, and port 8199 stopped. No real payment or external request.
- Next: wire communication, commerce and publishing workflows to the central mode. Live gateway reconciliation/webhooks and MySQL migration/UAT remain blocked/unverified.

## 2026-12-27 — Central integration configuration and simulation foundation

- Added organization/clinic-scoped integration settings for Razorpay, counter QR, email, SMS, WhatsApp, YouTube, Instagram, e-commerce, analytics and storage/CDN. Stored provider settings use Laravel's encrypted array cast; the UI shows only whether a value exists, never its value.
- Added a Super Admin-only Integrations workspace guarded by active organization membership and `integrations.manage`, with configuration-change audit records and tenant-scoped execution history.
- Local/testing defaults to clearly labeled simulation when no explicit integration record exists; production defaults to disabled. Simulation connection checks never make external requests or create financial/business transactions. Success, pending, failure and transient retry outcomes are supported; the one-time retry is transactional and audited.
- Live activation is intentionally blocked while the reviewed live adapters are unavailable. This is configuration-management groundwork, not proof that provider workflows are implemented.
- Isolated SQLite tests: `php artisan test --filter=IntegrationManagementTest` — **10 passed, 63 assertions**. Full suite: **108 passed, 868 assertions, 0 failures**. `php artisan view:cache`, integration route listing, changed PHP syntax checks and `git diff --check` passed.
- Browser UAT on the isolated port-8199 server verified Super Admin navigation, saved and masked synthetic credentials, transient simulation retry, and cleanup by disabling the integration and clearing all synthetic credentials. No provider, payment or business workflow was contacted.
- Next: connect the manager to existing workflows, first removing/gating legacy outbound Razorpay HTTP calls. Live providers, production migrations, business-flow simulation, clinic booking, and the remaining original requirements are still pending.

## 2026-12-27 — Authenticated UAT continuation and regression fixes

- Corrected the requirement-source record: the product owner supplied the original 43-point content, now captured in `docs/PRODUCT_REQUIREMENTS.md`; the source DOCX remains outside the repository.
- Synthetic browser UAT completed the consented contact enquiry → in-app alert → Lead Executive assignment → callback outcome and clinic-choice path. The patient role opened appointments, consultations, treatment history, prescriptions, invoices, products and orders; direct access to staff payments returned 403.
- Authenticated Super Admin UAT saved and restored homepage CMS content in the isolated SQLite UAT database. SEO UAT saved a keyword, recorded a competitor signal and changed its review status; no external provider was contacted.
- CMS media browser UAT uploaded a synthetic PNG with alternative text, confirmed the library success state and displayed metadata, then deleted only that test asset and verified the library returned to empty.
- UAT exposed and fixed two defects: demo Super Admin memberships were incorrectly clinic-scoped and could not save organization-level CMS content; SEO signal pagination selected a nonexistent `signals` column, and review lookup used a non-ID key. Added tests for the seeded Super Admin CMS save, organization-wide Super Admin scope, and SEO record/list/review.
- Mobile contact page check at 390px: navigation and form visible, no horizontal overflow. Product catalogue and product-sale forms were inspected, but no order or cash sale was made.
- Full isolated suite after the seeder repair: **98 passed, 805 assertions, 0 failures**. Focused access suite: **20 passed, 147 assertions**; SEO regression: **1 passed, 11 assertions**. Changed PHP syntax checks and final `git diff --check` passed.
- No real payment, message, clinic configuration, external publication or third-party request was made. Product ordering/payment workflows remain unverified; live provider validation still requires credentials and authorization.

## 2026-12-27 — Repair CMS save redirects and surface patient access

- Successful CMS saves and media upload/edit/delete actions now redirect to the organization CMS index with a validated `section` query, rather than trusting a possibly stale `Referer`; the CMS page displays success feedback. Media forms submit their section explicitly.
- Added `/patient/login`, CMS-backed portal copy and logo, a full patient-portal link in navigation, and a compact mobile sign-in shortcut. Guest product-catalogue actions now lead to patient sign-in; successful patient login continues to the patient dashboard and its appointment, history, prescription, invoice and order sections.
- Public booking CTAs open the appointment-request form when a single active clinic is configured. The contact page offers per-clinic booking links for multiple clinics and omits the online-booking action when no clinic is active.
- Read-only local check found **zero active clinics** for the mapped website, so online appointment requests are currently unavailable on `127.0.0.1:8000`. The website now directs visitors to clinic contact options rather than presenting a non-working online-booking CTA. No clinic state or schedule was changed.
- Ran additive `cms:backfill-static endocare` and `cms:backfill-static demo-endocare`; verified the new patient-portal labels are stored in both `site.copy` CMS records without replacing existing copy.
- Focused validation: six tests passed / 40 assertions, covering CMS redirects, patient login/dashboard routing, active and inactive booking states, public navigation and guest catalogue sign-in.
- Broader targeted command over five feature files: 54 passed / 443 assertions / 1 failed. The failure is the existing product-invoice export date fixture crossing UTC `today()` and Asia/Kolkata billing dates; the public catalogue test itself passed.
- `npm run build`, `php artisan view:cache`, changed-file PHP syntax checks and `git diff --check` passed. Browser checks at a 390px viewport confirmed the mobile patient sign-in shortcut links to `/patient/login`; the contact page showed offline guidance and no online booking action.
- Later UAT verified patient portal navigation and CMS homepage save/restore with synthetic accounts. Patient checkout and payment transactions remain unverified; CMS media upload/delete were subsequently verified in the latest continuation. No real payment was initiated.

## 2026-12-27 — Replacing the JSON CMS with form-based editing

- Replaced the raw JSON dataset textareas and pasted branding paths with labeled, schema-based form fields, collapsible content groups and repeatable cards for list entries.
- Added one save-and-publish action per website dataset, grouped branding/theme and visibility saves, responsive section tabs, in-form validation feedback and media preview selectors.
- Organization-scoped image uploads now accept JPG, PNG and WebP only; media metadata can be edited, and referenced images cannot be deleted. Website datasets and branding reject media paths owned by another organization.
- Extended `cms:backfill-static` to copy existing bundled website images into tenant-owned CMS media storage, record them in `cms_media`, replace legacy dataset/branding paths and create revisions without overwriting existing CMS edits.
- Removed public logo/favicon fallbacks; pages render a clinic-name wordmark when no CMS logo exists. Created the missing local `public/storage` link required to serve CMS uploads.
- Backfilled the local `endocare` and `demo-endocare` organizations. Read-only verification found 43 managed media records for each and a CMS-managed logo for both. Browser check confirmed public logo and homepage image URLs load from `/storage/cms/...`.
- CMS feature suite: 13 passed / 75 assertions. Homepage regression tests: 3 passed / 20 assertions. Blade cache and Vite production build passed.
- Full suite after the homepage assertion update: 88 passed / 741 assertions / 2 failed. The remaining failures are existing Asia/Kolkata payment-export date fixtures; no payment code was changed.
- Authenticated CMS browser UAT remains pending: the shared browser did not have an authenticated staff session and redirected to staff sign-in.

## 2026-12-26 — Database-backed public website CMS

- Captured configured homepage, page catalog, clinic details and navigation as organization-scoped CMS datasets. `cms:backfill-static` inserts missing snapshots only and preserves existing edits.
- Public homepage, content pages, product page, booking service choices, sitemap, navigation, logos and favicon variants now resolve from the tenant CMS data with the original config as the bootstrap fallback.
- CMS management now has full JSON dataset editors and branding path inputs; JSON structure and external URL protocols are validated, and saves create revisions.
- Mapped local host `127.0.0.1` to the user-selected `endocare` organization. Did not map `demo-endocare`.
- Targeted CMS coverage: 8 tests / 38 assertions. Full `php artisan test`: 85 passed / 723 assertions / 0 failures. `php artisan view:cache` passed.
- Browser smoke check confirmed current homepage, navigation, branding and favicon paths; browser-based authenticated CMS editing/media UAT is still pending.
- At this checkpoint, visible static phrases still needed extraction; the later completion entry below records the resulting CMS copy migration and verification.

## 2026-12-26 — Completing public CMS copy and section tabs

- Added organization-scoped `site.copy` for public labels, headings, form instructions, accessibility names and shared footer/header copy. Public page templates, booking partials and interactive menu/appointment/carousel labels now resolve from the tenant dataset.
- Reworked the CMS into keyboard-accessible, query-addressable tabs for Homepage, Pages & Services, Website Copy, Menus & Footer, Clinic Details, Branding & Theme, Visibility, Media Library and Other Content.
- `cms:backfill-static` now merges newly introduced copy defaults into an existing copy dataset without replacing existing saved values.
- Seeded local `endocare` and `demo-endocare` organization records with the copy dataset.
- Validation: CMS feature tests 8 passed / 47 assertions; Blade cache passed; production Vite build passed. Public homepage browser smoke check confirmed tenant navigation, logo and visible CMS copy.
- Authenticated CMS browser UAT remains pending: the CMS URL redirected to staff sign-in and no authorized browser session was available.
- Latest complete test run: 83 passed and 2 failed. The two failures are existing payment-export date fixtures that use UTC `today()` while the export date is Asia/Kolkata; at the current UTC time the selected local billing day differs. CMS tests pass; no payment code was changed.

## 2026-12-26

Parallel CMS tranche completed for the current scope. CMS backend, UX, public dynamic rendering, SEO endpoints, media lifecycle, branding, theme tokens, reviews, and visibility foundations are implemented. Full automated suite: 71 tests / 619 assertions / 0 failures. Production Vite build passed.

Remaining: complete nested editors for every public page/section, browser UAT, and live-provider verification.

## 2026-12-26 production CMS/UI pass

- CMS editor refactored into maintainable multiline markup with accessible tabs, media actions, visibility, theme, and navigation controls.
- Added media metadata editing, reference-protected deletion, revision rollback, CMS-aware sitemap/robots behavior, and public dynamic branding/theme/reviews.
- Full suite: 72 tests, 628 assertions, 0 failures. Production Vite build passed.
- Browser UAT and live third-party integrations remain pending; nested page preset coverage remains incomplete.
- Added GD-independent media upload acceptance coverage: CmsContentTest now passes 3 tests / 7 assertions.

## 2026-12-26 UAT/release audit

- Full automated suite: **73 tests, 631 assertions, 0 failures**.
- CMS targeted coverage: **8 tests, 99 assertions, 0 failures** (content, revisions, media, SEO endpoints, public rendering).
- Blade cache compilation passed.
- Browser UAT was not executed in this environment; no browser acceptance is claimed.
- Live provider verification remains blocked pending credentials/authorization.

## Visitor reviews � active scope
Implementing the owner's visitor submission and admin publication request. Existing review storage and permission middleware retained. Test database confirmed SQLite :memory: in phpunit.xml. No existing database migration required.

## Visitor review workflow � 2026-12-27

COMPLETED: visitor form, server validation, consent, pending persistence, duplicate suppression, throttling/honeypot, host-derived tenant, admin review list/actions, organization/clinic isolation, atomic moderation audit, accurate public names/ratings/sources, Reviews sidebar/CMS entry.
VERIFIED (automated only): VisitorReviewTest � 10 passed / 69 assertions; CmsContentTest + ContentPageTest � 19 passed / 172 assertions. phpunit.xml forces SQLite :memory:. No application database migration or modification was run.
COMPLETED: changed-file Pint, Blade cache, production Vite build. npm launcher failed with profile-directory EPERM; direct node node_modules/vite/bin/vite.js build succeeded.
BLOCKED: browser UAT unavailable because this session has no browser automation tool; real MySQL concurrency unverified. Overall supplementary feature remains IMPLEMENTED BUT NOT VERIFIED pending browser acceptance. No further tranche started. Exact next step: browser-submit a synthetic visitor review, approve it in Reviews, verify public appearance, then hide/reject and check mobile/desktop layouts.

Final regression checkpoint: php artisan test passed 131 tests / 1,082 assertions / 0 failures / 0 skips. Final focused rerun after the validation anchor and text wrapping refinements passed 10 tests / 69 assertions. Build, Blade compilation, formatting and diff checks passed. Browser UAT remains the exact next step; no further tranche began.

## 2026-12-27 � restored local blog route

Cause: ten additive Laravel migrations were pending in local MySQL; the last migration creates the social publishing tables queried by the blog list. Applied all ten pending migrations in batch 39. No destructive database commands were used. Verified the social migration is Ran and there are no pending migrations. `Invoke-WebRequest http://127.0.0.1:8000/blog`: HTTP 200, latest blog content rendered. `php artisan test --filter=ContentPageTest`: 5 passed / 94 assertions. Blade cache passed. No other known error in this local workflow.

## Local blog repair � 2026-12-27
COMPLETED: home and blog guide cards now point to local article routes, two article detail pages render locally, existing tenant guide records can be normalized with `cms:normalize-guides`, and the CMS homepage guides repeater renders editable title/body/author/date/slug/url fields. CMS dashboard links to Publishing for approved video management.
VERIFIED: focused suite 24 passed / 246 assertions; direct HTTP returned 200 for homepage, blog and both local article routes; Blade cache passed; changed PHP formatting and diff check passed.
PARTIALLY IMPLEMENTED: REQ-027 asks for Doctor drafts and Super Admin editorial approval/publication history. Current static tenant guide CMS has no dedicated editorial lifecycle or doctor-author RBAC; do not claim full REQ-027. External YouTube/Instagram publishing remains simulation-only. Authenticated CMS browser UAT is pending.

## Patient portal navigation � 2026-12-27
VERIFIED: the public site header now presents Patient dashboard to an authenticated user with an active patient membership in the current website organization. Guests retain Patient portal ? login; other roles do not see the patient dashboard shortcut. The patient dashboard already includes Public website in its navigation.
Validation: `php artisan test --filter=AuthenticationAndTenantRoutesTest` passed 20 tests / 157 assertions, including login redirect, patient header/dashboard links and staff exclusion. Public regressions and template checks are running. No schema or database changes.
Public page regression: CmsContentTest + ContentPageTest 20 passed / 184 assertions. After refining mobile/nav visibility so only guests and patient members see portal actions, the two focused patient/staff navigation tests passed 2/25; Blade cache, Pint and diff check passed.

Patient follow-up: corrected patient shortcut detection to use the same first active organization membership used by the login redirect; added CSRF-protected public-header Log out form for desktop and mobile patient navigation. Focused tests: 2 passed / 27 assertions. Blade cache, Pint, Vite production build and diff check passed. No database changes.
Patient header refinement: replaced �Patient dashboard� and �Log out� text with dashboard-grid and sign-out icons. Both remain labeled for screen readers and have title tooltips. Patient-header test passed 1/17; Blade cache, Pint, Vite production build and diff check passed.
Homepage now uses the shared icon library containing dashboard and logout symbols, fixing empty patient icon controls.
Corrected responsive visibility of patient dashboard/logout controls so each appears once. Production assets rebuilt successfully.

## RBAC and sidebar repair � 2026-12-27
Confirmed local database defect: every built-in non-admin role in demo-endocare had almost the entire staff permission catalogue. The original writer of these grants is not established. Applied `php artisan rbac:repair-workspace-grants demo-endocare`: Patient 0, Front Desk 11, Doctor 3, Lead Executive 2, SEO Executive 2, Accountant 2 grants. Transactional security audit entries preserve before/after keys. Custom roles and Super Admin grants are preserved. Runtime authorization reads database membership/role/permission relationships, requires role organization equality, and denies staff permissions for patient roles even when erroneously attached. No runtime grants are read from config. Built-in seed assignment now uses an explicit permission-key filter.
Sidebar construction now uses the database membership role consistently across all dashboard pages; patient pages retain personal navigation, staff pages resolve their own overview and database-permitted modules. This is a correction to cross-cutting RBAC behavior, not acceptance of all 43 requirements. No schema migration or external call. Automated validation results follow in TEST_RESULTS.md; browser UAT remains pending.

RBAC repair validation � 2026-12-27: `php artisan test --filter='AuthenticationAndTenantRoutesTest|PatientDirectoryTest|ProductOrderTest'` ran 34 tests / 313 assertions, all passed, 0 failures. Matched suites were AuthenticationAndTenantRoutesTest and PatientDirectoryTest; no ProductOrderTest suite was present/matched. Tests use forced SQLite :memory: from phpunit.xml. Adversarial patient with every staff grant is denied staff products/sales/payments/access/CMS routes; Front Desk product-sales navigation excludes clinic/user administration. Existing role dashboards, tenant boundaries, linked patient billing, simulated checkout and accountant export cases passed. Blade cache, changed PHP Pint and git diff check passed. Local MySQL read-back: Super Admin 23, Front Desk 11, Doctor 3, Lead Executive 2, SEO Executive 2, Accountant 2, Patient 0 grants; six repair audit entries. No full-suite or browser UAT claimed. Exact next acceptance step: refresh patient dashboard, try direct staff-sales URL (403), and navigate staff modules to inspect consistent sidebars in browser.

## Patient cart missing profile � 2026-12-27
Read-only local investigation confirmed the patient account in demo-endocare has zero linked patient profiles. `OrderController::context` used firstOrFail and returned an unexplained 404. Added a private patient-shop unavailable page with profile-linking guidance and dashboard return. GET cart/orders now show guidance; mutations remain forbidden (403), with no automatic linking or patient-data writes. Linked-patient cart behavior remains unchanged. Checkout for the reported account is BLOCKED until staff links the correct active patient profile within the assigned active clinic. Validation results recorded in TEST_RESULTS.md.

## Shared organization logo � 2026-12-27
Public header/footer/login already resolved published organization CMS branding. Shared dashboard layout now resolves the same database `site.logo` for every role. Follow-up manage/result screens use the shared database logo partial instead of a fixed image; result redirects preserve organization identity in the session. Missing logo falls back to organization identity without a config image. Logo/favicon save paths and branding revision rollback now require organization Super Admin; organization-wide branding cannot be saved under clinic scope. Website CMS ? Logo & colors provides the existing media picker; its save button is disabled for non-Super Admin editors. No schema or application-data modifications.
Shared logo validation completed: 37 tests / 254 assertions, followed by final focused branding rerun 1 / 11 including dashboard logo. Blade cache, Pint and diff check passed. No database changes; browser visual UAT pending.
