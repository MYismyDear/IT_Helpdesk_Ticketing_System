<?php

declare(strict_types=1);

namespace App\Helpers;

/**
 * Encapsulates HTTP response sending for HTML, JSON, redirects, and secure file downloads.
 */
final class Response
{
    public static function html(string $content, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: text/html; charset=utf-8');
        echo $content;
    }

    /**
     * @param array<string, mixed> $payload
     */
    public static function json(array $payload, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    }

    public static function redirect(string $url, int $status = 302): never
    {
        // Prevent open redirects: allow only relative paths starting with single '/'
        if (!str_starts_with($url, '/') || str_starts_with($url, '//')) {
            $url = '/';
        }
        http_response_code($status);
        header('Location: ' . $url);
        exit;
    }

    public static function downloadFile(string $absolutePath, string $downloadName, string $mimeType): void
    {
        if (!is_file($absolutePath) || !is_readable($absolutePath)) {
            self::abort(404, 'Requested file could not be found.');
            return;
        }

        $safeName = preg_replace('/[^A-Za-z0-9._-]/', '_', basename($downloadName)) ?: 'attachment';
        $inlineAllowed = in_array($mimeType, ['image/jpeg', 'image/png', 'application/pdf'], true);
        $disposition = $inlineAllowed ? 'inline' : 'attachment';

        http_response_code(200);
        header('Content-Type: ' . $mimeType);
        header('Content-Length: ' . (string) filesize($absolutePath));
        header('Content-Disposition: ' . $disposition . '; filename="' . $safeName . '"');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store, max-age=0');
        readfile($absolutePath);
    }

    public static function abort(int $status, string $message = ''): void
    {
        http_response_code($status);
        $defaultMessages = [
            403 => 'You do not have permission to access this resource.',
            404 => 'The requested resource was not found.',
            429 => 'Too many requests. Please wait and try again later.',
            500 => 'An unexpected system error occurred. Please try again later.',
        ];
        $displayMessage = $message !== '' ? $message : ($defaultMessages[$status] ?? 'Request could not be processed.');

        $request = new Request();
        if ($request->isAjax()) {
            self::json(['error' => $displayMessage, 'status' => $status], $status);
            return;
        }

        $viewFile = match ($status) {
            403 => 'errors/403',
            404 => 'errors/404',
            default => 'errors/500',
        };
        $nonce = (string) ($GLOBALS['csp_nonce'] ?? '');
        $html = View::renderStandalone($viewFile, [
            'status' => $status,
            'message' => $displayMessage,
            'cspNonce' => $nonce,
        ]);
        self::html($html, $status);
    }
}
