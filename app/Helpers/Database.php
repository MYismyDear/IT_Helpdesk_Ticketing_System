<?php

declare(strict_types=1);

namespace App\Helpers;

use PDO;
use PDOException;
use RuntimeException;

/**
 * Managed PDO database connection singleton with strict prepared statements and UTC session timezone.
 */
final class Database
{
    private static ?PDO $instance = null;

    private function __construct()
    {
    }

    public static function connection(): PDO
    {
        if (self::$instance instanceof PDO) {
            return self::$instance;
        }

        $driver = (string) Config::get('database.driver', 'mysql');
        $host = (string) Config::get('database.host', '127.0.0.1');
        $port = (int) Config::get('database.port', 3306);
        $database = (string) Config::get('database.database', 'it_helpdesk');
        $username = (string) Config::get('database.username', '');
        $password = (string) Config::get('database.password', '');
        $charset = (string) Config::get('database.charset', 'utf8mb4');
        /** @var array<int, mixed> $options */
        $options = (array) Config::get('database.options', []);

        $dsn = sprintf('%s:host=%s;port=%d;dbname=%s;charset=%s', $driver, $host, $port, $database, $charset);

        try {
            $pdo = new PDO($dsn, $username, $password, $options);
            $pdo->exec("SET time_zone = '+00:00'");
            self::$instance = $pdo;
        } catch (PDOException $e) {
            error_log('Database connection failure: ' . $e->getMessage());
            throw new RuntimeException('Unable to establish a database connection.');
        }

        return self::$instance;
    }

    public static function reset(): void
    {
        self::$instance = null;
    }
}
