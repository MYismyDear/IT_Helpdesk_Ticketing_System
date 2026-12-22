<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Request;
use App\Helpers\Response;
use App\Helpers\View;
use App\Repositories\AuditLogRepository;

/**
 * Administrator read-only security and activity audit log viewer.
 */
final class AdminAuditController
{
    private AuditLogRepository $auditLogs;

    public function __construct(?AuditLogRepository $auditLogs = null)
    {
        $this->auditLogs = $auditLogs ?? new AuditLogRepository();
    }

    public function index(Request $request): void
    {
        $page = max(1, (int) $request->query('page', 1));
        $filters = [
            'search' => $request->query('search', ''),
            'action' => $request->query('action', ''),
            'entity_type' => $request->query('entity_type', ''),
            'result' => $request->query('result', ''),
        ];

        $res = $this->auditLogs->paginate($filters, $page, 25);

        Response::html(View::render('admin/audit_logs/index', [
            'pageTitle' => 'Security & Activity Audit Logs',
            'logs' => $res['rows'],
            'total' => $res['total'],
            'page' => $page,
            'totalPages' => max(1, (int) ceil($res['total'] / 25)),
            'filters' => $filters,
        ]));
    }
}
