<?php

declare(strict_types=1);

namespace App\Services;

use App\Helpers\Database;
use App\Helpers\Request;
use App\Repositories\DepartmentRepository;
use App\Repositories\EquipmentRepository;
use App\Repositories\UserRepository;
use App\Validators\Validator;
use PDO;
use Throwable;

/**
 * Equipment inventory, assignment, and maintenance record service.
 */
final class EquipmentService
{
    public const TYPES = [
        'desktop_computer',
        'laptop',
        'monitor',
        'keyboard',
        'mouse',
        'printer',
        'scanner',
        'network_device',
        'server',
        'other_equipment',
    ];

    public const CONDITIONS = ['good', 'needs_inspection', 'damaged', 'under_maintenance', 'retired'];
    public const STATUSES = ['available', 'assigned', 'in_maintenance', 'retired'];
    public const MAINTENANCE_TYPES = ['inspection', 'repair', 'preventive', 'replacement', 'upgrade'];

    private EquipmentRepository $equipment;
    private DepartmentRepository $departments;
    private UserRepository $users;
    private AuditLogService $audit;
    private PDO $pdo;

    public function __construct(
        ?EquipmentRepository $equipment = null,
        ?DepartmentRepository $departments = null,
        ?UserRepository $users = null,
        ?AuditLogService $audit = null,
        ?PDO $pdo = null
    ) {
        $this->pdo = $pdo ?? Database::connection();
        $this->equipment = $equipment ?? new EquipmentRepository($this->pdo);
        $this->departments = $departments ?? new DepartmentRepository($this->pdo);
        $this->users = $users ?? new UserRepository($this->pdo);
        $this->audit = $audit ?? new AuditLogService();
    }

    /**
     * @param array<string, mixed> $input
     * @return array{ok: bool, error?: string, id?: int}
     */
    public function save(?int $equipmentId, array $input, int $actorId, Request $request): array
    {
        $code = strtoupper(trim((string) ($input['equipment_code'] ?? '')));
        $name = trim((string) ($input['name'] ?? ''));
        $type = (string) ($input['equipment_type'] ?? '');
        $brand = trim((string) ($input['brand'] ?? ''));
        $model = trim((string) ($input['model'] ?? ''));
        $serial = strtoupper(trim((string) ($input['serial_number'] ?? '')));
        $assignedUserRaw = trim((string) ($input['assigned_user_id'] ?? ''));
        $assignedUserId = $assignedUserRaw !== '' ? (int) $assignedUserRaw : null;
        $departmentId = (int) ($input['department_id'] ?? 0);
        $officeLocation = trim((string) ($input['office_location'] ?? ''));
        $purchaseDate = trim((string) ($input['purchase_date'] ?? ''));
        $warrantyDate = trim((string) ($input['warranty_expiry_date'] ?? ''));
        $condition = (string) ($input['equipment_condition'] ?? 'good');
        $status = (string) ($input['equipment_status'] ?? ($assignedUserId !== null ? 'assigned' : 'available'));
        $notes = trim((string) ($input['notes'] ?? ''));

        $validator = (new Validator())
            ->required('equipment_code', $code, 'Equipment ID')
            ->length('equipment_code', $code, 2, 40, 'Equipment ID')
            ->required('name', $name, 'Equipment Name')
            ->length('name', $name, 2, 150, 'Equipment Name')
            ->in('equipment_type', $type, self::TYPES, 'Equipment Type')
            ->required('brand', $brand, 'Brand')
            ->required('model', $model, 'Model')
            ->required('serial_number', $serial, 'Serial Number')
            ->positiveInt('department_id', $departmentId, 'Department')
            ->required('office_location', $officeLocation, 'Office Location')
            ->optionalDate('purchase_date', $purchaseDate, 'Purchase Date')
            ->optionalDate('warranty_expiry_date', $warrantyDate, 'Warranty Expiry Date')
            ->in('equipment_condition', $condition, self::CONDITIONS, 'Equipment Condition')
            ->in('equipment_status', $status, self::STATUSES, 'Equipment Status');

        if ($validator->fails()) {
            return ['ok' => false, 'error' => $validator->firstError()];
        }

        if ($this->departments->findById($departmentId) === null) {
            return ['ok' => false, 'error' => 'Invalid department selected.'];
        }
        if ($assignedUserId !== null && $this->users->findById($assignedUserId) === null) {
            return ['ok' => false, 'error' => 'Assigned employee account not found.'];
        }
        if ($this->equipment->existsByCodeOrSerial($code, $serial, $equipmentId)) {
            return ['ok' => false, 'error' => 'Equipment ID or Serial Number already exists.'];
        }

        $payload = [
            'equipment_code' => $code,
            'name' => $name,
            'equipment_type' => $type,
            'brand' => $brand,
            'model' => $model,
            'serial_number' => $serial,
            'assigned_user_id' => $assignedUserId,
            'department_id' => $departmentId,
            'office_location' => $officeLocation,
            'purchase_date' => $purchaseDate !== '' ? $purchaseDate : null,
            'warranty_expiry_date' => $warrantyDate !== '' ? $warrantyDate : null,
            'equipment_condition' => $condition,
            'equipment_status' => $status,
            'notes' => $notes !== '' ? $notes : null,
        ];

        if ($equipmentId === null) {
            $newId = $this->equipment->create($payload);
            $this->audit->log('equipment_created', 'equipment', $newId, 'success', ['code' => $code], $actorId, $request);
            return ['ok' => true, 'id' => $newId];
        }

        $this->equipment->update($equipmentId, $payload);
        $this->audit->log('equipment_updated', 'equipment', $equipmentId, 'success', ['code' => $code, 'condition' => $condition], $actorId, $request);
        return ['ok' => true, 'id' => $equipmentId];
    }

    /**
     * @param array<string, mixed> $input
     * @return array{ok: bool, error?: string}
     */
    public function recordMaintenance(int $equipmentId, array $input, int $actorId, Request $request): array
    {
        $eq = $this->equipment->findById($equipmentId);
        if ($eq === null) {
            return ['ok' => false, 'error' => 'Equipment record not found.'];
        }

        $type = (string) ($input['maintenance_type'] ?? '');
        $conditionAfter = (string) ($input['condition_after'] ?? '');
        $summary = trim((string) ($input['summary'] ?? ''));
        $ticketIdRaw = trim((string) ($input['ticket_id'] ?? ''));
        $ticketId = $ticketIdRaw !== '' ? (int) $ticketIdRaw : null;
        $nextInspection = trim((string) ($input['next_inspection_date'] ?? ''));

        $validator = (new Validator())
            ->in('maintenance_type', $type, self::MAINTENANCE_TYPES, 'Maintenance Type')
            ->in('condition_after', $conditionAfter, self::CONDITIONS, 'Condition After Maintenance')
            ->required('summary', $summary, 'Maintenance Summary')
            ->length('summary', $summary, 5, 3000, 'Maintenance Summary')
            ->optionalDate('next_inspection_date', $nextInspection, 'Next Inspection Date');

        if ($validator->fails()) {
            return ['ok' => false, 'error' => $validator->firstError()];
        }

        $newStatus = match ($conditionAfter) {
            'under_maintenance' => 'in_maintenance',
            'retired' => 'retired',
            default => $eq['assigned_user_id'] !== null ? 'assigned' : 'available',
        };

        $this->pdo->beginTransaction();
        try {
            $this->equipment->insertMaintenanceRecord([
                'equipment_id' => $equipmentId,
                'ticket_id' => $ticketId,
                'performed_by' => $actorId,
                'maintenance_type' => $type,
                'condition_before' => (string) $eq['equipment_condition'],
                'condition_after' => $conditionAfter,
                'summary' => $summary,
                'maintenance_date' => gmdate('Y-m-d H:i:s'),
                'next_inspection_date' => $nextInspection !== '' ? $nextInspection : null,
            ]);
            $this->equipment->updateConditionAndStatus($equipmentId, $conditionAfter, $newStatus);
            $this->pdo->commit();
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }

        $this->audit->log('equipment_maintenance_recorded', 'equipment', $equipmentId, 'success', [
            'type' => $type,
            'condition_after' => $conditionAfter,
        ], $actorId, $request);

        return ['ok' => true];
    }
}
