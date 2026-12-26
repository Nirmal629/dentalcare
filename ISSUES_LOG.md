# Issues Log

## Open

- Browser UAT has not been executed in this environment.
- Live Razorpay/email/SMS/WhatsApp/social/e-commerce/ranking verification requires external credentials and authorization.
- CMS nested page editors and complete menu/section parity remain in progress.
- Release audit: automated coverage is green, but browser UAT, production deployment checks, and live provider verification remain open.

## 2026-12-26 audit

- CMS editor UX and media lifecycle have improved, but page-by-page nested editor parity is still open.
- Browser UAT has not been run; automated tests cannot substitute for browser acceptance.
- Live Razorpay/email/SMS/WhatsApp/social/e-commerce/ranking verification remains blocked without credentials and authorization.

## Resolved

- CMS optional clinic scope could raise an undefined-key error; normalized nullable clinic IDs and added CMS tests.
- Payment export date boundaries excluded same-day receipts; corrected visit and product date filtering.
