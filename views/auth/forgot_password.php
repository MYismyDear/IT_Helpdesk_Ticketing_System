<?php

use App\Helpers\Html;
?>
<div class="card shadow-lg border-0">
    <div class="card-body p-4">
        <h2 class="h5 fw-bold mb-2">Reset Your Password</h2>
        <p class="text-muted small mb-3">Enter your corporate email address to generate a secure password reset link.</p>
        <form method="POST" action="/forgot-password" class="hd-loading-form">
            <?= Html::csrfField() ?>
            <div class="mb-3">
                <label for="email" class="form-label">Work Email Address</label>
                <input type="email" class="form-control" id="email" name="email" required autofocus>
            </div>
            <button type="submit" class="btn btn-primary w-100">Request Password Reset</button>
        </form>
        <div class="text-center mt-3">
            <a href="/login" class="small text-decoration-none">Back to Sign In</a>
        </div>
    </div>
</div>
