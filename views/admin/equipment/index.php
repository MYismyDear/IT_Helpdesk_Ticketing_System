<?php

use App\Helpers\Auth;
use App\Helpers\Html;
use App\Helpers\I18n;
use App\Helpers\Icon;

$filters = $filters ?? [];
$today = gmdate('Y-m-d');
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <p class="text-muted mb-0">
        <?= Html::e(I18n::t(Auth::isEmployee() ? 'Hardware and equipment currently assigned to you.' : 'Manage corporate hardware assets, assignments, warranties, and inspections.')) ?>
    </p>
    <?php if (Auth::can('equipment.manage')): ?>
        <a href="/equipment/create" class="btn btn-primary d-inline-flex align-items-center gap-1"><?= Icon::svg('plus-circle') ?><span><?= Html::e(I18n::t('Register Equipment')) ?></span></a>
    <?php endif; ?>
</div>

<div class="hd-card p-3 mb-4">
    <form method="GET" action="/equipment" class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label small mb-1"><?= Html::e(I18n::t('Search')) ?></label>
            <input type="text" class="form-control form-control-sm" name="search" value="<?= Html::e($filters['search'] ?? '') ?>" placeholder="Code, name, brand, model, or serial #">
        </div>
        <div class="col-md-3">
            <label class="form-label small mb-1"><?= Html::e(I18n::t('Type')) ?></label>
            <select class="form-select form-select-sm" name="equipment_type">
                <option value=""><?= Html::e(I18n::t('All Types')) ?></option>
                <?php foreach ($types ?? [] as $tp): ?>
                    <option value="<?= Html::e($tp) ?>" <?= ($filters['equipment_type'] ?? '') === $tp ? 'selected' : '' ?>>
                        <?= Html::e(Html::label($tp)) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small mb-1"><?= Html::e(I18n::t('Condition')) ?></label>
            <select class="form-select form-select-sm" name="equipment_condition">
                <option value=""><?= Html::e(I18n::t('All Conditions')) ?></option>
                <?php foreach ($conditions ?? [] as $cond): ?>
                    <option value="<?= Html::e($cond) ?>" <?= ($filters['equipment_condition'] ?? '') === $cond ? 'selected' : '' ?>>
                        <?= Html::e(Html::label($cond)) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small mb-1"><?= Html::e(I18n::t('Department')) ?></label>
            <select class="form-select form-select-sm" name="department_id">
                <option value=""><?= Html::e(I18n::t('All Departments')) ?></option>
                <?php foreach ($departments ?? [] as $d): ?>
                    <option value="<?= (int) $d['id'] ?>" <?= (string) ($filters['department_id'] ?? '') === (string) $d['id'] ? 'selected' : '' ?>>
                        <?= Html::e($d['name']) ?>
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
                <th><?= Html::e(I18n::t('Equipment')) ?></th>
                <th><?= Html::e(I18n::t('Name / Model')) ?></th>
                <th><?= Html::e(I18n::t('Type')) ?></th>
                <th><?= Html::e(I18n::t('Assigned To')) ?></th>
                <th><?= Html::e(I18n::t('Location')) ?></th>
                <th><?= Html::e(I18n::t('Warranty Expiry')) ?></th>
                <th><?= Html::e(I18n::t('Condition')) ?></th>
                <th class="text-end"><?= Html::e(I18n::t('Action')) ?></th>
            </tr>
            </thead>
            <tbody>
            <?php if (empty($equipment)): ?>
                <tr><td colspan="8" class="text-center text-muted py-4"><?= Html::e(I18n::t('No equipment records found.')) ?></td></tr>
            <?php else: ?>
                <?php foreach ($equipment as $eq): ?>
                    <?php
                    $wDate = (string) ($eq['warranty_expiry_date'] ?? '');
                    $isExpired = $wDate !== '' && $wDate < $today;
                    ?>
                    <tr>
                        <td class="fw-semibold">
                            <a href="/equipment/<?= (int) $eq['id'] ?>" class="text-decoration-none"><?= Html::e($eq['equipment_code']) ?></a>
                        </td>
                        <td>
                            <div class="fw-medium"><?= Html::e($eq['name']) ?></div>
                            <div class="small text-muted"><?= Html::e($eq['brand']) ?> <?= Html::e($eq['model']) ?> · S/N: <?= Html::e($eq['serial_number']) ?></div>
                        </td>
                        <td><?= Html::e(Html::label((string) $eq['equipment_type'])) ?></td>
                        <td><?= Html::e($eq['assigned_user_name'] ?? I18n::t('Unassigned')) ?></td>
                        <td>
                            <div><?= Html::e($eq['office_location']) ?></div>
                            <div class="small text-muted"><?= Html::e($eq['department_name']) ?></div>
                        </td>
                        <td>
                            <?php if ($wDate === ''): ?>
                                —
                            <?php else: ?>
                                <span class="<?= $isExpired ? 'text-danger fw-semibold' : '' ?>"><?= Html::e($wDate) ?></span>
                                <?php if ($isExpired): ?><span class="badge bg-danger ms-1"><?= Html::e(I18n::t('Expired')) ?></span><?php endif; ?>
                            <?php endif; ?>
                        </td>
                        <td><span class="badge <?= Html::conditionBadge((string) $eq['equipment_condition']) ?>"><?= Html::e(Html::label((string) $eq['equipment_condition'])) ?></span></td>
                        <td class="text-end">
                            <a href="/equipment/<?= (int) $eq['id'] ?>" class="btn btn-sm btn-outline-primary d-inline-flex align-items-center gap-1"><?= Icon::svg('eye') ?><span><?= Html::e(I18n::t('Details')) ?></span></a>
                            <?php if (Auth::can('equipment.manage')): ?>
                                <a href="/equipment/<?= (int) $eq['id'] ?>/edit" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1"><?= Icon::svg('edit') ?><span><?= Html::e(I18n::t('Edit')) ?></span></a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if (($totalPages ?? 1) > 1): ?>
    <nav class="mt-3" aria-label="Equipment Pagination">
        <ul class="pagination pagination-sm">
            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <?php $qs = http_build_query(array_merge($filters, ['page' => $i])); ?>
                <li class="page-item <?= $i === ($page ?? 1) ? 'active' : '' ?>">
                    <a class="page-link" href="/equipment?<?= Html::e($qs) ?>"><?= $i ?></a>
                </li>
            <?php endfor; ?>
        </ul>
    </nav>
<?php endif; ?>
