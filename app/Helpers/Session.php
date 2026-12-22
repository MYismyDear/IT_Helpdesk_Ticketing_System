<?php

declare(strict_types=1);

namespace App\Helpers;

/**
 * Hardened server-side PHP session manager with idle timeout and fixation protection.
 */
final class Session
{
    public static function start(bool $isHttps = false): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            self::enforceTimeout();
            return;
        }

        if (PHP_SAPI === 'cli') {
            if (!isset($_SESSION)) {
                $_SESSION = [];
            }
            return;
        }

        $name = (string) Config::get('security.session.name', 'HELPDESK_SESSID');
        $lifetime = (int) Config::get('security.session.lifetime', 1800);
        $secure = (bool) Config::get('security.session.cookie_secure', false) || $isHttps;
        $sameSite = (string) Config::get('security.session.cookie_samesite', 'Lax');

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.cookie_httponly', '1');
        ini_set('session.gc_maxlifetime', (string) $lifetime);

        session_name($name);
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'domain' => '',
            'secure' => $secure,
            'httponly' => true,
            'samesite' => $sameSite,
        ]);

        session_start();
        self::enforceTimeout();
    }

    private static function enforceTimeout(): void
    {
        $lifetime = (int) Config::get('security.session.lifetime', 1800);
        $now = time();
        $lastActivity = $_SESSION['_last_activity'] ?? null;

        if (is_int($lastActivity) && ($now - $lastActivity) > $lifetime) {
            self::destroy();
            if (PHP_SAPI !== 'cli' && session_status() !== PHP_SESSION_ACTIVE) {
                session_start();
            }
            $_SESSION['_flash']['warning'] = 'Your session expired due to inactivity. Please sign in again.';
        }

        $_SESSION['_last_activity'] = $now;
    }

    public static function regenerate(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        $_SESSION['_last_activity'] = time();
    }

    public static function destroy(): void
    {
        $_SESSION = [];

        if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_ACTIVE) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                [
                    'expires' => time() - 42000,
                    'path' => $params['path'] ?: '/',
                    'domain' => $params['domain'] ?: '',
                    'secure' => (bool) $params['secure'],
                    'httponly' => (bool) $params['httponly'],
                    'samesite' => $params['samesite'] ?: 'Lax',
                ]
            );
            session_destroy();
        }
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function has(string $key): bool
    {
        return array_key_exists($key, $_SESSION ?? []);
    }

    public static function remove(string $key): void
    {
        unset($_SESSION[$key]);
    }

    public static function flash(string $type, string $message): void
    {
        $_SESSION['_flash'][$type] = $message;
    }

    /**
     * @return array<string, string>
     */
    public static function consumeFlashes(): array
    {
        $flashes = $_SESSION['_flash'] ?? [];
        unset($_SESSION['_flash']);
        return is_array($flashes) ? $flashes : [];
    }
}
