<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Auth;
use App\Helpers\Request;
use App\Helpers\Response;
use App\Helpers\Session;
use App\Helpers\View;
use App\Repositories\DepartmentRepository;
use App\Repositories\RoleRepository;
use App\Repositories\UserRepository;
use App\Services\UserService;

/**
 * Administrator user lifecycle management controller.
 */
final class AdminUserController
{
    private UserRepository $users;
    private RoleRepository $roles;
    private DepartmentRepository $departments;
    private UserService $userService;

    public function __construct(
        ?UserRepository $users = null,
        ?RoleRepository $roles = null,
        ?DepartmentRepository $departments = null,
        ?UserService $userService = null
    ) {
        $this->users = $users ?? new UserRepository();
        $this->roles = $roles ?? new RoleRepository();
        $this->departments = $departments ?? new DepartmentRepository();
        $this->userService = $userService ?? new UserService();
    }

    public function index(Request $request): void
    {
        $page = max(1, (int) $request->query('page', 1));
        $filters = [
            'search' => $request->query('search', ''),
            'role_id' => $request->query('role_id', ''),
            'department_id' => $request->query('department_id', ''),
            'status' => $request->query('status', ''),
        ];

        $result = $this->users->paginate($filters, $page, 15);
        $totalPages = max(1, (int) ceil($result['total'] / 15));

        Response::html(View::render('admin/users/index', [
            'pageTitle' => 'User Management',
            'users' => $result['rows'],
            'total' => $result['total'],
            'page' => $page,
            'totalPages' => $totalPages,
            'filters' => $filters,
            'roles' => $this->roles->allRoles(),
            'departments' => $this->departments->all(),
        ]));
    }

    public function create(Request $request): void
    {
        Response::html(View::render('admin/users/form', [
            'pageTitle' => 'Invite User',
            'mode' => 'create',
            'targetUser' => null,
            'roles' => $this->roles->allRoles(),
            'departments' => $this->departments->all(true),
        ]));
    }

    public function store(Request $request): void
    {
        $result = $this->userService->createInvitedUser($_POST, Auth::id(), $request);
        if (!$result['ok']) {
            Session::flash('danger', (string) ($result['error'] ?? 'Could not create user.'));
            Response::redirect('/admin/users/create');
        }

        Session::flash(
            'success',
            'User account invited. One-time account setup link: ' . (string) ($result['setup_url'] ?? '')
        );
        Response::redirect('/admin/users');
    }

    public function edit(Request $request): void
    {
        $id = $request->paramInt('id');
        $targetUser = $id > 0 ? $this->users->findById($id) : null;
        if ($targetUser === null) {
            Response::abort(404, 'User not found.');
            return;
        }

        Response::html(View::render('admin/users/form', [
            'pageTitle' => 'Edit User',
            'mode' => 'edit',
            'targetUser' => $targetUser,
            'roles' => $this->roles->allRoles(),
            'departments' => $this->departments->all(),
        ]));
    }

    public function update(Request $request): void
    {
        $id = $request->paramInt('id');
        $result = $this->userService->updateUser($id, $_POST, Auth::id(), $request);
        if (!$result['ok']) {
            Session::flash('danger', (string) ($result['error'] ?? 'Could not update user.'));
            Response::redirect("/admin/users/{$id}/edit");
        }

        Session::flash('success', 'User account updated successfully.');
        Response::redirect('/admin/users');
    }

    public function resetPassword(Request $request): void
    {
        $id = $request->paramInt('id');
        $result = $this->userService->adminResetPassword($id, Auth::id(), $request);
        if (!$result['ok']) {
            Session::flash('danger', (string) ($result['error'] ?? 'Could not reset password.'));
            Response::redirect('/admin/users');
        }

        Session::flash(
            'success',
            'Temporary password issued (user must change on next login): ' . (string) ($result['temporary_password'] ?? '')
        );
        Response::redirect('/admin/users');
    }
}
