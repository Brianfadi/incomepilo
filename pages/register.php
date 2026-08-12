<?php
require_once '../core/bootstrap.php';
Session::start();

if (Session::has('user_id')) {
    if (Session::get('user_role') === 'admin') {
        redirect(site_url('/admin/index.php'));
    }
    redirect(site_url('/pages/dashboard.php'));
}

$db = Database::getInstance();
$loggedIn = Auth::check();
$siteName = Settings::get('site_name', 'IncomePilo.one');

$error = '';
$success = '';
$refill = $_GET['ref'] ?? $_POST['referral_code'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!CSRF::check()) {
        $error = 'Invalid security token. Please try again.';
    } else {
        $full_name = trim($_POST['full_name'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        $referral_code = trim($_POST['referral_code'] ?? '');

        $errors = [];
        if (strlen($full_name) < 2) $errors[] = 'Full name must be at least 2 characters.';
        if (!preg_match('/^[a-zA-Z0-9_]{3,20}$/', $username)) $errors[] = 'Username must be 3-20 chars (letters, numbers, underscores).';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email format.';
        if (strlen($password) < 6) $errors[] = 'Password must be at least 6 characters.';
        if ($password !== $confirm_password) $errors[] = 'Passwords do not match.';

        $referred_by = null;
        if (!empty($referral_code)) {
            $referral = Referral::findByCode($referral_code);
            if ($referral) $referred_by = $referral['id'];
        }

        if (empty($errors)) {
            $result = Auth::register([
                'full_name' => $full_name,
                'username' => $username,
                'email' => $email,
                'password' => $password,
                'referred_by' => $referred_by,
            ]);

            if ($result['success']) {
                Auth::sendVerificationEmail($email, $result['verification_token']);
                $success = 'Registration successful! Please check your email to verify your account.';
            } else {
                $error = $result['message'];
            }
        } else {
            $error = implode('<br>', $errors);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - <?= e($siteName) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .reg-page-wrap {
            min-height: 100vh; display: flex; flex-direction: column;
            background: var(--gray-50);
        }
        /* ── Minimal page topbar ── */
        .page-topbar {
            display: flex; align-items: center; justify-content: space-between;
            padding: 0 24px; height: 64px;
            background: rgba(255,255,255,0.96);
            backdrop-filter: blur(16px); -webkit-backdrop-filter: blur(16px);
            border-bottom: 1px solid #E2E8F0;
            box-shadow: 0 1px 8px rgba(0,0,0,0.06);
            position: sticky; top: 0; z-index: 200;
        }
        .page-topbar-logo {
            display: flex; align-items: center; gap: 10px;
            text-decoration: none; transition: transform 0.2s ease;
        }
        .page-topbar-logo:hover { transform: scale(1.03); }
        .page-topbar-logo-img {
            width: 36px; height: 36px; border-radius: 10px; object-fit: cover;
            border: 1.5px solid rgba(79,70,229,0.2);
            box-shadow: 0 2px 8px rgba(79,70,229,0.15);
            display: block;
        }
        .page-topbar-logo-name {
            font-size: 18px; font-weight: 900; color: #1E293B; letter-spacing: -0.3px;
        }
        .page-topbar-logo-tld {
            font-size: 18px; font-weight: 900; letter-spacing: -0.3px;
            background: linear-gradient(135deg, #4F46E5, #7C3AED);
            -webkit-background-clip: text; -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        .page-topbar-home-btn {
            display: inline-flex; align-items: center; gap: 7px;
            padding: 8px 18px; border-radius: 10px;
            background: #F1F5F9; border: 1.5px solid #E2E8F0;
            color: #475569; font-size: 13.5px; font-weight: 600;
            text-decoration: none; transition: all 0.22s ease;
        }
        .page-topbar-home-btn:hover {
            background: #EEF2FF; border-color: #C7D2FE; color: #4F46E5;
            transform: translateX(-2px);
        }
        .page-topbar-home-btn svg { flex-shrink: 0; transition: transform 0.2s ease; }
        .page-topbar-home-btn:hover svg { transform: translateX(-2px); }
        @media (max-width: 480px) {
            .page-topbar { padding: 0 16px; height: 58px; }
            .page-topbar-logo-name, .page-topbar-logo-tld { font-size: 16px; }
            .page-topbar-home-btn { padding: 7px 14px; font-size: 13px; }
        }
        .reg-page-content {
            flex: 1; display: flex; align-items: center; justify-content: center;
            padding: 40px 20px 60px;
        }
        .reg-card-wrap {
            width: 100%; max-width: 520px;
        }
        .reg-card {
            background: var(--white); border-radius: 20px;
            box-shadow: 0 4px 24px rgba(0,0,0,0.06), 0 1px 3px rgba(0,0,0,0.04);
            padding: 40px 36px; border: 1px solid var(--border);
        }
        .reg-card-header {
            text-align: center; margin-bottom: 28px;
        }
        .reg-card-header .reg-icon {
            width: 56px; height: 56px; border-radius: 16px;
            background: linear-gradient(135deg, var(--primary), #7C3AED);
            color: #fff; display: inline-grid; place-items: center;
            font-size: 24px; margin-bottom: 16px;
            box-shadow: 0 6px 20px -4px rgba(79,70,229,0.4);
        }
        .reg-card-header h2 {
            font-size: 24px; font-weight: 800; color: var(--gray-900); margin-bottom: 4px;
        }
        .reg-card-header p {
            font-size: 14px; color: var(--gray-500);
        }
        .reg-feats {
            list-style: none; padding: 0; margin: 0 0 28px;
            background: linear-gradient(135deg, rgba(79,70,229,0.04), rgba(124,58,237,0.04));
            border-radius: 14px; padding: 18px 20px;
            border: 1px solid rgba(79,70,229,0.08);
        }
        .reg-feats li {
            display: flex; align-items: center; gap: 12px;
            padding: 7px 0; font-size: 14px; color: var(--gray-700);
        }
        .reg-feats .feat-icon {
            flex: 0 0 30px; height: 30px; width: 30px; border-radius: 8px;
            background: rgba(79,70,229,0.1); display: grid; place-items: center;
            font-size: 14px;
        }
        .ref-banner {
            display: flex; align-items: center; gap: 10px;
            background: rgba(79,70,229,0.06); border: 1px dashed var(--primary);
            color: var(--primary-dark); padding: 12px 16px;
            border-radius: 12px; font-size: 13px; margin-bottom: 20px;
        }
        .ref-banner b { color: var(--primary); }
        .pw-hint { font-size: 12px; color: var(--gray-500); margin-top: 6px; }
        .reg-card .btn-block { margin-top: 4px; }
        .reg-card-footer {
            text-align: center; margin-top: 22px; padding-top: 20px;
            border-top: 1px solid var(--border);
            color: var(--gray-500); font-size: 14px;
        }
        .reg-card-footer a { font-weight: 700; }
        @media (max-width: 560px) {
            .reg-card { padding: 28px 20px; border-radius: 16px; }
            .reg-card-header h2 { font-size: 20px; }
        }
    </style>
</head>
<body>
<div class="reg-page-wrap">

<!-- ===== MINIMAL TOPBAR ===== -->
<div class="page-topbar">
    <a href="../index.php" class="page-topbar-logo">
        <img src="../assets/images/logo.jpg" alt="IncomePilo" class="page-topbar-logo-img">
        <span class="page-topbar-logo-name">IncomePilo</span><span class="page-topbar-logo-tld">.one</span>
    </a>
    <a href="../index.php" class="page-topbar-home-btn">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"/></svg>
        Back to Home
    </a>
</div>

<!-- ===== REGISTRATION FORM ===== -->
<div class="reg-page-content">
    <div class="reg-card-wrap">
        <div class="reg-card">
            <div class="reg-card-header">
                <div class="reg-icon">&#9889;</div>
                <h2>Create your account</h2>
                <p>It's free and takes less than a minute.</p>
            </div>

            <?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>
            <?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>

            <?php if (!empty($refill)): ?>
                <div class="ref-banner">You were referred! Code <b><?= e($refill) ?></b> applied — your friend earns when you join.</div>
            <?php endif; ?>

            <ul class="reg-feats">
                <li><span class="feat-icon">&#127919;</span> Complete tasks &amp; daily check-ins</li>
                <li><span class="feat-icon">&#128065;</span> View PTC ads &amp; shortlinks</li>
                <li><span class="feat-icon">&#127920;</span> Spin the wheel for instant rewards</li>
                <li><span class="feat-icon">&#128101;</span> Invite friends &amp; earn commissions</li>
            </ul>

            <form method="POST" action="" class="auth-form">
                <?= CSRF::field() ?>

                <div class="form-group">
                    <label for="full_name">Full Name</label>
                    <input type="text" id="full_name" name="full_name" class="form-control" placeholder="Jane Doe" value="<?= e($_POST['full_name'] ?? '') ?>" required>
                </div>

                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" class="form-control" placeholder="janedoe" value="<?= e($_POST['username'] ?? '') ?>" required>
                </div>

                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" class="form-control" placeholder="you@example.com" value="<?= e($_POST['email'] ?? '') ?>" required>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" class="form-control" placeholder="At least 6 characters" required>
                    <div class="pw-hint">Use 6+ characters for a secure account.</div>
                </div>

                <div class="form-group">
                    <label for="confirm_password">Confirm Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" class="form-control" placeholder="Re-enter password" required>
                </div>

                <div class="form-group">
                    <label for="referral_code">Referral Code (Optional)</label>
                    <input type="text" id="referral_code" name="referral_code" class="form-control" placeholder="Have a code? Enter it here" value="<?= e($refill) ?>">
                </div>

                <button type="submit" class="btn btn-primary btn-block btn-lg">Create Account</button>
            </form>

            <div class="reg-card-footer">
                Already have an account? <a href="login.php">Login</a>
            </div>
        </div>
    </div>
</div>

</div><!-- /.reg-page-wrap -->

<script src="../assets/js/app.js?v=<?= filemtime(__DIR__ . '/../assets/js/app.js') ?>"></script>
</body>
</html>
