<?php

use App\Helpers\Html;
use App\Helpers\I18n;
use App\Helpers\Icon;

$filters = $filters ?? [];
$qs = http_build_query($filters);
$analytics = $analytics ?? [];
$summary = $analytics['summary'] ?? [];
$charts = $analytics['charts'] ?? [];

$encodeChart = static function (array $config): string {
    return Html::e(json_encode($config, JSON_THROW_ON_ERROR | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT));
};

$totalTickets = (int) ($summary['total_tickets'] ?? count($rows ?? []));
$activeCount = (int) ($summary['active_count'] ?? 0);
$resolvedCount = (int) ($summary['resolved_count'] ?? 0);
$overdueCount = (int) ($summary['overdue_count'] ?? 0);
$withinSlaCount = (int) ($summary['within_sla_count'] ?? 0);
$resolutionRate = (float) ($summary['resolution_rate'] ?? 0.0);
$slaComplianceRate = (float) ($summary['sla_compliance_rate'] ?? 0.0);
$avgResolutionHours = $summary['avg_resolution_hours'] ?? null;

$trendLabels = array_map(static fn (array $r): string => (string) $r['label'], $charts['trend'] ?? []);
$trendTotal = array_map(static fn (array $r): int => (int) $r['total'], $charts['trend'] ?? []);
$trendResolved = array_map(static fn (array $r): int => (int) $r['resolved_total'], $charts['trend'] ?? []);
$trendOverdue = array_map(static fn (array $r): int => (int) $r['overdue_total'], $charts['trend'] ?? []);

$statusLabels = array_map(static fn (array $r): string => Html::label((string) $r['label']), $charts['byStatus'] ?? []);
$statusData = array_map(static fn (array $r): int => (int) $r['total'], $charts['byStatus'] ?? []);
$statusColors = array_map(static function (array $r): string {
    return match ((string) $r['label']) {
        'open' => '#2563eb',
        'assigned' => '#06b6d4',
        'in_progress' => '#f59e0b',
        'pending' => '#64748b',
        'resolved' => '#16a34a',
        'closed' => '#1e293b',
        'reopened' => '#dc2626',
        default => '#94a3b8',
    };
}, $charts['byStatus'] ?? []);

$prioLabels = array_map(static fn (array $r): string => Html::label((string) $r['label']), $charts['byPriority'] ?? []);
$prioData = array_map(static fn (array $r): int => (int) $r['total'], $charts['byPriority'] ?? []);
$prioColors = array_map(static function (array $r): string {
    return match ((string) $r['label']) {
        'critical' => '#dc2626',
        'high' => '#f59e0b',
        'medium' => '#0ea5e9',
        'low' => '#64748b',
        default => '#94a3b8',
    };
}, $charts['byPriority'] ?? []);

$catLabels = array_map(static fn (array $r): string => (string) $r['label'], $charts['byCategory'] ?? []);
$catData = array_map(static fn (array $r): int => (int) $r['total'], $charts['byCategory'] ?? []);

$deptLabels = array_map(static fn (array $r): string => (string) $r['label'], $charts['byDepartment'] ?? []);
$deptData = array_map(static fn (array $r): int => (int) $r['total'], $charts['byDepartment'] ?? []);

$assigneeLabels = array_map(
    static fn (array $r): string => $r['label'] === 'Unassigned' ? I18n::t('Unassigned') : (string) $r['label'],
    $charts['byAssignee'] ?? []
);
$assigneeData = array_map(static fn (array $r): int => (int) $r['total'], $charts['byAssignee'] ?? []);

$hasActiveFilters = count(array_filter($filters, static fn ($v): bool => (string) $v !== '')) > 0;
?>
<div class="hd-card p-3 p-lg-4 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div class="d-flex align-items-center gap-2">
            <span class="hd-icon-pill bg-primary-subtle text-primary"><?= Icon::svg('funnel') ?></span>
            <div>
                <h2 class="h6 fw-bold mb-0"><?= Html::e(I18n::t('Report Filters & Export')) ?></h2>
                <div class="small text-muted"><?= Html::e(I18n::t('Slice SLA metrics, visual breakdowns, and ticket exports by any criteria')) ?></div>
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <?php if ($hasActiveFilters): ?>
                <a href="/reports" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1">
                    <?= Icon::svg('refresh') ?><span><?= Html::e(I18n::t('Reset Filters')) ?></span>
                </a>
            <?php endif; ?>
            <a href="/reports/export?format=csv&<?= Html::e($qs) ?>" class="btn btn-sm btn-outline-success d-inline-flex align-items-center gap-1">
                <?= Icon::svg('csv') ?><span><?= Html::e(I18n::t('Export CSV')) ?></span>
            </a>
            <a href="/reports/export?format=pdf&<?= Html::e($qs) ?>" class="btn btn-sm btn-outline-danger d-inline-flex align-items-center gap-1">
                <?= Icon::svg('pdf') ?><span><?= Html::e(I18n::t('Export PDF')) ?></span>
            </a>
        </div>
    </div>

    <form method="GET" action="/reports" class="row g-2 align-items-end">
        <div class="col-md-2">
            <label class="form-label small mb-1"><?= Html::e(I18n::t('From Date')) ?></label>
            <input type="date" class="form-control form-control-sm" name="date_from" value="<?= Html::e($filters['date_from'] ?? '') ?>">
        </div>
        <div class="col-md-2">
            <label class="form-label small mb-1"><?= Html::e(I18n::t('To Date')) ?></label>
            <input type="date" class="form-control form-control-sm" name="date_to" value="<?= Html::e($filters['date_to'] ?? '') ?>">
        </div>
        <div class="col-md-2">
            <label class="form-label small mb-1"><?= Html::e(I18n::t('Department')) ?></label>
            <select class="form-select form-select-sm" name="department_id">
                <option value=""><?= Html::e(I18n::t('All Departments')) ?></option>
                <?php foreach ($departments ?? [] as $d): ?>
                    <option value="<?= (int) $d['id'] ?>" <?= (string) ($filters['department_id'] ?? '') === (string) $d['id'] ? 'selected' : '' ?>><?= Html::e($d['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small mb-1"><?= Html::e(I18n::t('Category')) ?></label>
            <select class="form-select form-select-sm" name="category_id">
                <option value=""><?= Html::e(I18n::t('All Categories')) ?></option>
                <?php foreach ($categories ?? [] as $c): ?>
                    <option value="<?= (int) $c['id'] ?>" <?= (string) ($filters['category_id'] ?? '') === (string) $c['id'] ? 'selected' : '' ?>><?= Html::e($c['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small mb-1"><?= Html::e(I18n::t('Priority')) ?></label>
            <select class="form-select form-select-sm" name="priority">
                <option value=""><?= Html::e(I18n::t('All Priorities')) ?></option>
                <?php foreach (['low', 'medium', 'high', 'critical'] as $pr): ?>
                    <option value="<?= Html::e($pr) ?>" <?= ($filters['priority'] ?? '') === $pr ? 'selected' : '' ?>><?= Html::e(Html::label($pr)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small mb-1"><?= Html::e(I18n::t('Status')) ?></label>
            <select class="form-select form-select-sm" name="status">
                <option value=""><?= Html::e(I18n::t('All Statuses')) ?></option>
                <?php foreach (['open', 'assigned', 'in_progress', 'pending', 'resolved', 'closed', 'reopened'] as $st): ?>
                    <option value="<?= Html::e($st) ?>" <?= ($filters['status'] ?? '') === $st ? 'selected' : '' ?>><?= Html::e(Html::label($st)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small mb-1"><?= Html::e(I18n::t('Assigned IT Personnel')) ?></label>
            <select class="form-select form-select-sm" name="assigned_to">
                <option value=""><?= Html::e(I18n::t('All Personnel')) ?></option>
                <?php foreach ($supportStaff ?? [] as $st): ?>
                    <option value="<?= (int) $st['id'] ?>" <?= (string) ($filters['assigned_to'] ?? '') === (string) $st['id'] ? 'selected' : '' ?>><?= Html::e($st['full_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small mb-1"><?= Html::e(I18n::t('Equipment Type')) ?></label>
            <select class="form-select form-select-sm" name="equipment_type">
                <option value=""><?= Html::e(I18n::t('All Equipment')) ?></option>
                <?php foreach ($equipmentTypes ?? [] as $et): ?>
                    <option value="<?= Html::e($et) ?>" <?= ($filters['equipment_type'] ?? '') === $et ? 'selected' : '' ?>><?= Html::e(Html::label($et)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-6 d-flex justify-content-end align-items-end">
            <button type="submit" class="btn btn-sm btn-primary px-3 d-inline-flex align-items-center gap-1">
                <?= Icon::svg('report') ?><span><?= Html::e(I18n::t('Generate Visual Report')) ?></span>
            </button>
        </div>
    </form>
</div>

<!-- KPI Summary Strip -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-4 col-xl-2">
        <div class="hd-card hd-stat-card p-3 h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="small text-muted"><?= Html::e(I18n::t('Matching Tickets')) ?></div>
                    <div class="h4 fw-bold mb-0 mt-1"><?= $totalTickets ?></div>
                </div>
                <span class="hd-stat-icon bg-primary-subtle text-primary"><?= Icon::svg('ticket') ?></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="hd-card hd-stat-card stat-info p-3 h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="small text-muted"><?= Html::e(I18n::t('Active Open')) ?></div>
                    <div class="h4 fw-bold mb-0 mt-1"><?= $activeCount ?></div>
                </div>
                <span class="hd-stat-icon bg-info-subtle text-info"><?= Icon::svg('hourglass') ?></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="hd-card hd-stat-card stat-success p-3 h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="small text-muted"><?= Html::e(I18n::t('Resolved / Closed')) ?></div>
                    <div class="h4 fw-bold mb-0 mt-1"><?= $resolvedCount ?></div>
                    <div class="small text-success fw-medium"><?= number_format($resolutionRate, 1) ?>% <?= Html::e(I18n::t('rate')) ?></div>
                </div>
                <span class="hd-stat-icon bg-success-subtle text-success"><?= Icon::svg('check-circle') ?></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="hd-card hd-stat-card <?= $slaComplianceRate >= 85 ? 'stat-success' : 'stat-warning' ?> p-3 h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="small text-muted"><?= Html::e(I18n::t('SLA Compliance')) ?></div>
                    <div class="h4 fw-bold mb-0 mt-1"><?= number_format($slaComplianceRate, 1) ?>%</div>
                    <div class="small text-muted"><?= $withinSlaCount ?> <?= Html::e(I18n::t('within SLA')) ?></div>
                </div>
                <span class="hd-stat-icon bg-success-subtle text-success"><?= Icon::svg('shield-check') ?></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="hd-card hd-stat-card stat-danger p-3 h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="small text-muted"><?= Html::e(I18n::t('Overdue SLA')) ?></div>
                    <div class="h4 fw-bold text-danger mb-0 mt-1"><?= $overdueCount ?></div>
                </div>
                <span class="hd-stat-icon bg-danger-subtle text-danger"><?= Icon::svg('alarm') ?></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="hd-card hd-stat-card p-3 h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="small text-muted"><?= Html::e(I18n::t('Avg Resolution')) ?></div>
                    <div class="h4 fw-bold mb-0 mt-1">
                        <?= $avgResolutionHours !== null ? Html::e(number_format((float) $avgResolutionHours, 1) . 'h') : '—' ?>
                    </div>
                </div>
                <span class="hd-stat-icon bg-secondary-subtle text-secondary"><?= Icon::svg('clock-history') ?></span>
            </div>
        </div>
    </div>
</div>

<!-- Visual Analytics Charts -->
<?php if ($totalTickets === 0): ?>
    <div class="hd-card p-5 text-center mb-4">
        <div class="hd-empty-icon mx-auto mb-3"><?= Icon::svg('report') ?></div>
        <h3 class="h6 fw-bold mb-1"><?= Html::e(I18n::t('No Visualization Data Available')) ?></h3>
        <p class="small text-muted mb-3"><?= Html::e(I18n::t('No tickets matched the selected filters. Try widening the date range or resetting filters.')) ?></p>
        <?php if ($hasActiveFilters): ?>
            <a href="/reports" class="btn btn-sm btn-outline-primary d-inline-flex align-items-center gap-1"><?= Icon::svg('refresh') ?><span><?= Html::e(I18n::t('Clear All Filters')) ?></span></a>
        <?php endif; ?>
    </div>
<?php else: ?>
    <div class="row g-4 mb-4">
        <div class="col-lg-8">
            <div class="hd-card p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h3 class="h6 fw-bold mb-0 d-flex align-items-center gap-2"><?= Icon::svg('trend', 'text-primary') ?><span><?= Html::e(I18n::t('Ticket Volume & Resolution Trend')) ?></span></h3>
                    <span class="badge bg-light text-dark border"><?= count($trendLabels) ?> <?= Html::e(I18n::t('period(s)')) ?></span>
                </div>
                <div class="hd-chart-wrap">
                    <canvas data-chart-config="<?= $encodeChart([
                        'type' => 'line',
                        'data' => [
                            'labels' => $trendLabels,
                            'datasets' => [
                                [
                                    'label' => I18n::t('Created'),
                                    'data' => $trendTotal,
                                    'borderColor' => '#2563eb',
                                    'backgroundColor' => 'rgba(37, 99, 235, 0.12)',
                                    'tension' => 0.3,
                                    'fill' => true,
                                ],
                                [
                                    'label' => I18n::t('Resolved / Closed'),
                                    'data' => $trendResolved,
                                    'borderColor' => '#16a34a',
                                    'backgroundColor' => 'rgba(22, 163, 74, 0.08)',
                                    'tension' => 0.3,
                                    'fill' => false,
                                ],
                                [
                                    'label' => I18n::t('Overdue SLA'),
                                    'data' => $trendOverdue,
                                    'borderColor' => '#dc2626',
                                    'borderDash' => [5, 4],
                                    'tension' => 0.3,
                                    'fill' => false,
                                ],
                            ],
                        ],
                        'options' => [
                            'responsive' => true,
                            'maintainAspectRatio' => false,
                            'interaction' => ['mode' => 'index', 'intersect' => false],
                            'scales' => ['y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]]],
                        ],
                    ]) ?>"></canvas>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="hd-card p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h3 class="h6 fw-bold mb-0 d-flex align-items-center gap-2"><?= Icon::svg('shield-check', 'text-success') ?><span><?= Html::e(I18n::t('SLA Compliance')) ?></span></h3>
                    <span class="badge <?= $slaComplianceRate >= 85 ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning' ?> border">
                        <?= number_format($slaComplianceRate, 1) ?>% <?= Html::e(I18n::t('Within SLA')) ?>
                    </span>
                </div>
                <div class="hd-chart-wrap">
                    <canvas data-chart-config="<?= $encodeChart([
                        'type' => 'doughnut',
                        'data' => [
                            'labels' => [I18n::t('Within SLA'), I18n::t('Overdue SLA')],
                            'datasets' => [[
                                'data' => [$withinSlaCount, $overdueCount],
                                'backgroundColor' => ['#16a34a', '#dc2626'],
                                'borderWidth' => 2,
                                'borderColor' => '#ffffff',
                            ]],
                        ],
                        'options' => [
                            'responsive' => true,
                            'maintainAspectRatio' => false,
                            'cutout' => '64%',
                            'plugins' => ['legend' => ['position' => 'bottom']],
                        ],
                    ]) ?>"></canvas>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="hd-card p-4 h-100">
                <h3 class="h6 fw-bold mb-3 d-flex align-items-center gap-2"><?= Icon::svg('pie-chart', 'text-info') ?><span><?= Html::e(I18n::t('Tickets by Status')) ?></span></h3>
                <div class="hd-chart-wrap">
                    <canvas data-chart-config="<?= $encodeChart([
                        'type' => 'doughnut',
                        'data' => [
                            'labels' => $statusLabels,
                            'datasets' => [[
                                'data' => $statusData,
                                'backgroundColor' => $statusColors,
                                'borderWidth' => 2,
                                'borderColor' => '#ffffff',
                            ]],
                        ],
                        'options' => [
                            'responsive' => true,
                            'maintainAspectRatio' => false,
                            'cutout' => '58%',
                            'plugins' => ['legend' => ['position' => 'bottom']],
                        ],
                    ]) ?>"></canvas>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="hd-card p-4 h-100">
                <h3 class="h6 fw-bold mb-3 d-flex align-items-center gap-2"><?= Icon::svg('alert-triangle', 'text-warning') ?><span><?= Html::e(I18n::t('Tickets by Priority')) ?></span></h3>
                <div class="hd-chart-wrap">
                    <canvas data-chart-config="<?= $encodeChart([
                        'type' => 'bar',
                        'data' => [
                            'labels' => $prioLabels,
                            'datasets' => [[
                                'label' => I18n::t('Tickets'),
                                'data' => $prioData,
                                'backgroundColor' => $prioColors,
                                'borderRadius' => 6,
                            ]],
                        ],
                        'options' => [
                            'responsive' => true,
                            'maintainAspectRatio' => false,
                            'plugins' => ['legend' => ['display' => false]],
                            'scales' => ['y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]]],
                        ],
                    ]) ?>"></canvas>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="hd-card p-4 h-100">
                <h3 class="h6 fw-bold mb-3 d-flex align-items-center gap-2"><?= Icon::svg('building', 'text-primary') ?><span><?= Html::e(I18n::t('Tickets by Department')) ?></span></h3>
                <div class="hd-chart-wrap">
                    <canvas data-chart-config="<?= $encodeChart([
                        'type' => 'bar',
                        'data' => [
                            'labels' => $deptLabels,
                            'datasets' => [[
                                'label' => I18n::t('Tickets'),
                                'data' => $deptData,
                                'backgroundColor' => '#6366f1',
                                'borderRadius' => 6,
                            ]],
                        ],
                        'options' => [
                            'responsive' => true,
                            'maintainAspectRatio' => false,
                            'indexAxis' => 'y',
                            'plugins' => ['legend' => ['display' => false]],
                            'scales' => ['x' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]]],
                        ],
                    ]) ?>"></canvas>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="hd-card p-4 h-100">
                <h3 class="h6 fw-bold mb-3 d-flex align-items-center gap-2"><?= Icon::svg('diagram', 'text-primary') ?><span><?= Html::e(I18n::t('Tickets by Category')) ?></span></h3>
                <div class="hd-chart-wrap">
                    <canvas data-chart-config="<?= $encodeChart([
                        'type' => 'bar',
                        'data' => [
                            'labels' => $catLabels,
                            'datasets' => [[
                                'label' => I18n::t('Tickets'),
                                'data' => $catData,
                                'backgroundColor' => '#2563eb',
                                'borderRadius' => 6,
                            ]],
                        ],
                        'options' => [
                            'responsive' => true,
                            'maintainAspectRatio' => false,
                            'indexAxis' => 'y',
                            'plugins' => ['legend' => ['display' => false]],
                            'scales' => ['x' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]]],
                        ],
                    ]) ?>"></canvas>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="hd-card p-4 h-100">
                <h3 class="h6 fw-bold mb-3 d-flex align-items-center gap-2"><?= Icon::svg('users', 'text-info') ?><span><?= Html::e(I18n::t('IT Personnel Distribution')) ?></span></h3>
                <div class="hd-chart-wrap">
                    <canvas data-chart-config="<?= $encodeChart([
                        'type' => 'bar',
                        'data' => [
                            'labels' => $assigneeLabels,
                            'datasets' => [[
                                'label' => I18n::t('Tickets'),
                                'data' => $assigneeData,
                                'backgroundColor' => '#0ea5e9',
                                'borderRadius' => 6,
                            ]],
                        ],
                        'options' => [
                            'responsive' => true,
                            'maintainAspectRatio' => false,
                            'plugins' => ['legend' => ['display' => false]],
                            'scales' => ['y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]]],
                        ],
                    ]) ?>"></canvas>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<div class="hd-card overflow-hidden">
    <div class="px-3 py-2 border-bottom bg-light d-flex justify-content-between align-items-center small">
        <span class="fw-semibold d-inline-flex align-items-center gap-1">
            <?= Icon::svg('table', 'text-primary') ?>
            <span><?= Html::e(I18n::t('Showing :count matching ticket record(s)', ['count' => count($rows ?? [])])) ?></span>
            <?php if ($totalTickets > count($rows ?? [])): ?>
                <span class="text-muted fw-normal">(<?= Html::e(I18n::t('of :total total; charts reflect all :total records', ['total' => $totalTickets])) ?>)</span>
            <?php endif; ?>
        </span>
    </div>
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0 small">
            <thead class="table-light">
            <tr>
                <th><?= Html::e(I18n::t('Ticket #')) ?></th>
                <th><?= Html::e(I18n::t('Subject')) ?></th>
                <th><?= Html::e(I18n::t('Department')) ?></th>
                <th><?= Html::e(I18n::t('Category')) ?></th>
                <th><?= Html::e(I18n::t('Priority')) ?></th>
                <th><?= Html::e(I18n::t('Status')) ?></th>
                <th><?= Html::e(I18n::t('Assigned IT')) ?></th>
                <th><?= Html::e(I18n::t('SLA')) ?></th>
                <th><?= Html::e(I18n::t('Created (UTC)')) ?></th>
            </tr>
            </thead>
            <tbody>
            <?php if (empty($rows)): ?>
                <tr><td colspan="9" class="text-center text-muted py-4"><?= Html::e(I18n::t('No records match the selected filters.')) ?></td></tr>
            <?php else: ?>
                <?php foreach ($rows as $r): ?>
                    <tr>
                        <td>
                            <?php if (!empty($r['id'])): ?>
                                <a href="/tickets/<?= (int) $r['id'] ?>" class="fw-semibold text-decoration-none"><?= Html::e($r['ticket_number']) ?></a>
                            <?php else: ?>
                                <a href="/tickets?search=<?= Html::e(urlencode((string) $r['ticket_number'])) ?>" class="fw-semibold text-decoration-none"><?= Html::e($r['ticket_number']) ?></a>
                            <?php endif; ?>
                        </td>
                        <td><?= Html::e($r['subject']) ?></td>
                        <td><?= Html::e($r['department_name']) ?></td>
                        <td><?= Html::e($r['category_name']) ?></td>
                        <td><span class="badge <?= Html::priorityBadge((string) $r['priority']) ?>"><?= Html::e(Html::label((string) $r['priority'])) ?></span></td>
                        <td><span class="badge <?= Html::statusBadge((string) $r['status']) ?>"><?= Html::e(Html::label((string) $r['status'])) ?></span></td>
                        <td><?= Html::e($r['assigned_to_name'] === 'Unassigned' ? I18n::t('Unassigned') : $r['assigned_to_name']) ?></td>
                        <td>
                            <?php if ((int) $r['is_overdue'] === 1): ?>
                                <span class="badge bg-danger"><?= Icon::svg('alarm') ?><span><?= Html::e(I18n::t('Overdue')) ?></span></span>
                            <?php else: ?>
                                <span class="badge bg-success"><?= Icon::svg('check-circle') ?><span><?= Html::e(I18n::t('Within SLA')) ?></span></span>
                            <?php endif; ?>
                        </td>
                        <td><?= Html::e($r['created_at']) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
