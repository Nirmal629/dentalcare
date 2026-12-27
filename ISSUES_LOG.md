# Issues Log

## Open

- **Critical production validation outstanding: payment-day closing concurrency and historical timezone.** New visit cash receipts, product cash sales and refunds coordinate the clinic lock and reject a closed day; sequential SQLite tests and synthetic cash/sale browser checks pass. This does not establish MySQL concurrent close/post correctness. Historical closings made under the prior application-timezone fallback may differ from the now-aligned Asia/Kolkata fallback and must be reconciled under an approved policy before production use. Do not rely on day-close for production reconciliation yet.
- Demo seed and the built-in-grant repair command define different Front Desk and Doctor permissions. Browser UAT used the explicitly repaired grants and does not prove a fresh seed has the same access; reconcile the intended least-privilege policy before changing grants.
- Patient visit and product-order checkout, campaign/transactional messaging, and REQ-029/030 video publication now resolve central integration controls and use separate simulation history. Product orders record synthetic e-commerce operations. YouTube/Instagram outcomes are simulation-only; the website target publishes locally after separate approval. Email/SMS/WhatsApp and social delivery are not live; production/Disabled paths make no external requests.
- No live provider adapters are available; production stays disabled and cannot activate Live mode. Payment reconciliation/webhooks fail closed. Legacy non-simulated open gateway links continue to block cash collection pending a safe reconciliation workflow.
- The mapped local website currently has zero active clinics. Online appointment requests require an authorized clinic administrator to activate the correct clinic and configure its real availability; this was not changed automatically.
- Public patient self-registration is implemented and verified with synthetic isolated browser UAT. Registration is unavailable on the currently mapped local website until an authorized clinic administrator configures an active clinic; no clinic or schedule was invented.
- CMS edit/publish and media upload/delete browser UAT passed with a synthetic Super Admin in the isolated SQLite database; the temporary synthetic image was removed. Product ordering/payment and production acceptance remain open.
- Payment export fixtures previously failed near the UTC/Asia-Kolkata date boundary; the latest full suite passed at the current date. Recheck at the boundary or make the fixtures timezone-stable before relying on date-sensitive CI.
- Synthetic isolated browser UAT now verified the in-clinic cash receipt and product invoice/refund workflow, including daily totals, inventory decrement/restoration and credit note. Live payment settlement, external reconciliation and accountant acceptance remain unverified.
- Authenticated patient product ordering, simulated payment/refund and order-history browser UAT passed on isolated SQLite. Live payment/e-commerce settlement and external reconciliation remain unverified.
- Production domains must be mapped to the intended organization via `organizations.settings.website_domains`.
- Live Razorpay/email/SMS/WhatsApp/social/e-commerce/ranking verification requires external credentials and authorization.
- Campaign and transactional messages are simulation-only until provider adapters, production consent/template policies, delivery monitoring and authorized credentials are implemented. Browser UAT verified only a synthetic recipient and no external delivery.
- Current local database backfill has moved the website's bundled images into organization-scoped media records; the public storage symlink is present. Production storage permissions, CDN/storage configuration and domain mapping still need deployment verification.
- Latest complete test run: 147 passed / 1,258 assertions / 0 failures using in-memory SQLite. The affected-suite run passed 47 tests / 485 assertions. Selected Pint, Blade cache and `git diff --check` passed.
- Broader requirement-by-requirement UAT, production deployment checks, and live provider verification remain open.

## 2026-12-26 audit

- At this audit point, page-by-page CMS editor parity was open; the CMS now renders nested database-backed forms and repeatable sections. Authenticated browser UAT remains pending.
- Browser UAT has not been run; automated tests cannot substitute for browser acceptance.
- Live Razorpay/email/SMS/WhatsApp/social/e-commerce/ranking verification remains blocked without credentials and authorization.

## Resolved

- Reported CMS save 404 was caused by the configured local `demo-endocare` Super Admin retaining a legacy clinic assignment (`clinic_id = 1`), while CMS forms save organization-level content without a clinic ID. Applied the existing local-only seeder repair and verified the membership is now organization-wide. Reproduced the stale membership in isolated SQLite browser UAT; after repair, all seven standard content/settings tabs plus Other content saved successfully and redirected to the selected section. Fixed the custom-content HTML pattern for modern browsers. Targeted tests: 34 passed / 225 assertions. No live patient content, migrations or external providers were touched.
- Patient product order checkout now uses central Disabled/Simulation controls. Simulated payment/refund does not populate actual settlement timestamps or the visit-payment ledger; retry and stock-restoration cases pass. Browser UAT verified the patient flow and denied patient access to integration settings.
- Demo Super Admin memberships are organization-wide, and user management rejects clinic-limited Super Admin assignments. Regression test confirms organization-level CMS saves work.
- SEO competitor signal listing now selects all expected columns, and review actions look up/update by the signal ID within the organization. Browser UAT and a focused regression test cover record, list and review.
- Synthetic browser UAT verified contact lead creation/assignment/call outcome, patient portal sections, homepage CMS save/restore, SEO workflow and 390px contact-page layout.

- CMS optional clinic scope could raise an undefined-key error; normalized nullable clinic IDs and added CMS tests.
- Payment export date boundaries excluded same-day receipts; corrected visit and product date filtering.
- Public website homepage, page data, menu navigation, logo and favicon paths are now sourced from organization-scoped CMS records after the non-destructive `cms:backfill-static` initialization.
- The localhost website host is mapped to the confirmed `endocare` organization; the demo tenant remains separate.
- CMS successful mutations return to a validated CMS section instead of relying on the browser Referer. The stale-referrer failure mode is regression-tested, and Super Admin homepage save/restore plus media upload/delete passed synthetic browser UAT.
- Public patient login and appointment-request entry points are now visible. When no active clinic is configured, the site intentionally presents clinic contact options instead of a broken online-booking action.

## Visitor reviews ï¿½ 2026-12-27

Resolved: there was no guest submission route/form, the admin UI only exposed Publish, and public cards always showed five stars/generic reviewer/Google styling. Added a pending submission workflow, explicit moderation controls, actual public name/rating/source, scoped moderation and status audit. Corrected the submission success URL to retain a slash before its fragment after focused testing exposed a redirect mismatch.
Validation: 10 review tests / 67 assertions and 19 CMS/public-page tests / 172 assertions passed using isolated in-memory SQLite. Changed-file Pint, Blade cache and direct Vite build passed. npm run build failed with sandbox profile-directory EPERM; running the existing Vite entry directly succeeded.
Browser acceptance is now verified with isolated synthetic SQLite UAT: guest submission/private state, Super Admin publish/hide/reject, public visibility, audit history, Front Desk 403, and 390px public/admin layout. MySQL concurrent-load validation and product-owner acceptance remain open. No critical functional defect was found in the automated workflows.

## `/blog` missing social tables — 2026-12-27

Cause confirmed: local MySQL database `dental` had ten pending additive migrations, including `2026_12_27_000006_create_social_publishing_workflow`, while `ContentPageController@blog` queried both tables whenever a website organization was mapped. Applied all pending migrations with `php artisan migrate --no-interaction`, successful, batch 39. Follow-up migration status showed the social migration Ran and no pending migrations. No rollback/fresh/seed operation.

Validation: route listing confirms the blog routes. ContentPageTest and Blade compile outcomes are appended below after execution. No browser tool is available; HTTP/browser verification on 127.0.0.1 remains pending. A post-migration Tinker probe was blocked by PsySH history write permissions; schema creation is established by the successful migration and status, not by that probe.

## Local blog — 2026-12-27
Resolved: public homepage and blog cards had legacy absolute endocaredental.in URLs, and article detail routes/content were absent. Added local slug routes and tenant-guide rendering, corrected existing `endocare` guide data through the targeted `cms:normalize-guides` command, and fixed the CMS guides array to render as an editable repeater. Missing social table guards remain in place for fresh schemas.
Validation: focused CMS/content/social suite passed 24 tests / 246 assertions. Direct HTTP returned 200 for `/`, `/blog/`, and both configured guide detail routes. `php artisan view:cache`, changed-file Pint and `git diff --check` passed. No full suite or authenticated CMS browser UAT run. REQ-027 editorial draft/approval/history workflow remains partial; external video providers remain simulation-only.

## Patient portal navigation — 2026-12-27
Resolved missing return navigation after patient sign-in. Public header previously wrapped the patient portal link in guest-only checks, leaving authenticated patients without a direct dashboard link. Header now resolves the website organization and exposes a dashboard link only for an active patient-role membership in that same tenant. Existing patient dashboard “Public website” link provides the reverse path. AuthenticationAndTenantRoutesTest passed 20 tests / 157 assertions including guest, patient and staff visibility. No schema changes or patient data access changes.

Patient navigation follow-up: the first implementation matched the user against `Organization::forWebsite(host)`, which can return null when domain mapping is absent or ambiguous even though authentication selects an active patient membership. Header now checks the first active membership used by patient login. Added a CSRF-protected logout form in desktop navigation and a mobile header control. Focused patient/staff feature tests passed 2 / 27; Blade cache, Pint and Vite build passed. No database change.
Patient header refinement: changed the two public patient controls from wrapping text labels to compact SVG icons per owner feedback. Added accessible names/titles, retained CSRF logout form. Patient feature test passed 1/17; Blade cache, Pint, Vite build and diff check passed.
Homepage icon correction: duplicate inline SVG library omitted dashboard/logout symbols. Replaced it with shared partial; Blade cache passed and HTTP symbol presence checked.
Duplicate header icons fixed: later .button display rule overrode mobile-only hiding. Added scoped desktop hiding and mobile menu duplicate hiding; Vite build passed.

## RBAC and sidebar repair — 2026-12-27
Confirmed local database defect: every built-in non-admin role in demo-endocare had almost the entire staff permission catalogue. The original writer of these grants is not established. Applied `php artisan rbac:repair-workspace-grants demo-endocare`: Patient 0, Front Desk 11, Doctor 3, Lead Executive 2, SEO Executive 2, Accountant 2 grants. Transactional security audit entries preserve before/after keys. Custom roles and Super Admin grants are preserved. Runtime authorization reads database membership/role/permission relationships, requires role organization equality, and denies staff permissions for patient roles even when erroneously attached. No runtime grants are read from config. Built-in seed assignment now uses an explicit permission-key filter.
Sidebar construction now uses the database membership role consistently across all dashboard pages; patient pages retain personal navigation, staff pages resolve their own overview and database-permitted modules. This is a correction to cross-cutting RBAC behavior, not acceptance of all 43 requirements. No schema migration or external call. Automated validation results follow in TEST_RESULTS.md; browser UAT remains pending.

## Patient cart missing profile — 2026-12-27
Read-only local investigation confirmed the patient account in demo-endocare has zero linked patient profiles. `OrderController::context` used firstOrFail and returned an unexplained 404. Added a private patient-shop unavailable page with profile-linking guidance and dashboard return. GET cart/orders now show guidance; mutations remain forbidden (403), with no automatic linking or patient-data writes. Linked-patient cart behavior remains unchanged. Checkout for the reported account is BLOCKED until staff links the correct active patient profile within the assigned active clinic. Validation results recorded in TEST_RESULTS.md.

## Shared organization logo — 2026-12-27
Public header/footer/login already resolved published organization CMS branding. Shared dashboard layout now resolves the same database `site.logo` for every role. Follow-up manage/result screens use the shared database logo partial instead of a fixed image; result redirects preserve organization identity in the session. Missing logo falls back to organization identity without a config image. Logo/favicon save paths and branding revision rollback now require organization Super Admin; organization-wide branding cannot be saved under clinic scope. Website CMS ? Logo & colors provides the existing media picker; its save button is disabled for non-Super Admin editors. No schema or application-data modifications.

## User management and patient registration â€” 2026-12-27
Resolved a nullable clinic-scope error and a missing membership role ID in the patient edit form. Automated coverage verifies linked profile identity synchronization and preserved patient membership. Added host-mapped self-registration that requires an active clinic and creates a separate patient profile without merging an existing clinical record. Only synthetic isolated SQLite data was used for browser validation; the synthetic patient reached the patient portal, staff settings returned 403, and Super Admin edit/deactivate/reactivate actions succeeded. The isolated browser server and database were removed after sign-out.
Open: the mapped local website has no active clinic based on the prior read-only configuration check, so live signup there needs an authorized clinic administrator. Hard deletion remains unavailable by design; membership deactivation preserves history. Broad role-by-role browser UAT and remaining source requirements are not complete.
