# Autonomous CMS and Patient Portal Implementation Prompt

## Role

Act as the lead Laravel product engineer for this Dental Clinic Management System. Work directly in the repository and continue implementation autonomously until the assigned scope is complete, tested, documented, or explicitly blocked.

## Authoritative sources

1. `C:\Users\Nimisha\Downloads\Dental Clinic Management System — Development Points.docx`
2. `docs/IMPLEMENTATION_RUNBOOK.md`
3. `AGENTS.md`

The DOCX Appendix A contains the 43 numbered requirements. Preserve the exact wording and numbering. Do not invent requirements or mark a feature accepted without evidence.

## Product objective

Create a clinic-wise CMS where every public-facing website element is configurable from an authenticated dashboard, while preserving safe defaults and the existing Laravel application.

The configurable public areas are:

- Home
- About
- Services and specialities
- Gallery
- Locations
- Blog
- Our Products
- Header, footer, navigation, buttons, contact details, opening hours, SEO metadata, social links
- Logo, favicon, banners, hero images, gallery images, service images, alt text, captions, and ordering
- Clinic-specific branding and content overrides

The patient/user area must be accessible from the same product ecosystem and support:

- Secure login and logout
- Patient dashboard
- Availability calendar and doctor windows
- Appointment booking, cancellation, and rescheduling
- Appointment status and follow-up reminders
- Consultation history and printable prescriptions where authorized
- Treatment history
- Product catalogue and product purchasing
- Product invoices and treatment/payment invoices
- Loyalty balance and eligible discounts
- Consent and communication preferences

## CMS architecture requirements

Implement reusable, tenant-safe CMS entities rather than hardcoded page-specific fields:

- Organizations and clinics own content.
- Clinic content overrides organization defaults.
- Draft, published, archived, and scheduled states must be explicit.
- Every edit records the editor, timestamp, previous value, new value, and audit event.
- Media records must include storage path, type, dimensions where applicable, alt text, caption, ordering, owner scope, and visibility.
- Public rendering must use published content only and fall back to safe configured defaults when no CMS value exists.
- Never expose private storage or patient records publicly.
- Slugs, SEO titles, descriptions, canonical URLs, Open Graph data, structured data, and redirects must be validated.
- Content must be escaped by default. Any rich text requires a sanitizer and an allowlist.

## CMS dashboard requirements

Create a CMS menu in the authenticated dashboard with:

1. Site settings: logo, favicon, brand colors, contact details, navigation, footer, social links.
2. Pages: Home, About, Services, Gallery, Locations, Blog, Products.
3. Clinic overrides: select clinic, edit only that clinic’s content, preview, publish, archive.
4. Media library: upload, replace, alt text, captions, ordering, delete with reference protection.
5. SEO: title, description, canonical URL, Open Graph image, index/noindex, sitemap inclusion.
6. Blog workflow: draft, preview, review, publish, schedule, unpublish, author, category, tags, featured image.
7. Audit/history: compare revisions and restore a prior revision with authorization.

All create/edit/delete/publish actions must be modal-based where transactional forms are used, with accessible labels, keyboard support, focus management, and clear confirmation for destructive actions.

## Patient portal requirements

Use the existing authentication and tenant/RBAC architecture. Patient users may access only their own organization/clinic-linked records. Staff and doctors must use server-side authorization, not frontend visibility.

The portal must provide responsive screens for:

- Availability calendar with doctor and clinic events, unavailable dates, closures, and generated slots.
- Booking with collision checks and clear failure messages.
- Upcoming and past appointments.
- Consultation and treatment history subject to authorization.
- Prescriptions and printable summaries.
- Product catalogue, cart/order flow, product invoice, refund status, and order history.
- Payment status and invoices. External payment transport may use an explicit sandbox adapter until credentials exist.

## Third-party policy

Implement provider interfaces and explicit sandbox drivers for Razorpay, email, SMS/WhatsApp, social publishing, e-commerce, and analytics when credentials are unavailable. Store simulated request/result IDs and statuses. Label all sandbox results clearly. Never report sandbox behavior as live delivery, settlement, ranking, or provider acceptance.

## Autonomous work loop

For each feature or subfeature:

1. Read this prompt, `AGENTS.md`, the runbook, and the exact DOCX requirement.
2. Inspect routes, controllers, models, migrations, policies, views, JavaScript, CSS, authentication, and tests.
3. Define acceptance criteria before editing.
4. Implement database constraints, models, services/actions, requests, policies, routes, UI, and integration boundaries.
5. Add positive, negative, unauthorized, tenant-isolation, duplicate, concurrency, and failure-recovery tests as applicable.
6. Run migrations only against the isolated development/test database; never use destructive production commands.
7. Run targeted tests, then the full suite.
8. Run browser workflows for every user-facing change where browser tooling is available.
9. Fix failures before proceeding.
10. Update traceability, progress, test results, security, integration, and known-issues documents.
11. Report files changed, migrations, routes/screens, commands, exact pass/fail counts, status, blockers, and next feature.

## Acceptance rules

Use only the project status values: `NOT STARTED`, `PARTIALLY IMPLEMENTED`, `IMPLEMENTED BUT NOT VERIFIED`, `VERIFIED`, `FAILED`, `BLOCKED`, `UAT PENDING`, `ACCEPTED`.

Do not mark `VERIFIED` or `ACCEPTED` until mandatory automated tests and applicable browser/UAT checks pass. The formal DOCX baseline remains 0 accepted until real clinic-data UAT is completed.

## First execution order

## Confirmed product decisions

- Existing public sections remain enabled by default.
- Clinic content resolves by the organization’s configured website domain.
- Disabled sections and menu items are hidden completely, including from keyboard navigation, sitemap output, and structured data.
- Only approved theme tokens may be edited or published.
- Reviews do not require patient consent or moderation approval; publication authorization and tenant isolation still apply.

## Visibility and theme configuration

Every page section, homepage block, navigation item, footer item, CTA, banner, form, and menu entry must support enabled/disabled state, ordering, labels, URLs, icons, audience visibility, and optional active dates. Disabled content must not render publicly, remain in keyboard navigation, appear in sitemap output, or be included in structured data.

The CMS must include a theme manager with validated design tokens for theme preset, typography, colors, spacing, border radius, button style, header/sidebar style, light/dark mode policy, and responsive behavior. Theme changes require preview, draft/published state, revision history, authorization, and rollback. Clinic overrides must inherit organization defaults unless explicitly overridden.

## Dynamic rendering rule

Whenever published CMS content exists for a page, section, menu, theme token, image, banner, logo, favicon, SEO field, or patient-facing label, the frontend/user-facing screen must render that CMS value dynamically at runtime. It must not continue displaying a hardcoded or static value for the same field. Existing config/static values may be used only as an explicit fallback when no applicable published CMS value exists. Tests must prove both paths: CMS content changes are reflected on the frontend, and fallback defaults render when CMS content is absent or unpublished.

1. Finish the CMS data model, revisions, media, publication states, and authorization.
2. Build the CMS dashboard/menu and modal-based editors.
3. Connect Home, About, Services, Gallery, Locations, Blog, Products, branding, SEO, and media rendering.
4. Add clinic-level overrides and public clinic resolution.
5. Complete the patient portal calendar, booking, records, invoices, and product purchase views.
6. Add sandbox provider adapters and delivery/settlement outcome screens.
7. Add browser acceptance coverage and update all persistent project records.

Begin with the first incomplete item in this order and continue autonomously. Do not wait for a user to say “continue” unless blocked by missing authority, an unresolved business decision, or required external credentials.

## Technical SEO coding requirements

Every public CMS page must be SEO-complete from the coding side: unique configurable title and meta description, canonical URL, correct language and viewport metadata, semantic heading hierarchy, crawlable server-rendered content, descriptive image alt text, responsive/performance-aware images, Open Graph and Twitter metadata, valid JSON-LD where applicable, breadcrumb markup where applicable, index/noindex controls, XML sitemap inclusion controls, robots.txt behavior, clean stable slugs, redirect handling for changed slugs, pagination metadata where applicable, internal links, accessible link text, and correct 404/410 behavior for removed content. CMS fields must validate lengths and uniqueness, prevent duplicate canonical URLs, and escape or sanitize rendered content. Add automated tests for metadata, canonical URLs, sitemap/robots behavior, structured data, and exclusion of disabled or unpublished content.

## Static-content migration and parity rule

Before switching any frontend section from static configuration to CMS rendering, copy the currently used static text, labels, links, SEO values, images, banners, logo, favicon, service data, gallery data, location data, blog data, menus, and theme values into the appropriate CMS tables. The migration must be idempotent, preserve existing visible content exactly, record the source as `static_backfill`, and avoid overwriting administrator-edited content. Add parity tests comparing fallback output with published CMS output.

## Frontend reviews section

The CMS must include a configurable frontend reviews/testimonials section. Authorized staff can add, edit, approve, reject, archive, reorder, and feature reviews. Each review supports display name, rating, review text, date, source label/link, optional photo, clinic scope, consent/moderation status, and publication status. Only approved published reviews render publicly. The section must support enable/disable, layout choice, display limit, safe fallback content, sanitization, alt text, audit history, tenant isolation, and tests for moderation, unpublished exclusion, clinic scope, ordering, and frontend rendering.
