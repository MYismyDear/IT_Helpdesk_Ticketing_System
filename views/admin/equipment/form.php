<?php

use App\Helpers\Html;

$isEdit = ($mode ?? 'create') === 'edit';
$eq = $item ?? [];
$action = $isEdit ? '/equipment/' . (int) ($eq['id'] ?? 0) : '/equipment';
?>
<div class="row justify-content-center">
    <div class="col-lg-9">
        <div class="hd-card p-4">
            <h2 class="h5 fw-bold mb-3"><?= $isEdit ? 'Edit Equipment Asset' : 'Register New Equipment' ?></h2>
            <form method="POST" action="<?= Html::e($action) ?>" class="hd-loading-form">
                <?= Html::csrfField() ?>
                <div class="row g-3">
                    <div class="col-md-4">
                        <label for="equipment_code" class="form-label">Equipment ID</label>
                        <input type="text" class="form-control" id="equipment_code" name="equipment_code" value="<?= Html::e($eq['equipment_code'] ?? '') ?>" required maxlength="40" placeholder="EQ-LAP-1002">
                    </div>
                    <div class="col-md-8">
                        <label for="name" class="form-label">Equipment Name</label>
                        <input type="text" class="form-control" id="name" name="name" value="<?= Html::e($eq['name'] ?? '') ?>" required maxlength="150">
                    </div>
                    <div class="col-md-4">
                        <label for="equipment_type" class="form-label">Equipment Type</label>
                        <select class="form-select" id="equipment_type" name="equipment_type" required>
                            <?php foreach ($types ?? [] as $tp): ?>
                                <option value="<?= Html::e($tp) ?>" <?= ($eq['equipment_type'] ?? '') === $tp ? 'selected' : '' ?>>
                                    <?= Html::e(Html::label($tp)) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label for="brand" class="form-label">Brand</label>
                        <input type="text" class="form-control" id="brand" name="brand" value="<?= Html::e($eq['brand'] ?? '') ?>" required maxlength="80">
                    </div>
                    <div class="col-md-4">
                        <label for="model" class="form-label">Model</label>
                        <input type="text" class="form-control" id="model" name="model" value="<?= Html::e($eq['model'] ?? '') ?>" required maxlength="100">
                    </div>
                    <div class="col-md-4">
                        <label for="serial_number" class="form-label">Serial Number</label>
                        <input type="text" class="form-control" id="serial_number" name="serial_number" value="<?= Html::e($eq['serial_number'] ?? '') ?>" required maxlength="100">
                    </div>
                    <div class="col-md-4">
                        <label for="department_id" class="form-label">Department</label>
                        <select class="form-select" id="department_id" name="department_id" required>
                            <option value="">Select department...</option>
                            <?php foreach ($departments ?? [] as $d): ?>
                                <option value="<?= (int) $d['id'] ?>" <?= (int) ($eq['department_id'] ?? 0) === (int) $d['id'] ? 'selected' : '' ?>>
                                    <?= Html::e($d['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label for="assigned_user_id" class="form-label">Assigned Employee</label>
                        <select class="form-select" id="assigned_user_id" name="assigned_user_id">
                            <option value="">Unassigned (Shared / Pool)</option>
                            <?php foreach ($users ?? [] as $u): ?>
                                <option value="<?= (int) $u['id'] ?>" <?= (int) ($eq['assigned_user_id'] ?? 0) === (int) $u['id'] ? 'selected' : '' ?>>
                                    <?= Html::e($u['full_name']) ?> (<?= Html::e($u['employee_id']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label for="office_location" class="form-label">Office Location</label>
                        <input type="text" class="form-control" id="office_location" name="office_location" value="<?= Html::e($eq['office_location'] ?? '') ?>" required maxlength="120">
                    </div>
                    <div class="col-md-3">
                        <label for="purchase_date" class="form-label">Purchase Date</label>
                        <input type="date" class="form-control" id="purchase_date" name="purchase_date" value="<?= Html::e($eq['purchase_date'] ?? '') ?>">
                    </div>
                    <div class="col-md-3">
                        <label for="warranty_expiry_date" class="form-label">Warranty Expiry</label>
                        <input type="date" class="form-control" id="warranty_expiry_date" name="warranty_expiry_date" value="<?= Html::e($eq['warranty_expiry_date'] ?? '') ?>">
                    </div>
                    <div class="col-md-6">
                        <label for="equipment_condition" class="form-label">Equipment Condition</label>
                        <select class="form-select" id="equipment_condition" name="equipment_condition" required>
                            <?php foreach ($conditions ?? [] as $cond): ?>
                                <option value="<?= Html::e($cond) ?>" <?= ($eq['equipment_condition'] ?? 'good') === $cond ? 'selected' : '' ?>>
                                    <?= Html::e(Html::label($cond)) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label for="equipment_status" class="form-label">Equipment Status</label>
                        <select class="form-select" id="equipment_status" name="equipment_status" required>
                            <?php foreach ($statuses ?? [] as $st): ?>
                                <option value="<?= Html::e($st) ?>" <?= ($eq['equipment_status'] ?? 'available') === $st ? 'selected' : '' ?>>
                                    <?= Html::e(Html::label($st)) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12">
                        <label for="notes" class="form-label">Asset Notes</label>
                        <textarea class="form-control" id="notes" name="notes" rows="3"><?= Html::e($eq['notes'] ?? '') ?></textarea>
                    </div>
                </div>
                <div class="mt-4 d-flex gap-2">
                    <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Save Equipment' : 'Register Equipment' ?></button>
                    <a href="/equipment" class="btn btn-outline-secondary">Back</a>
                </div>
            </form>
        </div>
    </div>
</div>
