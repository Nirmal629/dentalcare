# Baseline Test Report â€” Tranche 01

Date: 2026-12-25 (Asia/Calcutta)

Current results are recorded first. Older sections are checkpoint history; the former direct Razorpay sandbox checkout/reconciliation behavior was removed on 2026-12-27 and is not current.

## REQ-027 editorial workflow — 2026-12-30

- `php artisan test --filter=EditorialArticleTest`: 2 passed / 47 assertions / 0 failures.
- Final `php artisan test --filter='EditorialArticleTest|ContentPageTest'`: 8 passed / 158 assertions / 0 failures after article-specific SEO metadata and cross-tenant denial were covered.
- Full `php artisan test`: 172 passed / 1,547 assertions / 0 failures.
- Full-suite run preceded the final metadata-only controller and cross-tenant test additions; the focused regression rerun is 8/158. `php artisan view:cache`: passed. `vendor/bin/pint --test` on changed PHP files: passed. `git diff --check`: passed.
- Isolated integrated-browser UAT against a fresh synthetic SQLite database: Doctor created/submitted a private draft; a separate Super Admin approved and explicitly published; public blog listing and detail showed only the published article; Front Desk direct request returned 403 and Editorial was absent from its menu; clinician-reviewed category/search worked; 390px layout width was 375px (no horizontal overflow).
- Migration `2026_12_29_000003_create_editorial_article_workflow` applied to configured local MariaDB after `migrate:status` showed it as the sole pending migration. It creates the article table and role grants. No articles or external services were written there.
- No clinical articles, payments, messages, external publishing, production deploy, or live credentials were used. Human clinic-content approval and owner acceptance are not claimed.

## Counter payment simulation — 2026-12-29

- `php artisan test tests\Feature\PatientDirectoryTest.php --filter=counter_simulation`: **4 passed / 43 assertions**. Covers permissions, clinic scope, idempotent replay, no real ledger entry, disabled and production guards, paid/live-checkout conflict, a cash payment after simulation and write-failure rollback/retry. Production environment guard was exercised directly in the controller; it was not a complete production HTTP deployment test.
- `php artisan test`: **169 passed / 1,492 assertions / 0 failed**, using isolated in-memory SQLite. `php artisan view:cache`, new-file Pint and `git diff --check` passed. The first production HTTP test attempt failed due to test session/CSRF behavior after changing environments; it was replaced with a direct production-mode controller check, then rerun successfully.
- Synthetic browser UAT on a separate SQLite database: signed in as Front Desk, opened Payments and the charged visit, simulated success twice, and saw the same synthetic reference, unpaid visit and zero cash receipts/totals. Database counts were one simulation, one execution and zero visit payments. Test server was stopped and its named fixture/database removed.
- Additive `2026_12_29_000001_create_counter_payment_simulations` migration applied to confirmed local MariaDB `dental`; appointment count remained one and the new table contained zero rows. No real payment, QR, provider request or settlement was performed. SQLite replay is not proof of concurrent InnoDB correctness; full REQ-010 acceptance and owner UAT remain open.

## Payment closing and refund races — 2026-12-29

- Initialized a new session-owned MariaDB 10.4.32 datadir, bound only to `127.0.0.1:33393`, created a separate `payment_day_synthetic` schema, and migrated/seeded synthetic demo fixtures. Database identity was checked inside each concurrency worker; configured application database was not used for races.
- Close-first vs cash: isolated worker held the clinic `FOR UPDATE`; close completed; waiting cash post was rejected with `payment_day`; stored closing was zero and no visit payment existed. Cash-first vs close on a separate clinic: receipt completed, then close; closing recorded exactly INR 100.00. Refund-first vs close: close recorded INR 125.00 refund and `combined_paise=-12500`; close-first vs refund: refund was rejected and invoice stayed paid/unrefunded.
- Found unsigned `payment_day_closings.combined_paise` could not represent a refund-only or net-negative day. Added additive migration `2026_12_29_000002_allow_negative_payment_day_net.php` to change only the net field to signed BIGINT; down migration refuses to lose negative balances. On isolated SQLite, refund-only close, negative displayed value and safe down-migration refusal pass. On isolated MariaDB, migration ran and `SHOW COLUMNS` returned `bigint(20)`.
- `php artisan test tests\Feature\ProductCatalogueTest.php tests\Feature\PatientDirectoryTest.php`: **23 passed / 306 assertions**. The first run of the refund-only test caught a redundant global-class import warning; removed and reran. New/related Pint and `git diff --check` pass. Read-only preflight on configured local `dental` found zero payment-day closing rows; additive signed-net migration was applied and verified as Ran, with zero closing rows still. No destructive operation or live payment was performed.

## Consultation continuation and local migration — 2026-12-29

- `C:\xampp\php\php.exe artisan test`: **165 passed / 1,448 assertions / 0 failed** with isolated SQLite `:memory:`. Booking/consultation suites: **39 passed / 272 assertions**. The previously failing payment-export fixtures now freeze an instant crossing UTC/local midnight and assert Asia/Kolkata's date and time.
- Consultation form handles blank and incomplete optional rows, accepts a visit with no follow-up, and persists treatments. An induced outbox insert failure rolls back the consultation and appointment, displays retry guidance, and succeeds once on retry. Current doctor clinic scope is enforced for view/print/write. Synthetic browser UAT exercised doctor queue, two treatment rows, prescription, reopen and print, and other-doctor 404. One simulated email outcome was stored; a second dispatch found zero queued messages and no actual email was sent.
- `npm.cmd run build`, `artisan view:cache` and `git diff --check` passed. The initial focused run failed two tests due to absent optional follow-up consent being treated as required; this was fixed and rerun. Browser's first attempt encountered the existing modal container, then successfully opened it. Test server and synthetic data were removed.
- Applied only the additive booking snapshot migration to the verified local MariaDB database; before/after appointment count was one, both columns exist and migration is recorded. No actual clinic schedule or medical data was modified.
- Reverse membership/writer races, broader REQ-004–009 acceptance, production readiness and live email remain open. Synthetic UAT is not clinic-owner acceptance.

## Configurable booking policy — 2026-12-29

- Isolated SQLite: `C:\xampp\php\php.exe artisan test tests\Feature\AppointmentRequestTest.php tests\Feature\AppointmentReminderTest.php` **34 passed / 240 assertions**. Includes clinic-local date boundaries for doctor and patient follow-ups, policy snapshots and DST. Initial run had one test assertion mismatch on SQLite date storage, corrected before this rerun.
- Full `C:\xampp\php\php.exe artisan test`: **160 passed, 2 failed / 1,401 assertions**. The accountant and product payment-export tests found no receipts in their CSV at the known UTC/Asia-Kolkata date boundary; root cause remains to be confirmed. Blade compilation and `git diff --check` passed. Pint reported formatting issues in both test files; it passed for `BookingSlots.php`.
- Isolated MariaDB/InnoDB: two signed follow-ups competing for one slot yielded one reschedule with three lock waits; actual administrator membership deactivation before a waiting Front Desk cancellation returned 404 and left the appointment pending. Reverse order and other mutation combinations remain untested.
- Synthetic browser UAT: authorized policy save and timezone-change rejection with active appointments; patient conflict, retained input, successful reschedule and old-link denial; Front Desk confirmation and clinic-settings 403. Test processes and fixtures removed. No configured database or live provider was used. Migration remains unapplied to configured database.

## Per-doctor booking continuation — 2026-12-28

- `C:\xampp\php\php.exe artisan test tests\Feature\AppointmentRequestTest.php tests\Feature\AppointmentReminderTest.php`: **30 passed / 192 assertions / 0 failed**, SQLite `:memory:`. Covers different doctors at one time, overlap across clinic timezones, legacy unassigned holds, rejected follow-up conflicts with rollback, rescheduling and existing authorization checks.
- `C:\xampp\php\php.exe artisan test`: **158 passed / 1,372 assertions / 0 failed**, SQLite `:memory:`, after role/membership authorization rechecks were added. An injected in-transaction role change was denied; this does not simulate real concurrency. `npm.cmd run build`, `artisan view:cache`, `vendor\bin\pint --test app\Services\BookingSlots.php` after formatting, and `git diff --check` passed. An intermediate focused run had 1 fixture-count failure after a cancelled conflict fixture was added; the assertion was corrected to count follow-ups for the parent and the rerun passed.
- Isolated SQLite browser UAT: two synthetic doctors offered the same slot; each public request was saved; Front Desk could not reassign the first request to the occupied second doctor, but confirmed both with their original doctors. Early check-in and early no-show displayed errors; confirmed cancellation succeeded. Front Desk clinic settings returned 403. Signed out, stopped the isolated server and removed only the named synthetic SQLite database and setup script.
- Isolated MariaDB 10.4/InnoDB on port 33419: a third connection held the organization row while two independent app workers submitted the same doctor's slot. Three InnoDB lock waits were observed and exactly one request persisted. A separate synthetic SQL transaction locked the organization, deactivated the doctor, and committed before a waiting public booking: one lock wait was observed and no request persisted. The latter tests the lock protocol, not the actual membership-controller endpoint. An initial shorter synchronization run was inconclusive (zero observed waits); the longer-window run passed. Ports/processes were stopped and only the named isolated datadir and scripts removed.
- **Not verified:** actual membership-controller/staff-role/scope and reverse-order races, follow-up races, full follow-up browser UAT, real schedules and clinic-owner acceptance. Prior InnoDB evidence below predates per-doctor conversion. No third-party delivery or configured database was used.

## Booking and check-in — 2026-12-28

- `C:\xampp\php\php.exe artisan test tests\Feature\AppointmentRequestTest.php tests\Feature\PatientDirectoryTest.php`: **30 passed / 251 assertions**. After the tenant-doctor and date-normalization fixes, `artisan test tests\Feature\AppointmentRequestTest.php tests\Feature\AppointmentReminderTest.php`: **27 passed / 158 assertions**. PHPUnit uses forced SQLite `:memory:`.
- `C:\xampp\php\php.exe artisan test`: **154 passed / 1,335 assertions / 0 failures** after the final fixes. `npm.cmd run build`, PHP syntax checks, `vendor\bin\pint --test app\Services\BookingSlots.php`, and `git diff --check` passed.
- Independent MariaDB 10.4 datadir, port 33387, verified datadir/port/database identity before setup. Two separate local PHP workers sent CSRF-valid simultaneous requests after a third connection held the clinic row: at least two InnoDB lock waits were observed; **one of two public bookings persisted**, and **one of two same-doctor/time confirmations succeeded** while the other remained pending. These races preceded the final tenant-doctor/date-normalization fixes and were not repeated afterward; they are targeted evidence, not proof for every writer or membership change. Initial harness attempts failed on missing Python, missing CSRF, a string-time assertion and Windows line endings; corrected Node harness passed.
- Browser: synthetic Super Admin created a doctor schedule; public patient submitted an available request; synthetic Front Desk confirmed and checked in; assigned Doctor saw the waiting patient. Front Desk direct clinic-settings request returned 403. An isolated test-only database trigger caused notification storage to fail: the UI displayed retry guidance and the appointment stayed confirmed; after removing the trigger, retry checked in successfully. Two synthetic check-ins resulted in two notifications and two audit rows. Form validation restored the selected time; a browser-intercepted 503 showed a slot-loading failure and subsequent date selection recovered.
- Synthetic data only. No configured database or external provider was used. Browser signed out, test servers and MariaDB stopped, and only the named session test directory was removed. Full rule, cross-role, membership-change race and clinic-owner acceptance remain open.

## 403 and access-control UX — 2026-12-27

- `php artisan test --filter='AuthenticationAndTenantRoutesTest|TenantAccessTest|IntegrationManagementTest'` — **43 passed / 332 assertions / 0 failures**. Tests use in-memory SQLite; server-side forbidden and tenant checks remain enforced, including JSON 403.
- Browser UAT on an isolated seeded SQLite database: synthetic Front Desk was denied Users & Roles with an explanatory 403 and could return to its dashboard; Super Admin opened Users & Roles with authorized controls; custom access reader received read-only Users & Roles with no audit/integration links or mutation buttons. At 390px the 403 page had no horizontal overflow, and account security and sign-out were visible and functional. Session signed out, test server stopped and exact synthetic database removed.
- `npm.cmd run build`, `php artisan view:cache`, changed-test Pint and `git diff --check` passed. Full suite not rerun after these changes. User identified the screenshot's role as Front Desk but did not know its navigation path; default/repaired Front Desk grants do not permit Users & Roles.

## Payment closing and sampled role UAT — 2026-12-27

- `php artisan test --filter='ProductCatalogueTest|AuthenticationAndTenantRoutesTest|PatientDirectoryTest'` — **47 passed / 485 assertions / 0 failures** with in-memory SQLite. Covers new posting rejection, no financial/stock mutation, existing-payment/sale replay, duplicate/future closes, timezone boundary and next-day recovery; browser-form and JSON validation; navigation state and day-close permission.
- Full `php artisan test` after the feedback changes: **147 passed / 1,258 assertions / 0 failures**. `php artisan view:cache`, selected changed-file Pint, PHP syntax checks and `git diff --check` passed.
- Isolated synthetic browser UAT sampled allowed and forbidden routes for all seven roles; it does not cover every role action or tenant boundary. Doctor Overview/alias and Waiting active states, and accountant/Front Desk day-close visibility, were checked.
- Front Desk closed a synthetic zero-total day, then attempted a cash receipt and product sale. Both returned to their screens showing the error; read-only SQLite checks found 0 receipts, 0 invoices, 0 stock movements, stock 10, and one zero-total closing. Refund denial and its rendered error were tested automatically, not in the browser. The browser was signed out, port 8205 stopped, and only the named synthetic SQLite database was removed.
- MySQL simultaneous close/post races, historical timezone reconciliation, exhaustive RBAC UAT and clinic-owner acceptance remain unverified. No configured database or live provider was used.

## CMS save 404 repair — 2026-12-27

- Read-only inspection of the configured local database found the `demo-endocare` Super Admin still had `clinic_id = 1`, despite the existing seeder repair that makes this role organization-wide. Ran `php artisan db:seed --class=DatabaseSeeder` in `APP_ENV=local`; a follow-up read confirmed `clinic_id = null`.
- Recreated the stale assignment in isolated SQLite, ran the repair, and authenticated through the browser. Homepage, Pages & services, Website text, Menus & footer, Clinic details, Logo & colors, Sections shown and Other content all returned HTTP 302 to the expected `?section=` URL, displayed success feedback and persisted CMS rows at organization scope. The Images tab was opened but no file upload was performed in this run.
- Browser validation found the custom-content `pattern` attribute was invalid under modern HTML regex semantics. Escaped the literal hyphen; a valid synthetic key now passes browser constraint validation.
- `php artisan test --filter="AuthenticationAndTenantRoutesTest|CmsContentTest"` — **34 passed / 225 assertions / 0 failures**. No migration, live clinic/patient content, or third-party service was touched.

## REQ-029/030 approved video publishing — 2026-12-27

- `php artisan test --filter=SocialPublishingTest` — **4 passed / 62 assertions / 0 failures**.
- Full `php artisan test` — **121 passed / 1,015 assertions / 0 failures** using the in-memory SQLite database.
- `vendor/bin/pint --test` on changed PHP files, `php artisan view:cache`, `npm.cmd run build`, `php artisan route:list --name=organization.publishing`, and `git diff --check` passed.
- Authenticated browser UAT on a temporary isolated SQLite database: synthetic creator logged in, opened Publishing from the menu, uploaded a synthetic MP4, reviewed the private draft, submitted it for approval, and was shown that another authorized reviewer was required. A separate synthetic reviewer approved and published it. YouTube and Instagram showed “Simulated”; website showed “Published.” The public blog listing/detail rendered the reel and the video URL returned HTTP 200 with `video/mp4`. The synthetic asset only had an MP4 container signature, not encoded frames, so actual media playback was not verified.
- UAT database inspection confirmed one `published_simulated` post, exactly three target rows (YouTube/Instagram simulated, website published), two simulated provider executions with `external_request_made=false`, and social workflow audit entries. The creator/reviewer session was signed out; the local server was stopped; only the exact synthetic SQLite and media files were removed. Configured MySQL was not used, and no external post/API call occurred.
- A first targeted run failed only because the framework reordered `Cache-Control` directives; the assertion was corrected to the emitted equivalent `no-store, private`, and the complete focused suite then passed.
- Requirement status remains PARTIALLY IMPLEMENTED for REQ-029/030: YouTube/Instagram live adapters, channel credentials and provider delivery receipts are not implemented; actual encoded-video playback and provider-specific duration/codec policy need acceptance; migration 000006 was not applied to configured MySQL.

## Patient product-order simulation — 2026-12-27

- `php artisan test --filter=PatientCartTest` — **5 passed / 60 assertions**. Covers checkout reservation, central payment mode, local ordering with external commerce Disabled, retry behavior, simulated refund, stock restoration and duplicate-action rejection.
- Full `php artisan test` — **117 passed / 953 assertions / 0 failures** using the in-memory SQLite database forced by `phpunit.xml`.
- Changed PHP files passed `vendor/bin/pint --test`; `git diff --check` passed.
- Authenticated browser UAT used a temporary isolated SQLite database and synthetic patient: login, Products, Cart, order review/reservation, simulated payment, simulated refund and Orders history all worked. Patient access to Integration Settings returned 403. Database inspection confirmed all five integration executions were marked simulated, `paid_at`/`refunded_at` were null and `visit_payments` count was zero.
- Signed out, stopped the local test server and removed the temporary SQLite database. Configured MySQL was not used or modified; no real payment, refund, e-commerce sync or external request occurred.

## Centralized messaging simulation — 2026-12-27

- `php artisan test --filter="MessageManagementTest|SandboxCampaignTest|AppointmentReminderTest|ConsultationSummaryDeliveryTest"` — **12 passed, 60 assertions, 0 failures**.
- Cases cover clinic-scoped recipient listing/queueing, simulated campaign success, transient retry, disabled campaign mode, simulated and disabled consultation summaries/reminders, and zero mail sends.
- Authenticated browser UAT used a synthetic Front Desk account and synthetic patient in a new isolated SQLite database. The Messages menu showed only the member's clinic recipient, the queue action stored one row, and `messages:simulate` changed it to Simulated. Database inspection found one `campaign_message_delivery` execution and `sent_at = null`. No external message was sent.
- Full `php artisan test` after the messaging changes — **114 passed, 914 assertions, 0 failures**. Changed PHP `php -l`, `php artisan view:cache` and `git diff --check` passed. The synthetic login was invalidated and the isolated server was stopped.
- The temporary isolated UAT database was outside the application database and was removed after testing. Live email/SMS/WhatsApp delivery and production configuration were not tested.

## Patient payment simulation and gateway fail-closed — 2026-12-27

- `php artisan test --filter="PatientDirectoryTest|IntegrationManagementTest"` — **22 passed, 202 assertions**.
- Full `php artisan test` — **109 passed, 893 assertions, 0 failures**.
- Changed PHP `php -l` checks, `php artisan view:cache`, `php artisan route:list --name=patient.checkout` and `git diff --check` passed.
- Browser UAT on isolated SQLite: synthetic patient login opened a visit checkout, selected pending/failure/success, saw a persistent due balance, and received 403 at staff Payments. No external request or real payment occurred.
- Automated checks confirmed simulations do not create `visit_payments`, do not block cash collection, remain idempotent on replay, and are excluded from actual collection totals. Legacy real gateway reconciliation/webhook paths returned 503 without an outbound request.
- UAT configuration was returned to Disabled, synthetic credentials were cleared, temporary patient login was invalidated, and the isolated server on port 8199 was stopped. Migration 000004 was applied only to the isolated SQLite database, not configured MySQL.

## Central integration configuration and simulation — 2026-12-27

- `php artisan test --filter=IntegrationManagementTest` with in-memory SQLite — **10 passed, 63 assertions**.
- Full `php artisan test` with in-memory SQLite — **108 passed, 868 assertions, 0 failures**.
- `php artisan view:cache`, `php artisan route:list --name=organization.integrations`, changed PHP `php -l` checks and `git diff --check` passed.
- Browser UAT on the isolated SQLite database verified Super Admin access/navigation, masked configuration save, a synthetic Razorpay connection retry, and clearing credentials/disabling the configuration afterward. Simulation explicitly reported no external request or business transaction.
- No live provider adapter, outbound provider call, payment, message, publication or settlement was tested. Central configuration is not yet wired to existing business workflows.

## Authenticated browser UAT and regression fixes — 2026-12-27

- `php artisan test` with `APP_ENV=testing`, SQLite `:memory:`, and empty `DB_URL` — **98 passed, 805 assertions, 0 failures**.
- `php artisan test --filter=AuthenticationAndTenantRoutesTest` with in-memory SQLite — **20 passed, 147 assertions**.
- `php artisan test --filter=SeoPipelineTest` with in-memory SQLite — **1 passed, 11 assertions**.
- Changed PHP files passed `php -l`.
- Browser UAT used only an isolated synthetic SQLite database and synthetic demo accounts. Lead enquiry, assignment, call outcome/clinic choice, patient portal screens, CMS homepage save/restore, CMS media upload/metadata/delete, SEO keyword/signal review, patient-forbidden staff access, and 390px contact layout were exercised. The temporary synthetic media item was deleted; no cash payment, product order, live messaging or external ranking provider was called.
- Cash/product invoice screens were inspected, but a transaction was not posted because the form confirms cash receipt and no authorized business charge was supplied. Product-order workflow remains unverified.
- Final `git diff --check` passed after removing the extra trailing blank line in `PRODUCT_REQUIREMENTS.md`.

## Form-based website CMS — 2026-12-27

- `php artisan test --filter=CmsContentTest` — 13 passed, 75 assertions; includes form saves/revisions, repeater normalization, tenant-scoped media, image import, reference-protected deletion, and no-logo fallback behavior.
- `php artisan test --filter=ExampleTest` — 3 passed, 20 assertions.
- `php artisan view:cache` — passed.
- `npm run build` — passed; Vite 6.4.6 transformed 62 modules.
- `php artisan cms:backfill-static endocare` and `php artisan cms:backfill-static demo-endocare` — passed in the local environment. Read-only checks found 43 organization-scoped media records per tenant, a CMS-managed logo for both, and zero remaining bundled image references in their homepage/page datasets.
- `php artisan storage:link` — passed. Browser checks confirmed all 27 unique public homepage image sources decoded successfully from CMS storage.
- Full `php artisan test` — 88 passed, 741 assertions, 2 failed. Failures are existing payment export date fixtures in `PatientDirectoryTest` and `ProductCatalogueTest`: fixtures use UTC `today()` while the export range uses Asia/Kolkata. No payment code was changed.
- CMS page browser UAT remains pending: opening the protected CMS URL redirected to staff sign-in; no authenticated editor session was available.

## Database-backed public website CMS — 2026-12-26

- `php artisan test` — 85 passed, 723 assertions, 0 failures.
- CMS targeted tests — 8 passed, 38 assertions.
- `php artisan view:cache` — passed.
- `php artisan cms:backfill-static` — inserted missing snapshots and legacy content for `endocare` and `demo-endocare`, preserving pre-existing content.
- Browser smoke test at `http://127.0.0.1:8000/` confirmed homepage title, navigation, logo, footer logo and favicon paths after mapping the host to `endocare`.
- Authenticated CMS editing/media browser workflows were not executed. No production host was mapped or deployed. Vite assets were not rebuilt because CSS/JavaScript dependencies were unchanged.

## Database isolation

`phpunit.xml` forces `APP_ENV=testing`, `DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`, array cache/session, and sync queue. The automated test suite runs against isolated in-memory SQLite. The additive CMS backfill was separately run against the explicitly local application environment; no destructive database commands were run.

## Results

- Passed: 7 tests, 103 assertions.
- Failed: 0.
- Skipped: 0 reported.
- Feature coverage includes public page rendering, unknown service/location 404s, homepage service/booking links, gallery/blog/contact features and homepage metadata/config rendering.
- These tests do not establish clinical, scheduling, billing, security, authorization, tenancy or persistence behavior because those modules do not exist.

## Other baseline commands

- `php -v`: passed, PHP 8.2.12.
- `php artisan --version`: passed, Laravel 12.78.0.
- `php artisan about`: passed.
- `composer validate`: passed.
- `composer audit`: blocked by inability to access Packagist; vulnerability results unknown.
- `php artisan route:list`: passed, 12 routes.
- `php artisan migrate:status`: passed, 3 migrations applied against configured MySQL.
- `npm run build`: failed at Node startup due to sandbox access to the user home path.
- `node node_modules/vite/bin/vite.js build`: passed, Vite 6.4.6.

Browser workflows were not run. Existing UI behavior is not marked verified beyond the automated route/rendering assertions.

## SaaS foundation â€” 2026-12-25

- `$env:DB_CONNECTION='sqlite'; $env:DB_DATABASE=':memory:'; php artisan test` â€” 9 passed, 109 assertions. Added tests cover two synthetic organizations and cross-clinic membership rejection.
- `php artisan migrate --force` â€” additive tenancy/access migration applied to configured local MySQL.
- `php artisan migrate:status` â€” four migrations applied.
- Authentication, MFA, throttling, revocation, protected routes, admin UI, business record isolation, exports and private-file authorization remain unimplemented and untested.

## Appointment request and check-in workflow â€” 2026-12-25

- Local MySQL `php artisan migrate:status`: all six project migrations show `Ran`.
- Isolated SQLite test command: `$env:DB_CONNECTION='sqlite'; $env:DB_DATABASE=':memory:'; php artisan test` (rerun after the latest clinic-assignment regression test is pending).
- Scenarios cover request persistence and consent, request validation, cross-tenant clinic mismatch, immutable one-way confirmation, doctor assignment, check-in notification and audit, clinic-scoped list/update, and wrong-clinic doctor assignment.
- UI browser workflows are not verified.

Validation update â€” 2026-12-25: after adding the wrong-clinic doctor assignment regression, isolated SQLite suite passed: 25 tests, 175 assertions, 0 failed, 0 skipped. `node node_modules/vite/bin/vite.js build` passed (Vite 6.4.6). MySQL migration status has all six project migrations applied. Browser workflows were not run.

## Doctor consultation slice â€” 2026-12-25

- Isolated SQLite suite: 26 passed, 183 assertions, 0 failed, 0 skipped.
- Includes assigned doctor opening and saving a check-in consultation, appointment completion, unique consultation record, and audit event.
- `php artisan migrate --force`: migrations 000007 and 000008 applied to configured local MySQL.
- `php artisan migrate:status`: all 12 migration entries show `Ran`.
- `php artisan route:list --path=doctor`: 4 doctor routes listed, including consultation read/write.
- `node node_modules/vite/bin/vite.js build`: passed.
- Browser workflow not run.

Latest run supersedes the earlier consultation test count: isolated SQLite suite passed 26 tests / 186 assertions, 0 failures, 0 skipped. It includes a denial check proving another doctor in the same clinic cannot view or overwrite the assigned doctor's consultation.

## Follow-up request slice â€” 2026-12-25

- Isolated SQLite suite: 26 passed, 204 assertions, 0 failed, 0 skipped.
- Covered rejection without recorded patient agreement, creation with date/time, same patient/clinic/doctor and pending state, audit event, doctor and Front Desk visibility, idempotent update without a duplicate, and prior cross-doctor access denial.
- Migration 000009 applied to configured MySQL; all 13 migration entries show `Ran`.
- `node node_modules/vite/bin/vite.js build`: passed.
- Browser workflow not run. Follow-up availability conflicts and patient messaging are not covered because they are not implemented.

Follow-up test extension: the suite also confirms an already confirmed follow-up remains unchanged when the doctor later edits the clinical note, and repeated pending follow-up saves do not create duplicate requests. Latest total remains 26 tests / 204 assertions.

Dashboard design pass â€” 2026-12-25: isolated SQLite suite passed 28 tests / 226 assertions, 0 failed, 0 skipped. It verifies every organization admin screen renders through the shared dashboard shell and Super Admin check-in remains permission protected. Vite build passed with dashboard layout and responsive UI styles. php artisan route:list --path=workspace listed 12 routes. Browser screenshot validation was not performed.

Final dashboard validation: the follow-up test addition and active overview-link assertion completed; 28 passed, 231 assertions, 0 failed, 0 skipped. 
ode node_modules/vite/bin/vite.js build passed with the new shared dashboard styles. The local homepage returned HTTP 200 on its existing port.

Role-specific panel validation: 29 tests passed and 255 assertions. The suite renders all six staff/patient dashboard routes plus the Super Admin route under isolated SQLite. Vite build passed after the role panel and responsive component changes. No browser screenshot validation was available in this run.

Follow-up reminders/self-service validation (2026-12-25): `DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:` with `php artisan test` â€” 35 passed, 286 assertions, 0 failed, 0 skipped. Coverage includes five-day eligibility, repeated dispatch idempotency, queued delivery and minimal email content, suppression after appointment changes, signed link expiry, cross-organization denial, cancellation/reschedule audit, one-time actions and re-confirmation state. `php artisan migrate --force` applied 000010 and 000011 to configured local MySQL; `migrate:status` reports all 15 entries Ran. Follow-up route list and schedule list passed. `node node_modules/vite/bin/vite.js build` passed. No real email was sent. Browser workflow remains unverified.

Patient directory validation: isolated feature suite `vendor/bin/phpunit --filter PatientDirectoryTest` â€” 6 passed, 26 assertions, 0 failed. Coverage includes profile creation from appointment confirmation, explicit linking to an existing profile, tenant isolation, clinic isolation, role permission denial, profile create/update audit and doctor-specific prior consultation history. Full suite and MySQL migration validation pending.

REQ-018 full-suite validation: isolated SQLite `vendor/bin/phpunit --testdox` â€” 41 tests passed, 314 assertions, 0 failures. `php artisan migrate --force` applied migration 000012 to configured local MySQL; all 16 migration entries show `Ran`. Added patient directory routes listed successfully and Vite production build passed. Browser workflow remains unverified; existing records are not backfilled and no live patient data was used in tests.

Lead workflow validation: isolated SQLite PHPUnit suite â€” 46 passed, 355 assertions, 0 failed. `php artisan migrate --force` applied migration 000013 to local MySQL; all 17 migration entries report `Ran`. `php artisan route:list --path=leads -v` shows public throttled submit and permission-gated tenant routes. Vite build and existing local home HTTP check are pending final run. No browser workflow or external message delivery was performed.

Final lead slice validation update: isolated SQLite `vendor/bin/phpunit --testdox` â€” 47 passed, 363 assertions, 0 failed/skipped. Vite production build passed. `http://127.0.0.1:8193/contact/` returned HTTP 200; the online form is intentionally unavailable in this local database because it has no active clinic configured. Migration 000013 is applied locally and all 17 migration entries show `Ran`. No external message was sent.


### REQ-033 through REQ-035 ? clinic caller preferences

Super Admins with leads.view and leads.manage can update their permitted clinics from Leads > Automatic caller assignment via PUT /workspace/{organization}/leads/routing/{clinic}. Organization.settings.lead_routing stores ordered caller IDs by clinic. No migration required. New enquiries use the first eligible caller or the shared queue. Eligibility depends on active membership, clinic, role and both permissions. This resolves the caller settings portion of OD-007. Website domain administration remains open.

LeadPipelineTest covers fallback after clinic reassignment, notification exclusion, unauthorized settings changes and invalid clinic selection. SQLite in memory, vendor/bin/phpunit --stop-on-failure, 48 passed, 379 assertions, zero failed or skipped. Browser UAT and concurrent MySQL requests remain unverified.
### Website analytics (REQ-028, 037, 038, 039)

Migration 000014 adds website_events with unique tenant/event IDs. POST /website/events requires consent, CSRF and a signed page URL. The shared footer opts in to link clicks and views. Reach estimates distinct monthly session hashes. Organization-wide Super Admins see /superadmin reports and can PUT /superadmin/analytics to audit changes to the 20% default threshold and time zone for future events. Unmapped hosts only fall back for one unconfigured tenant.

LeadPipelineTest covers duplicate submissions, invalid signature, consent, role denial, tenant totals and threshold changes. SQLite in-memory vendor/bin/phpunit passed 49 tests and 397 assertions with no failures or skips. Vite production build passed and MySQL migration applied. Browser UAT, retention policy and production traffic quality remain open.
### Session and release hardening

Laravel auth.session validates protected sessions after password changes. Workspace roles are checked against the requested organization. Password reset requests return a uniform message. PHPUnit forces SQLite memory and TestCase checks configuration before database refresh. AuthenticationAndTenantRoutesTest covers stale logins, expired tokens and generic reset responses. DeploymentCheckTest covers unsafe settings and secret redaction.

vendor/bin/phpunit passed 52 tests and 414 assertions with zero failures or skips. composer audit --locked --format=summary and npm.cmd audit --audit-level=high reported zero advisories. php artisan deployment:check correctly returned 1 on local XAMPP with seven configuration failures covering environment, debug, HTTPS, cookie security, session encryption, MySQL password and mail transport. No production deployment or live provider validation. Production remains blocked pending the release checklist and outstanding product requirements.
### Staff MFA

Migration 000015 adds users.mfa_secret (encrypted), mfa_step and mfa_recovery (hashed single-use codes). Apply before enabling the new routes. Production requires time-based authenticator verification for any active non-patient role. STAFF_MFA=true enables the same policy locally. Enrolled users must verify in all environments. Dashboard Account security opens /account/mfa. Save the eight recovery codes during enrollment. Preserve the application encryption key and synchronize server clocks.

AuthenticationAndTenantRoutesTest covers direct access, enrollment, replay rejection, recovery and auditing. After Composer autoload generation completed, vendor/bin/phpunit passed 53 tests and 434 assertions with zero failures or skips. Migration applied to local MySQL. Physical authenticator and browser UAT, recovery after loss of all codes, and production deployment remain outstanding.
### REQ-013 to REQ-015 cash counter

Migration 000016 applied locally. visit_payments links a completed visit to its clinic and patient with a composite key. Payments in the workspace requires payments.view and posting also requires payments.collect. Existing front-desk and super-admin roles receive both. New custom roles require explicit grants. The ledger records integer paise, a clinic cash account, a UTC timestamp and a receipt snapshot. Each visit accepts one full cash payment. Daily totals default to Asia/Kolkata unless organization settings specify billing_timezone.

PatientDirectoryTest covers duplicate and conflicting amounts, receipt access, clinic isolation and daily cash totals. SQLite vendor/bin/phpunit passed 54 tests and 456 assertions without failures or skips. Browser printing, concurrent MySQL posting, fee approval, refunds, split payments, gateway reconciliation and formal day closure remain open. No real payment was processed.
### REQ-011 patient billing foundation

Migration 000017 applied locally. Patient profiles store portal_user_id with one link per clinic and account. PatientDirectoryController requires patients.view and patients.manage plus explicit identity confirmation to link or revoke an active patient login. VisitPaymentController requires payments.view and payments.collect to issue a fixed appointment charge in paise. The patient dashboard lists linked charges and recorded cash payments. The general workspace now checks appointments.view before querying recent visits.

PatientDirectoryTest covers ownership, staff-account rejection, revocation, payment amount mismatch and workspace privacy. SQLite vendor/bin/phpunit passed 55 tests and 481 assertions without failures or skips. Online payment, invoice corrections, browser UAT and operational identity checks remain outstanding.
Razorpay sandbox slice: 56 tests passed, 496 assertions, zero failures. Local migration 000018 applied. Live merchant and browser payment validation remain outstanding.
Payment conflict regression, isolated SQLite suite passed 56 tests and 498 assertions. The test confirms cash collection returns HTTP 409 while a sandbox link is open and the ledger remains empty.
Gateway reconciliation validation passed in isolated SQLite. The full suite passed 57 tests and 508 assertions. Tests cover a verified expiry, cash release, unauthenticated access, and continued blocking after a paid sandbox webhook.
Cash receipt export validation passed. Full isolated suite reached 58 tests and 519 assertions. Permission denial, clinic scope, export content, and audit logging were covered. Migration 000019 applied to local MySQL.
Product catalogue validation passed. Full isolated suite passed 59 tests and 532 assertions. ProductCatalogueTest covers exact paise conversion, duplicate SKU rejection, permissions and tenant isolation. Migration 000020 applied locally.
Public catalogue validation passed. Full suite passed 60 tests and 540 assertions. Vite build passed. Tenant mapping and availability tests passed. Browser UAT and commerce order flow remain open.
Product invoice slice passed the full isolated suite with 61 tests and 552 assertions. The new test covers separate ledger storage, exact total, price snapshot, invalid quantity, clinic isolation and cross-tenant denial. Local MySQL migration 000021 applied.
Product invoice retry validation passed. Full isolated suite passed 61 tests and 556 assertions. The invoice test confirms duplicate submission returns the same receipt, changed quantity conflicts, and only one invoice row is stored.
Combined cash report validation passed. The product invoice test confirms its amount appears in the daily view and accountant CSV. Full isolated suite passed 61 tests and 561 assertions.
Loyalty regression passed with 61 tests and 562 assertions. Cash payment points were verified against the configured default. Migration 000023 applied to local MySQL.
SEO pipeline routes and migration validated. Full isolated suite passed 61 tests and 562 assertions. The workspace is permission and tenant scoped. Ranking data and browser acceptance remain unverified.
Two-doctor capacity validation passed. The new test blocks a third active doctor by default, and the full suite passed 62 tests and 566 assertions.
SEO review form rendering and route integration were validated by the full isolated suite: 62 tests, 566 assertions, zero failures.

### End-to-end sanity check (2026-12-25)

Application inspection confirmed Laravel 12.78, PHP 8.2.12, MySQL database, database sessions/cache/queues, and all 25 application migrations applied to the configured development database. Direct migration-table and schema inspection commands succeeded. The isolated transactional suite passed 62 tests and 566 assertions, covering public appointment creation, staff confirmation, doctor consultation and follow-up, patient linking, cash payment and receipt, product invoice/idempotency, payment export, gateway sandbox reconciliation, tenant isolation, RBAC denial, reminders, and audit records.

The configured database is development data and no destructive operation or live external transaction was performed. `php artisan db:show` could not complete because the server does not expose `performance_schema.session_status`; `php artisan db:table` reached the schema but Laravel's output formatter requires the missing PHP `intl` extension. `php artisan tinker` was also unavailable because the CLI user cannot write the PsySH history path. These are environment/tooling blockers and do not invalidate the passing isolated workflow tests.

### REQ-021 catalogue and demo seeder continuation
Isolated SQLite in memory. php vendor/bin/phpunit --filter ProductCatalogueTest passed 4 tests with 61 assertions. php vendor/bin/phpunit passed 63 tests with 585 assertions, 0 failures and 0 skipped. npm.cmd run build passed after retry outside the sandbox. Browser UAT and MySQL seeding were not run.

### Appointment availability continuation
php vendor/bin/phpunit --filter AppointmentRequestTest passed 9 tests and 60 assertions with zero failures. Duplicate public clinic slots and simultaneous doctor assignment are covered by the implemented checks. Calendar-based availability and browser UAT remain pending.
### CMS production tranche (2026-12-26)

Full `php artisan test` passed: **71 tests, 619 assertions, 0 failures**. Production `npm run build` passed. CMS content/public-page targeted tests passed: **4 tests, 83 assertions**. Browser UAT was not run in this environment. Live third-party delivery, payment settlement, social publishing, and external ranking remain sandbox/UAT pending.
### Patient checkout, clinical portal and finance acceptance run

The isolated SQLite suite completed with 80 passing tests and 692 assertions using `php artisan test`. PatientCartTest covers order review, repeated checkout, simulated payment, refund, cancellation and stock release on expiry. PatientPortalSectionsTest covers clinical record filtering and revoked print access. SandboxCampaignTest exercises deferred retry and terminal simulated delivery. FinanceSummaryTest covers the admin finance link, rate configuration, basis-point rounding and denial of patient writes.

Browser acceptance, MySQL contention, production scheduler execution, live delivery, settlement, statutory tax acceptance and real payouts remain unverified. Existing receipts retain their original values. Provider allocations start with future receipts whose assigned doctor has a configured rate. The report assigns rounding remainder to the clinic.

### Public CMS copy and section-tab completion — 2026-12-26

- `php artisan test --filter=CmsContentTest`: **8 passed, 47 assertions, 0 failures**.
- Latest complete `php artisan test`: **83 passed, 713 assertions, 2 failures**. Both failures are the existing UTC-`today()` versus Asia/Kolkata billing-date mismatch in the accountant payment export and product invoice export tests; no payment code was changed. A complete run earlier in this workday passed before crossing the local billing-date boundary.
- `npm run build`: passed (Vite 6.4.6; 62 modules transformed).
- `php artisan view:cache`: passed.
- `php artisan cms:backfill-static endocare` and `php artisan cms:backfill-static demo-endocare`: passed; the command adds missing copy defaults without overwriting existing copy values.
- Browser smoke check: public homepage loaded with the mapped tenant, menu, logo and dynamic copy. Navigating to `/workspace/endocare/content` redirected to staff sign-in; authenticated CMS tab editing/media UAT is not claimed.

## Visitor reviews — 2026-12-27

- `php artisan test --filter=VisitorReviewTest`: final focused run **10 passed / 69 assertions / 0 failed / 0 skipped**. Includes validation errors returning to the review form anchor.
- `php artisan test --filter="CmsContentTest|ContentPageTest"`: **19 passed / 172 assertions / 0 failed / 0 skipped**.
- `php artisan test`: **131 passed / 1,082 assertions / 0 failed / 0 skipped**, 218.01 seconds. The final small validation-redirect/UI wrapping adjustment was checked by the focused rerun and rebuilt assets; a second full-suite run was not necessary.
- `php vendor/bin/pint app/Http/Controllers/OrganizationReviewController.php app/Http/Controllers/PublicReviewController.php app/Http/Requests/StoreVisitorReviewRequest.php tests/Feature/VisitorReviewTest.php`: passed.
- `php artisan view:cache`: passed. `php artisan route:list --path=reviews`: confirmed public submission and protected admin listing/moderation/store routes.
- `npm run build`: failed at launcher with `EPERM` while resolving the sandbox-inaccessible user profile directory. `node node_modules/vite/bin/vite.js build`: passed, 62 modules transformed (also rerun after CSS wrapping changes).
- `git -c safe.directory=C:/xampp/htdocs/dental diff --check`: passed. Git was invoked with a per-command safe-directory override because the sandbox account differs from repository ownership; no global Git configuration was changed.
- Database tests forced isolated SQLite `:memory:` in phpunit.xml. No migration, seed or direct mutation was run against the application database. No external provider requests or production deployment.
- Visitor-review browser/mobile UAT was completed in a later isolated session and is documented below. Real MySQL concurrent-load validation and product-owner acceptance remain pending. No critical defect remains known in the automated visitor workflow.

Direct HTTP check after the migration: PowerShell `Invoke-WebRequest http://127.0.0.1:8000/blog` returned HTTP 200 and rendered the blog latest-content section. Regression command `php artisan test --filter=ContentPageTest`: 5 passed / 94 assertions / 0 failed. `php artisan view:cache` passed. Migration status showed no pending migrations. The local reported endpoint is restored.

## Local blog route repair — 2026-12-27
- `php artisan test --filter='CmsContentTest|ContentPageTest|SocialPublishingTest'`: **24 passed / 246 assertions / 0 failures**.
- Direct local HTTP checks: `/`, `/blog/`, `/blog/how-to-fix-gap-between-teeth/`, `/blog/how-to-choose-the-best-dental-clinic-in-lucknow/`: all **200**.
- `php artisan view:cache`: passed. Changed-file Pint: passed. `git diff --check`: passed.
- Full test suite and authenticated CMS browser UAT were not run for this change. REQ-027 editorial lifecycle remains partial; live YouTube/Instagram adapters remain unavailable.

## Patient portal navigation — 2026-12-27
- `php artisan test --filter=AuthenticationAndTenantRoutesTest`: **20 passed / 157 assertions / 0 failures**. Covers guest login link, patient dashboard link after authentication, return-to-public-site link, and staff exclusion.
- Public-page regressions and Blade cache validation are recorded after completion.
- No schema or application database changes.
- `php artisan test --filter='ContentPageTest|CmsContentTest'`: **20 passed / 184 assertions / 0 failures**.
- Final patient/staff navigation rerun after guest-only visibility refinement: **2 passed / 25 assertions**.
- `php artisan view:cache`: passed; Pint passed; `git diff --check`: passed.

Patient navigation follow-up: focused `test_patient_portal_login_opens_the_patient_dashboard|test_valid_login_opens_only_an_active_organization_workspace` passed **2 tests / 27 assertions**. The patient response includes dashboard and logout links; staff response excludes patient-only controls. `php artisan view:cache`, Pint, direct Vite production build and diff check passed.
Patient header icon refinement: `php artisan test --filter=test_patient_portal_login_opens_the_patient_dashboard` passed **1 test / 17 assertions**. Blade cache, Pint, Vite build and diff check passed.

RBAC repair validation — 2026-12-27: `php artisan test --filter='AuthenticationAndTenantRoutesTest|PatientDirectoryTest|ProductOrderTest'` ran 34 tests / 313 assertions, all passed, 0 failures. Matched suites were AuthenticationAndTenantRoutesTest and PatientDirectoryTest; no ProductOrderTest suite was present/matched. Tests use forced SQLite :memory: from phpunit.xml. Adversarial patient with every staff grant is denied staff products/sales/payments/access/CMS routes; Front Desk product-sales navigation excludes clinic/user administration. Existing role dashboards, tenant boundaries, linked patient billing, simulated checkout and accountant export cases passed. Blade cache, changed PHP Pint and git diff check passed. Local MySQL read-back: Super Admin 23, Front Desk 11, Doctor 3, Lead Executive 2, SEO Executive 2, Accountant 2, Patient 0 grants; six repair audit entries. No full-suite or browser UAT claimed. Exact next acceptance step: refresh patient dashboard, try direct staff-sales URL (403), and navigate staff modules to inspect consistent sidebars in browser.
Patient cart missing-profile repair: php artisan test --filter=PatientCartTest passed 6 tests / 72 assertions / 0 failures. Includes unlinked GET guidance, forbidden cart/order mutations, linked review/reservation/simulation/reversal, expiry and retry. Isolated SQLite :memory:. Blade cache and Pint passed; browser UAT not run. Reported local account still requires correct patient profile linking by staff.
Shared logo verification: CmsContentTest + AuthenticationAndTenantRoutesTest passed 37 tests / 254 assertions. Final focused branding rerun passed 1 test / 11 assertions including dashboard rendering of saved CMS logo. Super Admin save, non-admin denial and foreign-media rejection covered. Blade cache, Pint and diff check passed. No database changes. Browser visual UAT remains pending; no claim of visual verification.

## User management and patient registration — 2026-12-27

- `php artisan test --filter="AuthenticationAndTenantRoutesTest|PatientRegistrationTest"`: **30 passed / 222 assertions / 0 failures**.
- Final serial `php artisan test`: **144 passed / 1,183 assertions / 0 failures**. PHPUnit is configured for isolated SQLite `:memory:`.
- `vendor/bin/pint --test app/Http/Controllers/OrganizationAccessController.php tests/Feature/AuthenticationAndTenantRoutesTest.php`: passed. `php artisan view:cache`: passed. `git diff --check`: passed.
- Isolated browser UAT used the named temporary SQLite database and synthetic accounts only: guest registration at an active clinic, patient login/dashboard, patient-to-staff settings request returned **403**, Super Admin identity edit, and membership deactivate/reactivate. The reloaded access directory displayed the changed synthetic identity and status. Browser sessions were signed out; server stopped and only that isolated DB file was removed.
- Regression testing fixed omitted `clinic_id` defaulting and patient edit form membership role ID. The linked patient profile synchronization and role/scope preservation are asserted. No migration, configured database mutation, real patient data, live message, payment, or external provider call occurred.
- A prior full-suite run executed simultaneously with `php artisan view:cache` and one public page test hit a Windows compiled-view rename access-denied error. The serial full-suite rerun passed; no app defect was reproduced.
- Blocked follow-up: the mapped local website had zero active clinics on the last read-only configuration check. An authorized clinic administrator must activate/configure a clinic before public signup is available on that site. This synthetic application validation is not clinic-owner acceptance or completion of remaining requirements.

## Cash counter and product invoice browser UAT — 2026-12-27

- Isolated SQLite browser workflow: Super Admin issued a synthetic INR 250.00 visit charge without collecting cash; Front Desk recorded the amount and the receipt displayed the clinic, synthetic patient and INR 250.00.
- Daily counter showed 1 visit receipt / INR 250.00 and combined cash INR 375.00 including the INR 125.00 product sale. Front Desk navigation did not expose Users & roles.
- Front Desk created a one-item Demo Care Brush invoice for INR 125.00. Product catalogue stock changed from 10 to 9; after refund, the invoice remained listed, the billing summary showed an INR 125.00 credit note, and stock returned to 10.
- Test run: no automated suite was run for this browser-only slice. Existing automated payment/product tests cover authorization, idempotency, ledger/audit, stock movement/refund and tenant scope; the last full-suite result remains 144 passed / 1,183 assertions / 0 failures as recorded above.
- Used synthetic records only; did not close the payment day or call a provider. Signed out, stopped the isolated server, and removed the named SQLite database. This does not verify live settlement, external reconciliation, tax filing or accountant acceptance.

## Visitor review browser acceptance — 2026-12-27

- Guest submitted a synthetic review using the public homepage form. Submission feedback appeared; the review text was not public while its state was pending/draft.
- Super Admin published it and the public page displayed its author and review with the accessible `4 out of 5 stars` label. Hide removed it from public rendering; Reject set `Rejected / Archived`. The Security activity screen showed four `cms.review_moderated` before/after audit entries.
- Guest moderation access redirected to login. Front Desk direct moderation URL returned **403**, and its menu had no Reviews link.
- Public form and Super Admin moderation action were checked at 390px; layout width was 375px with matching document/body scroll widths, so no horizontal overflow was observed.
- Environment: separate temporary SQLite database, synthetic visitor and temporary seeded staff credentials on port 8203. Signed out, stopped the server and removed the named database; no configured database or external provider was touched.
- No automated suite was rerun for this browser-only validation. Existing `VisitorReviewTest` focused run is 10 passed / 69 assertions, as reported above. MySQL concurrency and product-owner acceptance remain pending.

## Local demo patient/clinic setup completed — 2026-12-30
Owner explicitly selected the existing demo clinic for local testing. Read-only inspection found demo patient account ID 8 had no portal link, while exactly one active seeded DEMO-0001 profile matched its email, organization and clinic assignment. Restored that link transactionally with a patient.portal_linked audit entry; verified active patient role/membership, active organization and active Central Clinic first. No new patient or clinic was created and no clinical identity was guessed.
Mapped only local hosts 127.0.0.1 and localhost to demo-endocare, removing those local aliases from other organizations while preserving other settings/domains. Domain changes have before/after security audit entries. The real endocare organization remains separate and has no clinic; this is intentional for the requested demo setup, not production configuration. Local public content now comes from the demo tenant.
Validation: actual local authenticated HTTP-kernel GET /patient/cart returned 200 with Shopping cart and no missing-profile guidance. Public HTTP /, /patient/login and /patient/register returned 200; registration contains Central Clinic. Local resolver read-back confirms both hosts select demo-endocare and one active clinic. Isolated SQLite PatientCartTest and explicit portal-link/billing test passed 7 tests / 97 assertions / 0 failures. No orders, payments, registration submissions or external calls were made. No browser visual UAT claimed. An initial diagnostic bootstrap lacked request binding; corrected the diagnostic and the final authenticated cart check passed. Temporary diagnostic scripts removed.

## 2026-12-30 financial workflows REQ-019, REQ-024, REQ-036, REQ-043
Implemented local counter discounts and consolidated accounting export. Migration 2026_12_30_100000 applied locally adds discount_points and discount_paise with zero defaults to visit_payments and product_invoices. Organization-wide loyalty managers set eligible bill types, inclusive dates, conversion and cap. Discounts are opt-in, require collection and loyalty management grants and positive remaining cash. Redeem at payment instead of standalone deductions. Refund restores product points. Existing earning uses net visit receipts. Product tax applies after discount. Doctor share uses net visit cash rounded half up to paise with configured doctor membership validation. No payout or live rate change.
Daily finance report and GET /workspace/{organization}/finance/export require payments.view and export also requires payments.export. CSV includes local dates, clinic, visit, references, channel, product tax, discounts, shares and signed totals. Credit uses refund date. Blank tax or share rate indicates no recorded allocation. No separate treatment tax breakdown exists. Audit stores report scope and digest.
Initial isolated SQLite run had 24 passes and one test session redirect. After clearing session between roles, php artisan test --filter=ConsolidatedBillingTest passed 2 tests / 23 assertions including export denial, credit reconciliation, discount cap and share limits. Blade cache and Vite build passed. Browser and concurrent MySQL acceptance pending. Accountant approval of tax basis, filing columns and credit rules and owner approval of offer and split rules remain pending. PARTIALLY IMPLEMENTED.

### 2026-12-30 concurrent follow-ups (REQ-009 and REQ-017)
php tests/followup-race.php passed seven pairs using independent Laravel HTTP kernel workers, synthetic records and a newly created random local MariaDB schema removed after execution. A third connection held the organization row until both workers showed LOCK WAIT. Same-slot create/create, reschedule/reschedule, create/reschedule, create/public and reschedule/public each persisted one pending hold and rejected the other time with 422. Cancel/reschedule produced one cancellation and 409. Duplicate signed reschedule produced one pending change and 403. Checked losing records and follow-up audit counts. Existing locking passed without application changes. These results supersede earlier pending follow-up race notes for these cases only. Browser acceptance, membership changes and all possible lock orderings remain outside this run.
Integration tab redesign 2026-12-31. IntegrationManagementTest passed 10 tests / 63 assertions, covering configuration saves, encrypted secrets, permissions, clinic scope and simulation actions. Vite build, JavaScript syntax, Pint and git diff check passed. Blade compilation passed. Browser visual acceptance remains pending.

2026-12-31 integration tab defect corrected. Provider array IDs were incorrectly read with pluck(name,key), collapsing all ten providers to one null key. mapWithKeys now preserves each provider ID and the default Razorpay selection. New regression visits all ten provider links and asserts all tabs and the selected panel/form exist. Passed 1 test / 131 assertions. Blade cache rebuilt. Prior 10 integration tests did not cover selected-panel visibility. Browser visual acceptance remains unclaimed.

## Users and roles tab redesign — 2026-12-31
Access settings now opens User List, with search, role filter and ten-account pagination. Role profiles are collapsed accordions containing database permission grants and assigned-user tags linking to filtered User List. Add user and Create role are separate tabs. Existing edit/status/role assignment forms and protected system roles remain enforced by their server actions. Selected tabs persist through validation and mutation responses. Accessible keyboard tabs preserve entered form data and have URL fallback without JavaScript. Compact fields, buttons and responsive permission grids added. No database, permission grants or user assignments changed. This treats requested profiles as existing role profiles rather than adding a second access model.
Validation passed 34 authentication/tenant tests with 272 assertions before pagination refinement, followed by tab-selection regression 1 test / 19 assertions after pagination. Vite production build, Blade cache, JavaScript syntax, Pint and diff check passed. Browser visual acceptance not executed.
User icons/modal change 2026-12-31. AuthenticationAndTenantRoutesTest passed 33 tests / 285 assertions. Final form-value retention refinement compiled with Blade cache. Vite build, JS syntax and diff check passed. Browser dialog interaction not verified.

## User international phone — 2026-12-31
Added nullable users.phone via additive local migration 2026_12_31_100000_add_user_phone. New admin-created users, updates, public patient registrations and initial organization-admin provisioning require +country-code phone strings, normalized by removing spaces/parentheses/dots/hyphens. Admin provisioning accepts --phone or prompts. User List displays/searches phone and edit modal captures it. Patient registration stores the number in account/profile; account updates synchronize the linked patient profile and audit the changed field. Shared-account identity restrictions retained. Existing users remain intact without fabricated numbers, with missing numbers shown as Phone required. No SMS verification is claimed.
Validation: first migration syntax issue corrected before successful local application. Registration and auth suite subsequently ran 36 passed / 1 failed because one clinic-isolation fixture lacked the newly required phone. Corrected that fixture and final focused run passed 5 tests / 36 assertions. Phone normalization, missing country code rejection, patient registration, clinic isolation and user phone persistence covered. Pint and Blade cache passed. Browser visual acceptance pending.

Role permission editing — 2026-12-31
Enabled Super Admin permission editing for built-in staff roles under Users & Roles → Role profiles → permissions icon. Permission checkboxes open in a modal. Super Admin and Patient boundary roles remain protected. Role update rechecks role/organization under transaction locks and records before/after permission IDs. Existing user assignments remain intact and database permission checks immediately reflect saved grants. No live role permissions changed during development. Regression passed 1 / 7 assertions, with 2 / 8 existing creation/authorization tests also passing. Blade cache, Pint and Vite build passed. Browser visual interaction remains unverified.

## Clinics tabs, details and calendar — 2026-12-31
Clinic List, Add clinic, Booking policies, Doctor schedules, Closures and Calendar now have separate tabs. Clinic row pencil opens compact edit dialog; policy/schedule forms are compact inline forms in their own tabs. Added optional international phone, email, address, city, postal code and doctor-limit fields persisted in existing clinic settings. Updates merge settings, retaining booking policy. Corrected workspace calendar slug binding to match links, fixing reported 404. No existing clinic data changed. Focused calendar/detail/tab test passed 1 / 16 assertions. Vite build, Blade compilation and changed PHP Pint passed. Browser visual verification remains pending.
Clinics follow-up validation: AppointmentRequestTest passed 29 tests / 223 assertions covering booking policy, calendar event feed, tenant boundaries, schedules and conflicts. Focused workspace calendar/details test separately passed 1 / 16. Browser visual acceptance remains pending.

## Shared workspace actions and modal close icons — 2026-12-31
Standardized workspace submit/save/update actions to 36px height, compact padding, 7px radius and primary navy styling across legacy button classes. Dialog close buttons have a separate 32px icon treatment. Replaced encoded text close glyphs with self-contained SVG in user/role/clinic/patient/product/refund modals and generated automatic form dialogs. Icons have accessible labels and titles. Existing icon actions retain icon sizing. No business rules or permissions changed. Vite build, Blade cache, JavaScript syntax and diff check passed. Three focused clinic/user regressions passed 41 assertions. Browser visual verification remains pending.
2027-01-01 correction: Clinics Calendar tab now renders month controls and the event grid directly in the page, replacing the intermediate iframe. Clinic selector reloads the matching feed. Focused test passed 1 / 20 assertions; Vite build, Blade cache and JavaScript syntax passed. Browser visual acceptance pending.
2027-01-01 editorial form layout: draft and edit forms now use explicit two-column clinic/title fields, full-width summary/body fields, consistent input borders and spacing, and responsive one-column layout. Blade cache and Vite build passed; EditorialArticleTest passed 2 tests / 52 assertions. Browser visual acceptance pending.
2027-01-01 editorial list-first redesign: Articles list is first; Add draft opens a modal and each editable draft has a pencil-triggered edit modal. Validation errors reopen the matching modal with entered values and visible error feedback. Review/publish actions remain in the list. EditorialArticleTest passed 3 tests / 63 assertions; Blade cache and Vite build passed. Browser visual acceptance pending.

## Loyalty workspace 500 regression
The previously failing loyalty route rendered for an organization-wide Super Admin and a clinic-scoped member after passing the membership's clinic scope into the view. Clinic-scoped members do not see organization-wide programme settings. The pre-fix test reproduced `Undefined variable $clinic`. Final validation: `C:\xampp\php\php.exe artisan test --filter=ConsolidatedBillingTest` — 3 passed / 29 assertions; `C:\xampp\php\php.exe vendor\bin\pint --test app\Http\Controllers\LoyaltyController.php tests\Feature\ConsolidatedBillingTest.php` — passed; `git diff --check` — passed. Browser UAT not performed.
2027-01-01 Loyalty broader view: balances open first with scoped totals and patient search. Point activity and redemption history have separate tabs; organization-wide managers edit programme settings in a modal. Existing payment-time redemption remains the only redemption workflow. Clinic-scoped readers see only their clinic records and cannot change settings. No migration or live payment change. ConsolidatedBillingTest passed 4 tests / 54 assertions; Blade cache, Vite build, JavaScript syntax and direct Pint passed. Browser visual acceptance and full REQ-019 UAT pending.
