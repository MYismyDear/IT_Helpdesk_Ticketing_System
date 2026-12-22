<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Auth;
use App\Helpers\Request;
use App\Helpers\Response;
use App\Helpers\Session;
use App\Helpers\View;
use App\Repositories\CategoryRepository;
use App\Repositories\SlaRepository;
use App\Services\AuditLogService;
use App\Services\SlaService;
use App\Services\TicketService;
use App\Validators\Validator;

/**
 * Administrator system settings: ticket categories, SLA rules, and holiday calendar.
 */
final class AdminSettingsController
{
    private CategoryRepository $categories;
    private SlaRepository $slaRepo;
    private SlaService $slaService;
    private AuditLogService $audit;

    public function __construct()
    {
        $this->categories = new CategoryRepository();
        $this->slaRepo = new SlaRepository();
        $this->slaService = new SlaService();
        $this->audit = new AuditLogService();
    }

    public function index(Request $request): void
    {
        Response::html(View::render('admin/settings/index', [
            'pageTitle' => 'System Settings & SLA Rules',
            'categories' => $this->categories->all(),
            'slaRules' => $this->slaRepo->allRules(),
            'holidays' => $this->slaRepo->allHolidays(),
        ]));
    }

    public function storeCategory(Request $request): void
    {
        $name = $request->string('name');
        $description = $request->string('description');
        $priority = $request->string('default_priority', 'medium');

        $validator = (new Validator())
            ->required('name', $name, 'Category Name')
            ->length('name', $name, 2, 100, 'Category Name')
            ->in('default_priority', $priority, TicketService::PRIORITIES, 'Default Priority');

        if ($validator->fails()) {
            Session::flash('danger', $validator->firstError());
            Response::redirect('/admin/settings');
        }

        $slug = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower($name)), '-');
        $id = $this->categories->create($name, $slug, $description ?: null, $priority);
        $this->audit->log('category_created', 'ticket_category', $id, 'success', ['name' => $name], Auth::id(), $request);

        Session::flash('success', 'Ticket category added.');
        Response::redirect('/admin/settings');
    }

    public function updateSla(Request $request): void
    {
        $priority = $request->string('priority');
        $respMins = (int) ($_POST['initial_response_minutes'] ?? 0);
        $resMins = (int) ($_POST['resolution_minutes'] ?? 0);
        $escMins = (int) ($_POST['escalation_minutes'] ?? 0);
        $businessOnly = isset($_POST['business_hours_only']) && $_POST['business_hours_only'] === '1';
        $workStart = $request->string('work_start_time', '09:00:00');
        $workEnd = $request->string('work_end_time', '18:00:00');

        if (!in_array($priority, TicketService::PRIORITIES, true) || $respMins < 1 || $resMins < 1 || $escMins < 1) {
            Session::flash('danger', 'Invalid SLA configuration values.');
            Response::redirect('/admin/settings');
        }

        $this->slaRepo->updateRule($priority, $respMins, $resMins, $escMins, $businessOnly, $workStart, $workEnd);
        $this->audit->log('sla_rule_updated', 'sla_rule', $priority, 'success', [
            'response_minutes' => $respMins,
            'resolution_minutes' => $resMins,
        ], Auth::id(), $request);

        Session::flash('success', 'SLA rule updated for ' . ucfirst($priority) . ' priority.');
        Response::redirect('/admin/settings');
    }

    public function storeHoliday(Request $request): void
    {
        $date = $request->string('holiday_date');
        $name = $request->string('name');
        $description = $request->string('description');
        $recurring = isset($_POST['is_recurring']) && $_POST['is_recurring'] === '1';

        $validator = (new Validator())
            ->required('holiday_date', $date, 'Holiday Date')
            ->optionalDate('holiday_date', $date, 'Holiday Date')
            ->required('name', $name, 'Holiday Name');

        if ($validator->fails()) {
            Session::flash('danger', $validator->firstError());
            Response::redirect('/admin/settings');
        }

        $this->slaRepo->addHoliday($date, $name, $description ?: null, $recurring);
        $this->audit->log('holiday_added', 'holiday', $date, 'success', ['name' => $name], Auth::id(), $request);

        Session::flash('success', 'Company holiday saved.');
        Response::redirect('/admin/settings');
    }

    public function deleteHoliday(Request $request): void
    {
        $id = $request->paramInt('id');
        if ($id > 0) {
            $this->slaRepo->deleteHoliday($id);
            $this->audit->log('holiday_deleted', 'holiday', $id, 'success', null, Auth::id(), $request);
        }
        Session::flash('success', 'Holiday removed.');
        Response::redirect('/admin/settings');
    }

    public function runSlaCheck(Request $request): void
    {
        $count = $this->slaService->evaluateOverdueAndEscalations();
        $this->audit->log('sla_evaluation_run', 'sla', 'manual', 'success', ['flagged_overdue' => $count], Auth::id(), $request);
        Session::flash('success', "SLA check completed. Newly flagged overdue tickets: {$count}.");
        Response::redirect('/admin/settings');
    }
}
