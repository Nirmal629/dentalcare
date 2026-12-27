# Integration Status

## Central management foundation — 2026-12-27

- Super Admins can configure ten integration categories under `/workspace/{organization}/settings/integrations`, with organization defaults and clinic-specific overrides.
- Provider settings are stored using encrypted Laravel casts. Configuration updates and connection checks are security-audited; execution logs retain only operation/scope/status/reference metadata, not credential values or payloads.
- Local/testing uses explicitly labeled simulation by default when no saved configuration exists; an explicitly saved Disabled configuration remains disabled. Production defaults to Disabled.
- Synthetic checks support success, pending, failure and one safe retry. Patient visit checkout also uses the central mode and offers success/pending/failure scenarios in a non-payable page. Separate simulation records and logs are never posted to `visit_payments`, cash totals, day close or actual balance.
- Live activation is fail-closed because provider-specific live adapters are not available. No real credentials were used; all earlier synthetic values were cleared.
- Campaign messages, consultation summaries, follow-up reminders, patient product orders and approved video publishing now use central Disabled/Simulation controls. Campaign queue access respects clinic scope and opt-out state; no external message is sent. Patient order creation/status changes log simulated e-commerce operations; simulated payment/refund states remain separate from actual settlement and the visit-payment ledger. Disabled e-commerce sync does not block internal order creation; disabled Razorpay simulation blocks pay/refund actions. REQ-029/030 provide private video drafts, separate authorized review, idempotent per-target publication status and an actual local website destination. YouTube/Instagram only record synthetic outcomes; their Disabled or production paths make no request. Live social API adapters, channel/account validation and provider delivery receipts remain unavailable. `GatewayController` no longer makes Razorpay HTTP requests; legacy non-simulated links are left open and block cash collection. Reconciliation and webhooks fail closed with 503 until a reviewed live adapter exists.

- MySQL: configured local connection has prior migrations applied; new 2026-12-27 integration/payment/order/publishing migrations 000001–000006 were validated on isolated SQLite only and have not been applied to the configured MySQL database. Automated tests use isolated SQLite memory.
- Database notifications: Laravel database channel implemented for doctor patient check-in.
- Email delivery: follow-up reminders and consultation summaries are queued but central mode currently records simulation-only results in local/testing and suppresses them when Disabled or outside simulation. Campaign email/SMS/WhatsApp uses the same mode gate and synthetic execution history. No patient email or campaign is actually sent; live delivery requires reviewed provider adapters, configuration and explicit authorization. Password reset continues to use Laravel broker configuration.
- Website leads: consented enquiries and team alerts use the application database. No email, SMS, WhatsApp or external CRM alert is configured; dashboard notifications are the current delivery path.
- Razorpay live checkout, signed webhook settlement and reconciliation are unavailable. WhatsApp, Instagram, YouTube, analytics and e-commerce live workflows are not implemented. Social publication has only synthetic YouTube/Instagram results and a local website publication flow; no live provider credentials or external actions were used.
- No provider adapter is currently available. Live mode remains blocked; simulation workflows make no provider request.

CMS integration status: organization/clinic content, media metadata, revisions, theme publication, public branding, reviews, visibility, robots, and sitemap are implemented and automated-tested. Browser UAT and live external provider verification remain pending.

## Visitor reviews — integration status, 2026-12-27

Visitor submissions and admin moderation are local database workflows; no external provider or credentials are required or contacted. Existing Google review links remain external links only. No import/synchronization is claimed.

## Website blog and social publishing — 2026-12-27
Local article pages are tenant-backed and served from the application base URL. No external blog provider is used. Video drafts/review/local website publication are in Workspace → Publishing; YouTube and Instagram target executions remain simulation-only and have no live adapter/provider receipt. Blog authoring is static CMS guide editing, not the full REQ-027 doctor draft and Super Admin editorial approval lifecycle.
