<?php

use App\Helpers\Config;
use App\Helpers\Html;
use App\Helpers\I18n;
use App\Helpers\Icon;
use App\Helpers\Session;

$appName = I18n::t((string) Config::get('app.name', 'Enterprise IT Helpdesk'));
$flashes = $flashes ?? Session::consumeFlashes();
$nonce = (string) ($cspNonce ?? '');
?>
<!DOCTYPE html>
<html lang="<?= Html::e(I18n::htmlLang()) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= Html::e(I18n::t((string) ($pageTitle ?? 'Authentication'))) ?> — <?= Html::e($appName) ?></title>
    <link rel="stylesheet" href="/assets/vendor/bootstrap/css/bootstrap.min.css">
    <link rel="stylesheet" href="/assets/css/app.css?v=2">
</head>
<body class="hd-auth-body d-flex align-items-center py-5">
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="text-center text-white mb-4">
                <div class="hd-auth-emblem mx-auto mb-3 text-info">
                    <?= Icon::svg('lock') ?>
                </div>
                <h1 class="h3 fw-bold mb-1"><?= Html::e($appName) ?></h1>
                <p class="text-white-50 small mb-0"><?= Html::e(I18n::t('Corporate IT Support & Asset Ticketing Portal')) ?></p>
            </div>

            <?php foreach (['danger', 'warning', 'success', 'info'] as $type): ?>
                <?php if (!empty($flashes[$type])): ?>
                    <div class="alert alert-<?= Html::e($type) ?> alert-dismissible fade show shadow-sm" role="alert">
                        <?= Html::e($flashes[$type]) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>

            <?= $content ?? '' ?>
        </div>
    </div>
</div>
<script src="/assets/vendor/bootstrap/js/bootstrap.bundle.min.js" nonce="<?= Html::e($nonce) ?>"></script>
<script src="/assets/js/app.js" nonce="<?= Html::e($nonce) ?>"></script>
</body>
</html>
