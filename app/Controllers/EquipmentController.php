<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Auth;
use App\Helpers\Request;
use App\Helpers\Response;
use App\Helpers\Session;
use App\Helpers\View;
use App\Repositories\DepartmentRepository;
use App\Repositories\EquipmentRepository;
use App\Repositories\UserRepository;
use App\Services\AuditLogService;
use App\Services\EquipmentService;

/**
 * Equipment asset inventory and maintenance controller with IDOR checks.
 */
final class EquipmentController
{
    private EquipmentRepository $equipment;
    private EquipmentService $equipmentService;
    private DepartmentRepository $departments;
    private UserRepository $users;
    private AuditLogService $audit;

    public function __construct()
    {
        $this->equipment = new EquipmentRepository();
        $this->equipmentService = new EquipmentService();
        $this->departments = new DepartmentRepository();
        $this->users = new UserRepository();
        $this->audit = new AuditLogService();
    }

    public function index(Request $request): void
    {
        $page = max(1, (int) $request->query('page', 1));
        $filters = [
            'search' => $request->query('search', ''),
            'equipment_type' => $request->query('equipment_type', ''),
            'equipment_condition' => $request->query('equipment_condition', ''),
            'department_id' => $request->query('department_id', ''),
        ];

        $result = $this->equipment->paginateScoped(Auth::id(), Auth::role(), $filters, $page, 15);

        Response::html(View::render('admin/equipment/index', [
            'pageTitle' => Auth::isEmployee() ? 'My Assigned Equipment' : 'Equipment Inventory',
            'equipment' => $result['rows'],
            'total' => $result['total'],
            'page' => $page,
            'totalPages' => max(1, (int) ceil($result['total'] / 15)),
            'filters' => $filters,
            'departments' => $this->departments->all(),
            'types' => EquipmentService::TYPES,
            'conditions' => EquipmentService::CONDITIONS,
        ]));
    }

    public function create(Request $request): void
    {
        Response::html(View::render('admin/equipment/form', [
            'pageTitle' => 'Register Equipment',
            'mode' => 'create',
            'item' => null,
            'departments' => $this->departments->all(true),
            'users' => $this->users->listActiveUsers(),
            'types' => EquipmentService::TYPES,
            'conditions' => EquipmentService::CONDITIONS,
            'statuses' => EquipmentService::STATUSES,
        ]));
    }

    public function store(Request $request): void
    {
        $result = $this->equipmentService->save(null, $_POST, Auth::id(), $request);
        if (!$result['ok']) {
            Session::flash('danger', (string) ($result['error'] ?? 'Could not add equipment.'));
            Response::redirect('/equipment/create');
        }

        Session::flash('success', 'Equipment registered successfully.');
        Response::redirect('/equipment/' . (int) $result['id']);
    }

    public function show(Request $request): void
    {
        $id = $request->paramInt('id');
        $item = $id > 0 ? $this->equipment->findById($id) : null;
        if ($item === null) {
            Response::abort(404, 'Equipment record not found.');
            return;
        }

        // IDOR check: ordinary employees may only inspect their own assigned equipment
        if (Auth::isEmployee() && (int) ($item['assigned_user_id'] ?? 0) !== Auth::id()) {
            $this->audit->log('idor_equipment_blocked', 'equipment', $id, 'denied', null, Auth::id(), $request);
            Response::abort(403, 'You are not authorized to view this equipment record.');
            return;
        }

        Response::html(View::render('admin/equipment/show', [
            'pageTitle' => 'Equipment ' . $item['equipment_code'],
            'item' => $item,
            'maintenanceRecords' => $this->equipment->getMaintenanceRecords($id),
            'tickets' => Auth::isEmployee() ? [] : $this->equipment->getAssociatedTickets($id),
            'conditions' => EquipmentService::CONDITIONS,
            'maintenanceTypes' => EquipmentService::MAINTENANCE_TYPES,
        ]));
    }

    public function edit(Request $request): void
    {
        $id = $request->paramInt('id');
        $item = $id > 0 ? $this->equipment->findById($id) : null;
        if ($item === null) {
            Response::abort(404, 'Equipment record not found.');
            return;
        }

        Response::html(View::render('admin/equipment/form', [
            'pageTitle' => 'Edit Equipment ' . $item['equipment_code'],
            'mode' => 'edit',
            'item' => $item,
            'departments' => $this->departments->all(),
            'users' => $this->users->listActiveUsers(),
            'types' => EquipmentService::TYPES,
            'conditions' => EquipmentService::CONDITIONS,
            'statuses' => EquipmentService::STATUSES,
        ]));
    }

    public function update(Request $request): void
    {
        $id = $request->paramInt('id');
        $result = $this->equipmentService->save($id, $_POST, Auth::id(), $request);
        if (!$result['ok']) {
            Session::flash('danger', (string) ($result['error'] ?? 'Could not update equipment.'));
            Response::redirect("/equipment/{$id}/edit");
        }

        Session::flash('success', 'Equipment updated successfully.');
        Response::redirect('/equipment/' . $id);
    }

    public function addMaintenance(Request $request): void
    {
        $id = $request->paramInt('id');
        $result = $this->equipmentService->recordMaintenance($id, $_POST, Auth::id(), $request);
        if (!$result['ok']) {
            Session::flash('danger', (string) ($result['error'] ?? 'Could not record maintenance activity.'));
        } else {
            Session::flash('success', 'Maintenance activity recorded and equipment condition updated.');
        }
        Response::redirect('/equipment/' . $id);
    }
}
