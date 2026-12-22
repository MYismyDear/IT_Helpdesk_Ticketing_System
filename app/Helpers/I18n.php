<?php

declare(strict_types=1);

namespace App\Helpers;

/**
 * Lightweight UI localization helper supporting English ('en') and Traditional Chinese ('zh-Hant').
 */
final class I18n
{
    public const LOCALE_EN = 'en';
    public const LOCALE_ZH_HANT = 'zh-Hant';
    public const SUPPORTED = [self::LOCALE_EN, self::LOCALE_ZH_HANT];

    /** @var array<string, string>|null */
    private static ?array $zhHantMap = null;

    public static function locale(): string
    {
        $sessionLocale = Session::get('app_locale');
        if (is_string($sessionLocale) && in_array($sessionLocale, self::SUPPORTED, true)) {
            return $sessionLocale;
        }

        $cookieLocale = $_COOKIE['hd_locale'] ?? null;
        if (is_string($cookieLocale) && in_array($cookieLocale, self::SUPPORTED, true)) {
            return $cookieLocale;
        }

        return self::LOCALE_EN;
    }

    public static function isZhHant(): bool
    {
        return self::locale() === self::LOCALE_ZH_HANT;
    }

    public static function htmlLang(): string
    {
        return self::isZhHant() ? 'zh-Hant' : 'en';
    }

    public static function setLocale(string $locale, bool $isHttps = false): string
    {
        $normalized = in_array($locale, self::SUPPORTED, true) ? $locale : self::LOCALE_EN;
        Session::set('app_locale', $normalized);

        if (PHP_SAPI !== 'cli' && !headers_sent()) {
            setcookie('hd_locale', $normalized, [
                'expires' => time() + (180 * 86400),
                'path' => '/',
                'domain' => '',
                'secure' => $isHttps,
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }
        $_COOKIE['hd_locale'] = $normalized;

        return $normalized;
    }

    /**
     * @param array<string, string|int|float> $params
     */
    public static function t(string $text, array $params = []): string
    {
        $translated = $text;
        if (self::isZhHant()) {
            $map = self::zhHantMap();
            $translated = $map[$text] ?? $text;
        }

        if ($params !== []) {
            $replace = [];
            foreach ($params as $key => $val) {
                $replace[':' . $key] = (string) $val;
            }
            $translated = strtr($translated, $replace);
        }

        return $translated;
    }

    /**
     * @return array<string, string>
     */
    private static function zhHantMap(): array
    {
        if (self::$zhHantMap === null) {
            $path = dirname(__DIR__, 2) . '/config/lang_zh_hant.php';
            $loaded = is_file($path) ? require $path : [];
            self::$zhHantMap = is_array($loaded) ? $loaded : [];
        }

        return self::$zhHantMap;
    }

    public static function resetCache(): void
    {
        self::$zhHantMap = null;
    }
}
