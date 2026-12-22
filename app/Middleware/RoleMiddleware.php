<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Helpers\Auth;
use App\Helpers\Request;
use App\Helpers\Response;
use App\Services\AuditLogService;

/**
 * Enforces server-side RBAC role or permission checks on protected routes.
 */
final class RoleMiddleware
{
    public function __construct(
        private readonly string $requirement
    ) {
    }

    public function handle(Request $request, callable $next): void
    {
        if (!Auth::check()) {
            Response::abort(403);
            return;
        }

        $allowed = false;
        $parts = array_map('trim', explode('|', $this->requirement));
        foreach ($parts as $item) {
            if ($item === '') {
                continue;
            }
            if (str_starts_with($item, 'perm:')) {
                $perm = substr($item, 5);
                if (Auth::can($perm)) {
                    $allowed = true;
                    break;
                }
            } elseif (Auth::role() === $item) {
                $allowed = true;
                break;
            }
        }

        if (!$allowed) {
            (new AuditLogService())->log(
                'rbac_access_denied',
                'route',
                $request->path(),
                'denied',
                ['required' => $this->requirement, 'role' => Auth::role()],
                Auth::id(),
                $request
            );
            Response::abort(403, 'You are not authorized to perform this action.');
            return;
        }

        $next($request);
    }
}
