# Test & Security Verification Report — Enterprise IT Helpdesk & Equipment Ticketing System

**Execution Environment:** Docker (`php:8.6-apache` + `mysql:8.0`)  
**PHP Version:** PHP **8.6.0** (verified latest stable via `https://www.php.net/downloads.php`)  
**PHPUnit Version:** PHPUnit **13.4.8**  
**Required Extensions:** `PDO`, `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `session`, `filter`, `sodium`, `intl`, `json`, `curl`, `tokenizer` — **All 12 loaded**  

---

## 1. Automated PHPUnit Execution Summary

Command executed inside `it_helpdesk_app`:
```bash
vendor/bin/phpunit --testdox
```

Observed Result:
```text
OK (20 tests, 174 assertions)
Runtime: PHP 8.6.0
Time: 00:09.224, Memory: 22.00 MB
```

| Suite | Tests | Status | Scope Verified |
|---|---|---|---|
| `Tests\Unit\Phase1Environment` | 4 | PASS | PHP `>= 8.6`, 12 extensions, MySQL PDO + 18 schema tables, seeded roles/permissions/categories/departments/SLA/users |
| `Tests\Feature\CoreWorkflow` | 5 | PASS | Department creation, registration (role injection ignored), equipment & maintenance lifecycle, ticket lifecycle + SLA + notifications + internal note isolation, reporting + PDF generation, weekend/holiday SLA computation |
| `Tests\Security\SecurityVerification` | 11 | PASS | Full HTTP & service-level verification mapped to `SEC-01` through `SEC-20` below |

---

## 2. Live HTTP Route & Asset Smoke Verification

All **30 application routes** and **7 static asset bundles** (`bootstrap.min.css`, `bootstrap.bundle.min.js`, `bootstrap-icons.min.css`, `bootstrap-icons.woff2`, `chart.umd.min.js`, `app.css`, `app.js`) were probed over HTTP after authenticated session login across `public`, `employee`, `it_support`, and `admin` roles:

- **HTTP Status:** `200 OK` on all 30 rendered routes and 7 static assets.
- **CSP Headers:** Dynamic per-request nonce (`'nonce-...'`) emitted on every response.
- **Runtime Logs (`storage/logs/app.log`, `storage/logs/php_errors.log`):** Zero PHP errors, warnings, or notices across the final test run and HTTP smoke sweep. (Note: an earlier test run caught an `E_DEPRECATED` `ErrorException` in `fputcsv()` without the PHP 8.4+ `$escape` argument in `ReportController.php`; this was fixed with explicit `,`, `"`, `''` parameters and verified passing via HTTP `/reports/export?format=csv`.)

---

## 3. Functional Test Cases Summary

| ID | Feature / Scenario | Execution Method | Expected Result | Observed Actual Result | Status |
|---|---|---|---|---|---|
| FUNC-01 | System health, PHP 8.6.0 & 18 DB tables | `Phase1EnvironmentTest` + `GET /health` | HTTP 200 JSON with `status: "ok"`, PHP `8.6.0`, 18 tables | Returned HTTP 200 (`php_version: "8.6.0"`, `missing_extensions: []`, `tables: 18`) | PASS |
| FUNC-02 | Employee self-registration & duplicate prevention | `CoreWorkflowTest::testDepartmentCreationAndEmployeeRegistration` | Account created with `employee` role regardless of submitted `role_id` | Account persisted with `role_slug = employee`; duplicate email/employee ID rejected | PASS |
| FUNC-03 | Login, logout, and forced temporary password change | `SecurityVerificationTest::loginViaHttp` + HTTP `/dashboard` + `AuthMiddleware` | Valid login redirects to `/dashboard` with regenerated session ID | HTTP 302 -> `/dashboard` with new `HELPDESK_SESSID`; `must_change_password=1` redirects to `/profile/password` | PASS |
| FUNC-04 | Password reset & admin invitation workflow | `AuthService::completePasswordReset`, `acceptInvitation`, `UserService` | Invalid token rejected; valid password stored with Argon2id | `0000` token rejected; Argon2id hashing + `password_history` insert verified | PASS |
| FUNC-05 | Equipment creation & maintenance inspection record | `CoreWorkflowTest::testEquipmentAndMaintenanceLifecycle` | Equipment saved; maintenance updates condition to `good` | Equipment & maintenance persisted; `equipment_condition` updated from `needs_inspection` to `good` | PASS |
| FUNC-06 | Ticket creation linked to equipment & SLA due dates | `CoreWorkflowTest::testTicketLifecycleSlaNotificationsAndInternalNotes` | Status `open`, response & resolution SLA due dates calculated | Ticket saved with `status = open` and non-empty UTC `sla_response_due_at` & `sla_resolution_due_at` | PASS |
| FUNC-07 | Ticket status workflow transitions & diagnosis/resolution | `CoreWorkflowTest` | `open -> assigned -> in_progress -> resolved -> closed -> reopened`; resolving without details fails | Invalid empty resolution returned `ok: false`; valid transition sequence updated DB & history (`>= 6` records) | PASS |
| FUNC-08 | Internal IT notes isolation from employees | `CoreWorkflowTest` | `TicketRepository::getComments($id, false)` excludes internal notes | Employee query returned 0 comments; IT Support query returned 1 internal note | PASS |
| FUNC-09 | SLA business-hours, weekend & holiday exclusion | `CoreWorkflowTest::testSlaCalculationHonorsWeekendsAndHolidays` | High priority (`60m`) submitted Saturday `10:00 UTC` due Monday `10:00 UTC` | Returned exact expected `2026-12-07 10:00:00` | PASS |
| FUNC-10 | Ticket file attachment upload & download | `SecurityVerificationTest::testSec12...` | Owner uploads valid PNG (`multipart/form-data`) and downloads with `200` + `image/png` | POST redirect `302`; owner GET `/attachments/{id}/download` returned `200` `image/png` | PASS |
| FUNC-11 | Internal notification delivery & unread API count | `CoreWorkflowTest` + HTTP `/notifications` | Employee receives unread notifications on assignment, progress, resolution | `NotificationRepository::countUnreadForUser` returned `>= 3` | PASS |
| FUNC-12 | Role-based dashboards (Employee, IT Support, Admin) | HTTP Smoke Suite + `ReportService::getAdminDashboard` | Each role views scoped metrics & Chart.js configs | HTTP `200` on `/dashboard` for all 3 roles; admin dashboard returned `counts` + `charts` | PASS |
| FUNC-13 | Filterable reports & CSV / PDF export | `CoreWorkflowTest` + `SecurityVerificationTest::testSec13...` | CSV (`text/csv`) and valid `%PDF-1.4` (`application/pdf`) exported with HTTP 200 | `/reports/export?format=csv` returned HTTP 200 `text/csv`; `?format=pdf` returned HTTP 200 starting with `%PDF-1.4` | PASS |
| FUNC-14 | Admin user, department, role, SLA & audit views | HTTP Smoke Suite | Admin-only routes return HTTP `200` with zero PHP warnings | All `/admin/*` views returned HTTP `200` with CSP nonce and zero log errors | PASS |

---

## 4. Security Verification Test Cases (All 20 Controls)

| Test Case ID | Test Scenario | Preconditions | Test Steps | Test Data | Expected Result | Actual Result | Status |
|---|---|---|---|---|---|---|---|
| **SEC-01** | SQL Injection Prevention | Active DB connection & `AuthService` | 1. Call `AuthService::login()` with SQLi payload.<br>2. Call `Validator::safeSortColumn()` & `safeSortDirection()` with `DROP TABLE` payload. | Email/pass: `' OR '1'='1`; Sort: `id; DROP TABLE users;--` | Login rejected; sort helper returns allowlisted default `t.created_at` / `DESC`; query uses bound PDO params (`ATTR_EMULATE_PREPARES=false`). | `login()` returned `ok: false`; `safeSortColumn()` returned `t.created_at`; `safeSortDirection()` returned `DESC`. | **PASS** |
| **SEC-02** | Reflected & Stored XSS Prevention | Authenticated user viewing ticket with malicious markup | 1. Seed user `full_name` with `<script>alert(1)</script>` and ticket `description` with `<img src=x onerror=alert(1)>`.<br>2. Login as owner and `GET /tickets/{id}` over HTTP. | `<script>alert(1)</script>`, `<img src=x onerror=alert(1)>` | Raw HTML/JS tags escaped via `Html::e()` into entities; zero executable payloads in HTML response. | HTTP 200 contained `&lt;script&gt;alert(1)&lt;/script&gt;` and `&lt;img src=x onerror=alert(1)&gt;`; raw strings absent. | **PASS** |
| **SEC-03** | DOM XSS Prevention in Client JS | Bundled JS assets served under strict CSP | 1. Inspect `public/assets/js/app.js` for unsafe DOM sinks. | `innerHTML`, `eval(` | No `innerHTML` or `eval(` usage; Chart configs parsed via `JSON.parse()` on `data-chart-config`. | `assertStringNotContainsString` passed for both `innerHTML` and `eval(`. | **PASS** |
| **SEC-04** | CSRF Protection (Missing / Invalid Token) | Public or authenticated session | 1. Send `POST /login` without `_csrf_token`.<br>2. Validate valid session token vs forged token via `Csrf::validate()`. | Forged token `invalid_token_value` | Missing/invalid CSRF token rejected with HTTP `403` and `Csrf::validate()` returns `false`. | `POST /login` without token returned HTTP `403`; forged token validation returned `false`. | **PASS** |
| **SEC-05** | IDOR Protection (Tickets, Equipment & Attachments) | Two active employees (`Emp A`, `Emp B`); `Emp B` owns private ticket, equipment, and attachment | 1. Login as `Emp A` via HTTP.<br>2. Request `GET /tickets/{ticketB}`, `GET /equipment/{equipB}`, `GET /attachments/{attB}/download`. | Foreign resource IDs belonging to `Emp B` | HTTP `403 Forbidden` on all cross-employee resource requests; audit event logged. | All 3 endpoints returned HTTP `403` for `Emp A`; owner `Emp B` received HTTP `200`. | **PASS** |
| **SEC-06** | Vertical & Horizontal Broken Access Control (RBAC) | Authenticated `employee` (`Emp A`) and `it_support` (`IT`) sessions | 1. As `Emp A`, GET `/admin/users`, `/admin/departments`, `/admin/roles`, `/admin/settings`, `/admin/audit-logs`, `/reports`, and POST `/tickets/{id}/status`.<br>2. As `IT`, GET all `/admin/*` admin-only routes. | Restricted routes + valid session CSRF token | Employee blocked (`403`) on all IT/Admin endpoints; IT Support blocked (`403`) on all Admin routes. | Every tested unauthorized route and POST action returned HTTP `403`. | **PASS** |
| **SEC-07** | Authentication Bypass & Unauthenticated API Access | Unauthenticated HTTP client (no cookies) | 1. `GET /dashboard` and `GET /attachments/{id}/download`.<br>2. `GET /api/notifications/unread-count`. | Empty cookie jar | Web routes redirect (`302`) to `/login`; JSON API route returns `401`. | `/dashboard` & attachment returned `302 -> /login`; `/api/notifications/unread-count` returned HTTP `401`. | **PASS** |
| **SEC-08** | Session Fixation Prevention | Existing unauthenticated cookie `HELPDESK_SESSID` | 1. `GET /login` to capture pre-auth `HELPDESK_SESSID`.<br>2. `POST /login` with valid credentials & CSRF token.<br>3. Compare post-auth `HELPDESK_SESSID`. | Valid employee credentials (`SecPass#2026!`) | `session_regenerate_id(true)` issues a different session ID on authentication. | Pre-auth and post-auth `HELPDESK_SESSID` values were non-empty and strictly different. | **PASS** |
| **SEC-09** | Session Cookie Security Flags | `GET /login` HTTP response headers | 1. Inspect `Set-Cookie` header for `HELPDESK_SESSID`. | `Set-Cookie` header | `HttpOnly` and `SameSite=Lax` flags enforced (`Secure` when HTTPS). | Confirmed `httponly` and `samesite=lax` present in `Set-Cookie` header. | **PASS** |
| **SEC-10** | Brute-Force Account Lockout | Active user account in MySQL | 1. Submit 5 consecutive wrong passwords via `AuthService::login()`.<br>2. Immediately submit the *correct* password. | Wrong password: `WrongPassword!123` (x5), then valid password | Account transitions to `locked` on threshold; valid password denied with lockout message. | All 5 wrong attempts failed; 6th attempt with valid password returned `ok: false` containing `"locked"`. | **PASS** |
| **SEC-11** | Login Rate Limiting & Anti-Enumeration | `AuthService::login()` + `login_attempts` tracking | 1. Test unknown account vs wrong password generic error.<br>2. Verify IP threshold tracking (`countRecentIpFailures`). | Unknown & invalid credentials | Generic `"Invalid email address or password."` returned; failed logins persisted in `login_attempts` & `audit_logs`. | Identical generic auth error returned; IP & per-account attempt counters recorded in DB. | **PASS** |
| **SEC-12** | Malicious File Upload & Path Traversal | `FileUploadService` + live `/tickets/{id}/comments` upload | 1. Submit double-extension PHP file (`shell.php.jpg`).<br>2. Resolve `../../.env` and `shell.php`.<br>3. Upload valid 1x1 PNG over HTTP. | `shell.php.jpg`, `../../.env`, valid PNG binary | Fake PHP upload rejected (`ok: false`); traversal returns `null`; valid PNG stored outside webroot (`storage/uploads/`) with randomized filename. | Malicious file rejected; traversal returned `null`; valid PNG stored with randomized name and downloadable only by authorized users. | **PASS** |
| **SEC-13** | Security Headers & Non-Disclosure | Apache + `SecurityHeadersMiddleware` | 1. Inspect `GET /login` headers (`X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `CSP`, `X-Powered-By`).<br>2. Request `/.env`, `/storage/uploads/.htaccess`, `/config/database.php`, `/app/Helpers/Database.php`. | Sensitive internal/dotfile paths | Strict headers + CSP `'nonce-...'`; `X-Powered-By` stripped; dotfiles return `403`, internal paths outside DocumentRoot return `403`/`404` with zero source/secret leakage. | Headers matched; `/.env` and `.htaccess` returned `403`; `/config/database.php` & `/app/Helpers/Database.php` returned `404` with zero `<?php`/`DB_PASS`. | **PASS** |
| **SEC-14** | Password Policy, Reset Token & Reuse Prevention | Active user account & `AuthService` | 1. Call `completePasswordReset('0000', ...)`.<br>2. Call `changePassword()` reusing current password `'SecPass#2026!'`. | Token `0000`; current password reuse | Invalid token rejected; reusing current or last 5 passwords blocked. | Both calls returned `ok: false`. (Fixed `AuthService::isPasswordReused()` to verify current hash in addition to `password_history`.) | **PASS** |
| **SEC-15** | Privilege Escalation on Registration | Public `register()` endpoint / service | 1. Submit `role_id = 1` (Administrator) during employee self-registration. | `role_id: 1` | Submitted `role_id` ignored; `employee` role always enforced. | Created user verified in DB with `role_slug = 'employee'`. | **PASS** |
| **SEC-16** | Internal IT Notes Confidentiality | Ticket containing `internal_note` and `reply` comments | 1. Query/view ticket comments as submitting employee vs IT Support. | `comment_type = 'internal_note'` | Employee never sees `internal_note` records (`TicketController` sets `includeInternal = false`). | `getComments($id, false)` returned `0` items while `getComments($id, true)` returned `1`. | **PASS** |
| **SEC-17** | Password Hashing Standard (`Argon2id`) | Registered & seeded accounts | 1. Verify hashes in DB and `security.password.algo` config. | User password hashes | Hashes created via `PASSWORD_ARGON2ID` when supported by PHP `8.6.0` `sodium` extension. | Verified `$argon2id$` prefix and `password_verify()` under PHP 8.6.0. | **PASS** |
| **SEC-18** | CSV Formula Injection Mitigation | Tickets containing formula-prefixed text | 1. Inspect `ReportController::export()` logic and HTTP `/reports/export?format=csv`. | Values starting with `=`, `+`, `-`, `@`, `\t`, `\r` | Leading formula characters prefixed with `'` before `fputcsv(..., ',', '"', '')`; `text/csv` returned `200`. | Verified prefix sanitization in `ReportController.php` and HTTP `200` CSV export with PHP 8.6-compliant `fputcsv`. | **PASS** |
| **SEC-19** | Audit Log Integrity & Non-Deletion | Authenticated `employee` and `it_support` accounts | 1. Verify zero delete routes exist for `audit_logs`.<br>2. Attempt `GET /admin/audit-logs` as `employee` and `it_support`. | Unauthorized roles | No deletion endpoint exists; `GET /admin/audit-logs` returns `403` for non-admin/unauthorized roles. | Both `employee` and `it_support` received HTTP `403` on `/admin/audit-logs`. | **PASS** |
| **SEC-20** | Least-Privilege DB Account & Prod Error Handling | Docker DB init (`init-privileges.sql`) + `ErrorHandler` + `apache vhost` | 1. Verify `.env` `DB_USER` (`helpdesk_app` with scoped `SELECT, INSERT, UPDATE, DELETE`, not `root`).<br>2. Confirm `APP_DEBUG=false` suppresses stack traces in HTTP responses. | `helpdesk_app` DB user | Scoped DML privileges only; unhandled errors logged to `storage/logs/app.log` and generic error view shown. | `.env` uses `helpdesk_app`; `500` errors log internally without stack trace disclosure to client. | **PASS** |
