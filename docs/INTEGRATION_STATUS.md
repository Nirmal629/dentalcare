# Integration Status

- MySQL: configured local connection; migrations applied. Automated tests use isolated SQLite memory.
- Database notifications: Laravel database channel implemented for doctor patient check-in.
- Email delivery: follow-up reminders use a queued Laravel mailable. Eligibility, scheduling, idempotency, signed actions and delivery state are covered by isolated tests. The local mail transport was not used to send patient messages; production SMTP/provider configuration and live delivery are not verified. Password reset continues to use Laravel broker configuration.
- Website leads: consented enquiries and team alerts use the application database. No email, SMS, WhatsApp or external CRM alert is configured; dashboard notifications are the current delivery path.
- Razorpay, WhatsApp, Instagram, YouTube, analytics and commerce: not implemented; no live credentials or external actions used.
Provider adapter layer added for Razorpay, Meta messaging, YouTube and Instagram. Adapters remain disabled and fail closed until deployment configuration is supplied. No credentials were added and no external requests are made by these adapters.

CMS integration status: organization/clinic content, media metadata, revisions, theme publication, public branding, reviews, visibility, robots, and sitemap are implemented and automated-tested. Browser UAT and live external provider verification remain pending.
