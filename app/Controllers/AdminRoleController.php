<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Auth;
use App\Helpers\Request;
use App\Helpers\Response;
use App\Helpers\Session;
use App\Helpers\View;
use App\Repositories\RoleRepository;
use App\Services\AuditLogService;

/**
 * Administrator role permission matrix controller.
 */
final class AdminRoleController
{
    private RoleRepository $roles;
    private AuditLogService $audit;

    public function __construct(?RoleRepository $roles = null, ?AuditLogService $audit = null)
    {
        $this->roles = $roles ?? new RoleRepository();
        $this->audit = $audit ?? new AuditLogService();
    }

    public function index(Request $request): void
    {
        $roles = $this->roles->allRoles();
        $permissions = $this->roles->allPermissions();
        $rolePermMap = [];
        foreach ($roles as $role) {
            $rolePermMap[(int) $role['id']] = $this->roles->getRolePermissionIds((int) $role['id']);
        }

        Response::html(View::render('admin/roles/index', [
            'pageTitle' => 'Roles & Permissions',
            'roles' => $roles,
            'permissions' => $permissions,
            'rolePermMap' => $rolePermMap,
        ]));
    }

    public function updatePermissions(Request $request): void
    {
        $roleId = $request->paramInt('id');
        $role = $this->roles->findById($roleId);
        if ($role === null) {
            Response::abort(404, 'Role not found.');
            return;
        }

        $rawIds = $_POST['permission_ids'] ?? [];
        $permIds = is_array($rawIds) ? array_map('intval', $rawIds) : [];
        $this->roles->syncRolePermissions($roleId, $permIds);

        $this->audit->log('role_permissions_updated', 'role', $roleId, 'success', [
            'role_slug' => $role['slug'],
            'permission_count' => count($permIds),
        ], Auth::id(), $request);

        Session::flash('success', 'Permissions updated for role: ' . $role['name']);
        Response::redirect('/admin/roles');
    }
}
