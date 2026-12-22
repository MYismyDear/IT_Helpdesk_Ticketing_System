<?php

declare(strict_types=1);

namespace App\Helpers;

use RuntimeException;

/**
 * Centralized configuration loader backed by PHP config files.
 */
final class Config
{
    /** @var array<string, array<string, mixed>> */
    private static array $cache = [];

    private static string $configDir = '';

    public static function setConfigDir(string $dir): void
    {
        self::$configDir = rtrim($dir, '/\\');
        self::$cache = [];
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $parts = explode('.', $key);
        $file = array_shift($parts);

        if ($file === null || $file === '') {
            return $default;
        }

        if (!isset(self::$cache[$file])) {
            $baseDir = self::$configDir !== '' ? self::$configDir : dirname(__DIR__, 2) . '/config';
            $path = $baseDir . '/' . $file . '.php';
            if (!is_file($path)) {
                throw new RuntimeException("Configuration file not found: {$file}");
            }
            /** @var array<string, mixed> $loaded */
            $loaded = require $path;
            self::$cache[$file] = $loaded;
        }

        $value = self::$cache[$file];
        foreach ($parts as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }
            $value = $value[$segment];
        }

        return $value;
    }

    public static function clear(): void
    {
        self::$cache = [];
    }
}
