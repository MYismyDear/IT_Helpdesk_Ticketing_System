<?php

declare(strict_types=1);

namespace App\Helpers;

/**
 * Synchronizer Token Pattern CSRF protection backed by cryptographically secure random bytes.
 */
final class Csrf
{
    private const SESSION_KEY = '_csrf_token';
    private const TIME_KEY = '_csrf_token_time';

    public static function token(): string
    {
        $ttl = (int) Config::get('security.csrf.ttl', 3600);
        $token = Session::get(self::SESSION_KEY);
        $issuedAt = Session::get(self::TIME_KEY);

        if (
            !is_string($token)
            || $token === ''
            || !is_int($issuedAt)
            || (time() - $issuedAt) > $ttl
        ) {
            return self::rotate();
        }

        return $token;
    }

    public static function rotate(): string
    {
        $bytes = max(32, (int) Config::get('security.csrf.token_length', 32));
        $token = bin2hex(random_bytes($bytes));
        Session::set(self::SESSION_KEY, $token);
        Session::set(self::TIME_KEY, time());
        return $token;
    }

    public static function validate(?string $submittedToken): bool
    {
        if (!is_string($submittedToken) || $submittedToken === '') {
            return false;
        }

        $storedToken = Session::get(self::SESSION_KEY);
        $issuedAt = Session::get(self::TIME_KEY);
        $ttl = (int) Config::get('security.csrf.ttl', 3600);

        if (!is_string($storedToken) || $storedToken === '' || !is_int($issuedAt)) {
            return false;
        }

        if ((time() - $issuedAt) > $ttl) {
            return false;
        }

        return hash_equals($storedToken, $submittedToken);
    }
}
