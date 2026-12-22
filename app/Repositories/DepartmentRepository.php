<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Helpers\Database;
use PDO;

/**
 * Repository for company departments.
 */
final class DepartmentRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function all(bool $onlyActive = false): array
    {
        $sql = 'SELECT d.*, (SELECT COUNT(*) FROM users u WHERE u.department_id = d.id) AS user_count
                FROM departments d';
        if ($onlyActive) {
            $sql .= ' WHERE d.is_active = 1';
        }
        $sql .= ' ORDER BY d.name ASC';
        return $this->pdo->query($sql)->fetchAll();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM departments WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    public function existsByCodeOrName(string $code, string $name, ?int $excludeId = null): bool
    {
        $sql = 'SELECT 1 FROM departments WHERE (code = :code OR name = :name)';
        $params = [
            ':code' => strtoupper(trim($code)),
            ':name' => trim($name),
        ];
        if ($excludeId !== null) {
            $sql .= ' AND id != :exclude_id';
            $params[':exclude_id'] = $excludeId;
        }
        $stmt = $this->pdo->prepare($sql . ' LIMIT 1');
        $stmt->execute($params);
        return $stmt->fetchColumn() !== false;
    }

    public function create(string $code, string $name, ?string $description, ?string $location): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO departments (code, name, description, location, is_active)
             VALUES (:code, :name, :description, :location, 1)'
        );
        $stmt->execute([
            ':code' => strtoupper(trim($code)),
            ':name' => trim($name),
            ':description' => $description !== null ? trim($description) : null,
            ':location' => $location !== null ? trim($location) : null,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function update(int $id, string $code, string $name, ?string $description, ?string $location, bool $isActive): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE departments
             SET code = :code, name = :name, description = :description, location = :location, is_active = :is_active
             WHERE id = :id'
        );
        $stmt->execute([
            ':code' => strtoupper(trim($code)),
            ':name' => trim($name),
            ':description' => $description !== null ? trim($description) : null,
            ':location' => $location !== null ? trim($location) : null,
            ':is_active' => $isActive ? 1 : 0,
            ':id' => $id,
        ]);
    }
}
