<?php
require_once '../core/bootstrap.php';
Session::start();
Auth::requireLogin();

$db = Database::getInstance();
$user = Auth::user();

$referralCode = $user['referral_code'] ?? substr(md5($user['id']), 0, 8);
$referralLink = site_url("pages/register.php?ref=" . $referralCode);

$totalReferrals = $user['total_referrals'] ?? 0;
$activeReferrals = $user['active_referrals'] ?? 0;
$referralEarnings = $user['referral_earned'] ?? 0;

$referredUsers = $db->query("
    SELECT u.username, u.created_at as joined_date, u.status, u.email_verified
    FROM users u
    WHERE u.referred_by = ?
    ORDER BY u.created_at DESC", [$user['id']])->fetchAll();

$commissionRate = Settings::get('referral_commission_percent') ?? 10;
$referralBonus = Settings::get('referral_bonus') ?? 200;
$maxReferralReward = Settings::get('max_referral_reward') ?? 50000;

$currentPage = 'referrals';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Referrals - IncomePilo</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'] . '/IncomePilo/assets/css/style.css') ?>">
    <link rel="stylesheet" href="../assets/css/dashboard.css?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'] . '/IncomePilo/assets/css/dashboard.css') ?>">
    <style>
        /* ── Referrals page enhancements ── */

        /* Hero */
        .ref-hero {
            background: linear-gradient(135deg, #312E81 0%, #4F46E5 45%, #7C3AED 75%, #BE185D 100%);
            border-radius: var(--radius-xl); padding: 40px 36px 36px;
            color: #fff; position: relative; overflow: hidden;
            margin-bottom: 24px;
            box-shadow: 0 20px 50px -10px rgba(79,70,229,0.5);
        }
        .ref-hero::before {
            content: ""; position: absolute; top: -70px; right: -70px;
            width: 280px; height: 280px; border-radius: 50%;
            background: rgba(255,255,255,0.07); pointer-events: none;
        }
        .ref-hero::after {
            content: ""; position: absolute; bottom: -60px; left: -40px;
            width: 200px; height: 200px; border-radius: 50%;
            background: rgba(255,255,255,0.04); pointer-events: none;
        }
        .ref-hero-top {
            display: flex; align-items: flex-start; justify-content: space-between;
            gap: 20px; flex-wrap: wrap; margin-bottom: 24px;
            position: relative; z-index: 1;
        }
        .ref-hero-badge {
            display: inline-flex; align-items: center; gap: 7px;
            padding: 6px 14px; background: rgba(255,255,255,0.15);
            border-radius: 20px; font-size: 12px; font-weight: 700;
            border: 1px solid rgba(255,255,255,0.2); margin-bottom: 10px;
            backdrop-filter: blur(6px);
        }
        .ref-hero-badge .dot { width: 7px; height: 7px; border-radius: 50%; background: #6EE7B7; }
        .ref-hero h2 {
            font-size: 28px; font-weight: 900; margin-bottom: 8px;
            text-shadow: 0 2px 10px rgba(0,0,0,0.2); line-height: 1.2;
        }
        .ref-hero p {
            font-size: 14px; opacity: 0.82; line-height: 1.6; max-width: 480px; margin: 0;
        }
        .ref-hero-pills {
            display: flex; gap: 12px; flex-wrap: wrap;
            position: relative; z-index: 1;
        }
        .ref-hero-pill {
            padding: 14px 20px; background: rgba(255,255,255,0.13);
            border-radius: 14px; backdrop-filter: blur(6px);
            border: 1px solid rgba(255,255,255,0.18); min-width: 110px;
            transition: background 0.2s;
        }
        .ref-hero-pill:hover { background: rgba(255,255,255,0.22); }
        .ref-hero-pill-label {
            font-size: 11px; font-weight: 700; opacity: 0.65;
            text-transform: uppercase; letter-spacing: 0.8px; display: block; margin-bottom: 4px;
        }
        .ref-hero-pill-value { font-size: 22px; font-weight: 900; }

        /* Link box */
        .ref-link-box {
            background: rgba(255,255,255,0.1); border: 1.5px solid rgba(255,255,255,0.22);
            border-radius: 14px; padding: 20px 22px; margin-top: 24px;
            position: relative; z-index: 1; backdrop-filter: blur(6px);
        }
        .ref-link-label {
            font-size: 11px; font-weight: 700; opacity: 0.65;
            text-transform: uppercase; letter-spacing: 1px; margin-bottom: 10px; display: block;
        }
        .ref-link-row {
            display: flex; gap: 10px; align-items: stretch;
        }
        .ref-link-input {
            flex: 1; padding: 13px 16px; border: 1.5px solid rgba(255,255,255,0.3);
            border-radius: 10px; background: rgba(255,255,255,0.12);
            color: #fff; font-size: 13px; font-weight: 600; outline: none;
            min-width: 0; transition: border-color 0.2s;
        }
        .ref-link-input:focus { border-color: rgba(255,255,255,0.6); }
        .ref-copy-btn {
            display: inline-flex; align-items: center; gap: 7px;
            padding: 13px 22px; border: none; border-radius: 10px;
            background: #fff; color: var(--primary); font-size: 13px; font-weight: 800;
            cursor: pointer; white-space: nowrap; transition: all 0.2s;
            box-shadow: 0 4px 14px -2px rgba(0,0,0,0.2);
        }
        .ref-copy-btn:hover { transform: translateY(-2px); box-shadow: 0 8px 20px -4px rgba(0,0,0,0.25); }
        .ref-copy-btn:active { transform: translateY(0); }

        /* Share buttons */
        .ref-share-row {
            display: flex; gap: 8px; margin-top: 14px; flex-wrap: wrap;
            position: relative; z-index: 1;
        }
        .ref-share-btn {
            display: inline-flex; align-items: center; gap: 7px;
            padding: 10px 16px; border-radius: 10px; border: 1.5px solid rgba(255,255,255,0.25);
            background: rgba(255,255,255,0.1); color: #fff; font-size: 13px;
            font-weight: 700; cursor: pointer; transition: all 0.2s; white-space: nowrap;
            backdrop-filter: blur(4px);
        }
        .ref-share-btn:hover { background: rgba(255,255,255,0.25); border-color: rgba(255,255,255,0.5); transform: translateY(-2px); }
        .ref-share-btn.fb:hover  { background: rgba(24,119,242,0.4); border-color: #1877F2; }
        .ref-share-btn.tw:hover  { background: rgba(29,161,242,0.4); border-color: #1DA1F2; }
        .ref-share-btn.wa:hover  { background: rgba(37,211,102,0.4); border-color: #25D366; }
        .ref-share-btn.tg:hover  { background: rgba(0,136,204,0.4);  border-color: #0088CC; }

        /* Stat cards */
        .ref-stats {
            display: grid; grid-template-columns: repeat(3,1fr); gap: 16px; margin-bottom: 24px;
        }
        .ref-stat {
            background: var(--card-bg); border-radius: var(--radius-lg);
            padding: 22px 20px; box-shadow: var(--shadow); border: 1px solid var(--border);
            display: flex; flex-direction: column; gap: 12px;
            transition: all 0.25s ease; position: relative; overflow: hidden;
        }
        .ref-stat:hover { transform: translateY(-3px); box-shadow: var(--shadow-lg); }
        .ref-stat-top { display: flex; align-items: center; justify-content: space-between; }
        .ref-stat-icon {
            width: 46px; height: 46px; border-radius: 13px;
            display: grid; place-items: center; font-size: 20px;
        }
        .ref-stat-icon.purple { background: linear-gradient(135deg, #EDE9FE, #DDD6FE); }
        .ref-stat-icon.green  { background: linear-gradient(135deg, #DCFCE7, #BBF7D0); }
        .ref-stat-icon.amber  { background: linear-gradient(135deg, #FEF3C7, #FDE68A); }
        .ref-stat-trend {
            font-size: 11px; font-weight: 700; padding: 3px 9px;
            border-radius: 20px; background: var(--gray-100); color: var(--gray-500);
        }
        .ref-stat-value { font-size: 26px; font-weight: 900; color: var(--gray-900); line-height: 1; }
        .ref-stat-label {
            font-size: 12px; font-weight: 600; color: var(--gray-500);
            text-transform: uppercase; letter-spacing: 0.5px;
        }
        .ref-stat-bar { height: 4px; background: var(--gray-100); border-radius: 2px; overflow: hidden; }
        .ref-stat-bar-fill { height: 100%; border-radius: 2px; }
        .ref-stat-bar-fill.purple { background: linear-gradient(90deg, #8B5CF6, #A78BFA); }
        .ref-stat-bar-fill.green  { background: linear-gradient(90deg, #22C55E, #4ADE80); }
        .ref-stat-bar-fill.amber  { background: linear-gradient(90deg, #F59E0B, #FCD34D); }

        /* How it works */
        .ref-how {
            background: var(--card-bg); border-radius: var(--radius-lg);
            box-shadow: var(--shadow); border: 1px solid var(--border);
            padding: 24px 26px; margin-bottom: 24px;
        }
        .ref-how-title {
            font-size: 15px; font-weight: 800; color: var(--gray-800);
            margin-bottom: 20px; display: flex; align-items: center; gap: 8px;
        }
        .ref-how-steps {
            display: grid; grid-template-columns: repeat(3,1fr); gap: 16px;
        }
        .ref-how-step {
            display: flex; flex-direction: column; align-items: center;
            text-align: center; gap: 10px; padding: 16px 12px;
            border-radius: 12px; background: var(--gray-50);
            border: 1px solid var(--border); transition: all 0.2s;
        }
        .ref-how-step:hover { background: #F5F3FF; border-color: #DDD6FE; transform: translateY(-2px); }
        .ref-how-num {
            width: 32px; height: 32px; border-radius: 50%; flex-shrink: 0;
            background: linear-gradient(135deg, #4F46E5, #7C3AED);
            color: #fff; font-size: 13px; font-weight: 800;
            display: grid; place-items: center;
            box-shadow: 0 4px 12px -2px rgba(79,70,229,0.4);
        }
        .ref-how-ico { font-size: 28px; }
        .ref-how-text strong { display: block; font-size: 13px; font-weight: 800; color: var(--gray-800); margin-bottom: 4px; }
        .ref-how-text small  { font-size: 12px; color: var(--gray-500); line-height: 1.4; }

        /* Commission card */
        .ref-commission {
            display: flex; align-items: flex-start; gap: 16px;
            background: linear-gradient(135deg, #ECFDF5, #D1FAE5);
            border: 1.5px solid #6EE7B7; border-radius: var(--radius-lg);
            padding: 20px 22px; margin-bottom: 24px;
        }
        .ref-commission-ico {
            width: 48px; height: 48px; border-radius: 12px; flex-shrink: 0;
            background: linear-gradient(135deg, #059669, #10B981);
            display: grid; place-items: center; font-size: 22px;
            box-shadow: 0 4px 14px -4px rgba(5,150,105,0.5);
        }
        .ref-commission-body h4 { font-size: 15px; font-weight: 800; color: #064E3B; margin-bottom: 4px; }
        .ref-commission-body p  { font-size: 13px; color: #047857; margin: 0; line-height: 1.6; }
        .ref-commission-body strong { font-weight: 800; color: #065F46; }
        .ref-commission-pills { display: flex; gap: 8px; flex-wrap: wrap; margin-top: 12px; }
        .ref-commission-pill {
            padding: 5px 13px; border-radius: 20px; font-size: 12px; font-weight: 700;
            background: rgba(5,150,105,0.12); color: #065F46;
            border: 1px solid rgba(5,150,105,0.2);
        }

        /* Users list card */
        .ref-users-card {
            background: var(--card-bg); border-radius: var(--radius-lg);
            box-shadow: var(--shadow); border: 1px solid var(--border);
            overflow: hidden; margin-bottom: 24px;
        }
        .ref-users-hdr {
            padding: 18px 22px; border-bottom: 1px solid var(--border);
            display: flex; align-items: center; justify-content: space-between;
            background: var(--gray-50);
        }
        .ref-users-hdr-left { display: flex; align-items: center; gap: 10px; }
        .ref-users-hdr-ico {
            width: 36px; height: 36px; border-radius: 10px;
            background: linear-gradient(135deg, #EDE9FE, #DDD6FE);
            display: grid; place-items: center; font-size: 16px;
        }
        .ref-users-hdr h3 { font-size: 15px; font-weight: 800; color: var(--gray-800); }
        .ref-users-count {
            padding: 4px 13px; border-radius: 20px;
            background: linear-gradient(135deg, #EDE9FE, #DDD6FE);
            font-size: 12px; font-weight: 700; color: #5B21B6;
            border: 1px solid #DDD6FE;
        }
        .ref-user-item {
            display: flex; align-items: center; gap: 13px;
            padding: 14px 22px; border-bottom: 1px solid var(--gray-100);
            transition: background 0.15s; position: relative;
        }
        .ref-user-item:last-child { border-bottom: none; }
        .ref-user-item:hover { background: #FAFAFA; }
        .ref-user-item::before {
            content: ""; position: absolute; left: 0; top: 25%; bottom: 25%;
            width: 3px; border-radius: 0 3px 3px 0;
            background: var(--primary); opacity: 0; transition: opacity 0.15s;
        }
        .ref-user-item:hover::before { opacity: 1; }
        .ref-user-av {
            width: 42px; height: 42px; border-radius: 12px; flex-shrink: 0;
            background: linear-gradient(135deg, #4F46E5, #7C3AED);
            display: grid; place-items: center;
            font-size: 16px; font-weight: 800; color: #fff;
            box-shadow: 0 4px 12px -3px rgba(79,70,229,0.4);
        }
        .ref-user-info { flex: 1; min-width: 0; }
        .ref-user-name { font-size: 14px; font-weight: 700; color: var(--gray-800); }
        .ref-user-meta { font-size: 12px; color: var(--gray-400); font-weight: 600; margin-top: 2px; }
        .ref-user-status {
            padding: 4px 11px; border-radius: 7px; font-size: 11px; font-weight: 700;
            text-transform: uppercase; letter-spacing: 0.4px; display: flex; align-items: center; gap: 5px;
        }
        .ref-user-status::before { content: ""; width: 6px; height: 6px; border-radius: 50%; }
        .ref-user-status.active    { background: #DCFCE7; color: #166534; }
        .ref-user-status.active::before    { background: #22C55E; }
        .ref-user-status.suspended { background: #FEF3C7; color: #92400E; }
        .ref-user-status.suspended::before { background: #F59E0B; }
        .ref-user-status.banned    { background: #FEE2E2; color: #991B1B; }
        .ref-user-status.banned::before    { background: #EF4444; }
        .ref-users-empty {
            text-align: center; padding: 56px 24px;
        }
        .ref-users-empty .emp-ico {
            width: 72px; height: 72px; border-radius: 20px; margin: 0 auto 16px;
            background: linear-gradient(135deg, #EDE9FE, #DDD6FE);
            display: grid; place-items: center; font-size: 32px;
        }
        .ref-users-empty h4 { font-size: 16px; font-weight: 800; color: var(--gray-700); margin-bottom: 6px; }
        .ref-users-empty p  { font-size: 13px; color: var(--gray-400); }

        /* Responsive */
        @media (max-width: 900px) {
            .ref-how-steps { grid-template-columns: 1fr 1fr 1fr; }
            .ref-stats { grid-template-columns: repeat(3,1fr); }
        }
        @media (max-width: 640px) {
            .ref-hero { padding: 26px 20px 24px; }
            .ref-hero h2 { font-size: 22px; }
            .ref-hero-pills { gap: 8px; }
            .ref-hero-pill { padding: 11px 14px; min-width: 90px; }
            .ref-hero-pill-value { font-size: 18px; }
            .ref-link-row { flex-direction: column; }
            .ref-copy-btn { width: 100%; justify-content: center; }
            .ref-share-row { gap: 6px; }
            .ref-share-btn { flex: 1; justify-content: center; padding: 10px 8px; font-size: 12px; }
            .ref-stats { grid-template-columns: 1fr 1fr; gap: 10px; }
            .ref-stats .ref-stat:last-child { grid-column: span 2; }
            .ref-how-steps { grid-template-columns: 1fr; gap: 10px; }
            .ref-how-step { flex-direction: row; text-align: left; align-items: flex-start; }
            .ref-commission { flex-direction: column; gap: 12px; }
            .ref-user-item { padding: 12px 16px; }
            .ref-users-hdr { padding: 14px 16px; }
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
                    <h1 class="topbar-title">Referral Center</h1>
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
                <?php flash(); ?>

                <!-- ── Hero ── -->
                <div class="ref-hero">
                    <div class="ref-hero-top">
                        <div>
                            <div class="ref-hero-badge"><span class="dot"></span> Referral Program</div>
                            <h2>Invite Friends, Earn Together!</h2>
                            <p>Share your link and earn <strong><?= e($commissionRate) ?>%</strong> commission on every earning your referrals make, plus a <strong><?= format_amount($referralBonus) ?></strong> signup bonus per referral.</p>
                        </div>
                    </div>

                    <!-- Stats pills -->
                    <div class="ref-hero-pills">
                        <div class="ref-hero-pill">
                            <span class="ref-hero-pill-label">👥 Total</span>
                            <span class="ref-hero-pill-value"><?= e($totalReferrals) ?></span>
                        </div>
                        <div class="ref-hero-pill">
                            <span class="ref-hero-pill-label">✅ Active</span>
                            <span class="ref-hero-pill-value"><?= e($activeReferrals) ?></span>
                        </div>
                        <div class="ref-hero-pill">
                            <span class="ref-hero-pill-label">💰 Earned</span>
                            <span class="ref-hero-pill-value"><?= format_amount($referralEarnings) ?></span>
                        </div>
                    </div>

                    <!-- Link box -->
                    <div class="ref-link-box">
                        <span class="ref-link-label">🔗 Your Referral Link</span>
                        <div class="ref-link-row">
                            <input type="text" value="<?= e($referralLink) ?>" readonly
                                   class="ref-link-input" id="referralLink">
                            <button type="button" class="ref-copy-btn" id="copyBtn" onclick="copyReferralLink()">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
                                Copy Link
                            </button>
                        </div>
                        <div class="ref-share-row">
                            <button class="ref-share-btn fb" onclick="shareOnFacebook()">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/></svg>
                                Facebook
                            </button>
                            <button class="ref-share-btn tw" onclick="shareOnTwitter()">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M22 4s-.7 2.1-2 3.4c1.6 10-9.4 17.3-18 11.6 2.2.1 4.4-.6 6-2C3 15.5.5 9.6 3 5c2.2 2.6 5.6 4.1 9 4-.9-4.2 4-6.6 7-3.8 1.1 0 3-1.2 3-1.2z"/></svg>
                                Twitter
                            </button>
                            <button class="ref-share-btn wa" onclick="shareOnWhatsApp()">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
                                WhatsApp
                            </button>
                            <button class="ref-share-btn tg" onclick="shareOnTelegram()">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M22 2L11 13M22 2L15 22l-4-9-9-4 20-7z"/></svg>
                                Telegram
                            </button>
                        </div>
                    </div>
                </div>

                <!-- ── Stat Cards ── -->
                <div class="ref-stats">
                    <div class="ref-stat">
                        <div class="ref-stat-top">
                            <div class="ref-stat-icon purple">👥</div>
                            <span class="ref-stat-trend">All time</span>
                        </div>
                        <div>
                            <div class="ref-stat-value"><?= e($totalReferrals) ?></div>
                            <div class="ref-stat-label">Total Referrals</div>
                        </div>
                        <div class="ref-stat-bar"><div class="ref-stat-bar-fill purple" style="width:<?= min(100,max(5,$totalReferrals*10)) ?>%"></div></div>
                    </div>
                    <div class="ref-stat">
                        <div class="ref-stat-top">
                            <div class="ref-stat-icon green">✅</div>
                            <span class="ref-stat-trend">Earning</span>
                        </div>
                        <div>
                            <div class="ref-stat-value"><?= e($activeReferrals) ?></div>
                            <div class="ref-stat-label">Active Referrals</div>
                        </div>
                        <div class="ref-stat-bar"><div class="ref-stat-bar-fill green" style="width:<?= $totalReferrals>0 ? min(100,round($activeReferrals/$totalReferrals*100)) : 5 ?>%"></div></div>
                    </div>
                    <div class="ref-stat">
                        <div class="ref-stat-top">
                            <div class="ref-stat-icon amber">💰</div>
                            <span class="ref-stat-trend">Credited</span>
                        </div>
                        <div>
                            <div class="ref-stat-value"><?= format_amount($referralEarnings) ?></div>
                            <div class="ref-stat-label">Total Earned</div>
                        </div>
                        <div class="ref-stat-bar"><div class="ref-stat-bar-fill amber" style="width:<?= $maxReferralReward>0 ? min(100,round($referralEarnings/$maxReferralReward*100)) : 5 ?>%"></div></div>
                    </div>
                </div>

                <!-- ── How it works ── -->
                <div class="ref-how">
                    <div class="ref-how-title">⚡ How It Works</div>
                    <div class="ref-how-steps">
                        <div class="ref-how-step">
                            <div class="ref-how-num">1</div>
                            <div class="ref-how-ico">🔗</div>
                            <div class="ref-how-text">
                                <strong>Share Your Link</strong>
                                <small>Copy your unique referral link and share it with friends.</small>
                            </div>
                        </div>
                        <div class="ref-how-step">
                            <div class="ref-how-num">2</div>
                            <div class="ref-how-ico">📝</div>
                            <div class="ref-how-text">
                                <strong>They Sign Up</strong>
                                <small>Friends register using your link and get a welcome bonus.</small>
                            </div>
                        </div>
                        <div class="ref-how-step">
                            <div class="ref-how-num">3</div>
                            <div class="ref-how-ico">💸</div>
                            <div class="ref-how-text">
                                <strong>You Earn <?= e($commissionRate) ?>%</strong>
                                <small>Earn commission automatically on every task they complete.</small>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ── Commission Info ── -->
                <div class="ref-commission">
                    <div class="ref-commission-ico">💡</div>
                    <div class="ref-commission-body">
                        <h4>Commission Structure</h4>
                        <p>You earn <strong><?= e($commissionRate) ?>%</strong> commission on every earning your referred users make, automatically credited to your wallet. Max lifetime reward per referral: <strong><?= format_amount($maxReferralReward) ?></strong>.</p>
                        <div class="ref-commission-pills">
                            <span class="ref-commission-pill">✅ Instant Credit</span>
                            <span class="ref-commission-pill">♾ No Expiry</span>
                            <span class="ref-commission-pill">🎁 +<?= format_amount($referralBonus) ?> Signup Bonus</span>
                        </div>
                    </div>
                </div>

                <!-- ── Referred Users ── -->
                <div class="ref-users-card">
                    <div class="ref-users-hdr">
                        <div class="ref-users-hdr-left">
                            <div class="ref-users-hdr-ico">👥</div>
                            <h3>Your Referrals</h3>
                        </div>
                        <span class="ref-users-count"><?= e(count($referredUsers)) ?> users</span>
                    </div>

                    <?php if (empty($referredUsers)): ?>
                        <div class="ref-users-empty">
                            <div class="emp-ico">👥</div>
                            <h4>No Referrals Yet</h4>
                            <p>Share your link above to start earning commissions!</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($referredUsers as $ref): ?>
                            <div class="ref-user-item">
                                <div class="ref-user-av">
                                    <?= strtoupper(substr($ref['username'], 0, 1)) ?>
                                </div>
                                <div class="ref-user-info">
                                    <div class="ref-user-name"><?= e($ref['username']) ?></div>
                                    <div class="ref-user-meta">Joined <?= time_ago($ref['joined_date']) ?><?= $ref['email_verified'] ? ' · ✉ Verified' : '' ?></div>
                                </div>
                                <span class="ref-user-status <?= e($ref['status']) ?>">
                                    <?= e(ucfirst($ref['status'])) ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

            </div>
        </main>
    </div>

    <script src="../assets/js/app.js?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'] . '/IncomePilo/assets/js/app.js') ?>"></script>
    <script>
    function copyReferralLink() {
        const val = document.getElementById('referralLink').value;
        const btn = document.getElementById('copyBtn');
        navigator.clipboard.writeText(val).then(() => {
            btn.innerHTML = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><polyline points="20 6 9 17 4 12"/></svg> Copied!';
            btn.style.background = '#059669';
            btn.style.color = '#fff';
            setTimeout(() => {
                btn.innerHTML = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg> Copy Link';
                btn.style.background = '';
                btn.style.color = '';
            }, 2500);
        }).catch(() => {
            document.getElementById('referralLink').select();
            document.execCommand('copy');
        });
    }

    function shareOnFacebook() {
        const url = encodeURIComponent(document.getElementById('referralLink').value);
        window.open('https://www.facebook.com/sharer/sharer.php?u=' + url, '_blank');
    }
    function shareOnTwitter() {
        const url  = encodeURIComponent(document.getElementById('referralLink').value);
        const text = encodeURIComponent('Join IncomePilo and start earning! 💰');
        window.open('https://twitter.com/intent/tweet?text=' + text + '&url=' + url, '_blank');
    }
    function shareOnWhatsApp() {
        const link = document.getElementById('referralLink').value;
        window.open('https://wa.me/?text=' + encodeURIComponent('Join IncomePilo and start earning! 💰 ' + link), '_blank');
    }
    function shareOnTelegram() {
        const link = document.getElementById('referralLink').value;
        window.open('https://t.me/share/url?url=' + encodeURIComponent(link) + '&text=' + encodeURIComponent('Join IncomePilo and start earning! 💰'), '_blank');
    }
    </script>
</body>
</html>
