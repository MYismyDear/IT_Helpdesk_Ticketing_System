<?php

use App\Helpers\Html;
use App\Helpers\I18n;
use App\Helpers\Icon;
use App\Helpers\Session;

$oldEmail = (string) (Session::consumeFlashes()['old_email'] ?? '');
?>
<div class="card shadow-lg border-0 rounded-4">
    <div class="card-body p-4">
        <h2 class="h5 fw-bold mb-3 d-flex align-items-center gap-2"><?= Icon::svg('login', 'text-primary') ?><span><?= Html::e(I18n::t('Sign In to Your Account')) ?></span></h2>
        <form method="POST" action="/login" class="hd-loading-form">
            <?= Html::csrfField() ?>
            <div class="mb-3">
                <label for="email" class="form-label small fw-semibold d-inline-flex align-items-center gap-1"><?= Icon::svg('envelope', 'text-muted') ?><span><?= Html::e(I18n::t('Work Email Address')) ?></span></label>
                <input type="email" class="form-control" id="email" name="email" value="<?= Html::e($oldEmail) ?>" required autocomplete="email" autofocus>
            </div>
            <div class="mb-3">
                <label for="password" class="form-label small fw-semibold d-inline-flex align-items-center gap-1"><?= Icon::svg('key', 'text-muted') ?><span><?= Html::e(I18n::t('Password')) ?></span></label>
                <input type="password" class="form-control" id="password" name="password" required autocomplete="current-password">
            </div>
            <div class="d-flex justify-content-between align-items-center mb-3">
                <a href="/forgot-password" class="small text-decoration-none"><?= Html::e(I18n::t('Forgot password?')) ?></a>
                <a href="/register" class="small text-decoration-none"><?= Html::e(I18n::t('Register new employee account')) ?></a>
            </div>
            <button type="submit" class="btn btn-primary w-100 d-inline-flex align-items-center justify-content-center gap-1"><?= Icon::svg('login') ?><span><?= Html::e(I18n::t('Sign In')) ?></span></button>
        </form>
    </div>
</div>
