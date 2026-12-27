# Task Tracker

| Task | Status | Evidence |
|---|---|---|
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
| Provide a patient-facing login entry and role-based portal access | VERIFIED | `/patient/login`, mobile shortcut, catalogue sign-in link and patient-role redirect to `/patient`; focused feature test passes |
| Expose online appointment requests only for active clinics | VERIFIED | Active-clinic homepage CTA opens the request form; with no active clinic, contact/call guidance is shown instead |
| Enable public online booking for the local website | BLOCKED | Read-only check found zero active clinics for the mapped local website; no clinic was activated or business schedule invented |
| CMS browser UAT of edit/publish/media workflows | NOT STARTED | Public homepage browser smoke test passed; CMS route redirects to staff sign-in and no authenticated editor session was available |
| Configure production website domains to the correct organization | BLOCKED | Local 127.0.0.1 mapped to `endocare`; production domain mapping must be configured per deployment |
| Authenticated browser UAT for patient portal, orders and history | NOT STARTED | Public login page/mobile shortcut were checked; an authorized patient account is needed to validate authenticated screens |
| Live third-party integrations | BLOCKED | Credentials/configuration required |
