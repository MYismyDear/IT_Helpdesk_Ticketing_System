<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Helpers\Database;
use PDO;

/**
 * Repository for SLA rules and company holidays.
 */
final class SlaRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function allRules(): array
    {
        return $this->pdo->query(
            "SELECT * FROM sla_rules ORDER BY FIELD(priority, 'critical', 'high', 'medium', 'low')"
        )->fetchAll();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findRuleByPriority(string $priority): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM sla_rules WHERE priority = :priority AND is_active = 1 LIMIT 1');
        $stmt->execute([':priority' => $priority]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    public function updateRule(
        string $priority,
        int $responseMinutes,
        int $resolutionMinutes,
        int $escalationMinutes,
        bool $businessHoursOnly,
        string $workStart,
        string $workEnd
    ): void {
        $stmt = $this->pdo->prepare(
            'UPDATE sla_rules
             SET initial_response_minutes = :resp,
                 resolution_minutes = :res,
                 escalation_minutes = :esc,
                 business_hours_only = :bh,
                 work_start_time = :start,
                 work_end_time = :end
             WHERE priority = :priority'
        );
        $stmt->execute([
            ':resp' => $responseMinutes,
            ':res' => $resolutionMinutes,
            ':esc' => $escalationMinutes,
            ':bh' => $businessHoursOnly ? 1 : 0,
            ':start' => $workStart,
            ':end' => $workEnd,
            ':priority' => $priority,
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function allHolidays(): array
    {
        return $this->pdo->query('SELECT * FROM holidays ORDER BY holiday_date ASC')->fetchAll();
    }

    public function addHoliday(string $date, string $name, ?string $description, bool $isRecurring): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO holidays (holiday_date, name, description, is_recurring)
             VALUES (:holiday_date, :name, :description, :is_recurring)
             ON DUPLICATE KEY UPDATE name = VALUES(name), description = VALUES(description), is_recurring = VALUES(is_recurring)'
        );
        $stmt->execute([
            ':holiday_date' => $date,
            ':name' => trim($name),
            ':description' => $description !== null ? trim($description) : null,
            ':is_recurring' => $isRecurring ? 1 : 0,
        ]);
    }

    public function deleteHoliday(int $id): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM holidays WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }
}
