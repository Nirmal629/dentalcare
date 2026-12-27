# Dental Clinic Management System Development Instructions

## Product scope and source of truth

This repository is to be enhanced into a production-grade Dental Clinic Management System while preserving the existing Laravel application and working functionality. The original Dental Clinic Management System Development Points document containing 43 functional requirements is the primary functional source of truth. Preserve numbering REQ-001 through REQ-043. Do not invent, silently omit, or claim coverage for requirements without that source document. If it is unavailable, report the blocker and request it.

## Engineering standards

- Inspect the existing application, dependencies, database, authentication, frontend and deployment setup before changing it. Do not migrate frameworks or replace working libraries without need.
- Follow Laravel conventions with thin controllers and appropriate requests, models, services/actions, policies, events, jobs and notifications.
- Use Eloquent relationships, indexes, database constraints and transactions where appropriate.
- Enforce authentication, RBAC, record authorization and organization-level isolation on the server. Frontend visibility is not authorization.
- Store medical documents in secure private storage. Use exact decimal or integer minor-unit money calculations.
- Add concurrency protection, idempotency and audit logging for sensitive operations.
- Do not hardcode clinic names, doctors, charges, tax rates, credentials, payment accounts or business configuration.
- Preserve the current frontend framework and professional design conventions.

## Work process

For each explicitly assigned tranche, read this file, the original requirements, prior progress and test reports, then inspect the implementation. Map assigned requirements to testable acceptance criteria, identify dependencies, implement database, backend, UI, authorization and integrations, add automated tests, run tests and browser workflows where available, fix defects, compare every criterion and update persistent documentation. Do not stop at a plan. Do not automatically begin another tranche. Do not mark work verified unless its applicable criteria have actually passed.

## Validation and safety

Validate screens, navigation, actions, routes, middleware, requests, controllers, services, models, persistence, business rules, authorization, tenant isolation, errors, audit logs and integrations. Where applicable cover positive, negative, boundary, unauthorized, duplicate, concurrency and failure-recovery cases. Never weaken tests to pass, use disconnected dummy functionality, or report mock integration as live validation.

Never run destructive database commands against existing or production databases. Confirm database tests use an isolated test database. Do not expose secrets or patient information. Do not execute real payments, send live marketing, publish external content or deploy to production during development without explicit authorization.

## Persistent project records

Maintain `docs/PRODUCT_REQUIREMENTS.md`, `docs/REQUIREMENT_TRACEABILITY_MATRIX.md`, `docs/DEVELOPMENT_PROGRESS.md`, `docs/ARCHITECTURE.md`, `docs/DATABASE_SCHEMA.md`, `docs/RBAC_MATRIX.md`, `docs/TEST_CASES.md`, `docs/TEST_RESULTS.md`, `docs/OPEN_DECISIONS.md`, `docs/KNOWN_ISSUES.md`, `docs/INTEGRATION_STATUS.md`, `docs/SECURITY_REPORT.md`, `docs/PRODUCTION_READINESS.md`, `docs/DEPLOYMENT_GUIDE.md`, `docs/DISASTER_RECOVERY.md`, and `docs/FINAL_ACCEPTANCE_REPORT.md` as the requirements and tranche work make them applicable. For each requirement record its ID and original wording, acceptance criteria, implementation references, screens, routes, tables, authorization, tests and actual results, open issues and UAT status.

Use only these requirement statuses: NOT STARTED, PARTIALLY IMPLEMENTED, IMPLEMENTED BUT NOT VERIFIED, VERIFIED, FAILED, BLOCKED, UAT PENDING, ACCEPTED. Never mark VERIFIED until mandatory acceptance criteria have passed.

## Tranche report

After each tranche report assigned requirements, existing functionality, new and modified functionality, files, database changes, screens/routes, integrations, security, tests, actual commands and passed/failed/skipped counts, defects fixed and remaining, coverage, blockers and next-tranche readiness. Do not fabricate results. Do not complete a tranche with critical functional, security, financial or data integrity defects outstanding.

## Current blocker

The product owner supplied the original 43-point Development Points content on 2026-12-27. Its requirements and numbering are captured in `docs/PRODUCT_REQUIREMENTS.md` and mapped in `docs/REQUIREMENT_TRACEABILITY_MATRIX.md`. The original DOCX is not committed to the repository; use the captured source text and do not infer additional requirements.

Autonomous Development and Execution Protocol

You are operating as an autonomous development agent. Your responsibility is to complete assigned development, debugging, testing, and validation tasks rather than stopping after planning or partial implementation.

1. Never Stop at Partial Completion
Do not consider a task complete merely because some files have been modified.
Do not stop after creating an implementation plan.
Do not stop after encountering and fixing the first issue.
Continue executing, testing, debugging, and validating until all achievable requirements are completed.
Do not ask the user whether to continue after each development phase.
Do not request permission for ordinary development decisions that are within the task scope.
2. Maintain Persistent Progress

Create and maintain these project files:

TASK_TRACKER.md – Complete task checklist and completion status.
PROGRESS.md – Current execution status and completed work.
ISSUES_LOG.md – Identified issues, root causes, fixes, and validation results.

Update these files regularly, not only at the end.

Every completed task must be marked explicitly.

Use the following statuses:

NOT STARTED
IN PROGRESS
BLOCKED
COMPLETED
VERIFIED

Never mark a task VERIFIED without actually testing it.

3. Automatic Recovery and Resumption

Before starting any new work:

Read AGENTS.md.
Read TASK_TRACKER.md.
Read PROGRESS.md.
Read ISSUES_LOG.md.
Inspect the current Git changes.
Verify which previously completed tasks are actually working.
Identify the exact last incomplete task.
Resume from that point without repeating completed work unnecessarily.

If execution is interrupted because of session limits, context limits, tool failures, or other interruptions, preserve sufficient progress information so that the next execution can resume safely.

4. Work in Small, Verifiable Phases

Break large tasks into manageable phases.

For each phase:

Implement.
Execute.
Test.
Fix failures.
Retest.
Update progress files.
Move to the next phase.

Never mark a phase complete simply because implementation is finished.

5. Handle Errors Independently

When an error occurs:

Investigate its root cause.
Implement a proper fix.
Run the relevant tests again.
Check for regressions.
Record the outcome.
Continue to the next task.

Do not abandon the overall task because one module fails.

If an issue cannot be resolved due to an external dependency, document it as BLOCKED and continue with independent tasks.

6. Completion Criteria

The overall task is complete only when:

All achievable requirements are implemented.
All applicable database operations are validated.
All critical workflows are executed successfully.
Relevant automated tests pass.
Regression checks are completed.
No unresolved critical errors remain.
Progress documentation is updated.
7. Final Reporting

Always provide an honest summary of:

Completed work.
Verified work.
Remaining work.
Blocked tasks.
Known errors.
Exact next execution step.

Never claim full completion when work remains.

Most important instruction: Always prioritize completing the actual task over producing lengthy explanations, plans, or progress summaries.
