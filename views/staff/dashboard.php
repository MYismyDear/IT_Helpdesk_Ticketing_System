<?php

use App\Helpers\Html;
use App\Helpers\I18n;
use App\Helpers\Icon;

$s = $stats ?? [];
?>
<div class="row g-3 mb-4">
    <div class="col-md-4 col-xl-2">
        <div class="hd-card hd-stat-card p-3 h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="small text-muted"><?= Html::e(I18n::t('Total Submitted')) ?></div>
                    <div class="h3 fw-bold mb-0 mt-1"><?= (int) ($s['total'] ?? 0) ?></div>
                </div>
                <span class="hd-stat-icon bg-primary-subtle text-primary"><?= Icon::svg('ticket') ?></span>
            </div>
        </div>
    </div>
    <div class="col-md-4 col-xl-2">
        <div class="hd-card hd-stat-card stat-info p-3 h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="small text-muted"><?= Html::e(I18n::t('Open')) ?></div>
                    <div class="h3 fw-bold mb-0 mt-1"><?= (int) ($s['open_count'] ?? 0) ?></div>
                </div>
                <span class="hd-stat-icon bg-info-subtle text-info"><?= Icon::svg('folder-open') ?></span>
            </div>
        </div>
    </div>
    <div class="col-md-4 col-xl-2">
        <div class="hd-card hd-stat-card stat-info p-3 h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="small text-muted"><?= Html::e(I18n::t('Assigned')) ?></div>
                    <div class="h3 fw-bold mb-0 mt-1"><?= (int) ($s['assigned_count'] ?? 0) ?></div>
                </div>
                <span class="hd-stat-icon bg-info-subtle text-info"><?= Icon::svg('user-check') ?></span>
            </div>
        </div>
    </div>
    <div class="col-md-4 col-xl-2">
        <div class="hd-card hd-stat-card stat-warning p-3 h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="small text-muted"><?= Html::e(I18n::t('In Progress')) ?></div>
                    <div class="h3 fw-bold mb-0 mt-1"><?= (int) ($s['in_progress_count'] ?? 0) ?></div>
                </div>
                <span class="hd-stat-icon bg-warning-subtle text-warning"><?= Icon::svg('hourglass') ?></span>
            </div>
        </div>
    </div>
    <div class="col-md-4 col-xl-2">
        <div class="hd-card hd-stat-card p-3 h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="small text-muted"><?= Html::e(I18n::t('Pending')) ?></div>
                    <div class="h3 fw-bold mb-0 mt-1"><?= (int) ($s['pending_count'] ?? 0) ?></div>
                </div>
                <span class="hd-stat-icon bg-secondary-subtle text-secondary"><?= Icon::svg('clock') ?></span>
            </div>
        </div>
    </div>
    <div class="col-md-4 col-xl-2">
        <div class="hd-card hd-stat-card stat-success p-3 h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="small text-muted"><?= Html::e(I18n::t('Resolved')) ?></div>
                    <div class="h3 fw-bold mb-0 mt-1"><?= (int) ($s['resolved_count'] ?? 0) ?></div>
                </div>
                <span class="hd-stat-icon bg-success-subtle text-success"><?= Icon::svg('check-circle') ?></span>
            </div>
        </div>
    </div>
</div>

<div class="hd-card p-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h2 class="h5 fw-bold mb-0 d-flex align-items-center gap-2"><?= Icon::svg('activity', 'text-primary') ?><span><?= Html::e(I18n::t('Recent Ticket Activity')) ?></span></h2>
        <div class="d-flex gap-2">
            <a href="/tickets/create" class="btn btn-sm btn-primary d-inline-flex align-items-center gap-1"><?= Icon::svg('plus-circle') ?><span><?= Html::e(I18n::t('Submit New Ticket')) ?></span></a>
            <a href="/tickets" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1"><?= Icon::svg('ticket') ?><span><?= Html::e(I18n::t('View All My Tickets')) ?></span></a>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
            <tr>
                <th><?= Html::e(I18n::t('Ticket ID')) ?></th>
                <th><?= Html::e(I18n::t('Subject')) ?></th>
                <th><?= Html::e(I18n::t('Category')) ?></th>
                <th><?= Html::e(I18n::t('Priority')) ?></th>
                <th><?= Html::e(I18n::t('Status')) ?></th>
                <th><?= Html::e(I18n::t('Assigned IT')) ?></th>
                <th><?= Html::e(I18n::t('Last Updated (UTC)')) ?></th>
            </tr>
            </thead>
            <tbody>
            <?php if (empty($recentTickets)): ?>
                <tr><td colspan="7" class="text-center text-muted py-4"><?= Html::e(I18n::t('You have not submitted any tickets yet.')) ?></td></tr>
            <?php else: ?>
                <?php foreach ($recentTickets as $t): ?>
                    <tr>
                        <td><a href="/tickets/<?= (int) $t['id'] ?>" class="fw-semibold text-decoration-none"><?= Html::e($t['ticket_number']) ?></a></td>
                        <td><?= Html::e($t['subject']) ?></td>
                        <td><?= Html::e($t['category_name']) ?></td>
                        <td><span class="badge <?= Html::priorityBadge((string) $t['priority']) ?>"><?= Html::e(Html::label((string) $t['priority'])) ?></span></td>
                        <td><span class="badge <?= Html::statusBadge((string) $t['status']) ?>"><?= Html::e(Html::label((string) $t['status'])) ?></span></td>
                        <td><?= Html::e($t['assigned_to_name'] ?? I18n::t('Pending Assignment')) ?></td>
                        <td><?= Html::e($t['updated_at']) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
