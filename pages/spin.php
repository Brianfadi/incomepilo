<?php
require_once '../core/bootstrap.php';
Session::start();
Auth::requireLogin();

$db = Database::getInstance();
$user = Auth::user();

$todaySpins = $db->query("SELECT COUNT(*) as count FROM spin_history WHERE user_id = ? AND DATE(spun_at) = CURDATE()", [$user['id']])->fetch()['count'] ?? 0;
$maxSpins = (int)(Settings::get('max_spins_per_day') ?? 5) + (int)($user['daily_spins_extra'] ?? 0);
$spinsRemaining = $maxSpins - $todaySpins;

$spinRewards = $db->query("SELECT * FROM spin_rewards WHERE status = 'active' ORDER BY probability DESC")->fetchAll();
$spinRewardsJson = json_encode($spinRewards);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!CSRF::verify($csrfToken)) {
        flash('error', 'Invalid CSRF token');
        redirect('spin.php');
    }

    if ($spinsRemaining <= 0) {
        flash('error', 'No spins remaining today');
        redirect('spin.php');
    }

    $totalProbability = array_sum(array_column($spinRewards, 'probability'));
    $random = mt_rand(1, $totalProbability * 100) / 100;

    $selectedReward = null;
    $cumulative = 0;

    foreach ($spinRewards as $reward) {
        $cumulative += $reward['probability'];
        if ($random <= $cumulative) {
            $selectedReward = $reward;
            break;
        }
    }

    if (!$selectedReward) {
        $selectedReward = $spinRewards[0];
    }

    $db->query(
        "INSERT INTO spin_history (user_id, reward_id, reward_type, reward_value, reward_label) VALUES (?, ?, ?, ?, ?)",
        [$user['id'], $selectedReward['id'], $selectedReward['type'], $selectedReward['value'], $selectedReward['label']]
    );

    if ($selectedReward['type'] === 'cash') {
        Wallet::credit($user['id'], $selectedReward['value'], 'spin', 'Spin & Win Cash Reward');
    } elseif ($selectedReward['type'] === 'bonus') {
        Wallet::credit($user['id'], $selectedReward['value'], 'bonus', 'Spin & Win Bonus Reward', 'bonus');
    } elseif ($selectedReward['type'] === 'free_spin') {
        $db->query("UPDATE users SET daily_spins_extra = daily_spins_extra + 1 WHERE id = ?", [$user['id']]);
    }

    echo json_encode([
        'success' => true,
        'reward' => [
            'label' => $selectedReward['label'],
            'type' => $selectedReward['type'],
            'amount' => $selectedReward['value'],
            'color' => $selectedReward['color']
        ]
    ]);
    exit;
}

$recentSpins = $db->query("SELECT * FROM spin_history WHERE user_id = ? ORDER BY spun_at DESC LIMIT 10", [$user['id']])->fetchAll();

$currentPage = 'spin';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Spin & Win - IncomePilo</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'] . '/IncomePilo/assets/css/style.css') ?>">
    <link rel="stylesheet" href="../assets/css/dashboard.css?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'] . '/IncomePilo/assets/css/dashboard.css') ?>">
    <style>
    /* ── Spin Page Hero ── */
    .spin-hero {
        background: linear-gradient(135deg, #1a0533 0%, #2d1b69 40%, #1a0533 100%);
        border-radius: var(--radius-xl);
        padding: 40px 32px 48px;
        margin-bottom: 28px;
        position: relative;
        overflow: hidden;
        text-align: center;
    }
    .spin-hero::before {
        content: '';
        position: absolute; inset: 0;
        background:
            radial-gradient(ellipse at 20% 50%, rgba(139,92,246,0.25) 0%, transparent 60%),
            radial-gradient(ellipse at 80% 50%, rgba(236,72,153,0.2) 0%, transparent 60%);
        pointer-events: none;
    }
    .spin-hero-stars {
        position: absolute; inset: 0; pointer-events: none; overflow: hidden;
    }
    .spin-hero-stars span {
        position: absolute; width: 2px; height: 2px; background: #fff;
        border-radius: 50%; animation: twinkle var(--d, 3s) ease-in-out infinite var(--delay, 0s);
        opacity: var(--op, 0.7);
    }
    @keyframes twinkle {
        0%, 100% { opacity: 0.1; transform: scale(1); }
        50% { opacity: 1; transform: scale(1.6); }
    }
    .spin-hero-title {
        position: relative; z-index: 2;
        font-size: 32px; font-weight: 900; color: #fff;
        line-height: 1.1; margin-bottom: 6px;
        text-shadow: 0 0 40px rgba(167,139,250,0.6);
    }
    .spin-hero-title span { color: #F0ABFC; }
    .spin-hero-sub {
        position: relative; z-index: 2;
        font-size: 15px; color: rgba(255,255,255,0.65); margin-bottom: 24px;
    }
    .spin-hero-pills {
        position: relative; z-index: 2;
        display: flex; align-items: center; justify-content: center; gap: 12px; flex-wrap: wrap;
    }
    .spin-pill {
        display: inline-flex; align-items: center; gap: 7px;
        padding: 8px 18px; border-radius: 40px; font-size: 13px; font-weight: 700;
        backdrop-filter: blur(8px); border: 1px solid rgba(255,255,255,0.15);
    }
    .spin-pill.spins-left {
        background: rgba(139,92,246,0.3); color: #E9D5FF;
    }
    .spin-pill.spins-left.empty {
        background: rgba(239,68,68,0.25); color: #FCA5A5;
        border-color: rgba(239,68,68,0.3);
    }
    .spin-pill .pill-count { font-size: 16px; font-weight: 900; color: #fff; }
    .spin-pill.daily-spins { background: rgba(16,185,129,0.2); color: #6EE7B7; }

    /* ── Main Spin Layout ── */
    .spin-main-layout {
        display: grid;
        grid-template-columns: 1fr 380px;
        gap: 24px;
        align-items: start;
    }

    /* ── Wheel Card ── */
    .spin-wheel-section {
        background: var(--card-bg);
        border-radius: var(--radius-xl);
        box-shadow: 0 8px 32px -8px rgba(79,70,229,0.15), var(--shadow);
        border: 1px solid var(--border);
        padding: 36px 32px 40px;
        display: flex; flex-direction: column; align-items: center;
        position: relative; overflow: hidden;
    }
    .spin-wheel-section::before {
        content: '';
        position: absolute; top: -60px; left: 50%; transform: translateX(-50%);
        width: 320px; height: 120px;
        background: radial-gradient(ellipse, rgba(139,92,246,0.12), transparent 70%);
        pointer-events: none;
    }

    /* Wheel glow ring */
    .wheel-glow-ring {
        position: relative;
        display: flex; align-items: center; justify-content: center;
        margin-bottom: 28px;
    }
    .wheel-glow-ring::before {
        content: '';
        position: absolute;
        width: 336px; height: 336px;
        border-radius: 50%;
        background: conic-gradient(
            #F59E0B, #EF4444, #8B5CF6, #3B82F6, #10B981, #F59E0B
        );
        animation: spin-ring 8s linear infinite;
        filter: blur(6px);
        opacity: 0.5;
    }
    .wheel-glow-ring::after {
        content: '';
        position: absolute;
        width: 320px; height: 320px;
        border-radius: 50%;
        background: var(--card-bg);
    }
    @keyframes spin-ring {
        from { transform: rotate(0deg); }
        to { transform: rotate(360deg); }
    }
    .wheel-glow-ring.spinning::before { animation-duration: 0.6s; opacity: 0.85; }

    /* Pointer arrow */
    .wheel-pointer-wrap {
        position: absolute; top: -8px; left: 50%; transform: translateX(-50%);
        z-index: 20;
        filter: drop-shadow(0 2px 8px rgba(0,0,0,0.4));
    }
    .wheel-pointer-wrap svg { width: 28px; height: 34px; display: block; }

    /* Canvas */
    #spinWheel {
        position: relative; z-index: 10;
        border-radius: 50%;
        display: block;
        transition: transform 4s cubic-bezier(0.17, 0.67, 0.12, 0.99);
        filter: drop-shadow(0 8px 24px rgba(0,0,0,0.2));
    }

    /* Center cap */
    .wheel-center-cap {
        position: absolute; z-index: 20;
        width: 52px; height: 52px; border-radius: 50%;
        background: linear-gradient(135deg, #fff 0%, #f1f5f9 100%);
        display: flex; align-items: center; justify-content: center;
        font-size: 22px;
        box-shadow: 0 0 0 4px rgba(255,255,255,0.6), 0 4px 16px rgba(0,0,0,0.25);
    }
    </style>
</head>
    <style>
    /* ── Spin Button ── */
    .spin-btn-wrap { margin-top: 4px; width: 100%; }
    .spin-btn {
        width: 100%; padding: 16px 32px;
        font-size: 17px; font-weight: 900; letter-spacing: 0.5px;
        border: none; border-radius: 14px; cursor: pointer;
        background: linear-gradient(135deg, #7C3AED 0%, #4F46E5 50%, #7C3AED 100%);
        background-size: 200% auto;
        color: #fff;
        box-shadow: 0 6px 24px -4px rgba(124,58,237,0.55), 0 2px 8px rgba(0,0,0,0.1);
        transition: background-position 0.4s ease, transform 0.2s ease, box-shadow 0.2s ease;
        position: relative; overflow: hidden;
    }
    .spin-btn::before {
        content: '';
        position: absolute; inset: 0;
        background: linear-gradient(135deg, rgba(255,255,255,0.15) 0%, transparent 60%);
        pointer-events: none;
    }
    .spin-btn:hover:not(:disabled) {
        background-position: right center;
        transform: translateY(-2px);
        box-shadow: 0 10px 32px -4px rgba(124,58,237,0.65), 0 4px 12px rgba(0,0,0,0.12);
    }
    .spin-btn:active:not(:disabled) { transform: translateY(0); }
    .spin-btn:disabled {
        background: var(--gray-300); color: var(--gray-500);
        box-shadow: none; cursor: not-allowed;
    }
    .spin-btn-inner { display: flex; align-items: center; justify-content: center; gap: 10px; }
    .spin-btn-icon { font-size: 22px; transition: transform 0.3s; }
    .spin-btn:hover:not(:disabled) .spin-btn-icon { transform: rotate(180deg); }

    /* No-spins state */
    .no-spins-notice {
        margin-top: 14px; padding: 14px 18px; border-radius: 12px;
        background: linear-gradient(135deg, #FEF3C7, #FDE68A);
        border: 1px solid #FCD34D;
        display: flex; align-items: center; gap: 10px;
        font-size: 13px; font-weight: 600; color: #92400E;
    }
    .no-spins-notice .no-spins-icon { font-size: 20px; flex-shrink: 0; }

    /* ── Rewards Legend ── */
    .rewards-legend {
        width: 100%;
        margin-top: 24px;
        border-top: 1px solid var(--border);
        padding-top: 20px;
    }
    .rewards-legend-title {
        font-size: 12px; font-weight: 700; text-transform: uppercase;
        letter-spacing: 1px; color: var(--gray-400); margin-bottom: 12px;
    }
    .rewards-legend-grid {
        display: grid; grid-template-columns: repeat(auto-fill, minmax(130px, 1fr));
        gap: 8px;
    }
    .reward-legend-item {
        display: flex; align-items: center; gap: 8px;
        padding: 8px 10px; border-radius: 10px;
        background: var(--gray-50); border: 1px solid var(--border);
        font-size: 12px; font-weight: 600; color: var(--gray-700);
    }
    .reward-legend-dot {
        width: 12px; height: 12px; border-radius: 3px; flex-shrink: 0;
    }

    /* ── History Card ── */
    .spin-history-section {
        background: var(--card-bg);
        border-radius: var(--radius-xl);
        box-shadow: var(--shadow);
        border: 1px solid var(--border);
        overflow: hidden;
        display: flex; flex-direction: column;
    }
    .spin-history-section-head {
        padding: 20px 24px;
        border-bottom: 1px solid var(--border);
        background: linear-gradient(135deg, #F5F3FF, #EEF2FF);
        display: flex; align-items: center; justify-content: space-between;
    }
    .spin-history-section-head h3 {
        font-size: 15px; font-weight: 800; color: var(--gray-800);
        display: flex; align-items: center; gap: 8px;
    }
    .history-count-badge {
        display: inline-flex; align-items: center; justify-content: center;
        background: var(--primary); color: #fff; border-radius: 10px;
        font-size: 11px; font-weight: 800; padding: 2px 8px; min-width: 22px;
    }

    .spin-history-empty {
        padding: 48px 24px; text-align: center; color: var(--gray-400);
    }
    .spin-history-empty-icon { font-size: 48px; margin-bottom: 12px; display: block; }
    .spin-history-empty p { font-size: 14px; }

    .spin-history-list { overflow-y: auto; max-height: 440px; }
    .spin-history-item {
        display: flex; align-items: center; gap: 14px;
        padding: 14px 20px;
        border-bottom: 1px solid var(--gray-100);
        transition: background 0.15s;
    }
    .spin-history-item:last-child { border-bottom: none; }
    .spin-history-item:hover { background: var(--gray-50); }

    .spin-history-avatar {
        width: 42px; height: 42px; border-radius: 12px; flex-shrink: 0;
        display: flex; align-items: center; justify-content: center; font-size: 18px;
    }
    .spin-history-avatar.cash { background: linear-gradient(135deg, #DCFCE7, #BBF7D0); }
    .spin-history-avatar.bonus { background: linear-gradient(135deg, #EDE9FE, #DDD6FE); }
    .spin-history-avatar.free_spin { background: linear-gradient(135deg, #FEF3C7, #FDE68A); }

    .spin-history-info { flex: 1; min-width: 0; }
    .spin-history-label {
        font-size: 13px; font-weight: 700; color: var(--gray-800);
        white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
    }
    .spin-history-meta { font-size: 11px; color: var(--gray-400); margin-top: 2px; }

    .spin-history-badge {
        padding: 3px 9px; border-radius: 20px; font-size: 10px; font-weight: 700;
        text-transform: uppercase; letter-spacing: 0.3px; display: inline-block;
        margin-right: 4px;
    }
    .spin-history-badge.cash { background: #DCFCE7; color: #166534; }
    .spin-history-badge.bonus { background: #EDE9FE; color: #6D28D9; }
    .spin-history-badge.free_spin { background: #FEF3C7; color: #92400E; }

    .spin-history-amount {
        font-size: 14px; font-weight: 800; text-align: right; white-space: nowrap;
        color: var(--success);
    }
    .spin-history-amount.free-spin { color: var(--accent); font-size: 12px; }

    /* ── Stats bar below history ── */
    .spin-stats-bar {
        display: grid; grid-template-columns: 1fr 1fr 1fr;
        border-top: 1px solid var(--border);
    }
    .spin-stat-item {
        padding: 16px 12px; text-align: center;
        border-right: 1px solid var(--border);
    }
    .spin-stat-item:last-child { border-right: none; }
    .spin-stat-value { font-size: 20px; font-weight: 900; color: var(--gray-900); line-height: 1; }
    .spin-stat-label { font-size: 10px; font-weight: 600; text-transform: uppercase;
        letter-spacing: 0.5px; color: var(--gray-400); margin-top: 4px; }
    </style>
    <style>
    /* ── Win Modal ── */
    .spin-win-overlay {
        position: fixed; inset: 0; z-index: 300;
        background: rgba(10,5,30,0.75);
        backdrop-filter: blur(8px);
        display: flex; align-items: center; justify-content: center;
        padding: 20px;
        opacity: 0; visibility: hidden;
        transition: opacity 0.3s ease, visibility 0.3s ease;
    }
    .spin-win-overlay.active { opacity: 1; visibility: visible; }

    .spin-win-modal {
        background: linear-gradient(160deg, #1a0533 0%, #2d1b69 100%);
        border: 1px solid rgba(167,139,250,0.3);
        border-radius: 24px;
        padding: 48px 40px 40px;
        text-align: center;
        max-width: 420px; width: 100%;
        position: relative; overflow: hidden;
        box-shadow: 0 25px 60px -12px rgba(0,0,0,0.6), 0 0 80px rgba(124,58,237,0.2);
        transform: scale(0.85) translateY(20px);
        transition: transform 0.35s cubic-bezier(0.34,1.56,0.64,1);
    }
    .spin-win-overlay.active .spin-win-modal { transform: scale(1) translateY(0); }

    .win-modal-bg {
        position: absolute; inset: 0; pointer-events: none; overflow: hidden;
    }
    .win-modal-ray {
        position: absolute; top: 50%; left: 50%;
        width: 200%; height: 2px;
        background: linear-gradient(90deg, transparent, rgba(167,139,250,0.3), transparent);
        transform-origin: left center;
        animation: modal-ray 3s linear infinite;
    }
    @keyframes modal-ray {
        from { transform: rotate(0deg); }
        to { transform: rotate(360deg); }
    }

    .win-icon-wrap {
        width: 90px; height: 90px; border-radius: 50%; margin: 0 auto 20px;
        background: linear-gradient(135deg, #7C3AED, #4F46E5);
        display: flex; align-items: center; justify-content: center; font-size: 42px;
        box-shadow: 0 0 0 8px rgba(124,58,237,0.2), 0 0 40px rgba(124,58,237,0.4);
        animation: win-bounce 0.6s cubic-bezier(0.34,1.56,0.64,1) both;
        position: relative; z-index: 2;
    }
    @keyframes win-bounce {
        from { transform: scale(0); opacity: 0; }
        to { transform: scale(1); opacity: 1; }
    }

    .win-congrats {
        font-size: 13px; font-weight: 700; text-transform: uppercase; letter-spacing: 2px;
        color: #A78BFA; margin-bottom: 8px; position: relative; z-index: 2;
    }
    .win-title {
        font-size: 28px; font-weight: 900; color: #fff; margin-bottom: 6px;
        position: relative; z-index: 2;
    }
    .win-label {
        font-size: 15px; color: rgba(255,255,255,0.65); margin-bottom: 24px;
        position: relative; z-index: 2;
    }
    .win-amount-pill {
        display: inline-flex; align-items: center; gap: 8px;
        background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.2);
        border-radius: 40px; padding: 12px 28px;
        font-size: 26px; font-weight: 900; color: #fff;
        margin-bottom: 32px;
        backdrop-filter: blur(6px);
        position: relative; z-index: 2;
        animation: amount-pop 0.4s 0.3s cubic-bezier(0.34,1.56,0.64,1) both;
    }
    @keyframes amount-pop {
        from { transform: scale(0.5); opacity: 0; }
        to { transform: scale(1); opacity: 1; }
    }
    .win-amount-pill.free-spin { font-size: 18px; padding: 10px 24px; }

    .win-close-btn {
        width: 100%; padding: 15px; border: none; border-radius: 14px; cursor: pointer;
        background: linear-gradient(135deg, #7C3AED, #4F46E5);
        color: #fff; font-size: 15px; font-weight: 800; letter-spacing: 0.3px;
        box-shadow: 0 6px 24px -4px rgba(124,58,237,0.55);
        transition: transform 0.2s, box-shadow 0.2s;
        position: relative; z-index: 2;
    }
    .win-close-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 30px -4px rgba(124,58,237,0.65);
    }

    /* Confetti particles */
    .confetti-container {
        position: fixed; inset: 0; pointer-events: none; z-index: 350;
        overflow: hidden;
    }
    .confetti-particle {
        position: absolute; width: 8px; height: 8px; border-radius: 2px;
        animation: confetti-fall linear forwards;
    }
    @keyframes confetti-fall {
        0% { transform: translateY(-20px) rotate(0deg); opacity: 1; }
        100% { transform: translateY(110vh) rotate(720deg); opacity: 0; }
    }

    /* ── Responsive ── */
    @media (max-width: 900px) {
        .spin-main-layout { grid-template-columns: 1fr; }
        .spin-history-list { max-height: 280px; }
    }
    @media (max-width: 640px) {
        .spin-hero { padding: 28px 20px 36px; }
        .spin-hero-title { font-size: 24px; }
        .spin-wheel-section { padding: 24px 16px 32px; }
        .wheel-glow-ring::before,
        .wheel-glow-ring::after { width: 270px; height: 270px; }
        #spinWheel { width: 240px !important; height: 240px !important; }
        .win-title { font-size: 22px; }
        .win-amount-pill { font-size: 20px; }
        .spin-win-modal { padding: 36px 24px 28px; }
    }
    </style>
<body>
    <div class="layout">
        <?php require __DIR__ . '/includes/user-sidebar.php'; ?>

        <main class="main-content">
            <header class="topbar">
                <div class="topbar-left">
                    <button class="sidebar-toggle" aria-label="Toggle sidebar">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="16" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
                    </button>
                    <h1 class="topbar-title">Spin &amp; Win</h1>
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

                <!-- Hero Banner -->
                <div class="spin-hero">
                    <div class="spin-hero-stars" id="heroStars"></div>
                    <h1 class="spin-hero-title">🎰 Spin &amp; <span>Win!</span></h1>
                    <p class="spin-hero-sub">Try your luck — every spin is a chance to earn real cash rewards</p>
                    <div class="spin-hero-pills">
                        <div class="spin-pill spins-left <?= $spinsRemaining <= 0 ? 'empty' : '' ?>">
                            🎯 Spins Left:
                            <span class="pill-count"><?= e($spinsRemaining) ?></span>
                            / <?= e($maxSpins) ?>
                        </div>
                        <div class="spin-pill daily-spins">
                            ✅ Used today: <?= e($todaySpins) ?>
                        </div>
                    </div>
                </div>

                <!-- Main grid -->
                <div class="spin-main-layout">

                    <!-- Wheel Section -->
                    <div class="spin-wheel-section">
                        <div class="wheel-glow-ring" id="wheelGlowRing">
                            <!-- Pointer -->
                            <div class="wheel-pointer-wrap">
                                <svg viewBox="0 0 28 34" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M14 34 L0 6 Q14 -2 28 6 Z" fill="#F59E0B"/>
                                    <path d="M14 30 L2 8 Q14 1 26 8 Z" fill="#FBBF24"/>
                                    <circle cx="14" cy="9" r="4" fill="#fff" opacity="0.8"/>
                                </svg>
                            </div>
                            <canvas id="spinWheel" width="300" height="300"></canvas>
                            <div class="wheel-center-cap">🎰</div>
                        </div>

                        <!-- Spin button -->
                        <div class="spin-btn-wrap">
                            <form id="spinForm">
                                <input type="hidden" name="csrf_token" value="<?= CSRF::token() ?>">
                                <button type="submit" class="spin-btn" <?= $spinsRemaining <= 0 ? 'disabled' : '' ?>>
                                    <span class="spin-btn-inner">
                                        <span class="spin-btn-icon">⚡</span>
                                        <?= $spinsRemaining <= 0 ? 'No Spins Left' : 'Spin Now!' ?>
                                    </span>
                                </button>
                            </form>
                            <?php if ($spinsRemaining <= 0): ?>
                            <div class="no-spins-notice">
                                <span class="no-spins-icon">⏰</span>
                                Your spins reset at midnight. Come back tomorrow!
                            </div>
                            <?php endif; ?>
                        </div>

                        <!-- Rewards legend -->
                        <?php if (!empty($spinRewards)): ?>
                        <div class="rewards-legend">
                            <div class="rewards-legend-title">Wheel Rewards</div>
                            <div class="rewards-legend-grid">
                                <?php foreach ($spinRewards as $r): ?>
                                <div class="reward-legend-item">
                                    <div class="reward-legend-dot" style="background:<?= e($r['color'] ?? '#6366f1') ?>"></div>
                                    <span><?= e($r['label']) ?></span>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>

                    <!-- History Section -->
                    <div class="spin-history-section">
                        <div class="spin-history-section-head">
                            <h3>
                                📜 Recent Spins
                                <?php if (!empty($recentSpins)): ?>
                                <span class="history-count-badge"><?= count($recentSpins) ?></span>
                                <?php endif; ?>
                            </h3>
                        </div>

                        <?php if (empty($recentSpins)): ?>
                        <div class="spin-history-empty">
                            <span class="spin-history-empty-icon">🎡</span>
                            <p>No spins yet — hit Spin Now for your first reward!</p>
                        </div>
                        <?php else: ?>
                        <div class="spin-history-list">
                            <?php foreach ($recentSpins as $spin): ?>
                            <div class="spin-history-item">
                                <div class="spin-history-avatar <?= e($spin['reward_type']) ?>">
                                    <?php if ($spin['reward_type'] === 'cash'): ?>💰
                                    <?php elseif ($spin['reward_type'] === 'bonus'): ?>🎁
                                    <?php else: ?>🔄<?php endif; ?>
                                </div>
                                <div class="spin-history-info">
                                    <div class="spin-history-label"><?= e($spin['reward_label']) ?></div>
                                    <div class="spin-history-meta">
                                        <span class="spin-history-badge <?= e($spin['reward_type']) ?>"><?= e(ucfirst(str_replace('_', ' ', $spin['reward_type']))) ?></span>
                                        <span><?= time_ago($spin['spun_at']) ?></span>
                                    </div>
                                </div>
                                <div class="spin-history-amount <?= $spin['reward_type'] === 'free_spin' ? 'free-spin' : '' ?>">
                                    <?= $spin['reward_type'] === 'free_spin' ? '+1 Spin' : format_amount($spin['reward_value']) ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>

                        <!-- Stats bar -->
                        <?php
                        $cashSpins   = array_filter($recentSpins, fn($s) => $s['reward_type'] === 'cash');
                        $bonusSpins  = array_filter($recentSpins, fn($s) => $s['reward_type'] === 'bonus');
                        $freeSpins   = array_filter($recentSpins, fn($s) => $s['reward_type'] === 'free_spin');
                        ?>
                        <div class="spin-stats-bar">
                            <div class="spin-stat-item">
                                <div class="spin-stat-value" style="color:var(--success)"><?= count($cashSpins) ?></div>
                                <div class="spin-stat-label">Cash Wins</div>
                            </div>
                            <div class="spin-stat-item">
                                <div class="spin-stat-value" style="color:#8B5CF6"><?= count($bonusSpins) ?></div>
                                <div class="spin-stat-label">Bonus Wins</div>
                            </div>
                            <div class="spin-stat-item">
                                <div class="spin-stat-value" style="color:var(--accent)"><?= count($freeSpins) ?></div>
                                <div class="spin-stat-label">Free Spins</div>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>

                </div><!-- /.spin-main-layout -->
            </div><!-- /.content -->
        </main>
    </div><!-- /.layout -->

    <!-- Win Modal -->
    <div id="winOverlay" class="spin-win-overlay" role="dialog" aria-modal="true">
        <div class="spin-win-modal" onclick="event.stopPropagation()">
            <div class="win-modal-bg">
                <div class="win-modal-ray" style="animation-duration:4s; animation-delay:0s"></div>
                <div class="win-modal-ray" style="animation-duration:5s; animation-delay:-1.5s"></div>
                <div class="win-modal-ray" style="animation-duration:6s; animation-delay:-3s"></div>
            </div>
            <div class="win-icon-wrap" id="winIcon">🎉</div>
            <div class="win-congrats">You Won!</div>
            <div class="win-title" id="winTitle">Amazing!</div>
            <div class="win-label" id="winLabel"></div>
            <div class="win-amount-pill" id="winAmount"></div>
            <button class="win-close-btn" onclick="closeWinModal()">🎊 Collect Reward</button>
        </div>
    </div>

    <!-- Confetti container -->
    <div class="confetti-container" id="confettiContainer"></div>

    <script src="../assets/js/app.js?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'] . '/IncomePilo/assets/js/app.js') ?>"></script>
    <script>
    const spinRewards = <?= $spinRewardsJson ?>;
    const canvas = document.getElementById('spinWheel');
    const ctx = canvas.getContext('2d');
    let currentRotation = 0;
    let isSpinning = false;

    // ── Generate hero stars ──
    (function generateStars() {
        const container = document.getElementById('heroStars');
        if (!container) return;
        for (let i = 0; i < 60; i++) {
            const s = document.createElement('span');
            const size = Math.random() * 3 + 1;
            s.style.cssText = `
                left:${Math.random()*100}%;
                top:${Math.random()*100}%;
                width:${size}px; height:${size}px;
                --d:${(Math.random()*3+2).toFixed(1)}s;
                --delay:-${(Math.random()*4).toFixed(1)}s;
                --op:${(Math.random()*0.6+0.3).toFixed(2)};
            `;
            container.appendChild(s);
        }
    })();

    // ── Draw wheel ──
    function drawWheel(rotation) {
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        const cx = canvas.width / 2, cy = canvas.height / 2, r = 140;
        const total = spinRewards.reduce((s, rw) => s + rw.probability, 0);
        let startAngle = rotation;

        spinRewards.forEach(reward => {
            const slice = (reward.probability / total) * 2 * Math.PI;
            // Slice fill
            ctx.beginPath();
            ctx.moveTo(cx, cy);
            ctx.arc(cx, cy, r, startAngle, startAngle + slice);
            ctx.closePath();
            ctx.fillStyle = reward.color || '#6366f1';
            ctx.fill();

            // Subtle inner stroke
            ctx.strokeStyle = 'rgba(255,255,255,0.5)';
            ctx.lineWidth = 1.5;
            ctx.stroke();

            // Outer ring accent
            ctx.beginPath();
            ctx.arc(cx, cy, r - 2, startAngle, startAngle + slice);
            ctx.strokeStyle = 'rgba(255,255,255,0.3)';
            ctx.lineWidth = 4;
            ctx.stroke();

            // Label
            ctx.save();
            ctx.translate(cx, cy);
            ctx.rotate(startAngle + slice / 2);
            ctx.fillStyle = '#fff';
            ctx.font = 'bold 11px Inter, system-ui, sans-serif';
            ctx.textAlign = 'center';
            ctx.shadowColor = 'rgba(0,0,0,0.5)';
            ctx.shadowBlur = 3;
            ctx.fillText(reward.label, r * 0.62, 4);
            ctx.restore();

            startAngle += slice;
        });

        // Center hub
        ctx.beginPath();
        ctx.arc(cx, cy, 28, 0, 2 * Math.PI);
        ctx.fillStyle = '#fff';
        ctx.shadowColor = 'rgba(0,0,0,0.3)';
        ctx.shadowBlur = 8;
        ctx.fill();
        ctx.shadowBlur = 0;

        ctx.beginPath();
        ctx.arc(cx, cy, 24, 0, 2 * Math.PI);
        const hubGrad = ctx.createRadialGradient(cx-4, cy-4, 2, cx, cy, 24);
        hubGrad.addColorStop(0, '#f8fafc');
        hubGrad.addColorStop(1, '#e2e8f0');
        ctx.fillStyle = hubGrad;
        ctx.fill();
    }

    drawWheel(0);
    </script>
    <script>
    // ── Spin form submit ──
    document.getElementById('spinForm').addEventListener('submit', function(e) {
        e.preventDefault();
        if (isSpinning) return;

        const btn = this.querySelector('.spin-btn');
        const glowRing = document.getElementById('wheelGlowRing');
        btn.disabled = true;
        btn.querySelector('.spin-btn-inner').innerHTML = '<span class="spin-btn-icon" style="animation:spin-ring 0.6s linear infinite; display:inline-block">⚡</span> Spinning...';
        isSpinning = true;
        glowRing.classList.add('spinning');

        // Calculate visual spin (5-8 full turns)
        const totalProbability = spinRewards.reduce((s, r) => s + r.probability, 0);
        const sliceDeg = 360 / spinRewards.length;
        const extraSpins = (5 + Math.floor(Math.random() * 4)) * 360;
        const extraOffset = Math.random() * sliceDeg;
        const totalDeg = extraSpins + extraOffset;

        currentRotation += totalDeg;
        canvas.style.transition = 'transform 4s cubic-bezier(0.17, 0.67, 0.12, 0.99)';
        canvas.style.transform = `rotate(${currentRotation}deg)`;

        // POST to server
        fetch('spin.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'csrf_token=' + encodeURIComponent(document.querySelector('input[name="csrf_token"]').value)
        })
        .then(r => r.json())
        .then(data => {
            setTimeout(() => {
                glowRing.classList.remove('spinning');
                isSpinning = false;

                if (data.success) {
                    showWinModal(data.reward);
                } else {
                    btn.disabled = false;
                    btn.querySelector('.spin-btn-inner').innerHTML = '<span class="spin-btn-icon">⚡</span> Spin Now!';
                }
            }, 4200);
        })
        .catch(() => {
            setTimeout(() => {
                glowRing.classList.remove('spinning');
                isSpinning = false;
                btn.disabled = false;
                btn.querySelector('.spin-btn-inner').innerHTML = '<span class="spin-btn-icon">⚡</span> Spin Now!';
            }, 4200);
        });
    });

    // ── Win modal ──
    function showWinModal(reward) {
        const iconMap = { cash: '💰', bonus: '🎁', free_spin: '🔄' };
        document.getElementById('winIcon').textContent = iconMap[reward.type] || '🎉';

        const titleMap = { cash: 'Cash Reward!', bonus: 'Bonus Reward!', free_spin: 'Free Spin!' };
        document.getElementById('winTitle').textContent = titleMap[reward.type] || 'You Won!';
        document.getElementById('winLabel').textContent = reward.label;

        const amountEl = document.getElementById('winAmount');
        if (reward.type === 'free_spin') {
            amountEl.textContent = '🔄 +1 Free Spin';
            amountEl.className = 'win-amount-pill free-spin';
        } else {
            const fmt = '₦' + parseFloat(reward.amount).toLocaleString('en-NG', { minimumFractionDigits: 2 });
            amountEl.textContent = '💵 ' + fmt;
            amountEl.className = 'win-amount-pill';
        }

        document.getElementById('winOverlay').classList.add('active');
        launchConfetti();

        setTimeout(() => closeWinModal(), 5000);
    }

    function closeWinModal() {
        document.getElementById('winOverlay').classList.remove('active');
        clearConfetti();
        setTimeout(() => location.reload(), 300);
    }

    document.getElementById('winOverlay').addEventListener('click', function(e) {
        if (e.target === this) closeWinModal();
    });

    // ── Confetti ──
    const COLORS = ['#F59E0B','#EF4444','#8B5CF6','#3B82F6','#10B981','#F0ABFC','#FDE68A','#BFDBFE'];
    let confettiPieces = [];

    function launchConfetti() {
        const container = document.getElementById('confettiContainer');
        for (let i = 0; i < 80; i++) {
            const p = document.createElement('div');
            p.className = 'confetti-particle';
            const size = Math.random() * 8 + 4;
            const x = Math.random() * 100;
            const dur = Math.random() * 2 + 2;
            const delay = Math.random() * 1.5;
            p.style.cssText = `
                left:${x}%;
                width:${size}px; height:${size}px;
                background:${COLORS[Math.floor(Math.random()*COLORS.length)]};
                border-radius:${Math.random() > 0.5 ? '50%' : '2px'};
                animation: confetti-fall ${dur}s ${delay}s ease-in forwards;
            `;
            container.appendChild(p);
            confettiPieces.push(p);
        }
    }

    function clearConfetti() {
        const container = document.getElementById('confettiContainer');
        confettiPieces.forEach(p => p.remove());
        confettiPieces = [];
    }
    </script>
</body>
</html>
