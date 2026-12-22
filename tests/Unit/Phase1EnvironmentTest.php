<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Helpers\Config;
use App\Helpers\Database;
use Dotenv\Dotenv;
use PDO;
use PHPUnit\Framework\TestCase;

final class Phase1EnvironmentTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        $rootPath = dirname(__DIR__, 2);
        if (is_file($rootPath . '/.env')) {
            Dotenv::createImmutable($rootPath)->safeLoad();
        }
        Config::setConfigDir($rootPath . '/config');
        Database::reset();
    }

    public function testPhpVersionIsAtLeast86(): void
    {
        $this->assertTrue(
            version_compare(PHP_VERSION, '8.6.0', '>='),
            'Expected PHP 8.6.0 or higher, got ' . PHP_VERSION
        );
    }

    public function testRequiredPhpExtensionsAreLoaded(): void
    {
        $required = [
            'PDO',
            'pdo_mysql',
            'mbstring',
            'openssl',
            'fileinfo',
            'session',
            'filter',
            'sodium',
            'intl',
            'json',
            'curl',
            'tokenizer',
        ];

        foreach ($required as $extension) {
            $this->assertTrue(
                extension_loaded($extension),
                "Required PHP extension '{$extension}' is not loaded."
            );
        }
    }

    public function testPdoConnectionAndSchemaTablesExist(): void
    {
        $pdo = Database::connection();
        $this->assertInstanceOf(PDO::class, $pdo);
        $this->assertFalse((bool) $pdo->getAttribute(PDO::ATTR_EMULATE_PREPARES));

        $expectedTables = [
            'roles',
            'permissions',
            'role_permissions',
            'departments',
            'users',
            'password_history',
            'ticket_categories',
            'equipment',
            'tickets',
            'ticket_comments',
            'ticket_attachments',
            'ticket_history',
            'maintenance_records',
            'notifications',
            'audit_logs',
            'login_attempts',
            'sla_rules',
            'holidays',
        ];

        $stmt = $pdo->query('SHOW TABLES');
        $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);

        foreach ($expectedTables as $table) {
            $this->assertContains($table, $tables, "Missing database table: {$table}");
        }
    }

    public function testSeededDataIsPresent(): void
    {
        $pdo = Database::connection();

        $rolesCount = (int) $pdo->query('SELECT COUNT(*) FROM roles')->fetchColumn();
        $categoriesCount = (int) $pdo->query('SELECT COUNT(*) FROM ticket_categories')->fetchColumn();
        $slaCount = (int) $pdo->query('SELECT COUNT(*) FROM sla_rules')->fetchColumn();
        $usersCount = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();

        $this->assertSame(3, $rolesCount);
        $this->assertSame(10, $categoriesCount);
        $this->assertSame(4, $slaCount);
        $this->assertGreaterThanOrEqual(3, $usersCount);
    }
}
