<?php
require_once '../core/bootstrap.php';
Session::start();

$db = Database::getInstance();

$leaderboardType = $_GET['type'] ?? 'total';
$allowed = ['total' => 'total_earned', 'weekly' => 'total_earned', 'monthly' => 'total_earned', 'referrals' => 'total_referrals'];
$sortColumn = $allowed[$leaderboardType] ?? 'total_earned';

if ($leaderboardType === 'referrals') {
    $topEarners = $db->fetchAll(
        "SELECT username, total_referrals, total_earned FROM users WHERE status = 'active' AND total_referrals > 0 ORDER BY total_referrals DESC LIMIT 50"
    );
} else {
    // For weekly/monthly we approximate via transactions within the period
    if ($leaderboardType === 'weekly') {
        $where = "AND t.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
    } elseif ($leaderboardType === 'monthly') {
        $where = "AND t.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
    } else {
        $where = "";
    }
    $topEarners = $db->fetchAll(
        "SELECT u.username, u.total_earned, u.total_referrals,
                COALESCE(SUM(CASE WHEN t.amount > 0 THEN t.amount ELSE 0 END),0) as period_earned
         FROM users u
         LEFT JOIN transactions t ON u.id = t.user_id AND t.amount > 0 {$where}
         WHERE u.status = 'active'
         GROUP BY u.id
         ORDER BY period_earned DESC, u.total_earned DESC LIMIT 50"
    );
}

$loggedIn = Auth::check();
$user = $loggedIn ? Auth::user() : null;
$userRank = null;
if ($loggedIn) {
    $rank = 0;
    foreach ($topEarners as $i => $e) {
        if ($e['username'] === $user['username']) { $userRank = $i + 1; break; }
    }
}

$titles = [
    'total' => 'All-Time Top Earners',
    'weekly' => 'This Week\'s Top Earners',
    'monthly' => 'This Month\'s Top Earners',
    'referrals' => 'Top Referrers',
];
$pageTitle = $titles[$leaderboardType] ?? 'Leaderboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Leaderboard - IncomePilo.one</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= filemtime(__DIR__ . '/../assets/css/style.css') ?>">
    <style>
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
    </style>
</head>
<body>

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

<!-- ===== LEADERBOARD SECTION ===== -->
<section class="lb-page">
    <div class="lb-bg-orb lb-bg-1"></div>
    <div class="lb-bg-orb lb-bg-2"></div>
    <div class="container">
        <div class="section-header reveal">
            <div class="section-badge">&#127942; Leaderboard</div>
            <h2><?= e($pageTitle) ?></h2>
            <p>See who's earning the most on IncomePilo.one. Climb the ranks and earn your spot among the top earners.</p>
        </div>

        <?php if ($userRank): ?>
            <div class="lb-user-rank reveal">
                <span class="lb-ur-icon">&#11088;</span>
                <span>Your Rank: <strong>#<?= $userRank ?></strong> of <?= count($topEarners) ?> earners</span>
            </div>
        <?php endif; ?>

        <div class="lb-tabs reveal">
            <a href="?type=total" class="lb-tab <?= $leaderboardType === 'total' ? 'active' : '' ?>">
                <span class="lb-tab-icon">&#127942;</span> All Time
            </a>
            <a href="?type=weekly" class="lb-tab <?= $leaderboardType === 'weekly' ? 'active' : '' ?>">
                <span class="lb-tab-icon">&#128197;</span> Weekly
            </a>
            <a href="?type=monthly" class="lb-tab <?= $leaderboardType === 'monthly' ? 'active' : '' ?>">
                <span class="lb-tab-icon">&#128302;</span> Monthly
            </a>
            <a href="?type=referrals" class="lb-tab <?= $leaderboardType === 'referrals' ? 'active' : '' ?>">
                <span class="lb-tab-icon">&#128101;</span> Top Referrers
            </a>
        </div>

        <div class="lb-card reveal">
            <?php if (empty($topEarners)): ?>
                <div class="lb-empty">
                    <div class="lb-empty-icon">&#127942;</div>
                    <h3>No data yet</h3>
                    <p>Be the first to earn!</p>
                </div>
            <?php else: ?>
                <div class="lb-list">
                    <?php foreach ($topEarners as $index => $earner): ?>
                        <?php
                        $medal = $index === 0 ? 'gold' : ($index === 1 ? 'silver' : ($index === 2 ? 'bronze' : 'plain'));
                        $initial = strtoupper(substr($earner['username'], 0, 1));
                        $amount = $leaderboardType === 'referrals'
                            ? e($earner['total_referrals']) . ' refs'
                            : format_amount($leaderboardType === 'total' ? $earner['total_earned'] : ($earner['period_earned'] ?? 0));
                        ?>
                        <div class="lb-item <?= $medal === 'gold' || $medal === 'silver' || $medal === 'bronze' ? 'lb-item-top' : '' ?>">
                            <div class="lb-rank lb-rank-<?= $medal ?>">
                                <?php if ($medal === 'gold'): ?>&#128081;
                                <?php elseif ($medal === 'silver'): ?>&#128082;
                                <?php elseif ($medal === 'bronze'): ?>&#128083;
                                <?php else: ?><?= $index + 1 ?><?php endif; ?>
                            </div>
                            <div class="lb-avatar lb-avatar-<?= $medal ?>"><?= $initial ?></div>
                            <div class="lb-info">
                                <h4><?= e($earner['username']) ?></h4>
                                <p><?= e($earner['total_referrals']) ?> referrals</p>
                            </div>
                            <div class="lb-amount"><?= $amount ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<script src="../assets/js/app.js?v=<?= filemtime(__DIR__ . '/../assets/js/app.js') ?>"></script>
</body>
</html>
