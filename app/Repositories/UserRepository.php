<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Helpers\Database;
use PDO;

/**
 * Repository for users, password history, and login attempts.
 */
final class UserRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT u.*, r.slug AS role_slug, r.name AS role_name, d.name AS department_name, d.code AS department_code
             FROM users u
             INNER JOIN roles r ON r.id = u.role_id
             INNER JOIN departments d ON d.id = u.department_id
             WHERE u.id = :id
             LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByEmail(string $email): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT u.*, r.slug AS role_slug, r.name AS role_name, d.name AS department_name
             FROM users u
             INNER JOIN roles r ON r.id = u.role_id
             INNER JOIN departments d ON d.id = u.department_id
             WHERE u.email = :email
             LIMIT 1'
        );
        $stmt->execute([':email' => mb_strtolower(trim($email))]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    public function existsByEmail(string $email, ?int $excludeUserId = null): bool
    {
        $sql = 'SELECT 1 FROM users WHERE email = :email';
        $params = [':email' => mb_strtolower(trim($email))];
        if ($excludeUserId !== null) {
            $sql .= ' AND id != :exclude_id';
            $params[':exclude_id'] = $excludeUserId;
        }
        $stmt = $this->pdo->prepare($sql . ' LIMIT 1');
        $stmt->execute($params);
        return $stmt->fetchColumn() !== false;
    }

    public function existsByEmployeeId(string $employeeId, ?int $excludeUserId = null): bool
    {
        $sql = 'SELECT 1 FROM users WHERE employee_id = :employee_id';
        $params = [':employee_id' => strtoupper(trim($employeeId))];
        if ($excludeUserId !== null) {
            $sql .= ' AND id != :exclude_id';
            $params[':exclude_id'] = $excludeUserId;
        }
        $stmt = $this->pdo->prepare($sql . ' LIMIT 1');
        $stmt->execute($params);
        return $stmt->fetchColumn() !== false;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function create(array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO users (
                employee_id, full_name, email, phone, department_id, role_id,
                password_hash, status, must_change_password,
                invitation_token_hash, invitation_expires_at
            ) VALUES (
                :employee_id, :full_name, :email, :phone, :department_id, :role_id,
                :password_hash, :status, :must_change_password,
                :invitation_token_hash, :invitation_expires_at
            )'
        );

        $stmt->execute([
            ':employee_id' => strtoupper(trim((string) $data['employee_id'])),
            ':full_name' => trim((string) $data['full_name']),
            ':email' => mb_strtolower(trim((string) $data['email'])),
            ':phone' => trim((string) $data['phone']),
            ':department_id' => (int) $data['department_id'],
            ':role_id' => (int) $data['role_id'],
            ':password_hash' => (string) $data['password_hash'],
            ':status' => (string) ($data['status'] ?? 'active'),
            ':must_change_password' => (int) ($data['must_change_password'] ?? 0),
            ':invitation_token_hash' => $data['invitation_token_hash'] ?? null,
            ':invitation_expires_at' => $data['invitation_expires_at'] ?? null,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * @param array<string, mixed> $data
     */
    public function updateUser(int $id, array $data): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE users
             SET employee_id = :employee_id,
                 full_name = :full_name,
                 email = :email,
                 phone = :phone,
                 department_id = :department_id,
                 role_id = :role_id,
                 status = :status,
                 locked_until = CASE WHEN :status_check = \'active\' THEN NULL ELSE locked_until END,
                 failed_login_attempts = CASE WHEN :status_check2 = \'active\' THEN 0 ELSE failed_login_attempts END
             WHERE id = :id'
        );

        $status = (string) $data['status'];
        $stmt->execute([
            ':employee_id' => strtoupper(trim((string) $data['employee_id'])),
            ':full_name' => trim((string) $data['full_name']),
            ':email' => mb_strtolower(trim((string) $data['email'])),
            ':phone' => trim((string) $data['phone']),
            ':department_id' => (int) $data['department_id'],
            ':role_id' => (int) $data['role_id'],
            ':status' => $status,
            ':status_check' => $status,
            ':status_check2' => $status,
            ':id' => $id,
        ]);
    }

    public function updateProfile(int $id, string $fullName, string $phone): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE users SET full_name = :full_name, phone = :phone WHERE id = :id'
        );
        $stmt->execute([
            ':full_name' => trim($fullName),
            ':phone' => trim($phone),
            ':id' => $id,
        ]);
    }

    public function updatePassword(int $id, string $passwordHash, bool $mustChange = false): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE users
             SET password_hash = :password_hash,
                 must_change_password = :must_change,
                 password_reset_token_hash = NULL,
                 password_reset_expires_at = NULL,
                 invitation_token_hash = NULL,
                 invitation_expires_at = NULL,
                 status = CASE WHEN status = \'pending_setup\' THEN \'active\' ELSE status END
             WHERE id = :id'
        );
        $stmt->execute([
            ':password_hash' => $passwordHash,
            ':must_change' => $mustChange ? 1 : 0,
            ':id' => $id,
        ]);
    }

    public function addPasswordHistory(int $userId, string $passwordHash): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO password_history (user_id, password_hash, created_at) VALUES (:user_id, :password_hash, UTC_TIMESTAMP())'
        );
        $stmt->execute([
            ':user_id' => $userId,
            ':password_hash' => $passwordHash,
        ]);
    }

    /**
     * @return array<int, string>
     */
    public function getRecentPasswordHashes(int $userId, int $limit = 5): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT password_hash FROM password_history WHERE user_id = :user_id ORDER BY id DESC LIMIT :limit'
        );
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return array_map('strval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    public function recordLoginAttempt(string $email, string $ip, string $userAgent, bool $success, ?string $reason = null): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO login_attempts (email, ip_address, user_agent, attempted_at, was_successful, failure_reason)
             VALUES (:email, :ip_address, :user_agent, UTC_TIMESTAMP(), :was_successful, :failure_reason)'
        );
        $stmt->execute([
            ':email' => mb_strtolower(trim($email)),
            ':ip_address' => $ip,
            ':user_agent' => mb_substr($userAgent, 0, 255),
            ':was_successful' => $success ? 1 : 0,
            ':failure_reason' => $reason,
        ]);
    }

    public function countRecentIpFailures(string $ip, int $windowSeconds): int
    {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM login_attempts
             WHERE ip_address = :ip
               AND was_successful = 0
               AND attempted_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL :seconds SECOND)'
        );
        $stmt->bindValue(':ip', $ip);
        $stmt->bindValue(':seconds', $windowSeconds, PDO::PARAM_INT);
        $stmt->execute();
        return (int) $stmt->fetchColumn();
    }

    public function incrementFailedAttempts(int $userId, int $maxAttempts, int $lockoutSeconds): bool
    {
        $stmt = $this->pdo->prepare('SELECT failed_login_attempts FROM users WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $userId]);
        $attempts = ((int) $stmt->fetchColumn()) + 1;

        if ($attempts >= $maxAttempts) {
            $upd = $this->pdo->prepare(
                'UPDATE users
                 SET failed_login_attempts = :attempts,
                     status = \'locked\',
                     locked_until = DATE_ADD(UTC_TIMESTAMP(), INTERVAL :seconds SECOND)
                 WHERE id = :id'
            );
            $upd->bindValue(':attempts', $attempts, PDO::PARAM_INT);
            $upd->bindValue(':seconds', $lockoutSeconds, PDO::PARAM_INT);
            $upd->bindValue(':id', $userId, PDO::PARAM_INT);
            $upd->execute();
            return true;
        }

        $upd = $this->pdo->prepare('UPDATE users SET failed_login_attempts = :attempts WHERE id = :id');
        $upd->execute([':attempts' => $attempts, ':id' => $userId]);
        return false;
    }

    public function markLoginSuccess(int $userId, string $ip): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE users
             SET failed_login_attempts = 0,
                 locked_until = NULL,
                 status = \'active\',
                 last_login_at = UTC_TIMESTAMP(),
                 last_login_ip = :ip
             WHERE id = :id'
        );
        $stmt->execute([':ip' => $ip, ':id' => $userId]);
    }

    public function unlockIfExpired(int $userId): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE users
             SET status = \'active\', failed_login_attempts = 0, locked_until = NULL
             WHERE id = :id AND status = \'locked\' AND locked_until IS NOT NULL AND locked_until <= UTC_TIMESTAMP()'
        );
        $stmt->execute([':id' => $userId]);
    }

    public function storeResetToken(int $userId, string $tokenHash, int $ttlMinutes = 60): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE users
             SET password_reset_token_hash = :hash,
                 password_reset_expires_at = DATE_ADD(UTC_TIMESTAMP(), INTERVAL :mins MINUTE)
             WHERE id = :id'
        );
        $stmt->bindValue(':hash', $tokenHash);
        $stmt->bindValue(':mins', $ttlMinutes, PDO::PARAM_INT);
        $stmt->bindValue(':id', $userId, PDO::PARAM_INT);
        $stmt->execute();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByResetTokenHash(string $tokenHash): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM users
             WHERE password_reset_token_hash = :hash
               AND password_reset_expires_at IS NOT NULL
               AND password_reset_expires_at > UTC_TIMESTAMP()
             LIMIT 1'
        );
        $stmt->execute([':hash' => $tokenHash]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByInvitationTokenHash(string $tokenHash): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM users
             WHERE invitation_token_hash = :hash
               AND invitation_expires_at IS NOT NULL
               AND invitation_expires_at > UTC_TIMESTAMP()
             LIMIT 1'
        );
        $stmt->execute([':hash' => $tokenHash]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    /**
     * @param array<string, mixed> $filters
     * @return array{rows: array<int, array<string, mixed>>, total: int}
     */
    public function paginate(array $filters = [], int $page = 1, int $perPage = 20): array
    {
        $where = [];
        $params = [];

        if (!empty($filters['search'])) {
            $where[] = '(u.full_name LIKE :search OR u.email LIKE :search OR u.employee_id LIKE :search)';
            $params[':search'] = '%' . trim((string) $filters['search']) . '%';
        }
        if (!empty($filters['role_id']) && preg_match('/^\d+$/', (string) $filters['role_id'])) {
            $where[] = 'u.role_id = :role_id';
            $params[':role_id'] = (int) $filters['role_id'];
        }
        if (!empty($filters['department_id']) && preg_match('/^\d+$/', (string) $filters['department_id'])) {
            $where[] = 'u.department_id = :department_id';
            $params[':department_id'] = (int) $filters['department_id'];
        }
        if (!empty($filters['status']) && in_array($filters['status'], ['active', 'inactive', 'locked', 'pending_setup'], true)) {
            $where[] = 'u.status = :status';
            $params[':status'] = $filters['status'];
        }

        $whereSql = $where !== [] ? ('WHERE ' . implode(' AND ', $where)) : '';

        $countStmt = $this->pdo->prepare("SELECT COUNT(*) FROM users u {$whereSql}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $offset = max(0, ($page - 1) * $perPage);
        $sql = "SELECT u.*, r.name AS role_name, r.slug AS role_slug, d.name AS department_name
                FROM users u
                INNER JOIN roles r ON r.id = u.role_id
                INNER JOIN departments d ON d.id = u.department_id
                {$whereSql}
                ORDER BY u.id DESC
                LIMIT :limit OFFSET :offset";

        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'rows' => $stmt->fetchAll(),
            'total' => $total,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listItSupportAndAdmins(): array
    {
        $stmt = $this->pdo->query(
            "SELECT u.id, u.full_name, u.employee_id, r.slug AS role_slug, d.name AS department_name
             FROM users u
             INNER JOIN roles r ON r.id = u.role_id
             INNER JOIN departments d ON d.id = u.department_id
             WHERE r.slug IN ('it_support', 'admin') AND u.status = 'active'
             ORDER BY u.full_name ASC"
        );
        return $stmt->fetchAll();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listActiveUsers(): array
    {
        $stmt = $this->pdo->query(
            "SELECT u.id, u.full_name, u.employee_id, u.email, d.name AS department_name, r.slug AS role_slug
             FROM users u
             INNER JOIN departments d ON d.id = u.department_id
             INNER JOIN roles r ON r.id = u.role_id
             WHERE u.status = 'active'
             ORDER BY u.full_name ASC"
        );
        return $stmt->fetchAll();
    }
}
