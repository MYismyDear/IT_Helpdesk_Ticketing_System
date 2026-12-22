<?php

use App\Helpers\Auth;
use App\Helpers\Html;

$eq = $item ?? [];
$eqId = (int) ($eq['id'] ?? 0);
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <span class="badge bg-dark me-1"><?= Html::e($eq['equipment_code'] ?? '') ?></span>
        <span class="badge <?= Html::conditionBadge((string) ($eq['equipment_condition'] ?? 'good')) ?>">
            <?= Html::e(Html::label((string) ($eq['equipment_condition'] ?? ''))) ?>
        </span>
    </div>
    <div class="d-flex gap-2">
        <?php if (Auth::can('equipment.manage')): ?>
            <a href="/equipment/<?= $eqId ?>/edit" class="btn btn-sm btn-outline-primary">Edit Equipment</a>
        <?php endif; ?>
        <a href="/equipment" class="btn btn-sm btn-outline-secondary">Back to Equipment</a>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="hd-card p-4 mb-4">
            <h2 class="h5 fw-bold mb-3"><?= Html::e($eq['name'] ?? '') ?></h2>
            <dl class="row small mb-0">
                <dt class="col-sm-4 text-muted">Type</dt>
                <dd class="col-sm-8"><?= Html::e(Html::label((string) ($eq['equipment_type'] ?? ''))) ?></dd>
                <dt class="col-sm-4 text-muted">Brand / Model</dt>
                <dd class="col-sm-8"><?= Html::e(($eq['brand'] ?? '') . ' ' . ($eq['model'] ?? '')) ?></dd>
                <dt class="col-sm-4 text-muted">Serial Number</dt>
                <dd class="col-sm-8"><?= Html::e($eq['serial_number'] ?? '') ?></dd>
                <dt class="col-sm-4 text-muted">Department</dt>
                <dd class="col-sm-8"><?= Html::e($eq['department_name'] ?? '') ?></dd>
                <dt class="col-sm-4 text-muted">Assigned To</dt>
                <dd class="col-sm-8"><?= Html::e($eq['assigned_user_name'] ?? 'Unassigned') ?></dd>
                <dt class="col-sm-4 text-muted">Office Location</dt>
                <dd class="col-sm-8"><?= Html::e($eq['office_location'] ?? '') ?></dd>
                <dt class="col-sm-4 text-muted">Purchase Date</dt>
                <dd class="col-sm-8"><?= Html::e($eq['purchase_date'] ?? '—') ?></dd>
                <dt class="col-sm-4 text-muted">Warranty Expiry</dt>
                <dd class="col-sm-8"><?= Html::e($eq['warranty_expiry_date'] ?? '—') ?></dd>
                <dt class="col-sm-4 text-muted">Asset Status</dt>
                <dd class="col-sm-8"><?= Html::e(Html::label((string) ($eq['equipment_status'] ?? ''))) ?></dd>
            </dl>
        </div>

        <div class="hd-card p-4 mb-4">
            <h3 class="h6 fw-bold mb-3">Maintenance &amp; Inspection History</h3>
            <?php if (empty($maintenanceRecords)): ?>
                <p class="small text-muted mb-0">No maintenance or inspection activities recorded yet.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm small mb-0">
                        <thead>
                        <tr>
                            <th>Date (UTC)</th>
                            <th>Type</th>
                            <th>Condition</th>
                            <th>Performed By</th>
                            <th>Summary</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($maintenanceRecords as $m): ?>
                            <tr>
                                <td><?= Html::e($m['maintenance_date']) ?></td>
                                <td><span class="badge bg-light text-dark border"><?= Html::e(Html::label((string) $m['maintenance_type'])) ?></span></td>
                                <td><?= Html::e(Html::label((string) $m['condition_before'])) ?> → <strong><?= Html::e(Html::label((string) $m['condition_after'])) ?></strong></td>
                                <td><?= Html::e($m['performed_by_name']) ?></td>
                                <td class="hd-prewrap"><?= Html::e($m['summary']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <?php if (!Auth::isEmployee()): ?>
            <div class="hd-card p-4">
                <h3 class="h6 fw-bold mb-3">Associated Support Tickets</h3>
                <?php if (empty($tickets)): ?>
                    <p class="small text-muted mb-0">No support tickets linked to this equipment.</p>
                <?php else: ?>
                    <ul class="list-group list-group-flush small">
                        <?php foreach ($tickets as $t): ?>
                            <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                                <div>
                                    <a href="/tickets/<?= (int) $t['id'] ?>" class="fw-semibold text-decoration-none"><?= Html::e($t['ticket_number']) ?></a>
                                    — <?= Html::e($t['subject']) ?>
                                </div>
                                <span class="badge <?= Html::statusBadge((string) $t['status']) ?>"><?= Html::e(Html::label((string) $t['status'])) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="col-lg-5">
        <?php if (Auth::can('equipment.maintenance')): ?>
            <div class="hd-card p-4">
                <h3 class="h6 fw-bold mb-3">Record Inspection / Maintenance</h3>
                <form method="POST" action="/equipment/<?= $eqId ?>/maintenance" class="hd-loading-form">
                    <?= Html::csrfField() ?>
                    <div class="mb-2">
                        <label class="form-label small">Maintenance Type</label>
                        <select class="form-select form-select-sm" name="maintenance_type" required>
                            <?php foreach ($maintenanceTypes ?? [] as $mt): ?>
                                <option value="<?= Html::e($mt) ?>"><?= Html::e(Html::label($mt)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small">Updated Equipment Condition</label>
                        <select class="form-select form-select-sm" name="condition_after" required>
                            <?php foreach ($conditions ?? [] as $cond): ?>
                                <option value="<?= Html::e($cond) ?>" <?= ($eq['equipment_condition'] ?? '') === $cond ? 'selected' : '' ?>>
                                    <?= Html::e(Html::label($cond)) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small">Related Ticket ID (Optional numeric ID)</label>
                        <input type="number" class="form-control form-control-sm" name="ticket_id" min="1" placeholder="e.g. 1">
                    </div>
                    <div class="mb-2">
                        <label class="form-label small">Next Scheduled Inspection (Optional)</label>
                        <input type="date" class="form-control form-control-sm" name="next_inspection_date">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small">Maintenance Summary</label>
                        <textarea class="form-control form-control-sm" name="summary" rows="4" required maxlength="3000" placeholder="Findings, replaced parts, test results..."></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm w-100">Save Maintenance Record</button>
                </form>
            </div>
        <?php endif; ?>
    </div>
</div>
