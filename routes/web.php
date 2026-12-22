<?php

declare(strict_types=1);

use App\Helpers\Config;
use App\Helpers\Database;
use App\Helpers\Response;
use App\Helpers\Router;
use App\Middleware\AuthMiddleware;
use App\Middleware\RoleMiddleware;

return static function (Router $router): void {
    // Health endpoint
    $router->add('GET', '/health', static function (): void {
        $requiredExtensions = [
            'PDO', 'pdo_mysql', 'mbstring', 'openssl', 'fileinfo',
            'session', 'filter', 'sodium', 'intl', 'json', 'curl', 'tokenizer',
        ];
        $missingExtensions = array_values(array_filter(
            $requiredExtensions,
            static fn (string $ext): bool => !extension_loaded($ext)
        ));

        $dbStatus = 'disconnected';
        $mysqlVersion = null;
        $tableCount = 0;

        try {
            $pdo = Database::connection();
            $mysqlVersion = (string) $pdo->query('SELECT VERSION()')->fetchColumn();
            $tableCount = (int) $pdo->query(
                'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE()'
            )->fetchColumn();
            $dbStatus = 'connected';
        } catch (\Throwable) {
            Response::json([
                'status' => 'degraded',
                'php_version' => PHP_VERSION,
                'missing_extensions' => $missingExtensions,
                'database' => ['status' => $dbStatus, 'version' => null, 'tables' => 0],
                'timestamp_utc' => gmdate('c'),
            ], 503);
            return;
        }

        Response::json([
            'status' => ($missingExtensions === []) ? 'ok' : 'degraded',
            'php_version' => PHP_VERSION,
            'missing_extensions' => $missingExtensions,
            'database' => [
                'status' => $dbStatus,
                'version' => $mysqlVersion,
                'tables' => $tableCount,
            ],
            'timestamp_utc' => gmdate('c'),
        ], $missingExtensions === [] ? 200 : 503);
    });

    // Public & Authentication routes
    $router->add('GET', '/', 'DashboardController@home');
    $router->add('GET', '/login', 'AuthController@showLogin');
    $router->add('POST', '/login', 'AuthController@login');
    $router->add('GET', '/register', 'AuthController@showRegister');
    $router->add('POST', '/register', 'AuthController@register');
    $router->add('GET', '/forgot-password', 'AuthController@showForgotPassword');
    $router->add('POST', '/forgot-password', 'AuthController@sendResetLink');
    $router->add('GET', '/reset-password', 'AuthController@showResetPassword');
    $router->add('POST', '/reset-password', 'AuthController@resetPassword');
    $router->add('GET', '/accept-invite', 'AuthController@showAcceptInvite');
    $router->add('POST', '/accept-invite', 'AuthController@acceptInvite');

    // Authenticated routes
    $auth = [AuthMiddleware::class];
    $router->add('POST', '/logout', 'AuthController@logout', $auth);
    $router->add('GET', '/dashboard', 'DashboardController@index', $auth);

    // Profile & Password
    $router->add('GET', '/profile', 'ProfileController@showProfile', $auth);
    $router->add('POST', '/profile', 'ProfileController@updateProfile', $auth);
    $router->add('POST', '/account/language', 'ProfileController@updateLanguage', $auth);
    $router->add('GET', '/profile/password', 'ProfileController@showChangePassword', $auth);
    $router->add('POST', '/profile/password', 'ProfileController@updatePassword', $auth);

    // Notifications
    $router->add('GET', '/notifications', 'NotificationController@index', $auth);
    $router->add('POST', '/notifications/read-all', 'NotificationController@markAllRead', $auth);
    $router->add('POST', '/notifications/{id}/read', 'NotificationController@markRead', $auth);

    // Tickets
    $router->add('GET', '/tickets', 'TicketController@index', $auth);
    $router->add('GET', '/tickets/create', 'TicketController@create', $auth);
    $router->add('POST', '/tickets', 'TicketController@store', $auth);
    $router->add('GET', '/tickets/{id}', 'TicketController@show', $auth);
    $router->add('POST', '/tickets/{id}/edit', 'TicketController@updateOwner', $auth);
    $router->add('POST', '/tickets/{id}/assign', 'TicketController@assign', [
        AuthMiddleware::class,
        RoleMiddleware::class . ':admin|it_support',
    ]);
    $router->add('POST', '/tickets/{id}/status', 'TicketController@updateStatus', [
        AuthMiddleware::class,
        RoleMiddleware::class . ':admin|it_support',
    ]);
    $router->add('POST', '/tickets/{id}/close', 'TicketController@confirmClose', $auth);
    $router->add('POST', '/tickets/{id}/reopen', 'TicketController@reopen', $auth);
    $router->add('POST', '/tickets/{id}/comments', 'TicketController@addComment', $auth);
    $router->add('GET', '/attachments/{id}/download', 'TicketController@downloadAttachment', $auth);

    // Equipment
    $router->add('GET', '/equipment', 'EquipmentController@index', $auth);
    $router->add('GET', '/equipment/create', 'EquipmentController@create', [
        AuthMiddleware::class,
        RoleMiddleware::class . ':perm:equipment.manage',
    ]);
    $router->add('POST', '/equipment', 'EquipmentController@store', [
        AuthMiddleware::class,
        RoleMiddleware::class . ':perm:equipment.manage',
    ]);
    $router->add('GET', '/equipment/{id}', 'EquipmentController@show', $auth);
    $router->add('GET', '/equipment/{id}/edit', 'EquipmentController@edit', [
        AuthMiddleware::class,
        RoleMiddleware::class . ':perm:equipment.manage',
    ]);
    $router->add('POST', '/equipment/{id}', 'EquipmentController@update', [
        AuthMiddleware::class,
        RoleMiddleware::class . ':perm:equipment.manage',
    ]);
    $router->add('POST', '/equipment/{id}/maintenance', 'EquipmentController@addMaintenance', [
        AuthMiddleware::class,
        RoleMiddleware::class . ':perm:equipment.maintenance',
    ]);

    // Reports (Admin & Authorized IT Support)
    $router->add('GET', '/reports', 'ReportController@index', [
        AuthMiddleware::class,
        RoleMiddleware::class . ':perm:reports.view',
    ]);
    $router->add('GET', '/reports/export', 'ReportController@export', [
        AuthMiddleware::class,
        RoleMiddleware::class . ':perm:reports.view',
    ]);

    // Administration (Admin Only)
    $adminOnly = [AuthMiddleware::class, RoleMiddleware::class . ':admin'];
    $router->add('GET', '/admin/users', 'AdminUserController@index', $adminOnly);
    $router->add('GET', '/admin/users/create', 'AdminUserController@create', $adminOnly);
    $router->add('POST', '/admin/users', 'AdminUserController@store', $adminOnly);
    $router->add('GET', '/admin/users/{id}/edit', 'AdminUserController@edit', $adminOnly);
    $router->add('POST', '/admin/users/{id}', 'AdminUserController@update', $adminOnly);
    $router->add('POST', '/admin/users/{id}/reset-password', 'AdminUserController@resetPassword', $adminOnly);

    $router->add('GET', '/admin/departments', 'AdminDepartmentController@index', $adminOnly);
    $router->add('POST', '/admin/departments', 'AdminDepartmentController@store', $adminOnly);
    $router->add('POST', '/admin/departments/{id}', 'AdminDepartmentController@update', $adminOnly);

    $router->add('GET', '/admin/roles', 'AdminRoleController@index', $adminOnly);
    $router->add('POST', '/admin/roles/{id}/permissions', 'AdminRoleController@updatePermissions', $adminOnly);

    $router->add('GET', '/admin/settings', 'AdminSettingsController@index', $adminOnly);
    $router->add('POST', '/admin/settings/categories', 'AdminSettingsController@storeCategory', $adminOnly);
    $router->add('POST', '/admin/settings/sla', 'AdminSettingsController@updateSla', $adminOnly);
    $router->add('POST', '/admin/settings/holidays', 'AdminSettingsController@storeHoliday', $adminOnly);
    $router->add('POST', '/admin/settings/holidays/{id}/delete', 'AdminSettingsController@deleteHoliday', $adminOnly);
    $router->add('POST', '/admin/settings/sla-check', 'AdminSettingsController@runSlaCheck', $adminOnly);

    $router->add('GET', '/admin/audit-logs', 'AdminAuditController@index', [
        AuthMiddleware::class,
        RoleMiddleware::class . ':perm:audit.view',
    ]);
};
