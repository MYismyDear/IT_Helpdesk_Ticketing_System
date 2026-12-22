<?php

declare(strict_types=1);

return [
    'name' => $_ENV['APP_NAME'] ?? 'Enterprise IT Helpdesk',
    'env' => $_ENV['APP_ENV'] ?? 'production',
    'debug' => filter_var($_ENV['APP_DEBUG'] ?? false, FILTER_VALIDATE_BOOLEAN),
    'url' => rtrim((string) ($_ENV['APP_URL'] ?? 'http://localhost:8080'), '/'),
    'timezone' => $_ENV['APP_TIMEZONE'] ?? 'UTC',
    'root_path' => dirname(__DIR__),
    'storage_path' => dirname(__DIR__) . '/storage',
    'uploads_path' => dirname(__DIR__) . '/' . ltrim((string) ($_ENV['UPLOAD_STORAGE_PATH'] ?? 'storage/uploads'), '/'),
];
