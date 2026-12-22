<?php
use App\Helpers\Html;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>500 System Error — Enterprise IT Helpdesk</title>
    <link rel="stylesheet" href="/assets/vendor/bootstrap/css/bootstrap.min.css">
</head>
<body class="bg-light d-flex align-items-center min-vh-100">
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card shadow-sm border-0">
                <div class="card-body p-4 text-center">
                    <h1 class="display-5 fw-bold text-warning">500</h1>
                    <h2 class="h5 mb-3">System Error</h2>
                    <p class="text-muted mb-4"><?= Html::e($message ?? 'An unexpected system error occurred. Please try again later.') ?></p>
                    <a href="/dashboard" class="btn btn-primary">Return to Dashboard</a>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>
