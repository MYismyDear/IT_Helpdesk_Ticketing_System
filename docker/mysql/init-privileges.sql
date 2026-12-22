-- Enforce least-privilege DML permissions for the application runtime account
REVOKE ALL PRIVILEGES, GRANT OPTION FROM 'helpdesk_app'@'%';
GRANT SELECT, INSERT, UPDATE, DELETE, LOCK TABLES ON `it_helpdesk`.* TO 'helpdesk_app'@'%';
FLUSH PRIVILEGES;
