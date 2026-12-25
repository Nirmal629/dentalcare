# Dental Clinic Management System — Implementation Runbook

## Source of truth

The authoritative requirements document is:

`C:\Users\Nimisha\Downloads\Dental Clinic Management System — Development Points.docx`

It defines **43 development features** in Appendix A. The numbered requirements, not screenshots or inferred groupings, control implementation and acceptance.

## Operating rule

When asked to “continue”, “complete the remaining work”, or name a requirement, inspect this runbook, the DOCX, the current code, migrations, routes, tests, and prior test results before changing anything.

Work sequentially through the Appendix A feature numbers. Do not silently skip a feature or begin a different tranche without recording the transition here.

## Completion gates for every feature

A feature is complete only after all applicable gates pass:

1. Database schema, constraints, indexes, migrations, and rollback are correct.
2. Backend rules, transactions, idempotency, audit logs, tenant isolation, and authorization are implemented.
3. User interface, validation, error states, responsive behavior, and modal policy are implemented.
4. Positive, negative, unauthorized, duplicate, boundary, concurrency, and failure-recovery tests are added where applicable.
5. Browser workflow/UAT is run where the feature is user-facing.
6. External integrations are either live and verified or explicitly marked `SANDBOX / UAT PENDING`; simulated results must never be reported as live.
7. The requirement traceability and test-result documents are updated with actual commands and results.

## Status vocabulary

Use only: `NOT STARTED`, `PARTIALLY IMPLEMENTED`, `IMPLEMENTED BUT NOT VERIFIED`, `VERIFIED`, `FAILED`, `BLOCKED`, `UAT PENDING`, `ACCEPTED`.

Do not mark `VERIFIED` or `ACCEPTED` without passing the applicable gates. The DOCX says all 43 features are unchecked, so the formal baseline is **0 accepted** until real clinic-data UAT is completed.

## Appendix A checklist

| # | Feature | Current status | Next evidence required |
|---:|---|---|---|
| 1–43 | Use the exact feature wording from Appendix A of the DOCX | `UAT PENDING` unless explicitly evidenced in project records | Implementation links, tests, browser/UAT result, open issues |

The detailed per-requirement matrix belongs in `docs/REQUIREMENT_TRACEABILITY_MATRIX.md`. Never replace the exact DOCX wording with a summary.

## Third-party handling

Without credentials, use explicit sandbox adapters only for Razorpay, email, WhatsApp, social publishing, e-commerce, and analytics providers. Store simulated request/result IDs and outcomes, label them as sandbox, and keep the production adapter boundary replaceable. Never claim external delivery, settlement, ranking, or provider acceptance from a sandbox result.

## Required work loop

For each next requirement:

1. Read this runbook and the exact DOCX feature.
2. Inspect existing implementation and dependencies.
3. Map acceptance criteria and security/data rules.
4. Implement migration, model, service/action, policy, controller/request, route, UI, and integration boundary as applicable.
5. Add or update automated tests.
6. Run targeted tests, then the full suite.
7. Run browser/UAT where applicable.
8. Fix all failures and update project records.
9. Report files changed, commands run, passed/failed/skipped counts, status, and remaining blockers.

## Current known implementation state

The repository contains partial implementations for booking/check-in, availability calendars, consultation records, prescriptions, follow-ups, payment collection/day closing, products, inventory movements, purchases, stock counts, wastage, refunds, loyalty, leads, and analytics. These are not formally accepted until mapped to the exact 43 features and verified with browser/UAT evidence.

## Do not do

- Do not invent requirements or claim coverage from screenshots.
- Do not weaken tests, bypass authorization, or use disconnected dummy behavior.
- Do not run destructive migrations against a production database.
- Do not send real messages, execute real payments, publish content, or deploy without explicit authorization.
- Do not start another tranche while the current one has critical defects or undocumented failures.
