<?php

use App\Helpers\Auth;
use App\Helpers\Config;
use App\Helpers\Html;
use App\Helpers\I18n;
use App\Helpers\Icon;
use App\Helpers\Request;
use App\Helpers\Session;
use App\Repositories\NotificationRepository;

$appName = I18n::t((string) Config::get('app.name', 'Enterprise IT Helpdesk'));
$currentUser = Auth::user();
$requestObj = new Request();
$currentPath = $requestObj->path();
$currentFullUri = (string) ($_SERVER['REQUEST_URI'] ?? $currentPath);
if ($currentFullUri === '' || $currentFullUri[0] !== '/') {
    $currentFullUri = $currentPath;
}
$flashes = $flashes ?? Session::consumeFlashes();
$nonce = (string) ($cspNonce ?? '');
$unreadCount = Auth::check() ? (new NotificationRepository())->countUnreadForUser(Auth::id()) : 0;

$navActive = static fn (string $prefix): string => str_starts_with($currentPath, $prefix) ? 'active' : '';
$userFullName = trim((string) ($currentUser['full_name'] ?? ''));
$initials = '';
if ($userFullName !== '') {
    $parts = preg_split('/\s+/', $userFullName) ?: [];
    foreach (array_slice($parts, 0, 2) as $part) {
        $initials .= strtoupper(substr($part, 0, 1));
    }
}
$localizedTitle = I18n::t((string) ($pageTitle ?? 'Dashboard'));
?>
<!DOCTYPE html>
<html lang="<?= Html::e(I18n::htmlLang()) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= Html::e($localizedTitle) ?> — <?= Html::e($appName) ?></title>
    <link rel="stylesheet" href="/assets/vendor/bootstrap/css/bootstrap.min.css">
    <link rel="stylesheet" href="/assets/css/app.css?v=2">
</head>
<body class="hd-app-body">
<div class="d-flex min-vh-100">
    <div id="hdSidebarBackdrop" class="hd-sidebar-backdrop d-lg-none"></div>
    <!-- Sidebar -->
    <aside id="hdSidebar" class="hd-sidebar d-flex flex-column">
        <div class="hd-brand d-flex align-items-center gap-3 text-white">
            <span class="hd-brand-icon"><?= Icon::svg('headset') ?></span>
            <div>
                <div class="small lh-1 text-info fw-semibold"><?= Html::e(I18n::t('ENTERPRISE')) ?></div>
                <div class="lh-sm mt-1"><?= Html::e(I18n::t('IT Helpdesk')) ?></div>
            </div>
        </div>

        <nav class="nav flex-column p-3 flex-grow-1" aria-label="Main Navigation">
            <a class="nav-link <?= $currentPath === '/dashboard' ? 'active' : '' ?>" href="/dashboard">
                <?= Icon::svg('dashboard') ?><span><?= Html::e(I18n::t('Dashboard')) ?></span>
            </a>

            <div class="hd-sidebar-section"><?= Html::e(I18n::t('Support')) ?></div>
            <a class="nav-link <?= ($currentPath === '/tickets' || str_starts_with($currentPath, '/tickets/')) && $currentPath !== '/tickets/create' ? 'active' : '' ?>" href="/tickets">
                <?= Icon::svg('ticket') ?>
                <span><?= Html::e(I18n::t(Auth::isEmployee() ? 'My Tickets' : 'Tickets')) ?></span>
            </a>
            <a class="nav-link <?= $currentPath === '/tickets/create' ? 'active' : '' ?>" href="/tickets/create">
                <?= Icon::svg('plus-circle') ?><span><?= Html::e(I18n::t('Create Ticket')) ?></span>
            </a>
            <a class="nav-link <?= $navActive('/equipment') ?>" href="/equipment">
                <?= Icon::svg('equipment') ?><span><?= Html::e(I18n::t('Equipment')) ?></span>
            </a>
            <a class="nav-link <?= $navActive('/notifications') ?>" href="/notifications">
                <?= Icon::svg('bell') ?>
                <span class="flex-grow-1"><?= Html::e(I18n::t('Notifications')) ?></span>
                <?php if ($unreadCount > 0): ?>
                    <span class="badge rounded-pill bg-danger"><?= $unreadCount ?></span>
                <?php endif; ?>
            </a>

            <?php if (Auth::can('reports.view')): ?>
                <div class="hd-sidebar-section"><?= Html::e(I18n::t('Analytics')) ?></div>
                <a class="nav-link <?= $navActive('/reports') ?>" href="/reports">
                    <?= Icon::svg('report') ?><span><?= Html::e(I18n::t('Reports')) ?></span>
                </a>
            <?php endif; ?>

            <?php if (Auth::isAdmin()): ?>
                <div class="hd-sidebar-section"><?= Html::e(I18n::t('Administration')) ?></div>
                <a class="nav-link <?= $navActive('/admin/users') ?>" href="/admin/users">
                    <?= Icon::svg('users') ?><span><?= Html::e(I18n::t('User Management')) ?></span>
                </a>
                <a class="nav-link <?= $navActive('/admin/departments') ?>" href="/admin/departments">
                    <?= Icon::svg('building') ?><span><?= Html::e(I18n::t('Departments')) ?></span>
                </a>
                <a class="nav-link <?= $navActive('/admin/roles') ?>" href="/admin/roles">
                    <?= Icon::svg('shield-check') ?><span><?= Html::e(I18n::t('Roles & Permissions')) ?></span>
                </a>
                <a class="nav-link <?= $navActive('/admin/settings') ?>" href="/admin/settings">
                    <?= Icon::svg('sliders') ?><span><?= Html::e(I18n::t('Settings & SLA')) ?></span>
                </a>
                <a class="nav-link <?= $navActive('/admin/audit-logs') ?>" href="/admin/audit-logs">
                    <?= Icon::svg('journal') ?><span><?= Html::e(I18n::t('Audit Logs')) ?></span>
                </a>
            <?php endif; ?>

            <div class="hd-sidebar-section"><?= Html::e(I18n::t('Account')) ?></div>
            <a class="nav-link <?= $navActive('/profile') ?>" href="/profile">
                <?= Icon::svg('user-circle') ?><span><?= Html::e(I18n::t('My Profile')) ?></span>
            </a>

            <div class="hd-account-lang px-2 py-2 my-1 rounded-3">
                <div class="d-flex align-items-center gap-2 hd-account-lang-label mb-2 px-1">
                    <?= Icon::svg('translate', 'text-info') ?>
                    <span><?= Html::e(I18n::t('Language')) ?></span>
                </div>
                <form method="POST" action="/account/language" class="hd-lang-toggle d-flex gap-1">
                    <?= Html::csrfField() ?>
                    <input type="hidden" name="redirect_to" value="<?= Html::e($currentFullUri) ?>">
                    <button type="submit" name="locale" value="en"
                            class="btn btn-sm flex-fill <?= !I18n::isZhHant() ? 'btn-primary fw-semibold' : 'btn-outline-light' ?>">
                        EN
                    </button>
                    <button type="submit" name="locale" value="zh-Hant"
                            class="btn btn-sm flex-fill <?= I18n::isZhHant() ? 'btn-primary fw-semibold' : 'btn-outline-light' ?>">
                        繁體中文
                    </button>
                </form>
            </div>

            <form method="POST" action="/logout" class="mt-2">
                <?= Html::csrfField() ?>
                <button type="submit" class="nav-link w-100 border-0 bg-transparent text-start text-danger fw-semibold">
                    <?= Icon::svg('logout') ?><span><?= Html::e(I18n::t('Logout')) ?></span>
                </button>
            </form>
        </nav>
    </aside>

    <!-- Main Content -->
    <div class="hd-main-wrapper">
        <header class="hd-topbar d-flex align-items-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-2">
                <button id="hdSidebarToggle" class="btn btn-outline-secondary btn-sm d-lg-none" type="button" aria-label="<?= Html::e(I18n::t('Toggle Menu')) ?>">
                    <?= Icon::svg('menu') ?>
                </button>
                <h1 class="h5 mb-0 fw-semibold"><?= Html::e($localizedTitle) ?></h1>
            </div>

            <div class="d-flex align-items-center gap-3">
                <a href="/notifications" class="btn btn-light btn-sm position-relative border" aria-label="<?= Html::e(I18n::t('Notifications')) ?>" title="<?= Html::e(I18n::t('Notifications')) ?>">
                    <?= Icon::svg('bell') ?>
                    <?php if ($unreadCount > 0): ?>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                            <?= $unreadCount ?>
                        </span>
                    <?php endif; ?>
                </a>
                <div class="d-flex align-items-center gap-2">
                    <span class="hd-user-avatar" aria-hidden="true">
                        <?= $initials !== '' ? Html::e($initials) : Icon::svg('person') ?>
                    </span>
                    <div class="text-start d-none d-sm-block lh-sm">
                        <div class="small fw-semibold"><?= Html::e($currentUser['full_name'] ?? '') ?></div>
                        <div class="text-muted small">
                            <?= Html::e($currentUser['role_name'] ?? '') ?> · <?= Html::e($currentUser['employee_id'] ?? '') ?>
                        </div>
                    </div>
                </div>
                <form method="POST" action="/logout" class="m-0">
                    <?= Html::csrfField() ?>
                    <button type="submit" class="btn btn-outline-danger btn-sm d-flex align-items-center gap-1" title="<?= Html::e(I18n::t('Logout')) ?>">
                        <?= Icon::svg('logout') ?>
                        <span class="d-none d-md-inline"><?= Html::e(I18n::t('Logout')) ?></span>
                    </button>
                </form>
            </div>
        </header>

        <main class="p-4 flex-grow-1">
            <?php foreach (['danger', 'warning', 'success', 'info'] as $type): ?>
                <?php if (!empty($flashes[$type])): ?>
                    <div class="alert alert-<?= Html::e($type) ?> alert-dismissible fade show shadow-sm" role="alert">
                        <?= Html::e($flashes[$type]) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>

            <?= $content ?? '' ?>
        </main>

        <footer class="px-4 py-3 border-top bg-white text-muted small d-flex justify-content-between align-items-center">
            <span class="d-inline-flex align-items-center gap-1"><?= Icon::svg('shield-check', 'text-primary') ?><span><?= Html::e($appName) ?></span></span>
            <span class="d-inline-flex align-items-center gap-1"><?= Icon::svg('clock') ?><span><?= Html::e(I18n::t('All timestamps in UTC')) ?></span></span>
        </footer>
    </div>
</div>

<script src="/assets/vendor/bootstrap/js/bootstrap.bundle.min.js" nonce="<?= Html::e($nonce) ?>"></script>
<script src="/assets/vendor/chartjs/chart.umd.min.js" nonce="<?= Html::e($nonce) ?>"></script>
<script src="/assets/js/app.js" nonce="<?= Html::e($nonce) ?>"></script>
</body>
</html>
