<?php
$unreadCount = $unreadCount ?? Notification::unreadCount($user['id'] ?? null);
$currentPage = $currentPage ?? '';
?>
        <aside class="sidebar">
            <div class="sidebar-brand">
                <a href="../index.php" class="sidebar-brand-logo-link">
                    <img src="../assets/images/logo.jpg" alt="IncomePilo" class="sidebar-brand-img">
                </a>
                <div class="sidebar-brand-text">
                    <h1>IncomePilo<span>.one</span></h1>
                    <small>Earn &bull; Withdraw &bull; Grow</small>
                </div>
            </div>
            <nav class="sidebar-nav">
                <div class="nav-section">Main</div>
                <a href="dashboard.php" class="nav-link <?= $currentPage === 'dashboard' ? 'active' : '' ?>">
                    <span class="icon">📊</span> Dashboard
                </a>
                <a href="tasks.php" class="nav-link <?= $currentPage === 'tasks' ? 'active' : '' ?>">
                    <span class="icon">📋</span> Tasks
                </a>
                <a href="ptc.php" class="nav-link <?= $currentPage === 'ptc' ? 'active' : '' ?>">
                    <span class="icon">👁️</span> PTC Ads
                </a>
                <a href="shortlinks.php" class="nav-link <?= $currentPage === 'shortlinks' ? 'active' : '' ?>">
                    <span class="icon">🔗</span> Shortlinks
                </a>
                <div class="nav-section">Earn More</div>
                <a href="daily-checkin.php" class="nav-link <?= $currentPage === 'daily-checkin' ? 'active' : '' ?>">
                    <span class="icon">📅</span> Daily Check-in
                </a>
                <a href="spin.php" class="nav-link <?= $currentPage === 'spin' ? 'active' : '' ?>">
                    <span class="icon">🎰</span> Spin & Win
                </a>
                <a href="referrals.php" class="nav-link <?= $currentPage === 'referrals' ? 'active' : '' ?>">
                    <span class="icon">👥</span> Referrals
                </a>
                <div class="nav-section">Account</div>
                <a href="withdrawals.php" class="nav-link <?= $currentPage === 'withdrawals' ? 'active' : '' ?>">
                    <span class="icon">💸</span> Withdrawals
                </a>
                <a href="transactions.php" class="nav-link <?= $currentPage === 'transactions' ? 'active' : '' ?>">
                    <span class="icon">📄</span> Transactions
                </a>
                <a href="profile.php" class="nav-link <?= $currentPage === 'profile' ? 'active' : '' ?>">
                    <span class="icon">👤</span> Profile
                </a>
                <a href="notifications.php" class="nav-link <?= $currentPage === 'notifications' ? 'active' : '' ?>">
                    <span class="icon">🔔</span> Notifications
                    <?php if ($unreadCount > 0): ?>
                        <span class="badge"><?= e($unreadCount) ?></span>
                    <?php endif; ?>
                </a>
            </nav>
            <div class="sidebar-footer">
                <div class="av"><?= strtoupper(substr($user['full_name'] ?? '?', 0, 1)) ?></div>
                <div class="fm">
                    <b><?= e($user['full_name'] ?? '') ?></b>
                    <small><?= e($user['email'] ?? '') ?></small>
                </div>
                <a href="logout.php" title="Logout">⏻</a>
            </div>
        </aside>

        <!-- Mobile Bottom Navigation Bar -->
        <nav class="mobile-bottom-nav" aria-label="Mobile navigation">

            <!-- Home -->
            <a href="dashboard.php" class="mbn-item <?= $currentPage === 'dashboard' ? 'active' : '' ?>">
                <span class="mbn-icon-wrap">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 9.5L12 3l9 6.5V20a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V9.5z"/>
                        <path d="M9 21V12h6v9"/>
                    </svg>
                </span>
                <span class="mbn-label">Home</span>
            </a>

            <!-- Tasks -->
            <a href="tasks.php" class="mbn-item <?= $currentPage === 'tasks' ? 'active' : '' ?>">
                <span class="mbn-icon-wrap">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="3" width="18" height="18" rx="3"/>
                        <path d="M9 12l2 2 4-4"/>
                        <path d="M9 7h6M9 17h4"/>
                    </svg>
                </span>
                <span class="mbn-label">Tasks</span>
            </a>

            <!-- Ads — centre FAB -->
            <a href="ptc.php" class="mbn-item mbn-center <?= $currentPage === 'ptc' ? 'active' : '' ?>">
                <span class="mbn-fab">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="3"/>
                        <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/>
                    </svg>
                </span>
                <span class="mbn-label">Ads</span>
            </a>

            <!-- Spin -->
            <a href="spin.php" class="mbn-item <?= $currentPage === 'spin' ? 'active' : '' ?>">
                <span class="mbn-icon-wrap">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="9"/>
                        <path d="M12 3v2M12 19v2M3 12h2M19 12h2"/>
                        <path d="M12 12l4-4"/>
                        <circle cx="12" cy="12" r="2" fill="currentColor" stroke="none"/>
                    </svg>
                </span>
                <span class="mbn-label">Spin</span>
            </a>

            <!-- Withdraw -->
            <a href="withdrawals.php" class="mbn-item <?= $currentPage === 'withdrawals' ? 'active' : '' ?>">
                <span class="mbn-icon-wrap">
                    <?php if (($user['pending_withdrawal'] ?? false)): ?>
                        <span class="mbn-badge-dot"></span>
                    <?php endif; ?>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="2" y="6" width="20" height="14" rx="2"/>
                        <path d="M2 10h20"/>
                        <circle cx="12" cy="15" r="2" fill="currentColor" stroke="none"/>
                    </svg>
                </span>
                <span class="mbn-label">Withdraw</span>
            </a>

        </nav>
