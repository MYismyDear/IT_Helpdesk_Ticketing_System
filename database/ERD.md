# Database Schema & Entity-Relationship Diagram (ERD)

## Overview

The **Enterprise IT Helpdesk & Equipment Ticketing System** uses a normalized **MySQL 8.x** database (`it_helpdesk`, `utf8mb4_unicode_ci`, all timestamps stored in **UTC**).

- **17 Core Tables** (+ `password_history` for password reuse enforcement).
- Strict foreign-key constraints (`ON DELETE RESTRICT` for audit-critical references, `ON DELETE SET NULL` for optional assignee/equipment references, `ON DELETE CASCADE` for strict child records).
- Least-privilege runtime account (`helpdesk_app`) restricted to DML (`SELECT`, `INSERT`, `UPDATE`, `DELETE`, `LOCK TABLES`).

## Entity-Relationship Diagram

```mermaid
erDiagram
    roles ||--o{ role_permissions : has
    permissions ||--o{ role_permissions : granted_via
    roles ||--o{ users : assigned_to
    departments ||--o{ users : contains
    departments ||--o{ equipment : owns

    users ||--o{ password_history : tracks
    users ||--o{ equipment : assigned_device
    users ||--o{ tickets : submits
    users ||--o{ tickets : handles
    users ||--o{ ticket_comments : authors
    users ||--o{ ticket_attachments : uploads
    users ||--o{ ticket_history : records
    users ||--o{ maintenance_records : performs
    users ||--o{ notifications : receives
    users ||--o{ audit_logs : triggers

    ticket_categories ||--o{ tickets : categorizes
    equipment ||--o{ tickets : referenced_in
    equipment ||--o{ maintenance_records : has_service

    tickets ||--o{ ticket_comments : has
    tickets ||--o{ ticket_attachments : has
    tickets ||--o{ ticket_history : tracks
    tickets ||--o{ maintenance_records : links_to
    tickets ||--o{ notifications : generates
    ticket_comments ||--o{ ticket_attachments : attaches
```

## Table Relationship Documentation

| No. | Table | Primary Key | Foreign Keys & Relationships | Purpose |
|---|---|---|---|---|
| 1 | `roles` | `id` | Referenced by `users.role_id`, `role_permissions.role_id` | Defines system roles (`admin`, `it_support`, `employee`) |
| 2 | `permissions` | `id` | Referenced by `role_permissions.permission_id` | Granular RBAC capability definitions |
| 3 | `role_permissions` | `(role_id, permission_id)` | `role_id -> roles(id)`, `permission_id -> permissions(id)` | Maps roles to authorized permissions |
| 4 | `departments` | `id` | Referenced by `users.department_id`, `equipment.department_id` | Organizational departments & office locations |
| 5 | `users` | `id` | `department_id -> departments(id)`, `role_id -> roles(id)` | Employee, IT support, and admin accounts |
| 6 | `ticket_categories` | `id` | Referenced by `tickets.category_id` | 10 standardized IT support ticket categories |
| 7 | `tickets` | `id` | `category_id -> ticket_categories(id)`, `equipment_id -> equipment(id)`, `submitted_by -> users(id)`, `assigned_to -> users(id)` | Core IT helpdesk tickets and SLA tracking |
| 8 | `ticket_comments` | `id` | `ticket_id -> tickets(id)`, `user_id -> users(id)` | Employee replies, IT replies, and internal IT-only notes |
| 9 | `ticket_attachments` | `id` | `ticket_id -> tickets(id)`, `comment_id -> ticket_comments(id)`, `uploaded_by -> users(id)` | Secure attachment metadata (stored outside web root) |
| 10 | `ticket_history` | `id` | `ticket_id -> tickets(id)`, `user_id -> users(id)` | Immutable lifecycle audit trail per ticket |
| 11 | `equipment` | `id` | `assigned_user_id -> users(id)`, `department_id -> departments(id)` | Corporate hardware asset inventory & warranty tracking |
| 12 | `maintenance_records` | `id` | `equipment_id -> equipment(id)`, `ticket_id -> tickets(id)`, `performed_by -> users(id)` | Equipment inspections, repairs, and condition changes |
| 13 | `notifications` | `id` | `user_id -> users(id)`, `ticket_id -> tickets(id)` | Internal user notifications & unread state |
| 14 | `audit_logs` | `id` | `user_id -> users(id)` | Centralized security and administrative audit log |
| 15 | `login_attempts` | `id` | Indexed by `(email, attempted_at)` and `(ip_address, attempted_at)` | Brute-force tracking and rate-limiting telemetry |
| 16 | `sla_rules` | `id` | Unique `priority` | Configurable response, resolution, and escalation targets |
| 17 | `holidays` | `id` | Unique `holiday_date` | Non-working holiday calendar for SLA calculations |
| + | `password_history` | `id` | `user_id -> users(id)` | Stores recent Argon2id password hashes to prevent reuse |
