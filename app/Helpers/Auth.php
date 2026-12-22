<?php

declare(strict_types=1);

namespace App\Helpers;

/**
 * Request-scoped authenticated user context populated by AuthMiddleware.
 */
final class Auth
{
    /** @var array<string, mixed>|null */
    private static ?array $user = null;

    /** @var array<int, string> */
    private static array $permissions = [];

    /**
     * @param array<string, mixed>|null $user
     * @param array<int, string> $permissions
     */
    public static function setUser(?array $user, array $permissions = []): void
    {
        self::$user = $user;
        self::$permissions = $permissions;
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function user(): ?array
    {
        return self::$user;
    }

    public static function check(): bool
    {
        return self::$user !== null;
    }

    public static function id(): int
    {
        return self::$user !== null ? (int) self::$user['id'] : 0;
    }

    public static function role(): string
    {
        return self::$user !== null ? (string) (self::$user['role_slug'] ?? '') : '';
    }

    public static function isAdmin(): bool
    {
        return self::role() === 'admin';
    }

    public static function isItSupport(): bool
    {
        return self::role() === 'it_support';
    }

    public static function isEmployee(): bool
    {
        return self::role() === 'employee';
    }

    public static function can(string $permissionSlug): bool
    {
        if (self::$user === null) {
            return false;
        }
        return in_array($permissionSlug, self::$permissions, true);
    }

    public static function clear(): void
    {
        self::$user = null;
        self::$permissions = [];
    }
}
