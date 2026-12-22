<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Auth;
use App\Helpers\Request;
use App\Helpers\Response;
use App\Helpers\SimplePdf;
use App\Helpers\View;
use App\Repositories\CategoryRepository;
use App\Repositories\DepartmentRepository;
use App\Repositories\UserRepository;
use App\Services\AuditLogService;
use App\Services\EquipmentService;
use App\Services\ReportService;
use App\Services\SlaService;

/**
 * Management reports and authorized CSV/PDF exports.
 */
final class ReportController
{
    private ReportService $reports;
    private DepartmentRepository $departments;
    private CategoryRepository $categories;
    private UserRepository $users;
    private SlaService $sla;
    private AuditLogService $audit;

    public function __construct()
    {
        $this->reports = new ReportService();
        $this->departments = new DepartmentRepository();
        $this->categories = new CategoryRepository();
        $this->users = new UserRepository();
        $this->sla = new SlaService();
        $this->audit = new AuditLogService();
    }

    public function index(Request $request): void
    {
        $this->sla->evaluateOverdueAndEscalations();
        $filters = $this->extractFilters($request);
        $rows = $this->reports->queryReportRows($filters);
        $analytics = $this->reports->getReportAnalytics($filters);

        Response::html(View::render('admin/reports/index', [
            'pageTitle' => 'Management & SLA Reports',
            'filters' => $filters,
            'rows' => $rows,
            'analytics' => $analytics,
            'departments' => $this->departments->all(),
            'categories' => $this->categories->all(),
            'supportStaff' => $this->users->listItSupportAndAdmins(),
            'equipmentTypes' => EquipmentService::TYPES,
        ]));
    }

    public function export(Request $request): void
    {
        $format = strtolower($request->string('format', 'csv'));
        $filters = $this->extractFilters($request);
        $rows = $this->reports->queryReportRows($filters);

        $this->audit->log('report_exported', 'report', $format, 'success', ['row_count' => count($rows)], Auth::id(), $request);

        if ($format === 'pdf') {
            $headers = ['Ticket #', 'Subject', 'Category', 'Priority', 'Status', 'Department', 'Overdue'];
            $pdfRows = array_map(static fn (array $r): array => [
                (string) $r['ticket_number'],
                (string) $r['subject'],
                (string) $r['category_name'],
                strtoupper((string) $r['priority']),
                strtoupper((string) $r['status']),
                (string) $r['department_name'],
                ((int) $r['is_overdue'] === 1) ? 'YES' : 'NO',
            ], $rows);

            $pdf = SimplePdf::buildReport(
                'Enterprise IT Helpdesk - Ticket & SLA Report',
                'Generated UTC: ' . gmdate('Y-m-d H:i:s') . ' | Total Records: ' . count($rows),
                $headers,
                $pdfRows
            );

            http_response_code(200);
            header('Content-Type: application/pdf');
            header('Content-Disposition: attachment; filename="it_helpdesk_report_' . gmdate('Ymd_His') . '.pdf"');
            header('X-Content-Type-Options: nosniff');
            header('Cache-Control: private, no-store');
            echo $pdf;
            return;
        }

        http_response_code(200);
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="it_helpdesk_report_' . gmdate('Ymd_His') . '.csv"');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');

        $out = fopen('php://output', 'wb');
        if ($out !== false) {
            fputcsv(
                $out,
                ['Ticket Number', 'Subject', 'Category', 'Priority', 'Status', 'Department', 'Submitted By', 'Assigned To', 'Equipment Type', 'Overdue', 'Created UTC', 'Resolved UTC'],
                ',',
                '"',
                ''
            );
            foreach ($rows as $r) {
                $safe = array_map(static function (mixed $v): string {
                    $s = (string) ($v ?? '');
                    // Mitigate CSV formula injection
                    if ($s !== '' && in_array($s[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
                        return "'" . $s;
                    }
                    return $s;
                }, [
                    $r['ticket_number'],
                    $r['subject'],
                    $r['category_name'],
                    $r['priority'],
                    $r['status'],
                    $r['department_name'],
                    $r['submitted_by_name'],
                    $r['assigned_to_name'],
                    $r['equipment_type'],
                    ((int) $r['is_overdue'] === 1) ? 'Yes' : 'No',
                    $r['created_at'],
                    $r['resolved_at'] ?? '',
                ]);
                fputcsv($out, $safe, ',', '"', '');
            }
            fclose($out);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function extractFilters(Request $request): array
    {
        return [
            'date_from' => $request->query('date_from', ''),
            'date_to' => $request->query('date_to', ''),
            'department_id' => $request->query('department_id', ''),
            'category_id' => $request->query('category_id', ''),
            'priority' => $request->query('priority', ''),
            'status' => $request->query('status', ''),
            'assigned_to' => $request->query('assigned_to', ''),
            'equipment_type' => $request->query('equipment_type', ''),
        ];
    }
}
