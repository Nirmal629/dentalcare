# Architecture Assessment — Tranche 01

## Booking update — 2026-12-28

The original assessment below is historical. `BookingSlots` serves and revalidates per-doctor 30-minute availability, including pending and overlapping cross-clinic holds; unassigned legacy holds block the same clinic conservatively. Public creation, confirmation, schedule/closure changes and follow-up mutations acquire the organization row, then the clinic row before appointment writes; confirmation requires a current active doctor schedule. Membership and role-permission writers also acquire the organization lock. Check-in commits the database notification and audit atomically; storage errors show retry guidance. InnoDB tests establish targeted public-booking and synthetic doctor-deactivation-before-booking behavior, not comprehensive membership/follow-up race proof.

## Current stack

- Laravel Framework 12.78.0, PHP 8.2.12, Composer 2.10.2.
- MySQL is configured for the local application. Tranche baseline migration status reports three initial migrations applied.
- Blade server-rendered frontend with Vite 6.4.6, Tailwind CSS 4 and plain JavaScript. No SPA framework is installed.
- Runtime dependencies are Laravel and Laravel Tinker. Development dependencies include PHPUnit 11, Faker, Pint, Sail and Collision.

## Current structure and behavior

The application is a public dental clinic marketing website. `routes/web.php` has nine named content routes and Laravel's storage and health routes. `HomeController` and `ContentPageController` render Blade templates. Content is sourced from PHP config files. There are no domain services, actions, policies, custom middleware, jobs, notifications or events in `app`.

There is one `User` model with name, email, password, email verification and remember token. Authentication configuration uses Laravel's default web session guard, but no login, registration, password reset or administration routes/screens are implemented. No roles, permissions, clinics/tenants or record-level authorization exist.

Migrations create users, password reset tokens, sessions, database cache/locks, jobs/batches and failed jobs. No patient, provider, appointment, clinical record, invoice, payment, inventory or audit tables exist. There are no application-defined Eloquent relationships or domain constraints.

The homepage contains an appointment request form that opens a prefilled mail client or WhatsApp. It does not persist an appointment and is not a scheduling system. No patient portal, billing, payment processing or administration functionality exists. Website content, FAQs, service pages, locations and gallery are configuration-backed.

## Reusable frontend

Reusable Blade pieces include `layouts/site.blade.php`, the header/footer, icon library, appointment form and booking partial. `pages/show.blade.php` serves multiple public page types based on a controller-provided type. CSS and JavaScript are bundled from `resources` through Vite.

## Runtime and operations

The local app reports MySQL, database sessions, database cache and database queues. Queue table migrations exist. No custom queued jobs are present. `routes/console.php` exists but no application scheduler tasks were found. Filesystem configuration has private local, public local and S3 disks. Medical document handling is not implemented. The public storage symlink is currently not linked. `DEPLOYMENT.md` documents shared-host deployment and the root `index.php` / `.htaccess` setup. Production hardening and operations remain unverified.

## Security and technical debt observations

- No authentication or authorization workflows exist for staff or patients.
- No tenant boundary, audit trail, idempotency, concurrency rule or private medical record workflow exists.
- Appointment requests rely on client mail/WhatsApp handoff and have no server-side validation, persistence, throttling or audit record.
- `phpunit.xml` leaves DB connection overrides commented. Safe baseline tests were run with process-scoped SQLite `:memory:` overrides.
- `.env.example` currently uses MySQL/root defaults and is not aligned with a least-privilege production account. Do not copy private `.env` values into documentation.
- `APP_DEBUG` is enabled in the current local environment. Production environment configuration was not accessed.
- Composer advisory audit could not reach Packagist because network access failed. Dependency vulnerability status is therefore unknown.
- The repository has a Git ownership warning under the current sandbox identity. No global Git configuration was changed.
- Browser workflows and production deployment were not exercised in this tranche.

## Requirement-driven architecture direction

No target module design should be treated as approved until the original 43 requirements are available and ambiguities are resolved. Candidate areas must be mapped from the source before adding schema or packages. Preserve the Blade/Vite stack unless a documented requirement proves it inadequate.

## SaaS direction recorded 2026-12-25

The product owner has directed that the product be built as a SaaS system with flexible clinic settings managed through a Super Admin dashboard. Proposed tenant hierarchy is Organization → Clinic, with organization-scoped users and records and explicit clinic scope where a record belongs to one clinic. A platform administrator would manage tenant onboarding separately from the customer organization's Super Admin. Proposed initial persistence is a shared MySQL database with mandatory tenant-scoped queries, composite indexes/constraints and server-side authorization. This remains a proposal requiring a security review before production use. No tenant schema has yet been implemented.

Business settings such as clinic identity, providers, schedules, appointment rules, consent wording and role permissions should be data-driven and organization-owned where applicable. External integrations and financial settings should be isolated per organization and protected as secrets. Existing public marketing content is currently global configuration and needs an explicit SaaS content ownership decision before multi-tenant exposure.

## Implementation status correction — 2026-12-25

The earlier Tranche 01-only current-state description above is historical. The repository now includes SaaS organization/clinic membership and role/permission tables, authentication and role workspaces, access management and audit screens, public appointment requests, clinic-scoped confirmation/assignment/check-in, doctor notifications, and assigned-doctor consultation records. See `DEVELOPMENT_PROGRESS.md`, `DATABASE_SCHEMA.md`, `RBAC_MATRIX.md` and `REQUIREMENT_TRACEABILITY_MATRIX.md` for current behavior. Remaining modules and production hardening are tracked in `KNOWN_ISSUES.md` and `PRODUCTION_READINESS.md`.

## Dashboard UI consistency pass — 2026-12-25

All organization operations pages now extend `resources/views/dashboard/layout.blade.php`; the older independent `workspace-bar` templates were removed. Shared navigation is generated from active organization permissions when a page does not pass a role-specific navigation list. Responsive dashboard and administration styles are in `resources/css/app.css`.

## Reminder delivery path

The daily scheduler selects eligible organization-scoped follow-ups, writes an idempotent `appointment_reminder_deliveries` record and dispatches `SendFollowUpReminder`. The job revalidates consent/status/date immediately before sending, then updates delivery outcome. Patient actions use expiring signed URLs and transaction row locks, and write audit records. A reschedule re-enters the existing Front Desk confirmation queue because provider availability is not modeled.

## Patient and visit linkage

`patients` is clinic scoped within an organization. Appointment confirmation creates a patient profile from the appointment snapshot unless an authorized Front Desk user selects a same-clinic profile. Follow-up requests inherit the parent appointment's patient link. Consultation history is queried only for linked appointments assigned to the authenticated doctor. The system does not infer identity matches or merge records automatically.

## Website lead capture and follow-up

A public contact form resolves its tenant from a configured host mapping (with a single-tenant fallback), validates the selected active clinic and consent, records source attribution and creates an audit event. After commit, active Lead Executives and Super Admins receive database notifications. Lead assignment, call logging and clinic-choice updates are transactionally audited. Lead notifications link to permission-protected tenant routes.

## Database-backed public website content — 2026-12-26

`clinic_content` stores the published `site.homepage`, `site.pages`, `site.clinic`, `site.navigation`, and `site.copy` JSON datasets per organization, plus brand asset paths and existing individual content keys. `CmsResolver` reads only published organization-level records and exposes `site_data`; controllers merge those records over bootstrap config so unmigrated/unconfigured websites preserve prior behavior. The merger replaces list values and recursively overlays keyed objects.

The authenticated organization CMS editor at `/workspace/{organization}/content` separates homepage, pages/services, shared website copy, menus/footer, clinic details, branding/theme, visibility, media and other records into keyboard-accessible tabs. Website datasets render as labeled controls and repeatable content cards; save actions persist a complete section and write revisions. Image fields select organization-scoped `cms_media` records rather than accepting pasted paths. Uploaded JPG, PNG and WebP files are served from the configured public storage disk; media referenced by CMS content cannot be deleted. `cms:backfill-static {organization-slug}` initializes missing snapshots and imports bundled legacy website images into tenant media while preserving existing edits. Public renderers use organization data for page copy and imagery, accessibility labels, menus, logo/favicon assets, products, booking choices and SEO sitemap entries. Tenant host mapping and a configured public storage link remain required for production websites.

Automated tests cover database edits rendering on public routes, backfill preservation and CMS tab structure. Public homepage browser smoke validation passed on the mapped local tenant. Authenticated CMS editing/media UAT was later completed with synthetic data; production acceptance remains open.

## Central integrations and patient payment simulation — 2026-12-27

`IntegrationManager` resolves organization configuration with clinic overrides for provider mode. `integration_configurations.settings` is encrypted; `integration_executions` records sanitized operations and simulation outcomes. Patient treatment checkout uses this manager and creates a simulation-marked `gateway_links` row plus a separate `simulated_payment_transactions` record. These transactions are not part of `visit_payments`, actual receipts or cash/day-close totals, and the patient balance remains due.

`GatewayController` makes no outbound provider requests. Live checkout, reconciliation and webhooks remain unavailable until a reviewed adapter is implemented; legacy non-simulated open links block cash collection rather than being cleared without verification. Campaign delivery, consultation summaries, follow-up reminders and patient product orders resolve their mode through `IntegrationManager` and record synthetic execution history without external sends. Product-order payment/refund statuses do not enter the visit-payment ledger. REQ-029/030 now use an organization/clinic-scoped approval and publication workflow: video drafts remain on the private disk, a different authorized user must approve, YouTube and Instagram use only the central simulation controls, and the website target copies approved media to public storage. Per-target rows record state and retry attempts; unique target keys and row locks protect publication from duplicate requests. Public reel pages are rendered only for completed website targets. No social provider calls are available. The 2026-12-27 integration/payment/order/publishing migrations 000001–000006 have only been applied to isolated SQLite UAT/test databases, not configured MySQL.

## Visitor reviews � 2026-12-27

PublicReviewController persists validated guest reviews to existing cms_reviews as pending/draft with affirmative publication consent. The host determines the organization; client organization, clinic, author and publication fields are discarded. Organization row locking serializes identical submission checks within a transaction. Review moderation locks the scoped record and persists status changes and security_audit_logs together. The homepage resolves approved/published tenant reviews, displays their actual name/rating/source, and retains the pre-existing CMS fallback. Blade escapes visitor text. No external review provider is contacted. No framework/dependency change.

## Local website guides
`HomeController` and `ContentPageController` pass configured/tenant guide datasets through `WebsiteGuideResolver`. Guide slugs resolve at `/blog/{slug}/`; old absolute guide URLs are mapped to tenant-local routes. The CMS homepage guides collection is a repeatable dataset. `NormalizeWebsiteGuides` updates an explicitly selected organization to fill article defaults and local paths without replacing unrelated homepage fields. Video publication uses the separate social workflow.

## Shared organization logo � 2026-12-27
Public header/footer/login already resolved published organization CMS branding. Shared dashboard layout now resolves the same database `site.logo` for every role. Follow-up manage/result screens use the shared database logo partial instead of a fixed image; result redirects preserve organization identity in the session. Missing logo falls back to organization identity without a config image. Logo/favicon save paths and branding revision rollback now require organization Super Admin; organization-wide branding cannot be saved under clinic scope. Website CMS ? Logo & colors provides the existing media picker; its save button is disabled for non-Super Admin editors. No schema or application-data modifications.
