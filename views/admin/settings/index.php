<?php

use App\Helpers\Html;
use App\Helpers\I18n;
use App\Helpers\Icon;
?>
<div class="row g-4">
    <!-- SLA Rules -->
    <div class="col-12">
        <div class="hd-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h2 class="h5 fw-bold mb-0 d-flex align-items-center gap-2"><?= Icon::svg('sliders', 'text-primary') ?><span><?= Html::e(I18n::t('SLA Policy Rules')) ?></span></h2>
                    <p class="small text-muted mb-0">Configure response, resolution, and escalation targets per ticket priority.</p>
                </div>
                <form method="POST" action="/admin/settings/sla-check">
                    <?= Html::csrfField() ?>
                    <button type="submit" class="btn btn-sm btn-outline-danger d-inline-flex align-items-center gap-1"><?= Icon::svg('alarm') ?><span><?= Html::e(I18n::t('Run SLA Overdue & Escalation Check')) ?></span></button>
                </form>
            </div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0 small">
                    <thead class="table-light">
                    <tr>
                        <th>Priority</th>
                        <th>Response (min)</th>
                        <th>Resolution (min)</th>
                        <th>Escalation (min)</th>
                        <th>Business Hours Only</th>
                        <th>Work Start</th>
                        <th>Work End</th>
                        <th class="text-end">Save</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($slaRules ?? [] as $rule): ?>
                        <tr>
                            <form method="POST" action="/admin/settings/sla">
                                <?= Html::csrfField() ?>
                                <input type="hidden" name="priority" value="<?= Html::e($rule['priority']) ?>">
                                <td><span class="badge <?= Html::priorityBadge((string) $rule['priority']) ?>"><?= Html::e(Html::label((string) $rule['priority'])) ?></span></td>
                                <td><input type="number" class="form-control form-control-sm" name="initial_response_minutes" value="<?= (int) $rule['initial_response_minutes'] ?>" min="1" required></td>
                                <td><input type="number" class="form-control form-control-sm" name="resolution_minutes" value="<?= (int) $rule['resolution_minutes'] ?>" min="1" required></td>
                                <td><input type="number" class="form-control form-control-sm" name="escalation_minutes" value="<?= (int) $rule['escalation_minutes'] ?>" min="1" required></td>
                                <td class="text-center">
                                    <input class="form-check-input" type="checkbox" name="business_hours_only" value="1" <?= (int) $rule['business_hours_only'] === 1 ? 'checked' : '' ?>>
                                </td>
                                <td><input type="text" class="form-control form-control-sm" name="work_start_time" value="<?= Html::e($rule['work_start_time']) ?>" required></td>
                                <td><input type="text" class="form-control form-control-sm" name="work_end_time" value="<?= Html::e($rule['work_end_time']) ?>" required></td>
                                <td class="text-end"><button type="submit" class="btn btn-sm btn-primary">Save</button></td>
                            </form>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Ticket Categories -->
    <div class="col-lg-6">
        <div class="hd-card p-4 h-100">
            <h2 class="h5 fw-bold mb-3 d-flex align-items-center gap-2"><?= Icon::svg('diagram', 'text-primary') ?><span><?= Html::e(I18n::t('Ticket Categories')) ?></span></h2>
            <form method="POST" action="/admin/settings/categories" class="row g-2 mb-3">
                <?= Html::csrfField() ?>
                <div class="col-md-5">
                    <input type="text" class="form-control form-control-sm" name="name" placeholder="New Category Name" required maxlength="100">
                </div>
                <div class="col-md-4">
                    <select class="form-select form-select-sm" name="default_priority">
                        <option value="low">Default: Low</option>
                        <option value="medium" selected>Default: Medium</option>
                        <option value="high">Default: High</option>
                        <option value="critical">Default: Critical</option>
                    </select>
                </div>
                <div class="col-md-3 d-grid">
                    <button type="submit" class="btn btn-sm btn-primary">Add</button>
                </div>
                <div class="col-12">
                    <input type="text" class="form-control form-control-sm" name="description" placeholder="Optional category description" maxlength="255">
                </div>
            </form>
            <ul class="list-group list-group-flush small">
                <?php foreach ($categories ?? [] as $c): ?>
                    <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                        <div>
                            <strong><?= Html::e($c['name']) ?></strong>
                            <div class="text-muted"><?= Html::e($c['description'] ?? '') ?></div>
                        </div>
                        <span class="badge <?= Html::priorityBadge((string) $c['default_priority']) ?>"><?= Html::e(Html::label((string) $c['default_priority'])) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>

    <!-- Company Holidays -->
    <div class="col-lg-6">
        <div class="hd-card p-4 h-100">
            <h2 class="h5 fw-bold mb-3 d-flex align-items-center gap-2"><?= Icon::svg('calendar', 'text-primary') ?><span><?= Html::e(I18n::t('Company Holidays (SLA Calendar)')) ?></span></h2>
            <form method="POST" action="/admin/settings/holidays" class="row g-2 mb-3">
                <?= Html::csrfField() ?>
                <div class="col-md-4">
                    <input type="date" class="form-control form-control-sm" name="holiday_date" required>
                </div>
                <div class="col-md-5">
                    <input type="text" class="form-control form-control-sm" name="name" placeholder="Holiday Name" required maxlength="120">
                </div>
                <div class="col-md-3 d-grid">
                    <button type="submit" class="btn btn-sm btn-primary">Add Holiday</button>
                </div>
                <div class="col-md-8">
                    <input type="text" class="form-control form-control-sm" name="description" placeholder="Optional description" maxlength="255">
                </div>
                <div class="col-md-4 d-flex align-items-center">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="is_recurring" value="1" id="holidayRecurring">
                        <label class="form-check-label small" for="holidayRecurring">Recurring yearly</label>
                    </div>
                </div>
            </form>
            <ul class="list-group list-group-flush small">
                <?php foreach ($holidays ?? [] as $h): ?>
                    <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                        <div>
                            <strong><?= Html::e($h['holiday_date']) ?></strong> — <?= Html::e($h['name']) ?>
                            <?php if ((int) $h['is_recurring'] === 1): ?><span class="badge bg-info text-dark ms-1">Annual</span><?php endif; ?>
                        </div>
                        <form method="POST" action="/admin/settings/holidays/<?= (int) $h['id'] ?>/delete" data-confirm="Remove this holiday?">
                            <?= Html::csrfField() ?>
                            <button type="submit" class="btn btn-sm btn-outline-danger">Remove</button>
                        </form>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
</div>
