<?php
require_once '../core/bootstrap.php';
Session::start();
Auth::requireLogin();

$db = Database::getInstance();
$user = Auth::user();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && CSRF::verify($_POST['csrf_token'] ?? '')) {
    if (isset($_POST['mark_all'])) {
        Notification::markAllRead($user['id']);
    } elseif (isset($_POST['id'])) {
        Notification::markRead((int) $_POST['id'], $user['id']);
    }
    redirect('notifications.php');
}

$notifications = $db->fetchAll(
    "SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 50",
    [$user['id']]
);

$unreadCount = Notification::unreadCount($user['id']);

$typeIcons = [
    'info' => 'ℹ️',
    'success' => '✅',
    'warning' => '⚠️',
    'error' => '❌',
    'announcement' => '📢',
];

$currentPage = 'notifications';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications - IncomePilo</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'] . '/IncomePilo/assets/css/style.css') ?>">
    <link rel="stylesheet" href="../assets/css/dashboard.css?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'] . '/IncomePilo/assets/css/dashboard.css') ?>">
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
                    <h1 class="topbar-title">Notifications</h1>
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

                <div class="notif-header">
                    <h2>
                        🔔 All Notifications
                        <?php if ($unreadCount > 0): ?>
                            <span class="notif-unread-count"><?= e($unreadCount) ?></span>
                        <?php endif; ?>
                    </h2>
                    <?php if ($unreadCount > 0): ?>
                        <form method="POST" style="display:inline;">
                            <?= CSRF::field() ?>
                            <input type="hidden" name="mark_all" value="1">
                            <button type="submit" class="notif-mark-all">✓ Mark All as Read</button>
                        </form>
                    <?php endif; ?>
                </div>

                <div class="notif-list-card">
                    <?php if (empty($notifications)): ?>
                        <div class="notif-empty">
                            <span class="icon">🔔</span>
                            <h4>No Notifications</h4>
                            <p>You're all caught up! Check back later for updates.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($notifications as $n): ?>
                            <div class="notif-item <?= !$n['is_read'] ? 'unread' : '' ?>">
                                <div class="notif-item-icon <?= e($n['type']) ?>">
                                    <?= $typeIcons[$n['type']] ?? 'ℹ️' ?>
                                </div>
                                <div class="notif-item-body">
                                    <div class="notif-item-title"><?= e($n['title']) ?></div>
                                    <div class="notif-item-message"><?= e($n['message']) ?></div>
                                    <div class="notif-item-time"><?= time_ago($n['created_at']) ?></div>
                                </div>
                                <div class="notif-item-actions">
                                    <?php if (!$n['is_read']): ?>
                                        <form method="POST" style="display:inline;">
                                            <?= CSRF::field() ?>
                                            <input type="hidden" name="id" value="<?= $n['id'] ?>">
                                            <button type="submit" class="notif-mark-btn">✓ Read</button>
                                        </form>
                                    <?php endif; ?>
                                    <?php if ($n['link']): ?>
                                        <a href="<?= e($n['link']) ?>" class="notif-view-btn">View →</a>
                                    <?php endif; ?>
                                </div>
                                <?php if (!$n['is_read']): ?>
                                    <div class="notif-unread-dot"></div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>

    <script src="../assets/js/app.js?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'] . '/IncomePilo/assets/js/app.js') ?>"></script>
</body>
</html>
