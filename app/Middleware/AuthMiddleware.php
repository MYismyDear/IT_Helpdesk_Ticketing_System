<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Helpers\Auth;
use App\Helpers\Database;
use App\Helpers\Request;
use App\Helpers\Response;
use App\Helpers\Session;
use PDO;

/**
 * Validates authenticated user session against live database status and loads RBAC permissions.
 */
final class AuthMiddleware
{
    public function handle(Request $request, callable $next): void
    {
        $userId = (int) Session::get('auth_user_id', 0);
        if ($userId <= 0) {
            Auth::clear();
            if ($request->isAjax()) {
                Response::json(['error' => 'Authentication required.'], 401);
                return;
            }
            Session::flash('warning', 'Please sign in to access that page.');
            Response::redirect('/login');
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT u.*, r.slug AS role_slug, r.name AS role_name, d.name AS department_name
             FROM users u
             INNER JOIN roles r ON r.id = u.role_id
             INNER JOIN departments d ON d.id = u.department_id
             WHERE u.id = :id
             LIMIT 1'
        );
        $stmt->execute([':id' => $userId]);
        $user = $stmt->fetch();

        if (!is_array($user) || $user['status'] !== 'active') {
            Session::destroy();
            Auth::clear();
            if ($request->isAjax()) {
                Response::json(['error' => 'Account session is no longer valid.'], 401);
                return;
            }
            Session::start($request->isHttps());
            Session::flash('danger', 'Your account session is inactive or locked. Please sign in again.');
            Response::redirect('/login');
        }

        $permStmt = $pdo->prepare(
            'SELECT p.slug
             FROM permissions p
             INNER JOIN role_permissions rp ON rp.permission_id = p.id
             WHERE rp.role_id = :role_id'
        );
        $permStmt->execute([':role_id' => (int) $user['role_id']]);
        $permissions = $permStmt->fetchAll(PDO::FETCH_COLUMN);

        Auth::setUser($user, array_map('strval', $permissions));

        $path = $request->path();
        if ((int) $user['must_change_password'] === 1 && !in_array($path, ['/profile/password', '/logout'], true)) {
            if ($request->isAjax()) {
                Response::json(['error' => 'Password change required before proceeding.'], 403);
                return;
            }
            Session::flash('warning', 'For security reasons, you must change your temporary password before continuing.');
            Response::redirect('/profile/password');
        }

        $next($request);
    }
}
