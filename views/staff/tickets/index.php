<?php

use App\Helpers\Auth;
use App\Helpers\Html;
use App\Helpers\I18n;
use App\Helpers\Icon;

$filters = $filters ?? [];
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div class="d-flex flex-wrap gap-2">
        <?php if (Auth::isItSupport()): ?>
            <a href="/tickets" class="btn btn-sm <?= ($filters['queue'] ?? '') === '' ? 'btn-dark' : 'btn-outline-dark' ?> d-inline-flex align-items-center gap-1"><?= Icon::svg('list-check') ?><span><?= Html::e(I18n::t('All Authorized')) ?></span></a>
            <a href="/tickets?queue=mine" class="btn btn-sm <?= ($filters['queue'] ?? '') === 'mine' ? 'btn-dark' : 'btn-outline-dark' ?> d-inline-flex align-items-center gap-1"><?= Icon::svg('user-check') ?><span><?= Html::e(I18n::t('Assigned to Me')) ?></span></a>
            <?php if (Auth::can('tickets.view_unassigned')): ?>
                <a href="/tickets?queue=unassigned" class="btn btn-sm <?= ($filters['queue'] ?? '') === 'unassigned' ? 'btn-dark' : 'btn-outline-dark' ?> d-inline-flex align-items-center gap-1"><?= Icon::svg('inbox') ?><span><?= Html::e(I18n::t('Unassigned Queue')) ?></span></a>
            <?php endif; ?>
        <?php endif; ?>
        <a href="/tickets?overdue=1" class="btn btn-sm <?= ($filters['overdue'] ?? '') === '1' ? 'btn-danger' : 'btn-outline-danger' ?> d-inline-flex align-items-center gap-1"><?= Icon::svg('alarm') ?><span><?= Html::e(I18n::t('Overdue Only')) ?></span></a>
    </div>
    <a href="/tickets/create" class="btn btn-primary d-inline-flex align-items-center gap-1"><?= Icon::svg('plus-circle') ?><span><?= Html::e(I18n::t('New Ticket')) ?></span></a>
</div>

<div class="hd-card p-3 mb-4">
    <form method="GET" action="/tickets" class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label small mb-1"><?= Html::e(I18n::t('Search')) ?></label>
            <input type="text" class="form-control form-control-sm" name="search" value="<?= Html::e($filters['search'] ?? '') ?>" placeholder="<?= Html::e(I18n::t('Ticket #, subject, requester')) ?>">
        </div>
        <div class="col-md-2">
            <label class="form-label small mb-1"><?= Html::e(I18n::t('Category')) ?></label>
            <select class="form-select form-select-sm" name="category_id">
                <option value=""><?= Html::e(I18n::t('All Categories')) ?></option>
                <?php foreach ($categories ?? [] as $c): ?>
                    <option value="<?= (int) $c['id'] ?>" <?= (string) ($filters['category_id'] ?? '') === (string) $c['id'] ? 'selected' : '' ?>>
                        <?= Html::e($c['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small mb-1"><?= Html::e(I18n::t('Priority')) ?></label>
            <select class="form-select form-select-sm" name="priority">
                <option value=""><?= Html::e(I18n::t('All Priorities')) ?></option>
                <?php foreach (['low', 'medium', 'high', 'critical'] as $pr): ?>
                    <option value="<?= Html::e($pr) ?>" <?= ($filters['priority'] ?? '') === $pr ? 'selected' : '' ?>>
                        <?= Html::e(Html::label($pr)) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small mb-1"><?= Html::e(I18n::t('Status')) ?></label>
            <select class="form-select form-select-sm" name="status">
                <option value=""><?= Html::e(I18n::t('All Statuses')) ?></option>
                <?php foreach (['open', 'assigned', 'in_progress', 'pending', 'resolved', 'closed', 'reopened'] as $st): ?>
                    <option value="<?= Html::e($st) ?>" <?= ($filters['status'] ?? '') === $st ? 'selected' : '' ?>>
                        <?= Html::e(Html::label($st)) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small mb-1"><?= Html::e(I18n::t('Sort By')) ?></label>
            <select class="form-select form-select-sm" name="sort">
                <option value="created_at" <?= ($filters['sort'] ?? 'created_at') === 'created_at' ? 'selected' : '' ?>><?= Html::e(I18n::t('Newest')) ?></option>
                <option value="priority" <?= ($filters['sort'] ?? '') === 'priority' ? 'selected' : '' ?>><?= Html::e(I18n::t('Priority')) ?></option>
                <option value="due" <?= ($filters['sort'] ?? '') === 'due' ? 'selected' : '' ?>><?= Html::e(I18n::t('SLA Due')) ?></option>
            </select>
        </div>
        <div class="col-md-1 d-grid">
            <button type="submit" class="btn btn-sm btn-outline-primary d-inline-flex align-items-center justify-content-center gap-1"><?= Icon::svg('funnel') ?><span><?= Html::e(I18n::t('Apply')) ?></span></button>
        </div>
    </form>
</div>

<div class="hd-card overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
            <tr>
                <th><?= Html::e(I18n::t('Ticket ID')) ?></th>
                <th><?= Html::e(I18n::t('Subject')) ?></th>
                <th><?= Html::e(I18n::t('Category')) ?></th>
                <th><?= Html::e(I18n::t('Priority')) ?></th>
                <th><?= Html::e(I18n::t('Status')) ?></th>
                <th><?= Html::e(I18n::t('Assigned To')) ?></th>
                <th><?= Html::e(I18n::t('SLA Due (UTC)')) ?></th>
                <th class="text-end"><?= Html::e(I18n::t('Action')) ?></th>
            </tr>
            </thead>
            <tbody>
            <?php if (empty($tickets)): ?>
                <tr><td colspan="8" class="text-center text-muted py-4"><?= Html::e(I18n::t('No tickets found.')) ?></td></tr>
            <?php else: ?>
                <?php foreach ($tickets as $t): ?>
                    <tr>
                        <td class="fw-semibold">
                            <a href="/tickets/<?= (int) $t['id'] ?>" class="text-decoration-none"><?= Html::e($t['ticket_number']) ?></a>
                            <?php if ((int) $t['is_overdue'] === 1): ?>
                                <span class="badge bg-danger ms-1"><?= Html::e(I18n::t('OVERDUE')) ?></span>
                            <?php endif; ?>
                            <?php if (!empty($t['escalated_at'])): ?>
                                <span class="badge bg-dark ms-1"><?= Html::e(I18n::t('ESCALATED')) ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="fw-medium"><?= Html::e($t['subject']) ?></div>
                            <div class="small text-muted"><?= Html::e($t['submitted_by_name']) ?> · <?= Html::e($t['office_location']) ?> (<?= Html::e($t['room_number']) ?>)</div>
                        </td>
                        <td><?= Html::e($t['category_name']) ?></td>
                        <td><span class="badge <?= Html::priorityBadge((string) $t['priority']) ?>"><?= Html::e(Html::label((string) $t['priority'])) ?></span></td>
                        <td><span class="badge <?= Html::statusBadge((string) $t['status']) ?>"><?= Html::e(Html::label((string) $t['status'])) ?></span></td>
                        <td><?= Html::e($t['assigned_to_name'] ?? I18n::t('Unassigned')) ?></td>
                        <td class="small"><?= Html::e($t['sla_resolution_due_at'] ?? '—') ?></td>
                        <td class="text-end">
                            <a href="/tickets/<?= (int) $t['id'] ?>" class="btn btn-sm btn-outline-primary d-inline-flex align-items-center gap-1"><?= Icon::svg('eye') ?><span><?= Html::e(I18n::t('View')) ?></span></a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if (($totalPages ?? 1) > 1): ?>
    <nav class="mt-3" aria-label="Tickets Pagination">
        <ul class="pagination pagination-sm">
            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <?php $qs = http_build_query(array_merge($filters, ['page' => $i])); ?>
                <li class="page-item <?= $i === ($page ?? 1) ? 'active' : '' ?>">
                    <a class="page-link" href="/tickets?<?= Html::e($qs) ?>"><?= $i ?></a>
                </li>
            <?php endfor; ?>
        </ul>
    </nav>
<?php endif; ?>
