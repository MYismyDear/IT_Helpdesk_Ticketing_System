<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Helpers\Database;
use PDO;

/**
 * Repository for ticket categories.
 */
final class CategoryRepository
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
        $sql = 'SELECT * FROM ticket_categories';
        if ($onlyActive) {
            $sql .= ' WHERE is_active = 1';
        }
        $sql .= ' ORDER BY id ASC';
        return $this->pdo->query($sql)->fetchAll();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM ticket_categories WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    public function create(string $name, string $slug, ?string $description, string $defaultPriority): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO ticket_categories (name, slug, description, default_priority, is_active)
             VALUES (:name, :slug, :description, :default_priority, 1)'
        );
        $stmt->execute([
            ':name' => trim($name),
            ':slug' => trim($slug),
            ':description' => $description !== null ? trim($description) : null,
            ':default_priority' => $defaultPriority,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function update(int $id, string $name, ?string $description, string $defaultPriority, bool $isActive): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE ticket_categories
             SET name = :name, description = :description, default_priority = :default_priority, is_active = :is_active
             WHERE id = :id'
        );
        $stmt->execute([
            ':name' => trim($name),
            ':description' => $description !== null ? trim($description) : null,
            ':default_priority' => $defaultPriority,
            ':is_active' => $isActive ? 1 : 0,
            ':id' => $id,
        ]);
    }
}
