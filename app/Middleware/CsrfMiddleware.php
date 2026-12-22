<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Helpers\Csrf;
use App\Helpers\Request;
use App\Helpers\Response;
use App\Services\AuditLogService;

/**
 * Enforces Synchronizer Token Pattern CSRF verification on all state-changing HTTP requests.
 */
final class CsrfMiddleware
{
    private const STATE_CHANGING_METHODS = ['POST', 'PUT', 'PATCH', 'DELETE'];

    public function handle(Request $request, callable $next): void
    {
        $rawMethod = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        $method = $request->method();

        if (in_array($rawMethod, self::STATE_CHANGING_METHODS, true) || in_array($method, self::STATE_CHANGING_METHODS, true)) {
            $token = $_POST['_csrf_token'] ?? $request->header('X-CSRF-Token');
            if (!is_string($token) || !Csrf::validate($token)) {
                (new AuditLogService())->log(
                    'csrf_validation_failed',
                    'security',
                    $request->path(),
                    'denied',
                    ['method' => $method, 'path' => $request->path()],
                    null,
                    $request
                );
                Response::abort(403, 'Invalid or expired security token. Please refresh the page and try again.');
                return;
            }
        }

        $next($request);
    }
}
