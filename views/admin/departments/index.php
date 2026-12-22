<?php

use App\Helpers\Html;
use App\Helpers\I18n;
use App\Helpers\Icon;

$edit = $editing ?? null;
?>
<div class="row g-4">
    <div class="col-lg-4">
        <div class="hd-card p-4">
            <h2 class="h5 fw-bold mb-3 d-flex align-items-center gap-2"><?= Icon::svg('building', 'text-primary') ?><span><?= Html::e(I18n::t($edit ? 'Edit Department' : 'Add Department')) ?></span></h2>
            <form method="POST" action="<?= $edit ? '/admin/departments/' . (int) $edit['id'] : '/admin/departments' ?>" class="hd-loading-form">
                <?= Html::csrfField() ?>
                <div class="mb-3">
                    <label for="code" class="form-label">Department Code</label>
                    <input type="text" class="form-control" id="code" name="code" value="<?= Html::e($edit['code'] ?? '') ?>" required maxlength="20" placeholder="e.g. MKT">
                </div>
                <div class="mb-3">
                    <label for="name" class="form-label">Department Name</label>
                    <input type="text" class="form-control" id="name" name="name" value="<?= Html::e($edit['name'] ?? '') ?>" required maxlength="100">
                </div>
                <div class="mb-3">
                    <label for="location" class="form-label">Office Location</label>
                    <input type="text" class="form-control" id="location" name="location" value="<?= Html::e($edit['location'] ?? '') ?>" maxlength="120">
                </div>
                <div class="mb-3">
                    <label for="description" class="form-label">Description</label>
                    <textarea class="form-control" id="description" name="description" rows="2" maxlength="255"><?= Html::e($edit['description'] ?? '') ?></textarea>
                </div>
                <?php if ($edit): ?>
                    <div class="mb-3">
                        <label for="is_active" class="form-label">Status</label>
                        <select class="form-select" id="is_active" name="is_active">
                            <option value="1" <?= (int) $edit['is_active'] === 1 ? 'selected' : '' ?>>Active</option>
                            <option value="0" <?= (int) $edit['is_active'] === 0 ? 'selected' : '' ?>>Inactive</option>
                        </select>
                    </div>
                <?php endif; ?>
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary"><?= $edit ? 'Update' : 'Add Department' ?></button>
                    <?php if ($edit): ?>
                        <a href="/admin/departments" class="btn btn-outline-secondary">Cancel</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="hd-card overflow-hidden">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                    <tr>
                        <th>Code</th>
                        <th>Department</th>
                        <th>Location</th>
                        <th>Users</th>
                        <th>Status</th>
                        <th class="text-end">Action</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($departments ?? [] as $d): ?>
                        <tr>
                            <td class="fw-semibold"><?= Html::e($d['code']) ?></td>
                            <td>
                                <div><?= Html::e($d['name']) ?></div>
                                <?php if (!empty($d['description'])): ?>
                                    <div class="small text-muted"><?= Html::e($d['description']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td><?= Html::e($d['location'] ?? '—') ?></td>
                            <td><?= (int) ($d['user_count'] ?? 0) ?></td>
                            <td>
                                <span class="badge <?= (int) $d['is_active'] === 1 ? 'bg-success' : 'bg-secondary' ?>">
                                    <?= (int) $d['is_active'] === 1 ? 'Active' : 'Inactive' ?>
                                </span>
                            </td>
                            <td class="text-end">
                                <a href="/admin/departments?edit=<?= (int) $d['id'] ?>" class="btn btn-sm btn-outline-primary d-inline-flex align-items-center gap-1"><?= Icon::svg('edit') ?><span><?= Html::e(I18n::t('Edit')) ?></span></a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
