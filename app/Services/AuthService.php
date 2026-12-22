<?php

declare(strict_types=1);

namespace App\Services;

use App\Helpers\Config;
use App\Helpers\Csrf;
use App\Helpers\Database;
use App\Helpers\Request;
use App\Helpers\Session;
use App\Repositories\DepartmentRepository;
use App\Repositories\RoleRepository;
use App\Repositories\UserRepository;
use App\Validators\Validator;
use Throwable;

/**
 * Authentication, registration, lockout/rate-limiting, password policy, and reset service.
 */
final class AuthService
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
     * @return array{ok: bool, error?: string, user_id?: int}
     */
    public function register(array $input, Request $request): array
    {
        $employeeId = strtoupper(trim((string) ($input['employee_id'] ?? '')));
        $fullName = trim((string) ($input['full_name'] ?? ''));
        $email = mb_strtolower(trim((string) ($input['email'] ?? '')));
        $phone = trim((string) ($input['phone'] ?? ''));
        $departmentId = (int) ($input['department_id'] ?? 0);
        $password = (string) ($input['password'] ?? '');
        $confirmPassword = (string) ($input['confirm_password'] ?? '');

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
            ->passwordPolicy('password', $password)
            ->matches('confirm_password', $confirmPassword, $password, 'Password confirmation does not match.');

        if ($validator->fails()) {
            return ['ok' => false, 'error' => $validator->firstError()];
        }

        $dept = $this->departments->findById($departmentId);
        if ($dept === null || (int) $dept['is_active'] !== 1) {
            return ['ok' => false, 'error' => 'Selected department is invalid or inactive.'];
        }

        if ($this->users->existsByEmail($email)) {
            return ['ok' => false, 'error' => 'An account with this email address already exists.'];
        }

        if ($this->users->existsByEmployeeId($employeeId)) {
            return ['ok' => false, 'error' => 'An account with this Employee ID already exists.'];
        }

        // Always enforce default Employee role on self-registration (prevent privilege escalation)
        $employeeRole = $this->roles->findBySlug('employee');
        if ($employeeRole === null) {
            return ['ok' => false, 'error' => 'System role configuration is incomplete.'];
        }

        $algo = Config::get('security.password.algo', PASSWORD_DEFAULT);
        $hash = password_hash($password, $algo);

        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $userId = $this->users->create([
                'employee_id' => $employeeId,
                'full_name' => $fullName,
                'email' => $email,
                'phone' => $phone,
                'department_id' => $departmentId,
                'role_id' => (int) $employeeRole['id'],
                'password_hash' => $hash,
                'status' => 'active',
                'must_change_password' => 0,
            ]);
            $this->users->addPasswordHistory($userId, $hash);
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }

        $this->audit->log('user_registered', 'user', $userId, 'success', ['employee_id' => $employeeId], $userId, $request);

        return ['ok' => true, 'user_id' => $userId];
    }

    /**
     * @return array{ok: bool, error?: string, must_change_password?: bool}
     */
    public function login(string $email, string $password, Request $request): array
    {
        $normalizedEmail = mb_strtolower(trim($email));
        $ip = $request->ip();
        $ua = $request->userAgent();

        $maxAttempts = (int) Config::get('security.rate_limit.login_max_attempts', 5);
        $lockoutSeconds = (int) Config::get('security.rate_limit.login_lockout_seconds', 900);

        // IP-based rate limiting across all emails (3x threshold within lockout window)
        if ($this->users->countRecentIpFailures($ip, $lockoutSeconds) >= ($maxAttempts * 3)) {
            $this->users->recordLoginAttempt($normalizedEmail, $ip, $ua, false, 'ip_rate_limited');
            $this->audit->log('login_rate_limited', 'auth', $normalizedEmail, 'denied', ['reason' => 'ip_threshold'], null, $request);
            return ['ok' => false, 'error' => 'Too many failed login attempts from your network. Please wait and try again later.'];
        }

        if ($normalizedEmail === '' || $password === '') {
            return ['ok' => false, 'error' => 'Invalid email address or password.'];
        }

        $user = $this->users->findByEmail($normalizedEmail);
        if ($user === null) {
            // Timing-safe dummy verify to reduce email enumeration side-channels
            password_verify($password, '$argon2id$v=19$m=65536,t=4,p=1$ZHVtbXlfc2FsdF92YWx1ZQ$dummyhashvaluethatwillnotmatch');
            $this->users->recordLoginAttempt($normalizedEmail, $ip, $ua, false, 'invalid_credentials');
            $this->audit->log('login_failed', 'auth', $normalizedEmail, 'failure', ['reason' => 'unknown_account'], null, $request);
            return ['ok' => false, 'error' => 'Invalid email address or password.'];
        }

        $userId = (int) $user['id'];

        if ($user['status'] === 'locked') {
            $this->users->unlockIfExpired($userId);
            $user = $this->users->findById($userId) ?? $user;
        }

        if ($user['status'] === 'locked') {
            $this->users->recordLoginAttempt($normalizedEmail, $ip, $ua, false, 'account_locked');
            $this->audit->log('login_blocked_locked', 'auth', $userId, 'denied', null, $userId, $request);
            return ['ok' => false, 'error' => 'Your account is temporarily locked due to multiple failed login attempts. Please try again later or contact an administrator.'];
        }

        if ($user['status'] !== 'active') {
            $this->users->recordLoginAttempt($normalizedEmail, $ip, $ua, false, 'account_' . $user['status']);
            $this->audit->log('login_blocked_status', 'auth', $userId, 'denied', ['status' => $user['status']], $userId, $request);
            return ['ok' => false, 'error' => 'Invalid email address or password.'];
        }

        if (!password_verify($password, (string) $user['password_hash'])) {
            $lockedNow = $this->users->incrementFailedAttempts($userId, $maxAttempts, $lockoutSeconds);
            $this->users->recordLoginAttempt($normalizedEmail, $ip, $ua, false, $lockedNow ? 'locked_threshold_reached' : 'invalid_password');
            $this->audit->log(
                $lockedNow ? 'account_locked' : 'login_failed',
                'auth',
                $userId,
                'failure',
                ['locked_now' => $lockedNow],
                $userId,
                $request
            );
            return ['ok' => false, 'error' => 'Invalid email address or password.'];
        }

        // Rehash if algorithm/cost parameters updated
        $algo = Config::get('security.password.algo', PASSWORD_DEFAULT);
        if (password_needs_rehash((string) $user['password_hash'], $algo)) {
            $newHash = password_hash($password, $algo);
            $this->users->updatePassword($userId, $newHash, (int) $user['must_change_password'] === 1);
        }

        $this->users->markLoginSuccess($userId, $ip);
        $this->users->recordLoginAttempt($normalizedEmail, $ip, $ua, true, null);

        // Prevent session fixation & rotate CSRF token
        Session::regenerate();
        Session::set('auth_user_id', $userId);
        Session::set('auth_role_slug', (string) $user['role_slug']);
        Csrf::rotate();

        $this->audit->log('login_success', 'auth', $userId, 'success', ['role' => $user['role_slug']], $userId, $request);

        return [
            'ok' => true,
            'must_change_password' => (int) $user['must_change_password'] === 1,
        ];
    }

    public function logout(Request $request): void
    {
        $userId = Session::has('auth_user_id') ? (int) Session::get('auth_user_id') : null;
        if ($userId !== null) {
            $this->audit->log('logout', 'auth', $userId, 'success', null, $userId, $request);
        }
        Session::destroy();
    }

    /**
     * @return array{ok: bool, error?: string}
     */
    public function changePassword(int $userId, string $currentPassword, string $newPassword, string $confirmPassword, Request $request): array
    {
        $user = $this->users->findById($userId);
        if ($user === null) {
            return ['ok' => false, 'error' => 'User not found.'];
        }

        if (!password_verify($currentPassword, (string) $user['password_hash'])) {
            $this->audit->log('password_change_failed', 'user', $userId, 'failure', ['reason' => 'wrong_current_password'], $userId, $request);
            return ['ok' => false, 'error' => 'Current password is incorrect.'];
        }

        $validator = (new Validator())
            ->passwordPolicy('new_password', $newPassword)
            ->matches('confirm_password', $confirmPassword, $newPassword, 'New password confirmation does not match.');

        if ($validator->fails()) {
            return ['ok' => false, 'error' => $validator->firstError()];
        }

        $historyCount = (int) Config::get('security.password.history_count', 5);
        if ($this->isPasswordReused($userId, (string) $user['password_hash'], $newPassword, $historyCount)) {
            return ['ok' => false, 'error' => "You cannot reuse your current password or any of your last {$historyCount} passwords."];
        }

        $algo = Config::get('security.password.algo', PASSWORD_DEFAULT);
        $hash = password_hash($newPassword, $algo);

        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $this->users->updatePassword($userId, $hash, false);
            $this->users->addPasswordHistory($userId, $hash);
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }

        Session::regenerate();
        Csrf::rotate();
        $this->audit->log('password_changed', 'user', $userId, 'success', null, $userId, $request);

        return ['ok' => true];
    }

    public function requestPasswordReset(string $email, Request $request): void
    {
        $user = $this->users->findByEmail($email);
        if ($user === null || $user['status'] === 'inactive') {
            $this->audit->log('password_reset_requested', 'auth', $email, 'failure', ['reason' => 'account_not_found_or_inactive'], null, $request);
            return;
        }

        $rawToken = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $rawToken);
        $this->users->storeResetToken((int) $user['id'], $tokenHash, 60);

        $resetUrl = rtrim((string) Config::get('app.url', 'http://localhost:8080'), '/') . '/reset-password?token=' . $rawToken;
        $this->logSimulatedEmail((string) $user['email'], 'Password Reset Request', "Reset link (valid 60 minutes): {$resetUrl}");

        $this->audit->log('password_reset_requested', 'user', (int) $user['id'], 'success', null, (int) $user['id'], $request);
    }

    /**
     * @return array{ok: bool, error?: string}
     */
    public function completePasswordReset(string $rawToken, string $newPassword, string $confirmPassword, Request $request): array
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $rawToken)) {
            return ['ok' => false, 'error' => 'Invalid or expired password reset token.'];
        }

        $tokenHash = hash('sha256', $rawToken);
        $user = $this->users->findByResetTokenHash($tokenHash);
        if ($user === null) {
            return ['ok' => false, 'error' => 'Invalid or expired password reset token.'];
        }

        $validator = (new Validator())
            ->passwordPolicy('password', $newPassword)
            ->matches('confirm_password', $confirmPassword, $newPassword, 'Password confirmation does not match.');
        if ($validator->fails()) {
            return ['ok' => false, 'error' => $validator->firstError()];
        }

        $userId = (int) $user['id'];
        $historyCount = (int) Config::get('security.password.history_count', 5);
        if ($this->isPasswordReused($userId, (string) $user['password_hash'], $newPassword, $historyCount)) {
            return ['ok' => false, 'error' => "You cannot reuse your current password or any of your last {$historyCount} passwords."];
        }

        $hash = password_hash($newPassword, Config::get('security.password.algo', PASSWORD_DEFAULT));

        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $this->users->updatePassword($userId, $hash, false);
            $this->users->addPasswordHistory($userId, $hash);
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }

        $this->audit->log('password_reset_completed', 'user', $userId, 'success', null, $userId, $request);
        return ['ok' => true];
    }

    /**
     * @return array{ok: bool, error?: string}
     */
    public function acceptInvitation(string $rawToken, string $newPassword, string $confirmPassword, Request $request): array
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $rawToken)) {
            return ['ok' => false, 'error' => 'Invalid or expired invitation link.'];
        }

        $user = $this->users->findByInvitationTokenHash(hash('sha256', $rawToken));
        if ($user === null) {
            return ['ok' => false, 'error' => 'Invalid or expired invitation link.'];
        }

        $validator = (new Validator())
            ->passwordPolicy('password', $newPassword)
            ->matches('confirm_password', $confirmPassword, $newPassword, 'Password confirmation does not match.');
        if ($validator->fails()) {
            return ['ok' => false, 'error' => $validator->firstError()];
        }

        $userId = (int) $user['id'];
        $hash = password_hash($newPassword, Config::get('security.password.algo', PASSWORD_DEFAULT));

        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $this->users->updatePassword($userId, $hash, false);
            $this->users->addPasswordHistory($userId, $hash);
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }

        $this->audit->log('invitation_accepted', 'user', $userId, 'success', null, $userId, $request);
        return ['ok' => true];
    }

    private function isPasswordReused(int $userId, string $currentHash, string $newPassword, int $historyCount): bool
    {
        if ($currentHash !== '' && password_verify($newPassword, $currentHash)) {
            return true;
        }

        foreach ($this->users->getRecentPasswordHashes($userId, $historyCount) as $oldHash) {
            if (password_verify($newPassword, $oldHash)) {
                return true;
            }
        }

        return false;
    }

    private function logSimulatedEmail(string $recipient, string $subject, string $body): void
    {
        $logDir = (string) Config::get('app.storage_path', dirname(__DIR__, 2) . '/storage') . '/logs';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0750, true);
        }
        $line = sprintf("[%s] TO=%s SUBJECT=%s BODY=%s\n", gmdate('Y-m-d\TH:i:s\Z'), $recipient, $subject, $body);
        @file_put_contents($logDir . '/mail_preview.log', $line, FILE_APPEND | LOCK_EX);
    }
}
