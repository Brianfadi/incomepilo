<?php
require_once '../core/bootstrap.php';
Session::start();
Auth::requireLogin();

$db   = Database::getInstance();
$user = Auth::user();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['complete_shortlink'])) {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!CSRF::verify($csrfToken)) { flash('error', 'Invalid CSRF token'); redirect('shortlinks.php'); }

    $shortlinkId = $_POST['shortlink_id'] ?? null;
    $shortlink   = $db->query("SELECT * FROM shortlinks WHERE id = ? AND status = 'active'", [$shortlinkId])->fetch();
    if (!$shortlink) { flash('error', 'Shortlink not found or no longer available.'); redirect('shortlinks.php'); }

    $maxPerUser = max(1, (int)($shortlink['max_clicks'] ?? 1));
    $clickCount = $db->query(
        "SELECT COUNT(*) as count FROM shortlink_clicks WHERE shortlink_id = ? AND user_id = ? AND DATE(clicked_at) = CURDATE()",
        [$shortlinkId, $user['id']]
    )->fetch()['count'] ?? 0;

    if ($clickCount >= $maxPerUser) {
        flash('error', 'You have already completed this shortlink the maximum number of times today.');
        redirect('shortlinks.php');
    }

    $db->query(
        "INSERT INTO shortlink_clicks (shortlink_id, user_id, ip_address) VALUES (?, ?, ?)",
        [$shortlinkId, $user['id'], $_SERVER['REMOTE_ADDR']]
    );
    Wallet::credit($user['id'], $shortlink['reward'], 'task_earning', 'Shortlink Completed: ' . $shortlink['title']);
    flash('success', 'You earned ' . format_amount($shortlink['reward']) . ' for completing the shortlink!');
    redirect('shortlinks.php');
}

$shortlinks = $db->query(
    "SELECT s.*,
        (SELECT COUNT(*) FROM shortlink_clicks WHERE shortlink_id = s.id AND user_id = ? AND DATE(clicked_at) = CURDATE()) as user_clicks_today
     FROM shortlinks s WHERE s.status = 'active' ORDER BY s.reward DESC, s.created_at DESC",
    [$user['id']]
)->fetchAll();

$unreadCount = Notification::unreadCount($user['id']);

// Hero stats
$totalLinks    = count($shortlinks);
$availableLinks = 0;
foreach ($shortlinks as $sl) {
    $max = max(1, (int)($sl['max_clicks'] ?? 1));
    if ($sl['user_clicks_today'] < $max) $availableLinks++;
}
$totalSlEarned = $db->query(
    "SELECT COALESCE(SUM(amount),0) as s FROM transactions WHERE user_id = ? AND type = 'task_earning' AND description LIKE 'Shortlink Completed%'",
    [$user['id']]
)->fetch()['s'] ?? 0;

// Gradient palettes for banners (cycles by id)
$palettes = [
    ['#11998e','#38ef7d'], ['#6a11cb','#2575fc'], ['#f7971e','#ffd200'],
    ['#f953c6','#b91d73'], ['#43cea2','#185a9d'], ['#ee0979','#ff6a00'],
    ['#4776e6','#8e54e9'], ['#56ab2f','#a8e063'],
];

$currentPage = 'shortlinks';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shortlinks - IncomePilo</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'] . '/IncomePilo/assets/css/style.css') ?>">
    <link rel="stylesheet" href="../assets/css/dashboard.css?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'] . '/IncomePilo/assets/css/dashboard.css') ?>">
    <style>
    /* ── Hero ── */
    .sl-hero {
        background: linear-gradient(135deg, #0a0f1e 0%, #0d2137 45%, #0a0f1e 100%);
        border-radius: var(--radius-xl);
        padding: 32px 36px;
        margin-bottom: 24px;
        display: flex; align-items: center; justify-content: space-between;
        gap: 24px; position: relative; overflow: hidden;
    }
    .sl-hero::before {
        content: '';
        position: absolute; inset: 0; pointer-events: none;
        background:
            radial-gradient(ellipse at 12% 60%, rgba(16,185,129,0.18) 0%, transparent 55%),
            radial-gradient(ellipse at 88% 25%, rgba(59,130,246,0.15) 0%, transparent 55%);
    }
    .sl-hero-deco {
        position: absolute; right: -10px; top: -10px;
        font-size: 170px; opacity: 0.04; line-height: 1;
        pointer-events: none; user-select: none;
    }
    .sl-hero-left { position: relative; z-index: 2; }
    .sl-hero-eyebrow {
        display: inline-flex; align-items: center; gap: 6px;
        background: rgba(16,185,129,0.18); border: 1px solid rgba(16,185,129,0.35);
        color: #6ee7b7; font-size: 11px; font-weight: 700;
        text-transform: uppercase; letter-spacing: 1.5px;
        padding: 4px 12px; border-radius: 20px; margin-bottom: 12px;
    }
    .sl-hero-title {
        font-size: 28px; font-weight: 900; color: #fff;
        line-height: 1.15; margin-bottom: 6px;
    }
    .sl-hero-title span { color: #34d399; }
    .sl-hero-sub { font-size: 14px; color: rgba(255,255,255,0.5); }
    .sl-hero-stats {
        display: flex; gap: 16px; position: relative; z-index: 2;
        flex-shrink: 0; flex-wrap: wrap;
    }
    .sl-stat-pill {
        background: rgba(255,255,255,0.06);
        border: 1px solid rgba(255,255,255,0.1);
        border-radius: 14px; padding: 16px 20px; text-align: center; min-width: 90px;
        backdrop-filter: blur(8px); transition: background 0.2s;
    }
    .sl-stat-pill:hover { background: rgba(255,255,255,0.1); }
    .sl-stat-val { font-size: 22px; font-weight: 900; color: #fff; line-height: 1; }
    .sl-stat-val.emerald { color: #34d399; }
    .sl-stat-val.sky     { color: #38bdf8; }
    .sl-stat-val.amber   { color: #fbbf24; }
    .sl-stat-lbl {
        font-size: 10px; font-weight: 700; text-transform: uppercase;
        letter-spacing: 0.8px; color: rgba(255,255,255,0.4); margin-top: 4px;
    }

    /* ── How it works strip ── */
    .sl-how {
        display: flex; align-items: center; gap: 0;
        background: var(--card-bg); border: 1px solid var(--border);
        border-radius: var(--radius-lg); padding: 0;
        margin-bottom: 24px; overflow: hidden;
        box-shadow: var(--shadow);
    }
    .sl-how-step {
        flex: 1; display: flex; align-items: center; gap: 12px;
        padding: 16px 20px;
    }
    .sl-how-step + .sl-how-step {
        border-left: 1px solid var(--border);
    }
    .sl-how-num {
        width: 32px; height: 32px; border-radius: 50%; flex-shrink: 0;
        background: linear-gradient(135deg, #10b981, #059669);
        color: #fff; font-size: 13px; font-weight: 900;
        display: flex; align-items: center; justify-content: center;
    }
    .sl-how-text strong { font-size: 13px; font-weight: 800; color: var(--gray-800); display: block; }
    .sl-how-text span   { font-size: 11px; color: var(--gray-400); }

    /* ── Grid ── */
    .sl-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
        gap: 20px;
    }

    /* ── Card ── */
    .sl-card {
        background: var(--card-bg);
        border: 1px solid var(--border);
        border-radius: var(--radius-lg);
        box-shadow: var(--shadow);
        overflow: hidden;
        display: flex; flex-direction: column;
        transition: transform 0.22s ease, box-shadow 0.22s ease;
        position: relative;
    }
    .sl-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 12px 32px -8px rgba(16,185,129,0.18), var(--shadow-lg);
    }
    .sl-card.done { opacity: 0.68; }
    .sl-card.done:hover { transform: none; box-shadow: var(--shadow); }

    /* Banner */
    .sl-card-banner {
        height: 120px; position: relative;
        display: flex; align-items: center; justify-content: center; overflow: hidden;
    }
    .sl-banner-bg { position: absolute; inset: 0; }
    .sl-banner-icon {
        position: relative; z-index: 2;
        width: 56px; height: 56px; border-radius: 50%;
        background: rgba(255,255,255,0.2);
        border: 2px solid rgba(255,255,255,0.35);
        display: flex; align-items: center; justify-content: center; font-size: 24px;
        backdrop-filter: blur(8px);
        box-shadow: 0 4px 20px rgba(0,0,0,0.2);
        transition: transform 0.22s;
    }
    .sl-card:hover .sl-banner-icon { transform: scale(1.1) rotate(-4deg); }

    .sl-reward-float {
        position: absolute; bottom: 10px; left: 12px; z-index: 3;
        background: rgba(0,0,0,0.45); color: #fff;
        font-size: 13px; font-weight: 900;
        padding: 4px 12px; border-radius: 20px;
        backdrop-filter: blur(6px);
    }
    .sl-done-badge {
        position: absolute; top: 10px; right: 10px; z-index: 3;
        background: rgba(34,197,94,0.9); color: #fff;
        font-size: 10px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.8px;
        padding: 4px 10px; border-radius: 20px;
    }

    /* Body */
    .sl-card-body { padding: 18px 20px 0; flex: 1; display: flex; flex-direction: column; }
    .sl-card-title {
        font-size: 15px; font-weight: 800; color: var(--gray-900);
        margin-bottom: 12px; line-height: 1.3;
        display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;
    }
    .sl-card-meta {
        display: flex; align-items: center; gap: 8px; flex-wrap: wrap;
        margin-bottom: 14px;
    }
    .sl-chip {
        display: inline-flex; align-items: center; gap: 5px;
        padding: 5px 11px; border-radius: 20px;
        font-size: 12px; font-weight: 700;
    }
    .sl-chip.reward  { background: #f0fdf4; color: #166534; }
    .sl-chip.wait    { background: #eff6ff; color: #1d4ed8; }
    .sl-chip.clicks  { background: #fdf4ff; color: #7e22ce; }

    .sl-progress-wrap { margin-bottom: 14px; }
    .sl-progress-label {
        display: flex; justify-content: space-between;
        font-size: 11px; font-weight: 600; color: var(--gray-400); margin-bottom: 5px;
    }
    .sl-progress-track {
        height: 6px; border-radius: 3px; background: var(--gray-100); overflow: hidden;
    }
    .sl-progress-fill {
        height: 100%; border-radius: 3px; transition: width 0.5s ease;
    }
    .sl-progress-fill.active  { background: linear-gradient(90deg, #10b981, #34d399); }
    .sl-progress-fill.full    { background: linear-gradient(90deg, #22c55e, #4ade80); }

    /* Footer */
    .sl-card-footer { padding: 14px 20px; }
    .sl-btn-visit {
        width: 100%; padding: 12px 20px; border-radius: 10px; border: none; cursor: pointer;
        display: flex; align-items: center; justify-content: center; gap: 8px;
        background: linear-gradient(135deg, #10b981, #059669);
        color: #fff; font-size: 14px; font-weight: 800;
        box-shadow: 0 4px 16px -4px rgba(16,185,129,0.5);
        text-decoration: none;
        transition: transform 0.18s, box-shadow 0.18s;
    }
    .sl-btn-visit:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 24px -4px rgba(16,185,129,0.6);
        color: #fff;
    }
    .sl-btn-visit .sl-arrow { transition: transform 0.18s; }
    .sl-btn-visit:hover .sl-arrow { transform: translateX(4px); }

    .sl-btn-done {
        width: 100%; padding: 12px 20px; border-radius: 10px; border: 1px solid #bbf7d0;
        display: flex; align-items: center; justify-content: center; gap: 8px;
        background: #f0fdf4; color: #166534;
        font-size: 14px; font-weight: 800; cursor: default;
    }

    /* ── Wait Timer Modal ── */
    .sl-modal-overlay {
        position: fixed; inset: 0; z-index: 300;
        background: rgba(10,5,30,0.75);
        backdrop-filter: blur(8px);
        display: none; align-items: center; justify-content: center; padding: 20px;
    }
    .sl-modal-overlay.active { display: flex; }

    .sl-modal {
        background: linear-gradient(160deg, #0f172a 0%, #1e1b4b 100%);
        border: 1px solid rgba(52,211,153,0.25);
        border-radius: 24px; padding: 48px 40px 40px;
        max-width: 400px; width: 100%; text-align: center;
        position: relative; overflow: hidden;
        box-shadow: 0 25px 60px -12px rgba(0,0,0,0.6), 0 0 80px rgba(16,185,129,0.12);
        animation: sl-modal-in 0.3s cubic-bezier(0.34,1.56,0.64,1) both;
    }
    @keyframes sl-modal-in {
        from { transform: scale(0.85) translateY(24px); opacity: 0; }
        to   { transform: scale(1) translateY(0); opacity: 1; }
    }

    /* Big ring timer */
    .sl-timer-ring-wrap {
        position: relative; width: 140px; height: 140px; margin: 0 auto 24px;
    }
    .sl-timer-ring-wrap svg {
        position: absolute; inset: 0;
        transform: rotate(-90deg);
    }
    .sl-timer-track { fill: none; stroke: rgba(255,255,255,0.08); stroke-width: 8; }
    .sl-timer-fill  {
        fill: none; stroke: #34d399; stroke-width: 8; stroke-linecap: round;
        transition: stroke-dashoffset 0.9s linear, stroke 0.4s;
    }
    .sl-timer-fill.urgent { stroke: #f87171; }
    .sl-timer-center {
        position: absolute; inset: 0;
        display: flex; flex-direction: column; align-items: center; justify-content: center;
    }
    .sl-timer-seconds {
        font-size: 36px; font-weight: 900; color: #fff; line-height: 1;
    }
    .sl-timer-label { font-size: 11px; font-weight: 700; color: rgba(255,255,255,0.4); text-transform: uppercase; letter-spacing: 1px; margin-top: 2px; }

    .sl-modal-title {
        font-size: 20px; font-weight: 900; color: #fff; margin-bottom: 6px;
    }
    .sl-modal-sub  { font-size: 13px; color: rgba(255,255,255,0.5); margin-bottom: 28px; }

    .sl-modal-reward-pill {
        display: inline-flex; align-items: center; gap: 8px;
        background: rgba(52,211,153,0.15); border: 1px solid rgba(52,211,153,0.3);
        color: #34d399; font-size: 18px; font-weight: 900;
        padding: 10px 24px; border-radius: 40px; margin-bottom: 28px;
    }

    .sl-modal-progress-wrap { margin-bottom: 24px; }
    .sl-modal-progress-track {
        height: 8px; border-radius: 4px; background: rgba(255,255,255,0.08); overflow: hidden;
    }
    .sl-modal-progress-fill {
        height: 100%; border-radius: 4px;
        background: linear-gradient(90deg, #10b981, #34d399);
        transition: width 0.9s linear;
    }

    .sl-modal-collect-btn {
        width: 100%; padding: 15px; border: none; border-radius: 14px; cursor: pointer;
        background: linear-gradient(135deg, #10b981, #059669);
        color: #fff; font-size: 15px; font-weight: 800;
        box-shadow: 0 6px 24px -4px rgba(16,185,129,0.55);
        transition: transform 0.2s, box-shadow 0.2s;
        display: none;
    }
    .sl-modal-collect-btn.visible { display: block; }
    .sl-modal-collect-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 30px -4px rgba(16,185,129,0.65);
    }

    .sl-modal-waiting-note {
        font-size: 12px; color: rgba(255,255,255,0.35);
        margin-top: 12px;
    }

    /* Empty */
    .sl-empty {
        text-align: center; padding: 80px 24px;
        background: var(--card-bg); border-radius: var(--radius-xl);
        border: 2px dashed var(--border);
    }
    .sl-empty-icon { font-size: 64px; margin-bottom: 16px; display: block; animation: sl-float 3s ease-in-out infinite; }
    @keyframes sl-float { 0%,100% { transform: translateY(0); } 50% { transform: translateY(-10px); } }
    .sl-empty h3 { font-size: 20px; font-weight: 800; color: var(--gray-800); margin-bottom: 8px; }
    .sl-empty p  { font-size: 14px; color: var(--gray-500); max-width: 360px; margin: 0 auto; }

    @media (max-width: 768px) {
        .sl-hero { flex-direction: column; align-items: flex-start; padding: 24px 20px; }
        .sl-hero-stats { width: 100%; }
        .sl-stat-pill { flex: 1; min-width: 0; }
        .sl-hero-title { font-size: 22px; }
        .sl-grid { grid-template-columns: 1fr; }
        .sl-how { flex-direction: column; }
        .sl-how-step + .sl-how-step { border-left: none; border-top: 1px solid var(--border); }
        .sl-modal { padding: 36px 24px 28px; }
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
                    <h1 class="topbar-title">Shortlinks</h1>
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
                <div class="sl-hero">
                    <div class="sl-hero-deco">🔗</div>
                    <div class="sl-hero-left">
                        <div class="sl-hero-eyebrow">🔗 Click &amp; Earn</div>
                        <h1 class="sl-hero-title">Visit Links, <span>Earn Instantly</span></h1>
                        <p class="sl-hero-sub">Click a link, wait the required time, and collect your reward — it's that simple</p>
                    </div>
                    <div class="sl-hero-stats">
                        <div class="sl-stat-pill">
                            <div class="sl-stat-val sky"><?= e($totalLinks) ?></div>
                            <div class="sl-stat-lbl">Total Links</div>
                        </div>
                        <div class="sl-stat-pill">
                            <div class="sl-stat-val emerald"><?= e($availableLinks) ?></div>
                            <div class="sl-stat-lbl">Available</div>
                        </div>
                        <div class="sl-stat-pill">
                            <div class="sl-stat-val amber"><?= format_amount($totalSlEarned) ?></div>
                            <div class="sl-stat-lbl">Link Earned</div>
                        </div>
                    </div>
                </div>

                <!-- How it works -->
                <div class="sl-how">
                    <div class="sl-how-step">
                        <div class="sl-how-num">1</div>
                        <div class="sl-how-text">
                            <strong>Click the Link</strong>
                            <span>Opens in a new tab</span>
                        </div>
                    </div>
                    <div class="sl-how-step">
                        <div class="sl-how-num">2</div>
                        <div class="sl-how-text">
                            <strong>Wait the Timer</strong>
                            <span>Stay until it finishes</span>
                        </div>
                    </div>
                    <div class="sl-how-step">
                        <div class="sl-how-num">3</div>
                        <div class="sl-how-text">
                            <strong>Collect Reward</strong>
                            <span>Credited instantly</span>
                        </div>
                    </div>
                </div>

                <!-- Shortlinks grid -->
                <?php if (empty($shortlinks)): ?>
                <div class="sl-empty">
                    <span class="sl-empty-icon">🔗</span>
                    <h3>No Shortlinks Available</h3>
                    <p>No active shortlinks right now. Check back soon — new ones are added regularly!</p>
                </div>
                <?php else: ?>
                <div class="sl-grid">
                    <?php foreach ($shortlinks as $sl):
                        $maxPerUser = max(1, (int)($sl['max_clicks'] ?? 1));
                        $clicksDone = (int)$sl['user_clicks_today'];
                        $isDone     = $clicksDone >= $maxPerUser;
                        $pct        = min(100, round(($clicksDone / $maxPerUser) * 100));
                        $waitTime   = (int)($sl['wait_time'] ?? 15);
                        $palette    = $palettes[$sl['id'] % count($palettes)];
                        $icons      = ['🔗','🌐','📰','🛒','🎯','🎬','📡','💡'];
                        $icon       = $icons[$sl['id'] % count($icons)];
                    ?>
                    <div class="sl-card <?= $isDone ? 'done' : '' ?>">
                        <!-- Banner -->
                        <div class="sl-card-banner">
                            <div class="sl-banner-bg" style="background: linear-gradient(135deg, <?= $palette[0] ?>, <?= $palette[1] ?>)"></div>
                            <?php if ($isDone): ?>
                            <div class="sl-done-badge">✓ Done</div>
                            <?php endif; ?>
                            <div class="sl-banner-icon"><?= $icon ?></div>
                            <div class="sl-reward-float">💰 <?= format_amount($sl['reward']) ?></div>
                        </div>

                        <!-- Body -->
                        <div class="sl-card-body">
                            <h3 class="sl-card-title"><?= e($sl['title']) ?></h3>
                            <div class="sl-card-meta">
                                <span class="sl-chip reward">💰 <?= format_amount($sl['reward']) ?></span>
                                <span class="sl-chip wait">⏱ <?= e($waitTime) ?>s wait</span>
                                <?php if ($maxPerUser > 1): ?>
                                <span class="sl-chip clicks">🔁 <?= e($maxPerUser) ?>x/day</span>
                                <?php endif; ?>
                            </div>
                            <div class="sl-progress-wrap">
                                <div class="sl-progress-label">
                                    <span>Completed today</span>
                                    <span><?= e($clicksDone) ?> / <?= e($maxPerUser) ?></span>
                                </div>
                                <div class="sl-progress-track">
                                    <div class="sl-progress-fill <?= $isDone ? 'full' : 'active' ?>" style="width:<?= $pct ?>%"></div>
                                </div>
                            </div>
                        </div>

                        <!-- CTA -->
                        <div class="sl-card-footer">
                            <?php if ($isDone): ?>
                            <div class="sl-btn-done">✅ Completed Today</div>
                            <?php else: ?>
                            <button class="sl-btn-visit sl-visit-btn"
                                    data-id="<?= e($sl['id']) ?>"
                                    data-url="<?= e($sl['url']) ?>"
                                    data-wait="<?= e($waitTime) ?>"
                                    data-reward="<?= e(format_amount($sl['reward'])) ?>"
                                    data-title="<?= e(addslashes($sl['title'])) ?>">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                                Visit &amp; Earn <span class="sl-arrow">→</span>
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

    <!-- Hidden form for completion POST -->
    <form id="slCompleteForm" method="POST" style="display:none">
        <input type="hidden" name="csrf_token" value="<?= CSRF::token() ?>">
        <input type="hidden" name="complete_shortlink" value="1">
        <input type="hidden" name="shortlink_id" id="slFormId" value="">
    </form>

    <!-- Wait Timer Modal -->
    <div id="slModal" class="sl-modal-overlay" role="dialog" aria-modal="true">
        <div class="sl-modal" onclick="event.stopPropagation()">
            <!-- Ring timer -->
            <div class="sl-timer-ring-wrap">
                <svg viewBox="0 0 140 140" width="140" height="140">
                    <circle class="sl-timer-track" cx="70" cy="70" r="60"/>
                    <circle class="sl-timer-fill" id="slTimerRing" cx="70" cy="70" r="60"
                            stroke-dasharray="376.99" stroke-dashoffset="0"/>
                </svg>
                <div class="sl-timer-center">
                    <div class="sl-timer-seconds" id="slTimerNum">0</div>
                    <div class="sl-timer-label">seconds</div>
                </div>
            </div>

            <h2 class="sl-modal-title" id="slModalTitle">Waiting…</h2>
            <p class="sl-modal-sub">Keep this tab open while the link loads</p>

            <div class="sl-modal-reward-pill" id="slModalReward">💰 ₦0.00</div>

            <div class="sl-modal-progress-wrap">
                <div class="sl-modal-progress-track">
                    <div class="sl-modal-progress-fill" id="slProgressFill" style="width:0%"></div>
                </div>
            </div>

            <button class="sl-modal-collect-btn" id="slCollectBtn">
                🎉 Collect Reward Now
            </button>
            <p class="sl-modal-waiting-note" id="slWaitingNote">Please wait while the timer completes…</p>
        </div>
    </div>

    <script src="../assets/js/app.js?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'] . '/IncomePilo/assets/js/app.js') ?>"></script>
    <script>
    (function () {
        // Stagger card entrance
        document.querySelectorAll('.sl-card').forEach(function (card, i) {
            card.style.opacity = '0';
            card.style.transform = 'translateY(16px)';
            setTimeout(function () {
                card.style.transition = 'opacity 0.32s ease, transform 0.32s ease';
                card.style.opacity = '';
                card.style.transform = '';
            }, 50 + i * 60);
        });

        const modal       = document.getElementById('slModal');
        const timerNum    = document.getElementById('slTimerNum');
        const timerRing   = document.getElementById('slTimerRing');
        const progressFill= document.getElementById('slProgressFill');
        const collectBtn  = document.getElementById('slCollectBtn');
        const waitingNote = document.getElementById('slWaitingNote');
        const modalTitle  = document.getElementById('slModalTitle');
        const modalReward = document.getElementById('slModalReward');

        const CIRCUMFERENCE = 2 * Math.PI * 60; // r=60 → ≈376.99

        let timerInterval = null;
        let currentSlId   = null;
        let totalWait     = 0;

        function setRing(remaining) {
            const frac = remaining / totalWait;
            timerRing.style.strokeDashoffset = CIRCUMFERENCE * (1 - frac);
            timerRing.classList.toggle('urgent', remaining <= 5);
        }

        document.querySelectorAll('.sl-visit-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const id     = this.dataset.id;
                const url    = this.dataset.url;
                const wait   = parseInt(this.dataset.wait, 10) || 15;
                const reward = this.dataset.reward;
                const title  = this.dataset.title;

                currentSlId = id;
                totalWait   = wait;

                // Open link in new tab
                window.open(url, '_blank', 'noopener,noreferrer');

                // Reset modal
                modalTitle.textContent  = title || 'Earning Reward';
                modalReward.textContent = '💰 ' + reward;
                timerNum.textContent    = wait;
                timerRing.style.strokeDashoffset = 0;
                timerRing.classList.remove('urgent');
                progressFill.style.width = '0%';
                collectBtn.classList.remove('visible');
                waitingNote.style.display = '';
                modal.classList.add('active');

                let remaining = wait;
                clearInterval(timerInterval);
                timerInterval = setInterval(function () {
                    remaining--;
                    timerNum.textContent = remaining;
                    setRing(remaining);
                    progressFill.style.width = (((totalWait - remaining) / totalWait) * 100) + '%';

                    if (remaining <= 0) {
                        clearInterval(timerInterval);
                        timerNum.textContent = '✓';
                        timerRing.style.stroke = '#4ade80';
                        progressFill.style.width = '100%';
                        collectBtn.classList.add('visible');
                        waitingNote.style.display = 'none';
                    }
                }, 1000);
            });
        });

        collectBtn.addEventListener('click', function () {
            if (!currentSlId) return;
            document.getElementById('slFormId').value = currentSlId;
            clearInterval(timerInterval);
            modal.classList.remove('active');
            document.getElementById('slCompleteForm').submit();
        });

        // Close on backdrop click (before timer ends — just close, don't submit)
        modal.addEventListener('click', function (e) {
            if (e.target === this) {
                clearInterval(timerInterval);
                modal.classList.remove('active');
            }
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                clearInterval(timerInterval);
                modal.classList.remove('active');
            }
        });
    })();
    </script>
</body>
</html>
