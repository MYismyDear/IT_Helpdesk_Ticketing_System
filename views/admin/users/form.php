<?php

use App\Helpers\Html;

$isEdit = ($mode ?? 'create') === 'edit';
$u = $targetUser ?? [];
$action = $isEdit ? '/admin/users/' . (int) ($u['id'] ?? 0) : '/admin/users';
?>
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="hd-card p-4">
            <h2 class="h5 fw-bold mb-3"><?= $isEdit ? 'Edit User Account' : 'Invite New User' ?></h2>
            <?php if (!$isEdit): ?>
                <div class="alert alert-info small">
                    Creates an account in <strong>Pending Setup</strong> state and generates a secure one-time invitation link so the user can set their own password.
                </div>
            <?php endif; ?>

            <form method="POST" action="<?= Html::e($action) ?>" class="hd-loading-form">
                <?= Html::csrfField() ?>
                <div class="row g-3">
                    <div class="col-md-4">
                        <label for="employee_id" class="form-label">Employee ID</label>
                        <input type="text" class="form-control" id="employee_id" name="employee_id" value="<?= Html::e($u['employee_id'] ?? '') ?>" required maxlength="32">
                    </div>
                    <div class="col-md-8">
                        <label for="full_name" class="form-label">Full Name</label>
                        <input type="text" class="form-control" id="full_name" name="full_name" value="<?= Html::e($u['full_name'] ?? '') ?>" required maxlength="120">
                    </div>
                    <div class="col-md-6">
                        <label for="email" class="form-label">Email Address</label>
                        <input type="email" class="form-control" id="email" name="email" value="<?= Html::e($u['email'] ?? '') ?>" required maxlength="190">
                    </div>
                    <div class="col-md-6">
                        <label for="phone" class="form-label">Phone Number</label>
                        <input type="text" class="form-control" id="phone" name="phone" value="<?= Html::e($u['phone'] ?? '') ?>" required maxlength="30">
                    </div>
                    <div class="col-md-6">
                        <label for="department_id" class="form-label">Department</label>
                        <select class="form-select" id="department_id" name="department_id" required>
                            <option value="">Select department...</option>
                            <?php foreach ($departments ?? [] as $d): ?>
                                <option value="<?= (int) $d['id'] ?>" <?= (int) ($u['department_id'] ?? 0) === (int) $d['id'] ? 'selected' : '' ?>>
                                    <?= Html::e($d['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label for="role_id" class="form-label">Role</label>
                        <select class="form-select" id="role_id" name="role_id" required>
                            <option value="">Select role...</option>
                            <?php foreach ($roles ?? [] as $r): ?>
                                <option value="<?= (int) $r['id'] ?>" <?= (int) ($u['role_id'] ?? 0) === (int) $r['id'] ? 'selected' : '' ?>>
                                    <?= Html::e($r['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php if ($isEdit): ?>
                        <div class="col-md-6">
                            <label for="status" class="form-label">Account Status</label>
                            <select class="form-select" id="status" name="status" required>
                                <?php foreach (['active', 'inactive', 'locked', 'pending_setup'] as $st): ?>
                                    <option value="<?= Html::e($st) ?>" <?= ($u['status'] ?? '') === $st ? 'selected' : '' ?>>
                                        <?= Html::e(Html::label($st)) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="mt-4 d-flex gap-2">
                    <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Save User Changes' : 'Create Invitation' ?></button>
                    <a href="/admin/users" class="btn btn-outline-secondary">Back to Users</a>
                </div>
            </form>
        </div>
    </div>
</div>
