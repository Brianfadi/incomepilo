<?php
require_once '../core/bootstrap.php';
Session::start();
Auth::requireAdmin();
$db = Database::getInstance();

$actionSearch = trim($_GET['action'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 30;
$offset = ($page - 1) * $perPage;

$where = '1';
$whereParams = [];
if ($actionSearch !== '') {
    $where .= ' AND al.action LIKE ?';
    $whereParams[] = "%{$actionSearch}%";
}

$totalLogs = $db->count('audit_logs al', $where, $whereParams);
$totalPages = max(1, ceil($totalLogs / $perPage));

$sql = "SELECT al.*, u.username
        FROM audit_logs al
        LEFT JOIN users u ON al.user_id = u.id
        WHERE {$where} ORDER BY al.created_at DESC LIMIT {$perPage} OFFSET {$offset}";
$logs = $db->fetchAll($sql, $whereParams);

function audit_qs($override = []) {
    $params = ['action' => $_GET['action'] ?? '', 'page' => $_GET['page'] ?? 1];
    $params = array_merge($params, $override);
    $params = array_filter($params, function ($v) { return $v !== '' && $v !== null; });
    return http_build_query($params);
}

// Compute quick stats
$totalLogsAll  = $db->count('audit_logs');
$todayLogs     = $db->count('audit_logs', "DATE(created_at) = CURDATE()");
$uniqueUsers   = $db->fetch("SELECT COUNT(DISTINCT user_id) as c FROM audit_logs WHERE user_id IS NOT NULL")['c'] ?? 0;
$uniqueActions = $db->fetch("SELECT COUNT(DISTINCT action) as c FROM audit_logs")['c'] ?? 0;

require_once 'includes/layout.php';
adminHeader('Audit Logs', 'audit');
?>

<style>
/* ── Hero ─────────────────────────────────────────────────────────────── */
.al-hero {
    background: linear-gradient(135deg,#0F172A 0%,#1E293B 50%,#334155 100%);
    border-radius:16px; color:#fff; padding:22px 20px; margin-bottom:18px;
    display:flex; align-items:center; justify-content:space-between;
    gap:12px; flex-wrap:wrap; position:relative; overflow:hidden;
    box-shadow:0 14px 32px -12px rgba(15,23,42,.7);
}
.al-hero::before {
    content:''; position:absolute; inset:0; pointer-events:none;
    background:url("data:image/svg+xml,%3Csvg width='460' height='160' xmlns='http://www.w3.org/2000/svg'%3E%3Ccircle cx='420' cy='20' r='140' fill='rgba(255,255,255,0.04)'/%3E%3Ccircle cx='30' cy='155' r='90' fill='rgba(255,255,255,0.03)'/%3E%3C/svg%3E") no-repeat right center;
}
.al-hero-text { position:relative; flex:1; min-width:0; }
.al-hero h1   { font-size:20px; font-weight:800; margin:0 0 4px; letter-spacing:-.2px; }
.al-hero p    { opacity:.7; font-size:13px; margin:0; }
.al-hero-actions { position:relative; display:flex; gap:8px; flex-wrap:wrap; }
.al-btn-glass {
    background:rgba(255,255,255,.12); color:#fff; border:1px solid rgba(255,255,255,.25);
    font-weight:700; font-size:13px; padding:9px 18px; border-radius:9px;
    cursor:pointer; transition:.2s; text-decoration:none; display:inline-flex; align-items:center; gap:6px;
}
.al-btn-glass:hover { background:rgba(255,255,255,.22); color:#fff; }

/* ── Stats ───────────────────────────────────────────────────────────── */
.al-stats { display:grid; grid-template-columns:repeat(4,1fr); gap:14px; margin-bottom:18px; }
.al-stat {
    background:var(--card-bg); border-radius:14px; padding:16px 18px;
    box-shadow:var(--shadow); border-top:3px solid var(--s-color,#475569);
    display:flex; align-items:center; gap:12px;
    transition:transform .2s,box-shadow .2s; min-width:0;
}
.al-stat:hover { transform:translateY(-3px); box-shadow:var(--shadow-lg); }
.al-stat-ic { width:44px; height:44px; border-radius:11px; display:grid; place-items:center; font-size:18px; flex-shrink:0; }
.al-stat-label { font-size:10px; font-weight:700; color:var(--gray-500); text-transform:uppercase; letter-spacing:.6px; }
.al-stat-val   { font-size:24px; font-weight:800; color:var(--gray-900); line-height:1.1; }
@media(max-width:860px) { .al-stats { grid-template-columns:repeat(2,1fr); } }
@media(max-width:400px) { .al-stats { gap:10px; } .al-stat { padding:12px 14px; } .al-stat-val { font-size:20px; } }

/* ── Filter bar ──────────────────────────────────────────────────────── */
.al-filter {
    background:var(--card-bg); border-radius:14px; padding:14px 16px;
    box-shadow:var(--shadow); margin-bottom:18px;
    display:flex; align-items:center; gap:10px; flex-wrap:wrap;
}
.al-filter form { display:flex; align-items:center; gap:8px; flex:1; flex-wrap:wrap; min-width:0; }
.al-search {
    display:flex; align-items:center; gap:8px;
    background:var(--gray-50); border:2px solid var(--border); border-radius:10px;
    padding:9px 12px; flex:1; min-width:0; transition:all .2s;
}
.al-search:focus-within { background:#fff; border-color:#334155; box-shadow:0 0 0 3px rgba(51,65,85,.1); }
.al-search input { border:none; background:transparent; outline:none;
    font-size:14px; width:100%; min-width:0; color:var(--gray-700); font-family:inherit; }
.al-search input::placeholder { color:var(--gray-400); }
@media(max-width:540px) {
    .al-filter { flex-direction:column; align-items:stretch; }
    .al-filter form { width:100%; flex-direction:column; }
    .al-search { width:100%; }
}

/* ── Table card ──────────────────────────────────────────────────────── */
.al-table-card { background:var(--card-bg); border-radius:14px; box-shadow:var(--shadow); overflow:hidden; }
.al-table-head {
    padding:15px 20px; border-bottom:1px solid var(--border);
    display:flex; align-items:center; justify-content:space-between; gap:8px; flex-wrap:wrap;
}
.al-table-head h2 { font-size:15px; font-weight:700; color:var(--gray-800); }
.al-count { display:inline-flex; padding:2px 10px; background:var(--gray-100);
    color:var(--gray-500); font-size:12px; font-weight:700; border-radius:999px; margin-left:8px; }

/* ── Responsive table ────────────────────────────────────────────────── */
.al-table-wrap { overflow-x:auto; }
.al-table { width:100%; border-collapse:collapse; }
.al-table thead th {
    padding:10px 14px; font-size:10px; font-weight:700; text-transform:uppercase;
    letter-spacing:.6px; color:var(--gray-500); background:var(--gray-50);
    border-bottom:1px solid var(--border); white-space:nowrap;
}
.al-table tbody td { padding:12px 14px; font-size:13px; vertical-align:middle;
    border-bottom:1px solid var(--gray-100); }
.al-table tbody tr:last-child td { border-bottom:none; }
.al-table tbody tr { transition:background .15s; }
.al-table tbody tr:hover { background:#F8FAFC; }

/* user cell */
.al-user-cell { display:flex; align-items:center; gap:8px; }
.al-av {
    width:28px; height:28px; border-radius:50%; flex-shrink:0;
    display:grid; place-items:center; font-size:11px; font-weight:700; color:#fff;
    background:linear-gradient(135deg,#475569,#334155);
}
.al-av-admin { background:linear-gradient(135deg,#4F46E5,#7C3AED); }

/* action chip — color coded by action prefix */
.al-action-chip {
    display:inline-flex; align-items:center; gap:4px; padding:3px 9px;
    border-radius:999px; font-size:11px; font-weight:700; white-space:nowrap;
    font-family:'SF Mono','Consolas',monospace; letter-spacing:.2px;
}
.al-chip-login    { background:#DBEAFE; color:#1D4ED8; }
.al-chip-add      { background:#DCFCE7; color:#15803D; }
.al-chip-create   { background:#DCFCE7; color:#15803D; }
.al-chip-edit     { background:#FEF3C7; color:#B45309; }
.al-chip-update   { background:#FEF3C7; color:#B45309; }
.al-chip-delete   { background:#FEE2E2; color:#B91C1C; }
.al-chip-approve  { background:#DCFCE7; color:#15803D; }
.al-chip-reject   { background:#FEE2E2; color:#B91C1C; }
.al-chip-ban      { background:#FEE2E2; color:#B91C1C; }
.al-chip-suspend  { background:#FEF3C7; color:#B45309; }
.al-chip-activate { background:#DCFCE7; color:#15803D; }
.al-chip-pay      { background:#DBEAFE; color:#1D4ED8; }
.al-chip-default  { background:var(--gray-100); color:var(--gray-600); }

/* details cell */
.al-details { font-size:12px; color:var(--gray-600); max-width:280px;
    white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }

/* empty state */
.al-empty { text-align:center; padding:48px 20px; color:var(--gray-400); }
.al-empty-ic { font-size:42px; display:block; margin-bottom:10px; }

/* mobile card-flip */
@media(max-width:680px) {
    .al-table-wrap { overflow-x:visible; }
    .al-table { display:block; }
    .al-table thead { display:none; }
    .al-table tbody { display:block; }
    .al-table tbody tr {
        display:block; margin:0 0 10px;
        border:1px solid var(--border); border-radius:12px;
        background:var(--card-bg); overflow:hidden;
    }
    .al-table tbody td {
        display:flex; justify-content:space-between; align-items:center;
        padding:10px 14px; border-bottom:1px solid var(--gray-100) !important; gap:8px;
        font-size:13px;
    }
    .al-table tbody td:last-child { border-bottom:none !important; }
    .al-table tbody td::before {
        content:attr(data-label); font-size:10px; font-weight:700;
        text-transform:uppercase; letter-spacing:.4px; color:var(--gray-400);
        flex-shrink:0; white-space:nowrap;
    }
    .al-details { max-width:200px; }
}

/* ── Pagination ──────────────────────────────────────────────────────── */
.al-pages { display:flex; gap:5px; flex-wrap:wrap; padding:16px 20px; border-top:1px solid var(--border); }
.al-pg {
    display:inline-flex; align-items:center; justify-content:center;
    min-width:34px; height:34px; padding:0 10px; border-radius:8px;
    font-size:13px; font-weight:600; color:var(--gray-600);
    background:var(--card-bg); border:1px solid var(--border);
    text-decoration:none; transition:all .2s;
}
.al-pg:hover { border-color:#334155; color:#334155; background:#F1F5F9; }
.al-pg-active {
    background:linear-gradient(135deg,#1E293B,#334155); color:#fff;
    border-color:transparent; box-shadow:0 4px 12px -3px rgba(30,41,59,.5);
}
.al-pg-active:hover { background:linear-gradient(135deg,#0F172A,#1E293B); color:#fff; }
.al-pg-dots { color:var(--gray-400); padding:0 4px; line-height:34px; }
</style>

<!-- ════ HERO ════ -->
<div class="al-hero">
    <div class="al-hero-text">
        <h1>🛡️ Audit Logs</h1>
        <p><?= number_format($totalLogsAll) ?> total events recorded &mdash; full activity trail for your platform.</p>
    </div>
    <div class="al-hero-actions">
        <a href="audit.php" class="al-btn-glass">🔄 Refresh</a>
    </div>
</div>

<!-- ════ STATS ════ -->
<div class="al-stats">
    <div class="al-stat" style="--s-color:#475569;">
        <div class="al-stat-ic" style="background:#F1F5F9;">📋</div>
        <div>
            <div class="al-stat-label">Total Events</div>
            <div class="al-stat-val"><?= number_format($totalLogsAll) ?></div>
        </div>
    </div>
    <div class="al-stat" style="--s-color:#4F46E5;">
        <div class="al-stat-ic" style="background:#EDE9FE;">📅</div>
        <div>
            <div class="al-stat-label">Today</div>
            <div class="al-stat-val"><?= number_format($todayLogs) ?></div>
        </div>
    </div>
    <div class="al-stat" style="--s-color:#0EA5E9;">
        <div class="al-stat-ic" style="background:#E0F2FE;">👤</div>
        <div>
            <div class="al-stat-label">Unique Users</div>
            <div class="al-stat-val"><?= number_format($uniqueUsers) ?></div>
        </div>
    </div>
    <div class="al-stat" style="--s-color:#10B981;">
        <div class="al-stat-ic" style="background:#DCFCE7;">⚡</div>
        <div>
            <div class="al-stat-label">Action Types</div>
            <div class="al-stat-val"><?= number_format($uniqueActions) ?></div>
        </div>
    </div>
</div>

<!-- ════ FILTER BAR ════ -->
<div class="al-filter">
    <form method="GET">
        <div class="al-search">
            <span style="font-size:14px;opacity:.45;flex-shrink:0;">🔍</span>
            <input type="text" name="action" placeholder="Search by action (e.g. login, delete…)"
                   value="<?= e($actionSearch) ?>" autocomplete="off">
        </div>
        <button type="submit" class="btn btn-sm" style="background:#1E293B;color:#fff;border:none;font-weight:700;">Search</button>
        <?php if ($actionSearch !== ''): ?>
            <a href="audit.php" class="btn btn-outline btn-sm">✕ Reset</a>
        <?php endif; ?>
    </form>
    <?php if ($actionSearch !== ''): ?>
        <span style="font-size:12px;color:var(--gray-500);">
            Showing <?= number_format($totalLogs) ?> result<?= $totalLogs !== 1 ? 's' : '' ?> for "<strong><?= e($actionSearch) ?></strong>"
        </span>
    <?php endif; ?>
</div>

<!-- ════ TABLE CARD ════ -->
<div class="al-table-card">
    <div class="al-table-head">
        <h2>Audit Logs <span class="al-count"><?= number_format($totalLogs) ?></span></h2>
        <span style="font-size:12px;color:var(--gray-400);">
            Page <?= $page ?> of <?= $totalPages ?>
        </span>
    </div>
    <div class="al-table-wrap">
        <table class="al-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>User</th>
                    <th>Action</th>
                    <th>Details</th>
                    <th>IP Address</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($logs)): ?>
                <tr><td colspan="6" style="border:none;">
                    <div class="al-empty">
                        <span class="al-empty-ic">🛡️</span>
                        <p>No audit logs found<?= $actionSearch ? ' matching "'.e($actionSearch).'"' : '' ?>.</p>
                    </div>
                </td></tr>
            <?php endif; ?>
            <?php foreach ($logs as $l):
                // Determine chip color from action prefix
                $actionLower = strtolower($l['action']);
                $chipClass = 'al-chip-default';
                foreach (['login','add','create','edit','update','delete','approve','reject','ban','suspend','activate','pay'] as $prefix) {
                    if (str_contains($actionLower, $prefix)) {
                        $chipClass = 'al-chip-' . $prefix;
                        break;
                    }
                }
                $isAdmin = str_contains($actionLower, 'admin');
            ?>
                <tr>
                    <td data-label="ID" style="color:var(--gray-400);font-size:12px;"><?= (int)$l['id'] ?></td>
                    <td data-label="User">
                        <?php if ($l['username']): ?>
                        <div class="al-user-cell">
                            <div class="al-av <?= $isAdmin ? 'al-av-admin' : '' ?>">
                                <?= strtoupper(substr($l['username'],0,1)) ?>
                            </div>
                            <span style="font-weight:600;color:var(--gray-800);"><?= e($l['username']) ?></span>
                        </div>
                        <?php else: ?>
                            <span style="color:var(--gray-400);font-size:12px;font-style:italic;">System</span>
                        <?php endif; ?>
                    </td>
                    <td data-label="Action">
                        <span class="al-action-chip <?= $chipClass ?>">
                            <?= e($l['action']) ?>
                        </span>
                    </td>
                    <td data-label="Details">
                        <div class="al-details" title="<?= e($l['details']) ?>">
                            <?= e($l['details']) ?>
                        </div>
                    </td>
                    <td data-label="IP" style="font-size:12px;color:var(--gray-500);font-family:'SF Mono','Consolas',monospace;">
                        <?= e($l['ip_address'] ?? '—') ?>
                    </td>
                    <td data-label="Date" style="font-size:12px;color:var(--gray-500);white-space:nowrap;">
                        <?= time_ago($l['created_at']) ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if ($totalPages > 1): ?>
    <div class="al-pages">
        <?php if ($page > 1): ?>
            <a href="audit.php?<?= e(audit_qs(['page'=>$page-1])) ?>" class="al-pg">‹ Prev</a>
        <?php endif; ?>
        <?php
        $start = max(1, $page-2);
        $end   = min($totalPages, $page+2);
        if ($start > 1): ?>
            <a href="audit.php?<?= e(audit_qs(['page'=>1])) ?>" class="al-pg">1</a>
            <?php if ($start > 2): ?><span class="al-pg-dots">…</span><?php endif; ?>
        <?php endif; ?>
        <?php for ($i = $start; $i <= $end; $i++): ?>
            <a href="audit.php?<?= e(audit_qs(['page'=>$i])) ?>"
               class="al-pg <?= $i===$page ? 'al-pg-active' : '' ?>"><?= $i ?></a>
        <?php endfor; ?>
        <?php if ($end < $totalPages): ?>
            <?php if ($end < $totalPages-1): ?><span class="al-pg-dots">…</span><?php endif; ?>
            <a href="audit.php?<?= e(audit_qs(['page'=>$totalPages])) ?>" class="al-pg"><?= $totalPages ?></a>
        <?php endif; ?>
        <?php if ($page < $totalPages): ?>
            <a href="audit.php?<?= e(audit_qs(['page'=>$page+1])) ?>" class="al-pg">Next ›</a>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>

<?php adminFooter(); ?>
