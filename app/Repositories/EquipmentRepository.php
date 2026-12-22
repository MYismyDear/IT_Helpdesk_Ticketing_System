<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Helpers\Database;
use PDO;

/**
 * Repository for company equipment assets and maintenance history.
 */
final class EquipmentRepository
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
            'SELECT e.*, u.full_name AS assigned_user_name, u.employee_id AS assigned_employee_id, d.name AS department_name
             FROM equipment e
             LEFT JOIN users u ON u.id = e.assigned_user_id
             INNER JOIN departments d ON d.id = e.department_id
             WHERE e.id = :id
             LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    public function existsByCodeOrSerial(string $code, string $serial, ?int $excludeId = null): bool
    {
        $sql = 'SELECT 1 FROM equipment WHERE (equipment_code = :code OR serial_number = :serial)';
        $params = [
            ':code' => strtoupper(trim($code)),
            ':serial' => strtoupper(trim($serial)),
        ];
        if ($excludeId !== null) {
            $sql .= ' AND id != :exclude_id';
            $params[':exclude_id'] = $excludeId;
        }
        $stmt = $this->pdo->prepare($sql . ' LIMIT 1');
        $stmt->execute($params);
        return $stmt->fetchColumn() !== false;
    }

    /**
     * @param array<string, mixed> $filters
     * @return array{rows: array<int, array<string, mixed>>, total: int}
     */
    public function paginateScoped(int $userId, string $roleSlug, array $filters = [], int $page = 1, int $perPage = 15): array
    {
        $where = [];
        $params = [];

        if ($roleSlug === 'employee') {
            $where[] = 'e.assigned_user_id = :scope_uid';
            $params[':scope_uid'] = $userId;
        }

        if (!empty($filters['search'])) {
            $where[] = '(e.equipment_code LIKE :search OR e.name LIKE :search OR e.serial_number LIKE :search OR e.brand LIKE :search OR e.model LIKE :search)';
            $params[':search'] = '%' . trim((string) $filters['search']) . '%';
        }
        if (!empty($filters['equipment_type'])) {
            $where[] = 'e.equipment_type = :eq_type';
            $params[':eq_type'] = $filters['equipment_type'];
        }
        if (!empty($filters['equipment_condition'])) {
            $where[] = 'e.equipment_condition = :eq_cond';
            $params[':eq_cond'] = $filters['equipment_condition'];
        }
        if (!empty($filters['department_id']) && preg_match('/^\d+$/', (string) $filters['department_id'])) {
            $where[] = 'e.department_id = :dept_id';
            $params[':dept_id'] = (int) $filters['department_id'];
        }

        $whereSql = $where !== [] ? ('WHERE ' . implode(' AND ', $where)) : '';

        $countStmt = $this->pdo->prepare("SELECT COUNT(*) FROM equipment e {$whereSql}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $offset = max(0, ($page - 1) * $perPage);
        $sql = "SELECT e.*, u.full_name AS assigned_user_name, d.name AS department_name
                FROM equipment e
                LEFT JOIN users u ON u.id = e.assigned_user_id
                INNER JOIN departments d ON d.id = e.department_id
                {$whereSql}
                ORDER BY e.id DESC
                LIMIT :limit OFFSET :offset";

        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return ['rows' => $stmt->fetchAll(), 'total' => $total];
    }

    /**
     * @param array<string, mixed> $data
     */
    public function create(array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO equipment (
                equipment_code, name, equipment_type, brand, model, serial_number,
                assigned_user_id, department_id, office_location, purchase_date, warranty_expiry_date,
                equipment_condition, equipment_status, notes
            ) VALUES (
                :equipment_code, :name, :equipment_type, :brand, :model, :serial_number,
                :assigned_user_id, :department_id, :office_location, :purchase_date, :warranty_expiry_date,
                :equipment_condition, :equipment_status, :notes
            )'
        );
        $stmt->execute([
            ':equipment_code' => strtoupper(trim((string) $data['equipment_code'])),
            ':name' => trim((string) $data['name']),
            ':equipment_type' => $data['equipment_type'],
            ':brand' => trim((string) $data['brand']),
            ':model' => trim((string) $data['model']),
            ':serial_number' => strtoupper(trim((string) $data['serial_number'])),
            ':assigned_user_id' => $data['assigned_user_id'],
            ':department_id' => $data['department_id'],
            ':office_location' => trim((string) $data['office_location']),
            ':purchase_date' => $data['purchase_date'],
            ':warranty_expiry_date' => $data['warranty_expiry_date'],
            ':equipment_condition' => $data['equipment_condition'],
            ':equipment_status' => $data['equipment_status'],
            ':notes' => $data['notes'],
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    /**
     * @param array<string, mixed> $data
     */
    public function update(int $id, array $data): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE equipment
             SET equipment_code = :equipment_code,
                 name = :name,
                 equipment_type = :equipment_type,
                 brand = :brand,
                 model = :model,
                 serial_number = :serial_number,
                 assigned_user_id = :assigned_user_id,
                 department_id = :department_id,
                 office_location = :office_location,
                 purchase_date = :purchase_date,
                 warranty_expiry_date = :warranty_expiry_date,
                 equipment_condition = :equipment_condition,
                 equipment_status = :equipment_status,
                 notes = :notes
             WHERE id = :id'
        );
        $stmt->execute([
            ':equipment_code' => strtoupper(trim((string) $data['equipment_code'])),
            ':name' => trim((string) $data['name']),
            ':equipment_type' => $data['equipment_type'],
            ':brand' => trim((string) $data['brand']),
            ':model' => trim((string) $data['model']),
            ':serial_number' => strtoupper(trim((string) $data['serial_number'])),
            ':assigned_user_id' => $data['assigned_user_id'],
            ':department_id' => $data['department_id'],
            ':office_location' => trim((string) $data['office_location']),
            ':purchase_date' => $data['purchase_date'],
            ':warranty_expiry_date' => $data['warranty_expiry_date'],
            ':equipment_condition' => $data['equipment_condition'],
            ':equipment_status' => $data['equipment_status'],
            ':notes' => $data['notes'],
            ':id' => $id,
        ]);
    }

    public function updateConditionAndStatus(int $id, string $condition, ?string $status = null): void
    {
        if ($status !== null) {
            $stmt = $this->pdo->prepare('UPDATE equipment SET equipment_condition = :cond, equipment_status = :st WHERE id = :id');
            $stmt->execute([':cond' => $condition, ':st' => $status, ':id' => $id]);
            return;
        }
        $stmt = $this->pdo->prepare('UPDATE equipment SET equipment_condition = :cond WHERE id = :id');
        $stmt->execute([':cond' => $condition, ':id' => $id]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getMaintenanceRecords(int $equipmentId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT m.*, u.full_name AS performed_by_name, t.ticket_number
             FROM maintenance_records m
             INNER JOIN users u ON u.id = m.performed_by
             LEFT JOIN tickets t ON t.id = m.ticket_id
             WHERE m.equipment_id = :equipment_id
             ORDER BY m.maintenance_date DESC, m.id DESC'
        );
        $stmt->execute([':equipment_id' => $equipmentId]);
        return $stmt->fetchAll();
    }

    /**
     * @param array<string, mixed> $data
     */
    public function insertMaintenanceRecord(array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO maintenance_records (
                equipment_id, ticket_id, performed_by, maintenance_type,
                condition_before, condition_after, summary, maintenance_date, next_inspection_date
            ) VALUES (
                :equipment_id, :ticket_id, :performed_by, :maintenance_type,
                :condition_before, :condition_after, :summary, :maintenance_date, :next_inspection_date
            )'
        );
        $stmt->execute([
            ':equipment_id' => $data['equipment_id'],
            ':ticket_id' => $data['ticket_id'],
            ':performed_by' => $data['performed_by'],
            ':maintenance_type' => $data['maintenance_type'],
            ':condition_before' => $data['condition_before'],
            ':condition_after' => $data['condition_after'],
            ':summary' => $data['summary'],
            ':maintenance_date' => $data['maintenance_date'],
            ':next_inspection_date' => $data['next_inspection_date'],
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getAssociatedTickets(int $equipmentId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT t.id, t.ticket_number, t.subject, t.priority, t.status, t.created_at, u.full_name AS submitted_by_name
             FROM tickets t
             INNER JOIN users u ON u.id = t.submitted_by
             WHERE t.equipment_id = :equipment_id
             ORDER BY t.created_at DESC'
        );
        $stmt->execute([':equipment_id' => $equipmentId]);
        return $stmt->fetchAll();
    }
}
