<?php
require_once '../core/bootstrap.php';
Session::start();
Auth::requireLogin();

$db = Database::getInstance();
$user = Auth::user();
$filter = $_GET['filter'] ?? 'all';
$unreadCount = Notification::unreadCount($user['id']);

$query = "SELECT * FROM tasks WHERE status = 'active' AND (expiry_date IS NULL OR expiry_date > NOW())";
if ($filter === 'easy')        $query .= " AND difficulty = 'easy'";
elseif ($filter === 'medium')  $query .= " AND difficulty = 'medium'";
elseif ($filter === 'hard')    $query .= " AND difficulty = 'hard'";
$query .= " ORDER BY created_at DESC";
$tasks = $db->query($query)->fetchAll();

foreach ($tasks as &$task) {
    $task['completion_count'] = $db->query("SELECT COUNT(*) as count FROM task_completions WHERE task_id = ?", [$task['id']])->fetch()['count'] ?? 0;
    $task['user_completed']   = $db->query("SELECT COUNT(*) as count FROM task_completions WHERE task_id = ? AND user_id = ? AND status != 'rejected'", [$task['id'], $user['id']])->fetch()['count'] ?? 0;
}
unset($task);

// Stats for hero
$totalTasks      = $db->query("SELECT COUNT(*) as c FROM tasks WHERE status = 'active' AND (expiry_date IS NULL OR expiry_date > NOW())")->fetch()['c'] ?? 0;
$completedToday  = $db->query("SELECT COUNT(*) as c FROM task_completions WHERE user_id = ? AND DATE(completed_at) = CURDATE()", [$user['id']])->fetch()['c'] ?? 0;
$totalCompleted  = $db->query("SELECT COUNT(*) as c FROM task_completions WHERE user_id = ?", [$user['id']])->fetch()['c'] ?? 0;
$totalTaskEarned = $db->query("SELECT COALESCE(SUM(reward_amount),0) as s FROM task_completions WHERE user_id = ? AND status = 'approved'", [$user['id']])->fetch()['s'] ?? 0;

// Count per difficulty (active, not completed by user)
$easyCount   = 0; $mediumCount = 0; $hardCount = 0;
foreach ($tasks as $t) {
    if ($t['user_completed']) continue;
    if ($t['difficulty'] === 'easy')   $easyCount++;
    elseif ($t['difficulty'] === 'medium') $mediumCount++;
    elseif ($t['difficulty'] === 'hard')   $hardCount++;
}

$currentPage = 'tasks';

// Type icon map
$typeIcons = [
    'visit'    => '🌐',
    'install'  => '📲',
    'register' => '📝',
    'survey'   => '📊',
    'screenshot'=> '📸',
    'social'   => '📣',
    'custom'   => '⚙️',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tasks - IncomePilo</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'] . '/IncomePilo/assets/css/style.css') ?>">
    <link rel="stylesheet" href="../assets/css/dashboard.css?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'] . '/IncomePilo/assets/css/dashboard.css') ?>">
    <style>
    /* ── Tasks Hero Banner ── */
    .tasks-hero {
        background: linear-gradient(135deg, #0f172a 0%, #1e1b4b 45%, #0f172a 100%);
        border-radius: var(--radius-xl);
        padding: 32px 36px;
        margin-bottom: 24px;
        display: flex; align-items: center; justify-content: space-between;
        gap: 24px; position: relative; overflow: hidden;
    }
    .tasks-hero::before {
        content: '';
        position: absolute; inset: 0; pointer-events: none;
        background:
            radial-gradient(ellipse at 15% 60%, rgba(99,102,241,0.22) 0%, transparent 55%),
            radial-gradient(ellipse at 85% 30%, rgba(16,185,129,0.15) 0%, transparent 55%);
    }
    .tasks-hero-deco {
        position: absolute; right: -20px; top: -20px;
        font-size: 160px; opacity: 0.04; line-height: 1;
        pointer-events: none; user-select: none;
    }
    .tasks-hero-left { position: relative; z-index: 2; }
    .tasks-hero-eyebrow {
        display: inline-flex; align-items: center; gap: 6px;
        background: rgba(99,102,241,0.2); border: 1px solid rgba(99,102,241,0.35);
        color: #a5b4fc; font-size: 11px; font-weight: 700;
        text-transform: uppercase; letter-spacing: 1.5px;
        padding: 4px 12px; border-radius: 20px; margin-bottom: 12px;
    }
    .tasks-hero-title {
        font-size: 28px; font-weight: 900; color: #fff;
        line-height: 1.15; margin-bottom: 6px;
    }
    .tasks-hero-title span { color: #818cf8; }
    .tasks-hero-sub { font-size: 14px; color: rgba(255,255,255,0.5); }

    .tasks-hero-stats {
        display: flex; gap: 16px; position: relative; z-index: 2; flex-shrink: 0;
        flex-wrap: wrap;
    }
    .hero-stat {
        background: rgba(255,255,255,0.06);
        border: 1px solid rgba(255,255,255,0.1);
        backdrop-filter: blur(8px);
        border-radius: 14px; padding: 16px 20px; text-align: center; min-width: 90px;
        transition: background 0.2s;
    }
    .hero-stat:hover { background: rgba(255,255,255,0.1); }
    .hero-stat-value {
        font-size: 24px; font-weight: 900; color: #fff; line-height: 1;
    }
    .hero-stat-label {
        font-size: 10px; font-weight: 700; text-transform: uppercase;
        letter-spacing: 0.8px; color: rgba(255,255,255,0.45); margin-top: 4px;
    }
    .hero-stat-value.green  { color: #4ade80; }
    .hero-stat-value.indigo { color: #818cf8; }
    .hero-stat-value.amber  { color: #fbbf24; }

    /* ── Filter Bar ── */
    .tasks-filter-bar {
        display: flex; align-items: center; gap: 6px; flex-wrap: wrap;
        margin-bottom: 24px;
        background: var(--card-bg);
        border: 1px solid var(--border);
        border-radius: var(--radius-lg);
        padding: 8px 10px;
        box-shadow: var(--shadow);
    }
    .task-filter-btn {
        display: inline-flex; align-items: center; gap: 7px;
        padding: 9px 18px; border-radius: 9px;
        font-size: 13px; font-weight: 700; cursor: pointer;
        border: none; background: transparent;
        color: var(--gray-500); text-decoration: none;
        transition: all 0.18s ease; white-space: nowrap;
    }
    .task-filter-btn:hover { background: var(--gray-100); color: var(--gray-800); }
    .task-filter-btn.active {
        background: linear-gradient(135deg, #4f46e5, #7c3aed);
        color: #fff;
        box-shadow: 0 4px 14px -3px rgba(79,70,229,0.55);
    }
    .task-filter-btn .filter-pill {
        display: inline-flex; align-items: center; justify-content: center;
        min-width: 20px; height: 20px; padding: 0 6px;
        border-radius: 10px; font-size: 10px; font-weight: 800;
        background: rgba(0,0,0,0.12); color: inherit;
    }
    .task-filter-btn.active .filter-pill { background: rgba(255,255,255,0.25); color: #fff; }

    .filter-divider {
        width: 1px; height: 24px; background: var(--border); flex-shrink: 0;
    }
    .task-filter-right {
        margin-left: auto; display: flex; align-items: center; gap: 10px;
    }
    .task-count-label {
        font-size: 12px; font-weight: 600; color: var(--gray-400);
        white-space: nowrap;
    }

    /* ── Tasks Grid ── */
    .tasks-grid-new {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
        gap: 20px;
    }

    /* ── Task Card ── */
    .task-card-new {
        background: var(--card-bg);
        border: 1px solid var(--border);
        border-radius: var(--radius-lg);
        box-shadow: var(--shadow);
        display: flex; flex-direction: column;
        transition: transform 0.22s ease, box-shadow 0.22s ease;
        overflow: hidden; position: relative;
    }
    .task-card-new:hover {
        transform: translateY(-4px);
        box-shadow: 0 12px 32px -8px rgba(79,70,229,0.18), var(--shadow-lg);
    }
    .task-card-new.is-completed { opacity: 0.72; }
    .task-card-new.is-completed:hover { transform: none; box-shadow: var(--shadow); }

    /* Top accent stripe */
    .task-card-stripe {
        height: 4px; width: 100%;
    }
    .task-card-stripe.easy   { background: linear-gradient(90deg, #22c55e, #4ade80); }
    .task-card-stripe.medium { background: linear-gradient(90deg, #f59e0b, #fbbf24); }
    .task-card-stripe.hard   { background: linear-gradient(90deg, #ef4444, #f87171); }

    .task-card-body { padding: 20px 22px 0; flex: 1; display: flex; flex-direction: column; }

    /* Header row */
    .task-card-top {
        display: flex; align-items: flex-start; gap: 12px; margin-bottom: 14px;
    }
    .task-type-icon {
        width: 44px; height: 44px; border-radius: 12px; flex-shrink: 0;
        display: flex; align-items: center; justify-content: center; font-size: 20px;
    }
    .task-type-icon.visit    { background: linear-gradient(135deg, #dbeafe, #bfdbfe); }
    .task-type-icon.install  { background: linear-gradient(135deg, #dcfce7, #bbf7d0); }
    .task-type-icon.register { background: linear-gradient(135deg, #ede9fe, #ddd6fe); }
    .task-type-icon.survey   { background: linear-gradient(135deg, #fef3c7, #fde68a); }
    .task-type-icon.screenshot { background: linear-gradient(135deg, #fce7f3, #fbcfe8); }
    .task-type-icon.social   { background: linear-gradient(135deg, #ccfbf1, #99f6e4); }
    .task-type-icon.custom   { background: linear-gradient(135deg, #e0e7ff, #c7d2fe); }

    .task-card-title-wrap { flex: 1; min-width: 0; }
    .task-card-title-new {
        font-size: 15px; font-weight: 800; color: var(--gray-900); line-height: 1.3;
        margin-bottom: 4px;
        display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;
    }
    .task-type-label {
        font-size: 11px; font-weight: 700; text-transform: uppercase;
        letter-spacing: 0.5px; color: var(--gray-400);
    }

    /* Description */
    .task-card-desc-new {
        font-size: 13px; color: var(--gray-500); line-height: 1.6;
        margin-bottom: 16px; flex: 1;
        display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden;
    }

    /* Meta row */
    .task-meta-row {
        display: flex; align-items: center; gap: 8px;
        flex-wrap: wrap; margin-bottom: 14px;
    }
    .task-meta-chip {
        display: inline-flex; align-items: center; gap: 5px;
        padding: 4px 10px; border-radius: 20px;
        font-size: 11px; font-weight: 700;
    }
    .task-meta-chip.difficulty-easy   { background: #dcfce7; color: #166534; }
    .task-meta-chip.difficulty-medium { background: #fef3c7; color: #92400e; }
    .task-meta-chip.difficulty-hard   { background: #fee2e2; color: #991b1b; }
    .task-meta-chip.completions       { background: var(--gray-100); color: var(--gray-600); }
    .task-meta-chip.expiry-soon       { background: #fff7ed; color: #c2410c; }
    .task-meta-chip.proof-required    { background: #ede9fe; color: #6d28d9; }

    /* Completion progress bar */
    .task-progress-wrap { margin-bottom: 14px; }
    .task-progress-label {
        display: flex; justify-content: space-between;
        font-size: 11px; font-weight: 600; color: var(--gray-400); margin-bottom: 5px;
    }
    .task-progress-bar {
        height: 5px; border-radius: 3px; background: var(--gray-100); overflow: hidden;
    }
    .task-progress-fill {
        height: 100%; border-radius: 3px;
        background: linear-gradient(90deg, #4f46e5, #818cf8);
        transition: width 0.6s ease;
    }
    .task-progress-fill.full { background: linear-gradient(90deg, #22c55e, #4ade80); }

    /* Footer */
    .task-card-footer-new {
        padding: 14px 22px;
        border-top: 1px solid var(--gray-100);
        display: flex; align-items: center; gap: 12px;
    }
    .task-reward-badge {
        display: flex; align-items: center; gap: 6px;
    }
    .task-reward-amount {
        font-size: 20px; font-weight: 900; color: var(--success); line-height: 1;
    }
    .task-reward-label { font-size: 10px; font-weight: 700; color: var(--gray-400); text-transform: uppercase; letter-spacing: 0.5px; }

    .task-card-cta { margin-left: auto; }
    .task-btn-start {
        display: inline-flex; align-items: center; gap: 7px;
        padding: 10px 20px; border-radius: 10px;
        background: linear-gradient(135deg, #4f46e5, #7c3aed);
        color: #fff; font-size: 13px; font-weight: 800;
        border: none; cursor: pointer; text-decoration: none;
        box-shadow: 0 4px 14px -3px rgba(79,70,229,0.5);
        transition: transform 0.18s, box-shadow 0.18s;
        white-space: nowrap;
    }
    .task-btn-start:hover {
        transform: translateY(-1px);
        box-shadow: 0 6px 20px -3px rgba(79,70,229,0.6);
        color: #fff;
    }
    .task-btn-start .btn-arrow { transition: transform 0.18s; }
    .task-btn-start:hover .btn-arrow { transform: translateX(3px); }

    .task-btn-done {
        display: inline-flex; align-items: center; gap: 6px;
        padding: 10px 16px; border-radius: 10px;
        background: #dcfce7; color: #166534;
        font-size: 13px; font-weight: 800;
        border: none; cursor: default; white-space: nowrap;
    }
    .task-btn-expired {
        display: inline-flex; align-items: center; gap: 6px;
        padding: 10px 16px; border-radius: 10px;
        background: var(--gray-100); color: var(--gray-500);
        font-size: 13px; font-weight: 700;
        border: none; cursor: default; white-space: nowrap;
    }

    /* Completed overlay badge */
    .task-complete-ribbon {
        position: absolute; top: 14px; right: -1px;
        background: linear-gradient(135deg, #22c55e, #16a34a);
        color: #fff; font-size: 10px; font-weight: 800;
        text-transform: uppercase; letter-spacing: 0.8px;
        padding: 4px 12px 4px 10px; border-radius: 4px 0 0 4px;
        box-shadow: -2px 2px 8px rgba(34,197,94,0.35);
        display: flex; align-items: center; gap: 5px;
    }

    /* Empty state */
    .tasks-empty {
        text-align: center; padding: 80px 24px;
        background: var(--card-bg); border-radius: var(--radius-xl);
        border: 2px dashed var(--border);
    }
    .tasks-empty-icon { font-size: 64px; margin-bottom: 16px; display: block; animation: float 3s ease-in-out infinite; }
    @keyframes float { 0%,100% { transform: translateY(0); } 50% { transform: translateY(-10px); } }
    .tasks-empty h3 { font-size: 20px; font-weight: 800; color: var(--gray-800); margin-bottom: 8px; }
    .tasks-empty p  { font-size: 14px; color: var(--gray-500); max-width: 360px; margin: 0 auto; }

    /* Responsive */
    @media (max-width: 768px) {
        .tasks-hero { flex-direction: column; align-items: flex-start; padding: 24px 20px; }
        .tasks-hero-stats { width: 100%; }
        .hero-stat { flex: 1; min-width: 0; }
        .tasks-hero-title { font-size: 22px; }
        .tasks-grid-new { grid-template-columns: 1fr; }
        .tasks-filter-bar { gap: 4px; }
        .task-filter-btn { padding: 8px 12px; font-size: 12px; }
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
                    <h1 class="topbar-title">Tasks</h1>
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

                <!-- Hero Banner -->
                <div class="tasks-hero">
                    <div class="tasks-hero-deco">📋</div>
                    <div class="tasks-hero-left">
                        <div class="tasks-hero-eyebrow">🎯 Earn by completing tasks</div>
                        <h1 class="tasks-hero-title">Complete <span>Tasks,</span> Earn Rewards</h1>
                        <p class="tasks-hero-sub">Pick a task below, follow the instructions and get paid instantly</p>
                    </div>
                    <div class="tasks-hero-stats">
                        <div class="hero-stat">
                            <div class="hero-stat-value indigo"><?= e($totalTasks) ?></div>
                            <div class="hero-stat-label">Available</div>
                        </div>
                        <div class="hero-stat">
                            <div class="hero-stat-value green"><?= e($completedToday) ?></div>
                            <div class="hero-stat-label">Done Today</div>
                        </div>
                        <div class="hero-stat">
                            <div class="hero-stat-value amber"><?= format_amount($totalTaskEarned) ?></div>
                            <div class="hero-stat-label">Task Earned</div>
                        </div>
                    </div>
                </div>

                <!-- Filter Bar -->
                <div class="tasks-filter-bar">
                    <a href="?filter=all" class="task-filter-btn <?= $filter === 'all' ? 'active' : '' ?>">
                        All <span class="filter-pill"><?= e($totalTasks) ?></span>
                    </a>
                    <div class="filter-divider"></div>
                    <a href="?filter=easy" class="task-filter-btn <?= $filter === 'easy' ? 'active' : '' ?>">
                        🟢 Easy <span class="filter-pill"><?= e($easyCount) ?></span>
                    </a>
                    <a href="?filter=medium" class="task-filter-btn <?= $filter === 'medium' ? 'active' : '' ?>">
                        🟡 Medium <span class="filter-pill"><?= e($mediumCount) ?></span>
                    </a>
                    <a href="?filter=hard" class="task-filter-btn <?= $filter === 'hard' ? 'active' : '' ?>">
                        🔴 Hard <span class="filter-pill"><?= e($hardCount) ?></span>
                    </a>
                    <div class="task-filter-right">
                        <span class="task-count-label"><?= count($tasks) ?> task<?= count($tasks) !== 1 ? 's' : '' ?> found</span>
                    </div>
                </div>

                <!-- Tasks Grid -->
                <?php if (empty($tasks)): ?>
                <div class="tasks-empty">
                    <span class="tasks-empty-icon">📋</span>
                    <h3>No Tasks Available</h3>
                    <p>There are no tasks matching this filter right now. Check back later or try a different category.</p>
                </div>
                <?php else: ?>
                <div class="tasks-grid-new">
                    <?php foreach ($tasks as $task):
                        $isExpired   = $task['expiry_date'] && strtotime($task['expiry_date']) < time();
                        $isCompleted = (bool)$task['user_completed'];
                        $icon        = $typeIcons[$task['type']] ?? '⚙️';
                        $maxComp     = (int)$task['max_completions'];
                        $curComp     = (int)$task['completion_count'];
                        $isFull      = $maxComp > 0 && $curComp >= $maxComp;
                        $fillPct     = $maxComp > 0 ? min(100, round(($curComp / $maxComp) * 100)) : null;

                        // Expiry countdown
                        $expirySoon = false;
                        $expiryText = '';
                        if ($task['expiry_date'] && !$isExpired) {
                            $diff = strtotime($task['expiry_date']) - time();
                            if ($diff < 86400) {
                                $expirySoon = true;
                                $hours = floor($diff / 3600);
                                $mins  = floor(($diff % 3600) / 60);
                                $expiryText = $hours > 0 ? "Expires in {$hours}h" : "Expires in {$mins}m";
                            }
                        }
                    ?>
                    <div class="task-card-new <?= $isCompleted ? 'is-completed' : '' ?>">
                        <!-- Difficulty stripe -->
                        <div class="task-card-stripe <?= e($task['difficulty']) ?>"></div>

                        <?php if ($isCompleted): ?>
                        <div class="task-complete-ribbon">✓ Done</div>
                        <?php endif; ?>

                        <div class="task-card-body">
                            <!-- Top -->
                            <div class="task-card-top">
                                <div class="task-type-icon <?= e($task['type']) ?>"><?= $icon ?></div>
                                <div class="task-card-title-wrap">
                                    <div class="task-card-title-new"><?= e($task['title']) ?></div>
                                    <div class="task-type-label"><?= e(ucfirst($task['type'])) ?> Task</div>
                                </div>
                            </div>

                            <!-- Description -->
                            <p class="task-card-desc-new"><?= e(mb_substr($task['description'], 0, 130)) ?><?= mb_strlen($task['description']) > 130 ? '…' : '' ?></p>

                            <!-- Meta chips -->
                            <div class="task-meta-row">
                                <span class="task-meta-chip difficulty-<?= e($task['difficulty']) ?>">
                                    <?php if ($task['difficulty'] === 'easy'): ?>🟢
                                    <?php elseif ($task['difficulty'] === 'medium'): ?>🟡
                                    <?php else: ?>🔴<?php endif; ?>
                                    <?= e(ucfirst($task['difficulty'])) ?>
                                </span>
                                <span class="task-meta-chip completions">👥 <?= e($curComp) ?> completed</span>
                                <?php if ($expirySoon): ?>
                                <span class="task-meta-chip expiry-soon">⏰ <?= e($expiryText) ?></span>
                                <?php endif; ?>
                                <?php if ($task['require_proof']): ?>
                                <span class="task-meta-chip proof-required">📸 Proof needed</span>
                                <?php endif; ?>
                            </div>

                            <!-- Progress bar (only when max_completions is set) -->
                            <?php if ($fillPct !== null): ?>
                            <div class="task-progress-wrap">
                                <div class="task-progress-label">
                                    <span>Slots used</span>
                                    <span><?= e($curComp) ?> / <?= e($maxComp) ?></span>
                                </div>
                                <div class="task-progress-bar">
                                    <div class="task-progress-fill <?= $fillPct >= 100 ? 'full' : '' ?>" style="width:<?= $fillPct ?>%"></div>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>

                        <!-- Footer -->
                        <div class="task-card-footer-new">
                            <div class="task-reward-badge">
                                <div>
                                    <div class="task-reward-amount"><?= format_amount($task['reward']) ?></div>
                                    <div class="task-reward-label">Reward</div>
                                </div>
                            </div>
                            <div class="task-card-cta">
                                <?php if ($isExpired): ?>
                                    <span class="task-btn-expired">⏰ Expired</span>
                                <?php elseif ($isFull && !$isCompleted): ?>
                                    <span class="task-btn-expired">🔒 Full</span>
                                <?php elseif ($isCompleted): ?>
                                    <span class="task-btn-done">✅ Completed</span>
                                <?php else: ?>
                                    <a href="task-detail.php?id=<?= e($task['id']) ?>" class="task-btn-start">
                                        Start Task <span class="btn-arrow">→</span>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

            </div><!-- /.content -->
        </main>
    </div>

    <script src="../assets/js/app.js?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'] . '/IncomePilo/assets/js/app.js') ?>"></script>
    <script>
    // Stagger card entrance animation
    document.querySelectorAll('.task-card-new').forEach(function(card, i) {
        card.style.opacity = '0';
        card.style.transform = 'translateY(18px)';
        setTimeout(function() {
            card.style.transition = 'opacity 0.35s ease, transform 0.35s ease';
            card.style.opacity = '';
            card.style.transform = '';
        }, 60 + i * 55);
    });
    </script>
</body>
</html>
