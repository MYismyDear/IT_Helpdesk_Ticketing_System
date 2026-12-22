<?php

declare(strict_types=1);

namespace App\Services;

use App\Helpers\Auth;
use App\Helpers\Database;
use App\Helpers\Request;
use App\Repositories\CategoryRepository;
use App\Repositories\TicketRepository;
use App\Repositories\UserRepository;
use App\Validators\Validator;
use PDO;
use Throwable;

/**
 * Ticket domain service enforcing lifecycle workflow, RBAC, IDOR checks, SLA deadlines, and history.
 */
final class TicketService
{
    public const STATUSES = ['open', 'assigned', 'in_progress', 'pending', 'resolved', 'closed', 'reopened'];
    public const PRIORITIES = ['low', 'medium', 'high', 'critical'];

    private const VALID_TRANSITIONS = [
        'open' => ['assigned', 'in_progress', 'pending', 'resolved', 'closed'],
        'assigned' => ['in_progress', 'pending', 'resolved', 'open'],
        'in_progress' => ['pending', 'resolved', 'assigned'],
        'pending' => ['in_progress', 'resolved', 'assigned'],
        'resolved' => ['closed', 'reopened'],
        'closed' => ['reopened'],
        'reopened' => ['assigned', 'in_progress', 'pending', 'resolved'],
    ];

    private TicketRepository $tickets;
    private CategoryRepository $categories;
    private UserRepository $users;
    private SlaService $sla;
    private NotificationService $notifications;
    private FileUploadService $uploads;
    private AuditLogService $audit;
    private PDO $pdo;

    public function __construct(
        ?TicketRepository $tickets = null,
        ?CategoryRepository $categories = null,
        ?UserRepository $users = null,
        ?SlaService $sla = null,
        ?NotificationService $notifications = null,
        ?FileUploadService $uploads = null,
        ?AuditLogService $audit = null,
        ?PDO $pdo = null
    ) {
        $this->pdo = $pdo ?? Database::connection();
        $this->tickets = $tickets ?? new TicketRepository($this->pdo);
        $this->categories = $categories ?? new CategoryRepository($this->pdo);
        $this->users = $users ?? new UserRepository($this->pdo);
        $this->notifications = $notifications ?? new NotificationService(null, $this->pdo);
        $this->sla = $sla ?? new SlaService(null, $this->notifications, $this->pdo);
        $this->uploads = $uploads ?? new FileUploadService();
        $this->audit = $audit ?? new AuditLogService();
    }

    /**
     * @param array<string, mixed> $ticket
     */
    public function canViewTicket(array $ticket, int $userId, string $roleSlug, bool $canViewUnassigned, bool $canViewAll): bool
    {
        if ($roleSlug === 'admin' || $canViewAll) {
            return true;
        }
        if ((int) $ticket['submitted_by'] === $userId) {
            return true;
        }
        if ($roleSlug === 'it_support') {
            if ((int) ($ticket['assigned_to'] ?? 0) === $userId) {
                return true;
            }
            if ($canViewUnassigned && $ticket['assigned_to'] === null) {
                return true;
            }
        }
        return false;
    }

    /**
     * @param array<string, mixed> $input
     * @param array<string, mixed>|null $file
     * @return array{ok: bool, error?: string, ticket_id?: int}
     */
    public function createTicket(array $input, ?array $file, int $userId, Request $request): array
    {
        $subject = trim((string) ($input['subject'] ?? ''));
        $description = trim((string) ($input['description'] ?? ''));
        $categoryId = (int) ($input['category_id'] ?? 0);
        $equipmentIdRaw = trim((string) ($input['equipment_id'] ?? ''));
        $equipmentId = $equipmentIdRaw !== '' ? (int) $equipmentIdRaw : null;
        $equipmentName = trim((string) ($input['equipment_name'] ?? ''));
        $officeLocation = trim((string) ($input['office_location'] ?? ''));
        $roomNumber = trim((string) ($input['room_number'] ?? ''));
        $priority = (string) ($input['priority'] ?? 'medium');

        $validator = (new Validator())
            ->required('subject', $subject, 'Ticket Subject')
            ->length('subject', $subject, 4, 200, 'Ticket Subject')
            ->required('description', $description, 'Description')
            ->length('description', $description, 10, 5000, 'Description')
            ->positiveInt('category_id', $categoryId, 'Ticket Category')
            ->required('office_location', $officeLocation, 'Office Location')
            ->length('office_location', $officeLocation, 2, 120, 'Office Location')
            ->required('room_number', $roomNumber, 'Room Number')
            ->length('room_number', $roomNumber, 1, 40, 'Room Number')
            ->in('priority', $priority, self::PRIORITIES, 'Priority');

        if ($validator->fails()) {
            return ['ok' => false, 'error' => $validator->firstError()];
        }

        $category = $this->categories->findById($categoryId);
        if ($category === null || (int) $category['is_active'] !== 1) {
            return ['ok' => false, 'error' => 'Selected ticket category is invalid.'];
        }

        // Verify optional equipment ID exists and resolve its official name if blank
        if ($equipmentId !== null) {
            $eqStmt = $this->pdo->prepare('SELECT id, name, assigned_user_id FROM equipment WHERE id = :id LIMIT 1');
            $eqStmt->execute([':id' => $equipmentId]);
            $eq = $eqStmt->fetch();
            if (!is_array($eq)) {
                return ['ok' => false, 'error' => 'Selected equipment record does not exist.'];
            }
            if (Auth::isEmployee() && $eq['assigned_user_id'] !== null && (int) $eq['assigned_user_id'] !== $userId) {
                return ['ok' => false, 'error' => 'You may only select equipment assigned to you or shared office equipment.'];
            }
            if ($equipmentName === '') {
                $equipmentName = (string) $eq['name'];
            }
        }

        $uploadedFileMeta = null;
        if ($file !== null && (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $uploadResult = $this->uploads->storeTicketAttachment($file);
            if (!$uploadResult['ok']) {
                return ['ok' => false, 'error' => (string) ($uploadResult['error'] ?? 'Attachment upload failed.')];
            }
            $uploadedFileMeta = $uploadResult;
        }

        $dueDates = $this->sla->calculateDueDates($priority);

        $this->pdo->beginTransaction();
        try {
            $ticketNumber = $this->tickets->generateNextTicketNumber();
            $ticketId = $this->tickets->insertTicket([
                'ticket_number' => $ticketNumber,
                'subject' => $subject,
                'description' => $description,
                'category_id' => $categoryId,
                'equipment_id' => $equipmentId,
                'equipment_name' => $equipmentName !== '' ? mb_substr($equipmentName, 0, 150) : null,
                'office_location' => $officeLocation,
                'room_number' => $roomNumber,
                'priority' => $priority,
                'status' => 'open',
                'submitted_by' => $userId,
                'sla_response_due_at' => $dueDates['response_due_at'],
                'sla_resolution_due_at' => $dueDates['resolution_due_at'],
            ]);

            if ($uploadedFileMeta !== null) {
                $this->tickets->addAttachment(
                    $ticketId,
                    null,
                    $userId,
                    (string) $uploadedFileMeta['original_filename'],
                    (string) $uploadedFileMeta['stored_filename'],
                    (string) $uploadedFileMeta['mime_type'],
                    (int) $uploadedFileMeta['file_size'],
                    (string) $uploadedFileMeta['sha256_hash']
                );
            }

            $this->tickets->addHistory($ticketId, $userId, 'ticket_created', 'status', null, 'open', 'Ticket submitted');
            $this->pdo->commit();
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }

        $this->notifications->notifyUser(
            $userId,
            $ticketId,
            'ticket_submitted',
            "Ticket Submitted: {$ticketNumber}",
            "Your support request \"{$subject}\" has been logged and queued."
        );
        $this->notifications->notifyAdminsAndAssignee(
            $ticketId,
            null,
            'ticket_submitted',
            "New {$priority} Ticket: {$ticketNumber}",
            "New ticket submitted: {$subject}"
        );
        $this->audit->log('ticket_created', 'ticket', $ticketId, 'success', ['ticket_number' => $ticketNumber, 'priority' => $priority], $userId, $request);

        return ['ok' => true, 'ticket_id' => $ticketId];
    }

    /**
     * @param array<string, mixed> $input
     * @return array{ok: bool, error?: string}
     */
    public function updateEmployeeTicket(int $ticketId, array $input, int $userId, Request $request): array
    {
        $ticket = $this->tickets->findById($ticketId);
        if ($ticket === null || (int) $ticket['submitted_by'] !== $userId) {
            return ['ok' => false, 'error' => 'Ticket not found or access denied.'];
        }
        if ($ticket['status'] !== 'open') {
            return ['ok' => false, 'error' => 'Tickets can only be edited by the submitter while in Open status.'];
        }

        $subject = trim((string) ($input['subject'] ?? ''));
        $description = trim((string) ($input['description'] ?? ''));
        $categoryId = (int) ($input['category_id'] ?? 0);
        $equipmentIdRaw = trim((string) ($input['equipment_id'] ?? ''));
        $equipmentId = $equipmentIdRaw !== '' ? (int) $equipmentIdRaw : null;
        $equipmentName = trim((string) ($input['equipment_name'] ?? ''));
        $officeLocation = trim((string) ($input['office_location'] ?? ''));
        $roomNumber = trim((string) ($input['room_number'] ?? ''));

        $validator = (new Validator())
            ->required('subject', $subject, 'Ticket Subject')
            ->length('subject', $subject, 4, 200, 'Ticket Subject')
            ->required('description', $description, 'Description')
            ->length('description', $description, 10, 5000, 'Description')
            ->positiveInt('category_id', $categoryId, 'Ticket Category')
            ->required('office_location', $officeLocation, 'Office Location')
            ->required('room_number', $roomNumber, 'Room Number');

        if ($validator->fails()) {
            return ['ok' => false, 'error' => $validator->firstError()];
        }

        $this->pdo->beginTransaction();
        try {
            $this->tickets->updateEmployeeEditableFields(
                $ticketId,
                $subject,
                $description,
                $categoryId,
                $equipmentId,
                $equipmentName !== '' ? $equipmentName : null,
                $officeLocation,
                $roomNumber
            );
            $this->tickets->addHistory($ticketId, $userId, 'ticket_edited', null, null, null, 'Submitter updated ticket details');
            $this->pdo->commit();
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }

        $this->audit->log('ticket_updated', 'ticket', $ticketId, 'success', null, $userId, $request);
        return ['ok' => true];
    }

    /**
     * @return array{ok: bool, error?: string}
     */
    public function assignTicket(int $ticketId, int $assigneeId, int $actorId, string $actorRole, Request $request): array
    {
        $ticket = $this->tickets->findById($ticketId);
        if ($ticket === null) {
            return ['ok' => false, 'error' => 'Ticket not found.'];
        }

        if ($actorRole === 'it_support') {
            // IT Support may accept unassigned tickets for themselves
            if ($assigneeId !== $actorId || $ticket['assigned_to'] !== null) {
                return ['ok' => false, 'error' => 'IT Support personnel may only accept unassigned tickets for themselves.'];
            }
        } elseif ($actorRole !== 'admin') {
            return ['ok' => false, 'error' => 'Unauthorized to assign tickets.'];
        }

        $assignee = $this->users->findById($assigneeId);
        if ($assignee === null || $assignee['status'] !== 'active' || !in_array($assignee['role_slug'], ['it_support', 'admin'], true)) {
            return ['ok' => false, 'error' => 'Assignee must be an active IT Support or Administrator account.'];
        }

        $newStatus = in_array($ticket['status'], ['open', 'reopened'], true) ? 'assigned' : (string) $ticket['status'];
        $oldAssignee = $ticket['assigned_to'] !== null ? (string) $ticket['assigned_to'] : null;

        $this->pdo->beginTransaction();
        try {
            $this->tickets->assignTicket($ticketId, $assigneeId, $newStatus);
            $this->tickets->addHistory(
                $ticketId,
                $actorId,
                'ticket_assigned',
                'assigned_to',
                $oldAssignee,
                (string) $assigneeId,
                'Assigned to ' . $assignee['full_name']
            );
            if ($newStatus !== $ticket['status']) {
                $this->tickets->addHistory($ticketId, $actorId, 'status_updated', 'status', (string) $ticket['status'], $newStatus);
            }
            $this->pdo->commit();
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }

        $this->notifications->notifyUser(
            $assigneeId,
            $ticketId,
            'ticket_assigned',
            "Ticket Assigned: {$ticket['ticket_number']}",
            "You have been assigned ticket {$ticket['ticket_number']}: {$ticket['subject']}"
        );
        $this->notifications->notifyUser(
            (int) $ticket['submitted_by'],
            $ticketId,
            'ticket_assigned',
            "Ticket Assigned: {$ticket['ticket_number']}",
            "Your ticket {$ticket['ticket_number']} has been assigned to {$assignee['full_name']}."
        );
        $this->audit->log('ticket_assigned', 'ticket', $ticketId, 'success', ['assigned_to' => $assigneeId], $actorId, $request);

        return ['ok' => true];
    }

    /**
     * @param array<string, mixed> $input
     * @return array{ok: bool, error?: string}
     */
    public function updateStatusAndDetails(int $ticketId, array $input, int $actorId, string $actorRole, Request $request): array
    {
        $ticket = $this->tickets->findById($ticketId);
        if ($ticket === null) {
            return ['ok' => false, 'error' => 'Ticket not found.'];
        }

        if ($actorRole === 'it_support' && (int) ($ticket['assigned_to'] ?? 0) !== $actorId) {
            return ['ok' => false, 'error' => 'You can only update tickets assigned to you.'];
        }
        if (!in_array($actorRole, ['admin', 'it_support'], true)) {
            return ['ok' => false, 'error' => 'Unauthorized to modify ticket status.'];
        }

        $newStatus = (string) ($input['status'] ?? $ticket['status']);
        $newPriority = (string) ($input['priority'] ?? $ticket['priority']);
        $diagnosis = trim((string) ($input['diagnosis'] ?? (string) ($ticket['diagnosis'] ?? '')));
        $resolution = trim((string) ($input['resolution_details'] ?? (string) ($ticket['resolution_details'] ?? '')));

        $validator = (new Validator())
            ->in('status', $newStatus, self::STATUSES, 'Ticket Status')
            ->in('priority', $newPriority, self::PRIORITIES, 'Priority');

        if ($validator->fails()) {
            return ['ok' => false, 'error' => $validator->firstError()];
        }

        $currentStatus = (string) $ticket['status'];
        if ($newStatus !== $currentStatus) {
            $allowedNext = self::VALID_TRANSITIONS[$currentStatus] ?? [];
            if (!in_array($newStatus, $allowedNext, true)) {
                return ['ok' => false, 'error' => "Invalid status transition from '{$currentStatus}' to '{$newStatus}'."];
            }
        }

        if ($newStatus === 'resolved' && $resolution === '') {
            return ['ok' => false, 'error' => 'Resolution details are required before marking a ticket as Resolved.'];
        }

        $this->pdo->beginTransaction();
        try {
            $this->tickets->updateStatusAndNotes(
                $ticketId,
                $newStatus,
                $newPriority,
                $diagnosis !== '' ? $diagnosis : null,
                $resolution !== '' ? $resolution : null
            );

            if ($newStatus !== $currentStatus) {
                $this->tickets->addHistory($ticketId, $actorId, 'status_updated', 'status', $currentStatus, $newStatus);
            }
            if ($newPriority !== $ticket['priority']) {
                $this->tickets->addHistory($ticketId, $actorId, 'priority_changed', 'priority', (string) $ticket['priority'], $newPriority);
            }
            if ($newStatus === 'resolved' && $currentStatus !== 'resolved') {
                $this->tickets->addHistory($ticketId, $actorId, 'resolution_submitted', null, null, null, $resolution);
            }
            $this->pdo->commit();
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }

        if ($newStatus !== $currentStatus) {
            $event = $newStatus === 'resolved' ? 'ticket_resolved' : 'ticket_status_updated';
            $this->notifications->notifyUser(
                (int) $ticket['submitted_by'],
                $ticketId,
                $event,
                "Ticket {$ticket['ticket_number']} " . ucwords(str_replace('_', ' ', $newStatus)),
                "Your ticket {$ticket['ticket_number']} status is now " . ucwords(str_replace('_', ' ', $newStatus)) . '.'
            );
            $this->audit->log('ticket_status_updated', 'ticket', $ticketId, 'success', ['from' => $currentStatus, 'to' => $newStatus], $actorId, $request);
        }
        if ($newPriority !== $ticket['priority']) {
            $this->audit->log('ticket_priority_changed', 'ticket', $ticketId, 'success', ['from' => $ticket['priority'], 'to' => $newPriority], $actorId, $request);
        }

        return ['ok' => true];
    }

    /**
     * @return array{ok: bool, error?: string}
     */
    public function confirmOrReopenByOwner(int $ticketId, string $action, int $userId, string $roleSlug, Request $request): array
    {
        $ticket = $this->tickets->findById($ticketId);
        if ($ticket === null) {
            return ['ok' => false, 'error' => 'Ticket not found.'];
        }

        $isOwner = (int) $ticket['submitted_by'] === $userId;
        if (!$isOwner && $roleSlug !== 'admin') {
            return ['ok' => false, 'error' => 'Only the ticket submitter or an administrator can perform this action.'];
        }

        $current = (string) $ticket['status'];
        if ($action === 'close') {
            if ($current !== 'resolved') {
                return ['ok' => false, 'error' => 'Only Resolved tickets can be confirmed and closed.'];
            }
            $target = 'closed';
            $historyAction = 'ticket_closed';
        } elseif ($action === 'reopen') {
            if (!in_array($current, ['resolved', 'closed'], true)) {
                return ['ok' => false, 'error' => 'Only Resolved or Closed tickets can be reopened.'];
            }
            $target = 'reopened';
            $historyAction = 'ticket_reopened';
        } else {
            return ['ok' => false, 'error' => 'Invalid action.'];
        }

        $this->pdo->beginTransaction();
        try {
            $this->tickets->updateStatusAndNotes(
                $ticketId,
                $target,
                (string) $ticket['priority'],
                $ticket['diagnosis'] !== null ? (string) $ticket['diagnosis'] : null,
                $ticket['resolution_details'] !== null ? (string) $ticket['resolution_details'] : null
            );
            $this->tickets->addHistory($ticketId, $userId, $historyAction, 'status', $current, $target);
            $this->pdo->commit();
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }

        $this->notifications->notifyAdminsAndAssignee(
            $ticketId,
            $ticket['assigned_to'] !== null ? (int) $ticket['assigned_to'] : null,
            $historyAction,
            "Ticket {$ticket['ticket_number']} " . ucfirst($target),
            "Ticket {$ticket['ticket_number']} has been {$target}."
        );
        $this->audit->log($historyAction, 'ticket', $ticketId, 'success', ['from' => $current, 'to' => $target], $userId, $request);

        return ['ok' => true];
    }

    /**
     * @param array<string, mixed>|null $file
     * @return array{ok: bool, error?: string}
     */
    public function addComment(int $ticketId, string $body, string $type, ?array $file, int $userId, string $roleSlug, Request $request): array
    {
        $ticket = $this->tickets->findById($ticketId);
        if ($ticket === null) {
            return ['ok' => false, 'error' => 'Ticket not found.'];
        }

        if (!$this->canViewTicket($ticket, $userId, $roleSlug, Auth::can('tickets.view_unassigned'), Auth::can('tickets.view_all'))) {
            return ['ok' => false, 'error' => 'Access denied.'];
        }

        // Only IT Support / Admin can post internal notes
        if ($type === 'internal_note' && !in_array($roleSlug, ['admin', 'it_support'], true)) {
            return ['ok' => false, 'error' => 'Unauthorized to add internal IT notes.'];
        }
        if (!in_array($type, ['reply', 'internal_note'], true)) {
            $type = 'reply';
        }

        $trimmed = trim($body);
        if ($trimmed === '' || mb_strlen($trimmed) > 5000) {
            return ['ok' => false, 'error' => 'Comment must be between 1 and 5000 characters.'];
        }

        $uploadedFileMeta = null;
        if ($file !== null && (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $uploadResult = $this->uploads->storeTicketAttachment($file);
            if (!$uploadResult['ok']) {
                return ['ok' => false, 'error' => (string) ($uploadResult['error'] ?? 'Attachment upload failed.')];
            }
            $uploadedFileMeta = $uploadResult;
        }

        $this->pdo->beginTransaction();
        try {
            $commentId = $this->tickets->addComment($ticketId, $userId, $type, $trimmed);
            if ($uploadedFileMeta !== null) {
                $this->tickets->addAttachment(
                    $ticketId,
                    $commentId,
                    $userId,
                    (string) $uploadedFileMeta['original_filename'],
                    (string) $uploadedFileMeta['stored_filename'],
                    (string) $uploadedFileMeta['mime_type'],
                    (int) $uploadedFileMeta['file_size'],
                    (string) $uploadedFileMeta['sha256_hash']
                );
            }
            $this->tickets->addHistory(
                $ticketId,
                $userId,
                $type === 'internal_note' ? 'internal_note_added' : 'comment_added',
                null,
                null,
                null,
                $type === 'internal_note' ? 'Added internal IT troubleshooting note' : 'Added ticket reply'
            );
            $this->pdo->commit();
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }

        if ($type === 'reply') {
            if ($userId !== (int) $ticket['submitted_by']) {
                $this->notifications->notifyUser(
                    (int) $ticket['submitted_by'],
                    $ticketId,
                    'ticket_comment',
                    "New Reply on {$ticket['ticket_number']}",
                    'IT Support replied to your ticket.'
                );
            } elseif ($ticket['assigned_to'] !== null) {
                $this->notifications->notifyUser(
                    (int) $ticket['assigned_to'],
                    $ticketId,
                    'ticket_comment',
                    "Employee Reply on {$ticket['ticket_number']}",
                    'The ticket submitter added a new comment.'
                );
            }
        }

        $this->audit->log('ticket_comment_added', 'ticket', $ticketId, 'success', ['type' => $type], $userId, $request);
        return ['ok' => true];
    }
}
