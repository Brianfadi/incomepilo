<?php
require_once '../core/bootstrap.php';
Session::start();
Auth::requireLogin();

$db = Database::getInstance();
$user = Auth::user();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!CSRF::verify($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request.';
    } elseif (isset($_POST['update_profile'])) {
        $fullName = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');

        if (empty($fullName) || empty($email)) {
            $error = 'Name and email are required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Invalid email format.';
        } else {
            $existing = $db->fetch("SELECT id FROM users WHERE email = ? AND id != ?", [$email, $user['id']]);
            if ($existing) {
                $error = 'Email already in use.';
            } else {
                $wasVerified = $user['email_verified'];
                $isVerified = ($email === $user['email']) ? $wasVerified : 0;
                $db->update('users', ['full_name' => $fullName, 'email' => $email, 'email_verified' => $isVerified], 'id = ?', [$user['id']]);
                if ($email !== $user['email'] && $isVerified == 0) {
                    $token = generate_token(32);
                    $db->update('users', ['verification_token' => $token], 'id = ?', [$user['id']]);
                    Auth::sendVerificationEmail($email, $token);
                }
                $success = $isVerified ? 'Profile updated successfully.' : 'Profile updated. Please verify your new email.';
                $user = Auth::user();
            }
        }
    } elseif (isset($_POST['change_password'])) {
        $current = $_POST['current_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        if (!password_verify($current, $user['password'])) {
            $error = 'Current password is incorrect.';
        } elseif (strlen($new) < 6) {
            $error = 'New password must be at least 6 characters.';
        } elseif ($new !== $confirm) {
            $error = 'Passwords do not match.';
        } else {
            $db->update('users', ['password' => password_hash($new, PASSWORD_BCRYPT)], 'id = ?', [$user['id']]);
            $success = 'Password changed successfully.';
            Logger::log($user['id'], 'password_change', 'User changed password');
        }
    }
}

$referralLink = site_url("/register.php?ref=" . $user['referral_code']);

$currentPage = 'profile';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - IncomePilo</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'] . '/IncomePilo/assets/css/style.css') ?>">
    <link rel="stylesheet" href="../assets/css/dashboard.css?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'] . '/IncomePilo/assets/css/dashboard.css') ?>">
    <style>
        /* ── Profile page enhancements ── */

        /* Hero banner */
        .pf-hero {
            background: linear-gradient(135deg, #1E1B4B 0%, #312E81 40%, #4F46E5 75%, #7C3AED 100%);
            border-radius: var(--radius-xl); padding: 36px 32px;
            color: #fff; display: flex; align-items: center; gap: 28px;
            margin-bottom: 24px; position: relative; overflow: hidden;
            box-shadow: 0 16px 40px -8px rgba(79,70,229,0.5);
        }
        .pf-hero::before {
            content: ""; position: absolute; top: -70px; right: -70px;
            width: 260px; height: 260px; border-radius: 50%;
            background: rgba(255,255,255,0.06); pointer-events: none;
        }
        .pf-hero::after {
            content: ""; position: absolute; bottom: -60px; left: 25%;
            width: 180px; height: 180px; border-radius: 50%;
            background: rgba(255,255,255,0.04); pointer-events: none;
        }
        .pf-hero-av {
            width: 96px; height: 96px; border-radius: 50%; flex-shrink: 0;
            background: linear-gradient(135deg, rgba(255,255,255,0.25), rgba(255,255,255,0.12));
            border: 3px solid rgba(255,255,255,0.35);
            display: grid; place-items: center;
            font-size: 40px; font-weight: 900; color: #fff;
            text-shadow: 0 2px 10px rgba(0,0,0,0.2);
            box-shadow: 0 8px 24px -6px rgba(0,0,0,0.3);
            position: relative; z-index: 1;
        }
        .pf-hero-info { flex: 1; min-width: 0; position: relative; z-index: 1; }
        .pf-hero-name {
            font-size: 26px; font-weight: 900; margin-bottom: 2px;
            text-shadow: 0 2px 8px rgba(0,0,0,0.15); line-height: 1.2;
        }
        .pf-hero-username {
            font-size: 14px; opacity: 0.7; font-weight: 600; margin-bottom: 14px;
        }
        .pf-hero-pills { display: flex; gap: 8px; flex-wrap: wrap; }
        .pf-hero-pill {
            display: inline-flex; align-items: center; gap: 5px;
            padding: 6px 13px; background: rgba(255,255,255,0.13);
            border-radius: 20px; font-size: 12px; font-weight: 700;
            border: 1px solid rgba(255,255,255,0.18); backdrop-filter: blur(4px);
            transition: background 0.2s;
        }
        .pf-hero-pill:hover { background: rgba(255,255,255,0.22); }
        .pf-hero-badge {
            flex-shrink: 0; position: relative; z-index: 1;
        }
        .pf-verified-tag, .pf-unverified-tag {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 7px 14px; border-radius: 10px; font-size: 12px; font-weight: 700;
        }
        .pf-verified-tag   { background: rgba(34,197,94,0.2); border: 1px solid rgba(34,197,94,0.35); color: #6EE7B7; }
        .pf-unverified-tag { background: rgba(245,158,11,0.2); border: 1px solid rgba(245,158,11,0.35); color: #FDE68A; }

        /* Layout */
        .pf-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        /* Card base */
        .pf-card {
            background: var(--card-bg); border-radius: var(--radius-lg);
            box-shadow: var(--shadow); border: 1px solid var(--border);
            overflow: hidden;
        }
        .pf-card-hdr {
            padding: 16px 22px; border-bottom: 1px solid var(--border);
            display: flex; align-items: center; gap: 10px;
            background: var(--gray-50);
        }
        .pf-card-hdr-ico {
            width: 34px; height: 34px; border-radius: 9px;
            display: grid; place-items: center; font-size: 15px; flex-shrink: 0;
        }
        .pf-card-hdr h3 { font-size: 14px; font-weight: 800; color: var(--gray-800); }
        .pf-card-body { padding: 22px; }

        /* Account details list */
        .pf-info-list { list-style: none; padding: 0; margin: 0; }
        .pf-info-item {
            display: flex; align-items: center; justify-content: space-between;
            gap: 12px; padding: 13px 0; border-bottom: 1px solid var(--gray-100);
        }
        .pf-info-item:last-child { border-bottom: none; }
        .pf-info-label {
            display: flex; align-items: center; gap: 8px;
            font-size: 12px; font-weight: 700; color: var(--gray-500);
            text-transform: uppercase; letter-spacing: 0.4px; flex-shrink: 0;
        }
        .pf-info-label-ico {
            width: 28px; height: 28px; border-radius: 7px;
            display: grid; place-items: center; font-size: 13px; flex-shrink: 0;
        }
        .pf-info-value {
            font-size: 13px; font-weight: 700; color: var(--gray-800);
            display: flex; align-items: center; gap: 6px;
            text-align: right; min-width: 0; overflow: hidden; text-overflow: ellipsis;
        }
        .pf-badge {
            display: inline-flex; align-items: center; gap: 4px;
            padding: 3px 9px; border-radius: 6px; font-size: 11px; font-weight: 700;
            white-space: nowrap;
        }
        .pf-badge.verified   { background: #DCFCE7; color: #166534; }
        .pf-badge.unverified { background: #FEF3C7; color: #92400E; }
        .pf-badge.active     { background: #DCFCE7; color: #166534; }
        .pf-badge.suspended  { background: #FEF3C7; color: #92400E; }
        .pf-badge.banned     { background: #FEE2E2; color: #991B1B; }

        /* Forms */
        .pf-form-group { margin-bottom: 18px; }
        .pf-form-group:last-of-type { margin-bottom: 0; }
        .pf-form-label {
            display: flex; align-items: center; gap: 6px;
            font-size: 12px; font-weight: 700; color: var(--gray-600);
            text-transform: uppercase; letter-spacing: 0.4px; margin-bottom: 7px;
        }
        .pf-form-input {
            width: 100%; padding: 12px 16px; border: 2px solid var(--border);
            border-radius: 10px; font-size: 14px; font-weight: 600;
            color: var(--gray-800); background: var(--card-bg);
            font-family: inherit; transition: all 0.2s; outline: none;
        }
        .pf-form-input:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(79,70,229,0.1);
        }
        .pf-form-input[readonly] {
            background: var(--gray-50); color: var(--gray-400); cursor: not-allowed;
        }
        .pf-form-hint {
            font-size: 11px; color: var(--gray-400); font-weight: 600; margin-top: 5px;
        }
        .pf-input-wrap { position: relative; }
        .pf-pw-toggle {
            position: absolute; right: 12px; top: 50%; transform: translateY(-50%);
            background: none; border: none; cursor: pointer; color: var(--gray-400);
            font-size: 16px; padding: 4px; transition: color 0.2s;
        }
        .pf-pw-toggle:hover { color: var(--gray-700); }
        .pf-form-input.has-toggle { padding-right: 42px; }

        /* Submit buttons */
        .pf-submit {
            width: 100%; padding: 13px; border: none; border-radius: 10px;
            font-size: 14px; font-weight: 800; cursor: pointer;
            display: flex; align-items: center; justify-content: center; gap: 8px;
            transition: all 0.25s; margin-top: 20px;
        }
        .pf-submit.blue {
            background: linear-gradient(135deg, #4F46E5, #7C3AED);
            color: #fff; box-shadow: 0 6px 18px -4px rgba(79,70,229,0.45);
        }
        .pf-submit.blue:hover { transform: translateY(-2px); box-shadow: 0 10px 26px -4px rgba(79,70,229,0.55); }
        .pf-submit.red {
            background: linear-gradient(135deg, #DC2626, #EF4444);
            color: #fff; box-shadow: 0 6px 18px -4px rgba(239,68,68,0.4);
        }
        .pf-submit.red:hover { transform: translateY(-2px); box-shadow: 0 10px 26px -4px rgba(239,68,68,0.5); }

        /* Referral link card */
        .pf-ref-wrap { display: flex; gap: 10px; align-items: stretch; }
        .pf-ref-input {
            flex: 1; padding: 12px 14px; border: 2px solid var(--border);
            border-radius: 10px; font-size: 12px; font-weight: 600;
            color: var(--gray-600); background: var(--gray-50);
            font-family: inherit; outline: none; min-width: 0;
        }
        .pf-ref-copy {
            display: inline-flex; align-items: center; gap: 7px;
            padding: 12px 18px; border: none; border-radius: 10px; cursor: pointer;
            background: linear-gradient(135deg, #059669, #10B981);
            color: #fff; font-size: 13px; font-weight: 800; white-space: nowrap;
            box-shadow: 0 4px 14px -4px rgba(5,150,105,0.45);
            transition: all 0.2s;
        }
        .pf-ref-copy:hover { transform: translateY(-2px); box-shadow: 0 8px 20px -4px rgba(5,150,105,0.55); }
        .pf-ref-share { display: flex; gap: 8px; margin-top: 14px; flex-wrap: wrap; }
        .pf-ref-share-btn {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 8px 14px; border-radius: 8px; border: 1.5px solid var(--border);
            background: var(--gray-50); color: var(--gray-600); font-size: 12px; font-weight: 700;
            cursor: pointer; transition: all 0.2s; text-decoration: none;
        }
        .pf-ref-share-btn:hover { background: #EEF2FF; border-color: #C7D2FE; color: var(--primary); transform: translateY(-1px); }

        /* Danger zone */
        .pf-danger-note {
            font-size: 12px; color: var(--gray-400); line-height: 1.5; margin-bottom: 16px;
            padding: 12px 14px; background: #FFF5F5; border-radius: 8px;
            border-left: 3px solid #FECACA;
        }

        /* Responsive */
        @media (max-width: 900px) {
            .pf-grid { grid-template-columns: 1fr; }
        }
        @media (max-width: 640px) {
            .pf-hero { flex-direction: column; text-align: center; padding: 28px 20px; gap: 18px; }
            .pf-hero-pills { justify-content: center; }
            .pf-hero-badge { align-self: center; }
            .pf-hero-name { font-size: 22px; }
            .pf-hero-av { width: 80px; height: 80px; font-size: 32px; }
            .pf-ref-wrap { flex-direction: column; }
            .pf-ref-copy { justify-content: center; }
            .pf-card-body { padding: 16px; }
        }
    </style>
</head>
<body>
    <div class="layout">
        <?php require __DIR__ . '/includes/user-sidebar.php'; ?>

        <main class="main-content">
            <header class="topbar">
                <div class="topbar-left">
                    <button class="sidebar-toggle" aria-label="Toggle sidebar">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="16" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
                    </button>
                    <h1 class="topbar-title">My Profile</h1>
                </div>
                <div class="topbar-actions">
                    <a href="notifications.php" class="notification-bell">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                        <?php if (Notification::unreadCount($user['id']) > 0): ?>
                            <span class="badge"><?= e(Notification::unreadCount($user['id'])) ?></span>
                        <?php endif; ?>
                    </a>
                    <div class="user-menu">
                        <div class="avatar"><?= strtoupper(substr($user['full_name'], 0, 1)) ?></div>
                        <span class="user-name"><?= e($user['full_name']) ?></span>
                        <div class="dropdown">
                            <a href="profile.php">Profile</a>
                            <a href="logout.php">Logout</a>
                        </div>
                    </div>
                </div>
            </header>

            <div class="content">
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?= e($error) ?></div>
                <?php endif; ?>
                <?php if ($success): ?>
                    <div class="alert alert-success"><?= e($success) ?></div>
                <?php endif; ?>

                <!-- ── Hero ── -->
                <div class="pf-hero">
                    <div class="pf-hero-av"><?= strtoupper(substr($user['full_name'], 0, 1)) ?></div>
                    <div class="pf-hero-info">
                        <div class="pf-hero-name"><?= e($user['full_name']) ?></div>
                        <div class="pf-hero-username">@<?= e($user['username']) ?></div>
                        <div class="pf-hero-pills">
                            <span class="pf-hero-pill">💰 <?= format_amount($user['total_earned'] ?? 0) ?> earned</span>
                            <span class="pf-hero-pill">👥 <?= e($user['total_referrals'] ?? 0) ?> referrals</span>
                            <span class="pf-hero-pill">📅 Since <?= date('M Y', strtotime($user['created_at'])) ?></span>
                            <?php if ($user['daily_checkin_streak'] > 0): ?>
                                <span class="pf-hero-pill">🔥 <?= e($user['daily_checkin_streak']) ?>-day streak</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="pf-hero-badge">
                        <?php if ($user['email_verified']): ?>
                            <div class="pf-verified-tag">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><polyline points="20 6 9 17 4 12"/></svg>
                                Verified
                            </div>
                        <?php else: ?>
                            <div class="pf-unverified-tag">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                                Unverified
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- ── Grid ── -->
                <div class="pf-grid">

                    <!-- Account Details -->
                    <div class="pf-card">
                        <div class="pf-card-hdr">
                            <div class="pf-card-hdr-ico" style="background:linear-gradient(135deg,#DBEAFE,#BFDBFE)">📋</div>
                            <h3>Account Details</h3>
                        </div>
                        <div class="pf-card-body">
                            <ul class="pf-info-list">
                                <li class="pf-info-item">
                                    <span class="pf-info-label">
                                        <span class="pf-info-label-ico" style="background:#EEF2FF">📧</span>Email
                                    </span>
                                    <span class="pf-info-value">
                                        <?= e($user['email']) ?>
                                        <span class="pf-badge <?= $user['email_verified'] ? 'verified' : 'unverified' ?>">
                                            <?= $user['email_verified'] ? '✓ Verified' : '⚠ Unverified' ?>
                                        </span>
                                    </span>
                                </li>
                                <li class="pf-info-item">
                                    <span class="pf-info-label">
                                        <span class="pf-info-label-ico" style="background:#F0FDF4">👤</span>Username
                                    </span>
                                    <span class="pf-info-value">@<?= e($user['username']) ?></span>
                                </li>
                                <li class="pf-info-item">
                                    <span class="pf-info-label">
                                        <span class="pf-info-label-ico" style="background:#FEF3C7">💰</span>Total Earned
                                    </span>
                                    <span class="pf-info-value"><?= format_amount($user['total_earned'] ?? 0) ?></span>
                                </li>
                                <li class="pf-info-item">
                                    <span class="pf-info-label">
                                        <span class="pf-info-label-ico" style="background:#DCFCE7">✅</span>Tasks Done
                                    </span>
                                    <span class="pf-info-value"><?= e($user['tasks_completed_today'] ?? 0) ?> today</span>
                                </li>
                                <li class="pf-info-item">
                                    <span class="pf-info-label">
                                        <span class="pf-info-label-ico" style="background:#EDE9FE">👥</span>Referrals
                                    </span>
                                    <span class="pf-info-value"><?= e($user['total_referrals'] ?? 0) ?></span>
                                </li>
                                <li class="pf-info-item">
                                    <span class="pf-info-label">
                                        <span class="pf-info-label-ico" style="background:#F1F5F9">📅</span>Member Since
                                    </span>
                                    <span class="pf-info-value"><?= date('M j, Y', strtotime($user['created_at'])) ?></span>
                                </li>
                                <li class="pf-info-item">
                                    <span class="pf-info-label">
                                        <span class="pf-info-label-ico" style="background:#F0FDF4">🔒</span>Status
                                    </span>
                                    <span class="pf-info-value">
                                        <span class="pf-badge <?= e($user['status']) ?>"><?= e(ucfirst($user['status'])) ?></span>
                                    </span>
                                </li>
                            </ul>
                        </div>
                    </div>

                    <!-- Update Profile -->
                    <div class="pf-card">
                        <div class="pf-card-hdr">
                            <div class="pf-card-hdr-ico" style="background:linear-gradient(135deg,#EDE9FE,#DDD6FE)">✏️</div>
                            <h3>Update Profile</h3>
                        </div>
                        <div class="pf-card-body">
                            <form method="POST">
                                <?= CSRF::field() ?>
                                <input type="hidden" name="update_profile" value="1">
                                <div class="pf-form-group">
                                    <label class="pf-form-label">
                                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                                        Full Name
                                    </label>
                                    <input type="text" name="full_name" class="pf-form-input"
                                           value="<?= e($user['full_name']) ?>" required>
                                </div>
                                <div class="pf-form-group">
                                    <label class="pf-form-label">
                                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
                                        Email Address
                                    </label>
                                    <input type="email" name="email" class="pf-form-input"
                                           value="<?= e($user['email']) ?>" required>
                                </div>
                                <div class="pf-form-group">
                                    <label class="pf-form-label">
                                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
                                        Referral Code
                                    </label>
                                    <input type="text" class="pf-form-input" readonly
                                           value="<?= e($user['referral_code']) ?>">
                                    <div class="pf-form-hint">This code cannot be changed.</div>
                                </div>
                                <button type="submit" class="pf-submit blue">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                                    Save Changes
                                </button>
                            </form>
                        </div>
                    </div>

                    <!-- Change Password -->
                    <div class="pf-card">
                        <div class="pf-card-hdr">
                            <div class="pf-card-hdr-ico" style="background:linear-gradient(135deg,#FEE2E2,#FECACA)">🔐</div>
                            <h3>Change Password</h3>
                        </div>
                        <div class="pf-card-body">
                            <form method="POST">
                                <?= CSRF::field() ?>
                                <input type="hidden" name="change_password" value="1">
                                <div class="pf-form-group">
                                    <label class="pf-form-label">
                                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                                        Current Password
                                    </label>
                                    <div class="pf-input-wrap">
                                        <input type="password" name="current_password" id="pw1"
                                               class="pf-form-input has-toggle" placeholder="Enter current password" required>
                                        <button type="button" class="pf-pw-toggle" onclick="togglePw('pw1',this)">👁</button>
                                    </div>
                                </div>
                                <div class="pf-form-group">
                                    <label class="pf-form-label">
                                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                                        New Password
                                    </label>
                                    <div class="pf-input-wrap">
                                        <input type="password" name="new_password" id="pw2"
                                               class="pf-form-input has-toggle" placeholder="Min. 6 characters" required>
                                        <button type="button" class="pf-pw-toggle" onclick="togglePw('pw2',this)">👁</button>
                                    </div>
                                </div>
                                <div class="pf-form-group">
                                    <label class="pf-form-label">
                                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                                        Confirm Password
                                    </label>
                                    <div class="pf-input-wrap">
                                        <input type="password" name="confirm_password" id="pw3"
                                               class="pf-form-input has-toggle" placeholder="Re-enter new password" required>
                                        <button type="button" class="pf-pw-toggle" onclick="togglePw('pw3',this)">👁</button>
                                    </div>
                                </div>
                                <button type="submit" class="pf-submit red">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                                    Change Password
                                </button>
                            </form>
                        </div>
                    </div>

                    <!-- Referral Link -->
                    <div class="pf-card">
                        <div class="pf-card-hdr">
                            <div class="pf-card-hdr-ico" style="background:linear-gradient(135deg,#CCFBF1,#99F6E4)">🔗</div>
                            <h3>Your Referral Link</h3>
                        </div>
                        <div class="pf-card-body">
                            <div class="pf-ref-wrap">
                                <input type="text" value="<?= e($referralLink) ?>" readonly
                                       class="pf-ref-input" id="profileRefLink">
                                <button type="button" class="pf-ref-copy" id="refCopyBtn" onclick="copyProfileLink()">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
                                    Copy
                                </button>
                            </div>
                            <div class="pf-form-hint" style="margin-top:8px;">Share this link to earn commission when friends sign up and earn.</div>
                            <div class="pf-ref-share">
                                <a href="https://wa.me/?text=<?= urlencode('Join IncomePilo and start earning! ' . $referralLink) ?>"
                                   target="_blank" class="pf-ref-share-btn">
                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="currentColor"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
                                    WhatsApp
                                </a>
                                <a href="https://t.me/share/url?url=<?= urlencode($referralLink) ?>&text=<?= urlencode('Join IncomePilo and start earning!') ?>"
                                   target="_blank" class="pf-ref-share-btn">
                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="currentColor"><path d="M22 2L11 13M22 2L15 22l-4-9-9-4 20-7z"/></svg>
                                    Telegram
                                </a>
                                <a href="https://twitter.com/intent/tweet?text=<?= urlencode('Join IncomePilo and start earning! ') ?>&url=<?= urlencode($referralLink) ?>"
                                   target="_blank" class="pf-ref-share-btn">
                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="currentColor"><path d="M22 4s-.7 2.1-2 3.4c1.6 10-9.4 17.3-18 11.6 2.2.1 4.4-.6 6-2C3 15.5.5 9.6 3 5c2.2 2.6 5.6 4.1 9 4-.9-4.2 4-6.6 7-3.8 1.1 0 3-1.2 3-1.2z"/></svg>
                                    Twitter
                                </a>
                            </div>
                        </div>
                    </div>

                </div><!-- end pf-grid -->
            </div>
        </main>
    </div>

    <script src="../assets/js/app.js?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'] . '/IncomePilo/assets/js/app.js') ?>"></script>
    <script>
    function copyProfileLink() {
        const val = document.getElementById('profileRefLink').value;
        const btn = document.getElementById('refCopyBtn');
        navigator.clipboard.writeText(val).then(() => {
            btn.innerHTML = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><polyline points="20 6 9 17 4 12"/></svg> Copied!';
            btn.style.background = 'linear-gradient(135deg,#059669,#10B981)';
            setTimeout(() => {
                btn.innerHTML = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg> Copy';
                btn.style.background = '';
            }, 2500);
        }).catch(() => {
            document.getElementById('profileRefLink').select();
            document.execCommand('copy');
        });
    }

    function togglePw(id, btn) {
        const input = document.getElementById(id);
        const isHidden = input.type === 'password';
        input.type = isHidden ? 'text' : 'password';
        btn.textContent = isHidden ? '🙈' : '👁';
    }
    </script>
</body>
</html>
