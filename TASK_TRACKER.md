# Task Tracker

| Task | Status | Evidence |
|---|---|---|
| Centralized integration configuration and simulation foundation | VERIFIED | Super Admin settings screen, encrypted organization/clinic configuration, audited activity, disabled/simulation/live controls, local simulation outcomes and one-time safe retry; 10 feature tests / 63 assertions and browser UAT passed |
| Connect central integration controls to payment, messaging, commerce and publishing workflows | IN PROGRESS | Patient visit checkout and campaign/transactional messaging use central Disabled/Simulation controls. Patient product orders now log simulated e-commerce sync and use central Razorpay simulation for payment/refund; simulated states never settle a ledger. Publishing and live reconciliation remain unfinished |
| Connect campaign and transactional messaging to central integration controls | VERIFIED | Clinic-scoped opted-in campaigns and consultation/follow-up email jobs record synthetic executions only in local/testing; Disabled/production paths do not send. 12 focused tests / 60 assertions and isolated authenticated browser UAT passed |
| Document third-party credential activation and validation workflow | COMPLETED | `docs/INTEGRATION_CONFIGURATION.md` now defines secret handling, adapter and webhook requirements, sandbox/UAT checks, post-implementation fixes, approvals and Live-mode release gates |
| CMS content/revisions/media foundation | COMPLETED | Migrations, CMS routes, tests |
| CMS dashboard UX foundation | VERIFIED | Accessible section tabs, human-readable controls, repeatable cards, grouped save actions; CMS tests and Blade cache |
| Dynamic public branding/theme/reviews | COMPLETED | ContentPageTest 4/83; fallback behavior |
| CMS media lifecycle hardening | COMPLETED | Scoped delete/reference protection; route verified |
| Backfilling full public website datasets into tenant CMS | VERIFIED | `cms:backfill-static`; homepage/pages/clinic/navigation and brand asset references persisted without overwriting existing edits |
| Rendering public page data, branding and menus from tenant CMS | VERIFIED | Homepage and content controllers resolve database snapshots; all public pages smoke-tested |
| CMS management editor for full website datasets and branding | VERIFIED | Homepage, pages/services, copy, menus/footer, clinic, branding/theme, visibility and media use labeled forms and tenant-scoped image pickers; 13 CMS tests pass |
| Complete CMS parity for public template copy, menus, imagery and accessibility labels | VERIFIED | Public text migrated into organization-scoped datasets; database edit/render and non-destructive backfill tests pass |
| Seed the shared copy dataset for local organizations | VERIFIED | `cms:backfill-static endocare` and `cms:backfill-static demo-endocare`; copy defaults merge without replacing existing edits |
| Import legacy website images into tenant-managed CMS media | VERIFIED | Backfill imported 43 organization-scoped media assets for each local website; public homepage images load through `public/storage` |
| Remove hardcoded public logo/favicon fallbacks | VERIFIED | Public layouts omit unconfigured brand image tags; regression tests cover missing CMS logo/icon |
| Prevent CMS save redirects from landing on stale or invalid referrers | VERIFIED | Save/media mutations redirect to the CMS index with an allowlisted section; stale-referrer regression test passes and success feedback remains visible |
| Repair reported CMS 404 from stale demo Super Admin scope | VERIFIED | Local database `demo-endocare` membership repaired by the existing local-only seeder and verified organization-wide; isolated authenticated browser UAT saved all standard CMS content/settings tabs plus Other content with section redirects; 34 targeted tests / 225 assertions passed |
| Provide a patient-facing login entry and role-based portal access | VERIFIED | `/patient/login`, mobile shortcut, catalogue sign-in link and patient-role redirect to `/patient`; focused feature test passes |
| Expose online appointment requests only for active clinics | VERIFIED | Active-clinic homepage CTA opens the request form; with no active clinic, contact/call guidance is shown instead |
| Enable public online booking for the local website | BLOCKED | Read-only check found zero active clinics for the mapped local website; no clinic was activated or business schedule invented |
| Authenticated CMS browser UAT of edit/publish workflow | VERIFIED | Synthetic Super Admin saved and restored homepage content in the isolated browser database; success feedback and persisted values verified |
| Authenticated CMS browser UAT of media upload/delete | VERIFIED | Super Admin uploaded a synthetic PNG, verified its alt text and success feedback, then deleted only that test asset and confirmed the library returned to empty in isolated SQLite |
| Configure production website domains to the correct organization | BLOCKED | Local 127.0.0.1 mapped to `endocare`; production domain mapping must be configured per deployment |
| Authenticated browser UAT for patient portal sections | VERIFIED | Synthetic patient opened appointments, consultations, treatment history, prescriptions, invoices, products and orders; no purchase or payment was made |
| Synthetic browser UAT for lead enquiry and caller workflow | VERIFIED | Consent form, in-app alert, Lead Executive assignment, callback outcome and clinic choice completed with synthetic data |
| Synthetic browser UAT for SEO pipeline | VERIFIED | Keyword and competitor signal saved; signal marked reviewed; no ranking provider contacted |
| Organization-wide Super Admin seed/access scope | VERIFIED | Seeded Super Admin is organization-scoped; repeat seeding repairs a clinic-limited demo membership, and user creation rejects clinic-limited Super Admin assignment |
| Full regression suite after UAT fixes | VERIFIED | Latest `php artisan test` with in-memory SQLite: 117 passed, 953 assertions, 0 failed |
| Counter cash and product invoice browser transaction | NOT STARTED | No cash transaction was recorded; charge/configuration and actual cash receipt were not asserted for UAT |
| Patient online product ordering and safe simulation | VERIFIED | Patient browser UAT exercised cart, tenant order reservation, simulated payment/refund and order history; disabled payment is denied, simulated timestamps remain null and no visit-payment ledger entry is created. Live settlement/reconciliation remains blocked |
| REQ-029/030 approved video publishing workflow | VERIFIED | `SocialPublishingTest`: 4 passed / 62 assertions; full suite: 121 passed / 1,015 assertions. Authenticated isolated-SQLite browser UAT verified private draft, separate reviewer approval, simulated YouTube/Instagram, actual website publication and public video HTTP 200. Automated tests cover idempotency. Playable encoded media and live social APIs remain unverified/blocked |
| Live third-party integrations | BLOCKED | Credentials/configuration required |

| Visitor reviews with admin approval implementation (explicit owner request) | COMPLETED | Guest form, pending storage, admin publish/hide/reject, scoped audit; no migration |
| Visitor review automated acceptance | VERIFIED | 10 focused tests / 69 assertions; full suite 131 passed / 1,082 assertions; Blade cache, Pint, Vite build and diff check passed |
| Visitor review browser acceptance | BLOCKED | No browser tool in this session; guest/admin/mobile UAT remains pending; MySQL concurrent-load validation also unverified |

| Local /blog database migration repair | VERIFIED | Applied ten pending additive migrations; social workflow migration Ran, no pending migrations; direct HTTP returned 200; ContentPageTest 5 passed / 94 assertions |
| Local blog routes and tenant guide editing | COMPLETED | Added local article routes, guide repeater editor, canonical local links and targeted legacy tenant-data normalization command |
| Local blog automated acceptance | VERIFIED | `php artisan test --filter='CmsContentTest|ContentPageTest|SocialPublishingTest'`: 24 passed / 246 assertions; direct HTTP homepage, listing and both article pages returned 200; Blade cache passed |
| Full editorial workflow under REQ-027 | PARTIALLY IMPLEMENTED | Static tenant guides and CMS editing work; doctor draft, Super Admin approval, author/status/publication history and dedicated editorial records remain unimplemented |
| Patient portal navigation between public site and dashboard | VERIFIED | Public header shows the patient dashboard link only for an active patient membership in the mapped website organization; guests keep the patient login link; patient dashboard already links back to the public website |
| Patient portal navigation regression acceptance | VERIFIED | AuthenticationAndTenantRoutesTest: 20 passed / 157 assertions; includes guest/patient/staff visibility and both navigation directions |
| Patient-facing dashboard and logout controls on public website | VERIFIED | Dashboard link now follows the active membership selected during login; patient-only public logout form added for desktop navigation and mobile header |
| Patient public-header navigation regression | VERIFIED | Focused patient/staff tests: 2 passed / 27 assertions; logout route/action rendered for patient and not for staff; Blade, Pint and Vite build passed |
| Replace patient header text controls with icons | VERIFIED | Added accessible dashboard and logout SVG icons with aria-label/title; desktop navigation and mobile header retain actions |
| Homepage missing patient icons | COMPLETED | Replaced obsolete inline icon library with shared partial; Blade cache compiled |
| Duplicate patient header controls | COMPLETED | Scoped responsive visibility overrides; Vite build passed |
| RBAC over-grants and cross-page sidebar repair | IN PROGRESS | Local built-in role grants repaired with audit; server patient/staff boundary and consistent role navigation implemented; tests running |
| RBAC repaired grant and authorization acceptance | VERIFIED | 34 tests / 313 assertions; local role grant read-back and six audit entries confirmed; browser UAT pending |
| Patient cart unexplained 404 | COMPLETED | Missing patient-profile state now gives explicit guidance; mutations denied; no automatic patient linking |
| Reported account checkout eligibility | BLOCKED | Account has no linked patient profile; staff must identify and link correct active patient profile |
| Shared Super Admin managed organization logo | COMPLETED | Dashboards and follow-up pages use published CMS logo; save and revision restore enforce Super Admin; tests running |
| Shared organization logo automated acceptance | VERIFIED | 37 tests / 254 assertions; final focused branding test 1 / 11; Blade cache, Pint and diff check passed; browser visual UAT pending |
