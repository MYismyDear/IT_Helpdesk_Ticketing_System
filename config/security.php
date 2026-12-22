<?php

declare(strict_types=1);

return [
    'session' => [
        'name' => 'HELPDESK_SESSID',
        'lifetime' => (int) ($_ENV['SESSION_LIFETIME'] ?? 1800),
        'cookie_httponly' => true,
        'cookie_secure' => filter_var($_ENV['SESSION_SECURE'] ?? false, FILTER_VALIDATE_BOOLEAN),
        'cookie_samesite' => (string) ($_ENV['SESSION_SAMESITE'] ?? 'Lax'),
        'use_strict_mode' => true,
        'use_only_cookies' => true,
    ],
    'csrf' => [
        'token_length' => 32,
        'ttl' => (int) ($_ENV['CSRF_TOKEN_TTL'] ?? 3600),
    ],
    'password' => [
        'min_length' => 12,
        'history_count' => 5,
        'algo' => defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT,
    ],
    'rate_limit' => [
        'login_max_attempts' => (int) ($_ENV['LOGIN_MAX_ATTEMPTS'] ?? 5),
        'login_lockout_seconds' => (int) ($_ENV['LOGIN_LOCKOUT_SECONDS'] ?? 900),
    ],
    'uploads' => [
        'max_bytes' => (int) ($_ENV['UPLOAD_MAX_BYTES'] ?? 5242880),
        'allowed_extensions' => ['jpg', 'jpeg', 'png', 'pdf'],
        'allowed_mime_map' => [
            'jpg' => ['image/jpeg'],
            'jpeg' => ['image/jpeg'],
            'png' => ['image/png'],
            'pdf' => ['application/pdf'],
        ],
    ],
    'headers' => [
        'x_content_type_options' => 'nosniff',
        'x_frame_options' => 'DENY',
        'referrer_policy' => 'strict-origin-when-cross-origin',
        'permissions_policy' => 'camera=(), microphone=(), geolocation=(), payment=()',
        'hsts_max_age' => 31536000,
    ],
];
