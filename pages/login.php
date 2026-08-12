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
$warning = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!CSRF::check()) {
        $error = 'Invalid security token. Please try again.';
    } else {
        $identifier = trim($_POST['identifier'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($identifier) || empty($password)) {
            $error = 'Please fill in all fields.';
        } else {
            $result = Auth::login($identifier, $password);

            if ($result['success']) {
                if (($result['user']['role'] ?? 'user') === 'admin') {
                    redirect(site_url('/admin/index.php'));
                }
                redirect(site_url('/pages/dashboard.php'));
            } elseif (isset($result['needs_verification'])) {
                $warning = 'Please verify your email first. <a href="' . site_url('/pages/resend-verification.php?email=' . urlencode($identifier)) . '">Resend verification email</a>';
            } else {
                $error = $result['message'];
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?= e($siteName) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .login-page-wrap {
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
        .login-page-content {
            flex: 1; display: flex; align-items: center; justify-content: center;
            padding: 40px 20px 60px;
        }
        .login-card-wrap { width: 100%; max-width: 520px; }

        .login-card {
            background: var(--white); border-radius: 20px;
            box-shadow: 0 4px 24px rgba(0,0,0,0.06), 0 1px 3px rgba(0,0,0,0.04);
            padding: 40px 36px; border: 1px solid var(--border);
        }
        .login-card-header { text-align: center; margin-bottom: 28px; }
        .login-card-header .login-icon {
            width: 56px; height: 56px; border-radius: 16px;
            background: linear-gradient(135deg, var(--primary), #7C3AED);
            color: #fff; display: inline-grid; place-items: center;
            font-size: 24px; margin-bottom: 16px;
            box-shadow: 0 6px 20px -4px rgba(79,70,229,0.4);
        }
        .login-card-header h2 {
            font-size: 24px; font-weight: 800; color: var(--gray-900); margin-bottom: 4px;
        }
        .login-card-header p { font-size: 14px; color: var(--gray-500); }

        .alert { animation: slideDown 0.35s ease-out; }
        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-12px) scale(0.97); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }

        /* Input icons */
        .auth-form .form-group { margin-bottom: 20px; }
        .auth-form label {
            display: block; font-weight: 600; font-size: 13px; color: var(--gray-700);
            margin-bottom: 6px; letter-spacing: 0.2px;
        }
        .auth-form .input-wrap { position: relative; }
        .auth-form .input-icon {
            position: absolute; left: 14px; top: 50%; transform: translateY(-50%);
            color: var(--gray-400); pointer-events: none; transition: color 0.25s ease;
        }
        .auth-form .input-icon svg { width: 18px; height: 18px; display: block; }
        .auth-form .input-wrap .form-control {
            padding-left: 42px; padding-right: 48px;
            border-radius: 10px; border: 2px solid var(--gray-200);
            height: 48px; font-size: 14px;
            transition: border-color 0.25s ease, box-shadow 0.25s ease;
        }
        .auth-form .input-wrap .form-control:focus {
            border-color: var(--primary); box-shadow: 0 0 0 4px rgba(79,70,229,0.1);
        }
        .auth-form .input-wrap .form-control:focus ~ .input-icon { color: var(--primary); }

        /* Password toggle */
        .pw-toggle {
            position: absolute; right: 12px; top: 50%; transform: translateY(-50%);
            background: none; border: none; cursor: pointer; color: var(--gray-400);
            padding: 4px; display: grid; place-items: center; transition: color 0.2s ease;
        }
        .pw-toggle:hover { color: var(--gray-600); }
        .pw-toggle svg { width: 20px; height: 20px; }

        /* Remember row */
        .remember-row { display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; }
        .remember-row label {
            display: flex; gap: 8px; align-items: center; font-weight: 500; font-size: 14px;
            color: var(--gray-600); cursor: pointer; user-select: none;
        }
        .custom-checkbox {
            width: 18px; height: 18px; border: 2px solid var(--gray-300); border-radius: 5px;
            display: grid; place-items: center; flex-shrink: 0;
            transition: all 0.2s ease; background: #fff;
        }
        .custom-checkbox svg { width: 12px; height: 12px; opacity: 0; transform: scale(0.5); transition: all 0.2s ease; color: #fff; }
        .remember-row input[type="checkbox"] { display: none; }
        .remember-row input[type="checkbox"]:checked + .custom-checkbox { background: var(--primary); border-color: var(--primary); }
        .remember-row input[type="checkbox"]:checked + .custom-checkbox svg { opacity: 1; transform: scale(1); }
        .remember-row a {
            font-size: 14px; font-weight: 600; color: var(--primary); text-decoration: none; position: relative;
        }
        .remember-row a::after {
            content: ''; position: absolute; bottom: -2px; left: 0; width: 0; height: 2px;
            background: var(--primary); border-radius: 1px; transition: width 0.25s ease;
        }
        .remember-row a:hover::after { width: 100%; }

        /* Login button */
        @keyframes shimmer {
            0% { background-position: -200% center; }
            100% { background-position: 200% center; }
        }
        @keyframes spin { to { transform: rotate(360deg); } }
        .btn-login {
            width: 100%; height: 50px; border: none; border-radius: 10px;
            background: linear-gradient(135deg, var(--primary) 0%, #7C3AED 100%);
            color: #fff; font-size: 16px; font-weight: 700; cursor: pointer;
            position: relative; overflow: hidden;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
            letter-spacing: 0.3px;
        }
        .btn-login::before {
            content: ''; position: absolute; inset: 0;
            background: linear-gradient(90deg, transparent 0%, rgba(255,255,255,0.15) 50%, transparent 100%);
            background-size: 200% 100%; opacity: 0; transition: opacity 0.3s ease;
        }
        .btn-login:hover { transform: translateY(-2px); box-shadow: 0 8px 25px -5px rgba(79,70,229,0.4); }
        .btn-login:hover::before { opacity: 1; animation: shimmer 1.5s ease infinite; }
        .btn-login:active { transform: translateY(0); box-shadow: 0 4px 12px rgba(79,70,229,0.3); }
        .btn-login .btn-text { transition: opacity 0.2s ease; }
        .btn-login .btn-spinner {
            position: absolute; inset: 0; display: flex; align-items: center; justify-content: center;
            opacity: 0; transition: opacity 0.2s ease;
        }
        .btn-login .btn-spinner svg { width: 22px; height: 22px; color: #fff; animation: spin 0.7s linear infinite; }
        .btn-login.loading .btn-text { opacity: 0; }
        .btn-login.loading .btn-spinner { opacity: 1; }
        .btn-login.loading { pointer-events: none; }

        .login-card-footer {
            text-align: center; margin-top: 22px; padding-top: 20px;
            border-top: 1px solid var(--border);
            color: var(--gray-500); font-size: 14px;
        }
        .login-card-footer a { font-weight: 700; }

        @media (max-width: 560px) {
            .login-card { padding: 28px 20px; border-radius: 16px; }
            .login-card-header h2 { font-size: 20px; }
            .remember-row { flex-direction: column; gap: 10px; align-items: flex-start; }
        }
    </style>
</head>
<body>
<div class="login-page-wrap">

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

<!-- ===== LOGIN FORM ===== -->
<div class="login-page-content">
    <div class="login-card-wrap">
        <div class="login-card">
            <div class="login-card-header">
                <div class="login-icon">&#128274;</div>
                <h2>Welcome back</h2>
                <p>Login to track your earnings and manage withdrawals.</p>
            </div>

            <?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>
            <?php if ($warning): ?><div class="alert alert-warning"><?= $warning ?></div><?php endif; ?>

            <form method="POST" action="" class="auth-form" id="loginForm">
                <?= CSRF::field() ?>

                <div class="form-group">
                    <label for="identifier">Email or Username</label>
                    <div class="input-wrap">
                        <span class="input-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16 12a4 4 0 10-8 0 4 4 0 008 0zm0 0v1.5a2.5 2.5 0 005 0V12a9 9 0 10-9 9m4.5-1.206a8.959 8.959 0 01-4.5 1.207"/></svg>
                        </span>
                        <input type="text" id="identifier" name="identifier" class="form-control" placeholder="you@example.com or janedoe" value="<?= e($_POST['identifier'] ?? '') ?>" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="input-wrap">
                        <span class="input-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                        </span>
                        <input type="password" id="password" name="password" class="form-control" placeholder="Enter your password" required>
                        <button type="button" class="pw-toggle" onclick="togglePassword()" aria-label="Toggle password visibility">
                            <svg id="eye-open" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                            </svg>
                            <svg id="eye-closed" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" style="display:none;">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.878 9.878L3 3m6.878 6.878l4.242 4.242M21 21l-4.878-4.878"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <div class="remember-row">
                    <label>
                        <input type="checkbox" name="remember_me" value="1">
                        <span class="custom-checkbox">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        </span>
                        Remember me
                    </label>
                    <a href="<?= site_url('/pages/forgot-password.php') ?>">Forgot Password?</a>
                </div>

                <button type="submit" class="btn-login" id="loginBtn">
                    <span class="btn-text">Login</span>
                    <span class="btn-spinner"><svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg></span>
                </button>
            </form>

            <div class="login-card-footer">
                Don't have an account? <a href="register.php">Register</a>
            </div>
        </div>
    </div>
</div>

</div><!-- /.login-page-wrap -->

<script>
function togglePassword() {
    var pw = document.getElementById('password');
    var open = document.getElementById('eye-open');
    var closed = document.getElementById('eye-closed');
    if (pw.type === 'password') {
        pw.type = 'text'; open.style.display = 'none'; closed.style.display = 'block';
    } else {
        pw.type = 'password'; open.style.display = 'block'; closed.style.display = 'none';
    }
}
document.getElementById('loginForm').addEventListener('submit', function() {
    document.getElementById('loginBtn').classList.add('loading');
});
</script>
<script src="../assets/js/app.js?v=<?= filemtime(__DIR__ . '/../assets/js/app.js') ?>"></script>
</body>
</html>
