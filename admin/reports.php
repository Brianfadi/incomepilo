<?php
require_once '../core/bootstrap.php';
Session::start();
Auth::requireAdmin();
$db = Database::getInstance();

$stats = [
    'total_users'         => $db->count('users'),
    'total_earned'        => $db->fetch("SELECT COALESCE(SUM(amount),0) as t FROM transactions WHERE amount > 0")['t'],
    'total_paid'          => $db->fetch("SELECT COALESCE(SUM(amount),0) as t FROM withdrawals WHERE status = 'paid'")['t'],
    'pending_withdrawals' => $db->count('withdrawals', "status = 'pending'"),
    'total_tasks'         => $db->count('tasks'),
    'total_referrals'     => $db->fetch("SELECT COALESCE(SUM(total_referrals),0) as t FROM users")['t'],
];

$byType = $db->fetchAll("SELECT type, COUNT(*) as cnt, COALESCE(SUM(amount),0) as total FROM transactions WHERE amount > 0 GROUP BY type ORDER BY total DESC");
$registrations = $db->fetchAll("SELECT DATE(created_at) as d, COUNT(*) as c FROM users WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) GROUP BY d ORDER BY d ASC");
$topEarners   = $db->fetchAll("SELECT username, total_earned FROM users ORDER BY total_earned DESC LIMIT 10");
$topReferrers = $db->fetchAll("SELECT username, total_referrals FROM users ORDER BY total_referrals DESC LIMIT 10");

require_once 'includes/layout.php';
adminHeader('Reports & Analytics', 'reports');
?>

<style>
/* ── Hero ─────────────────────────────────────────────────────────────── */
.rpt-hero {
    background: linear-gradient(135deg,#0F172A 0%,#1E1B4B 40%,#4F46E5 100%);
    border-radius:16px; color:#fff; padding:22px 20px; margin-bottom:18px;
    display:flex; align-items:center; justify-content:space-between;
    gap:12px; flex-wrap:wrap; position:relative; overflow:hidden;
    box-shadow:0 14px 32px -12px rgba(79,70,229,.7);
}
.rpt-hero::before {
    content:''; position:absolute; inset:0; pointer-events:none;
    background:url("data:image/svg+xml,%3Csvg width='500' height='180' xmlns='http://www.w3.org/2000/svg'%3E%3Ccircle cx='450' cy='20' r='150' fill='rgba(255,255,255,0.05)'/%3E%3Ccircle cx='30' cy='160' r='100' fill='rgba(255,255,255,0.03)'/%3E%3C/svg%3E") no-repeat right center;
}
.rpt-hero-text { position:relative; flex:1; min-width:0; }
.rpt-hero h1   { font-size:21px; font-weight:800; margin:0 0 4px; letter-spacing:-.3px; }
.rpt-hero p    { opacity:.75; font-size:13px; margin:0; }
.rpt-hero-actions { position:relative; display:flex; gap:8px; flex-wrap:wrap; }
.rpt-btn-glass {
    background:rgba(255,255,255,.15); color:#fff;
    border:1px solid rgba(255,255,255,.3); font-weight:700; font-size:13px;
    padding:9px 18px; border-radius:9px; cursor:pointer; transition:.2s;
    display:inline-flex; align-items:center; gap:6px;
}
.rpt-btn-glass:hover { background:rgba(255,255,255,.25); transform:translateY(-1px); }

/* ── KPIs ────────────────────────────────────────────────────────────── */
.rpt-kpis { display:grid; grid-template-columns:repeat(3,1fr); gap:14px; margin-bottom:20px; }
.rpt-kpi {
    background:var(--card-bg); border-radius:14px; padding:16px 18px;
    box-shadow:var(--shadow); border-top:3px solid var(--kc,#6366F1);
    display:flex; align-items:center; gap:12px;
    transition:transform .2s,box-shadow .2s; min-width:0;
}
.rpt-kpi:hover { transform:translateY(-3px); box-shadow:var(--shadow-lg); }
.rpt-kpi-ic { width:44px; height:44px; border-radius:11px; display:grid; place-items:center; font-size:18px; flex-shrink:0; }
.rpt-kpi-label { font-size:10px; font-weight:700; color:var(--gray-500); text-transform:uppercase; letter-spacing:.6px; }
.rpt-kpi-val   { font-size:22px; font-weight:800; color:var(--gray-900); line-height:1.1; }
@media(max-width:860px) { .rpt-kpis { grid-template-columns:repeat(2,1fr); } }
@media(max-width:480px) { .rpt-kpis { grid-template-columns:1fr; } }

/* ── Body grid ───────────────────────────────────────────────────────── */
.rpt-body { display:grid; grid-template-columns:1fr 1fr; gap:16px; }
@media(max-width:760px) { .rpt-body { grid-template-columns:1fr; } }

/* ── Table card ──────────────────────────────────────────────────────── */
.rpt-table-card { background:var(--card-bg); border-radius:14px; box-shadow:var(--shadow); overflow:hidden; margin-bottom:0; }
.rpt-table-head {
    padding:14px 18px; border-bottom:1px solid var(--border);
    display:flex; align-items:center; gap:8px;
    background:linear-gradient(180deg,rgba(79,70,229,.04),transparent);
}
.rpt-table-head h2 { font-size:14px; font-weight:700; color:var(--gray-800); }
.rpt-table-head .rpt-head-ic { font-size:16px; }
.rpt-table-wrap { overflow-x:auto; }
.rpt-table { width:100%; border-collapse:collapse; }
.rpt-table thead th {
    padding:9px 14px; font-size:10px; font-weight:700; text-transform:uppercase;
    letter-spacing:.6px; color:var(--gray-500); background:var(--gray-50);
    border-bottom:1px solid var(--border); white-space:nowrap;
}
.rpt-table tbody td { padding:11px 14px; font-size:13px; vertical-align:middle;
    border-bottom:1px solid var(--gray-100); }
.rpt-table tbody tr:last-child td { border-bottom:none; }
.rpt-table tbody tr { transition:background .15s; }
.rpt-table tbody tr:hover { background:var(--gray-50); }

/* Rank badge */
.rpt-rank { display:inline-flex; align-items:center; justify-content:center;
    width:26px; height:26px; border-radius:50%; font-size:13px; font-weight:800; }
.rpt-rank-1 { background:#FEF3C7; color:#92400E; }
.rpt-rank-2 { background:#F1F5F9; color:#475569; }
.rpt-rank-3 { background:#FEF3C7; color:#B45309; }
.rpt-rank-n { background:var(--gray-100); color:var(--gray-500); font-size:11px; }

/* Type badge for earnings */
.rpt-type-chip { display:inline-flex; padding:3px 9px; border-radius:999px;
    font-size:11px; font-weight:700; background:var(--gray-100); color:var(--gray-700); }

/* Mobile card-flip */
@media(max-width:560px) {
    .rpt-table-wrap { overflow-x:visible; }
    .rpt-table { display:block; }
    .rpt-table thead { display:none; }
    .rpt-table tbody { display:block; }
    .rpt-table tbody tr {
        display:block; margin:0 0 10px;
        border:1px solid var(--border); border-radius:12px;
        background:var(--card-bg); overflow:hidden;
    }
    .rpt-table tbody td {
        display:flex; justify-content:space-between; align-items:center;
        padding:10px 14px; border-bottom:1px solid var(--gray-100) !important; gap:8px;
    }
    .rpt-table tbody td:last-child { border-bottom:none !important; }
    .rpt-table tbody td::before {
        content:attr(data-label); font-size:10px; font-weight:700;
        text-transform:uppercase; letter-spacing:.4px; color:var(--gray-400);
        flex-shrink:0; white-space:nowrap;
    }
}
</style>

<!-- ════ HERO ════ -->
<div class="rpt-hero">
    <div class="rpt-hero-text">
        <h1>📈 Reports &amp; Analytics</h1>
        <p>Platform-wide statistics, earnings, registrations and leaderboards.</p>
    </div>
    <div class="rpt-hero-actions">
        <button class="rpt-btn-glass" onclick="window.print()">🖨️ Print Report</button>
    </div>
</div>

<!-- ════ KPIs ════ -->
<div class="rpt-kpis">
    <div class="rpt-kpi" style="--kc:#6366F1;">
        <div class="rpt-kpi-ic" style="background:#EDE9FE;">👥</div>
        <div>
            <div class="rpt-kpi-label">Total Users</div>
            <div class="rpt-kpi-val"><?= number_format($stats['total_users']) ?></div>
        </div>
    </div>
    <div class="rpt-kpi" style="--kc:#10B981;">
        <div class="rpt-kpi-ic" style="background:#DCFCE7;">📈</div>
        <div>
            <div class="rpt-kpi-label">Total Earned</div>
            <div class="rpt-kpi-val"><?= format_amount($stats['total_earned']) ?></div>
        </div>
    </div>
    <div class="rpt-kpi" style="--kc:#8B5CF6;">
        <div class="rpt-kpi-ic" style="background:#EDE9FE;">💰</div>
        <div>
            <div class="rpt-kpi-label">Total Paid</div>
            <div class="rpt-kpi-val"><?= format_amount($stats['total_paid']) ?></div>
        </div>
    </div>
    <div class="rpt-kpi" style="--kc:#F59E0B;">
        <div class="rpt-kpi-ic" style="background:#FEF3C7;">⏳</div>
        <div>
            <div class="rpt-kpi-label">Pending W/D</div>
            <div class="rpt-kpi-val"><?= number_format($stats['pending_withdrawals']) ?></div>
        </div>
    </div>
    <div class="rpt-kpi" style="--kc:#0EA5E9;">
        <div class="rpt-kpi-ic" style="background:#E0F2FE;">📋</div>
        <div>
            <div class="rpt-kpi-label">Total Tasks</div>
            <div class="rpt-kpi-val"><?= number_format($stats['total_tasks']) ?></div>
        </div>
    </div>
    <div class="rpt-kpi" style="--kc:#DB2777;">
        <div class="rpt-kpi-ic" style="background:#FCE7F3;">🔗</div>
        <div>
            <div class="rpt-kpi-label">Total Referrals</div>
            <div class="rpt-kpi-val"><?= number_format($stats['total_referrals']) ?></div>
        </div>
    </div>
</div>

<!-- ════ BODY: 2-col grid ════ -->
<div class="rpt-body">

    <!-- Left col: Earnings by Type -->
    <div style="display:flex;flex-direction:column;gap:16px;">
        <div class="rpt-table-card">
            <div class="rpt-table-head">
                <span class="rpt-head-ic">💵</span>
                <h2>Earnings by Type</h2>
            </div>
            <div class="rpt-table-wrap">
                <table class="rpt-table">
                    <thead>
                        <tr>
                            <th>Type</th>
                            <th>Count</th>
                            <th>Total</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($byType)): ?>
                        <tr><td colspan="3" style="text-align:center;padding:30px;color:var(--gray-400);">No earnings recorded.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($byType as $bt): ?>
                        <tr>
                            <td data-label="Type">
                                <span class="rpt-type-chip"><?= ucfirst(str_replace('_', ' ', $bt['type'])) ?></span>
                            </td>
                            <td data-label="Count" style="font-weight:600;"><?= number_format($bt['cnt']) ?></td>
                            <td data-label="Total" style="font-weight:700;color:var(--primary);"><?= format_amount($bt['total']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Registrations -->
        <div class="rpt-table-card">
            <div class="rpt-table-head">
                <span class="rpt-head-ic">📅</span>
                <h2>Registrations (Last 7 Days)</h2>
            </div>
            <div class="rpt-table-wrap">
                <table class="rpt-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Signups</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($registrations)): ?>
                        <tr><td colspan="2" style="text-align:center;padding:30px;color:var(--gray-400);">No registrations in the last 7 days.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($registrations as $r): ?>
                        <tr>
                            <td data-label="Date" style="font-weight:600;color:var(--gray-700);"><?= e($r['d']) ?></td>
                            <td data-label="Signups" style="font-weight:700;color:var(--primary);"><?= number_format($r['c']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Right col: Top Earners + Top Referrers -->
    <div style="display:flex;flex-direction:column;gap:16px;">
        <div class="rpt-table-card">
            <div class="rpt-table-head">
                <span class="rpt-head-ic">🏆</span>
                <h2>Top Earners</h2>
            </div>
            <div class="rpt-table-wrap">
                <table class="rpt-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Username</th>
                            <th>Total Earned</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($topEarners)): ?>
                        <tr><td colspan="3" style="text-align:center;padding:30px;color:var(--gray-400);">No data yet.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($topEarners as $i => $u): ?>
                        <tr>
                            <td data-label="Rank">
                                <?php if ($i === 0): ?>
                                    <span class="rpt-rank rpt-rank-1">🥇</span>
                                <?php elseif ($i === 1): ?>
                                    <span class="rpt-rank rpt-rank-2">🥈</span>
                                <?php elseif ($i === 2): ?>
                                    <span class="rpt-rank rpt-rank-3">🥉</span>
                                <?php else: ?>
                                    <span class="rpt-rank rpt-rank-n"><?= $i + 1 ?></span>
                                <?php endif; ?>
                            </td>
                            <td data-label="Username" style="font-weight:700;color:var(--gray-900);"><?= e($u['username']) ?></td>
                            <td data-label="Total Earned" style="font-weight:700;color:var(--primary);"><?= format_amount($u['total_earned']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="rpt-table-card">
            <div class="rpt-table-head">
                <span class="rpt-head-ic">🔗</span>
                <h2>Top Referrers</h2>
            </div>
            <div class="rpt-table-wrap">
                <table class="rpt-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Username</th>
                            <th>Referrals</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($topReferrers)): ?>
                        <tr><td colspan="3" style="text-align:center;padding:30px;color:var(--gray-400);">No referrals yet.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($topReferrers as $i => $u): ?>
                        <tr>
                            <td data-label="Rank">
                                <?php if ($i === 0): ?>
                                    <span class="rpt-rank rpt-rank-1">🥇</span>
                                <?php elseif ($i === 1): ?>
                                    <span class="rpt-rank rpt-rank-2">🥈</span>
                                <?php elseif ($i === 2): ?>
                                    <span class="rpt-rank rpt-rank-3">🥉</span>
                                <?php else: ?>
                                    <span class="rpt-rank rpt-rank-n"><?= $i + 1 ?></span>
                                <?php endif; ?>
                            </td>
                            <td data-label="Username" style="font-weight:700;color:var(--gray-900);"><?= e($u['username']) ?></td>
                            <td data-label="Referrals" style="font-weight:700;color:#DB2777;"><?= number_format($u['total_referrals']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>

<?php adminFooter(); ?>
