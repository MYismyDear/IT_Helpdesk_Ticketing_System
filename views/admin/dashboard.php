<?php

use App\Helpers\Html;
use App\Helpers\I18n;
use App\Helpers\Icon;

$c = $counts ?? [];
$charts = $charts ?? [];

$encodeChart = static function (array $config): string {
    return Html::e(json_encode($config, JSON_THROW_ON_ERROR | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT));
};

$catLabels = array_map(static fn (array $r): string => (string) $r['label'], $charts['byCategory'] ?? []);
$catData = array_map(static fn (array $r): int => (int) $r['total'], $charts['byCategory'] ?? []);

$prioLabels = array_map(static fn (array $r): string => Html::label((string) $r['label']), $charts['byPriority'] ?? []);
$prioData = array_map(static fn (array $r): int => (int) $r['total'], $charts['byPriority'] ?? []);

$statusLabels = array_map(static fn (array $r): string => Html::label((string) $r['label']), $charts['byStatus'] ?? []);
$statusData = array_map(static fn (array $r): int => (int) $r['total'], $charts['byStatus'] ?? []);

$trendLabels = array_map(static fn (array $r): string => (string) $r['label'], $charts['monthlyTrend'] ?? []);
$trendData = array_map(static fn (array $r): int => (int) $r['total'], $charts['monthlyTrend'] ?? []);

$eqLabels = array_map(static fn (array $r): string => Html::label((string) $r['label']), $charts['equipmentCondition'] ?? []);
$eqData = array_map(static fn (array $r): int => (int) $r['total'], $charts['equipmentCondition'] ?? []);

$wlLabels = array_map(static fn (array $r): string => (string) $r['label'], $charts['workload'] ?? []);
$wlData = array_map(static fn (array $r): int => (int) $r['total'], $charts['workload'] ?? []);

$slaWithin = (int) ($charts['slaPerf']['within_sla'] ?? 0);
$slaBreached = (int) ($charts['slaPerf']['breached_sla'] ?? 0);
?>
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3 col-xl-2">
        <div class="hd-card hd-stat-card p-3 h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="small text-muted"><?= Html::e(I18n::t('Employees')) ?></div>
                    <div class="h4 fw-bold mb-0 mt-1"><?= (int) ($c['total_employees'] ?? 0) ?></div>
                </div>
                <span class="hd-stat-icon bg-primary-subtle text-primary"><?= Icon::svg('users') ?></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3 col-xl-2">
        <div class="hd-card hd-stat-card stat-info p-3 h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="small text-muted"><?= Html::e(I18n::t('IT Personnel')) ?></div>
                    <div class="h4 fw-bold mb-0 mt-1"><?= (int) ($c['total_it_staff'] ?? 0) ?></div>
                </div>
                <span class="hd-stat-icon bg-info-subtle text-info"><?= Icon::svg('headset') ?></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3 col-xl-2">
        <div class="hd-card hd-stat-card p-3 h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="small text-muted"><?= Html::e(I18n::t('Departments')) ?></div>
                    <div class="h4 fw-bold mb-0 mt-1"><?= (int) ($c['total_departments'] ?? 0) ?></div>
                </div>
                <span class="hd-stat-icon bg-primary-subtle text-primary"><?= Icon::svg('building') ?></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3 col-xl-2">
        <div class="hd-card hd-stat-card stat-success p-3 h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="small text-muted"><?= Html::e(I18n::t('Equipment')) ?></div>
                    <div class="h4 fw-bold mb-0 mt-1"><?= (int) ($c['total_equipment'] ?? 0) ?></div>
                </div>
                <span class="hd-stat-icon bg-success-subtle text-success"><?= Icon::svg('equipment') ?></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3 col-xl-2">
        <div class="hd-card hd-stat-card stat-danger p-3 h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="small text-muted"><?= Html::e(I18n::t('Critical Active')) ?></div>
                    <div class="h4 fw-bold text-danger mb-0 mt-1"><?= (int) ($c['critical_count'] ?? 0) ?></div>
                </div>
                <span class="hd-stat-icon bg-danger-subtle text-danger"><?= Icon::svg('alert-triangle') ?></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3 col-xl-2">
        <div class="hd-card hd-stat-card stat-danger p-3 h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="small text-muted"><?= Html::e(I18n::t('Overdue SLA')) ?></div>
                    <div class="h4 fw-bold text-danger mb-0 mt-1"><?= (int) ($c['overdue_count'] ?? 0) ?></div>
                </div>
                <span class="hd-stat-icon bg-danger-subtle text-danger"><?= Icon::svg('alarm') ?></span>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-4 col-md-2"><div class="hd-card p-3 text-center"><div class="small text-muted d-inline-flex align-items-center gap-1"><?= Icon::svg('ticket', 'text-primary') ?><span><?= Html::e(I18n::t('Total Tickets')) ?></span></div><div class="h5 fw-bold mb-0 mt-1"><?= (int) ($c['total_tickets'] ?? 0) ?></div></div></div>
    <div class="col-4 col-md-2"><div class="hd-card p-3 text-center"><div class="small text-muted d-inline-flex align-items-center gap-1"><?= Icon::svg('folder-open', 'text-primary') ?><span><?= Html::e(I18n::t('Open')) ?></span></div><div class="h5 fw-bold mb-0 mt-1"><?= (int) ($c['open_count'] ?? 0) ?></div></div></div>
    <div class="col-4 col-md-2"><div class="hd-card p-3 text-center"><div class="small text-muted d-inline-flex align-items-center gap-1"><?= Icon::svg('user-check', 'text-info') ?><span><?= Html::e(I18n::t('Assigned')) ?></span></div><div class="h5 fw-bold mb-0 mt-1"><?= (int) ($c['assigned_count'] ?? 0) ?></div></div></div>
    <div class="col-4 col-md-2"><div class="hd-card p-3 text-center"><div class="small text-muted d-inline-flex align-items-center gap-1"><?= Icon::svg('hourglass', 'text-warning') ?><span><?= Html::e(I18n::t('In Progress')) ?></span></div><div class="h5 fw-bold mb-0 mt-1"><?= (int) ($c['in_progress_count'] ?? 0) ?></div></div></div>
    <div class="col-4 col-md-2"><div class="hd-card p-3 text-center"><div class="small text-muted d-inline-flex align-items-center gap-1"><?= Icon::svg('clock', 'text-secondary') ?><span><?= Html::e(I18n::t('Pending')) ?></span></div><div class="h5 fw-bold mb-0 mt-1"><?= (int) ($c['pending_count'] ?? 0) ?></div></div></div>
    <div class="col-4 col-md-2"><div class="hd-card p-3 text-center"><div class="small text-muted d-inline-flex align-items-center gap-1"><?= Icon::svg('check-circle', 'text-success') ?><span><?= Html::e(I18n::t('Resolved / Closed')) ?></span></div><div class="h5 fw-bold mb-0 mt-1"><?= (int) ($c['resolved_count'] ?? 0) ?> / <?= (int) ($c['closed_count'] ?? 0) ?></div></div></div>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="hd-card p-4">
            <h2 class="h6 fw-bold mb-3 d-flex align-items-center gap-2"><?= Icon::svg('diagram', 'text-primary') ?><span><?= Html::e(I18n::t('Tickets by Category')) ?></span></h2>
            <div class="hd-chart-wrap">
                <canvas data-chart-config="<?= $encodeChart([
                    'type' => 'bar',
                    'data' => ['labels' => $catLabels, 'datasets' => [['label' => I18n::t('Tickets'), 'data' => $catData, 'backgroundColor' => '#2563eb', 'borderRadius' => 6]]],
                    'options' => ['responsive' => true, 'maintainAspectRatio' => false, 'indexAxis' => 'y'],
                ]) ?>"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-3">
        <div class="hd-card p-4">
            <h2 class="h6 fw-bold mb-3 d-flex align-items-center gap-2"><?= Icon::svg('alert-triangle', 'text-warning') ?><span><?= Html::e(I18n::t('Tickets by Priority')) ?></span></h2>
            <div class="hd-chart-wrap">
                <canvas data-chart-config="<?= $encodeChart([
                    'type' => 'doughnut',
                    'data' => ['labels' => $prioLabels, 'datasets' => [['data' => $prioData, 'backgroundColor' => ['#dc2626', '#f59e0b', '#0ea5e9', '#64748b']]]],
                    'options' => ['responsive' => true, 'maintainAspectRatio' => false],
                ]) ?>"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-3">
        <div class="hd-card p-4">
            <h2 class="h6 fw-bold mb-3 d-flex align-items-center gap-2"><?= Icon::svg('pie-chart', 'text-info') ?><span><?= Html::e(I18n::t('Tickets by Status')) ?></span></h2>
            <div class="hd-chart-wrap">
                <canvas data-chart-config="<?= $encodeChart([
                    'type' => 'pie',
                    'data' => ['labels' => $statusLabels, 'datasets' => [['data' => $statusData, 'backgroundColor' => ['#2563eb', '#06b6d4', '#f59e0b', '#64748b', '#16a34a', '#1e293b', '#dc2626']]]],
                    'options' => ['responsive' => true, 'maintainAspectRatio' => false],
                ]) ?>"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="hd-card p-4">
            <h2 class="h6 fw-bold mb-3 d-flex align-items-center gap-2"><?= Icon::svg('trend', 'text-primary') ?><span><?= Html::e(I18n::t('Monthly Ticket Trends')) ?></span></h2>
            <div class="hd-chart-wrap">
                <canvas data-chart-config="<?= $encodeChart([
                    'type' => 'line',
                    'data' => ['labels' => $trendLabels, 'datasets' => [['label' => I18n::t('Tickets Created'), 'data' => $trendData, 'borderColor' => '#2563eb', 'backgroundColor' => 'rgba(37, 99, 235, 0.1)', 'tension' => 0.3, 'fill' => true]]],
                    'options' => ['responsive' => true, 'maintainAspectRatio' => false],
                ]) ?>"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-3">
        <div class="hd-card p-4">
            <h2 class="h6 fw-bold mb-3 d-flex align-items-center gap-2"><?= Icon::svg('equipment', 'text-info') ?><span><?= Html::e(I18n::t('Equipment Condition')) ?></span></h2>
            <div class="hd-chart-wrap">
                <canvas data-chart-config="<?= $encodeChart([
                    'type' => 'doughnut',
                    'data' => ['labels' => $eqLabels, 'datasets' => [['data' => $eqData, 'backgroundColor' => ['#16a34a', '#f59e0b', '#dc2626', '#0ea5e9', '#475569']]]],
                    'options' => ['responsive' => true, 'maintainAspectRatio' => false],
                ]) ?>"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-3">
        <div class="hd-card p-4">
            <h2 class="h6 fw-bold mb-3 d-flex align-items-center gap-2"><?= Icon::svg('shield-check', 'text-success') ?><span><?= Html::e(I18n::t('SLA Performance')) ?></span></h2>
            <div class="hd-chart-wrap">
                <canvas data-chart-config="<?= $encodeChart([
                    'type' => 'pie',
                    'data' => ['labels' => [I18n::t('Within SLA'), I18n::t('Overdue')], 'datasets' => [['data' => [$slaWithin, $slaBreached], 'backgroundColor' => ['#16a34a', '#dc2626']]]],
                    'options' => ['responsive' => true, 'maintainAspectRatio' => false],
                ]) ?>"></canvas>
            </div>
        </div>
    </div>
    <div class="col-12">
        <div class="hd-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h6 fw-bold mb-0 d-flex align-items-center gap-2"><?= Icon::svg('users', 'text-primary') ?><span><?= Html::e(I18n::t('IT Personnel Active Workload')) ?></span></h2>
                <a href="/reports" class="btn btn-sm btn-outline-primary d-inline-flex align-items-center gap-1"><?= Icon::svg('report') ?><span><?= Html::e(I18n::t('Open Visual Reports')) ?></span></a>
            </div>
            <div class="hd-chart-wrap">
                <canvas data-chart-config="<?= $encodeChart([
                    'type' => 'bar',
                    'data' => ['labels' => $wlLabels, 'datasets' => [['label' => I18n::t('Active Assigned Tickets'), 'data' => $wlData, 'backgroundColor' => '#0ea5e9', 'borderRadius' => 6]]],
                    'options' => ['responsive' => true, 'maintainAspectRatio' => false],
                ]) ?>"></canvas>
            </div>
        </div>
    </div>
</div>
