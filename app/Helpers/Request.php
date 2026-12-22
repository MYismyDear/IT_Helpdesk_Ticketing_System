<?php

declare(strict_types=1);

namespace App\Helpers;

/**
 * Encapsulates the incoming HTTP request.
 */
final class Request
{
    /** @param array<string, string> $routeParams */
    public function __construct(
        private array $routeParams = []
    ) {
    }

    public function method(): string
    {
        $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        if ($method === 'POST' && isset($_POST['_method'])) {
            $override = strtoupper(trim((string) $_POST['_method']));
            if (in_array($override, ['PUT', 'PATCH', 'DELETE'], true)) {
                return $override;
            }
        }
        return $method;
    }

    public function path(): string
    {
        $raw = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
        $path = is_string($raw) ? $raw : '/';
        $normalized = '/' . trim($path, '/');
        return $normalized === '/' ? '/' : rtrim($normalized, '/');
    }

    public function isHttps(): bool
    {
        if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
            return true;
        }
        return ((int) ($_SERVER['SERVER_PORT'] ?? 80)) === 443;
    }

    public function query(string $key, mixed $default = null): mixed
    {
        return $_GET[$key] ?? $default;
    }

    public function input(string $key, mixed $default = null): mixed
    {
        return $_POST[$key] ?? $_GET[$key] ?? $default;
    }

    public function string(string $key, string $default = ''): string
    {
        $val = $this->input($key, $default);
        return is_scalar($val) ? trim((string) $val) : $default;
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonBody(): array
    {
        $raw = file_get_contents('php://input');
        if (!is_string($raw) || trim($raw) === '') {
            return [];
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }

    public function header(string $name, ?string $default = null): ?string
    {
        $key = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
        $val = $_SERVER[$key] ?? null;
        return is_string($val) ? $val : $default;
    }

    public function ip(): string
    {
        $addr = (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
        return filter_var($addr, FILTER_VALIDATE_IP) !== false ? $addr : '0.0.0.0';
    }

    public function userAgent(): string
    {
        return mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? 'unknown'), 0, 255);
    }

    public function isAjax(): bool
    {
        $requestedWith = strtolower((string) ($this->header('X-Requested-With') ?? ''));
        $accept = strtolower((string) ($this->header('Accept') ?? ''));
        return $requestedWith === 'xmlhttprequest' || str_contains($accept, 'application/json') || str_starts_with($this->path(), '/api/');
    }

    /**
     * @return array<string, mixed>|null
     */
    public function file(string $key): ?array
    {
        $file = $_FILES[$key] ?? null;
        return is_array($file) ? $file : null;
    }

    /**
     * @param array<string, string> $params
     */
    public function setRouteParams(array $params): void
    {
        $this->routeParams = $params;
    }

    public function param(string $key, mixed $default = null): mixed
    {
        return $this->routeParams[$key] ?? $default;
    }

    public function paramInt(string $key): int
    {
        $val = $this->routeParams[$key] ?? '';
        if (!preg_match('/^\d+$/', (string) $val)) {
            return 0;
        }
        return (int) $val;
    }
}
