<?php

use App\Helpers\Html;
use App\Helpers\I18n;
use App\Helpers\Icon;

$p = $profile ?? [];
?>
<div class="row g-4">
    <div class="col-lg-7">
        <div class="hd-card p-4">
            <h2 class="h5 fw-bold mb-3 d-flex align-items-center gap-2"><?= Icon::svg('user-circle', 'text-primary') ?><span><?= Html::e(I18n::t('Personal Profile')) ?></span></h2>
            <form method="POST" action="/profile" class="hd-loading-form">
                <?= Html::csrfField() ?>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label"><?= Html::e(I18n::t('Employee ID')) ?></label>
                        <input type="text" class="form-control" value="<?= Html::e($p['employee_id'] ?? '') ?>" disabled>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label"><?= Html::e(I18n::t('Role')) ?></label>
                        <input type="text" class="form-control" value="<?= Html::e($p['role_name'] ?? '') ?>" disabled>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label"><?= Html::e(I18n::t('Department')) ?></label>
                        <input type="text" class="form-control" value="<?= Html::e($p['department_name'] ?? '') ?>" disabled>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label"><?= Html::e(I18n::t('Email Address')) ?></label>
                        <input type="email" class="form-control" value="<?= Html::e($p['email'] ?? '') ?>" disabled>
                    </div>
                    <div class="col-md-6">
                        <label for="full_name" class="form-label"><?= Html::e(I18n::t('Full Name')) ?></label>
                        <input type="text" class="form-control" id="full_name" name="full_name" value="<?= Html::e($p['full_name'] ?? '') ?>" required maxlength="120">
                    </div>
                    <div class="col-md-6">
                        <label for="phone" class="form-label"><?= Html::e(I18n::t('Phone Number')) ?></label>
                        <input type="text" class="form-control" id="phone" name="phone" value="<?= Html::e($p['phone'] ?? '') ?>" required maxlength="30">
                    </div>
                </div>
                <div class="mt-4 d-flex gap-2">
                    <button type="submit" class="btn btn-primary d-inline-flex align-items-center gap-1"><?= Icon::svg('check-circle') ?><span><?= Html::e(I18n::t('Save Changes')) ?></span></button>
                    <a href="/profile/password" class="btn btn-outline-secondary d-inline-flex align-items-center gap-1"><?= Icon::svg('key') ?><span><?= Html::e(I18n::t('Change Password')) ?></span></a>
                </div>
            </form>
        </div>
    </div>
    <div class="col-lg-5 d-flex flex-column gap-4">
        <div class="hd-card p-4">
            <h2 class="h5 fw-bold mb-2 d-flex align-items-center gap-2"><?= Icon::svg('translate', 'text-primary') ?><span><?= Html::e(I18n::t('Language Preference')) ?></span></h2>
            <p class="small text-muted mb-3"><?= Html::e(I18n::t('Choose your preferred display language for the portal.')) ?></p>
            <form method="POST" action="/account/language" class="hd-loading-form">
                <?= Html::csrfField() ?>
                <input type="hidden" name="redirect_to" value="/profile">
                <div class="mb-3">
                    <label for="localeSelect" class="form-label small fw-semibold"><?= Html::e(I18n::t('Interface Language')) ?></label>
                    <select class="form-select" id="localeSelect" name="locale">
                        <option value="en" <?= !I18n::isZhHant() ? 'selected' : '' ?>>English</option>
                        <option value="zh-Hant" <?= I18n::isZhHant() ? 'selected' : '' ?>>繁體中文 (Traditional Chinese)</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-outline-primary btn-sm d-inline-flex align-items-center gap-1">
                    <?= Icon::svg('globe') ?><span><?= Html::e(I18n::t('Save Language')) ?></span>
                </button>
            </form>
        </div>

        <div class="hd-card p-4">
            <h2 class="h5 fw-bold mb-3 d-flex align-items-center gap-2"><?= Icon::svg('shield-check', 'text-success') ?><span><?= Html::e(I18n::t('Account Security')) ?></span></h2>
            <dl class="row mb-0 small">
                <dt class="col-sm-5 text-muted"><?= Html::e(I18n::t('Account Status')) ?></dt>
                <dd class="col-sm-7"><span class="badge bg-success"><?= Html::e(Html::label((string) ($p['status'] ?? 'active'))) ?></span></dd>
                <dt class="col-sm-5 text-muted"><?= Html::e(I18n::t('Last Login (UTC)')) ?></dt>
                <dd class="col-sm-7"><?= Html::e($p['last_login_at'] ?? I18n::t('Never')) ?></dd>
                <dt class="col-sm-5 text-muted"><?= Html::e(I18n::t('Last Login IP')) ?></dt>
                <dd class="col-sm-7"><?= Html::e($p['last_login_ip'] ?? 'N/A') ?></dd>
            </dl>
        </div>
    </div>
</div>
