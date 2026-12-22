<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Helpers\Database;
use PDO;

/**
 * Repository for immutable centralized audit_logs records.
 */
final class AuditLogRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
    }

    /**
     * @param array<string, mixed>|null $metadata
     */
    public function insert(
        ?int $userId,
        string $action,
        string $entityType,
        ?string $entityId,
        ?string $ipAddress,
        ?string $userAgent,
        string $result,
        ?array $metadata = null
    ): void {
        $stmt = $this->pdo->prepare(
            'INSERT INTO audit_logs (user_id, action, entity_type, entity_id, ip_address, user_agent, result, metadata_json, created_at)
             VALUES (:user_id, :action, :entity_type, :entity_id, :ip_address, :user_agent, :result, :metadata_json, UTC_TIMESTAMP())'
        );

        $json = $metadata !== null && $metadata !== []
            ? json_encode($metadata, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)
            : null;

        $stmt->execute([
            ':user_id' => $userId,
            ':action' => mb_substr($action, 0, 100),
            ':entity_type' => mb_substr($entityType, 0, 80),
            ':entity_id' => $entityId !== null ? mb_substr($entityId, 0, 64) : null,
            ':ip_address' => $ipAddress !== null ? mb_substr($ipAddress, 0, 45) : null,
            ':user_agent' => $userAgent !== null ? mb_substr($userAgent, 0, 255) : null,
            ':result' => in_array($result, ['success', 'failure', 'denied'], true) ? $result : 'success',
            ':metadata_json' => $json,
        ]);
    }

    /**
     * @param array<string, mixed> $filters
     * @return array{rows: array<int, array<string, mixed>>, total: int}
     */
    public function paginate(array $filters, int $page = 1, int $perPage = 25): array
    {
        $where = [];
        $params = [];

        if (!empty($filters['action'])) {
            $where[] = 'a.action LIKE :action';
            $params[':action'] = '%' . trim((string) $filters['action']) . '%';
        }
        if (!empty($filters['result']) && in_array($filters['result'], ['success', 'failure', 'denied'], true)) {
            $where[] = 'a.result = :result';
            $params[':result'] = $filters['result'];
        }
        if (!empty($filters['entity_type'])) {
            $where[] = 'a.entity_type = :entity_type';
            $params[':entity_type'] = trim((string) $filters['entity_type']);
        }
        if (!empty($filters['search'])) {
            $where[] = '(a.action LIKE :search OR a.entity_id LIKE :search OR u.email LIKE :search OR u.full_name LIKE :search)';
            $params[':search'] = '%' . trim((string) $filters['search']) . '%';
        }

        $whereSql = $where !== [] ? ('WHERE ' . implode(' AND ', $where)) : '';

        $countStmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM audit_logs a LEFT JOIN users u ON u.id = a.user_id {$whereSql}"
        );
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $offset = max(0, ($page - 1) * $perPage);
        $sql = "SELECT a.*, u.full_name AS actor_name, u.email AS actor_email
                FROM audit_logs a
                LEFT JOIN users u ON u.id = a.user_id
                {$whereSql}
                ORDER BY a.id DESC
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
}
