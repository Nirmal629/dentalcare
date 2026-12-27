# Issues Log

## Open

- The mapped local website currently has zero active clinics. Online appointment requests require an authorized clinic administrator to activate the correct clinic and configure its real availability; this was not changed automatically.
- Patient accounts are provisioned by clinic staff and linked to patient records; public self-registration is not implemented. Patients without an account must contact the clinic. Authenticated patient-browser UAT still needs an authorized account.
- Authenticated CMS browser editing/media UAT is still unverified; the available browser session redirected to staff sign-in and no editor credentials/session were available.
- Authenticated CMS browser UAT is still unverified; available browser pages redirect to staff sign-in and no authorized staff session was shared.
- Two unrelated payment export tests are time-dependent: they construct date filters from UTC `today()` while exports use Asia/Kolkata billing dates. They fail around the UTC/local date boundary. No payment code was changed in this CMS task.
- Production domains must be mapped to the intended organization via `organizations.settings.website_domains`.
- Live Razorpay/email/SMS/WhatsApp/social/e-commerce/ranking verification requires external credentials and authorization.
- Current local database backfill has moved the website's bundled images into organization-scoped media records; the public storage symlink is present. Production storage permissions, CDN/storage configuration and domain mapping still need deployment verification.
- Latest complete test run: 88 passed / 741 assertions / 2 failed. The only failures are the unrelated Asia/Kolkata payment-export date fixtures.
- Browser UAT, production deployment checks, and live provider verification remain open.
- A broader targeted run ended with one known `ProductCatalogueTest` invoice-export date failure (UTC `today()` versus Asia/Kolkata billing date); the focused CMS/patient/booking/catalogue checks all pass.

## 2026-12-26 audit

- At this audit point, page-by-page CMS editor parity was open; the CMS now renders nested database-backed forms and repeatable sections. Authenticated browser UAT remains pending.
- Browser UAT has not been run; automated tests cannot substitute for browser acceptance.
- Live Razorpay/email/SMS/WhatsApp/social/e-commerce/ranking verification remains blocked without credentials and authorization.

## Resolved

- CMS optional clinic scope could raise an undefined-key error; normalized nullable clinic IDs and added CMS tests.
- Payment export date boundaries excluded same-day receipts; corrected visit and product date filtering.
- Public website homepage, page data, menu navigation, logo and favicon paths are now sourced from organization-scoped CMS records after the non-destructive `cms:backfill-static` initialization.
- The localhost website host is mapped to the confirmed `endocare` organization; the demo tenant remains separate.
- CMS successful mutations now return to a validated CMS section instead of relying on the browser Referer. The stale-referrer failure mode is regression-tested; an authorized editor browser session is still needed to verify the complete save UX.
- Public patient login and appointment-request entry points are now visible. When no active clinic is configured, the site intentionally presents clinic contact options instead of a broken online-booking action.
