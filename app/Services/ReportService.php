<?php

declare(strict_types=1);

namespace App\Services;

use App\Helpers\Database;
use PDO;

/**
 * Dashboard analytics and filterable report queries.
 */
final class ReportService
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
    }

    /**
     * @return array<string, mixed>
     */
    public function getEmployeeDashboard(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT
                COUNT(*) AS total,
                SUM(status = 'open') AS open_count,
                SUM(status = 'assigned') AS assigned_count,
                SUM(status = 'in_progress') AS in_progress_count,
                SUM(status = 'pending') AS pending_count,
                SUM(status = 'resolved') AS resolved_count
             FROM tickets
             WHERE submitted_by = :uid"
        );
        $stmt->execute([':uid' => $userId]);
        $stats = $stmt->fetch() ?: [];

        $recentStmt = $this->pdo->prepare(
            'SELECT t.*, c.name AS category_name, asg.full_name AS assigned_to_name
             FROM tickets t
             INNER JOIN ticket_categories c ON c.id = t.category_id
             LEFT JOIN users asg ON asg.id = t.assigned_to
             WHERE t.submitted_by = :uid
             ORDER BY t.updated_at DESC
             LIMIT 8'
        );
        $recentStmt->execute([':uid' => $userId]);

        return ['stats' => $stats, 'recentTickets' => $recentStmt->fetchAll()];
    }

    /**
     * @return array<string, mixed>
     */
    public function getItSupportDashboard(int $userId, bool $canViewUnassigned): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT
                SUM(assigned_to = :uid1) AS total_assigned,
                SUM(assigned_to = :uid2 AND priority = 'critical' AND status NOT IN ('resolved','closed')) AS critical_count,
                SUM(assigned_to = :uid3 AND priority = 'high' AND status NOT IN ('resolved','closed')) AS high_count,
                SUM(assigned_to = :uid4 AND status = 'in_progress') AS in_progress_count,
                SUM(assigned_to = :uid5 AND status = 'pending') AS pending_count,
                SUM(assigned_to = :uid6 AND is_overdue = 1 AND status NOT IN ('resolved','closed')) AS overdue_count,
                SUM(assigned_to = :uid7 AND status IN ('resolved','closed')) AS resolved_count
             FROM tickets"
        );
        $stmt->execute([
            ':uid1' => $userId,
            ':uid2' => $userId,
            ':uid3' => $userId,
            ':uid4' => $userId,
            ':uid5' => $userId,
            ':uid6' => $userId,
            ':uid7' => $userId,
        ]);
        $stats = $stmt->fetch() ?: [];

        $stats['unassigned_count'] = $canViewUnassigned
            ? (int) $this->pdo->query("SELECT COUNT(*) FROM tickets WHERE assigned_to IS NULL AND status IN ('open','reopened')")->fetchColumn()
            : 0;

        $myQueueStmt = $this->pdo->prepare(
            "SELECT t.*, c.name AS category_name, sub.full_name AS submitted_by_name
             FROM tickets t
             INNER JOIN ticket_categories c ON c.id = t.category_id
             INNER JOIN users sub ON sub.id = t.submitted_by
             WHERE t.assigned_to = :uid
             ORDER BY t.is_overdue DESC, FIELD(t.priority, 'critical', 'high', 'medium', 'low'), t.created_at ASC
             LIMIT 10"
        );
        $myQueueStmt->execute([':uid' => $userId]);

        $unassigned = [];
        if ($canViewUnassigned) {
            $unassigned = $this->pdo->query(
                "SELECT t.*, c.name AS category_name, sub.full_name AS submitted_by_name
                 FROM tickets t
                 INNER JOIN ticket_categories c ON c.id = t.category_id
                 INNER JOIN users sub ON sub.id = t.submitted_by
                 WHERE t.assigned_to IS NULL AND t.status IN ('open','reopened')
                 ORDER BY FIELD(t.priority, 'critical', 'high', 'medium', 'low'), t.created_at ASC
                 LIMIT 8"
            )->fetchAll();
        }

        return [
            'stats' => $stats,
            'myQueue' => $myQueueStmt->fetchAll(),
            'unassignedQueue' => $unassigned,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getAdminDashboard(): array
    {
        $counts = $this->pdo->query(
            "SELECT
                (SELECT COUNT(*) FROM users u INNER JOIN roles r ON r.id = u.role_id WHERE r.slug = 'employee') AS total_employees,
                (SELECT COUNT(*) FROM users u INNER JOIN roles r ON r.id = u.role_id WHERE r.slug = 'it_support') AS total_it_staff,
                (SELECT COUNT(*) FROM departments) AS total_departments,
                (SELECT COUNT(*) FROM equipment) AS total_equipment"
        )->fetch() ?: [];

        $ticketStats = $this->pdo->query(
            "SELECT
                COUNT(*) AS total_tickets,
                SUM(status = 'open') AS open_count,
                SUM(status = 'assigned') AS assigned_count,
                SUM(status = 'in_progress') AS in_progress_count,
                SUM(status = 'pending') AS pending_count,
                SUM(status = 'resolved') AS resolved_count,
                SUM(status = 'closed') AS closed_count,
                SUM(priority = 'critical' AND status NOT IN ('resolved','closed')) AS critical_count,
                SUM(is_overdue = 1 AND status NOT IN ('resolved','closed')) AS overdue_count
             FROM tickets"
        )->fetch() ?: [];

        $byCategory = $this->pdo->query(
            'SELECT c.name AS label, COUNT(t.id) AS total
             FROM ticket_categories c
             LEFT JOIN tickets t ON t.category_id = c.id
             GROUP BY c.id, c.name
             ORDER BY total DESC'
        )->fetchAll();

        $byPriority = $this->pdo->query(
            "SELECT priority AS label, COUNT(*) AS total
             FROM tickets
             GROUP BY priority
             ORDER BY FIELD(priority, 'critical', 'high', 'medium', 'low')"
        )->fetchAll();

        $byStatus = $this->pdo->query(
            'SELECT status AS label, COUNT(*) AS total
             FROM tickets
             GROUP BY status'
        )->fetchAll();

        $monthlyTrend = $this->pdo->query(
            "SELECT DATE_FORMAT(created_at, '%Y-%m') AS label, COUNT(*) AS total
             FROM tickets
             GROUP BY DATE_FORMAT(created_at, '%Y-%m')
             ORDER BY label ASC
             LIMIT 12"
        )->fetchAll();

        $equipmentCondition = $this->pdo->query(
            'SELECT equipment_condition AS label, COUNT(*) AS total
             FROM equipment
             GROUP BY equipment_condition'
        )->fetchAll();

        $workload = $this->pdo->query(
            "SELECT u.full_name AS label, COUNT(t.id) AS total
             FROM users u
             INNER JOIN roles r ON r.id = u.role_id
             LEFT JOIN tickets t ON t.assigned_to = u.id AND t.status NOT IN ('closed')
             WHERE r.slug IN ('it_support', 'admin') AND u.status = 'active'
             GROUP BY u.id, u.full_name
             ORDER BY total DESC"
        )->fetchAll();

        $slaPerf = $this->pdo->query(
            "SELECT
                SUM(CASE WHEN is_overdue = 0 THEN 1 ELSE 0 END) AS within_sla,
                SUM(CASE WHEN is_overdue = 1 THEN 1 ELSE 0 END) AS breached_sla
             FROM tickets"
        )->fetch() ?: ['within_sla' => 0, 'breached_sla' => 0];

        return [
            'counts' => array_merge($counts, $ticketStats),
            'charts' => [
                'byCategory' => $byCategory,
                'byPriority' => $byPriority,
                'byStatus' => $byStatus,
                'monthlyTrend' => $monthlyTrend,
                'equipmentCondition' => $equipmentCondition,
                'workload' => $workload,
                'slaPerf' => $slaPerf,
            ],
        ];
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<int, array<string, mixed>>
     */
    public function queryReportRows(array $filters): array
    {
        ['whereSql' => $whereSql, 'params' => $params] = $this->buildReportFilterClause($filters);

        $stmt = $this->pdo->prepare(
            "SELECT t.id, t.ticket_number, t.subject, c.name AS category_name, t.priority, t.status,
                    d.name AS department_name, sub.full_name AS submitted_by_name,
                    COALESCE(asg.full_name, 'Unassigned') AS assigned_to_name,
                    COALESCE(eq.equipment_type, 'N/A') AS equipment_type,
                    t.is_overdue, t.created_at, t.resolved_at
             FROM tickets t
             INNER JOIN ticket_categories c ON c.id = t.category_id
             INNER JOIN users sub ON sub.id = t.submitted_by
             INNER JOIN departments d ON d.id = sub.department_id
             LEFT JOIN users asg ON asg.id = t.assigned_to
             LEFT JOIN equipment eq ON eq.id = t.equipment_id
             {$whereSql}
             ORDER BY t.created_at DESC
             LIMIT 1000"
        );
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Aggregated KPI metrics and chart datasets matching the active report filters.
     *
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function getReportAnalytics(array $filters): array
    {
        ['whereSql' => $whereSql, 'params' => $params] = $this->buildReportFilterClause($filters);

        $baseFrom = "FROM tickets t
             INNER JOIN ticket_categories c ON c.id = t.category_id
             INNER JOIN users sub ON sub.id = t.submitted_by
             INNER JOIN departments d ON d.id = sub.department_id
             LEFT JOIN users asg ON asg.id = t.assigned_to
             LEFT JOIN equipment eq ON eq.id = t.equipment_id
             {$whereSql}";

        $summaryStmt = $this->pdo->prepare(
            "SELECT
                COUNT(*) AS total_tickets,
                SUM(CASE WHEN t.status NOT IN ('resolved', 'closed') THEN 1 ELSE 0 END) AS active_count,
                SUM(CASE WHEN t.status IN ('resolved', 'closed') THEN 1 ELSE 0 END) AS resolved_count,
                SUM(CASE WHEN t.is_overdue = 1 THEN 1 ELSE 0 END) AS overdue_count,
                SUM(CASE WHEN t.is_overdue = 0 THEN 1 ELSE 0 END) AS within_sla_count,
                SUM(CASE WHEN t.priority = 'critical' THEN 1 ELSE 0 END) AS critical_count,
                ROUND(AVG(CASE WHEN t.resolved_at IS NOT NULL THEN TIMESTAMPDIFF(MINUTE, t.created_at, t.resolved_at) / 60.0 END), 1) AS avg_resolution_hours
             {$baseFrom}"
        );
        $summaryStmt->execute($params);
        $rawSummary = $summaryStmt->fetch() ?: [];

        $totalTickets = (int) ($rawSummary['total_tickets'] ?? 0);
        $resolvedCount = (int) ($rawSummary['resolved_count'] ?? 0);
        $withinSlaCount = (int) ($rawSummary['within_sla_count'] ?? 0);

        $summary = [
            'total_tickets' => $totalTickets,
            'active_count' => (int) ($rawSummary['active_count'] ?? 0),
            'resolved_count' => $resolvedCount,
            'overdue_count' => (int) ($rawSummary['overdue_count'] ?? 0),
            'within_sla_count' => $withinSlaCount,
            'critical_count' => (int) ($rawSummary['critical_count'] ?? 0),
            'avg_resolution_hours' => $rawSummary['avg_resolution_hours'] !== null ? (float) $rawSummary['avg_resolution_hours'] : null,
            'resolution_rate' => $totalTickets > 0 ? round(($resolvedCount / $totalTickets) * 100, 1) : 0.0,
            'sla_compliance_rate' => $totalTickets > 0 ? round(($withinSlaCount / $totalTickets) * 100, 1) : 0.0,
        ];

        $trendStmt = $this->pdo->prepare(
            "SELECT DATE(t.created_at) AS label,
                    COUNT(*) AS total,
                    SUM(CASE WHEN t.status IN ('resolved', 'closed') THEN 1 ELSE 0 END) AS resolved_total,
                    SUM(CASE WHEN t.is_overdue = 1 THEN 1 ELSE 0 END) AS overdue_total
             {$baseFrom}
             GROUP BY DATE(t.created_at)
             ORDER BY label ASC"
        );
        $trendStmt->execute($params);
        $trendRows = $trendStmt->fetchAll();

        // Collapse to monthly buckets when the filtered span covers many distinct days.
        if (count($trendRows) > 45) {
            $monthly = [];
            foreach ($trendRows as $tr) {
                $month = substr((string) $tr['label'], 0, 7);
                if (!isset($monthly[$month])) {
                    $monthly[$month] = ['label' => $month, 'total' => 0, 'resolved_total' => 0, 'overdue_total' => 0];
                }
                $monthly[$month]['total'] += (int) $tr['total'];
                $monthly[$month]['resolved_total'] += (int) $tr['resolved_total'];
                $monthly[$month]['overdue_total'] += (int) $tr['overdue_total'];
            }
            $trendRows = array_values($monthly);
        }

        $fetchGrouped = function (string $selectExpr, string $groupExpr, string $orderExpr, int $limit = 0) use ($baseFrom, $params): array {
            $limitSql = $limit > 0 ? " LIMIT {$limit}" : '';
            $stmt = $this->pdo->prepare(
                "SELECT {$selectExpr} AS label, COUNT(*) AS total
                 {$baseFrom}
                 GROUP BY {$groupExpr}
                 ORDER BY {$orderExpr}{$limitSql}"
            );
            $stmt->execute($params);
            return $stmt->fetchAll();
        };

        return [
            'summary' => $summary,
            'charts' => [
                'trend' => $trendRows,
                'byStatus' => $fetchGrouped('t.status', 't.status', "FIELD(t.status, 'open', 'assigned', 'in_progress', 'pending', 'resolved', 'closed', 'reopened')"),
                'byPriority' => $fetchGrouped('t.priority', 't.priority', "FIELD(t.priority, 'critical', 'high', 'medium', 'low')"),
                'byCategory' => $fetchGrouped('c.name', 'c.id, c.name', 'total DESC', 10),
                'byDepartment' => $fetchGrouped('d.name', 'd.id, d.name', 'total DESC', 10),
                'byAssignee' => $fetchGrouped("COALESCE(asg.full_name, 'Unassigned')", "COALESCE(asg.full_name, 'Unassigned')", 'total DESC', 10),
            ],
        ];
    }

    /**
     * @param array<string, mixed> $filters
     * @return array{whereSql: string, params: array<string, mixed>}
     */
    private function buildReportFilterClause(array $filters): array
    {
        $where = [];
        $params = [];

        if (!empty($filters['date_from'])) {
            $where[] = 'DATE(t.created_at) >= :date_from';
            $params[':date_from'] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $where[] = 'DATE(t.created_at) <= :date_to';
            $params[':date_to'] = $filters['date_to'];
        }
        if (!empty($filters['department_id']) && preg_match('/^\d+$/', (string) $filters['department_id'])) {
            $where[] = 'sub.department_id = :department_id';
            $params[':department_id'] = (int) $filters['department_id'];
        }
        if (!empty($filters['category_id']) && preg_match('/^\d+$/', (string) $filters['category_id'])) {
            $where[] = 't.category_id = :category_id';
            $params[':category_id'] = (int) $filters['category_id'];
        }
        if (!empty($filters['priority']) && in_array($filters['priority'], TicketService::PRIORITIES, true)) {
            $where[] = 't.priority = :priority';
            $params[':priority'] = $filters['priority'];
        }
        if (!empty($filters['status']) && in_array($filters['status'], TicketService::STATUSES, true)) {
            $where[] = 't.status = :status';
            $params[':status'] = $filters['status'];
        }
        if (!empty($filters['assigned_to']) && preg_match('/^\d+$/', (string) $filters['assigned_to'])) {
            $where[] = 't.assigned_to = :assigned_to';
            $params[':assigned_to'] = (int) $filters['assigned_to'];
        }
        if (!empty($filters['equipment_type']) && in_array($filters['equipment_type'], EquipmentService::TYPES, true)) {
            $where[] = 'eq.equipment_type = :equipment_type';
            $params[':equipment_type'] = $filters['equipment_type'];
        }

        return [
            'whereSql' => $where !== [] ? ('WHERE ' . implode(' AND ', $where)) : '',
            'params' => $params,
        ];
    }
}
