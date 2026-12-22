<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Helpers\Database;
use PDO;

/**
 * Repository for internal user notifications.
 */
final class NotificationRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
    }

    public function create(int $userId, ?int $ticketId, string $eventType, string $title, string $message): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO notifications (user_id, ticket_id, event_type, title, message, is_read, created_at)
             VALUES (:user_id, :ticket_id, :event_type, :title, :message, 0, UTC_TIMESTAMP())'
        );
        $stmt->execute([
            ':user_id' => $userId,
            ':ticket_id' => $ticketId,
            ':event_type' => mb_substr($eventType, 0, 80),
            ':title' => mb_substr($title, 0, 160),
            ':message' => $message,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function countUnreadForUser(int $userId): int
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = :user_id AND is_read = 0');
        $stmt->execute([':user_id' => $userId]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * @return array{rows: array<int, array<string, mixed>>, total: int}
     */
    public function paginateForUser(int $userId, int $page = 1, int $perPage = 20): array
    {
        $countStmt = $this->pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = :user_id');
        $countStmt->execute([':user_id' => $userId]);
        $total = (int) $countStmt->fetchColumn();

        $offset = max(0, ($page - 1) * $perPage);
        $stmt = $this->pdo->prepare(
            'SELECT n.*, t.ticket_number
             FROM notifications n
             LEFT JOIN tickets t ON t.id = n.ticket_id
             WHERE n.user_id = :user_id
             ORDER BY n.is_read ASC, n.id DESC
             LIMIT :limit OFFSET :offset'
        );
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return ['rows' => $stmt->fetchAll(), 'total' => $total];
    }

    public function markReadForUser(int $notificationId, int $userId): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE notifications
             SET is_read = 1, read_at = UTC_TIMESTAMP()
             WHERE id = :id AND user_id = :user_id AND is_read = 0'
        );
        $stmt->execute([':id' => $notificationId, ':user_id' => $userId]);
        return $stmt->rowCount() > 0;
    }

    public function markAllReadForUser(int $userId): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE notifications SET is_read = 1, read_at = UTC_TIMESTAMP() WHERE user_id = :user_id AND is_read = 0'
        );
        $stmt->execute([':user_id' => $userId]);
    }
}
