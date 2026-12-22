<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Auth;
use App\Helpers\Request;
use App\Helpers\Response;
use App\Helpers\Session;
use App\Helpers\View;
use App\Repositories\DepartmentRepository;
use App\Services\AuditLogService;
use App\Validators\Validator;

/**
 * Administrator department management controller.
 */
final class AdminDepartmentController
{
    private DepartmentRepository $departments;
    private AuditLogService $audit;

    public function __construct(?DepartmentRepository $departments = null, ?AuditLogService $audit = null)
    {
        $this->departments = $departments ?? new DepartmentRepository();
        $this->audit = $audit ?? new AuditLogService();
    }

    public function index(Request $request): void
    {
        $editId = (int) $request->query('edit', 0);
        $editing = $editId > 0 ? $this->departments->findById($editId) : null;

        Response::html(View::render('admin/departments/index', [
            'pageTitle' => 'Department Management',
            'departments' => $this->departments->all(),
            'editing' => $editing,
        ]));
    }

    public function store(Request $request): void
    {
        $code = strtoupper($request->string('code'));
        $name = $request->string('name');
        $description = $request->string('description');
        $location = $request->string('location');

        $validator = (new Validator())
            ->required('code', $code, 'Department Code')
            ->length('code', $code, 2, 20, 'Department Code')
            ->required('name', $name, 'Department Name')
            ->length('name', $name, 2, 100, 'Department Name');

        if ($validator->fails()) {
            Session::flash('danger', $validator->firstError());
            Response::redirect('/admin/departments');
        }

        if ($this->departments->existsByCodeOrName($code, $name)) {
            Session::flash('danger', 'A department with this code or name already exists.');
            Response::redirect('/admin/departments');
        }

        $id = $this->departments->create($code, $name, $description ?: null, $location ?: null);
        $this->audit->log('department_created', 'department', $id, 'success', ['code' => $code, 'name' => $name], Auth::id(), $request);

        Session::flash('success', 'Department added successfully.');
        Response::redirect('/admin/departments');
    }

    public function update(Request $request): void
    {
        $id = $request->paramInt('id');
        if ($id <= 0 || $this->departments->findById($id) === null) {
            Response::abort(404, 'Department not found.');
            return;
        }

        $code = strtoupper($request->string('code'));
        $name = $request->string('name');
        $description = $request->string('description');
        $location = $request->string('location');
        $isActive = $request->string('is_active', '1') === '1';

        $validator = (new Validator())
            ->required('code', $code, 'Department Code')
            ->length('code', $code, 2, 20, 'Department Code')
            ->required('name', $name, 'Department Name')
            ->length('name', $name, 2, 100, 'Department Name');

        if ($validator->fails()) {
            Session::flash('danger', $validator->firstError());
            Response::redirect('/admin/departments?edit=' . $id);
        }

        if ($this->departments->existsByCodeOrName($code, $name, $id)) {
            Session::flash('danger', 'Another department already uses this code or name.');
            Response::redirect('/admin/departments?edit=' . $id);
        }

        $this->departments->update($id, $code, $name, $description ?: null, $location ?: null, $isActive);
        $this->audit->log('department_updated', 'department', $id, 'success', ['code' => $code, 'is_active' => $isActive], Auth::id(), $request);

        Session::flash('success', 'Department updated successfully.');
        Response::redirect('/admin/departments');
    }
}
