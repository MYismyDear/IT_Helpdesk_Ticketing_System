<?php

use App\Helpers\Html;
?>
<div class="card shadow-lg border-0">
    <div class="card-body p-4">
        <h2 class="h5 fw-bold mb-3">Employee Self-Registration</h2>
        <form method="POST" action="/register" class="hd-loading-form">
            <?= Html::csrfField() ?>
            <div class="row g-3">
                <div class="col-md-5">
                    <label for="employee_id" class="form-label">Employee ID</label>
                    <input type="text" class="form-control" id="employee_id" name="employee_id" placeholder="EMP-1024" required maxlength="32">
                </div>
                <div class="col-md-7">
                    <label for="full_name" class="form-label">Full Name</label>
                    <input type="text" class="form-control" id="full_name" name="full_name" required maxlength="120">
                </div>
                <div class="col-12">
                    <label for="email" class="form-label">Work Email Address</label>
                    <input type="email" class="form-control" id="email" name="email" required maxlength="190">
                </div>
                <div class="col-md-6">
                    <label for="phone" class="form-label">Phone Number</label>
                    <input type="text" class="form-control" id="phone" name="phone" required maxlength="30">
                </div>
                <div class="col-md-6">
                    <label for="department_id" class="form-label">Department</label>
                    <select class="form-select" id="department_id" name="department_id" required>
                        <option value="">Select department...</option>
                        <?php foreach ($departments ?? [] as $dept): ?>
                            <option value="<?= (int) $dept['id'] ?>"><?= Html::e($dept['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label for="password" class="form-label">Password</label>
                    <input type="password" class="form-control" id="password" name="password" required minlength="12" autocomplete="new-password">
                </div>
                <div class="col-md-6">
                    <label for="confirm_password" class="form-label">Confirm Password</label>
                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" required minlength="12" autocomplete="new-password">
                </div>
            </div>
            <div class="form-text mt-2 mb-3">
                Password must be at least 12 characters with uppercase, lowercase, number, and special character.
            </div>
            <button type="submit" class="btn btn-primary w-100">Create Employee Account</button>
        </form>
        <div class="text-center mt-3">
            <a href="/login" class="small text-decoration-none">Already have an account? Sign in</a>
        </div>
    </div>
</div>
