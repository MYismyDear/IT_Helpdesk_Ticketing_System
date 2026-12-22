<?php

use App\Helpers\Html;

$roles = $roles ?? [];
$permissions = $permissions ?? [];
$rolePermMap = $rolePermMap ?? [];
?>
<div class="row g-4">
    <?php foreach ($roles as $role): ?>
        <?php $assignedIds = $rolePermMap[(int) $role['id']] ?? []; ?>
        <div class="col-lg-4">
            <div class="hd-card p-4 h-100 d-flex flex-column">
                <div class="mb-3">
                    <h2 class="h5 fw-bold mb-1"><?= Html::e($role['name']) ?></h2>
                    <p class="small text-muted mb-0"><?= Html::e($role['description'] ?? '') ?></p>
                </div>
                <form method="POST" action="/admin/roles/<?= (int) $role['id'] ?>/permissions" class="d-flex flex-column flex-grow-1">
                    <?= Html::csrfField() ?>
                    <div class="flex-grow-1 mb-3">
                        <?php foreach ($permissions as $perm): ?>
                            <?php $pid = (int) $perm['id']; ?>
                            <div class="form-check mb-1">
                                <input class="form-check-input"
                                       type="checkbox"
                                       name="permission_ids[]"
                                       value="<?= $pid ?>"
                                       id="perm_<?= (int) $role['id'] ?>_<?= $pid ?>"
                                       <?= in_array($pid, $assignedIds, true) ? 'checked' : '' ?>>
                                <label class="form-check-label small" for="perm_<?= (int) $role['id'] ?>_<?= $pid ?>">
                                    <span class="fw-semibold"><?= Html::e($perm['name']) ?></span>
                                    <span class="text-muted">(<?= Html::e($perm['slug']) ?>)</span>
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <button type="submit" class="btn btn-sm btn-primary">Save Permissions</button>
                </form>
            </div>
        </div>
    <?php endforeach; ?>
</div>
