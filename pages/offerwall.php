<?php
require_once '../core/bootstrap.php';
Session::start();

$db = Database::getInstance();
$loggedIn = Auth::check();
$user = $loggedIn ? Auth::user() : null;

$providers = $db->fetchAll("SELECT * FROM offerwall_providers WHERE status = 'active'");

// Offerwall widget configs (public postback/postback endpoints)
$offerwallConfigs = [
    'cpx' => ['name' => 'CPX Research', 'color' => '#FF6B6B', 'desc' => 'Complete surveys and earn rewards', 'icon' => '&#128202;'],
    'bitlabs' => ['name' => 'BitLabs', 'color' => '#4CAF50', 'desc' => 'Surveys and offers', 'icon' => '&#128175;'],
    'adgate' => ['name' => 'AdGate Media', 'color' => '#2196F3', 'desc' => 'Offers and surveys', 'icon' => '&#127873;'],
    'offertoro' => ['name' => 'OfferToro', 'color' => '#9C27B0', 'desc' => 'Offerwall and survey router', 'icon' => '&#127917;'],
    'lootably' => ['name' => 'Lootably', 'color' => '#FF9800', 'desc' => 'Playtime and offers', 'icon' => '&#127918;'],
];

$activeConfigs = [];
foreach ($providers as $p) {
    if (isset($offerwallConfigs[$p['slug']])) {
        $activeConfigs[] = array_merge($offerwallConfigs[$p['slug']], $p);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Offerwall - IncomePilo.one</title>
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

<!-- ===== OFFERWALL SECTION ===== -->
<section class="ow-page">
    <div class="ow-bg-orb ow-bg-1"></div>
    <div class="ow-bg-orb ow-bg-2"></div>
    <div class="container">
        <div class="section-header reveal">
            <div class="section-badge">&#128230; Offerwall</div>
            <h2>Earn From Partner Offers</h2>
            <p>Complete surveys, install apps, and try new products from our trusted partners. Higher-value rewards, paid straight to your wallet.</p>
        </div>

        <?php if (!empty($activeConfigs)): ?>
            <div class="ow-stats reveal">
                <div class="ow-stat">
                    <span class="ow-stat-val"><?= count($activeConfigs) ?></span>
                    <span class="ow-stat-lbl">Active Networks</span>
                </div>
                <div class="ow-stat">
                    <span class="ow-stat-val">&#8358;</span>
                    <span class="ow-stat-lbl">Paid Per Offer</span>
                </div>
                <div class="ow-stat">
                    <span class="ow-stat-val">24h</span>
                    <span class="ow-stat-lbl">Credit Time</span>
                </div>
            </div>
        <?php endif; ?>

        <div class="ow-grid">
            <?php if (empty($activeConfigs)): ?>
                <div class="ow-empty">
                    <div class="ow-empty-icon">&#127873;</div>
                    <h3>No offers available</h3>
                    <p>Offerwalls are currently being configured. Check back soon!</p>
                </div>
            <?php else: ?>
                <?php foreach ($activeConfigs as $config): ?>
                    <div class="ow-card reveal">
                        <div class="ow-card-top">
                            <div class="ow-icon" style="background:<?= $config['color'] ?>;">
                                <span><?= $config['icon'] ?></span>
                            </div>
                            <span class="ow-badge">Active</span>
                        </div>
                        <h3 class="ow-name"><?= e($config['name']) ?></h3>
                        <p class="ow-desc"><?= e($config['desc']) ?></p>
                        <div class="ow-card-foot">
                            <?php if ($loggedIn): ?>
                                <a href="#" class="btn btn-ow" onclick="openOfferwall('<?= $config['slug'] ?>');return false;">
                                    Start Earning
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
                                </a>
                            <?php else: ?>
                                <a href="login.php" class="btn btn-ow-outline">Login to Earn</a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</section>

<script src="../assets/js/app.js?v=<?= filemtime(__DIR__ . '/../assets/js/app.js') ?>"></script>
<script>
    function openOfferwall(slug) {
        const userId = <?= $loggedIn ? $user['id'] : 0 ?>;
        const postbackUrl = '../api/offerwall.php?provider=' + slug + '&user=' + userId;
        window.open(postbackUrl, '_blank', 'width=800,height=600');
    }
</script>
</body>
</html>
