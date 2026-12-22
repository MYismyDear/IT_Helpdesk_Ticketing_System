<?php

use App\Helpers\Html;
use App\Helpers\I18n;
use App\Helpers\Icon;

$filters = $filters ?? [];
?>
<div class="hd-card p-3 mb-4">
    <form method="GET" action="/admin/audit-logs" class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label small mb-1">Search</label>
            <input type="text" class="form-control form-control-sm" name="search" value="<?= Html::e($filters['search'] ?? '') ?>" placeholder="Actor email, action, or entity ID">
        </div>
        <div class="col-md-3">
            <label class="form-label small mb-1">Action</label>
            <input type="text" class="form-control form-control-sm" name="action" value="<?= Html::e($filters['action'] ?? '') ?>" placeholder="e.g. login_failed">
        </div>
        <div class="col-md-2">
            <label class="form-label small mb-1">Entity Type</label>
            <input type="text" class="form-control form-control-sm" name="entity_type" value="<?= Html::e($filters['entity_type'] ?? '') ?>" placeholder="ticket, user, auth">
        </div>
        <div class="col-md-2">
            <label class="form-label small mb-1">Result</label>
            <select class="form-select form-select-sm" name="result">
                <option value="">All</option>
                <?php foreach (['success', 'failure', 'denied'] as $res): ?>
                    <option value="<?= Html::e($res) ?>" <?= ($filters['result'] ?? '') === $res ? 'selected' : '' ?>><?= Html::e(Html::label($res)) ?></option>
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
        <table class="table table-sm table-hover align-middle mb-0 small">
            <thead class="table-light">
            <tr>
                <th>ID</th>
                <th>Timestamp (UTC)</th>
                <th>Actor</th>
                <th>Action</th>
                <th>Entity</th>
                <th>Result</th>
                <th>IP Address</th>
                <th>Metadata</th>
            </tr>
            </thead>
            <tbody>
            <?php if (empty($logs)): ?>
                <tr><td colspan="8" class="text-center text-muted py-4">No audit records found.</td></tr>
            <?php else: ?>
                <?php foreach ($logs as $l): ?>
                    <?php
                    $resClass = match ($l['result']) {
                        'success' => 'bg-success',
                        'denied' => 'bg-danger',
                        default => 'bg-warning text-dark',
                    };
                    ?>
                    <tr>
                        <td><?= (int) $l['id'] ?></td>
                        <td><?= Html::e($l['created_at']) ?></td>
                        <td><?= Html::e($l['actor_email'] ?? 'Anonymous / System') ?></td>
                        <td><code><?= Html::e($l['action']) ?></code></td>
                        <td><?= Html::e($l['entity_type']) ?> <?= $l['entity_id'] !== null ? '#' . Html::e($l['entity_id']) : '' ?></td>
                        <td><span class="badge <?= $resClass ?>"><?= Html::e(Html::label((string) $l['result'])) ?></span></td>
                        <td><?= Html::e($l['ip_address'] ?? '') ?></td>
                        <td class="text-muted"><?= Html::e($l['metadata_json'] ?? '') ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if (($totalPages ?? 1) > 1): ?>
    <nav class="mt-3" aria-label="Audit Log Pagination">
        <ul class="pagination pagination-sm">
            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <?php $qs = http_build_query(array_merge($filters, ['page' => $i])); ?>
                <li class="page-item <?= $i === ($page ?? 1) ? 'active' : '' ?>">
                    <a class="page-link" href="/admin/audit-logs?<?= Html::e($qs) ?>"><?= $i ?></a>
                </li>
            <?php endfor; ?>
        </ul>
    </nav>
<?php endif; ?>
