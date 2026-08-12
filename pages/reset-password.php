<?php
require_once '../core/bootstrap.php';
Session::start();

$token = $_GET['token'] ?? '';
$valid_token = false;
$user_id = null;

if (!empty($token)) {
    $db = Database::getInstance();
    $user = $db->fetch("SELECT id FROM users WHERE reset_token = ? AND reset_expires > NOW()", [$token]);
    if ($user) {
        $valid_token = true;
        $user_id = $user['id'];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!CSRF::check()) {
        flash('error', 'Invalid security token. Please try again.');
    } else {
        $token = trim($_POST['token'] ?? '');
        $password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        $db = Database::getInstance();
        $user = $db->fetch("SELECT id FROM users WHERE reset_token = ? AND reset_expires > NOW()", [$token]);

        if (!$user) {
            flash('error', 'Invalid or expired reset token.');
            redirect(site_url('/pages/forgot-password.php'));
            exit;
        }

        $errors = [];
        if (strlen($password) < 6) $errors[] = 'Password must be at least 6 characters.';
        if ($password !== $confirm_password) $errors[] = 'Passwords do not match.';

        if (empty($errors)) {
            $db->query("UPDATE users SET password = ?, reset_token = NULL, reset_expires = NULL WHERE id = ?", [password_hash($password, PASSWORD_DEFAULT), $user['id']]);
            flash('success', 'Your password has been reset. You can now login.');
            redirect(site_url('/pages/login.php'));
            exit;
        } else {
            flash('error', implode('<br>', $errors));
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - IncomePilo.one</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="auth-page">
    <div class="auth-wrapper">
        <div class="auth-card">
            <div class="logo">
                <h1>IncomePilo<span style="color:var(--primary);">.one</span></h1>
                <p>Create new password</p>
            </div>

            <?php flash(); ?>

            <?php if ($valid_token): ?>
                <form method="POST" action="" class="auth-form">
                    <?= CSRF::field() ?>
                    <input type="hidden" name="token" value="<?= e($token) ?>">

                    <div class="form-group">
                        <label for="new_password">New Password</label>
                        <input type="password" id="new_password" name="new_password" required>
                    </div>

                    <div class="form-group">
                        <label for="confirm_password">Confirm Password</label>
                        <input type="password" id="confirm_password" name="confirm_password" required>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block">Reset Password</button>
                </form>

                <div class="auth-footer">
                    <p><a href="<?= site_url('/pages/login.php') ?>">← Back to Login</a></p>
                </div>
            <?php else: ?>
                <div style="text-align:center;padding:20px 0;">
                    <div style="font-size:48px;color:var(--danger);">✕</div>
                    <h2>Invalid Link</h2>
                    <p style="color:var(--gray-500);">This password reset link is invalid or has expired.</p>
                    <a href="<?= site_url('/pages/forgot-password.php') ?>" class="btn btn-primary">Request New Link</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <script src="../assets/js/app.js"></script>
</body>
</html>
