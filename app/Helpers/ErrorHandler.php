<?php

declare(strict_types=1);

namespace App\Helpers;

use ErrorException;
use Throwable;

/**
 * Production-safe exception and error handler that logs diagnostics privately without leaking internals.
 */
final class ErrorHandler
{
    public static function register(): void
    {
        ini_set('display_errors', '0');
        ini_set('display_startup_errors', '0');
        ini_set('log_errors', '1');
        error_reporting(E_ALL);

        set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
            if (!(error_reporting() & $severity)) {
                return false;
            }
            throw new ErrorException($message, 0, $severity, $file, $line);
        });

        set_exception_handler(static function (Throwable $e): void {
            self::logThrowable($e);
            if (!headers_sent()) {
                Response::abort(500);
            }
        });
    }

    public static function logThrowable(Throwable $e): void
    {
        $logDir = (string) Config::get('app.storage_path', dirname(__DIR__, 2) . '/storage') . '/logs';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0750, true);
        }

        $entry = sprintf(
            "[%s] %s: %s in %s:%d\n",
            gmdate('Y-m-d\TH:i:s\Z'),
            $e::class,
            $e->getMessage(),
            $e->getFile(),
            $e->getLine()
        );

        @file_put_contents($logDir . '/app.log', $entry, FILE_APPEND | LOCK_EX);
        error_log(trim($entry));
    }
}
