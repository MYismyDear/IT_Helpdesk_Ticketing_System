<?php

use App\Helpers\Html;
use App\Helpers\I18n;
use App\Helpers\Icon;

$filters = $filters ?? [];
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <p class="text-muted mb-0"><?= Html::e(I18n::t('Manage employees, IT support personnel, administrators, and account status.')) ?></p>
    <a href="/admin/users/create" class="btn btn-primary d-inline-flex align-items-center gap-1"><?= Icon::svg('user-plus') ?><span><?= Html::e(I18n::t('Invite User')) ?></span></a>
</div>

<div class="hd-card p-3 mb-4">
    <form method="GET" action="/admin/users" class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label small mb-1">Search</label>
            <input type="text" class="form-control form-control-sm" name="search" value="<?= Html::e($filters['search'] ?? '') ?>" placeholder="Name, email, or Employee ID">
        </div>
        <div class="col-md-2">
            <label class="form-label small mb-1">Role</label>
            <select class="form-select form-select-sm" name="role_id">
                <option value="">All Roles</option>
                <?php foreach ($roles ?? [] as $r): ?>
                    <option value="<?= (int) $r['id'] ?>" <?= (string) ($filters['role_id'] ?? '') === (string) $r['id'] ? 'selected' : '' ?>>
                        <?= Html::e($r['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small mb-1">Department</label>
            <select class="form-select form-select-sm" name="department_id">
                <option value="">All Departments</option>
                <?php foreach ($departments ?? [] as $d): ?>
                    <option value="<?= (int) $d['id'] ?>" <?= (string) ($filters['department_id'] ?? '') === (string) $d['id'] ? 'selected' : '' ?>>
                        <?= Html::e($d['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small mb-1">Status</label>
            <select class="form-select form-select-sm" name="status">
                <option value="">All Statuses</option>
                <?php foreach (['active', 'inactive', 'locked', 'pending_setup'] as $st): ?>
                    <option value="<?= Html::e($st) ?>" <?= ($filters['status'] ?? '') === $st ? 'selected' : '' ?>>
                        <?= Html::e(Html::label($st)) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-1 d-grid">
            <button type="submit" class="btn btn-sm btn-outline-primary d-inline-flex align-items-center justify-content-center gap-1"><?= Icon::svg('funnel') ?><span><?= Html::e(I18n::t('Filter')) ?></span></button>
        </div>
    </form>
</div>

<div class="hd-card overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
            <tr>
                <th>Employee ID</th>
                <th>Name</th>
                <th>Email</th>
                <th>Department</th>
                <th>Role</th>
                <th>Status</th>
                <th class="text-end">Actions</th>
            </tr>
            </thead>
            <tbody>
            <?php if (empty($users)): ?>
                <tr><td colspan="7" class="text-center text-muted py-4">No users found matching your filters.</td></tr>
            <?php else: ?>
                <?php foreach ($users as $u): ?>
                    <tr>
                        <td class="fw-semibold"><?= Html::e($u['employee_id']) ?></td>
                        <td><?= Html::e($u['full_name']) ?></td>
                        <td><?= Html::e($u['email']) ?></td>
                        <td><?= Html::e($u['department_name']) ?></td>
                        <td><span class="badge bg-light text-dark border"><?= Html::e($u['role_name']) ?></span></td>
                        <td>
                            <?php
                            $stClass = match ($u['status']) {
                                'active' => 'bg-success',
                                'locked' => 'bg-danger',
                                'pending_setup' => 'bg-warning text-dark',
                                default => 'bg-secondary',
                            };
                            ?>
                            <span class="badge <?= $stClass ?>"><?= Html::e(Html::label((string) $u['status'])) ?></span>
                        </td>
                        <td class="text-end">
                            <a href="/admin/users/<?= (int) $u['id'] ?>/edit" class="btn btn-sm btn-outline-primary d-inline-flex align-items-center gap-1"><?= Icon::svg('edit') ?><span><?= Html::e(I18n::t('Edit')) ?></span></a>
                            <form method="POST" action="/admin/users/<?= (int) $u['id'] ?>/reset-password" class="d-inline" data-confirm="Generate a new temporary password for <?= Html::e($u['full_name']) ?>?">
                                <?= Html::csrfField() ?>
                                <button type="submit" class="btn btn-sm btn-outline-warning d-inline-flex align-items-center gap-1"><?= Icon::svg('key') ?><span><?= Html::e(I18n::t('Reset Password')) ?></span></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if (($totalPages ?? 1) > 1): ?>
    <nav class="mt-3" aria-label="Users Pagination">
        <ul class="pagination pagination-sm">
            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <?php $qs = http_build_query(array_merge($filters, ['page' => $i])); ?>
                <li class="page-item <?= $i === ($page ?? 1) ? 'active' : '' ?>">
                    <a class="page-link" href="/admin/users?<?= Html::e($qs) ?>"><?= $i ?></a>
                </li>
            <?php endfor; ?>
        </ul>
    </nav>
<?php endif; ?>
