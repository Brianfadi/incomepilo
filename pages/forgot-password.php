<?php
require_once '../core/bootstrap.php';
Session::start();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!CSRF::check()) {
        $error = 'Invalid security token. Please try again.';
    } else {
        $email = trim($_POST['email'] ?? '');

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } else {
            $db = Database::getInstance();
            $user = $db->fetch("SELECT id, email FROM users WHERE email = ?", [$email]);

            if ($user) {
                $token = bin2hex(random_bytes(32));
                $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
                $db->query("UPDATE users SET reset_token = ?, reset_expires = ? WHERE id = ?", [$token, $expires, $user['id']]);

                $resetUrl = site_url('/pages/reset-password.php?token=' . $token);
                $subject = "Password Reset Request - IncomePilo.one";
                $message = "Hello,\n\nYou requested a password reset. Click the link below to reset your password:\n\n{$resetUrl}\n\nThis link expires in 1 hour.\n\nIf you didn't request this, please ignore this email.";
                @mail($email, $subject, $message);
            }

            $success = 'If an account with that email exists, a password reset link has been sent.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - IncomePilo.one</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="auth-page">
    <div class="auth-wrapper">
        <div class="auth-card">
            <div class="logo">
                <h1>IncomePilo<span style="color:var(--primary);">.one</span></h1>
                <p>Reset your password</p>
            </div>

            <?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>
            <?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>

            <form method="POST" action="" class="auth-form">
                <?= CSRF::field() ?>

                <p style="color:var(--gray-500);font-size:14px;margin-bottom:16px;">Enter your email address and we'll send you a link to reset your password.</p>

                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" value="<?= e($_POST['email'] ?? '') ?>" required>
                </div>

                <button type="submit" class="btn btn-primary btn-block">Send Reset Link</button>
            </form>

            <div class="auth-footer">
                <p><a href="<?= site_url('/pages/login.php') ?>">← Back to Login</a></p>
            </div>
        </div>
    </div>
    <script src="../assets/js/app.js"></script>
</body>
</html>
