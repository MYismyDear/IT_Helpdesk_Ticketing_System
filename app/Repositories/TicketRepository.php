<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Helpers\Database;
use App\Validators\Validator;
use PDO;

/**
 * Repository for tickets, comments, attachments, and history.
 */
final class TicketRepository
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
            'SELECT t.*,
                    c.name AS category_name,
                    sub.full_name AS submitted_by_name, sub.email AS submitted_by_email, sub.employee_id AS submitted_by_emp_id,
                    d.name AS submitter_department,
                    asg.full_name AS assigned_to_name, asg.employee_id AS assigned_to_emp_id,
                    eq.equipment_code, eq.equipment_type, eq.brand, eq.model, eq.serial_number, eq.equipment_condition
             FROM tickets t
             INNER JOIN ticket_categories c ON c.id = t.category_id
             INNER JOIN users sub ON sub.id = t.submitted_by
             INNER JOIN departments d ON d.id = sub.department_id
             LEFT JOIN users asg ON asg.id = t.assigned_to
             LEFT JOIN equipment eq ON eq.id = t.equipment_id
             WHERE t.id = :id
             LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    /**
     * @param array<string, mixed> $filters
     * @return array{rows: array<int, array<string, mixed>>, total: int}
     */
    public function paginateScoped(
        int $userId,
        string $roleSlug,
        bool $canViewUnassigned,
        bool $canViewAll,
        array $filters = [],
        int $page = 1,
        int $perPage = 15
    ): array {
        $where = [];
        $params = [];

        // Enforce mandatory data scope by role/permissions
        if ($roleSlug === 'admin' || $canViewAll) {
            // Unrestricted scope
        } elseif ($roleSlug === 'it_support') {
            if ($canViewUnassigned) {
                $where[] = '(t.assigned_to = :scope_uid OR t.assigned_to IS NULL OR t.submitted_by = :scope_sub_uid)';
                $params[':scope_uid'] = $userId;
                $params[':scope_sub_uid'] = $userId;
            } else {
                $where[] = '(t.assigned_to = :scope_uid OR t.submitted_by = :scope_sub_uid)';
                $params[':scope_uid'] = $userId;
                $params[':scope_sub_uid'] = $userId;
            }
        } else {
            $where[] = 't.submitted_by = :scope_uid';
            $params[':scope_uid'] = $userId;
        }

        if (!empty($filters['search'])) {
            $where[] = '(t.ticket_number LIKE :search OR t.subject LIKE :search OR sub.full_name LIKE :search)';
            $params[':search'] = '%' . trim((string) $filters['search']) . '%';
        }
        if (!empty($filters['status']) && in_array($filters['status'], ['open', 'assigned', 'in_progress', 'pending', 'resolved', 'closed', 'reopened'], true)) {
            $where[] = 't.status = :status';
            $params[':status'] = $filters['status'];
        }
        if (!empty($filters['priority']) && in_array($filters['priority'], ['low', 'medium', 'high', 'critical'], true)) {
            $where[] = 't.priority = :priority';
            $params[':priority'] = $filters['priority'];
        }
        if (!empty($filters['category_id']) && preg_match('/^\d+$/', (string) $filters['category_id'])) {
            $where[] = 't.category_id = :category_id';
            $params[':category_id'] = (int) $filters['category_id'];
        }
        if (!empty($filters['overdue']) && $filters['overdue'] === '1') {
            $where[] = 't.is_overdue = 1';
        }
        if (!empty($filters['queue']) && $filters['queue'] === 'unassigned') {
            $where[] = 't.assigned_to IS NULL';
        } elseif (!empty($filters['queue']) && $filters['queue'] === 'mine') {
            $where[] = 't.assigned_to = :mine_uid';
            $params[':mine_uid'] = $userId;
        }

        $whereSql = $where !== [] ? ('WHERE ' . implode(' AND ', $where)) : '';

        $sortCol = Validator::safeSortColumn((string) ($filters['sort'] ?? 'created_at'), [
            'created_at' => 't.created_at',
            'priority' => "FIELD(t.priority, 'low', 'medium', 'high', 'critical')",
            'status' => 't.status',
            'due' => 't.sla_resolution_due_at',
        ], 'created_at');
        $sortDir = Validator::safeSortDirection((string) ($filters['dir'] ?? 'DESC'));

        $countStmt = $this->pdo->prepare(
            "SELECT COUNT(*)
             FROM tickets t
             INNER JOIN users sub ON sub.id = t.submitted_by
             {$whereSql}"
        );
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $offset = max(0, ($page - 1) * $perPage);
        $sql = "SELECT t.*,
                       c.name AS category_name,
                       sub.full_name AS submitted_by_name,
                       asg.full_name AS assigned_to_name
                FROM tickets t
                INNER JOIN ticket_categories c ON c.id = t.category_id
                INNER JOIN users sub ON sub.id = t.submitted_by
                LEFT JOIN users asg ON asg.id = t.assigned_to
                {$whereSql}
                ORDER BY {$sortCol} {$sortDir}, t.id DESC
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

    public function generateNextTicketNumber(): string
    {
        $nextId = (int) $this->pdo->query('SELECT COALESCE(MAX(id), 0) + 1 FROM tickets FOR UPDATE')->fetchColumn();
        return sprintf('TKT-%s-%05d', gmdate('Y'), $nextId);
    }

    /**
     * @param array<string, mixed> $data
     */
    public function insertTicket(array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO tickets (
                ticket_number, subject, description, category_id, equipment_id, equipment_name,
                office_location, room_number, priority, status, submitted_by,
                sla_response_due_at, sla_resolution_due_at, created_at, updated_at
            ) VALUES (
                :ticket_number, :subject, :description, :category_id, :equipment_id, :equipment_name,
                :office_location, :room_number, :priority, :status, :submitted_by,
                :sla_response_due_at, :sla_resolution_due_at, UTC_TIMESTAMP(), UTC_TIMESTAMP()
            )'
        );
        $stmt->execute([
            ':ticket_number' => $data['ticket_number'],
            ':subject' => $data['subject'],
            ':description' => $data['description'],
            ':category_id' => $data['category_id'],
            ':equipment_id' => $data['equipment_id'],
            ':equipment_name' => $data['equipment_name'],
            ':office_location' => $data['office_location'],
            ':room_number' => $data['room_number'],
            ':priority' => $data['priority'],
            ':status' => $data['status'],
            ':submitted_by' => $data['submitted_by'],
            ':sla_response_due_at' => $data['sla_response_due_at'],
            ':sla_resolution_due_at' => $data['sla_resolution_due_at'],
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function updateEmployeeEditableFields(
        int $ticketId,
        string $subject,
        string $description,
        int $categoryId,
        ?int $equipmentId,
        ?string $equipmentName,
        string $officeLocation,
        string $roomNumber
    ): void {
        $stmt = $this->pdo->prepare(
            'UPDATE tickets
             SET subject = :subject,
                 description = :description,
                 category_id = :category_id,
                 equipment_id = :equipment_id,
                 equipment_name = :equipment_name,
                 office_location = :office_location,
                 room_number = :room_number,
                 updated_at = UTC_TIMESTAMP()
             WHERE id = :id'
        );
        $stmt->execute([
            ':subject' => $subject,
            ':description' => $description,
            ':category_id' => $categoryId,
            ':equipment_id' => $equipmentId,
            ':equipment_name' => $equipmentName,
            ':office_location' => $officeLocation,
            ':room_number' => $roomNumber,
            ':id' => $ticketId,
        ]);
    }

    public function assignTicket(int $ticketId, int $assigneeId, string $newStatus): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE tickets
             SET assigned_to = :assigned_to,
                 status = :status,
                 first_responded_at = COALESCE(first_responded_at, UTC_TIMESTAMP()),
                 updated_at = UTC_TIMESTAMP()
             WHERE id = :id'
        );
        $stmt->execute([
            ':assigned_to' => $assigneeId,
            ':status' => $newStatus,
            ':id' => $ticketId,
        ]);
    }

    public function updateStatusAndNotes(
        int $ticketId,
        string $status,
        string $priority,
        ?string $diagnosis,
        ?string $resolutionDetails
    ): void {
        $resolvedExpr = $status === 'resolved' ? 'COALESCE(resolved_at, UTC_TIMESTAMP())' : ($status === 'reopened' ? 'NULL' : 'resolved_at');
        $closedExpr = $status === 'closed' ? 'COALESCE(closed_at, UTC_TIMESTAMP())' : ($status === 'reopened' ? 'NULL' : 'closed_at');

        $stmt = $this->pdo->prepare(
            "UPDATE tickets
             SET status = :status,
                 priority = :priority,
                 diagnosis = :diagnosis,
                 resolution_details = :resolution_details,
                 first_responded_at = COALESCE(first_responded_at, UTC_TIMESTAMP()),
                 resolved_at = {$resolvedExpr},
                 closed_at = {$closedExpr},
                 is_overdue = CASE WHEN :status_chk IN ('resolved', 'closed') THEN 0 ELSE is_overdue END,
                 updated_at = UTC_TIMESTAMP()
             WHERE id = :id"
        );
        $stmt->execute([
            ':status' => $status,
            ':priority' => $priority,
            ':diagnosis' => $diagnosis,
            ':resolution_details' => $resolutionDetails,
            ':status_chk' => $status,
            ':id' => $ticketId,
        ]);
    }

    public function addComment(int $ticketId, int $userId, string $type, string $body): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO ticket_comments (ticket_id, user_id, comment_type, body, created_at, updated_at)
             VALUES (:ticket_id, :user_id, :comment_type, :body, UTC_TIMESTAMP(), UTC_TIMESTAMP())'
        );
        $stmt->execute([
            ':ticket_id' => $ticketId,
            ':user_id' => $userId,
            ':comment_type' => $type,
            ':body' => $body,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getComments(int $ticketId, bool $includeInternal): array
    {
        $sql = 'SELECT tc.*, u.full_name AS author_name, r.name AS author_role
                FROM ticket_comments tc
                INNER JOIN users u ON u.id = tc.user_id
                INNER JOIN roles r ON r.id = u.role_id
                WHERE tc.ticket_id = :ticket_id';
        if (!$includeInternal) {
            $sql .= " AND tc.comment_type != 'internal_note'";
        }
        $sql .= ' ORDER BY tc.created_at ASC, tc.id ASC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':ticket_id' => $ticketId]);
        return $stmt->fetchAll();
    }

    public function addAttachment(
        int $ticketId,
        ?int $commentId,
        int $uploadedBy,
        string $originalFilename,
        string $storedFilename,
        string $mimeType,
        int $fileSize,
        string $sha256
    ): int {
        $stmt = $this->pdo->prepare(
            'INSERT INTO ticket_attachments (
                ticket_id, comment_id, uploaded_by, original_filename, stored_filename, mime_type, file_size, sha256_hash, created_at
            ) VALUES (
                :ticket_id, :comment_id, :uploaded_by, :original_filename, :stored_filename, :mime_type, :file_size, :sha256_hash, UTC_TIMESTAMP()
            )'
        );
        $stmt->execute([
            ':ticket_id' => $ticketId,
            ':comment_id' => $commentId,
            ':uploaded_by' => $uploadedBy,
            ':original_filename' => $originalFilename,
            ':stored_filename' => $storedFilename,
            ':mime_type' => $mimeType,
            ':file_size' => $fileSize,
            ':sha256_hash' => $sha256,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getAttachments(int $ticketId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT ta.*, u.full_name AS uploader_name
             FROM ticket_attachments ta
             INNER JOIN users u ON u.id = ta.uploaded_by
             WHERE ta.ticket_id = :ticket_id
             ORDER BY ta.created_at ASC, ta.id ASC'
        );
        $stmt->execute([':ticket_id' => $ticketId]);
        return $stmt->fetchAll();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findAttachmentById(int $attachmentId): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM ticket_attachments WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $attachmentId]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    public function addHistory(
        int $ticketId,
        ?int $userId,
        string $action,
        ?string $fieldName = null,
        ?string $oldValue = null,
        ?string $newValue = null,
        ?string $notes = null
    ): void {
        $stmt = $this->pdo->prepare(
            'INSERT INTO ticket_history (ticket_id, user_id, action, field_name, old_value, new_value, notes, created_at)
             VALUES (:ticket_id, :user_id, :action, :field_name, :old_value, :new_value, :notes, UTC_TIMESTAMP())'
        );
        $stmt->execute([
            ':ticket_id' => $ticketId,
            ':user_id' => $userId,
            ':action' => $action,
            ':field_name' => $fieldName,
            ':old_value' => $oldValue,
            ':new_value' => $newValue,
            ':notes' => $notes,
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getHistory(int $ticketId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT th.*, u.full_name AS actor_name
             FROM ticket_history th
             LEFT JOIN users u ON u.id = th.user_id
             WHERE th.ticket_id = :ticket_id
             ORDER BY th.created_at ASC, th.id ASC'
        );
        $stmt->execute([':ticket_id' => $ticketId]);
        return $stmt->fetchAll();
    }
}
