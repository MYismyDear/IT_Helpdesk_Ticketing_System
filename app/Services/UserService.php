<?php

declare(strict_types=1);

namespace App\Services;

use App\Helpers\Config;
use App\Helpers\Database;
use App\Helpers\Request;
use App\Repositories\DepartmentRepository;
use App\Repositories\RoleRepository;
use App\Repositories\UserRepository;
use App\Validators\Validator;
use Throwable;

/**
 * Administrative user management service (invitations, updates, deactivation, password resets).
 */
final class UserService
{
    private UserRepository $users;
    private RoleRepository $roles;
    private DepartmentRepository $departments;
    private AuditLogService $audit;

    public function __construct(
        ?UserRepository $users = null,
        ?RoleRepository $roles = null,
        ?DepartmentRepository $departments = null,
        ?AuditLogService $audit = null
    ) {
        $this->users = $users ?? new UserRepository();
        $this->roles = $roles ?? new RoleRepository();
        $this->departments = $departments ?? new DepartmentRepository();
        $this->audit = $audit ?? new AuditLogService();
    }

    /**
     * @param array<string, mixed> $input
     * @return array{ok: bool, error?: string, user_id?: int, setup_url?: string}
     */
    public function createInvitedUser(array $input, int $actorId, Request $request): array
    {
        $employeeId = strtoupper(trim((string) ($input['employee_id'] ?? '')));
        $fullName = trim((string) ($input['full_name'] ?? ''));
        $email = mb_strtolower(trim((string) ($input['email'] ?? '')));
        $phone = trim((string) ($input['phone'] ?? ''));
        $departmentId = (int) ($input['department_id'] ?? 0);
        $roleId = (int) ($input['role_id'] ?? 0);

        $validator = (new Validator())
            ->required('employee_id', $employeeId, 'Employee ID')
            ->employeeId('employee_id', $employeeId)
            ->required('full_name', $fullName, 'Full Name')
            ->length('full_name', $fullName, 2, 120, 'Full Name')
            ->required('email', $email, 'Email Address')
            ->email('email', $email)
            ->required('phone', $phone, 'Phone Number')
            ->phone('phone', $phone)
            ->positiveInt('department_id', $departmentId, 'Department')
            ->positiveInt('role_id', $roleId, 'Role');

        if ($validator->fails()) {
            return ['ok' => false, 'error' => $validator->firstError()];
        }

        if ($this->departments->findById($departmentId) === null) {
            return ['ok' => false, 'error' => 'Invalid department selected.'];
        }
        $role = $this->roles->findById($roleId);
        if ($role === null) {
            return ['ok' => false, 'error' => 'Invalid role selected.'];
        }
        if ($this->users->existsByEmail($email)) {
            return ['ok' => false, 'error' => 'Email address is already in use.'];
        }
        if ($this->users->existsByEmployeeId($employeeId)) {
            return ['ok' => false, 'error' => 'Employee ID is already in use.'];
        }

        $rawInviteToken = bin2hex(random_bytes(32));
        $inviteHash = hash('sha256', $rawInviteToken);
        // Unusable random bootstrap password until invite is accepted
        $placeholderHash = password_hash(bin2hex(random_bytes(24)), Config::get('security.password.algo', PASSWORD_DEFAULT));

        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $userId = $this->users->create([
                'employee_id' => $employeeId,
                'full_name' => $fullName,
                'email' => $email,
                'phone' => $phone,
                'department_id' => $departmentId,
                'role_id' => $roleId,
                'password_hash' => $placeholderHash,
                'status' => 'pending_setup',
                'must_change_password' => 1,
                'invitation_token_hash' => $inviteHash,
                'invitation_expires_at' => gmdate('Y-m-d H:i:s', time() + 86400),
            ]);
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }

        $setupUrl = '/accept-invite?token=' . $rawInviteToken;
        $this->audit->log('user_created', 'user', $userId, 'success', ['role_id' => $roleId, 'department_id' => $departmentId], $actorId, $request);

        return ['ok' => true, 'user_id' => $userId, 'setup_url' => $setupUrl];
    }

    /**
     * @param array<string, mixed> $input
     * @return array{ok: bool, error?: string}
     */
    public function updateUser(int $targetUserId, array $input, int $actorId, Request $request): array
    {
        $existing = $this->users->findById($targetUserId);
        if ($existing === null) {
            return ['ok' => false, 'error' => 'User account not found.'];
        }

        $employeeId = strtoupper(trim((string) ($input['employee_id'] ?? '')));
        $fullName = trim((string) ($input['full_name'] ?? ''));
        $email = mb_strtolower(trim((string) ($input['email'] ?? '')));
        $phone = trim((string) ($input['phone'] ?? ''));
        $departmentId = (int) ($input['department_id'] ?? 0);
        $roleId = (int) ($input['role_id'] ?? 0);
        $status = (string) ($input['status'] ?? $existing['status']);

        $validator = (new Validator())
            ->required('employee_id', $employeeId, 'Employee ID')
            ->employeeId('employee_id', $employeeId)
            ->required('full_name', $fullName, 'Full Name')
            ->length('full_name', $fullName, 2, 120, 'Full Name')
            ->required('email', $email, 'Email Address')
            ->email('email', $email)
            ->required('phone', $phone, 'Phone Number')
            ->phone('phone', $phone)
            ->positiveInt('department_id', $departmentId, 'Department')
            ->positiveInt('role_id', $roleId, 'Role')
            ->in('status', $status, ['active', 'inactive', 'locked', 'pending_setup'], 'Account Status');

        if ($validator->fails()) {
            return ['ok' => false, 'error' => $validator->firstError()];
        }

        if ($targetUserId === $actorId && $status !== 'active') {
            return ['ok' => false, 'error' => 'You cannot deactivate or lock your own active administrator account.'];
        }
        if ($targetUserId === $actorId && $roleId !== (int) $existing['role_id']) {
            return ['ok' => false, 'error' => 'You cannot change your own role.'];
        }
        if ($this->departments->findById($departmentId) === null || $this->roles->findById($roleId) === null) {
            return ['ok' => false, 'error' => 'Invalid department or role selected.'];
        }
        if ($this->users->existsByEmail($email, $targetUserId)) {
            return ['ok' => false, 'error' => 'Email address is already in use by another account.'];
        }
        if ($this->users->existsByEmployeeId($employeeId, $targetUserId)) {
            return ['ok' => false, 'error' => 'Employee ID is already in use by another account.'];
        }

        $this->users->updateUser($targetUserId, [
            'employee_id' => $employeeId,
            'full_name' => $fullName,
            'email' => $email,
            'phone' => $phone,
            'department_id' => $departmentId,
            'role_id' => $roleId,
            'status' => $status,
        ]);

        if ((int) $existing['role_id'] !== $roleId) {
            $this->audit->log('user_role_changed', 'user', $targetUserId, 'success', [
                'old_role_id' => (int) $existing['role_id'],
                'new_role_id' => $roleId,
            ], $actorId, $request);
        } else {
            $this->audit->log('user_updated', 'user', $targetUserId, 'success', ['status' => $status], $actorId, $request);
        }

        return ['ok' => true];
    }

    /**
     * @return array{ok: bool, error?: string, temporary_password?: string}
     */
    public function adminResetPassword(int $targetUserId, int $actorId, Request $request): array
    {
        $existing = $this->users->findById($targetUserId);
        if ($existing === null) {
            return ['ok' => false, 'error' => 'User account not found.'];
        }

        // Generate cryptographically random temporary password compliant with policy
        $tempPassword = 'Tmp!' . bin2hex(random_bytes(5)) . 'A9#';
        $hash = password_hash($tempPassword, Config::get('security.password.algo', PASSWORD_DEFAULT));

        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $this->users->updatePassword($targetUserId, $hash, true);
            $this->users->addPasswordHistory($targetUserId, $hash);
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }

        $this->audit->log('admin_password_reset', 'user', $targetUserId, 'success', null, $actorId, $request);

        return ['ok' => true, 'temporary_password' => $tempPassword];
    }
}
