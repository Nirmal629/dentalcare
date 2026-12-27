# Progress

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
