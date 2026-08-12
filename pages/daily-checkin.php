<?php
require_once '../core/bootstrap.php';
Session::start();
Auth::requireLogin();

$db = Database::getInstance();
$user = Auth::user();

$lastCheckin = $db->query("SELECT * FROM daily_checkins WHERE user_id = ? ORDER BY checkin_date DESC LIMIT 1", [$user['id']])->fetch();
$currentStreak = $user['daily_checkin_streak'] ?? 0;
$todayCheckedIn = $lastCheckin && date('Y-m-d') === $lastCheckin['checkin_date'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!CSRF::verify($_POST['csrf_token'] ?? '')) {
        flash('error', 'Invalid CSRF token');
        redirect('daily-checkin.php');
    }

    if ($todayCheckedIn) {
        flash('error', 'You have already checked in today');
        redirect('daily-checkin.php');
    }

    if ($lastCheckin) {
        $lastCheckinTime = strtotime($lastCheckin['checkin_date']);
        $timeDiff = time() - $lastCheckinTime;

        if ($timeDiff < 86400) {
            flash('error', 'Please wait 24 hours between check-ins');
            redirect('daily-checkin.php');
        }
    }

    $newStreak = $currentStreak + 1;
    if ($newStreak > 30) {
        $newStreak = 1;
    }

    $dailyBonus = $db->query("SELECT amount FROM daily_bonuses WHERE day_number = ?", [$newStreak])->fetch();
    $bonusAmount = $dailyBonus ? $dailyBonus['amount'] : 0.01;

    $db->query(
        "INSERT INTO daily_checkins (user_id, checkin_date, streak, bonus_amount) VALUES (?, CURDATE(), ?, ?)",
        [$user['id'], $newStreak, $bonusAmount]
    );

    $db->update('users', ['last_checkin' => date('Y-m-d'), 'daily_checkin_streak' => $newStreak], 'id = ?', [$user['id']]);

    Wallet::credit($user['id'], $bonusAmount, 'checkin', "Daily Check-in Day {$newStreak}", 'bonus');

    flash('success', "You earned " . format_amount($bonusAmount) . " for Day {$newStreak}! Keep it up!");
    redirect('daily-checkin.php');
}

$checkinHistory = $db->query("SELECT * FROM daily_checkins WHERE user_id = ? ORDER BY checkin_date DESC LIMIT 30", [$user['id']])->fetchAll();
$checkedInDates = array_column($checkinHistory, 'checkin_date');

$nextDay = $currentStreak + 1;
if ($nextDay > 30) $nextDay = 1;
$nextBonus = $db->query("SELECT amount FROM daily_bonuses WHERE day_number = ?", [$nextDay])->fetch();
$nextBonusAmount = $nextBonus ? $nextBonus['amount'] : 0.01;

$currentPage = 'daily-checkin';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daily Check-in - IncomePilo</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'] . '/IncomePilo/assets/css/style.css') ?>">
    <link rel="stylesheet" href="../assets/css/dashboard.css?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'] . '/IncomePilo/assets/css/dashboard.css') ?>">
    <style>
        /* ── Daily Check-in page enhancements ── */

        .ci-layout {
            display: grid;
            grid-template-columns: 380px 1fr;
            gap: 24px;
            align-items: start;
        }

        /* ── Left hero panel ── */
        .ci-hero {
            background: linear-gradient(160deg, #1E1B4B 0%, #312E81 40%, #4F46E5 80%, #7C3AED 100%);
            border-radius: var(--radius-xl);
            padding: 36px 28px 30px;
            color: #fff;
            text-align: center;
            position: relative;
            overflow: hidden;
            box-shadow: 0 20px 50px -10px rgba(79,70,229,0.55);
        }
        .ci-hero::before {
            content: ""; position: absolute;
            top: -80px; right: -80px;
            width: 260px; height: 260px; border-radius: 50%;
            background: rgba(255,255,255,0.06); pointer-events: none;
        }
        .ci-hero::after {
            content: ""; position: absolute;
            bottom: -60px; left: -40px;
            width: 180px; height: 180px; border-radius: 50%;
            background: rgba(255,255,255,0.04); pointer-events: none;
        }
        .ci-hero-badge {
            display: inline-flex; align-items: center; gap: 7px;
            padding: 6px 16px; background: rgba(255,255,255,0.15);
            border-radius: 20px; font-size: 12px; font-weight: 700;
            border: 1px solid rgba(255,255,255,0.2);
            margin-bottom: 20px; backdrop-filter: blur(6px);
            position: relative; z-index: 1;
        }
        .ci-hero h2 {
            font-size: 24px; font-weight: 900; margin-bottom: 6px;
            text-shadow: 0 2px 10px rgba(0,0,0,0.2);
            position: relative; z-index: 1;
        }
        .ci-hero-sub {
            font-size: 13px; opacity: 0.75; line-height: 1.5;
            margin-bottom: 28px; position: relative; z-index: 1;
        }

        /* Streak ring */
        .ci-ring-wrap {
            position: relative; width: 150px; height: 150px;
            margin: 0 auto 24px; z-index: 1;
        }
        .ci-ring-svg {
            position: absolute; inset: 0;
            transform: rotate(-90deg);
        }
        .ci-ring-track { fill: none; stroke: rgba(255,255,255,0.12); stroke-width: 10; }
        .ci-ring-fill  {
            fill: none; stroke-width: 10; stroke-linecap: round;
            stroke: url(#ringGrad);
            stroke-dasharray: 408;
            stroke-dashoffset: <?= 408 - (408 * min($currentStreak, 30) / 30) ?>;
            transition: stroke-dashoffset 1s ease;
        }
        .ci-ring-inner {
            position: absolute; inset: 16px; border-radius: 50%;
            background: rgba(255,255,255,0.1); backdrop-filter: blur(8px);
            display: flex; flex-direction: column; align-items: center; justify-content: center;
            border: 1px solid rgba(255,255,255,0.15);
        }
        .ci-ring-number {
            font-size: 46px; font-weight: 900; line-height: 1;
            text-shadow: 0 2px 14px rgba(0,0,0,0.25);
        }
        .ci-ring-label {
            font-size: 11px; font-weight: 700; opacity: 0.7;
            text-transform: uppercase; letter-spacing: 1px;
        }

        /* Next reward box */
        .ci-next-reward {
            display: flex; align-items: center; justify-content: space-between;
            gap: 12px; padding: 14px 18px;
            background: rgba(255,255,255,0.1); border-radius: 12px;
            border: 1px solid rgba(255,255,255,0.18); backdrop-filter: blur(6px);
            margin-bottom: 20px; position: relative; z-index: 1;
        }
        .ci-next-left { text-align: left; }
        .ci-next-label { font-size: 11px; font-weight: 700; opacity: 0.65; text-transform: uppercase; letter-spacing: 0.8px; display: block; margin-bottom: 4px; }
        .ci-next-day   { font-size: 14px; font-weight: 700; }
        .ci-next-amount { font-size: 26px; font-weight: 900; color: #FEF08A; text-shadow: 0 2px 8px rgba(0,0,0,0.2); }

        /* CTA button */
        .ci-submit-btn {
            width: 100%; padding: 16px; border: none; border-radius: 12px;
            background: linear-gradient(135deg, #059669, #10B981);
            color: #fff; font-size: 16px; font-weight: 800; cursor: pointer;
            display: flex; align-items: center; justify-content: center; gap: 10px;
            transition: all 0.25s; letter-spacing: 0.3px;
            box-shadow: 0 6px 20px -4px rgba(5,150,105,0.5);
            position: relative; z-index: 1;
        }
        .ci-submit-btn:hover { transform: translateY(-2px); box-shadow: 0 12px 32px -4px rgba(5,150,105,0.6); }
        .ci-submit-btn:active { transform: translateY(0); }
        .ci-done-btn {
            width: 100%; padding: 16px; border-radius: 12px;
            border: 2px solid rgba(255,255,255,0.25);
            background: rgba(255,255,255,0.1); color: rgba(255,255,255,0.75);
            font-size: 15px; font-weight: 700; cursor: not-allowed;
            display: flex; align-items: center; justify-content: center; gap: 10px;
            position: relative; z-index: 1;
        }

        /* Stats strip */
        .ci-stats-strip {
            display: flex; gap: 10px; margin-top: 18px; position: relative; z-index: 1;
        }
        .ci-stat-pill {
            flex: 1; padding: 11px 10px; border-radius: 10px;
            background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.15);
            text-align: center; backdrop-filter: blur(4px);
        }
        .ci-stat-pill-val { font-size: 18px; font-weight: 900; display: block; }
        .ci-stat-pill-lbl { font-size: 10px; font-weight: 700; opacity: 0.6; text-transform: uppercase; letter-spacing: 0.5px; }

        /* ── Right panel ── */
        .ci-right { display: flex; flex-direction: column; gap: 22px; }

        /* Reward progression grid */
        .ci-rewards-card {
            background: var(--card-bg); border-radius: var(--radius-lg);
            box-shadow: var(--shadow); border: 1px solid var(--border); overflow: hidden;
        }
        .ci-rewards-hdr {
            padding: 16px 22px; border-bottom: 1px solid var(--border);
            display: flex; align-items: center; justify-content: space-between;
            background: linear-gradient(135deg, #FFFBEB, #FEF3C7);
        }
        .ci-rewards-hdr-left { display: flex; align-items: center; gap: 10px; }
        .ci-rewards-hdr-ico {
            width: 34px; height: 34px; border-radius: 9px;
            background: linear-gradient(135deg, #F59E0B, #D97706);
            display: grid; place-items: center; font-size: 15px;
            box-shadow: 0 3px 10px -2px rgba(245,158,11,0.4);
        }
        .ci-rewards-hdr h3 { font-size: 14px; font-weight: 800; color: var(--gray-800); }
        .ci-rewards-hdr small { font-size: 12px; color: var(--gray-500); }
        .ci-rewards-body { padding: 16px; }
        .ci-rewards-grid {
            display: grid; grid-template-columns: repeat(6, 1fr); gap: 8px;
        }
        .ci-reward-day {
            border-radius: 10px; padding: 8px 4px; text-align: center;
            border: 1.5px solid var(--border); background: var(--gray-50);
            transition: all 0.2s; cursor: default; position: relative;
        }
        .ci-reward-day.earned {
            background: linear-gradient(135deg, #DCFCE7, #BBF7D0);
            border-color: #6EE7B7;
        }
        .ci-reward-day.current {
            background: linear-gradient(135deg, #4F46E5, #7C3AED);
            border-color: #4F46E5; color: #fff;
            box-shadow: 0 4px 16px -4px rgba(79,70,229,0.5);
            transform: scale(1.06);
        }
        .ci-reward-day.milestone {
            background: linear-gradient(135deg, #FEF3C7, #FDE68A);
            border-color: #F59E0B;
        }
        .ci-reward-day.milestone.earned {
            background: linear-gradient(135deg, #F59E0B, #D97706);
            border-color: #D97706; color: #fff;
        }
        .ci-reward-day-num {
            font-size: 10px; font-weight: 700; opacity: 0.55;
            text-transform: uppercase; display: block; margin-bottom: 4px;
        }
        .ci-reward-day.current .ci-reward-day-num,
        .ci-reward-day.milestone.earned .ci-reward-day-num { opacity: 0.8; }
        .ci-reward-day-ico  { font-size: 16px; display: block; margin-bottom: 3px; }
        .ci-reward-day-val  { font-size: 10px; font-weight: 800; color: var(--gray-700); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .ci-reward-day.earned .ci-reward-day-val  { color: #065F46; }
        .ci-reward-day.current .ci-reward-day-val { color: rgba(255,255,255,0.9); }
        .ci-reward-day.milestone .ci-reward-day-val { color: #92400E; }
        .ci-reward-day.milestone.earned .ci-reward-day-val { color: rgba(255,255,255,0.9); }

        /* Calendar card */
        .ci-calendar-card {
            background: var(--card-bg); border-radius: var(--radius-lg);
            box-shadow: var(--shadow); border: 1px solid var(--border); overflow: hidden;
        }
        .ci-cal-hdr {
            padding: 16px 22px; border-bottom: 1px solid var(--border);
            display: flex; align-items: center; justify-content: space-between;
            background: var(--gray-50);
        }
        .ci-cal-hdr-left { display: flex; align-items: center; gap: 10px; }
        .ci-cal-hdr-ico {
            width: 34px; height: 34px; border-radius: 9px;
            background: linear-gradient(135deg, #DBEAFE, #BFDBFE);
            display: grid; place-items: center; font-size: 15px;
        }
        .ci-cal-hdr h3 { font-size: 14px; font-weight: 800; color: var(--gray-800); }
        .ci-cal-legend {
            display: flex; gap: 12px; align-items: center; flex-wrap: wrap;
        }
        .ci-cal-legend-item {
            display: flex; align-items: center; gap: 5px;
            font-size: 11px; font-weight: 600; color: var(--gray-500);
        }
        .ci-cal-dot {
            width: 10px; height: 10px; border-radius: 3px;
        }
        .ci-cal-dot.done    { background: #6EE7B7; }
        .ci-cal-dot.today   { background: #818CF8; }
        .ci-cal-dot.missed  { background: var(--gray-200); }
        .ci-cal-body { padding: 16px 18px; }
        .ci-cal-weekdays {
            display: grid; grid-template-columns: repeat(7,1fr);
            gap: 4px; margin-bottom: 8px;
        }
        .ci-cal-wd {
            text-align: center; font-size: 10px; font-weight: 800;
            color: var(--gray-400); text-transform: uppercase; letter-spacing: 0.5px;
            padding: 4px 0;
        }
        .ci-cal-grid { display: grid; grid-template-columns: repeat(7,1fr); gap: 4px; }
        .ci-cal-day {
            aspect-ratio: 1; display: grid; place-items: center;
            border-radius: 8px; font-size: 12px; font-weight: 600;
            color: var(--gray-400); background: var(--gray-50);
            border: 1.5px solid transparent; transition: all 0.2s;
        }
        .ci-cal-day.done {
            background: linear-gradient(135deg, #D1FAE5, #A7F3D0);
            color: #065F46; font-weight: 700; border-color: #6EE7B7;
        }
        .ci-cal-day.today-missed {
            border: 2px solid #818CF8; color: #4F46E5; font-weight: 800;
            box-shadow: 0 0 0 3px rgba(79,70,229,0.1);
        }
        .ci-cal-day.today-done {
            background: linear-gradient(135deg, #4F46E5, #7C3AED);
            color: #fff; border-color: #4F46E5; font-weight: 800;
            box-shadow: 0 4px 14px -4px rgba(79,70,229,0.5);
        }
        .ci-cal-day.empty { background: transparent; border-color: transparent; }
        .ci-cal-footer {
            padding: 12px 18px 14px; border-top: 1px solid var(--border);
            display: flex; align-items: center; justify-content: space-between;
            flex-wrap: wrap; gap: 8px;
        }
        .ci-streak-badge {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 5px 12px; border-radius: 20px; font-size: 12px; font-weight: 700;
            background: linear-gradient(135deg, #FEF3C7, #FDE68A);
            color: #92400E; border: 1px solid #FCD34D;
        }
        .ci-last-checkin {
            font-size: 12px; color: var(--gray-400); font-weight: 600;
        }

        /* Responsive */
        @media (max-width: 960px) {
            .ci-layout { grid-template-columns: 1fr; }
            .ci-rewards-grid { grid-template-columns: repeat(6,1fr); }
        }
        @media (max-width: 640px) {
            .ci-hero { padding: 28px 20px 24px; }
            .ci-hero h2 { font-size: 20px; }
            .ci-ring-wrap { width: 130px; height: 130px; }
            .ci-ring-number { font-size: 38px; }
            .ci-rewards-grid { grid-template-columns: repeat(5,1fr); gap: 6px; }
            .ci-reward-day { padding: 6px 2px; border-radius: 8px; }
            .ci-reward-day-ico { font-size: 13px; }
            .ci-reward-day-val { font-size: 9px; }
            .ci-stats-strip { gap: 8px; }
        }
        @media (max-width: 420px) {
            .ci-rewards-grid { grid-template-columns: repeat(4,1fr); }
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
                    <h1 class="topbar-title">Daily Check-in</h1>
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

                <?php
                    // Fetch all 30 daily bonus amounts for the progression grid
                    $allBonuses = [];
                    $bonusRows = $db->fetchAll("SELECT day_number, amount FROM daily_bonuses ORDER BY day_number ASC");
                    foreach ($bonusRows as $br) $allBonuses[$br['day_number']] = $br['amount'];
                    $totalCheckins = count($checkinHistory);
                    $totalEarnedCheckin = array_sum(array_column($checkinHistory, 'bonus_amount'));
                ?>

                <div class="ci-layout">

                    <!-- ── Left: Hero ── -->
                    <div class="ci-hero">

                        <div class="ci-hero-badge">
                            🔥 <?= $currentStreak > 0 ? "Day {$currentStreak} Streak!" : "Start Your Streak!" ?>
                        </div>
                        <h2>Daily Check-in</h2>
                        <p class="ci-hero-sub">Check in every day to grow your streak<br>and unlock bigger daily rewards!</p>

                        <!-- SVG streak ring -->
                        <div class="ci-ring-wrap">
                            <svg class="ci-ring-svg" viewBox="0 0 140 140">
                                <defs>
                                    <linearGradient id="ringGrad" x1="0%" y1="0%" x2="100%" y2="0%">
                                        <stop offset="0%"   stop-color="#6EE7B7"/>
                                        <stop offset="100%" stop-color="#FEF08A"/>
                                    </linearGradient>
                                </defs>
                                <circle class="ci-ring-track" cx="70" cy="70" r="65"/>
                                <circle class="ci-ring-fill"  cx="70" cy="70" r="65"/>
                            </svg>
                            <div class="ci-ring-inner">
                                <span class="ci-ring-number"><?= e($currentStreak) ?></span>
                                <span class="ci-ring-label">Days</span>
                            </div>
                        </div>

                        <!-- Next reward -->
                        <div class="ci-next-reward">
                            <div class="ci-next-left">
                                <span class="ci-next-label">🎁 Next Reward</span>
                                <span class="ci-next-day">Day <?= e($nextDay) ?></span>
                            </div>
                            <div class="ci-next-amount"><?= format_amount($nextBonusAmount) ?></div>
                        </div>

                        <!-- CTA -->
                        <?php if ($todayCheckedIn): ?>
                            <div class="ci-done-btn">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><polyline points="20 6 9 17 4 12"/></svg>
                                Already Checked In Today
                            </div>
                        <?php else: ?>
                            <form method="POST">
                                <input type="hidden" name="csrf_token" value="<?= CSRF::token() ?>">
                                <button type="submit" class="ci-submit-btn">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><polyline points="20 6 9 17 4 12"/></svg>
                                    Check In Now — Earn <?= format_amount($nextBonusAmount) ?>
                                </button>
                            </form>
                        <?php endif; ?>

                        <!-- Stats strip -->
                        <div class="ci-stats-strip">
                            <div class="ci-stat-pill">
                                <span class="ci-stat-pill-val"><?= e($totalCheckins) ?></span>
                                <span class="ci-stat-pill-lbl">Total</span>
                            </div>
                            <div class="ci-stat-pill">
                                <span class="ci-stat-pill-val"><?= e($currentStreak) ?></span>
                                <span class="ci-stat-pill-lbl">Streak</span>
                            </div>
                            <div class="ci-stat-pill">
                                <span class="ci-stat-pill-val"><?= format_amount($totalEarnedCheckin) ?></span>
                                <span class="ci-stat-pill-lbl">Earned</span>
                            </div>
                        </div>
                    </div>

                    <!-- ── Right panel ── -->
                    <div class="ci-right">

                        <!-- 30-day reward progression -->
                        <div class="ci-rewards-card">
                            <div class="ci-rewards-hdr">
                                <div class="ci-rewards-hdr-left">
                                    <div class="ci-rewards-hdr-ico">🎁</div>
                                    <div>
                                        <h3>30-Day Reward Schedule</h3>
                                        <small>Bigger rewards for longer streaks</small>
                                    </div>
                                </div>
                            </div>
                            <div class="ci-rewards-body">
                                <div class="ci-rewards-grid">
                                    <?php for ($d = 1; $d <= 30; $d++):
                                        $amt     = $allBonuses[$d] ?? 0.01;
                                        $isEarned   = $d < $currentStreak || ($d === $currentStreak && $todayCheckedIn);
                                        $isCurrent  = ($d === $nextDay && !$todayCheckedIn) || ($d === $currentStreak && $todayCheckedIn);
                                        $isMilestone = in_array($d, [7,14,21,30]);
                                        $cls = '';
                                        if ($isEarned)   $cls .= ' earned';
                                        if ($isCurrent)  $cls .= ' current';
                                        if ($isMilestone) $cls .= ' milestone';
                                        $dayIco = $isEarned ? '✅' : ($isMilestone ? '⭐' : '🎁');
                                    ?>
                                    <div class="ci-reward-day<?= $cls ?>">
                                        <span class="ci-reward-day-num">D<?= $d ?></span>
                                        <span class="ci-reward-day-ico"><?= $dayIco ?></span>
                                        <span class="ci-reward-day-val"><?= format_amount($amt) ?></span>
                                    </div>
                                    <?php endfor; ?>
                                </div>
                            </div>
                        </div>

                        <!-- Calendar -->
                        <div class="ci-calendar-card">
                            <div class="ci-cal-hdr">
                                <div class="ci-cal-hdr-left">
                                    <div class="ci-cal-hdr-ico">📅</div>
                                    <h3>Check-in History</h3>
                                </div>
                                <div class="ci-cal-legend">
                                    <div class="ci-cal-legend-item">
                                        <span class="ci-cal-dot done"></span> Checked
                                    </div>
                                    <div class="ci-cal-legend-item">
                                        <span class="ci-cal-dot today"></span> Today
                                    </div>
                                    <div class="ci-cal-legend-item">
                                        <span class="ci-cal-dot missed"></span> Missed
                                    </div>
                                </div>
                            </div>
                            <div class="ci-cal-body">
                                <div class="ci-cal-weekdays">
                                    <?php foreach (['Sun','Mon','Tue','Wed','Thu','Fri','Sat'] as $wd): ?>
                                        <div class="ci-cal-wd"><?= $wd ?></div>
                                    <?php endforeach; ?>
                                </div>
                                <div class="ci-cal-grid">
                                    <?php
                                    $today    = date('Y-m-d');
                                    $todayDow = (int) date('w');
                                    // blank cells before today-29
                                    $firstDate    = date('Y-m-d', strtotime('-29 days'));
                                    $firstDow     = (int) date('w', strtotime($firstDate));
                                    for ($e = 0; $e < $firstDow; $e++):
                                    ?>
                                        <div class="ci-cal-day empty"></div>
                                    <?php endfor; ?>
                                    <?php for ($i = 29; $i >= 0; $i--):
                                        $dayDate = date('Y-m-d', strtotime("-{$i} days"));
                                        $isToday  = ($dayDate === $today);
                                        $isDone   = in_array($dayDate, $checkedInDates);
                                        if ($isToday)
                                            $cls = $isDone ? 'today-done' : 'today-missed';
                                        elseif ($isDone)
                                            $cls = 'done';
                                        else
                                            $cls = '';
                                    ?>
                                        <div class="ci-cal-day <?= $cls ?>"><?= date('j', strtotime($dayDate)) ?></div>
                                    <?php endfor; ?>
                                </div>
                            </div>
                            <div class="ci-cal-footer">
                                <span class="ci-streak-badge">🔥 <?= e($currentStreak) ?>-day streak</span>
                                <span class="ci-last-checkin">
                                    <?php if ($lastCheckin): ?>
                                        Last check-in: <?= date('M j, Y', strtotime($lastCheckin['checkin_date'])) ?>
                                    <?php else: ?>
                                        No check-ins yet
                                    <?php endif; ?>
                                </span>
                            </div>
                        </div>

                    </div><!-- end ci-right -->
                </div><!-- end ci-layout -->
            </div>
        </main>
    </div>

    <script src="../assets/js/app.js?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'] . '/IncomePilo/assets/js/app.js') ?>"></script>
</body>
</html>
