<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Auth;
use App\Helpers\Request;
use App\Helpers\Response;
use App\Services\ReportService;
use App\Services\SlaService;
use App\Helpers\View;

/**
 * Renders role-specific dashboards for Employees, IT Support, and System Administrators.
 */
final class DashboardController
{
    private ReportService $reports;
    private SlaService $sla;

    public function __construct(?ReportService $reports = null, ?SlaService $sla = null)
    {
        $this->reports = $reports ?? new ReportService();
        $this->sla = $sla ?? new SlaService();
    }

    public function home(Request $request): void
    {
        if (\App\Helpers\Session::get('auth_user_id', 0) > 0) {
            Response::redirect('/dashboard');
        }
        Response::redirect('/login');
    }

    public function index(Request $request): void
    {
        $this->sla->evaluateOverdueAndEscalations();

        if (Auth::isAdmin()) {
            $data = $this->reports->getAdminDashboard();
            Response::html(View::render('admin/dashboard', [
                'pageTitle' => 'Administrator Dashboard',
                'counts' => $data['counts'],
                'charts' => $data['charts'],
            ]));
            return;
        }

        if (Auth::isItSupport()) {
            $data = $this->reports->getItSupportDashboard(Auth::id(), Auth::can('tickets.view_unassigned'));
            Response::html(View::render('it_support/dashboard', [
                'pageTitle' => 'IT Support Dashboard',
                'stats' => $data['stats'],
                'myQueue' => $data['myQueue'],
                'unassignedQueue' => $data['unassignedQueue'],
            ]));
            return;
        }

        $data = $this->reports->getEmployeeDashboard(Auth::id());
        Response::html(View::render('staff/dashboard', [
            'pageTitle' => 'My Support Dashboard',
            'stats' => $data['stats'],
            'recentTickets' => $data['recentTickets'],
        ]));
    }
}
