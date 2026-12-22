<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Auth;
use App\Helpers\Database;
use App\Helpers\Request;
use App\Helpers\Response;
use App\Helpers\Session;
use App\Helpers\View;
use App\Repositories\CategoryRepository;
use App\Repositories\TicketRepository;
use App\Repositories\UserRepository;
use App\Services\AuditLogService;
use App\Services\FileUploadService;
use App\Services\SlaService;
use App\Services\TicketService;

/**
 * Ticket management controller with strict RBAC and IDOR protection.
 */
final class TicketController
{
    private TicketRepository $tickets;
    private TicketService $ticketService;
    private CategoryRepository $categories;
    private UserRepository $users;
    private FileUploadService $uploads;
    private SlaService $sla;
    private AuditLogService $audit;

    public function __construct()
    {
        $this->tickets = new TicketRepository();
        $this->ticketService = new TicketService();
        $this->categories = new CategoryRepository();
        $this->users = new UserRepository();
        $this->uploads = new FileUploadService();
        $this->sla = new SlaService();
        $this->audit = new AuditLogService();
    }

    public function index(Request $request): void
    {
        $this->sla->evaluateOverdueAndEscalations();

        $page = max(1, (int) $request->query('page', 1));
        $filters = [
            'search' => $request->query('search', ''),
            'status' => $request->query('status', ''),
            'priority' => $request->query('priority', ''),
            'category_id' => $request->query('category_id', ''),
            'overdue' => $request->query('overdue', ''),
            'queue' => $request->query('queue', ''),
            'sort' => $request->query('sort', 'created_at'),
            'dir' => $request->query('dir', 'DESC'),
        ];

        $result = $this->tickets->paginateScoped(
            Auth::id(),
            Auth::role(),
            Auth::can('tickets.view_unassigned'),
            Auth::can('tickets.view_all'),
            $filters,
            $page,
            15
        );

        Response::html(View::render('staff/tickets/index', [
            'pageTitle' => Auth::isEmployee() ? 'My Tickets' : 'Ticket Queue',
            'tickets' => $result['rows'],
            'total' => $result['total'],
            'page' => $page,
            'totalPages' => max(1, (int) ceil($result['total'] / 15)),
            'filters' => $filters,
            'categories' => $this->categories->all(true),
        ]));
    }

    public function create(Request $request): void
    {
        $pdo = Database::connection();
        if (Auth::isEmployee()) {
            $eqStmt = $pdo->prepare(
                "SELECT id, equipment_code, name, equipment_type, office_location
                 FROM equipment
                 WHERE (assigned_user_id = :uid OR assigned_user_id IS NULL) AND equipment_status != 'retired'
                 ORDER BY name ASC"
            );
            $eqStmt->execute([':uid' => Auth::id()]);
            $equipmentList = $eqStmt->fetchAll();
        } else {
            $equipmentList = $pdo->query(
                "SELECT id, equipment_code, name, equipment_type, office_location
                 FROM equipment
                 WHERE equipment_status != 'retired'
                 ORDER BY name ASC"
            )->fetchAll();
        }

        Response::html(View::render('staff/tickets/create', [
            'pageTitle' => 'Submit IT Support Ticket',
            'categories' => $this->categories->all(true),
            'equipmentList' => $equipmentList,
        ]));
    }

    public function store(Request $request): void
    {
        $result = $this->ticketService->createTicket($_POST, $request->file('attachment'), Auth::id(), $request);
        if (!$result['ok']) {
            Session::flash('danger', (string) ($result['error'] ?? 'Could not submit ticket.'));
            Response::redirect('/tickets/create');
        }

        Session::flash('success', 'Support ticket submitted successfully.');
        Response::redirect('/tickets/' . (int) $result['ticket_id']);
    }

    public function show(Request $request): void
    {
        $id = $request->paramInt('id');
        $ticket = $id > 0 ? $this->tickets->findById($id) : null;

        if ($ticket === null) {
            Response::abort(404, 'Ticket not found.');
            return;
        }

        if (!$this->ticketService->canViewTicket(
            $ticket,
            Auth::id(),
            Auth::role(),
            Auth::can('tickets.view_unassigned'),
            Auth::can('tickets.view_all')
        )) {
            $this->audit->log('idor_ticket_blocked', 'ticket', $id, 'denied', null, Auth::id(), $request);
            Response::abort(403, 'You are not authorized to view this ticket.');
            return;
        }

        $includeInternal = in_array(Auth::role(), ['admin', 'it_support'], true);
        $comments = $this->tickets->getComments($id, $includeInternal);
        $attachments = $this->tickets->getAttachments($id);
        $history = $this->tickets->getHistory($id);
        $supportStaff = Auth::isAdmin() ? $this->users->listItSupportAndAdmins() : [];

        Response::html(View::render('staff/tickets/show', [
            'pageTitle' => 'Ticket ' . $ticket['ticket_number'],
            'ticket' => $ticket,
            'comments' => $comments,
            'attachments' => $attachments,
            'history' => $history,
            'supportStaff' => $supportStaff,
            'categories' => $this->categories->all(true),
        ]));
    }

    public function updateOwner(Request $request): void
    {
        $id = $request->paramInt('id');
        $result = $this->ticketService->updateEmployeeTicket($id, $_POST, Auth::id(), $request);
        if (!$result['ok']) {
            Session::flash('danger', (string) ($result['error'] ?? 'Unable to update ticket.'));
        } else {
            Session::flash('success', 'Ticket details updated.');
        }
        Response::redirect('/tickets/' . $id);
    }

    public function assign(Request $request): void
    {
        $id = $request->paramInt('id');
        $assigneeId = Auth::isItSupport() ? Auth::id() : (int) ($_POST['assigned_to'] ?? 0);

        $result = $this->ticketService->assignTicket($id, $assigneeId, Auth::id(), Auth::role(), $request);
        if (!$result['ok']) {
            Session::flash('danger', (string) ($result['error'] ?? 'Could not assign ticket.'));
        } else {
            Session::flash('success', 'Ticket assignment updated.');
        }
        Response::redirect('/tickets/' . $id);
    }

    public function updateStatus(Request $request): void
    {
        $id = $request->paramInt('id');
        $result = $this->ticketService->updateStatusAndDetails($id, $_POST, Auth::id(), Auth::role(), $request);
        if (!$result['ok']) {
            Session::flash('danger', (string) ($result['error'] ?? 'Could not update ticket status.'));
        } else {
            Session::flash('success', 'Ticket status and diagnosis updated.');
        }
        Response::redirect('/tickets/' . $id);
    }

    public function confirmClose(Request $request): void
    {
        $id = $request->paramInt('id');
        $result = $this->ticketService->confirmOrReopenByOwner($id, 'close', Auth::id(), Auth::role(), $request);
        if (!$result['ok']) {
            Session::flash('danger', (string) ($result['error'] ?? 'Could not close ticket.'));
        } else {
            Session::flash('success', 'Ticket confirmed and closed.');
        }
        Response::redirect('/tickets/' . $id);
    }

    public function reopen(Request $request): void
    {
        $id = $request->paramInt('id');
        $result = $this->ticketService->confirmOrReopenByOwner($id, 'reopen', Auth::id(), Auth::role(), $request);
        if (!$result['ok']) {
            Session::flash('danger', (string) ($result['error'] ?? 'Could not reopen ticket.'));
        } else {
            Session::flash('success', 'Ticket reopened for further investigation.');
        }
        Response::redirect('/tickets/' . $id);
    }

    public function addComment(Request $request): void
    {
        $id = $request->paramInt('id');
        $body = (string) ($_POST['body'] ?? '');
        $type = (string) ($_POST['comment_type'] ?? 'reply');

        $result = $this->ticketService->addComment($id, $body, $type, $request->file('attachment'), Auth::id(), Auth::role(), $request);
        if (!$result['ok']) {
            Session::flash('danger', (string) ($result['error'] ?? 'Could not post comment.'));
        } else {
            Session::flash('success', 'Comment posted.');
        }
        Response::redirect('/tickets/' . $id);
    }

    public function downloadAttachment(Request $request): void
    {
        $attachmentId = $request->paramInt('id');
        $attachment = $attachmentId > 0 ? $this->tickets->findAttachmentById($attachmentId) : null;
        if ($attachment === null) {
            Response::abort(404, 'Attachment not found.');
            return;
        }

        $ticket = $this->tickets->findById((int) $attachment['ticket_id']);
        if ($ticket === null) {
            Response::abort(404, 'Parent ticket not found.');
            return;
        }

        if (!$this->ticketService->canViewTicket(
            $ticket,
            Auth::id(),
            Auth::role(),
            Auth::can('tickets.view_unassigned'),
            Auth::can('tickets.view_all')
        )) {
            $this->audit->log('idor_attachment_blocked', 'ticket_attachment', $attachmentId, 'denied', null, Auth::id(), $request);
            Response::abort(403, 'You are not authorized to access this attachment.');
            return;
        }

        $path = $this->uploads->resolveSafePath((string) $attachment['stored_filename']);
        if ($path === null) {
            Response::abort(404, 'Attachment file is missing.');
            return;
        }

        Response::downloadFile($path, (string) $attachment['original_filename'], (string) $attachment['mime_type']);
    }
}
