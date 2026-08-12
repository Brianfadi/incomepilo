<?php
require_once '../core/bootstrap.php';
Session::start();

$token = $_GET['token'] ?? '';
$verified = false;

if (!empty($token)) {
    $verified = Auth::verifyEmail($token);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Email - IncomePilo</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="auth-page">
    <div class="auth-wrapper">
        <div class="auth-card">
            <div class="auth-header">
                <h1>IncomePilo</h1>
            </div>
            
            <?php if ($verified): ?>
                <div class="auth-content">
                    <div class="success-icon">✓</div>
                    <h2>Email Verified!</h2>
                    <p>Your email has been verified successfully. You can now login to your account.</p>
                    <a href="<?= site_url('/pages/login.php') ?>" class="btn btn-primary">Login</a>
                </div>
            <?php else: ?>
                <div class="auth-content">
                    <div class="error-icon">✕</div>
                    <h2>Verification Failed</h2>
                    <p>The verification link is invalid or has expired. Please register again to get a new verification link.</p>
                    <a href="<?= site_url('/pages/register.php') ?>" class="btn btn-primary">Register</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <script src="../assets/js/app.js"></script>
</body>
</html>
