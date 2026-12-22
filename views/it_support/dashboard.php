<?php

use App\Helpers\Auth;
use App\Helpers\Html;
use App\Helpers\I18n;
use App\Helpers\Icon;

$s = $stats ?? [];
?>
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="hd-card hd-stat-card p-3 h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="small text-muted"><?= Html::e(I18n::t('Total Assigned to Me')) ?></div>
                    <div class="h3 fw-bold mb-0 mt-1"><?= (int) ($s['total_assigned'] ?? 0) ?></div>
                </div>
                <span class="hd-stat-icon bg-primary-subtle text-primary"><?= Icon::svg('ticket') ?></span>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="hd-card hd-stat-card stat-info p-3 h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="small text-muted"><?= Html::e(I18n::t('Unassigned Queue')) ?></div>
                    <div class="h3 fw-bold mb-0 mt-1"><?= (int) ($s['unassigned_count'] ?? 0) ?></div>
                </div>
                <span class="hd-stat-icon bg-info-subtle text-info"><?= Icon::svg('inbox') ?></span>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="hd-card hd-stat-card stat-danger p-3 h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="small text-muted"><?= Html::e(I18n::t('Critical / High Active')) ?></div>
                    <div class="h3 fw-bold mb-0 mt-1"><?= (int) ($s['critical_count'] ?? 0) ?> / <?= (int) ($s['high_count'] ?? 0) ?></div>
                </div>
                <span class="hd-stat-icon bg-danger-subtle text-danger"><?= Icon::svg('alert-triangle') ?></span>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="hd-card hd-stat-card stat-danger p-3 h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="small text-muted"><?= Html::e(I18n::t('Overdue Assigned')) ?></div>
                    <div class="h3 fw-bold text-danger mb-0 mt-1"><?= (int) ($s['overdue_count'] ?? 0) ?></div>
                </div>
                <span class="hd-stat-icon bg-danger-subtle text-danger"><?= Icon::svg('alarm') ?></span>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="hd-card hd-stat-card stat-warning p-3 h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="small text-muted"><?= Html::e(I18n::t('In Progress')) ?></div>
                    <div class="h4 fw-bold mb-0 mt-1"><?= (int) ($s['in_progress_count'] ?? 0) ?></div>
                </div>
                <span class="hd-stat-icon bg-warning-subtle text-warning"><?= Icon::svg('hourglass') ?></span>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="hd-card hd-stat-card p-3 h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="small text-muted"><?= Html::e(I18n::t('Pending Info / Vendor')) ?></div>
                    <div class="h4 fw-bold mb-0 mt-1"><?= (int) ($s['pending_count'] ?? 0) ?></div>
                </div>
                <span class="hd-stat-icon bg-secondary-subtle text-secondary"><?= Icon::svg('clock') ?></span>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="hd-card hd-stat-card stat-success p-3 h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="small text-muted"><?= Html::e(I18n::t('Resolved / Closed by Me')) ?></div>
                    <div class="h4 fw-bold mb-0 mt-1"><?= (int) ($s['resolved_count'] ?? 0) ?></div>
                </div>
                <span class="hd-stat-icon bg-success-subtle text-success"><?= Icon::svg('check-circle') ?></span>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="hd-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h6 fw-bold mb-0 d-flex align-items-center gap-2"><?= Icon::svg('list-check', 'text-primary') ?><span><?= Html::e(I18n::t('My Assigned Workload')) ?></span></h2>
                <a href="/tickets?queue=mine" class="btn btn-sm btn-outline-primary d-inline-flex align-items-center gap-1"><?= Icon::svg('eye') ?><span><?= Html::e(I18n::t('Full Queue')) ?></span></a>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle small mb-0">
                    <thead>
                    <tr>
                        <th><?= Html::e(I18n::t('Ticket #')) ?></th>
                        <th><?= Html::e(I18n::t('Subject')) ?></th>
                        <th><?= Html::e(I18n::t('Priority')) ?></th>
                        <th><?= Html::e(I18n::t('Status')) ?></th>
                        <th><?= Html::e(I18n::t('SLA Due')) ?></th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($myQueue)): ?>
                        <tr><td colspan="5" class="text-center text-muted py-3"><?= Html::e(I18n::t('No tickets currently assigned to you.')) ?></td></tr>
                    <?php else: ?>
                        <?php foreach ($myQueue as $t): ?>
                            <tr>
                                <td>
                                    <a href="/tickets/<?= (int) $t['id'] ?>" class="fw-semibold text-decoration-none"><?= Html::e($t['ticket_number']) ?></a>
                                    <?php if ((int) $t['is_overdue'] === 1): ?><span class="badge bg-danger ms-1"><?= Html::e(I18n::t('OVERDUE')) ?></span><?php endif; ?>
                                </td>
                                <td><?= Html::e($t['subject']) ?></td>
                                <td><span class="badge <?= Html::priorityBadge((string) $t['priority']) ?>"><?= Html::e(Html::label((string) $t['priority'])) ?></span></td>
                                <td><span class="badge <?= Html::statusBadge((string) $t['status']) ?>"><?= Html::e(Html::label((string) $t['status'])) ?></span></td>
                                <td><?= Html::e($t['sla_resolution_due_at'] ?? '—') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="hd-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h6 fw-bold mb-0 d-flex align-items-center gap-2"><?= Icon::svg('inbox', 'text-info') ?><span><?= Html::e(I18n::t('Unassigned Tickets')) ?></span></h2>
                <?php if (Auth::can('tickets.view_unassigned')): ?>
                    <a href="/tickets?queue=unassigned" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1"><?= Icon::svg('search') ?><span><?= Html::e(I18n::t('Browse All')) ?></span></a>
                <?php endif; ?>
            </div>
            <?php if (empty($unassignedQueue)): ?>
                <p class="small text-muted mb-0"><?= Html::e(I18n::t('No unassigned tickets awaiting pickup.')) ?></p>
            <?php else: ?>
                <div class="list-group list-group-flush small">
                    <?php foreach ($unassignedQueue as $u): ?>
                        <a href="/tickets/<?= (int) $u['id'] ?>" class="list-group-item list-group-item-action px-0 d-flex justify-content-between align-items-center">
                            <div>
                                <div class="fw-semibold"><?= Html::e($u['ticket_number']) ?> · <?= Html::e($u['subject']) ?></div>
                                <div class="text-muted"><?= Html::e($u['category_name']) ?> · <?= Html::e($u['submitted_by_name']) ?></div>
                            </div>
                            <span class="badge <?= Html::priorityBadge((string) $u['priority']) ?>"><?= Html::e(Html::label((string) $u['priority'])) ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
