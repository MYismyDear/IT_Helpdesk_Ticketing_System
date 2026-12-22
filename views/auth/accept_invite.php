<?php

use App\Helpers\Html;
?>
<div class="card shadow-lg border-0">
    <div class="card-body p-4">
        <h2 class="h5 fw-bold mb-2">Activate Your Account</h2>
        <p class="text-muted small mb-3">Set a strong password to activate your invited corporate helpdesk account.</p>
        <form method="POST" action="/accept-invite" class="hd-loading-form">
            <?= Html::csrfField() ?>
            <input type="hidden" name="token" value="<?= Html::e($token ?? '') ?>">
            <div class="mb-3">
                <label for="password" class="form-label">Password</label>
                <input type="password" class="form-control" id="password" name="password" required minlength="12" autocomplete="new-password">
            </div>
            <div class="mb-3">
                <label for="confirm_password" class="form-label">Confirm Password</label>
                <input type="password" class="form-control" id="confirm_password" name="confirm_password" required minlength="12" autocomplete="new-password">
            </div>
            <div class="form-text mb-3">
                Minimum 12 characters including uppercase, lowercase, number, and symbol.
            </div>
            <button type="submit" class="btn btn-primary w-100">Complete Setup</button>
        </form>
    </div>
</div>
