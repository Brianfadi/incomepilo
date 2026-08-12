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
        $db = Database::getInstance();
        $user = $db->fetch("SELECT id, email, verification_token, email_verified FROM users WHERE email = ?", [$email]);
        if ($user && !$user['email_verified']) {
            $token = $user['verification_token'] ?: generate_token(32);
            if (!$user['verification_token']) {
                $db->update('users', ['verification_token' => $token], 'id = ?', [$user['id']]);
            }
            Auth::sendVerificationEmail($email, $token);
        }
        $success = 'If your email is registered and unverified, a verification link has been sent.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Resend Verification - IncomePilo.one</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="auth-page">
    <div class="auth-wrapper">
        <div class="auth-card">
            <div class="logo">
                <h1>IncomePilo<span style="color:var(--primary);">.one</span></h1>
                <p>Resend verification email</p>
            </div>

            <?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>
            <?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>

            <form method="POST" class="auth-form">
                <?= CSRF::field() ?>
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" value="<?= e($_POST['email'] ?? '') ?>" required>
                </div>
                <button type="submit" class="btn btn-primary btn-block">Resend Email</button>
            </form>

            <div class="auth-footer">
                <p><a href="<?= site_url('/pages/login.php') ?>">← Back to Login</a></p>
            </div>
        </div>
    </div>
    <script src="../assets/js/app.js"></script>
</body>
</html>
