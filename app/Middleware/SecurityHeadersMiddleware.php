<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Helpers\Config;
use App\Helpers\Request;

/**
 * Emits centralized HTTP security headers and a cryptographically random per-response CSP nonce.
 */
final class SecurityHeadersMiddleware
{
    public function handle(Request $request, callable $next): void
    {
        $nonce = base64_encode(random_bytes(16));
        $GLOBALS['csp_nonce'] = $nonce;

        if (!headers_sent()) {
            header('X-Content-Type-Options: ' . (string) Config::get('security.headers.x_content_type_options', 'nosniff'));
            header('X-Frame-Options: ' . (string) Config::get('security.headers.x_frame_options', 'DENY'));
            header('Referrer-Policy: ' . (string) Config::get('security.headers.referrer_policy', 'strict-origin-when-cross-origin'));
            header('Permissions-Policy: ' . (string) Config::get('security.headers.permissions_policy', 'camera=(), microphone=(), geolocation=(), payment=()'));
            header_remove('X-Powered-By');

            $csp = implode('; ', [
                "default-src 'self'",
                "script-src 'self' 'nonce-{$nonce}'",
                "style-src 'self' 'nonce-{$nonce}'",
                "img-src 'self' data:",
                "font-src 'self'",
                "connect-src 'self'",
                "object-src 'none'",
                "base-uri 'self'",
                "form-action 'self'",
                "frame-ancestors 'none'",
            ]);
            header('Content-Security-Policy: ' . $csp);

            if ($request->isHttps()) {
                $maxAge = (int) Config::get('security.headers.hsts_max_age', 31536000);
                header("Strict-Transport-Security: max-age={$maxAge}");
            }
        }

        $next($request);
    }
}
