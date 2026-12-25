# Enterprise IT Helpdesk & Equipment Ticketing System

> **Language / 语言**: **English** | [简体中文 (README_CN.md)](README_CN.md)

A complete, modular, security-hardened corporate **IT Helpdesk and Equipment Ticketing System** built with **PHP 8.6.0**, **MySQL 8.0**, **PDO**, **Composer**, **Apache HTTP Server**, **Bootstrap 5**, and **Chart.js**.

---
<img width="1147" height="703" alt="image" src="https://github.com/user-attachments/assets/cc992300-dcf8-4a72-a801-edab06670da2" />

---
<img width="1862" height="1012" alt="image" src="https://github.com/user-attachments/assets/e2312646-6da1-4705-bb0b-8749b6942b60" />
---

## System Architecture

```mermaid
flowchart TB
    Browser["Client Browser (Bootstrap 5.3 + JS ES6+ + Chart.js 4.4)"]
    Apache["Apache HTTP Server (DocumentRoot: /public, Security Headers)"]
    Middleware["Security Middleware (CSP Nonce, Session, CSRF, Auth, RBAC, Rate Limit)"]
    Controllers["Controllers & Input Validators (Auth, Tickets, Equipment, Reports, Admin)"]
    Services["Domain Services (Tickets, Equipment, SLA Engine, Notifications, Audit, Reports)"]
    Repos["Repositories (PDO Prepared Statements, ATTR_EMULATE_PREPARES=false)"]
    MySQL[("MySQL 8.0 (UTC, 18 Relational Tables)")]
    Storage["Protected Storage (/storage/uploads outside webroot, /storage/logs)"]

    Browser -->|HTTP / HTTPS| Apache
    Apache -->|Front Controller public/index.php| Middleware
    Middleware --> Controllers
    Controllers --> Services
    Services --> Repos
    Repos --> MySQL
    Services --> Storage
```

---

## Implemented Modules & Security Controls

- **3 Role-Based Dashboards & Strict RBAC:** Office Staff (`employee`), IT Support Personnel (`it_support`), and System Administrator (`admin`) with database-backed permissions (`roles`, `permissions`, `role_permissions`) and per-request live verification.
- **Authentication & Account Security:** Self-registration with forced `employee` role, Argon2id password hashing, password complexity & 5-password reuse history, IP + account login rate limiting & automatic lockout, invitation token onboarding, password reset flow, and `session_regenerate_id(true)`.
- **Full Ticket Lifecycle & Internal Notes:** Automatic ticket numbering (`TKT-YYYY-NNNNN`), 10 IT categories, status transitions (`open -> assigned -> in_progress -> pending -> resolved -> closed -> reopened`), employee comments, IT-only internal notes, immutable ticket audit history, and private attachments stored outside `public/`.
- **Equipment Asset & Maintenance Registry:** Equipment inventory (`10` device types), condition tracking (`Good`, `Needs Inspection`, `Damaged`, `Under Maintenance`, `Retired`), warranty tracking, employee assignment, and technical maintenance records.
- **Business-Hours SLA & Notifications:** Priority-based response/resolution SLA engine honoring configurable business hours, weekends, and holidays (`sla_rules`, `holidays`), automatic overdue/escalation detection, and in-app notifications.
- **Analytics, Reporting & Audit Trail:** 7 interactive Chart.js visualizations on Admin Dashboard, multi-filter reports, CSV export (with formula-injection neutralization), native PDF export (`SimplePdf`), and centralized security/activity `audit_logs`.
- **Enterprise Web Security:** Per-request CSP nonce (`script-src 'self' 'nonce-...'`), locally bundled frontend vendor assets (zero third-party CDN execution), Synchronizer Token CSRF protection, strict HTML escaping (`Html::e`), IDOR ownership checks, and least-privilege DB credentials (`helpdesk_app`).

---

## Technology Stack & PHP Requirements

- **PHP:** `^8.6` (verified latest stable release: **PHP 8.6.0** via `https://www.php.net/downloads.php`)
- **Database:** MySQL 8.0+ (`utf8mb4_unicode_ci`, UTC timezone, `PDO::ATTR_EMULATE_PREPARES = false`)
- **Web Server:** Apache HTTP Server 2.4+ (`mod_rewrite`, `mod_headers`, `mod_ssl`)
- **Frontend:** HTML5, CSS3, ES6+, Bootstrap 5.3.3, Bootstrap Icons 1.11.3, Chart.js 4.4.7 (all locally bundled under `public/assets/vendor/`)
- **Required PHP Extensions:** `PDO`, `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `session`, `filter`, `sodium`, `intl`, `json`, `curl`, `tokenizer`

---

## Quick Start (Docker — Recommended for PHP 8.6.0)

1. Verify environment configuration in `.env` (copied from `.env.example`).
2. Build and start the PHP 8.6 + Apache and MySQL 8.0 containers:
   ```bash
   docker compose up -d --build
   ```
3. Install Composer dependencies inside the container:
   ```bash
   docker compose exec app composer install
   ```
4. Open the application in your browser:
   - Application UI: `http://localhost:8080/login`
   - System Health Check: `http://localhost:8080/health`
   - Note: MySQL is mapped to `127.0.0.1:3307` on the host (to avoid conflicts with local port `3306`), and runs on `db:3306` inside Docker.
5. Run the full PHPUnit test suite (`20 tests, 174 assertions`):
   ```bash
   docker compose exec app vendor/bin/phpunit --testdox
   ```

---

## Standalone Apache & MySQL Deployment Instructions

If deploying directly on a bare-metal/VM Apache server with PHP 8.6.x and MySQL 8.0:

1. Install PHP 8.6.x and enable all 12 required extensions (`PDO`, `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `session`, `filter`, `sodium`, `intl`, `json`, `curl`, `tokenizer`), plus Apache `mod_rewrite`, `mod_headers`, and `mod_ssl`.
2. Create the database, run schema migration [`database/schema.sql`](database/schema.sql), seed initial reference data [`database/seeds/001_initial_data.sql`](database/seeds/001_initial_data.sql), and provision a least-privilege MySQL user (`SELECT, INSERT, UPDATE, DELETE` only — see [`docker/mysql/init-privileges.sql`](docker/mysql/init-privileges.sql)).
3. Configure `.env` with `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_COOKIE_SECURE=true`, and production DB credentials.
4. Run `composer install --no-dev --optimize-autoloader`.
5. Configure Apache VirtualHost (reference [`docker/apache/vhost.conf`](docker/apache/vhost.conf)):
   - Point `DocumentRoot` strictly to `/path/to/project/public`.
   - Set `Options -Indexes -ExecCGI -Includes` and `AllowOverride All` on `/public`.
   - Explicitly deny web access to `app/`, `config/`, `database/`, `docker/`, `routes/`, `storage/`, `tests/`, `vendor/`, and `.env`.
   - Ensure `storage/uploads`, `storage/logs`, and `storage/cache` are writable by the web server user (`www-data`).
6. Terminate TLS/HTTPS at Apache or your reverse proxy so `Strict-Transport-Security` and `Secure` session cookies activate automatically.

---

## Development-Only Sample Accounts

> **Warning:** Development credentials only (`must_change_password = 1` forces password rotation upon first sign-in). Change or disable these accounts before any shared deployment.

| Role | Email | Temporary Password |
|---|---|---|
| System Administrator | `admin@company.local` | `Admin@Helpdesk2026!` |
| IT Support Personnel | `support@company.local` | `Support@Helpdesk2026!` |
| Office Staff (Employee) | `staff@company.local` | `Staff@Helpdesk2026!` |

---

## Additional Documentation

- Entity-Relationship Diagram & Schema Reference: [`database/ERD.md`](database/ERD.md)
- Functional & OWASP Security Test Report (`20/20` Passing): [`tests/TEST_REPORT.md`](tests/TEST_REPORT.md)

---

## License

This repository is provided for learning, reference, and non-commercial use only, under the [Creative Commons Attribution-NonCommercial 4.0 International License (CC BY-NC 4.0)](LICENSE).

You are free to read, study, and adapt the code for non-commercial purposes with attribution. **Commercial use is not permitted** without prior written permission from the author.

See the [LICENSE](LICENSE) file for the full terms.
