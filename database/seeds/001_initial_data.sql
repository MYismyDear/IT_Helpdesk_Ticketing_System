-- Development-Only Initial Seed Data for Enterprise IT Helpdesk
-- Note: Sample account passwords are for local development only; must_change_password is enabled.

USE `it_helpdesk`;

SET NAMES utf8mb4;
SET time_zone = '+00:00';

-- 1. Roles
INSERT INTO `roles` (`id`, `name`, `slug`, `description`) VALUES
(1, 'System Administrator', 'admin', 'Full system, user, department, equipment, SLA, and audit management'),
(2, 'IT Support Personnel', 'it_support', 'Investigate, troubleshoot, maintain equipment, and resolve assigned tickets'),
(3, 'Office Staff', 'employee', 'Submit IT support tickets, track personal requests, and view assigned equipment')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `description` = VALUES(`description`);

-- 2. Permissions
INSERT INTO `permissions` (`id`, `name`, `slug`, `module`, `description`) VALUES
(1, 'View Own Tickets', 'tickets.view_own', 'tickets', 'View tickets submitted by the authenticated user'),
(2, 'Create Ticket', 'tickets.create', 'tickets', 'Submit a new IT support or inspection ticket'),
(3, 'View Assigned Tickets', 'tickets.view_assigned', 'tickets', 'View tickets assigned to the IT support user'),
(4, 'View Unassigned Tickets', 'tickets.view_unassigned', 'tickets', 'View unassigned ticket queue'),
(5, 'View All Tickets', 'tickets.view_all', 'tickets', 'View all tickets across the organization'),
(6, 'Assign Tickets', 'tickets.assign', 'tickets', 'Assign or reassign tickets to IT support personnel'),
(7, 'Update Ticket Status', 'tickets.update_status', 'tickets', 'Advance ticket lifecycle statuses'),
(8, 'Update Ticket Priority', 'tickets.update_priority', 'tickets', 'Adjust ticket priority levels'),
(9, 'Add Internal Notes', 'tickets.internal_note', 'tickets', 'Add IT-only internal troubleshooting notes'),
(10, 'Confirm Ticket Resolution', 'tickets.confirm_close', 'tickets', 'Confirm resolution and close own ticket'),
(11, 'Reopen Ticket', 'tickets.reopen', 'tickets', 'Reopen eligible resolved or closed tickets'),
(12, 'View Own Equipment', 'equipment.view_own', 'equipment', 'View equipment assigned to the authenticated user'),
(13, 'Manage Equipment', 'equipment.manage', 'equipment', 'Create, edit, assign, and update equipment'),
(14, 'Record Maintenance', 'equipment.maintenance', 'equipment', 'Record inspections and maintenance history'),
(15, 'Manage Users', 'users.manage', 'users', 'Create, edit, deactivate users and reset passwords'),
(16, 'Manage Departments', 'departments.manage', 'departments', 'Create and edit company departments'),
(17, 'Manage Categories & SLA', 'settings.manage', 'settings', 'Configure ticket categories, SLA rules, and holidays'),
(18, 'View Reports', 'reports.view', 'reports', 'View management analytics and export reports'),
(19, 'View Audit Logs', 'audit.view', 'audit', 'View centralized security and activity audit logs')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `description` = VALUES(`description`);

-- 3. Role Permissions
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT 1, `id` FROM `permissions`;

INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`) VALUES
(2, 1), (2, 2), (2, 3), (2, 4), (2, 7), (2, 8), (2, 9), (2, 11), (2, 12), (2, 13), (2, 14), (2, 18);

INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`) VALUES
(3, 1), (3, 2), (3, 10), (3, 11), (3, 12);

-- 4. Departments
INSERT INTO `departments` (`id`, `code`, `name`, `description`, `location`, `is_active`) VALUES
(1, 'IT', 'Information Technology', 'Corporate IT Infrastructure & Helpdesk Operations', 'HQ Building A - Floor 3', 1),
(2, 'FIN', 'Finance & Accounting', 'Corporate Accounting, Treasury, and Audit', 'HQ Building A - Floor 2', 1),
(3, 'HR', 'Human Resources', 'People Operations and Talent Management', 'HQ Building A - Floor 1', 1),
(4, 'OPS', 'Operations & Logistics', 'Supply Chain and Facilities Operations', 'Building B - Floor 1', 1),
(5, 'ENG', 'Engineering', 'Product Engineering and Quality Assurance', 'HQ Building A - Floor 4', 1)
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `location` = VALUES(`location`);

-- 5. Ticket Categories
INSERT INTO `ticket_categories` (`id`, `name`, `slug`, `description`, `default_priority`, `is_active`) VALUES
(1, 'Hardware Problem', 'hardware-problem', 'Workstation, laptop, peripheral, or internal component failures', 'high', 1),
(2, 'Software Problem', 'software-problem', 'Application crashes, licensing, OS updates, or bugs', 'medium', 1),
(3, 'Network Connectivity', 'network-connectivity', 'Wi-Fi, Ethernet, VPN, or internal network outages', 'high', 1),
(4, 'Printer / Scanner Problem', 'printer-scanner-problem', 'Office multifunction printers, queues, or scanners', 'medium', 1),
(5, 'Computer Performance', 'computer-performance', 'Slow boot, high CPU/memory utilization, or thermal issues', 'low', 1),
(6, 'Account / Login Problem', 'account-login-problem', 'Password resets, SSO, MFA, or locked account requests', 'high', 1),
(7, 'Equipment Inspection Request', 'equipment-inspection-request', 'Scheduled or ad-hoc IT hardware safety and health inspection', 'low', 1),
(8, 'Email Problem', 'email-problem', 'Corporate mailbox sync, delivery, or client configuration', 'medium', 1),
(9, 'Security Incident', 'security-incident', 'Suspected phishing, malware, unauthorized access, or policy breach', 'critical', 1),
(10, 'Other IT Issues', 'other-it-issues', 'General IT assistance not covered by standard categories', 'low', 1)
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `default_priority` = VALUES(`default_priority`);

-- 6. SLA Rules
INSERT INTO `sla_rules` (`id`, `priority`, `initial_response_minutes`, `resolution_minutes`, `escalation_minutes`, `business_hours_only`, `work_start_time`, `work_end_time`, `is_active`) VALUES
(1, 'critical', 15, 240, 120, 0, '00:00:00', '23:59:59', 1),
(2, 'high', 60, 480, 360, 1, '09:00:00', '18:00:00', 1),
(3, 'medium', 240, 1080, 840, 1, '09:00:00', '18:00:00', 1),
(4, 'low', 540, 2700, 2160, 1, '09:00:00', '18:00:00', 1)
ON DUPLICATE KEY UPDATE
    `initial_response_minutes` = VALUES(`initial_response_minutes`),
    `resolution_minutes` = VALUES(`resolution_minutes`);

-- 7. Company Holidays
INSERT INTO `holidays` (`holiday_date`, `name`, `description`, `is_recurring`) VALUES
('2026-12-25', 'Christmas Day', 'Corporate winter holiday', 1),
('2027-01-01', 'New Year Day', 'New Year public holiday', 1)
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

-- 8. Development-Only Sample Users (Argon2id hashes)
INSERT INTO `users` (
    `id`, `employee_id`, `full_name`, `email`, `phone`, `department_id`, `role_id`,
    `password_hash`, `status`, `must_change_password`
) VALUES
(1, 'EMP-0001', 'Alex Mercer', 'admin@company.local', '+1-555-0101', 1, 1,
 '$argon2id$v=19$m=65536,t=4,p=1$eGNVTG0vaEpDRnBjWDI1Vg$3y5Ebc84juk54v1jhzMsiukT0hDe1YabM2/emuH4VQI',
 'active', 1),
(2, 'EMP-0002', 'Jordan Rivera', 'support@company.local', '+1-555-0102', 1, 2,
 '$argon2id$v=19$m=65536,t=4,p=1$dFVUYVJPTDFveW9sSXBaVA$TaNKwgeHVQY6DayzSrWmvrTn+Ter18aeJChzLJTP/tQ',
 'active', 1),
(3, 'EMP-0003', 'Taylor Chen', 'staff@company.local', '+1-555-0103', 2, 3,
 '$argon2id$v=19$m=65536,t=4,p=1$VkJoSXBud0xMN3A4R1ROcA$rU6i+U3aljTSmyNKGpJcQDVEGDFV4Am5NInv5yqtDoo',
 'active', 1)
ON DUPLICATE KEY UPDATE `full_name` = VALUES(`full_name`), `role_id` = VALUES(`role_id`);

INSERT IGNORE INTO `password_history` (`id`, `user_id`, `password_hash`) VALUES
(1, 1, '$argon2id$v=19$m=65536,t=4,p=1$eGNVTG0vaEpDRnBjWDI1Vg$3y5Ebc84juk54v1jhzMsiukT0hDe1YabM2/emuH4VQI'),
(2, 2, '$argon2id$v=19$m=65536,t=4,p=1$dFVUYVJPTDFveW9sSXBaVA$TaNKwgeHVQY6DayzSrWmvrTn+Ter18aeJChzLJTP/tQ'),
(3, 3, '$argon2id$v=19$m=65536,t=4,p=1$VkJoSXBud0xMN3A4R1ROcA$rU6i+U3aljTSmyNKGpJcQDVEGDFV4Am5NInv5yqtDoo');

-- 9. Sample Equipment
INSERT INTO `equipment` (
    `id`, `equipment_code`, `name`, `equipment_type`, `brand`, `model`, `serial_number`,
    `assigned_user_id`, `department_id`, `office_location`, `purchase_date`, `warranty_expiry_date`,
    `equipment_condition`, `equipment_status`
) VALUES
(1, 'EQ-LAP-1001', 'Finance Workstation Laptop', 'laptop', 'Lenovo', 'ThinkPad T14 Gen 5', 'SN-LNV-8841201',
 3, 2, 'HQ Building A - Floor 2', '2025-03-15', '2028-03-15', 'good', 'assigned'),
(2, 'EQ-PRT-2001', 'Floor 2 Multifunction Laser Printer', 'printer', 'HP', 'LaserJet Enterprise M507', 'SN-HP-5521902',
 NULL, 2, 'HQ Building A - Floor 2', '2024-09-10', '2027-09-10', 'needs_inspection', 'available'),
(3, 'EQ-NET-3001', 'Core Distribution Switch A3', 'network_device', 'Cisco', 'Catalyst 9300-24P', 'SN-CSC-9930110',
 NULL, 1, 'HQ Building A - Server Room 3B', '2025-01-20', '2030-01-20', 'good', 'available')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

-- 10. Sample Ticket
INSERT INTO `tickets` (
    `id`, `ticket_number`, `subject`, `description`, `category_id`, `equipment_id`, `equipment_name`,
    `office_location`, `room_number`, `priority`, `status`, `submitted_by`, `assigned_to`,
    `sla_response_due_at`, `sla_resolution_due_at`
) VALUES
(1, 'TKT-2026-00001', 'Paper jam sensor warning on Floor 2 Printer',
 'The multifunction printer on Floor 2 intermittently reports a Tray 2 jam even when no paper is stuck.',
 4, 2, 'Floor 2 Multifunction Laser Printer', 'HQ Building A - Floor 2', 'Room 204',
 'medium', 'assigned', 3, 2,
 DATE_ADD(UTC_TIMESTAMP(), INTERVAL 4 HOUR), DATE_ADD(UTC_TIMESTAMP(), INTERVAL 18 HOUR))
ON DUPLICATE KEY UPDATE `subject` = VALUES(`subject`);

INSERT IGNORE INTO `ticket_history` (`id`, `ticket_id`, `user_id`, `action`, `field_name`, `old_value`, `new_value`, `notes`) VALUES
(1, 1, 3, 'ticket_created', NULL, NULL, 'open', 'Initial ticket submission'),
(2, 1, 1, 'ticket_assigned', 'assigned_to', NULL, '2', 'Assigned to Jordan Rivera (IT Support)');
