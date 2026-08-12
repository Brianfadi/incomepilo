<?php
// Admin layout header - included after PHP logic
if (!function_exists('adminHeader')) {
    function adminHeader($title = 'Admin', $activePage = '') {
        $user = Auth::user();
        $unread = Notification::unreadCount($user['id']);
        ?>
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title><?= e($title) ?> - IncomePilo Admin</title>
            <link rel="stylesheet" href="../assets/css/style.css?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'] . '/IncomePilo/assets/css/style.css') ?>">
            <link rel="stylesheet" href="../assets/css/admin.css?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'] . '/IncomePilo/assets/css/admin.css') ?>">
        </head>
        <body>
            <div class="layout">
                <aside class="sidebar">
                    <div class="sidebar-brand">
                        <div class="brand-mark">💰</div>
                        <div>
                            <h1>IncomePilo<span>.one</span></h1>
                            <small>Admin Panel</small>
                        </div>
                    </div>
                    <nav class="sidebar-nav">
                        <a href="index.php" class="nav-link <?= $activePage === 'dashboard' ? 'active' : '' ?>"><span class="icon">📊</span> Dashboard</a>
                        <div class="nav-section">Management</div>
                        <a href="users.php" class="nav-link <?= $activePage === 'users' ? 'active' : '' ?>"><span class="icon">👤</span> Users</a>
                        <a href="tasks.php" class="nav-link <?= $activePage === 'tasks' ? 'active' : '' ?>"><span class="icon">📋</span> Tasks</a>
                        <a href="ptc.php" class="nav-link <?= $activePage === 'ptc' ? 'active' : '' ?>"><span class="icon">👁️</span> PTC Ads</a>
                        <a href="shortlinks.php" class="nav-link <?= $activePage === 'shortlinks' ? 'active' : '' ?>"><span class="icon">🔗</span> Shortlinks</a>
                        <a href="offerwall.php" class="nav-link <?= $activePage === 'offerwall' ? 'active' : '' ?>"><span class="icon">🎁</span> Offerwall</a>
                        <a href="withdrawals.php" class="nav-link <?= $activePage === 'withdrawals' ? 'active' : '' ?>"><span class="icon">💰</span> Withdrawals</a>
                        <div class="nav-section">Content</div>
                        <a href="announcements.php" class="nav-link <?= $activePage === 'announcements' ? 'active' : '' ?>"><span class="icon">📢</span> Announcements</a>
                        <a href="spin.php" class="nav-link <?= $activePage === 'spin' ? 'active' : '' ?>"><span class="icon">🎰</span> Spin Rewards</a>
                        <a href="banners.php" class="nav-link <?= $activePage === 'banners' ? 'active' : '' ?>"><span class="icon">🖼️</span> Ad Banners</a>
                        <div class="nav-section">System</div>
                        <a href="reports.php" class="nav-link <?= $activePage === 'reports' ? 'active' : '' ?>"><span class="icon">📈</span> Reports</a>
                        <a href="audit.php" class="nav-link <?= $activePage === 'audit' ? 'active' : '' ?>"><span class="icon">🛡️</span> Audit Logs</a>
                        <a href="settings.php" class="nav-link <?= $activePage === 'settings' ? 'active' : '' ?>"><span class="icon">⚙️</span> Settings</a>
                    </nav>
                    <div class="sidebar-foot">
                        <div class="av"><?= strtoupper(substr($user['full_name'], 0, 1)) ?></div>
                        <div class="fm">
                            <b><?= e($user['full_name']) ?></b>
                            <small><?= e($user['email'] ?? '') ?></small>
                        </div>
                        <a href="../pages/logout.php" title="Logout">⏻</a>
                    </div>
                </aside>

                <div class="main-content">
                    <header class="topbar">
                        <div class="topbar-left">
                            <button class="sidebar-toggle" aria-label="Toggle sidebar">☰</button>
                            <div>
                                <div class="topbar-crumb">Admin / <span><?= e($title) ?></span></div>
                                <h1 class="topbar-title"><?= e($title) ?></h1>
                            </div>
                        </div>
                        <div class="topbar-right">
                            <div class="topbar-search">
                                <span class="search-ic">🔍</span>
                                <input type="text" placeholder="Search users, transactions…" id="topSearch">
                            </div>
                            <a href="../pages/dashboard.php" class="btn btn-outline btn-sm topbar-view">View Site ↗</a>
                            <button class="topbar-bell" title="Notifications" onclick="location.href='../pages/notifications.php'">
                                🔔<span class="bell-dot"></span>
                            </button>
                            <div class="user-menu">
                                <div class="avatar"><?= strtoupper(substr($user['full_name'], 0, 1)) ?></div>
                                <div class="u-meta">
                                    <span class="user-name"><?= e($user['full_name']) ?></span>
                                    <small>Administrator</small>
                                </div>
                                <span class="caret">▾</span>
                                <div class="dropdown">
                                    <a href="../pages/profile.php">👤 Profile</a>
                                    <a href="../pages/dashboard.php">🌐 View Site</a>
                                    <a href="../pages/logout.php">⏻ Logout</a>
                                </div>
                            </div>
                        </div>
                    </header>
                    <div class="content">
        <?php
    }
}

if (!function_exists('adminFooter')) {
    function adminFooter() {
        ?>
                    </div>
                </div>
            </div>
            <script src="../assets/js/app.js?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'] . '/IncomePilo/assets/js/app.js') ?>"></script>
        </body>
        </html>
        <?php
    }
}
