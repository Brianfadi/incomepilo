<?php
require_once '../core/bootstrap.php';
Session::start();
Auth::requireLogin();

$db = Database::getInstance();
$user = Auth::user();

$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 20;
$offset = ($page - 1) * $perPage;

$filter = $_GET['filter'] ?? 'all';
$allowedFilters = ['all', 'task_earning', 'referral_earning', 'bonus', 'checkin', 'spin', 'withdrawal'];
if (!in_array($filter, $allowedFilters)) $filter = 'all';

$whereClause = '';
$params = [$user['id']];
if ($filter !== 'all') {
    if ($filter === 'withdrawal') {
        $whereClause = " AND type IN ('withdrawal','withdrawal_fee')";
    } else {
        $whereClause = " AND type = ?";
        $params[] = $filter;
    }
}

$totalTx = $db->fetch("SELECT COUNT(*) as cnt FROM transactions WHERE user_id = ? {$whereClause}", $params)['cnt'];
$totalPages = ceil($totalTx / $perPage);

$transactions = $db->fetchAll(
    "SELECT * FROM transactions WHERE user_id = ? {$whereClause} ORDER BY created_at DESC LIMIT {$perPage} OFFSET {$offset}",
    $params
);

$totalEarned = Wallet::totalCredits($user['id']);
$totalWithdrawn = $db->fetch("SELECT COALESCE(SUM(amount),0) as t FROM transactions WHERE user_id = ? AND type = 'withdrawal' AND amount < 0", [$user['id']])['t'];

$typeLabels = [
    'deposit' => 'Deposit',
    'withdrawal' => 'Withdrawal',
    'withdrawal_fee' => 'Fee',
    'task_earning' => 'Task',
    'referral_earning' => 'Referral',
    'bonus' => 'Bonus',
    'checkin' => 'Check-in',
    'spin' => 'Spin',
    'adjustment' => 'Adjustment',
];

$typeIcons = [
    'deposit' => '💵',
    'withdrawal' => '💸',
    'withdrawal_fee' => '💸',
    'task_earning' => '✅',
    'referral_earning' => '👥',
    'bonus' => '🎁',
    'checkin' => '📅',
    'spin' => '🎰',
    'adjustment' => '⚙️',
];

$currentPage = 'transactions';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transactions - IncomePilo</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'] . '/IncomePilo/assets/css/style.css') ?>">
    <link rel="stylesheet" href="../assets/css/dashboard.css?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'] . '/IncomePilo/assets/css/dashboard.css') ?>">
    <style>
        /* ── Transactions page enhancements ── */

        /* Summary hero */
        .txp-hero {
            background: linear-gradient(135deg, #0F172A 0%, #1E1B4B 50%, #312E81 100%);
            border-radius: var(--radius-xl); padding: 32px 32px 28px;
            color: #fff; margin-bottom: 24px; position: relative; overflow: hidden;
            box-shadow: 0 16px 40px -8px rgba(79,70,229,0.4);
        }
        .txp-hero::before {
            content: ""; position: absolute; top: -60px; right: -60px;
            width: 240px; height: 240px; border-radius: 50%;
            background: rgba(255,255,255,0.05); pointer-events: none;
        }
        .txp-hero::after {
            content: ""; position: absolute; bottom: -50px; left: 20%;
            width: 160px; height: 160px; border-radius: 50%;
            background: rgba(255,255,255,0.03); pointer-events: none;
        }
        .txp-hero-label {
            font-size: 11px; font-weight: 700; text-transform: uppercase;
            letter-spacing: 1.5px; opacity: 0.55; margin-bottom: 16px;
            display: flex; align-items: center; gap: 8px;
            position: relative; z-index: 1;
        }
        .txp-hero-label::after {
            content: ""; flex: 1; height: 1px; background: rgba(255,255,255,0.1);
        }
        .txp-hero-cards {
            display: grid; grid-template-columns: repeat(3,1fr); gap: 14px;
            position: relative; z-index: 1;
        }
        .txp-hero-card {
            padding: 18px 16px; border-radius: 14px;
            background: rgba(255,255,255,0.08);
            border: 1px solid rgba(255,255,255,0.12);
            backdrop-filter: blur(6px); transition: background 0.2s;
        }
        .txp-hero-card:hover { background: rgba(255,255,255,0.15); }
        .txp-hero-card-top {
            display: flex; align-items: center; justify-content: space-between; margin-bottom: 10px;
        }
        .txp-hero-card-ico {
            width: 36px; height: 36px; border-radius: 10px;
            display: grid; place-items: center; font-size: 16px;
        }
        .txp-hero-card-ico.green  { background: rgba(34,197,94,0.2); }
        .txp-hero-card-ico.red    { background: rgba(239,68,68,0.2); }
        .txp-hero-card-ico.blue   { background: rgba(99,102,241,0.2); }
        .txp-hero-card-tag {
            font-size: 10px; font-weight: 700; padding: 3px 8px; border-radius: 10px;
            background: rgba(255,255,255,0.1); opacity: 0.7; text-transform: uppercase; letter-spacing: 0.5px;
        }
        .txp-hero-card-value {
            font-size: 22px; font-weight: 900; line-height: 1; margin-bottom: 4px;
        }
        .txp-hero-card-label {
            font-size: 11px; font-weight: 600; opacity: 0.6;
            text-transform: uppercase; letter-spacing: 0.5px;
        }

        /* Filter bar v2 */
        .txp-filter {
            background: var(--card-bg); border: 1px solid var(--border);
            border-radius: var(--radius-lg); box-shadow: var(--shadow);
            padding: 8px; margin-bottom: 20px;
            display: flex; gap: 4px; flex-wrap: wrap; align-items: center;
        }
        .txp-filter-tab {
            display: inline-flex; align-items: center; gap: 5px;
            padding: 9px 14px; border-radius: 9px; font-size: 12px; font-weight: 700;
            color: var(--gray-500); text-decoration: none; transition: all 0.2s;
            white-space: nowrap; border: 1.5px solid transparent;
        }
        .txp-filter-tab:hover { color: var(--gray-700); background: var(--gray-100); }
        .txp-filter-tab.active {
            background: linear-gradient(135deg, #4F46E5, #7C3AED);
            color: #fff; box-shadow: 0 4px 12px -2px rgba(79,70,229,0.45);
            border-color: transparent;
        }
        .txp-filter-count {
            min-width: 18px; height: 18px; border-radius: 9px; font-size: 10px; font-weight: 800;
            display: grid; place-items: center; padding: 0 4px;
            background: rgba(255,255,255,0.25);
        }
        .txp-filter-tab:not(.active) .txp-filter-count {
            background: var(--gray-200); color: var(--gray-600);
        }

        /* List card v2 */
        .txp-list-card {
            background: var(--card-bg); border-radius: var(--radius-lg);
            box-shadow: var(--shadow); border: 1px solid var(--border); overflow: hidden;
        }
        .txp-list-header {
            padding: 16px 22px; border-bottom: 1px solid var(--border);
            display: flex; align-items: center; justify-content: space-between;
            background: var(--gray-50);
        }
        .txp-list-header-left { display: flex; align-items: center; gap: 10px; }
        .txp-list-hdr-ico {
            width: 34px; height: 34px; border-radius: 9px;
            background: linear-gradient(135deg, #EEF2FF, #E0E7FF);
            display: grid; place-items: center; font-size: 15px;
        }
        .txp-list-header h3 { font-size: 14px; font-weight: 800; color: var(--gray-800); }
        .txp-total-badge {
            padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 700;
            background: #EEF2FF; color: var(--primary); border: 1px solid #C7D2FE;
        }

        /* Transaction row v2 */
        .txp-row {
            display: flex; align-items: center; gap: 14px;
            padding: 15px 22px; border-bottom: 1px solid var(--gray-100);
            transition: background 0.15s; position: relative;
        }
        .txp-row:last-of-type { border-bottom: none; }
        .txp-row:hover { background: #F8FAFC; }
        .txp-row::before {
            content: ""; position: absolute; left: 0; top: 20%; bottom: 20%;
            width: 3px; border-radius: 0 3px 3px 0; opacity: 0; transition: opacity 0.15s;
        }
        .txp-row:hover::before { opacity: 1; }
        .txp-row.is-credit::before { background: #22C55E; }
        .txp-row.is-debit::before  { background: #EF4444; }

        .txp-row-ico {
            width: 44px; height: 44px; border-radius: 12px; flex-shrink: 0;
            display: grid; place-items: center; font-size: 18px;
        }
        .txp-row-ico.task_earning    { background: linear-gradient(135deg,#DCFCE7,#BBF7D0); }
        .txp-row-ico.referral_earning{ background: linear-gradient(135deg,#EDE9FE,#DDD6FE); }
        .txp-row-ico.bonus           { background: linear-gradient(135deg,#FEF3C7,#FDE68A); }
        .txp-row-ico.checkin         { background: linear-gradient(135deg,#DBEAFE,#BFDBFE); }
        .txp-row-ico.spin            { background: linear-gradient(135deg,#FCE7F3,#FBCFE8); }
        .txp-row-ico.withdrawal,
        .txp-row-ico.withdrawal_fee  { background: linear-gradient(135deg,#FEE2E2,#FECACA); }
        .txp-row-ico.deposit         { background: linear-gradient(135deg,#D1FAE5,#A7F3D0); }
        .txp-row-ico.adjustment      { background: var(--gray-100); }

        .txp-row-body { flex: 1; min-width: 0; }
        .txp-row-top { display: flex; align-items: center; gap: 7px; margin-bottom: 3px; flex-wrap: wrap; }
        .txp-type-pill {
            padding: 2px 9px; border-radius: 5px; font-size: 11px; font-weight: 700;
            text-transform: uppercase; letter-spacing: 0.3px;
        }
        .txp-type-pill.task_earning    { background: #DCFCE7; color: #166534; }
        .txp-type-pill.referral_earning{ background: #EDE9FE; color: #5B21B6; }
        .txp-type-pill.bonus           { background: #FEF3C7; color: #92400E; }
        .txp-type-pill.checkin         { background: #DBEAFE; color: #1E40AF; }
        .txp-type-pill.spin            { background: #FCE7F3; color: #BE185D; }
        .txp-type-pill.withdrawal,
        .txp-type-pill.withdrawal_fee  { background: #FEE2E2; color: #991B1B; }
        .txp-type-pill.deposit         { background: #D1FAE5; color: #065F46; }
        .txp-type-pill.adjustment      { background: var(--gray-100); color: var(--gray-600); }

        .txp-row-desc {
            font-size: 13px; font-weight: 600; color: var(--gray-700);
            white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
        }
        .txp-row-meta {
            display: flex; align-items: center; gap: 6px; margin-top: 3px;
            font-size: 11px; color: var(--gray-400); font-weight: 600;
        }
        .txp-wallet-tag {
            padding: 1px 7px; border-radius: 5px;
            background: var(--gray-100); color: var(--gray-500);
            font-size: 10px; font-weight: 700; text-transform: capitalize;
        }

        .txp-row-right { text-align: right; flex-shrink: 0; }
        .txp-amount {
            font-size: 15px; font-weight: 800;
        }
        .txp-amount.credit { color: #16A34A; }
        .txp-amount.debit  { color: #DC2626; }
        .txp-date { font-size: 11px; color: var(--gray-400); font-weight: 600; margin-top: 3px; }

        /* Empty state */
        .txp-empty {
            text-align: center; padding: 64px 24px;
        }
        .txp-empty-ico {
            width: 76px; height: 76px; border-radius: 22px; margin: 0 auto 18px;
            background: linear-gradient(135deg, #EEF2FF, #E0E7FF);
            display: grid; place-items: center; font-size: 34px;
        }
        .txp-empty h4 { font-size: 17px; font-weight: 800; color: var(--gray-700); margin-bottom: 8px; }
        .txp-empty p  { font-size: 13px; color: var(--gray-400); }

        /* Pagination v2 */
        .txp-pagination {
            display: flex; justify-content: center; align-items: center;
            gap: 6px; padding: 18px 22px; border-top: 1px solid var(--border);
            flex-wrap: wrap;
        }
        .txp-page-btn {
            min-width: 36px; height: 36px; padding: 0 10px; border-radius: 9px;
            font-size: 13px; font-weight: 700; text-decoration: none;
            display: inline-flex; align-items: center; justify-content: center; gap: 5px;
            border: 1.5px solid var(--border); color: var(--gray-600);
            background: var(--card-bg); transition: all 0.2s;
        }
        .txp-page-btn:hover { border-color: var(--primary); color: var(--primary); background: #EEF2FF; }
        .txp-page-btn.active {
            background: linear-gradient(135deg, #4F46E5, #7C3AED);
            color: #fff; border-color: transparent;
            box-shadow: 0 4px 12px -2px rgba(79,70,229,0.45);
        }
        .txp-page-btn.prev, .txp-page-btn.next {
            padding: 0 14px; border-style: dashed;
        }
        .txp-page-ellipsis {
            font-size: 13px; font-weight: 700; color: var(--gray-400);
            display: inline-flex; align-items: center; padding: 0 4px;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .txp-hero { padding: 24px 20px 22px; }
            .txp-hero-cards { grid-template-columns: 1fr 1fr 1fr; gap: 10px; }
            .txp-hero-card-value { font-size: 17px; }
            .txp-row { padding: 13px 16px; gap: 11px; }
            .txp-row-ico { width: 38px; height: 38px; font-size: 15px; border-radius: 10px; }
        }
        @media (max-width: 500px) {
            .txp-hero-cards { grid-template-columns: 1fr; gap: 8px; }
            .txp-hero-card { padding: 14px 14px; }
            .txp-filter-tab { padding: 8px 10px; font-size: 11px; }
            .txp-row-desc { font-size: 12px; }
            .txp-amount { font-size: 14px; }
            .txp-date { display: none; }
            .txp-page-btn { min-width: 32px; height: 32px; font-size: 12px; }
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
                    <h1 class="topbar-title">Transactions</h1>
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

                <!-- ── Summary Hero ── -->
                <div class="txp-hero">
                    <div class="txp-hero-label">📊 Account Overview</div>
                    <div class="txp-hero-cards">
                        <div class="txp-hero-card">
                            <div class="txp-hero-card-top">
                                <div class="txp-hero-card-ico green">📈</div>
                                <span class="txp-hero-card-tag">Lifetime</span>
                            </div>
                            <div class="txp-hero-card-value"><?= format_amount($totalEarned) ?></div>
                            <div class="txp-hero-card-label">Total Earned</div>
                        </div>
                        <div class="txp-hero-card">
                            <div class="txp-hero-card-top">
                                <div class="txp-hero-card-ico red">📉</div>
                                <span class="txp-hero-card-tag">Paid out</span>
                            </div>
                            <div class="txp-hero-card-value"><?= format_amount(abs($totalWithdrawn)) ?></div>
                            <div class="txp-hero-card-label">Total Withdrawn</div>
                        </div>
                        <div class="txp-hero-card">
                            <div class="txp-hero-card-top">
                                <div class="txp-hero-card-ico blue">💼</div>
                                <span class="txp-hero-card-tag">Available</span>
                            </div>
                            <div class="txp-hero-card-value"><?= format_amount(Wallet::getBalance($user['id'])) ?></div>
                            <div class="txp-hero-card-label">Current Balance</div>
                        </div>
                    </div>
                </div>

                <!-- ── Filter Bar ── -->
                <div class="txp-filter">
                    <a href="?filter=all" class="txp-filter-tab <?= $filter==='all'?'active':'' ?>">
                        All <span class="txp-filter-count"><?= $filter==='all' ? $totalTx : '' ?></span>
                    </a>
                    <a href="?filter=task_earning" class="txp-filter-tab <?= $filter==='task_earning'?'active':'' ?>">✅ Tasks</a>
                    <a href="?filter=referral_earning" class="txp-filter-tab <?= $filter==='referral_earning'?'active':'' ?>">👥 Referrals</a>
                    <a href="?filter=bonus" class="txp-filter-tab <?= $filter==='bonus'?'active':'' ?>">🎁 Bonus</a>
                    <a href="?filter=checkin" class="txp-filter-tab <?= $filter==='checkin'?'active':'' ?>">📅 Check-in</a>
                    <a href="?filter=spin" class="txp-filter-tab <?= $filter==='spin'?'active':'' ?>">🎰 Spin</a>
                    <a href="?filter=withdrawal" class="txp-filter-tab <?= $filter==='withdrawal'?'active':'' ?>">💸 Withdrawals</a>
                </div>

                <!-- ── List Card ── -->
                <div class="txp-list-card">
                    <div class="txp-list-header">
                        <div class="txp-list-header-left">
                            <div class="txp-list-hdr-ico">📄</div>
                            <h3>Transaction History</h3>
                        </div>
                        <span class="txp-total-badge"><?= e($totalTx) ?> records</span>
                    </div>

                    <?php if (empty($transactions)): ?>
                        <div class="txp-empty">
                            <div class="txp-empty-ico">📭</div>
                            <h4>No Transactions Found</h4>
                            <p>Start earning to see your transaction history here.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($transactions as $tx):
                            $isCredit  = $tx['amount'] >= 0;
                            $typeClass = $tx['type'];
                            $label     = $typeLabels[$tx['type']] ?? 'Other';
                            $icon      = $typeIcons[$tx['type']] ?? '⚙️';
                        ?>
                        <div class="txp-row is-<?= $isCredit ? 'credit' : 'debit' ?>">
                            <div class="txp-row-ico <?= e($typeClass) ?>"><?= $icon ?></div>
                            <div class="txp-row-body">
                                <div class="txp-row-top">
                                    <span class="txp-type-pill <?= e($typeClass) ?>"><?= e($label) ?></span>
                                </div>
                                <div class="txp-row-desc"><?= e($tx['description'] ?? 'No description') ?></div>
                                <div class="txp-row-meta">
                                    <span class="txp-wallet-tag"><?= e(ucfirst($tx['wallet'] ?? 'main')) ?></span>
                                    <span>·</span>
                                    <span><?= time_ago($tx['created_at']) ?></span>
                                </div>
                            </div>
                            <div class="txp-row-right">
                                <div class="txp-amount <?= $isCredit ? 'credit' : 'debit' ?>">
                                    <?= $isCredit ? '+' : '' ?><?= format_amount($tx['amount']) ?>
                                </div>
                                <div class="txp-date"><?= date('M j, Y', strtotime($tx['created_at'])) ?></div>
                            </div>
                        </div>
                        <?php endforeach; ?>

                        <?php if ($totalPages > 1): ?>
                        <div class="txp-pagination">
                            <?php if ($page > 1): ?>
                                <a href="?filter=<?= $filter ?>&page=<?= $page-1 ?>" class="txp-page-btn prev">
                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M15 18l-6-6 6-6"/></svg> Prev
                                </a>
                            <?php endif; ?>

                            <?php
                            $start = max(1, $page - 2);
                            $end   = min($totalPages, $page + 2);
                            if ($start > 1): ?>
                                <a href="?filter=<?= $filter ?>&page=1" class="txp-page-btn">1</a>
                                <?php if ($start > 2): ?><span class="txp-page-ellipsis">…</span><?php endif; ?>
                            <?php endif; ?>

                            <?php for ($i = $start; $i <= $end; $i++): ?>
                                <a href="?filter=<?= $filter ?>&page=<?= $i ?>"
                                   class="txp-page-btn <?= $i===$page?'active':'' ?>"><?= $i ?></a>
                            <?php endfor; ?>

                            <?php if ($end < $totalPages): ?>
                                <?php if ($end < $totalPages-1): ?><span class="txp-page-ellipsis">…</span><?php endif; ?>
                                <a href="?filter=<?= $filter ?>&page=<?= $totalPages ?>" class="txp-page-btn"><?= $totalPages ?></a>
                            <?php endif; ?>

                            <?php if ($page < $totalPages): ?>
                                <a href="?filter=<?= $filter ?>&page=<?= $page+1 ?>" class="txp-page-btn next">
                                    Next <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M9 18l6-6-6-6"/></svg>
                                </a>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>

    <script src="../assets/js/app.js?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'] . '/IncomePilo/assets/js/app.js') ?>"></script>
</body>
</html>
