<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
require_once 'core/bootstrap.php';
Session::start();

$db = Database::getInstance();
$loggedIn = Auth::check();

$totalUsers = $db->count('users');
$totalPaid = $db->fetch("SELECT COALESCE(SUM(amount),0) as t FROM withdrawals WHERE status = 'paid'")['t'] ?? 0;
$totalEarned = $db->fetch("SELECT COALESCE(SUM(amount),0) as t FROM transactions WHERE amount > 0")['t'] ?? 0;
$activeUsers = $db->fetch("SELECT COUNT(DISTINCT id) as t FROM users WHERE status = 'active' AND last_login >= DATE_SUB(NOW(), INTERVAL 30 DAY)")['t'] ?? 0;
$completedTasks = $db->count('task_completions', "status = 'approved'") ?? 0;
$totalWithdrawals = $db->count('withdrawals', "status = 'paid'") ?? 0;

$announcements = $db->fetchAll("SELECT * FROM announcements WHERE is_active = 1 ORDER BY created_at DESC LIMIT 3");
$headerAds = $db->fetchAll("SELECT * FROM banners WHERE position = 'header' AND status = 'active' LIMIT 2");
$sidebarAds = $db->fetchAll("SELECT * FROM banners WHERE position = 'sidebar' AND status = 'active' LIMIT 2");
$footerAds = $db->fetchAll("SELECT * FROM banners WHERE position = 'footer' AND status = 'active' LIMIT 2");

$recentWithdrawals = $db->fetchAll("
    SELECT w.amount, w.payment_method, w.created_at, u.username
    FROM withdrawals w
    JOIN users u ON w.user_id = u.id
    WHERE w.status = 'paid'
    ORDER BY w.created_at DESC
    LIMIT 6
");

$siteName = Settings::get('site_name', 'IncomePilo.one');
$metaTitle = Settings::get('meta_title', 'IncomePilo.one - Earn Money Online');
$metaDesc = Settings::get('meta_description', 'Join IncomePilo.one to earn money by completing tasks, watching ads, and more.');
$maintenanceMode = Settings::get('maintenance_mode', '0') === '1';

if ($maintenanceMode && !$loggedIn) {
    require_once 'pages/maintenance.php';
    exit;
}

function maskName($name) {
    $len = strlen($name);
    if ($len <= 3) return $name[0] . str_repeat('*', $len - 1);
    return substr($name, 0, 2) . str_repeat('*', $len - 2);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($metaTitle) ?></title>
    <meta name="description" content="<?= e($metaDesc) ?>">
    <meta name="keywords" content="earn money online, make money online, Nigeria, tasks, PTC, referrals, paid to click">
    <meta name="robots" content="index, follow">
    <meta property="og:title" content="<?= e($metaTitle) ?>">
    <meta property="og:description" content="<?= e($metaDesc) ?>">
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?= e(site_url()) ?>">
    <link rel="canonical" href="<?= e(site_url()) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . '/assets/css/style.css') ?>">
</head>
<body>

<!-- ===== 1. HEADER & NAVIGATION ===== -->
<header class="home-header" id="homeHeader">
    <!-- Top accent bar -->
    <div class="nav-accent-bar" aria-hidden="true"></div>

    <div class="container nav-container">
        <!-- Logo -->
        <a href="index.php" class="nav-logo" aria-label="IncomePilo Home">
            <div class="nav-logo-img-wrap">
                <img src="assets/images/logo.jpg" alt="IncomePilo Logo" class="nav-logo-img" width="38" height="38">
            </div>
            <div class="nav-logo-text-wrap">
                <span class="nav-logo-name">IncomePilo</span><span class="nav-logo-tld">.one</span>
            </div>
        </a>

        <!-- Desktop navigation -->
        <nav class="desktop-nav" aria-label="Main navigation">
            <!-- Page links pill group -->
            <div class="nav-pill-group">
                <a href="#how-it-works" class="nav-link">How It Works</a>
                <a href="#ways-to-earn" class="nav-link">Earn</a>
                <a href="#faq" class="nav-link">FAQ</a>
                <a href="#about" class="nav-link">About</a>
            </div>

            <span class="nav-divider"></span>

            <!-- External links -->
            <a href="pages/leaderboard.php" class="nav-link nav-link-icon">
                <span class="nav-link-emoji">&#127942;</span> Leaderboard
            </a>
            <a href="pages/offerwall.php" class="nav-link nav-link-icon">
                <span class="nav-link-emoji">&#128230;</span> Offerwall
            </a>

            <span class="nav-divider"></span>

            <!-- CTA buttons -->
            <?php if ($loggedIn): ?>
                <a href="pages/dashboard.php" class="btn btn-dashboard">
                    <span class="btn-dashboard-dot"></span>
                    Dashboard
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>
                </a>
            <?php else: ?>
                <a href="pages/login.php" class="btn btn-nav-login">Login</a>
                <a href="pages/register.php" class="btn btn-register">
                    Get Started Free
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
                </a>
            <?php endif; ?>
        </nav>

        <!-- Mobile hamburger -->
        <button class="hamburger" id="mobileMenuBtn" aria-label="Toggle menu" aria-expanded="false">
            <span class="hamburger-line"></span>
            <span class="hamburger-line"></span>
            <span class="hamburger-line"></span>
        </button>
    </div>
</header>

<!-- Mobile Menu -->
<div class="mobile-overlay" id="mobileOverlay"></div>
<div class="mobile-nav" id="mobileNav" aria-hidden="true" role="dialog" aria-modal="true" aria-label="Navigation menu">

    <!-- Header: logo + live badge + close -->
    <div class="mobile-nav-header">
        <div class="mn-header-brand">
            <div class="mn-logo-wrap">
                <img src="assets/images/logo.jpg" alt="IncomePilo" class="mn-logo-img">
                <span class="mn-logo-live" aria-label="Live platform"></span>
            </div>
            <div class="mn-header-text">
                <span class="mn-site-name">IncomePilo<span class="mn-tld">.one</span></span>
                <span class="mn-tagline">Earn &bull; Withdraw &bull; Grow</span>
            </div>
        </div>
        <button class="mn-close" id="mobileMenuClose" aria-label="Close navigation">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
        </button>
    </div>

    <!-- Stats strip -->
    <div class="mn-stats-strip">
        <div class="mn-stat">
            <span class="mn-stat-val">&#8358;<?= number_format($totalPaid) ?></span>
            <span class="mn-stat-lbl">Paid Out</span>
        </div>
        <div class="mn-stat-sep"></div>
        <div class="mn-stat">
            <span class="mn-stat-val"><?= number_format($totalUsers) ?>+</span>
            <span class="mn-stat-lbl">Members</span>
        </div>
        <div class="mn-stat-sep"></div>
        <div class="mn-stat">
            <span class="mn-stat-val">11+</span>
            <span class="mn-stat-lbl">Earn Ways</span>
        </div>
    </div>

    <!-- Scrollable body -->
    <div class="mobile-nav-body">

        <!-- Quick icon grid -->
        <div class="mn-quick-grid">
            <a href="#how-it-works" class="mn-quick-item mobile-nav-link">
                <div class="mn-quick-icon" style="background:rgba(99,102,241,0.15);color:#818CF8">&#128218;</div>
                <span>How It Works</span>
            </a>
            <a href="#ways-to-earn" class="mn-quick-item mobile-nav-link">
                <div class="mn-quick-icon" style="background:rgba(245,158,11,0.15);color:#FBBF24">&#128176;</div>
                <span>Ways to Earn</span>
            </a>
            <a href="#faq" class="mn-quick-item mobile-nav-link">
                <div class="mn-quick-icon" style="background:rgba(16,185,129,0.15);color:#4ADE80">&#10067;</div>
                <span>FAQ</span>
            </a>
            <a href="#about" class="mn-quick-item mobile-nav-link">
                <div class="mn-quick-icon" style="background:rgba(59,130,246,0.15);color:#60A5FA">&#127970;</div>
                <span>About Us</span>
            </a>
        </div>

        <!-- Explore section -->
        <div class="mn-section">
            <span class="mn-section-label">Explore</span>
            <div class="mn-list">
                <a href="pages/leaderboard.php" class="mn-list-item mobile-nav-link">
                    <div class="mn-list-icon" style="background:rgba(245,158,11,0.12);color:#FBBF24">&#127942;</div>
                    <div class="mn-list-text">
                        <span class="mn-list-title">Leaderboard</span>
                        <span class="mn-list-sub">See top earners</span>
                    </div>
                    <svg class="mn-list-arrow" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>
                </a>
                <a href="pages/offerwall.php" class="mn-list-item mobile-nav-link">
                    <div class="mn-list-icon" style="background:rgba(139,92,246,0.12);color:#A78BFA">&#128230;</div>
                    <div class="mn-list-text">
                        <span class="mn-list-title">Offerwall</span>
                        <span class="mn-list-sub">Premium offers & rewards</span>
                    </div>
                    <svg class="mn-list-arrow" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>
                </a>
            </div>
        </div>

        <!-- Account section -->
        <div class="mn-section">
            <span class="mn-section-label">Account</span>
            <?php if ($loggedIn): ?>
                <a href="pages/dashboard.php" class="mn-list-item mn-dashboard-item mobile-nav-link">
                    <div class="mn-list-icon" style="background:rgba(16,185,129,0.15);color:#4ADE80">&#128202;</div>
                    <div class="mn-list-text">
                        <span class="mn-list-title">My Dashboard</span>
                        <span class="mn-list-sub">View earnings &amp; tasks</span>
                    </div>
                    <svg class="mn-list-arrow" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>
                </a>
            <?php else: ?>
                <a href="pages/login.php" class="mn-list-item mobile-nav-link">
                    <div class="mn-list-icon" style="background:rgba(99,102,241,0.12);color:#818CF8">&#128274;</div>
                    <div class="mn-list-text">
                        <span class="mn-list-title">Login</span>
                        <span class="mn-list-sub">Access your account</span>
                    </div>
                    <svg class="mn-list-arrow" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>
                </a>
            <?php endif; ?>
        </div>

    </div><!-- /mobile-nav-body -->

    <!-- Sticky CTA footer -->
    <?php if (!$loggedIn): ?>
    <div class="mn-cta-footer">
        <a href="pages/register.php" class="mn-cta-btn mobile-nav-link">
            <span class="mn-cta-icon">&#9889;</span>
            <div class="mn-cta-text">
                <span class="mn-cta-title">Create Free Account</span>
                <span class="mn-cta-sub">Join <?= number_format($totalUsers) ?>+ earners today</span>
            </div>
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
        </a>
    </div>
    <?php endif; ?>

</div><!-- /mobile-nav -->

<!-- ===== ANNOUNCEMENTS ===== -->
<?php if (!empty($announcements)): ?>
<div class="home-announcements">
    <?php foreach ($announcements as $a): ?>
        <div class="alert alert-<?= $a['type'] === 'maintenance' ? 'warning' : 'info' ?>">
            <strong><?= e($a['title']) ?>:</strong> <?= e($a['message']) ?>
        </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<!-- ===== 2. HERO SECTION ===== -->
<section class="hero-home">
    <!-- Animated background particles -->
    <div class="hero-particles" aria-hidden="true">
        <span class="hero-particle" style="--x:10%;--y:20%;--s:8px;--d:0s"></span>
        <span class="hero-particle" style="--x:80%;--y:15%;--s:5px;--d:1.2s"></span>
        <span class="hero-particle" style="--x:25%;--y:75%;--s:6px;--d:2s"></span>
        <span class="hero-particle" style="--x:65%;--y:60%;--s:9px;--d:0.5s"></span>
        <span class="hero-particle" style="--x:90%;--y:80%;--s:4px;--d:3s"></span>
        <span class="hero-particle" style="--x:45%;--y:35%;--s:7px;--d:1.8s"></span>
    </div>
    <div class="hero-inner">
        <div class="hero-layout">
            <!-- Left: Copy -->
            <div class="hero-copy">
                <div class="hero-badge">
                    <span class="hero-badge-dot"></span>
                    Trusted by <?= number_format($totalUsers) ?>+ Users Worldwide
                </div>
                <h1>Earn Money Online<br>Anytime, <span class="highlight">Anywhere</span></h1>
                <p class="hero-sub">Complete tasks, watch ads, refer friends, and withdraw your earnings to your bank account or crypto wallet. Start earning in minutes.</p>

                <!-- Quick earn stats strip -->
                <div class="hero-stats-strip">
                    <div class="hss-item">
                        <span class="hss-val">&#8358;<?= number_format($totalPaid) ?></span>
                        <span class="hss-lbl">Total Paid Out</span>
                    </div>
                    <div class="hss-divider"></div>
                    <div class="hss-item">
                        <span class="hss-val"><?= number_format($totalUsers) ?>+</span>
                        <span class="hss-lbl">Members</span>
                    </div>
                    <div class="hss-divider"></div>
                    <div class="hss-item">
                        <span class="hss-val">11+</span>
                        <span class="hss-lbl">Earn Methods</span>
                    </div>
                </div>

                <div class="hero-actions">
                    <?php if ($loggedIn): ?>
                        <a href="pages/dashboard.php" class="btn btn-hero-primary">
                            <span>Go to Dashboard</span>
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
                        </a>
                    <?php else: ?>
                        <a href="pages/register.php" class="btn btn-hero-primary">
                            <span>Get Started Free</span>
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
                        </a>
                        <a href="pages/login.php" class="btn btn-hero-outline">Login</a>
                    <?php endif; ?>
                </div>
                <div class="hero-trust">
                    <div class="hero-trust-item"><span class="check">&#10003;</span> Free to Join</div>
                    <div class="hero-trust-item"><span class="check">&#10003;</span> Instant Payments</div>
                    <div class="hero-trust-item"><span class="check">&#10003;</span> 24/7 Support</div>
                </div>
            </div>

            <!-- Right: Sliding Image Cards -->
            <div class="hero-visual">
                <div class="hero-slider-wrap" role="region" aria-label="Platform highlights slideshow">

                    <!-- Slides -->
                    <div class="hero-slider" id="heroSlider">
                        <div class="hero-slide active">
                            <div class="hs-img-wrap">
                                <img src="assets/images/banner1.jpg" alt="Start Earning Today" loading="eager">
                                <div class="hs-overlay"></div>
                            </div>
                            <div class="hs-card-body">
                                <div class="hs-tag">&#127881; Get Started</div>
                                <h3>Your Earning Journey Starts Here</h3>
                                <p>Join thousands already withdrawing daily from Nigeria and worldwide.</p>
                                <div class="hs-meta">
                                    <span class="hs-meta-item">&#128176; Welcome Bonus</span>
                                    <span class="hs-meta-item">&#9889; Instant Signup</span>
                                </div>
                            </div>
                        </div>

                        <div class="hero-slide">
                            <div class="hs-img-wrap">
                                <img src="assets/images/banner2.jpg" alt="Multiple Ways to Earn" loading="lazy">
                                <div class="hs-overlay"></div>
                            </div>
                            <div class="hs-card-body">
                                <div class="hs-tag">&#128176; Earn Methods</div>
                                <h3>11+ Ways to Grow Your Income</h3>
                                <p>Tasks, PTC, offerwalls, spin-to-win, shortlinks — every action rewards you.</p>
                                <div class="hs-meta">
                                    <span class="hs-meta-item">&#127919; Daily Tasks</span>
                                    <span class="hs-meta-item">&#127881; Spin & Win</span>
                                </div>
                            </div>
                        </div>

                        <div class="hero-slide">
                            <div class="hs-img-wrap">
                                <img src="assets/images/banner3.jpg" alt="Fast & Secure Withdrawals" loading="lazy">
                                <div class="hs-overlay"></div>
                            </div>
                            <div class="hs-card-body">
                                <div class="hs-tag">&#128640; Withdrawals</div>
                                <h3>Fast &amp; Secure Cash Out</h3>
                                <p>Bank transfer or crypto — your earnings delivered within 24 hours.</p>
                                <div class="hs-meta">
                                    <span class="hs-meta-item">&#128179; Bank Transfer</span>
                                    <span class="hs-meta-item">&#9741; Crypto Pay</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Prev / Next arrows -->
                    <button class="hs-arrow hs-prev" id="hsPrev" aria-label="Previous slide">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"/></svg>
                    </button>
                    <button class="hs-arrow hs-next" id="hsNext" aria-label="Next slide">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>
                    </button>

                    <!-- Dots -->
                    <div class="hs-dots" role="tablist" aria-label="Slide navigation">
                        <button class="hs-dot active" data-slide="0" aria-label="Slide 1" aria-selected="true" role="tab"></button>
                        <button class="hs-dot" data-slide="1" aria-label="Slide 2" aria-selected="false" role="tab"></button>
                        <button class="hs-dot" data-slide="2" aria-label="Slide 3" aria-selected="false" role="tab"></button>
                    </div>

                    <!-- Progress bar -->
                    <div class="hs-progress" aria-hidden="true">
                        <div class="hs-progress-fill" id="hsProgress"></div>
                    </div>
                </div>

                <!-- Floating stat badges -->
                <div class="hero-float hero-float-1">
                    <span class="hf-icon">&#128176;</span>
                    <div>
                        <div class="hf-val">+&#8358;2,500</div>
                        <div class="hf-label">Task Earned</div>
                    </div>
                </div>
                <div class="hero-float hero-float-2">
                    <span class="hf-icon">&#127942;</span>
                    <div>
                        <div class="hf-val">#12</div>
                        <div class="hf-label">Leaderboard</div>
                    </div>
                </div>
                <div class="hero-float hero-float-3">
                    <span class="hf-icon">&#128640;</span>
                    <div>
                        <div class="hf-val">Paid</div>
                        <div class="hf-label">Last Withdrawal</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ===== 11a. AD BANNER: HEADER ===== -->
<?php if (!empty($headerAds)): ?>
<?php foreach ($headerAds as $ad): ?>
<div class="ad-banner-header">
    <div class="container">
        <div class="ad-placeholder"><?= $ad['code'] ?></div>
    </div>
</div>
<?php endforeach; ?>
<?php endif; ?>

<!-- ===== 3. HOW IT WORKS ===== -->
<section class="how-it-works" id="how-it-works">
    <div class="hiw-bg-shape hiw-bg-1"></div>
    <div class="hiw-bg-shape hiw-bg-2"></div>
    <div class="container">
        <div class="section-header reveal">
            <div class="section-badge">Simple Process</div>
            <h2>How It Works</h2>
            <p>Start earning in four easy steps. No experience needed.</p>
        </div>
        <div class="steps-timeline">
            <!-- Step 1 -->
            <div class="step-item reveal">
                <div class="step-left">
                    <div class="step-icon-wrap">
                        <div class="step-icon">
                            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><line x1="20" y1="8" x2="20" y2="14"/><line x1="23" y1="11" x2="17" y2="11"/></svg>
                        </div>
                        <span class="step-num">01</span>
                    </div>
                    <div class="step-line"></div>
                </div>
                <div class="step-right">
                    <div class="step-content">
                        <h3>Create Account</h3>
                        <p>Register a free account in under a minute. No credit card required.</p>
                    </div>
                    <div class="step-visual">
                        <div class="step-mini-card">
                            <div class="smc-avatar"></div>
                            <div class="smc-lines"><span></span><span></span></div>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Step 2 -->
            <div class="step-item reveal">
                <div class="step-left">
                    <div class="step-icon-wrap">
                        <div class="step-icon">
                            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="3" width="20" height="14" rx="2" ry="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>
                        </div>
                        <span class="step-num">02</span>
                    </div>
                    <div class="step-line"></div>
                </div>
                <div class="step-right">
                    <div class="step-content">
                        <h3>Complete Tasks</h3>
                        <p>Browse and complete available earning activities that interest you.</p>
                    </div>
                    <div class="step-visual">
                        <div class="step-mini-card step-mini-tasks">
                            <div class="smc-task"><span class="smc-check">&#10003;</span> Watch Ad</div>
                            <div class="smc-task"><span class="smc-check">&#10003;</span> Daily Check-in</div>
                            <div class="smc-task active"><span class="smc-dots">...</span> Shortlink</div>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Step 3 -->
            <div class="step-item reveal">
                <div class="step-left">
                    <div class="step-icon-wrap">
                        <div class="step-icon">
                            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                        </div>
                        <span class="step-num">03</span>
                    </div>
                    <div class="step-line"></div>
                </div>
                <div class="step-right">
                    <div class="step-content">
                        <h3>Accumulate Rewards</h3>
                        <p>Watch your earnings grow as rewards are credited to your wallet instantly.</p>
                    </div>
                    <div class="step-visual">
                        <div class="step-mini-card step-mini-balance">
                            <div class="smc-bal-label">Balance</div>
                            <div class="smc-bal-amount">&#8358;12,500</div>
                            <div class="smc-bar"><div class="smc-bar-fill"></div></div>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Step 4 -->
            <div class="step-item reveal">
                <div class="step-left">
                    <div class="step-icon-wrap">
                        <div class="step-icon">
                            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="23 6 13.5 15.5 8.5 10.5 1 18"/><polyline points="17 6 23 6 23 12"/></svg>
                        </div>
                        <span class="step-num">04</span>
                    </div>
                </div>
                <div class="step-right">
                    <div class="step-content">
                        <h3>Withdraw Earnings</h3>
                        <p>Cash out securely to your bank account or crypto wallet anytime.</p>
                    </div>
                    <div class="step-visual">
                        <div class="step-mini-card step-mini-withdraw">
                            <div class="smc-w-icon">&#128179;</div>
                            <div class="smc-w-text">
                                <span class="smc-w-label">Withdrawal</span>
                                <span class="smc-w-status">Completed &#10003;</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ===== 3b. IMAGE SHOWCASE ===== -->
<section class="img-showcase">
    <div class="container">
        <div class="section-header reveal">
            <div class="section-badge">Platform Highlights</div>
            <h2>Built for Earners Like You</h2>
            <p>A modern, trusted platform with real opportunities to grow your income every day.</p>
        </div>

        <!-- Hero banner strip: banner1 full-width with overlay text -->
        <div class="imgshow-hero reveal">
            <div class="imgshow-hero-img">
                <img src="assets/images/banner1.jpg" alt="IncomePilo Earning Platform" loading="lazy">
                <div class="imgshow-hero-overlay">
                    <div class="imgshow-hero-content">
                        <span class="imgshow-pill">&#127881; Start Today</span>
                        <h3>Your Earning Journey Begins Here</h3>
                        <p>Thousands of users across Nigeria are already withdrawing daily. Join them now.</p>
                        <?php if (!$loggedIn): ?>
                            <a href="pages/register.php" class="btn imgshow-cta-btn">Get Started Free &rarr;</a>
                        <?php else: ?>
                            <a href="pages/dashboard.php" class="btn imgshow-cta-btn">Go to Dashboard &rarr;</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Two-column grid: banner2 + banner3 -->
        <div class="imgshow-grid reveal">
            <div class="imgshow-card">
                <div class="imgshow-card-img">
                    <img src="assets/images/banner2.jpg" alt="Multiple Ways to Earn" loading="lazy">
                    <div class="imgshow-card-overlay"></div>
                </div>
                <div class="imgshow-card-body">
                    <div class="imgshow-card-icon">&#128176;</div>
                    <h4>Multiple Earning Methods</h4>
                    <p>From tasks and PTC to offerwalls and spin-to-win — every action rewards you.</p>
                    <a href="#ways-to-earn" class="imgshow-link">Explore methods &rarr;</a>
                </div>
            </div>

            <div class="imgshow-card">
                <div class="imgshow-card-img">
                    <img src="assets/images/banner3.jpg" alt="Fast & Secure Withdrawals" loading="lazy">
                    <div class="imgshow-card-overlay"></div>
                </div>
                <div class="imgshow-card-body">
                    <div class="imgshow-card-icon">&#128640;</div>
                    <h4>Fast &amp; Secure Withdrawals</h4>
                    <p>Bank transfers and crypto payouts processed promptly, every time.</p>
                    <a href="pages/<?= $loggedIn ? 'withdrawals' : 'register' ?>.php" class="imgshow-link">Withdraw now &rarr;</a>
                </div>
            </div>
        </div>

        <!-- Floating logo / trust badge strip -->
        <div class="imgshow-trust reveal">
            <div class="imgshow-trust-logo">
                <img src="assets/images/logo.jpg" alt="IncomePilo Logo" loading="lazy">
            </div>
            <div class="imgshow-trust-items">
                <div class="imgshow-trust-item">
                    <span class="imgshow-trust-icon">&#128274;</span>
                    <span class="imgshow-trust-label">SSL Secured</span>
                </div>
                <div class="imgshow-trust-sep"></div>
                <div class="imgshow-trust-item">
                    <span class="imgshow-trust-icon">&#9989;</span>
                    <span class="imgshow-trust-label">Verified Payouts</span>
                </div>
                <div class="imgshow-trust-sep"></div>
                <div class="imgshow-trust-item">
                    <span class="imgshow-trust-icon">&#127775;</span>
                    <span class="imgshow-trust-label">Top Rated Platform</span>
                </div>
                <div class="imgshow-trust-sep"></div>
                <div class="imgshow-trust-item">
                    <span class="imgshow-trust-icon">&#128205;</span>
                    <span class="imgshow-trust-label">Nigeria & Worldwide</span>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ===== 4. WAYS TO EARN ===== -->
<section class="ways-to-earn" id="ways-to-earn">
    <div class="wte-bg-shape wte-bg-1"></div>
    <div class="wte-bg-shape wte-bg-2"></div>
    <div class="container">
        <div class="section-header reveal">
            <div class="section-badge">Earning Methods</div>
            <h2>Multiple Ways to Earn</h2>
            <p>Diversify your income with our wide range of earning opportunities.</p>
        </div>

        <!-- Featured row -->
        <div class="wte-featured reveal">
            <div class="wte-feat-card wte-feat-primary">
                <div class="wte-feat-icon">
                    <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><line x1="20" y1="8" x2="20" y2="14"/><line x1="23" y1="11" x2="17" y2="11"/></svg>
                </div>
                <div class="wte-feat-badge">Most Popular</div>
                <h3>Referral Program</h3>
                <p>Invite friends and earn commissions on every task they complete. Share your link and earn passively.</p>
                <div class="wte-feat-stat">
                    <span class="wte-fs-val">10%</span>
                    <span class="wte-fs-label">commission per referral</span>
                </div>
            </div>
            <div class="wte-feat-card wte-feat-accent">
                <div class="wte-feat-icon">
                    <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                </div>
                <div class="wte-feat-badge wte-feat-badge-amber">Daily Reward</div>
                <h3>Daily Check-in</h3>
                <p>Check in every day to build your streak and earn increasing rewards over time.</p>
                <div class="wte-feat-stat">
                    <span class="wte-fs-val">&#8358;500</span>
                    <span class="wte-fs-label">streak bonus cap</span>
                </div>
            </div>
        </div>

        <!-- Regular grid -->
        <div class="wte-grid">
            <div class="wte-card reveal">
                <div class="wte-icon-wrap wte-icon-green">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
                </div>
                <h3>Welcome Bonus</h3>
                <p>Get an instant bonus just for signing up and completing your profile.</p>
            </div>
            <div class="wte-card reveal">
                <div class="wte-icon-wrap wte-icon-blue">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="3" width="20" height="14" rx="2" ry="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>
                </div>
                <h3>Daily Tasks</h3>
                <p>Complete simple daily tasks for consistent guaranteed earnings.</p>
            </div>
            <div class="wte-card reveal">
                <div class="wte-icon-wrap wte-icon-teal">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                </div>
                <h3>Paid-to-Click</h3>
                <p>View advertisements for a set duration and earn per click.</p>
            </div>
            <div class="wte-card reveal">
                <div class="wte-icon-wrap wte-icon-pink">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="23 7 16 12 23 17 23 7"/><rect x="1" y="5" width="15" height="14" rx="2" ry="2"/></svg>
                </div>
                <h3>Watch Ads</h3>
                <p>Watch short video advertisements and get paid for your attention.</p>
            </div>
            <div class="wte-card reveal">
                <div class="wte-icon-wrap wte-icon-indigo">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="23 7 16 12 23 17 23 7"/><rect x="1" y="5" width="15" height="14" rx="2" ry="2"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                </div>
                <h3>Watch Videos</h3>
                <p>Watch longer video content and earn rewards for your viewing time.</p>
            </div>
            <div class="wte-card reveal">
                <div class="wte-icon-wrap wte-icon-orange">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="7" width="20" height="14" rx="2" ry="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/></svg>
                </div>
                <h3>Offerwalls</h3>
                <p>Complete offers from partnered providers for higher-value rewards.</p>
            </div>
            <div class="wte-card reveal">
                <div class="wte-icon-wrap wte-icon-red">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
                </div>
                <h3>Shortlink Earnings</h3>
                <p>Visit shortened links and earn on every successful completion.</p>
            </div>
            <div class="wte-card reveal">
                <div class="wte-icon-wrap wte-icon-cyan">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                </div>
                <h3>Spin &amp; Win</h3>
                <p>Spin the wheel daily for a chance to win cash and bonus rewards.</p>
            </div>
        </div>
    </div>
</section>

<!-- ===== 11b. AD BANNER: BETWEEN SECTIONS ===== -->
<?php if (!empty($sidebarAds)): ?>
<?php foreach ($sidebarAds as $ad): ?>
<div class="ad-banner-section">
    <div class="container">
        <div class="ad-placeholder"><?= $ad['code'] ?></div>
    </div>
</div>
<?php endforeach; ?>
<?php endif; ?>

<!-- ===== 5. PLATFORM STATISTICS ===== -->
<section class="platform-stats">
    <div class="ps-bg-orb ps-bg-1"></div>
    <div class="ps-bg-orb ps-bg-2"></div>
    <div class="ps-bg-orb ps-bg-3"></div>
    <div class="ps-grid-overlay"></div>
    <div class="container">
        <div class="section-header reveal">
            <div class="section-badge">Live Statistics</div>
            <h2>Platform Statistics</h2>
            <p>Join thousands of users already earning on IncomePilo.one</p>
        </div>

        <!-- Featured stat -->
        <div class="ps-featured reveal">
            <div class="ps-feat-ring">
                <svg viewBox="0 0 120 120" class="ps-ring-svg">
                    <circle cx="60" cy="60" r="54" fill="none" stroke="rgba(255,255,255,0.1)" stroke-width="6"/>
                    <circle cx="60" cy="60" r="54" fill="none" stroke="url(#psGrad)" stroke-width="6"
                        stroke-linecap="round" stroke-dasharray="339.3" stroke-dashoffset="67.8"
                        transform="rotate(-90 60 60)"/>
                    <defs><linearGradient id="psGrad" x1="0%" y1="0%" x2="100%" y2="0%">
                        <stop offset="0%" stop-color="#F59E0B"/><stop offset="100%" stop-color="#EF4444"/>
                    </linearGradient></defs>
                </svg>
                <div class="ps-feat-inner">
                    <span class="ps-feat-val" data-count="<?= $totalPaid ?>" data-prefix="&#8358;">&#8358;0</span>
                    <span class="ps-feat-label">Total Paid Out</span>
                </div>
            </div>
            <p class="ps-feat-desc">We have paid out over <strong>&#8358;<?= number_format($totalPaid) ?></strong> to our users and counting. Every withdrawal is processed within 24 hours.</p>
        </div>

        <!-- Stats grid -->
        <div class="ps-grid">
            <div class="ps-card reveal">
                <div class="ps-icon-wrap ps-icon-blue">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                </div>
                <div class="ps-val" data-count="<?= $totalUsers ?>">0</div>
                <div class="ps-label">Registered Users</div>
                <div class="ps-bar"><div class="ps-bar-fill" style="width:100%"></div></div>
            </div>
            <div class="ps-card reveal">
                <div class="ps-icon-wrap ps-icon-green">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                </div>
                <div class="ps-val" data-count="<?= $activeUsers ?>">0</div>
                <div class="ps-label">Active Users</div>
                <div class="ps-bar"><div class="ps-bar-fill ps-bar-green" style="width:<?= $totalUsers ? round($activeUsers/$totalUsers*100) : 0 ?>%"></div></div>
            </div>
            <div class="ps-card reveal">
                <div class="ps-icon-wrap ps-icon-purple">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 11 12 14 22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                </div>
                <div class="ps-val" data-count="<?= $completedTasks ?>">0</div>
                <div class="ps-label">Completed Tasks</div>
                <div class="ps-bar"><div class="ps-bar-fill ps-bar-purple" style="width:85%"></div></div>
            </div>
            <div class="ps-card reveal">
                <div class="ps-icon-wrap ps-icon-amber">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
                </div>
                <div class="ps-val" data-count="<?= $totalWithdrawals ?>">0</div>
                <div class="ps-label">Successful Withdrawals</div>
                <div class="ps-bar"><div class="ps-bar-fill ps-bar-amber" style="width:70%"></div></div>
            </div>
        </div>
    </div>
</section>

<!-- ===== 6. WHY CHOOSE US ===== -->
<section class="why-choose" id="about">
    <div class="wcu-bg-shape wcu-bg-1"></div>
    <div class="wcu-bg-shape wcu-bg-2"></div>
    <div class="container">
        <div class="section-header reveal">
            <div class="section-badge">Our Advantages</div>
            <h2>Why Choose IncomePilo.one</h2>
            <p>We provide the best platform for earning money online with unmatched reliability.</p>
        </div>
        <!-- Featured row -->
        <div class="wcu-featured reveal">
            <div class="wcu-feat-card wcu-feat-green">
                <div class="wcu-feat-icon">
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                </div>
                <h3>Secure &amp; Reliable</h3>
                <p>Your data and earnings are protected with industry-standard security. Every transaction is encrypted end-to-end.</p>
                <div class="wcu-feat-tag">256-bit SSL</div>
            </div>
            <div class="wcu-feat-card wcu-feat-blue">
                <div class="wcu-feat-icon">
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="13 17 18 12 13 7"/><polyline points="6 17 11 12 6 7"/></svg>
                </div>
                <h3>Fast Withdrawals</h3>
                <p>Request withdrawals and receive your earnings quickly through multiple payment methods. No long waiting times.</p>
                <div class="wcu-feat-tag">Within 24h</div>
            </div>
            <div class="wcu-feat-card wcu-feat-purple">
                <div class="wcu-feat-icon">
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
                </div>
                <h3>Multiple Earning Methods</h3>
                <p>Choose from 11+ different ways to earn, from tasks to referrals and more. Something for everyone.</p>
                <div class="wcu-feat-tag">11+ Methods</div>
            </div>
        </div>
        <!-- Grid row -->
        <div class="wcu-grid">
            <div class="wcu-card reveal">
                <div class="wcu-icon-wrap wcu-icon-cyan">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="2" width="14" height="20" rx="2" ry="2"/><line x1="12" y1="18" x2="12.01" y2="18"/></svg>
                </div>
                <h3>Mobile Friendly</h3>
                <p>Earn on the go with our fully responsive design that works on any device.</p>
            </div>
            <div class="wcu-card reveal">
                <div class="wcu-icon-wrap wcu-icon-pink">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                </div>
                <h3>Referral Rewards</h3>
                <p>Earn passive income by inviting friends. Get commissions on their activities.</p>
            </div>
            <div class="wcu-card reveal">
                <div class="wcu-icon-wrap wcu-icon-amber">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                </div>
                <h3>Responsive Support</h3>
                <p>Our support team is ready to help you with any questions or issues.</p>
            </div>
            <div class="wcu-card reveal">
                <div class="wcu-icon-wrap wcu-icon-green">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
                </div>
                <h3>Transparent Payments</h3>
                <p>Track every transaction in your account. Full visibility into your earnings.</p>
            </div>
        </div>
    </div>
</section>

<!-- ===== 7. PAYMENT PROOF / RECENT WITHDRAWALS ===== -->
<section class="payment-proof">
    <div class="container">
        <div class="section-header reveal">
            <div class="section-badge">Real Results</div>
            <h2>Recent Withdrawals</h2>
            <p>See real users earning and receiving their payments every day.</p>
        </div>
        <div class="proof-grid">
            <?php if (!empty($recentWithdrawals)): ?>
                <?php foreach ($recentWithdrawals as $wd): ?>
                    <div class="proof-card reveal">
                        <div class="proof-avatar"><?= strtoupper(substr($wd['username'], 0, 1)) ?></div>
                        <div class="proof-info">
                            <div class="proof-name"><?= e(maskName($wd['username'])) ?></div>
                            <div class="proof-meta"><?= e(ucfirst(str_replace('_', ' ', $wd['payment_method']))) ?> &middot; <?= time_ago($wd['created_at']) ?></div>
                            <div class="proof-badge">&#10003; Paid</div>
                        </div>
                        <div class="proof-amount"><?= format_amount($wd['amount']) ?></div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div style="grid-column: 1/-1; text-align:center; padding:40px 20px; color:var(--gray-400); font-size:15px; font-weight:600;">
                    Withdrawals will appear here as users cash out their earnings.
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- ===== 9. FAQ ===== -->
<section class="faq-section" id="faq">
    <div class="container">
        <div class="section-header reveal">
            <div class="section-badge">FAQ</div>
            <h2>Frequently Asked Questions</h2>
            <p>Find answers to common questions about IncomePilo.one</p>
        </div>
        <div class="faq-list">
            <div class="faq-item reveal">
                <button class="faq-question">
                    How do I register an account?
                    <span class="faq-toggle">&#9660;</span>
                </button>
                <div class="faq-answer">
                    <div class="faq-answer-inner">Click the "Register" button and fill in your details. Registration is completely free and takes less than a minute. You'll receive a welcome bonus immediately after signing up.</div>
                </div>
            </div>
            <div class="faq-item reveal">
                <button class="faq-question">
                    What are the different ways to earn?
                    <span class="faq-toggle">&#9660;</span>
                </button>
                <div class="faq-answer">
                    <div class="faq-answer-inner">IncomePilo.one offers 11+ earning methods including completing tasks, watching ads, daily check-ins, referral commissions, spin and win, shortlinks, offerwalls, social media tasks, and more.</div>
                </div>
            </div>
            <div class="faq-item reveal">
                <button class="faq-question">
                    How do withdrawals work?
                    <span class="faq-toggle">&#9660;</span>
                </button>
                <div class="faq-answer">
                    <div class="faq-answer-inner">Once you reach the minimum withdrawal threshold, you can request a payout through your dashboard. We support bank transfers and cryptocurrency (USDT, BTC, ETH, LTC). Withdrawals are processed promptly.</div>
                </div>
            </div>
            <div class="faq-item reveal">
                <button class="faq-question">
                    What payment methods are supported?
                    <span class="faq-toggle">&#9660;</span>
                </button>
                <div class="faq-answer">
                    <div class="faq-answer-inner">We support Nigerian bank transfers, USDT, Bitcoin (BTC), Ethereum (ETH), and Litecoin (LTC) withdrawals. Choose the method that's most convenient for you.</div>
                </div>
            </div>
            <div class="faq-item reveal">
                <button class="faq-question">
                    How does the referral program work?
                    <span class="faq-toggle">&#9660;</span>
                </button>
                <div class="faq-answer">
                    <div class="faq-answer-inner">Share your unique referral link with friends. When they sign up and start earning, you earn a commission on their activities. The more referrals you bring, the more you earn passively.</div>
                </div>
            </div>
            <div class="faq-item reveal">
                <button class="faq-question">
                    Is my account and data secure?
                    <span class="faq-toggle">&#9660;</span>
                </button>
                <div class="faq-answer">
                    <div class="faq-answer-inner">Yes, we take security seriously. All data is encrypted, passwords are securely hashed, and we implement CSRF protection across all forms. Your personal information is never shared with third parties.</div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ===== 10. CALL TO ACTION ===== -->
<section class="cta-section">
    <div class="container">
        <h2 class="reveal">Start Earning Today</h2>
        <p class="reveal">Create your free account in minutes and begin earning money online with IncomePilo.one.</p>
        <div class="cta-actions reveal">
            <?php if ($loggedIn): ?>
                <a href="pages/dashboard.php" class="btn cta-btn-primary">Go to Dashboard</a>
            <?php else: ?>
                <a href="pages/register.php" class="btn cta-btn-primary">Register Now - It's Free</a>
                <a href="pages/login.php" class="btn cta-btn-outline">Login to Your Account</a>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- ===== 11c. AD BANNER: FOOTER TOP ===== -->
<?php if (!empty($footerAds)): ?>
<?php foreach ($footerAds as $ad): ?>
<div class="ad-banner-section" style="background:var(--white);">
    <div class="container">
        <div class="ad-placeholder"><?= $ad['code'] ?></div>
    </div>
</div>
<?php endforeach; ?>
<?php endif; ?>

<!-- ===== 12. FOOTER ===== -->
<footer class="home-footer" id="siteFooter">

    <!-- Animated top border -->
    <div class="footer-top-bar" aria-hidden="true"></div>

    <div class="footer-wrap">

        <!-- ── STATS ROW ── -->
        <div class="footer-stats-row">
            <div class="footer-stat-item">
                <span class="fsi-icon">&#128176;</span>
                <div>
                    <span class="fsi-val">&#8358;<?= number_format($totalPaid) ?></span>
                    <span class="fsi-lbl">Total Paid Out</span>
                </div>
            </div>
            <div class="footer-stat-sep"></div>
            <div class="footer-stat-item">
                <span class="fsi-icon">&#128101;</span>
                <div>
                    <span class="fsi-val"><?= number_format($totalUsers) ?>+</span>
                    <span class="fsi-lbl">Registered Members</span>
                </div>
            </div>
            <div class="footer-stat-sep"></div>
            <div class="footer-stat-item">
                <span class="fsi-icon">&#9989;</span>
                <div>
                    <span class="fsi-val"><?= number_format($completedTasks) ?>+</span>
                    <span class="fsi-lbl">Tasks Completed</span>
                </div>
            </div>
            <div class="footer-stat-sep"></div>
            <div class="footer-stat-item">
                <span class="fsi-icon">&#128640;</span>
                <div>
                    <span class="fsi-val"><?= number_format($totalWithdrawals) ?>+</span>
                    <span class="fsi-lbl">Withdrawals Paid</span>
                </div>
            </div>
        </div>

        <!-- ── MAIN GRID ── -->
        <div class="footer-main">

            <!-- Brand column -->
            <div class="footer-brand">
                <!-- Logo image -->
                <a href="index.php" class="footer-logo-link">
                    <div class="footer-logo-img-wrap">
                        <img src="assets/images/logo.jpg" alt="IncomePilo Logo" class="footer-logo-img" width="52" height="52">
                    </div>
                    <div class="footer-logo-text-wrap">
                        <span class="footer-logo-name">IncomePilo</span><span class="footer-logo-tld">.one</span>
                    </div>
                </a>

                <p class="footer-tagline">Earn money online by completing tasks, watching ads, and referring friends. Withdraw to your bank or crypto wallet anytime.</p>

                <!-- Trust badges -->
                <div class="footer-trust-badges">
                    <div class="ftb-badge">
                        <span>&#128274;</span> SSL Secured
                    </div>
                    <div class="ftb-badge">
                        <span>&#9989;</span> Verified Payouts
                    </div>
                    <div class="ftb-badge">
                        <span>&#127775;</span> Top Rated
                    </div>
                </div>

                <!-- Social links -->
                <div class="footer-socials">
                    <a href="#" class="footer-social-link footer-social-fb" title="Facebook" aria-label="Facebook">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="currentColor"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>
                    </a>
                    <a href="#" class="footer-social-link footer-social-tw" title="Twitter / X" aria-label="Twitter">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="currentColor"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>
                    </a>
                    <a href="#" class="footer-social-link footer-social-ig" title="Instagram" aria-label="Instagram">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zM12 0C8.741 0 8.333.014 7.053.072 2.695.272.273 2.69.073 7.052.014 8.333 0 8.741 0 12c0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98C8.333 23.986 8.741 24 12 24c3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98C15.668.014 15.259 0 12 0zm0 5.838a6.162 6.162 0 100 12.324 6.162 6.162 0 000-12.324zM12 16a4 4 0 110-8 4 4 0 010 8zm6.406-11.845a1.44 1.44 0 100 2.881 1.44 1.44 0 000-2.881z"/></svg>
                    </a>
                    <a href="#" class="footer-social-link footer-social-tg" title="Telegram" aria-label="Telegram">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="currentColor"><path d="M11.944 0A12 12 0 0 0 0 12a12 12 0 0 0 12 12 12 12 0 0 0 12-12A12 12 0 0 0 12 0a12 12 0 0 0-.056 0zm4.962 7.224c.1-.002.321.023.465.14a.506.506 0 0 1 .171.325c.016.093.036.306.02.472-.18 1.898-.962 6.502-1.36 8.627-.168.9-.499 1.201-.82 1.23-.696.065-1.225-.46-1.9-.902-1.056-.693-1.653-1.124-2.678-1.8-1.185-.78-.417-1.21.258-1.91.177-.184 3.247-2.977 3.307-3.23.007-.032.014-.15-.056-.212s-.174-.041-.249-.024c-.106.024-1.793 1.14-5.061 3.345-.479.33-.913.49-1.302.48-.428-.008-1.252-.241-1.865-.44-.752-.245-1.349-.374-1.297-.789.027-.216.325-.437.893-.663 3.498-1.524 5.83-2.529 6.998-3.014 3.332-1.386 4.025-1.627 4.476-1.635z"/></svg>
                    </a>
                    <a href="#" class="footer-social-link footer-social-wa" title="WhatsApp" aria-label="WhatsApp">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                    </a>
                </div>
            </div>

            <!-- Links columns (3 cols inside this wrapper) -->
            <div class="footer-links-group">
                <div class="footer-col">
                    <h4>Platform</h4>
                    <ul>
                        <li><a href="#how-it-works">How It Works</a></li>
                        <li><a href="#ways-to-earn">Ways to Earn</a></li>
                        <li><a href="pages/leaderboard.php">Leaderboard</a></li>
                        <li><a href="pages/offerwall.php">Offerwall</a></li>
                        <li><a href="pages/register.php">Register Free</a></li>
                    </ul>
                </div>
                <div class="footer-col">
                    <h4>Earn</h4>
                    <ul>
                        <li><a href="pages/tasks.php">Daily Tasks</a></li>
                        <li><a href="pages/ptc.php">Paid-to-Click</a></li>
                        <li><a href="pages/shortlinks.php">Shortlinks</a></li>
                        <li><a href="pages/spin.php">Spin &amp; Win</a></li>
                        <li><a href="pages/daily-checkin.php">Daily Check-in</a></li>
                    </ul>
                </div>
                <div class="footer-col">
                    <h4>Support</h4>
                    <ul>
                        <li><a href="#faq">FAQ</a></li>
                        <li><a href="pages/contact.php">Contact Us</a></li>
                        <li><a href="pages/about.php">About Us</a></li>
                        <li><a href="pages/privacy.php">Privacy Policy</a></li>
                        <li><a href="pages/terms.php">Terms &amp; Conditions</a></li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- ── BOTTOM BAR ── -->
        <div class="footer-bottom">
            <div class="footer-bottom-left">
                <span class="footer-copyright">
                    &copy; <?= date('Y') ?> <strong><?= e($siteName) ?></strong>. All rights reserved. Made with &#10084;&#65039; in Nigeria.
                </span>
            </div>
            <div class="footer-bottom-right">
                <a href="pages/privacy.php">Privacy</a>
                <span class="footer-dot"></span>
                <a href="pages/terms.php">Terms</a>
                <span class="footer-dot"></span>
                <a href="pages/contact.php">Contact</a>
            </div>
        </div>
    </div>

    <!-- Back to top button -->
    <button class="back-to-top" id="backToTop" aria-label="Back to top">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="18 15 12 9 6 15"/></svg>
    </button>

</footer>

<script src="assets/js/app.js?v=<?= filemtime(__DIR__ . '/assets/js/app.js') ?>"></script>

<script>
/* ========== Hero Image Slider ========== */
(function () {
    const slider     = document.getElementById('heroSlider');
    if (!slider) return;

    const slides     = slider.querySelectorAll('.hero-slide');
    const dots       = document.querySelectorAll('.hs-dot');
    const progress   = document.getElementById('hsProgress');
    const prevBtn    = document.getElementById('hsPrev');
    const nextBtn    = document.getElementById('hsNext');

    let current   = 0;
    let timer     = null;
    const INTERVAL = 4500; // ms per slide

    function goTo(idx, dir) {
        const prev = current;
        current = (idx + slides.length) % slides.length;

        slides[prev].classList.remove('active', 'slide-in-right', 'slide-in-left', 'slide-out-right', 'slide-out-left');
        slides[current].classList.remove('active', 'slide-in-right', 'slide-in-left', 'slide-out-right', 'slide-out-left');

        const outClass = dir === 'next' ? 'slide-out-left' : 'slide-out-right';
        const inClass  = dir === 'next' ? 'slide-in-right' : 'slide-in-left';

        slides[prev].classList.add(outClass);
        slides[current].classList.add('active', inClass);

        dots.forEach((d, i) => {
            d.classList.toggle('active', i === current);
            d.setAttribute('aria-selected', i === current ? 'true' : 'false');
        });

        // Reset progress bar
        if (progress) {
            progress.style.transition = 'none';
            progress.style.width = '0%';
            requestAnimationFrame(() => {
                requestAnimationFrame(() => {
                    progress.style.transition = `width ${INTERVAL}ms linear`;
                    progress.style.width = '100%';
                });
            });
        }
    }

    function startAuto() {
        clearInterval(timer);
        timer = setInterval(() => goTo(current + 1, 'next'), INTERVAL);
    }

    function resetAuto() { startAuto(); }

    // Arrow clicks
    prevBtn && prevBtn.addEventListener('click', () => { goTo(current - 1, 'prev'); resetAuto(); });
    nextBtn && nextBtn.addEventListener('click', () => { goTo(current + 1, 'next'); resetAuto(); });

    // Dot clicks
    dots.forEach((dot, i) => {
        dot.addEventListener('click', () => {
            const dir = i > current ? 'next' : 'prev';
            goTo(i, dir);
            resetAuto();
        });
    });

    // Touch/swipe support
    let touchX = null;
    slider.addEventListener('touchstart', e => { touchX = e.touches[0].clientX; }, { passive: true });
    slider.addEventListener('touchend', e => {
        if (touchX === null) return;
        const diff = touchX - e.changedTouches[0].clientX;
        if (Math.abs(diff) > 40) { diff > 0 ? goTo(current + 1, 'next') : goTo(current - 1, 'prev'); resetAuto(); }
        touchX = null;
    });

    // Pause on hover
    const wrap = document.querySelector('.hero-slider-wrap');
    wrap && wrap.addEventListener('mouseenter', () => clearInterval(timer));
    wrap && wrap.addEventListener('mouseleave', () => startAuto());

    // Keyboard nav when focused
    wrap && wrap.addEventListener('keydown', e => {
        if (e.key === 'ArrowLeft')  { goTo(current - 1, 'prev'); resetAuto(); }
        if (e.key === 'ArrowRight') { goTo(current + 1, 'next'); resetAuto(); }
    });

    // Init
    goTo(0, 'next');
    startAuto();
})();
</script>
</body>
</html>
