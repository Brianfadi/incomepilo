<?php
require_once '../core/bootstrap.php';
Session::start();
Auth::requireAdmin();

$db = Database::getInstance();
$user = Auth::user();

$stats = [
    'total_users'          => $db->count('users'),
    'active_users'         => $db->count('users', "status = 'active'"),
    'pending_withdrawals'  => $db->count('withdrawals', "status = 'pending'"),
    'total_paid'           => $db->fetch("SELECT COALESCE(SUM(amount),0) as t FROM withdrawals WHERE status = 'paid'")['t'],
    'total_earned'         => $db->fetch("SELECT COALESCE(SUM(amount),0) as t FROM transactions WHERE amount > 0")['t'],
    'today_registrations'  => $db->count('users', "DATE(created_at) = CURDATE()"),
];

// Withdrawal donut data
$wd        = $db->fetchAll("SELECT status, COUNT(*) as c FROM withdrawals GROUP BY status");
$wdCounts  = array_column($wd, 'c', 'status');
$wdTotal   = array_sum($wdCounts) ?: 1;
$wdPending  = $wdCounts['pending']  ?? 0;
$wdPaid     = $wdCounts['paid']     ?? 0;
$wdApproved = $wdCounts['approved'] ?? 0;
$wdRejected = $wdCounts['rejected'] ?? 0;
$wdColors   = ['pending'=>'#F59E0B','paid'=>'#6366F1','approved'=>'#10B981','rejected'=>'#EF4444'];
$conic = []; $acc = 0;
foreach ($wdColors as $st => $col) {
    $pct    = ($wdCounts[$st] ?? 0) / $wdTotal * 100;
    $conic[] = "$col {$acc}% ".($acc+$pct)."%";
    $acc   += $pct;
}
$donut = implode(', ', $conic);

$recentUsers        = $db->fetchAll("SELECT id,username,email,created_at,status,total_earned FROM users ORDER BY created_at DESC LIMIT 8");
$recentWithdrawals  = $db->fetchAll("SELECT w.*,u.username FROM withdrawals w JOIN users u ON w.user_id=u.id ORDER BY w.created_at DESC LIMIT 8");
$recentTransactions = $db->fetchAll("SELECT t.*,u.username FROM transactions t JOIN users u ON t.user_id=u.id ORDER BY t.created_at DESC LIMIT 8");

require_once 'includes/layout.php';
adminHeader('Dashboard', 'dashboard');
?>

<style>
/* ── Hero Banner ─────────────────────────────────────────────────────── */
.db-hero {
    background: linear-gradient(135deg, #4F46E5 0%, #7C3AED 55%, #DB2777 100%);
    border-radius: 16px; color: #fff; padding: 20px 18px; margin-bottom: 18px;
    display: flex; align-items: center; justify-content: space-between;
    gap: 12px; flex-wrap: wrap;
    box-shadow: 0 14px 32px -12px rgba(79,70,229,0.55);
    position: relative; overflow: hidden;
}
.db-hero::before {
    content:''; position:absolute; inset:0;
    background: url("data:image/svg+xml,%3Csvg width='400' height='200' xmlns='http://www.w3.org/2000/svg'%3E%3Ccircle cx='350' cy='30' r='120' fill='rgba(255,255,255,0.06)'/%3E%3Ccircle cx='60' cy='180' r='80' fill='rgba(255,255,255,0.05)'/%3E%3C/svg%3E") no-repeat right center;
    pointer-events: none;
}
.db-hero-text { position:relative; flex:1; min-width:0; }
.db-hero h1 { font-size: 20px; font-weight: 800; margin: 0 0 4px; letter-spacing: -.2px; }
.db-hero p  { opacity: .88; font-size: 13px; margin: 0; }
.db-hero-actions { display: flex; gap: 8px; flex-wrap: wrap; position: relative; }
.db-hero .btn-glass  { background: rgba(255,255,255,.18); color:#fff; border:1px solid rgba(255,255,255,.35); font-size:13px; padding:8px 14px; }
.db-hero .btn-glass:hover { background: rgba(255,255,255,.28); }
.db-hero .btn-white  { background: #fff; color: #4F46E5; border: none; font-weight: 700; font-size:13px; padding:8px 14px; }
.db-hero .btn-white:hover { background: #f0efff; }
</style>

<style>
/* ── KPI Cards ───────────────────────────────────────────────────────── */
.kpi-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 14px; margin-bottom: 18px;
}
.kpi {
    background: var(--card-bg); border-radius: 14px; padding: 16px 14px;
    box-shadow: var(--shadow); border-top: 3px solid var(--k-color,#4F46E5);
    position: relative; overflow: hidden; transition: transform .2s, box-shadow .2s;
    min-width: 0;
}
.kpi:hover { transform: translateY(-3px); box-shadow: var(--shadow-lg); }
.kpi-row { display: flex; align-items: flex-start; justify-content: space-between; }
.kpi-ic {
    width: 42px; height: 42px; border-radius: 11px;
    display: grid; place-items: center; font-size: 20px;
    flex-shrink: 0;
}
.kpi-badge { font-size: 10px; font-weight: 700; padding: 2px 8px; border-radius: 999px; }
.kpi-badge.up   { background:#DCFCE7; color:#16A34A; }
.kpi-badge.warn { background:#FEF3C7; color:#D97706; }
.kpi-badge.info { background:#DBEAFE; color:#2563EB; }
.kpi h3 { font-size: 10px; color: var(--gray-500); font-weight: 700;
    text-transform: uppercase; letter-spacing: .5px; margin: 12px 0 3px; }
.kpi-val { font-size: 22px; font-weight: 800; color: var(--gray-900); line-height: 1.1; }
.kpi-sub { font-size: 11px; color: var(--gray-400); margin-top: 3px;
    white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

@media (max-width: 860px)  { .kpi-grid { grid-template-columns: repeat(3, 1fr); } }
@media (max-width: 560px)  { .kpi-grid { grid-template-columns: repeat(2, 1fr); gap: 10px; }
    .kpi-val { font-size: 20px; } }
@media (max-width: 360px)  { .kpi-grid { grid-template-columns: 1fr 1fr; gap: 8px; }
    .kpi { padding: 12px 10px; } }
</style>

<style>
/* ── Section Layout ──────────────────────────────────────────────────── */
.db-body { display: grid; grid-template-columns: 1fr 300px; gap: 18px; align-items: start; }
.db-left  { display: flex; flex-direction: column; gap: 18px; min-width: 0; }
.db-right { display: flex; flex-direction: column; gap: 18px; min-width: 0; }

@media (max-width: 1060px) {
    .db-body { grid-template-columns: 1fr; }
    .db-right { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; }
}
@media (max-width: 640px) {
    .db-right { grid-template-columns: 1fr; }
}

/* ── Card Header ─────────────────────────────────────────────────────── */
.db-card-head {
    display: flex; align-items: center; justify-content: space-between;
    padding: 14px 18px; border-bottom: 1px solid var(--border); gap: 8px;
}
.db-card-head h2 { font-size: 14px; font-weight: 700; color: var(--gray-800);
    display: flex; align-items: center; gap: 7px; }
.db-card-head h2 span { font-size: 16px; }
.db-card-body { padding: 0; }

/* ── Responsive Table → Card list on mobile ──────────────────────────── */
.rwd-table { width: 100%; border-collapse: collapse; }
.rwd-table thead th {
    padding: 10px 14px; font-size: 10px; font-weight: 700;
    text-transform: uppercase; letter-spacing: .6px;
    color: var(--gray-500); background: var(--gray-50);
    border-bottom: 1px solid var(--border); white-space: nowrap;
}
.rwd-table tbody td { padding: 11px 14px; font-size: 13px; vertical-align: middle;
    border-bottom: 1px solid var(--gray-100); }
.rwd-table tbody tr:last-child td { border-bottom: none; }
.rwd-table tbody tr { transition: background .15s; }
.rwd-table tbody tr:hover { background: var(--gray-50); }
.rwd-table .empty td { text-align: center; padding: 28px; color: var(--gray-400); font-size: 13px; }

/* stack to cards on small screens — no scroll wrapper needed */
.rwd-table-wrap { overflow-x: auto; }
@media (max-width: 600px) {
    .rwd-table-wrap { overflow-x: visible; }
    .rwd-table { display: block; }
    .rwd-table thead { display: none; }
    .rwd-table tbody { display: block; }
    .rwd-table tbody tr {
        display: block; margin: 0 0 8px;
        border: 1px solid var(--border); border-radius: 10px;
        background: var(--card-bg); overflow: hidden;
    }
    .rwd-table tbody td {
        display: flex; justify-content: space-between; align-items: center;
        padding: 9px 14px; border-bottom: 1px solid var(--gray-100) !important;
        font-size: 12px; gap: 8px;
    }
    .rwd-table tbody td:last-child { border-bottom: none !important; }
    .rwd-table tbody td::before {
        content: attr(data-label);
        font-size: 10px; font-weight: 700; text-transform: uppercase;
        letter-spacing: .4px; color: var(--gray-400); flex-shrink: 0; white-space: nowrap;
    }
}
</style>

<style>
/* ── Badge / Chip helpers ────────────────────────────────────────────── */
.chip { display:inline-flex; align-items:center; gap:4px; padding:3px 10px;
    border-radius:999px; font-size:12px; font-weight:700; white-space:nowrap; }
.chip-pending  { background:#FEF3C7; color:#D97706; }
.chip-paid     { background:#EDE9FE; color:#6366F1; }
.chip-approved { background:#DCFCE7; color:#16A34A; }
.chip-rejected { background:#FEE2E2; color:#EF4444; }
.chip-active   { background:#DCFCE7; color:#16A34A; }
.chip-inactive,.chip-suspended { background:#FEF3C7; color:#D97706; }
.chip-banned   { background:#FEE2E2; color:#EF4444; }
.chip-gray     { background:var(--gray-100); color:var(--gray-600); }

/* ── Donut chart ─────────────────────────────────────────────────────── */
.donut-section { padding: 16px 18px; }
.donut-wrap { display:flex; align-items:center; gap:16px; flex-wrap:wrap; }
.donut-ring {
    width:100px; height:100px; border-radius:50%; flex:0 0 100px;
    background: conic-gradient(<?= $donut ?>); position:relative;
}
.donut-ring::after {
    content:''; position:absolute; inset:20px;
    background:var(--card-bg); border-radius:50%;
}
.donut-legend { list-style:none; padding:0; margin:0; flex:1; min-width:120px; }
.donut-legend li {
    display:flex; align-items:center; justify-content:space-between;
    gap:8px; padding:4px 0; font-size:12px; color:var(--gray-600);
    border-bottom:1px solid var(--gray-100);
}
.donut-legend li:last-child { border-bottom:none; }
.donut-legend .dl-dot { width:9px; height:9px; border-radius:3px; flex-shrink:0; }
.donut-legend .dl-label { flex:1; }
.donut-legend .dl-val { font-weight:700; color:var(--gray-800); }

/* ── Member list ─────────────────────────────────────────────────────── */
.member-list { padding: 4px 0; }
.member-row {
    display:flex; align-items:center; gap:10px; padding:9px 16px;
    border-bottom:1px solid var(--gray-100); transition: background .15s;
}
.member-row:last-child { border-bottom:none; }
.member-row:hover { background: var(--gray-50); }
.member-av {
    width:34px; height:34px; border-radius:50%; flex-shrink:0;
    display:grid; place-items:center; font-weight:700; font-size:13px;
    color:#fff; background: linear-gradient(135deg,#6366F1,#DB2777);
}
.member-info { flex:1; min-width:0; }
.member-info strong { font-size:13px; color:var(--gray-800); display:block;
    white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.member-info small { font-size:11px; color:var(--gray-400);
    display:block; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }

/* ── Quick actions bar ───────────────────────────────────────────────── */
.quick-actions {
    display:grid; grid-template-columns:repeat(8,1fr); gap:10px; margin-bottom:18px;
}
.qa-btn {
    display:flex; flex-direction:column; align-items:center; gap:6px;
    padding:12px 6px; border-radius:12px; background:var(--card-bg);
    border:1px solid var(--border); box-shadow:var(--shadow);
    color:var(--gray-700); font-size:11px; font-weight:600;
    text-decoration:none; transition: all .2s; text-align:center; min-width:0;
}
.qa-btn:hover { transform:translateY(-2px); box-shadow:var(--shadow-md);
    border-color:var(--primary); color:var(--primary); }
.qa-btn span { font-size:20px; line-height:1; }
@media (max-width:900px)  { .quick-actions { grid-template-columns:repeat(4,1fr); } }
@media (max-width:560px)  { .quick-actions { grid-template-columns:repeat(4,1fr); gap:8px; }
    .qa-btn { padding:10px 4px; font-size:10px; } .qa-btn span { font-size:18px; } }
@media (max-width:360px)  { .quick-actions { grid-template-columns:repeat(4,1fr); gap:6px; } }
</style>


<!-- ════ HERO ════════════════════════════════════════════════════════════ -->
<div class="db-hero">
    <div class="db-hero-text">
        <h1>Welcome back, <?= e(explode(' ', $user['full_name'])[0] ?? 'Admin') ?> 👋</h1>
        <p><?= date('l, F j, Y') ?> &mdash; here's your platform at a glance.</p>
    </div>
    <div class="db-hero-actions">
        <a href="users.php"    class="btn btn-sm btn-white">👥 Manage Users</a>
        <a href="withdrawals.php" class="btn btn-sm btn-glass">💳 Withdrawals</a>
        <a href="settings.php" class="btn btn-sm btn-glass">⚙️ Settings</a>
    </div>
</div>

<!-- ════ KPI GRID ════════════════════════════════════════════════════════ -->
<div class="kpi-grid">
    <div class="kpi" style="--k-color:#6366F1;">
        <div class="kpi-row">
            <div class="kpi-ic" style="background:#EDE9FE;">👥</div>
            <span class="kpi-badge info">Live</span>
        </div>
        <h3>Total Users</h3>
        <div class="kpi-val"><?= number_format($stats['total_users']) ?></div>
        <div class="kpi-sub">All registered members</div>
    </div>
    <div class="kpi" style="--k-color:#10B981;">
        <div class="kpi-row">
            <div class="kpi-ic" style="background:#DCFCE7;">✅</div>
            <span class="kpi-badge up">Active</span>
        </div>
        <h3>Active Users</h3>
        <div class="kpi-val"><?= number_format($stats['active_users']) ?></div>
        <div class="kpi-sub">Verified &amp; active accounts</div>
    </div>
    <div class="kpi" style="--k-color:#F59E0B;">
        <div class="kpi-row">
            <div class="kpi-ic" style="background:#FEF3C7;">⏳</div>
            <span class="kpi-badge warn">Action</span>
        </div>
        <h3>Pending Withdrawals</h3>
        <div class="kpi-val"><?= number_format($stats['pending_withdrawals']) ?></div>
        <div class="kpi-sub">Awaiting your review</div>
    </div>
    <div class="kpi" style="--k-color:#4F46E5;">
        <div class="kpi-row">
            <div class="kpi-ic" style="background:#E0E7FF;">💰</div>
            <span class="kpi-badge info">Paid</span>
        </div>
        <h3>Total Paid Out</h3>
        <div class="kpi-val"><?= format_amount($stats['total_paid']) ?></div>
        <div class="kpi-sub">Cumulative payouts</div>
    </div>
    <div class="kpi" style="--k-color:#EF4444;">
        <div class="kpi-row">
            <div class="kpi-ic" style="background:#FEE2E2;">📈</div>
            <span class="kpi-badge up">Earned</span>
        </div>
        <h3>Total Earned</h3>
        <div class="kpi-val"><?= format_amount($stats['total_earned']) ?></div>
        <div class="kpi-sub">Platform earnings</div>
    </div>
    <div class="kpi" style="--k-color:#0EA5E9;">
        <div class="kpi-row">
            <div class="kpi-ic" style="background:#E0F2FE;">📅</div>
            <span class="kpi-badge up">Today</span>
        </div>
        <h3>Today's Signups</h3>
        <div class="kpi-val"><?= number_format($stats['today_registrations']) ?></div>
        <div class="kpi-sub">New registrations today</div>
    </div>
</div>

<!-- ════ QUICK ACTIONS ════════════════════════════════════════════════ -->
<div class="quick-actions">
    <a href="withdrawals.php" class="qa-btn"><span>💳</span>Withdrawals</a>
    <a href="tasks.php"       class="qa-btn"><span>📋</span>Tasks</a>
    <a href="ptc.php"         class="qa-btn"><span>👁️</span>PTC Ads</a>
    <a href="reports.php"     class="qa-btn"><span>📈</span>Reports</a>
    <a href="announcements.php" class="qa-btn"><span>📢</span>Announce</a>
    <a href="shortlinks.php"  class="qa-btn"><span>🔗</span>Shortlinks</a>
    <a href="audit.php"       class="qa-btn"><span>🛡️</span>Audit Log</a>
    <a href="banners.php"     class="qa-btn"><span>🖼️</span>Banners</a>
</div>

<!-- ════ BODY GRID ════════════════════════════════════════════════════ -->
<div class="db-body">

    <!-- LEFT COLUMN -->
    <div class="db-left">

        <!-- Recent Withdrawals -->
        <div class="card">
            <div class="db-card-head">
                <h2><span>💳</span> Recent Withdrawals</h2>
                <a href="withdrawals.php" class="btn btn-sm btn-outline">View All</a>
            </div>
            <div class="db-card-body">
                <div class="rwd-table-wrap">
                    <table class="rwd-table">
                        <thead>
                            <tr>
                                <th>User</th>
                                <th>Amount</th>
                                <th>Method</th>
                                <th>Status</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($recentWithdrawals as $w): ?>
                            <tr>
                                <td data-label="User">
                                    <div style="display:flex;align-items:center;gap:8px;">
                                        <div class="member-av" style="width:30px;height:30px;font-size:12px;"><?= strtoupper(substr($w['username'],0,1)) ?></div>
                                        <strong><?= e($w['username']) ?></strong>
                                    </div>
                                </td>
                                <td data-label="Amount"><strong><?= format_amount($w['amount']) ?></strong></td>
                                <td data-label="Method"><span class="chip chip-gray"><?= e($w['method'] ?? 'N/A') ?></span></td>
                                <td data-label="Status">
                                    <span class="chip chip-<?= $w['status'] ?>"><?= ucfirst($w['status']) ?></span>
                                </td>
                                <td data-label="Date" style="color:var(--gray-400);font-size:12px;"><?= time_ago($w['created_at']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($recentWithdrawals)): ?>
                            <tr class="empty"><td colspan="5">No withdrawals yet.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div><!-- /rwd-table-wrap -->
            </div>
        </div>

        <!-- Recent Transactions -->
        <div class="card">
            <div class="db-card-head">
                <h2><span>🔄</span> Recent Transactions</h2>
                <a href="reports.php" class="btn btn-sm btn-outline">View All</a>
            </div>
            <div class="db-card-body">
                <div class="rwd-table-wrap">
                    <table class="rwd-table">
                        <thead>
                            <tr>
                                <th>User</th>
                                <th>Type</th>
                                <th>Amount</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($recentTransactions as $t): ?>
                            <tr>
                                <td data-label="User">
                                    <div style="display:flex;align-items:center;gap:8px;">
                                        <div class="member-av" style="width:30px;height:30px;font-size:12px;"><?= strtoupper(substr($t['username'],0,1)) ?></div>
                                        <strong><?= e($t['username']) ?></strong>
                                    </div>
                                </td>
                                <td data-label="Type"><span class="chip chip-gray"><?= ucfirst(str_replace('_',' ',$t['type'])) ?></span></td>
                                <td data-label="Amount" style="font-weight:700;color:<?= $t['amount']>=0?'#16A34A':'#DC2626' ?>;">
                                    <?= ($t['amount']>=0?'+':'').format_amount($t['amount']) ?>
                                </td>
                                <td data-label="Date" style="color:var(--gray-400);font-size:12px;"><?= time_ago($t['created_at']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($recentTransactions)): ?>
                            <tr class="empty"><td colspan="4">No transactions yet.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div><!-- /rwd-table-wrap -->
            </div>
        </div>

    </div><!-- /db-left -->

    <!-- RIGHT COLUMN -->
    <div class="db-right">

        <!-- New Members -->
        <div class="card">
            <div class="db-card-head">
                <h2><span>🧑‍🤝‍🧑</span> New Members</h2>
                <a href="users.php" class="btn btn-sm btn-outline">All</a>
            </div>
            <div class="member-list">
                <?php foreach ($recentUsers as $u): ?>
                <div class="member-row">
                    <div class="member-av"><?= strtoupper(substr($u['username'],0,1)) ?></div>
                    <div class="member-info">
                        <strong><?= e($u['username']) ?></strong>
                        <small><?= e($u['email']) ?></small>
                    </div>
                    <span class="chip chip-<?= $u['status'] === 'active' ? 'active' : 'suspended' ?>">
                        <?= ucfirst($u['status']) ?>
                    </span>
                </div>
                <?php endforeach; ?>
                <?php if (empty($recentUsers)): ?>
                    <p style="padding:24px;text-align:center;color:var(--gray-400);">No members yet.</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Withdrawal Donut -->
        <div class="card">
            <div class="db-card-head">
                <h2><span>🍩</span> Withdrawal Status</h2>
            </div>
            <div class="donut-section">
                <?php if ($wdTotal > 1): ?>
                <div class="donut-wrap">
                    <div class="donut-ring"></div>
                    <ul class="donut-legend">
                        <li>
                            <span class="dl-dot" style="background:#F59E0B;"></span>
                            <span class="dl-label">Pending</span>
                            <span class="dl-val"><?= $wdPending ?></span>
                        </li>
                        <li>
                            <span class="dl-dot" style="background:#6366F1;"></span>
                            <span class="dl-label">Paid</span>
                            <span class="dl-val"><?= $wdPaid ?></span>
                        </li>
                        <li>
                            <span class="dl-dot" style="background:#10B981;"></span>
                            <span class="dl-label">Approved</span>
                            <span class="dl-val"><?= $wdApproved ?></span>
                        </li>
                        <li>
                            <span class="dl-dot" style="background:#EF4444;"></span>
                            <span class="dl-label">Rejected</span>
                            <span class="dl-val"><?= $wdRejected ?></span>
                        </li>
                    </ul>
                </div>
                <?php else: ?>
                    <p style="text-align:center;color:var(--gray-400);padding:16px 0;">No withdrawal data yet.</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Platform Summary -->
        <div class="card">
            <div class="db-card-head">
                <h2><span>📊</span> Platform Summary</h2>
            </div>
            <div style="padding:18px 22px;display:flex;flex-direction:column;gap:14px;">
                <?php
                $summaryRows = [
                    ['label'=>'Total Users',        'val'=> number_format($stats['total_users']),        'color'=>'#6366F1', 'pct'=> 100],
                    ['label'=>'Active Users',        'val'=> number_format($stats['active_users']),       'color'=>'#10B981', 'pct'=> $stats['total_users']>0?round($stats['active_users']/$stats['total_users']*100):0],
                    ['label'=>'Pending Withdrawals', 'val'=> number_format($stats['pending_withdrawals']),'color'=>'#F59E0B', 'pct'=> 100],
                    ['label'=>'Total Paid Out',      'val'=> format_amount($stats['total_paid']),         'color'=>'#4F46E5', 'pct'=> 100],
                ];
                foreach ($summaryRows as $row): ?>
                <div>
                    <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:5px;">
                        <span style="color:var(--gray-600);font-weight:600;"><?= $row['label'] ?></span>
                        <span style="font-weight:700;color:var(--gray-800);"><?= $row['val'] ?></span>
                    </div>
                    <div style="height:6px;background:var(--gray-100);border-radius:999px;overflow:hidden;">
                        <div style="height:100%;width:<?= $row['pct'] ?>%;background:<?= $row['color'] ?>;border-radius:999px;transition:width .6s ease;"></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

    </div><!-- /db-right -->

</div><!-- /db-body -->

<?php adminFooter(); ?>
