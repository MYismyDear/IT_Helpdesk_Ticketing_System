<?php

use App\Helpers\Html;
?>
<div class="row justify-content-center">
    <div class="col-lg-6">
        <div class="hd-card p-4">
            <h2 class="h5 fw-bold mb-2">Change Password</h2>
            <?php if (!empty($mustChange)): ?>
                <div class="alert alert-warning small">
                    You are using a temporary or initial password. Please set a permanent strong password to unlock full access.
                </div>
            <?php endif; ?>
            <form method="POST" action="/profile/password" class="hd-loading-form">
                <?= Html::csrfField() ?>
                <div class="mb-3">
                    <label for="current_password" class="form-label">Current Password</label>
                    <input type="password" class="form-control" id="current_password" name="current_password" required autocomplete="current-password">
                </div>
                <div class="mb-3">
                    <label for="new_password" class="form-label">New Password</label>
                    <input type="password" class="form-control" id="new_password" name="new_password" required minlength="12" autocomplete="new-password">
                </div>
                <div class="mb-3">
                    <label for="confirm_password" class="form-label">Confirm New Password</label>
                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" required minlength="12" autocomplete="new-password">
                </div>
                <div class="form-text mb-3">
                    Minimum 12 characters including uppercase, lowercase, number, and symbol. Cannot reuse your last 5 passwords.
                </div>
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">Update Password</button>
                    <?php if (empty($mustChange)): ?>
                        <a href="/profile" class="btn btn-outline-secondary">Cancel</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>
</div>
