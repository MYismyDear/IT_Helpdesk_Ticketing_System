<?php

declare(strict_types=1);

namespace App\Services;

use App\Helpers\Config;
use App\Helpers\Database;
use App\Repositories\NotificationRepository;
use PDO;

/**
 * Generates internal notifications and optional email log/SMTP dispatches.
 */
final class NotificationService
{
    private NotificationRepository $repo;
    private PDO $pdo;

    public function __construct(?NotificationRepository $repo = null, ?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
        $this->repo = $repo ?? new NotificationRepository($this->pdo);
    }

    public function notifyUser(int $userId, ?int $ticketId, string $eventType, string $title, string $message): void
    {
        $this->repo->create($userId, $ticketId, $eventType, $title, $message);
        $this->dispatchOptionalEmail($userId, $title, $message);
    }

    public function notifyAdminsAndAssignee(?int $ticketId, ?int $assigneeId, string $eventType, string $title, string $message): void
    {
        $notified = [];
        if ($assigneeId !== null && $assigneeId > 0) {
            $this->notifyUser($assigneeId, $ticketId, $eventType, $title, $message);
            $notified[$assigneeId] = true;
        }

        $stmt = $this->pdo->query(
            "SELECT u.id FROM users u INNER JOIN roles r ON r.id = u.role_id WHERE r.slug = 'admin' AND u.status = 'active'"
        );
        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $adminId) {
            $aid = (int) $adminId;
            if (!isset($notified[$aid])) {
                $this->notifyUser($aid, $ticketId, $eventType, $title, $message);
                $notified[$aid] = true;
            }
        }
    }

    private function dispatchOptionalEmail(int $userId, string $subject, string $body): void
    {
        $enabled = filter_var($_ENV['MAIL_ENABLED'] ?? false, FILTER_VALIDATE_BOOLEAN);
        if (!$enabled) {
            return;
        }

        $stmt = $this->pdo->prepare('SELECT email FROM users WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $userId]);
        $email = $stmt->fetchColumn();
        if (!is_string($email) || $email === '') {
            return;
        }

        $logDir = (string) Config::get('app.storage_path', dirname(__DIR__, 2) . '/storage') . '/logs';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0750, true);
        }
        $line = sprintf("[%s] MAIL TO=%s SUBJECT=%s BODY=%s\n", gmdate('Y-m-d\TH:i:s\Z'), $email, $subject, $body);
        @file_put_contents($logDir . '/mail_preview.log', $line, FILE_APPEND | LOCK_EX);
    }
}
