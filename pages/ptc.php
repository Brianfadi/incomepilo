<?php
require_once '../core/bootstrap.php';
Session::start();
Auth::requireLogin();

$db = Database::getInstance();
$user = Auth::user();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['complete_ad'])) {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!CSRF::verify($csrfToken)) {
        flash('error', 'Invalid CSRF token');
        redirect('ptc.php');
    }

    $adId          = $_POST['ad_id'] ?? null;
    $captchaAnswer = $_POST['captcha_answer'] ?? null;
    $expectedAnswer = $_POST['expected_answer'] ?? null;

    if ($captchaAnswer != $expectedAnswer) {
        flash('error', 'Incorrect captcha answer. Please try again.');
        redirect('ptc.php');
    }

    $ad = $db->query("SELECT * FROM ptc_ads WHERE id = ? AND status = 'active'", [$adId])->fetch();
    if (!$ad) {
        flash('error', 'Ad not found or no longer available.');
        redirect('ptc.php');
    }

    $clickCount = $db->query(
        "SELECT COUNT(*) as count FROM ptc_clicks WHERE ad_id = ? AND user_id = ? AND DATE(clicked_at) = CURDATE()",
        [$adId, $user['id']]
    )->fetch()['count'] ?? 0;

    if ($clickCount >= ($ad['max_clicks_per_user'] ?? 1)) {
        flash('error', 'You have already viewed this ad the maximum number of times today.');
        redirect('ptc.php');
    }

    $db->query(
        "INSERT INTO ptc_clicks (ad_id, user_id) VALUES (?, ?)",
        [$adId, $user['id']]
    );

    Wallet::credit($user['id'], $ad['reward'], 'task_earning', 'PTC Ad Viewed: ' . $ad['title']);
    flash('success', 'You earned ' . format_amount($ad['reward']) . ' for viewing the ad!');
    redirect('ptc.php');
}

$ads = $db->query(
    "SELECT p.*,
        (SELECT COUNT(*) FROM ptc_clicks WHERE ad_id = p.id AND user_id = ? AND DATE(clicked_at) = CURDATE()) as user_clicks_today
     FROM ptc_ads p WHERE p.status = 'active' ORDER BY p.reward DESC, p.created_at DESC",
    [$user['id']]
)->fetchAll();

$unreadCount = Notification::unreadCount($user['id']);

// Hero stats
$totalAds      = count($ads);
$availableAds  = 0; $viewedToday = 0; $totalPtcEarned = 0;
foreach ($ads as $a) {
    $max = $a['max_clicks_per_user'] ?? 1;
    if ($a['user_clicks_today'] < $max) $availableAds++;
    else $viewedToday++;
}
$totalPtcEarned = $db->query(
    "SELECT COALESCE(SUM(t.amount),0) as s FROM transactions t WHERE t.user_id = ? AND t.type = 'task_earning' AND t.description LIKE 'PTC Ad Viewed%'",
    [$user['id']]
)->fetch()['s'] ?? 0;

// Pastel gradient palettes for ad card banners (cycles by id)
$bannerPalettes = [
    ['#667eea','#764ba2'], ['#f093fb','#f5576c'], ['#4facfe','#00f2fe'],
    ['#43e97b','#38f9d7'], ['#fa709a','#fee140'], ['#a18cd1','#fbc2eb'],
    ['#fccb90','#d57eeb'], ['#84fab0','#8fd3f4'],
];

$currentPage = 'ptc';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PTC Ads - IncomePilo</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'] . '/IncomePilo/assets/css/style.css') ?>">
    <link rel="stylesheet" href="../assets/css/dashboard.css?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'] . '/IncomePilo/assets/css/dashboard.css') ?>">
    <style>
    /* ── PTC Hero ── */
    .ptc-hero {
        background: linear-gradient(135deg, #0f172a 0%, #1a1046 45%, #0f172a 100%);
        border-radius: var(--radius-xl);
        padding: 32px 36px;
        margin-bottom: 24px;
        display: flex; align-items: center; justify-content: space-between;
        gap: 24px; position: relative; overflow: hidden;
    }
    .ptc-hero::before {
        content: '';
        position: absolute; inset: 0; pointer-events: none;
        background:
            radial-gradient(ellipse at 10% 70%, rgba(59,130,246,0.2) 0%, transparent 55%),
            radial-gradient(ellipse at 90% 20%, rgba(168,85,247,0.15) 0%, transparent 55%);
    }
    .ptc-hero-deco {
        position: absolute; right: -10px; top: -10px;
        font-size: 170px; opacity: 0.04; line-height: 1;
        pointer-events: none; user-select: none;
    }
    .ptc-hero-left { position: relative; z-index: 2; }
    .ptc-hero-eyebrow {
        display: inline-flex; align-items: center; gap: 6px;
        background: rgba(59,130,246,0.2); border: 1px solid rgba(59,130,246,0.35);
        color: #93c5fd; font-size: 11px; font-weight: 700;
        text-transform: uppercase; letter-spacing: 1.5px;
        padding: 4px 12px; border-radius: 20px; margin-bottom: 12px;
    }
    .ptc-hero-title {
        font-size: 28px; font-weight: 900; color: #fff;
        line-height: 1.15; margin-bottom: 6px;
    }
    .ptc-hero-title span { color: #60a5fa; }
    .ptc-hero-sub { font-size: 14px; color: rgba(255,255,255,0.5); }

    .ptc-hero-stats {
        display: flex; gap: 16px; position: relative; z-index: 2;
        flex-shrink: 0; flex-wrap: wrap;
    }
    .ptc-hero-stat {
        background: rgba(255,255,255,0.06);
        border: 1px solid rgba(255,255,255,0.1);
        border-radius: 14px; padding: 16px 20px; text-align: center; min-width: 90px;
        backdrop-filter: blur(8px);
        transition: background 0.2s;
    }
    .ptc-hero-stat:hover { background: rgba(255,255,255,0.1); }
    .ptc-hero-stat-value {
        font-size: 22px; font-weight: 900; color: #fff; line-height: 1;
    }
    .ptc-hero-stat-value.blue   { color: #60a5fa; }
    .ptc-hero-stat-value.green  { color: #4ade80; }
    .ptc-hero-stat-value.purple { color: #c084fc; }
    .ptc-hero-stat-label {
        font-size: 10px; font-weight: 700; text-transform: uppercase;
        letter-spacing: 0.8px; color: rgba(255,255,255,0.4); margin-top: 4px;
    }

    /* ── Ads Grid ── */
    .ptc-ads-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
        gap: 20px;
    }

    /* ── Ad Card ── */
    .ptc-ad-card {
        background: var(--card-bg);
        border: 1px solid var(--border);
        border-radius: var(--radius-lg);
        box-shadow: var(--shadow);
        overflow: hidden;
        display: flex; flex-direction: column;
        transition: transform 0.22s ease, box-shadow 0.22s ease;
    }
    .ptc-ad-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 12px 32px -8px rgba(59,130,246,0.18), var(--shadow-lg);
    }
    .ptc-ad-card.viewed { opacity: 0.7; }
    .ptc-ad-card.viewed:hover { transform: none; box-shadow: var(--shadow); }

    /* Banner */
    .ptc-ad-banner {
        height: 130px; position: relative;
        display: flex; align-items: center; justify-content: center;
        overflow: hidden;
    }
    .ptc-ad-banner-bg {
        position: absolute; inset: 0;
    }
    .ptc-ad-banner-icon {
        position: relative; z-index: 2;
        width: 60px; height: 60px; border-radius: 50%;
        background: rgba(255,255,255,0.18);
        border: 2px solid rgba(255,255,255,0.3);
        display: flex; align-items: center; justify-content: center;
        font-size: 28px;
        backdrop-filter: blur(8px);
        box-shadow: 0 4px 20px rgba(0,0,0,0.2);
        transition: transform 0.2s;
    }
    .ptc-ad-card:hover .ptc-ad-banner-icon { transform: scale(1.1); }

    .ptc-viewed-badge {
        position: absolute; top: 12px; right: 12px; z-index: 3;
        background: rgba(34,197,94,0.9); color: #fff;
        font-size: 10px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.8px;
        padding: 4px 10px; border-radius: 20px;
        backdrop-filter: blur(4px);
    }
    .ptc-reward-float {
        position: absolute; bottom: 10px; left: 12px; z-index: 3;
        background: rgba(0,0,0,0.45); color: #fff;
        font-size: 13px; font-weight: 900;
        padding: 4px 12px; border-radius: 20px;
        backdrop-filter: blur(6px);
    }

    /* Body */
    .ptc-ad-body { padding: 18px 20px; flex: 1; display: flex; flex-direction: column; }

    .ptc-ad-title {
        font-size: 15px; font-weight: 800; color: var(--gray-900);
        margin-bottom: 12px; line-height: 1.3;
        display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;
    }

    .ptc-ad-meta {
        display: flex; align-items: center; gap: 8px; flex-wrap: wrap;
        margin-bottom: 14px;
    }
    .ptc-meta-chip {
        display: inline-flex; align-items: center; gap: 5px;
        padding: 5px 11px; border-radius: 20px;
        font-size: 12px; font-weight: 700;
    }
    .ptc-meta-chip.duration { background: #eff6ff; color: #1d4ed8; }
    .ptc-meta-chip.reward   { background: #f0fdf4; color: #166534; }
    .ptc-meta-chip.daily    { background: #fdf4ff; color: #7e22ce; }

    /* Progress */
    .ptc-progress-wrap { margin-bottom: 14px; }
    .ptc-progress-label {
        display: flex; justify-content: space-between;
        font-size: 11px; font-weight: 600; color: var(--gray-400); margin-bottom: 5px;
    }
    .ptc-progress-track {
        height: 6px; border-radius: 3px; background: var(--gray-100); overflow: hidden;
    }
    .ptc-progress-fill {
        height: 100%; border-radius: 3px; transition: width 0.5s ease;
    }
    .ptc-progress-fill.available { background: linear-gradient(90deg, #3b82f6, #60a5fa); }
    .ptc-progress-fill.done      { background: linear-gradient(90deg, #22c55e, #4ade80); }

    /* Footer / CTA */
    .ptc-ad-footer { padding: 0 20px 18px; }
    .ptc-btn-view {
        width: 100%;
        display: flex; align-items: center; justify-content: center; gap: 8px;
        padding: 12px 20px; border-radius: 10px;
        background: linear-gradient(135deg, #3b82f6, #6366f1);
        color: #fff; font-size: 14px; font-weight: 800;
        border: none; cursor: pointer;
        box-shadow: 0 4px 16px -4px rgba(59,130,246,0.5);
        transition: transform 0.18s, box-shadow 0.18s;
    }
    .ptc-btn-view:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 24px -4px rgba(59,130,246,0.6);
    }
    .ptc-btn-view .btn-arrow { transition: transform 0.18s; }
    .ptc-btn-view:hover .btn-arrow { transform: translateX(4px); }

    .ptc-btn-viewed {
        width: 100%;
        display: flex; align-items: center; justify-content: center; gap: 8px;
        padding: 12px 20px; border-radius: 10px;
        background: #f0fdf4; color: #166534;
        font-size: 14px; font-weight: 800;
        border: 1px solid #bbf7d0; cursor: default;
    }

    /* Empty state */
    .ptc-empty {
        text-align: center; padding: 80px 24px;
        background: var(--card-bg); border-radius: var(--radius-xl);
        border: 2px dashed var(--border);
    }
    .ptc-empty-icon { font-size: 64px; margin-bottom: 16px; display: block; animation: ptc-float 3s ease-in-out infinite; }
    @keyframes ptc-float { 0%,100% { transform: translateY(0); } 50% { transform: translateY(-10px); } }
    .ptc-empty h3 { font-size: 20px; font-weight: 800; color: var(--gray-800); margin-bottom: 8px; }
    .ptc-empty p  { font-size: 14px; color: var(--gray-500); max-width: 360px; margin: 0 auto; }

    /* ── Ad Viewer Modal ── */
    .ptc-modal-overlay {
        position: fixed; inset: 0; z-index: 200;
        background: rgba(10,5,30,0.7);
        backdrop-filter: blur(6px);
        display: none; align-items: center; justify-content: center;
        padding: 16px;
    }
    .ptc-modal-overlay.active { display: flex; }

    .ptc-modal {
        background: var(--card-bg);
        border-radius: 20px;
        max-width: 720px; width: 100%;
        max-height: 92vh; overflow: hidden;
        display: flex; flex-direction: column;
        box-shadow: 0 25px 60px -12px rgba(0,0,0,0.5);
        animation: modal-in 0.28s cubic-bezier(0.34,1.56,0.64,1) both;
    }
    @keyframes modal-in {
        from { transform: scale(0.88) translateY(20px); opacity: 0; }
        to   { transform: scale(1) translateY(0); opacity: 1; }
    }

    /* Modal header */
    .ptc-modal-header {
        padding: 16px 22px;
        background: linear-gradient(135deg, #1e1b4b, #312e81);
        display: flex; align-items: center; justify-content: space-between; gap: 16px;
        flex-shrink: 0;
    }
    .ptc-modal-title {
        display: flex; align-items: center; gap: 10px;
        font-size: 15px; font-weight: 800; color: #fff;
    }
    .ptc-modal-title-icon {
        width: 34px; height: 34px; border-radius: 10px;
        background: rgba(255,255,255,0.15);
        display: flex; align-items: center; justify-content: center; font-size: 16px;
    }
    .ptc-modal-right { display: flex; align-items: center; gap: 14px; }

    /* SVG countdown ring */
    .countdown-ring-wrap {
        position: relative; width: 54px; height: 54px; flex-shrink: 0;
    }
    .countdown-ring-wrap svg { position: absolute; inset: 0; transform: rotate(-90deg); }
    .countdown-track { fill: none; stroke: rgba(255,255,255,0.15); stroke-width: 4; }
    .countdown-fill  {
        fill: none; stroke: #60a5fa; stroke-width: 4;
        stroke-linecap: round;
        transition: stroke-dashoffset 0.9s linear, stroke 0.3s;
    }
    .countdown-fill.urgent { stroke: #f87171; }
    .countdown-number {
        position: absolute; inset: 0;
        display: flex; align-items: center; justify-content: center;
        font-size: 17px; font-weight: 900; color: #fff; line-height: 1;
    }

    .ptc-close-btn {
        width: 34px; height: 34px; border-radius: 9px;
        border: none; background: rgba(255,255,255,0.12);
        color: #fff; font-size: 16px; cursor: pointer;
        display: flex; align-items: center; justify-content: center;
        transition: background 0.18s;
    }
    .ptc-close-btn:hover { background: rgba(239,68,68,0.5); }

    /* Modal body — iframe */
    .ptc-modal-iframe-wrap {
        flex: 1; min-height: 0; background: #f8fafc;
    }
    .ptc-modal-iframe-wrap iframe {
        width: 100%; height: 380px; border: none; display: block;
    }

    /* Captcha section */
    .ptc-captcha-section { padding: 20px; flex-shrink: 0; }
    .ptc-captcha-box {
        background: linear-gradient(135deg, #f5f3ff, #eff6ff);
        border: 2px solid #c4b5fd;
        border-radius: var(--radius-lg);
        padding: 28px 24px; text-align: center;
    }
    .ptc-captcha-header { display: flex; align-items: center; justify-content: center; gap: 10px; margin-bottom: 6px; }
    .ptc-captcha-title { font-size: 17px; font-weight: 800; color: var(--gray-800); }
    .ptc-captcha-sub { font-size: 13px; color: var(--gray-500); margin-bottom: 20px; }
    .ptc-captcha-question {
        font-size: 32px; font-weight: 900; color: #4f46e5;
        letter-spacing: 4px; margin-bottom: 22px;
        text-shadow: 0 2px 8px rgba(79,70,229,0.2);
    }
    .ptc-captcha-row {
        display: flex; align-items: center; gap: 10px;
        max-width: 320px; margin: 0 auto;
    }
    .ptc-captcha-input {
        flex: 1; padding: 13px 16px; border-radius: 10px;
        border: 2px solid #c4b5fd; font-size: 20px; font-weight: 800;
        text-align: center; font-family: inherit; background: #fff;
        transition: border-color 0.2s, box-shadow 0.2s;
    }
    .ptc-captcha-input:focus {
        outline: none; border-color: #4f46e5;
        box-shadow: 0 0 0 3px rgba(79,70,229,0.12);
    }
    .ptc-captcha-submit {
        padding: 13px 22px; border-radius: 10px; border: none; cursor: pointer;
        background: linear-gradient(135deg, #4f46e5, #7c3aed);
        color: #fff; font-size: 14px; font-weight: 800;
        box-shadow: 0 4px 14px -3px rgba(79,70,229,0.5);
        transition: transform 0.18s, box-shadow 0.18s; white-space: nowrap;
    }
    .ptc-captcha-submit:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px -3px rgba(79,70,229,0.6);
    }

    /* Responsive */
    @media (max-width: 768px) {
        .ptc-hero { flex-direction: column; align-items: flex-start; padding: 24px 20px; }
        .ptc-hero-stats { width: 100%; }
        .ptc-hero-stat { flex: 1; min-width: 0; }
        .ptc-hero-title { font-size: 22px; }
        .ptc-ads-grid { grid-template-columns: 1fr; }
        .ptc-modal-iframe-wrap iframe { height: 260px; }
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
                    <h1 class="topbar-title">PTC Ads</h1>
                </div>
                <div class="topbar-actions">
                    <a href="notifications.php" class="notification-bell">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                        <?php if ($unreadCount > 0): ?>
                            <span class="badge"><?= e($unreadCount) ?></span>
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

                <!-- Hero -->
                <div class="ptc-hero">
                    <div class="ptc-hero-deco">👁️</div>
                    <div class="ptc-hero-left">
                        <div class="ptc-hero-eyebrow">💰 Watch &amp; Earn</div>
                        <h1 class="ptc-hero-title">View Ads, <span>Get Paid</span></h1>
                        <p class="ptc-hero-sub">Watch each ad for the required duration, solve a quick captcha and earn instantly</p>
                    </div>
                    <div class="ptc-hero-stats">
                        <div class="ptc-hero-stat">
                            <div class="ptc-hero-stat-value blue"><?= e($totalAds) ?></div>
                            <div class="ptc-hero-stat-label">Total Ads</div>
                        </div>
                        <div class="ptc-hero-stat">
                            <div class="ptc-hero-stat-value green"><?= e($availableAds) ?></div>
                            <div class="ptc-hero-stat-label">Available</div>
                        </div>
                        <div class="ptc-hero-stat">
                            <div class="ptc-hero-stat-value purple"><?= format_amount($totalPtcEarned) ?></div>
                            <div class="ptc-hero-stat-label">PTC Earned</div>
                        </div>
                    </div>
                </div>

                <!-- Ads -->
                <?php if (empty($ads)): ?>
                <div class="ptc-empty">
                    <span class="ptc-empty-icon">👁️</span>
                    <h3>No Ads Available</h3>
                    <p>There are no active ads right now. Check back soon — new ads are added regularly!</p>
                </div>
                <?php else: ?>
                <div class="ptc-ads-grid">
                    <?php foreach ($ads as $i => $ad):
                        $maxClicks  = (int)($ad['max_clicks_per_user'] ?? 1);
                        $clicksDone = (int)$ad['user_clicks_today'];
                        $isViewed   = $clicksDone >= $maxClicks;
                        $clickPct   = $maxClicks > 0 ? min(100, round(($clicksDone / $maxClicks) * 100)) : 100;
                        $palette    = $bannerPalettes[$ad['id'] % count($bannerPalettes)];
                        $adEmojis   = ['🌐','📺','🛍️','📰','🎮','📱','🎵','🏆'];
                        $adEmoji    = $adEmojis[$ad['id'] % count($adEmojis)];
                    ?>
                    <div class="ptc-ad-card <?= $isViewed ? 'viewed' : '' ?>">
                        <!-- Banner -->
                        <div class="ptc-ad-banner">
                            <div class="ptc-ad-banner-bg" style="background: linear-gradient(135deg, <?= $palette[0] ?>, <?= $palette[1] ?>)"></div>
                            <?php if ($isViewed): ?>
                            <div class="ptc-viewed-badge">✓ Viewed</div>
                            <?php endif; ?>
                            <div class="ptc-ad-banner-icon"><?= $adEmoji ?></div>
                            <div class="ptc-reward-float">💰 <?= format_amount($ad['reward']) ?></div>
                        </div>

                        <!-- Body -->
                        <div class="ptc-ad-body">
                            <div class="ptc-ad-title"><?= e($ad['title']) ?></div>
                            <div class="ptc-ad-meta">
                                <span class="ptc-meta-chip duration">⏱ <?= e($ad['duration']) ?>s watch</span>
                                <span class="ptc-meta-chip reward">💰 <?= format_amount($ad['reward']) ?></span>
                                <?php if ($maxClicks > 1): ?>
                                <span class="ptc-meta-chip daily">🔁 <?= e($maxClicks) ?>x/day</span>
                                <?php endif; ?>
                            </div>
                            <div class="ptc-progress-wrap">
                                <div class="ptc-progress-label">
                                    <span>Views today</span>
                                    <span><?= e($clicksDone) ?> / <?= e($maxClicks) ?></span>
                                </div>
                                <div class="ptc-progress-track">
                                    <div class="ptc-progress-fill <?= $isViewed ? 'done' : 'available' ?>"
                                         style="width:<?= $clickPct ?>%"></div>
                                </div>
                            </div>
                        </div>

                        <!-- Footer CTA -->
                        <div class="ptc-ad-footer">
                            <?php if ($isViewed): ?>
                            <div class="ptc-btn-viewed">✅ Viewed Today</div>
                            <?php else: ?>
                            <button class="ptc-btn-view view-ad-btn"
                                    data-ad-id="<?= e($ad['id']) ?>"
                                    data-duration="<?= e($ad['duration']) ?>"
                                    data-url="<?= e($ad['url']) ?>"
                                    data-title="<?= e(addslashes($ad['title'])) ?>">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/></svg>
                                Watch Ad <span class="btn-arrow">→</span>
                            </button>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

            </div><!-- /.content -->
        </main>
    </div>

    <!-- Ad Viewer Modal -->
    <div id="ptcModal" class="ptc-modal-overlay">
        <div class="ptc-modal" onclick="event.stopPropagation()">

            <!-- Header -->
            <div class="ptc-modal-header">
                <div class="ptc-modal-title">
                    <div class="ptc-modal-title-icon">👁️</div>
                    <span id="modalAdTitle">Viewing Ad</span>
                </div>
                <div class="ptc-modal-right">
                    <!-- SVG ring countdown -->
                    <div class="countdown-ring-wrap">
                        <svg viewBox="0 0 54 54" width="54" height="54">
                            <circle class="countdown-track" cx="27" cy="27" r="22"/>
                            <circle class="countdown-fill" id="countdownRing" cx="27" cy="27" r="22"
                                    stroke-dasharray="138.2" stroke-dashoffset="0"/>
                        </svg>
                        <div class="countdown-number" id="countdownNum">0</div>
                    </div>
                    <button class="ptc-close-btn" onclick="closePtcModal()" aria-label="Close">✕</button>
                </div>
            </div>

            <!-- iFrame -->
            <div class="ptc-modal-iframe-wrap">
                <iframe id="adFrame" src="" sandbox="allow-scripts allow-same-origin allow-popups" title="Advertisement"></iframe>
            </div>

            <!-- Captcha -->
            <div class="ptc-captcha-section" id="captchaSection" style="display:none">
                <div class="ptc-captcha-box">
                    <div class="ptc-captcha-header">
                        <span style="font-size:24px">🧮</span>
                        <div class="ptc-captcha-title">One quick check!</div>
                    </div>
                    <p class="ptc-captcha-sub">Solve the sum below to claim your reward</p>
                    <div class="ptc-captcha-question">
                        <span id="captchaNum1">0</span> + <span id="captchaNum2">0</span> = ?
                    </div>
                    <form method="POST" id="captchaForm">
                        <input type="hidden" name="csrf_token" value="<?= CSRF::token() ?>">
                        <input type="hidden" name="complete_ad" value="1">
                        <input type="hidden" name="ad_id" id="captchaAdId" value="">
                        <input type="hidden" name="expected_answer" id="captchaExpected" value="">
                        <div class="ptc-captcha-row">
                            <input type="number" name="captcha_answer" id="captchaAnswer"
                                   class="ptc-captcha-input" placeholder="?" required autocomplete="off">
                            <button type="submit" class="ptc-captcha-submit">Claim 💰</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="../assets/js/app.js?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'] . '/IncomePilo/assets/js/app.js') ?>"></script>
    <script>
    (function() {
        // Stagger card entrance
        document.querySelectorAll('.ptc-ad-card').forEach(function(card, i) {
            card.style.opacity = '0';
            card.style.transform = 'translateY(16px)';
            setTimeout(function() {
                card.style.transition = 'opacity 0.32s ease, transform 0.32s ease';
                card.style.opacity = '';
                card.style.transform = '';
            }, 50 + i * 60);
        });

        const modal         = document.getElementById('ptcModal');
        const adFrame       = document.getElementById('adFrame');
        const captchaSection= document.getElementById('captchaSection');
        const countdownNum  = document.getElementById('countdownNum');
        const ring          = document.getElementById('countdownRing');
        const modalTitle    = document.getElementById('modalAdTitle');
        const CIRCUMFERENCE = 2 * Math.PI * 22; // r=22

        let countdownInterval = null;
        let totalDuration = 0;

        function setRing(remaining) {
            const fraction = remaining / totalDuration;
            ring.style.strokeDashoffset = CIRCUMFERENCE * (1 - fraction);
            ring.classList.toggle('urgent', remaining <= 5);
        }

        document.querySelectorAll('.view-ad-btn').forEach(function(btn) {
            btn.addEventListener('click', function() {
                const adId    = this.dataset.adId;
                const duration= parseInt(this.dataset.duration, 10);
                const url     = this.dataset.url;
                const title   = this.dataset.title;

                totalDuration = duration;

                // Set captcha question
                const n1 = Math.floor(Math.random() * 10) + 1;
                const n2 = Math.floor(Math.random() * 10) + 1;
                document.getElementById('captchaNum1').textContent = n1;
                document.getElementById('captchaNum2').textContent = n2;
                document.getElementById('captchaExpected').value   = n1 + n2;
                document.getElementById('captchaAdId').value       = adId;
                document.getElementById('captchaAnswer').value     = '';

                // Reset modal state
                modalTitle.textContent = title || 'Viewing Ad';
                adFrame.src = url;
                captchaSection.style.display = 'none';
                modal.classList.add('active');

                // Countdown
                countdownNum.textContent = duration;
                ring.style.strokeDashoffset = 0;
                ring.classList.remove('urgent');

                let remaining = duration;
                clearInterval(countdownInterval);
                countdownInterval = setInterval(function() {
                    remaining--;
                    countdownNum.textContent = remaining;
                    setRing(remaining);
                    if (remaining <= 0) {
                        clearInterval(countdownInterval);
                        captchaSection.style.display = 'block';
                        captchaSection.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                        document.getElementById('captchaAnswer').focus();
                    }
                }, 1000);
            });
        });

        window.closePtcModal = function() {
            clearInterval(countdownInterval);
            modal.classList.remove('active');
            adFrame.src = '';
            captchaSection.style.display = 'none';
        };

        modal.addEventListener('click', function(e) {
            if (e.target === this) closePtcModal();
        });

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') closePtcModal();
        });
    })();
    </script>
</body>
</html>
