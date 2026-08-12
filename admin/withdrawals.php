<?php
require_once '../core/bootstrap.php';
Session::start();
Auth::requireAdmin();
$db = Database::getInstance();

$statusFilter = $_GET['status'] ?? '';
$search = trim($_GET['search'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;
$offset = ($page - 1) * $perPage;

$where = '1';
$whereParams = [];
if ($statusFilter !== '') {
    $where .= ' AND w.status = ?';
    $whereParams[] = $statusFilter;
}
if ($search !== '') {
    $where .= ' AND u.username LIKE ?';
    $whereParams[] = "%{$search}%";
}

$totalW = $db->count('withdrawals w JOIN users u ON w.user_id = u.id', $where, $whereParams);
$totalPages = max(1, ceil($totalW / $perPage));

$sql = "SELECT w.*, u.username
        FROM withdrawals w
        JOIN users u ON w.user_id = u.id
        WHERE {$where} ORDER BY w.created_at DESC LIMIT {$perPage} OFFSET {$offset}";
$withdrawals = $db->fetchAll($sql, $whereParams);

function wd_qs($override = []) {
    $params = ['status' => $_GET['status'] ?? '', 'search' => $_GET['search'] ?? '', 'page' => $_GET['page'] ?? 1];
    $params = array_merge($params, $override);
    $params = array_filter($params, function ($v) { return $v !== '' && $v !== null; });
    return http_build_query($params);
}

function wd_badge($status) {
    return match ($status) {
        'approved' => 'success',
        'rejected' => 'danger',
        'paid'     => 'info',
        default    => 'warning',
    };
}

if (is_post() && CSRF::verify($_POST[CSRF_TOKEN_NAME] ?? '')) {
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    $w = $db->fetch("SELECT * FROM withdrawals WHERE id = ?", [$id]);

    if ($w && in_array($action, ['approve', 'reject', 'paid'])) {
        if ($action === 'approve') {
            $db->update('withdrawals', ['status' => 'approved'], 'id = ?', [$id]);
            Logger::log(Auth::id(), 'admin_approve_withdrawal', "Approved withdrawal #{$id} for user {$w['user_id']}");
            flash('success', "Withdrawal #{$id} approved.");
        } elseif ($action === 'reject') {
            $db->update('withdrawals', ['status' => 'rejected', 'admin_note' => $_POST['admin_note'] ?? ''], 'id = ?', [$id]);
            Wallet::credit($w['user_id'], $w['amount'], 'adjustment', 'Withdrawal rejected refund', 'main');
            Notification::create($w['user_id'], 'Withdrawal Rejected', 'Your withdrawal of ' . format_amount($w['amount']) . ' was rejected and refunded to your balance.', 'warning');
            Logger::log(Auth::id(), 'admin_reject_withdrawal', "Rejected withdrawal #{$id} and refunded user {$w['user_id']}");
            flash('success', "Withdrawal #{$id} rejected and refunded.");
        } elseif ($action === 'paid') {
            $db->update('withdrawals', [
                'status'       => 'paid',
                'processed_by' => Auth::id(),
                'processed_at' => date('Y-m-d H:i:s'),
                'admin_note'   => $_POST['admin_note'] ?? '',
            ], 'id = ?', [$id]);
            Notification::create($w['user_id'], 'Withdrawal Paid', 'Your withdrawal of ' . format_amount($w['net_amount']) . ' has been paid.', 'success');
            Logger::log(Auth::id(), 'admin_pay_withdrawal', "Marked withdrawal #{$id} as paid for user {$w['user_id']}");
            flash('success', "Withdrawal #{$id} marked as paid.");
        }
    }
    redirect('withdrawals.php?' . wd_qs());
}

$pendingCount  = $db->count('withdrawals', "status = 'pending'");
$approvedCount = $db->count('withdrawals', "status = 'approved'");
$paidCount     = $db->count('withdrawals', "status = 'paid'");
$totalPaidAmt  = $db->fetch("SELECT COALESCE(SUM(net_amount),0) as t FROM withdrawals WHERE status='paid'")['t'];

$csrfInput = CSRF::field();
require_once 'includes/layout.php';
adminHeader('Withdrawal Management', 'withdrawals');
?>

<style>
/* ── Hero ─────────────────────────────────────────────────────────────── */
.wd-hero {
    background: linear-gradient(135deg,#4F46E5 0%,#7C3AED 40%,#F59E0B 100%);
    border-radius:16px; color:#fff; padding:22px 20px; margin-bottom:18px;
    display:flex; align-items:center; justify-content:space-between;
    gap:12px; flex-wrap:wrap; position:relative; overflow:hidden;
    box-shadow:0 14px 32px -12px rgba(79,70,229,.55);
}
.wd-hero::before {
    content:''; position:absolute; inset:0; pointer-events:none;
    background:url("data:image/svg+xml,%3Csvg width='420' height='160' xmlns='http://www.w3.org/2000/svg'%3E%3Ccircle cx='390' cy='15' r='130' fill='rgba(255,255,255,0.07)'/%3E%3Ccircle cx='30' cy='155' r='90' fill='rgba(255,255,255,0.05)'/%3E%3C/svg%3E") no-repeat right center;
}
.wd-hero-text { position:relative; flex:1; min-width:0; }
.wd-hero h1   { font-size:20px; font-weight:800; margin:0 0 4px; }
.wd-hero p    { opacity:.85; font-size:13px; margin:0; }
.wd-hero-actions { display:flex; gap:8px; flex-wrap:wrap; position:relative; }

/* ── Stats ───────────────────────────────────────────────────────────── */
.wd-stats { display:grid; grid-template-columns:repeat(4,1fr); gap:14px; margin-bottom:18px; }
.wd-stat {
    background:var(--card-bg); border-radius:14px; padding:16px 18px;
    box-shadow:var(--shadow); border-top:3px solid var(--s-color,#F59E0B);
    display:flex; align-items:center; gap:12px;
    transition:transform .2s,box-shadow .2s; min-width:0;
}
.wd-stat:hover { transform:translateY(-3px); box-shadow:var(--shadow-lg); }
.wd-stat-ic { width:44px; height:44px; border-radius:11px; display:grid; place-items:center; font-size:18px; flex-shrink:0; }
.wd-stat-label { font-size:10px; font-weight:700; color:var(--gray-500); text-transform:uppercase; letter-spacing:.6px; }
.wd-stat-val   { font-size:22px; font-weight:800; color:var(--gray-900); line-height:1.1; }
@media(max-width:860px) { .wd-stats { grid-template-columns:repeat(2,1fr); } }
@media(max-width:400px) { .wd-stats { gap:10px; } .wd-stat { padding:12px 14px; } .wd-stat-val { font-size:18px; } }

/* ── Filter bar ──────────────────────────────────────────────────────── */
.wd-filter {
    background:var(--card-bg); border-radius:14px; padding:14px 16px;
    box-shadow:var(--shadow); margin-bottom:18px;
    display:flex; align-items:center; gap:10px; flex-wrap:wrap;
}
.wd-filter form { display:flex; align-items:center; gap:8px; flex:1; flex-wrap:wrap; min-width:0; }
.wd-search {
    padding:9px 12px; border:2px solid var(--border); border-radius:10px;
    font-size:13px; color:var(--gray-700); font-family:inherit;
    background:var(--white); transition:all .2s; min-width:160px; flex:1;
}
.wd-search:focus { outline:none; border-color:#4F46E5; box-shadow:0 0 0 3px rgba(79,70,229,.1); }
.wd-select {
    padding:9px 32px 9px 12px; border:2px solid var(--border); border-radius:10px;
    font-size:13px; font-weight:600; color:var(--gray-700); background:var(--white);
    appearance:none; cursor:pointer; font-family:inherit; transition:all .2s; min-width:130px;
    background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='18' height='18' viewBox='0 0 24 24' fill='none' stroke='%2364748b' stroke-width='2'%3E%3Cpath d='M6 9l6 6 6-6'/%3E%3C/svg%3E");
    background-repeat:no-repeat; background-position:right 8px center;
}
.wd-select:focus { outline:none; border-color:#4F46E5; }
@media(max-width:580px) {
    .wd-filter { flex-direction:column; align-items:stretch; }
    .wd-filter form { width:100%; flex-direction:column; }
    .wd-search,.wd-select { width:100%; }
}

/* ── Table card ──────────────────────────────────────────────────────── */
.wd-table-card { background:var(--card-bg); border-radius:14px; box-shadow:var(--shadow); overflow:hidden; }
.wd-table-head {
    padding:15px 20px; border-bottom:1px solid var(--border);
    display:flex; align-items:center; justify-content:space-between; gap:8px; flex-wrap:wrap;
}
.wd-table-head h2 { font-size:15px; font-weight:700; color:var(--gray-800); }
.wd-count { display:inline-flex; padding:2px 10px; background:var(--gray-100);
    color:var(--gray-500); font-size:12px; font-weight:700; border-radius:999px; margin-left:8px; }

/* ── Responsive table ────────────────────────────────────────────────── */
.wd-table-wrap { overflow-x:auto; }
.wd-table { width:100%; border-collapse:collapse; }
.wd-table thead th {
    padding:10px 14px; font-size:10px; font-weight:700; text-transform:uppercase;
    letter-spacing:.6px; color:var(--gray-500); background:var(--gray-50);
    border-bottom:1px solid var(--border); white-space:nowrap;
}
.wd-table tbody td { padding:12px 14px; font-size:13px; vertical-align:middle;
    border-bottom:1px solid var(--gray-100); }
.wd-table tbody tr:last-child td { border-bottom:none; }
.wd-table tbody tr { transition:background .15s; }
.wd-table tbody tr:hover { background:var(--gray-50); }

/* Status chips */
.wd-chip { display:inline-flex; align-items:center; padding:3px 10px;
    border-radius:999px; font-size:11px; font-weight:700; }
.wd-chip-pending  { background:#FEF3C7; color:#D97706; }
.wd-chip-approved { background:#DCFCE7; color:#16A34A; }
.wd-chip-rejected { background:#FEE2E2; color:#DC2626; }
.wd-chip-paid     { background:#DBEAFE; color:#2563EB; }

/* Action buttons */
.wd-acts { display:flex; align-items:center; gap:5px; }
.wd-btn {
    width:32px; height:32px; border-radius:8px; border:none; background:var(--gray-100);
    color:var(--gray-600); font-size:15px; cursor:pointer; display:grid;
    place-items:center; transition:all .18s; text-decoration:none; line-height:1;
}
.wd-btn:hover { transform:translateY(-1px); }
.wd-btn-approve:hover { background:#DCFCE7; color:#16A34A; }
.wd-btn-reject:hover  { background:#FEE2E2; color:#DC2626; }
.wd-btn-paid:hover    { background:#DBEAFE; color:#2563EB; }

/* Payment details mini list */
.wd-details { font-size:11px; color:var(--gray-600); line-height:1.6; max-width:160px; }
.wd-details strong { color:var(--gray-800); }

/* ── Pagination ──────────────────────────────────────────────────────── */
.wd-pages { display:flex; gap:5px; flex-wrap:wrap; padding:16px 20px; border-top:1px solid var(--border); }
.wd-pg {
    display:inline-flex; align-items:center; justify-content:center;
    min-width:34px; height:34px; padding:0 10px; border-radius:8px;
    font-size:13px; font-weight:600; color:var(--gray-600);
    background:var(--card-bg); border:1px solid var(--border);
    text-decoration:none; transition:all .2s;
}
.wd-pg:hover { border-color:#4F46E5; color:#4F46E5; background:#F5F3FF; }
.wd-pg-active {
    background:linear-gradient(135deg,#4F46E5,#7C3AED); color:#fff;
    border-color:transparent; box-shadow:0 4px 12px -3px rgba(79,70,229,.5);
}
.wd-pg-active:hover { background:linear-gradient(135deg,#4338CA,#6D28D9); color:#fff; }

/* Mobile card-flip */
@media(max-width:680px) {
    .wd-table-wrap { overflow-x:visible; }
    .wd-table { display:block; }
    .wd-table thead { display:none; }
    .wd-table tbody { display:block; }
    .wd-table tbody tr {
        display:block; margin:0 0 10px;
        border:1px solid var(--border); border-radius:12px;
        background:var(--card-bg); overflow:hidden;
    }
    .wd-table tbody td {
        display:flex; justify-content:space-between; align-items:center;
        padding:10px 14px; border-bottom:1px solid var(--gray-100) !important; gap:8px;
    }
    .wd-table tbody td:last-child { border-bottom:none !important; }
    .wd-table tbody td::before {
        content:attr(data-label); font-size:10px; font-weight:700;
        text-transform:uppercase; letter-spacing:.4px; color:var(--gray-400);
        flex-shrink:0; white-space:nowrap;
    }
    .wd-details { max-width:180px; }
}
</style>

<!-- ════ HERO ════ -->
<div class="wd-hero">
    <div class="wd-hero-text">
        <h1>💰 Withdrawal Management</h1>
        <p><?= number_format($totalW) ?> withdrawals &mdash; review, approve, and pay out user requests.</p>
    </div>
</div>

<!-- ════ STATS ════ -->
<div class="wd-stats">
    <div class="wd-stat" style="--s-color:#F59E0B;">
        <div class="wd-stat-ic" style="background:#FEF3C7;">⏳</div>
        <div>
            <div class="wd-stat-label">Pending</div>
            <div class="wd-stat-val"><?= number_format($pendingCount) ?></div>
        </div>
    </div>
    <div class="wd-stat" style="--s-color:#10B981;">
        <div class="wd-stat-ic" style="background:#DCFCE7;">✅</div>
        <div>
            <div class="wd-stat-label">Approved</div>
            <div class="wd-stat-val"><?= number_format($approvedCount) ?></div>
        </div>
    </div>
    <div class="wd-stat" style="--s-color:#6366F1;">
        <div class="wd-stat-ic" style="background:#EDE9FE;">💳</div>
        <div>
            <div class="wd-stat-label">Paid Out</div>
            <div class="wd-stat-val"><?= number_format($paidCount) ?></div>
        </div>
    </div>
    <div class="wd-stat" style="--s-color:#0EA5E9;">
        <div class="wd-stat-ic" style="background:#E0F2FE;">💵</div>
        <div>
            <div class="wd-stat-label">Total Paid Amt</div>
            <div class="wd-stat-val"><?= format_amount($totalPaidAmt) ?></div>
        </div>
    </div>
</div>

<!-- ════ FILTER BAR ════ -->
<div class="wd-filter">
    <form method="GET">
        <input type="text" name="search" class="wd-search" placeholder="🔍 Search username…" value="<?= e($search) ?>">
        <select name="status" class="wd-select">
            <option value="">All Status</option>
            <option value="pending"  <?= $statusFilter === 'pending'  ? 'selected' : '' ?>>⏳ Pending</option>
            <option value="approved" <?= $statusFilter === 'approved' ? 'selected' : '' ?>>✅ Approved</option>
            <option value="rejected" <?= $statusFilter === 'rejected' ? 'selected' : '' ?>>❌ Rejected</option>
            <option value="paid"     <?= $statusFilter === 'paid'     ? 'selected' : '' ?>>💳 Paid</option>
        </select>
        <button type="submit" class="btn btn-primary btn-sm">Filter</button>
        <?php if ($statusFilter !== '' || $search !== ''): ?>
            <a href="withdrawals.php" class="btn btn-outline btn-sm">✕ Reset</a>
        <?php endif; ?>
    </form>
</div>

<!-- ════ TABLE CARD ════ -->
<div class="wd-table-card">
    <div class="wd-table-head">
        <h2>Withdrawals <span class="wd-count"><?= number_format($totalW) ?></span></h2>
    </div>
    <div class="wd-table-wrap">
        <table class="wd-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>User</th>
                    <th>Amount</th>
                    <th>Fee</th>
                    <th>Net</th>
                    <th>Method</th>
                    <th>Details</th>
                    <th>Status</th>
                    <th>Date</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($withdrawals)): ?>
                <tr><td colspan="10" style="border:none;text-align:center;padding:40px 20px;color:var(--gray-400);">
                    💸 No withdrawals found.
                </td></tr>
            <?php endif; ?>
            <?php foreach ($withdrawals as $w):
                $details = json_decode($w['payment_details'] ?? '{}', true) ?: [];
            ?>
                <tr>
                    <td data-label="ID" style="color:var(--gray-400);font-size:12px;">#<?= (int)$w['id'] ?></td>
                    <td data-label="User" style="font-weight:700;color:var(--gray-900);"><?= e($w['username']) ?></td>
                    <td data-label="Amount" style="font-weight:700;"><?= format_amount($w['amount']) ?></td>
                    <td data-label="Fee" style="color:var(--gray-500);"><?= format_amount($w['fee']) ?></td>
                    <td data-label="Net" style="font-weight:800;color:var(--primary);"><?= format_amount($w['net_amount']) ?></td>
                    <td data-label="Method">
                        <span style="font-size:11px;font-weight:700;padding:3px 8px;background:var(--gray-100);border-radius:6px;color:var(--gray-700);">
                            <?= e(strtoupper(str_replace('_', ' ', $w['payment_method']))) ?>
                        </span>
                    </td>
                    <td data-label="Details">
                        <div class="wd-details">
                            <?php foreach ($details as $k => $v): ?>
                                <div><strong><?= e(ucwords(str_replace('_', ' ', $k))) ?>:</strong> <?= e($v) ?></div>
                            <?php endforeach; ?>
                        </div>
                    </td>
                    <td data-label="Status">
                        <span class="wd-chip wd-chip-<?= $w['status'] ?>"><?= ucfirst($w['status']) ?></span>
                    </td>
                    <td data-label="Date" style="font-size:12px;color:var(--gray-500);white-space:nowrap;">
                        <?= time_ago($w['created_at']) ?>
                    </td>
                    <td data-label="Actions">
                        <?php if ($w['status'] === 'pending'): ?>
                            <div class="wd-acts">
                                <form method="POST" style="display:inline-flex;">
                                    <?= $csrfInput ?>
                                    <input type="hidden" name="id" value="<?= (int)$w['id'] ?>">
                                    <button type="submit" name="action" value="approve"
                                        class="wd-btn wd-btn-approve" title="Approve">✓</button>
                                </form>
                                <form method="POST" style="display:inline-flex;">
                                    <?= $csrfInput ?>
                                    <input type="hidden" name="id" value="<?= (int)$w['id'] ?>">
                                    <button type="submit" name="action" value="reject"
                                        class="wd-btn wd-btn-reject" title="Reject &amp; Refund"
                                        onclick="return confirm('Reject and refund this withdrawal?')">✕</button>
                                </form>
                                <form method="POST" style="display:inline-flex;">
                                    <?= $csrfInput ?>
                                    <input type="hidden" name="id" value="<?= (int)$w['id'] ?>">
                                    <button type="submit" name="action" value="paid"
                                        class="wd-btn wd-btn-paid" title="Mark Paid">💳</button>
                                </form>
                            </div>
                        <?php elseif ($w['status'] === 'approved'): ?>
                            <form method="POST" style="display:inline-flex;">
                                <?= $csrfInput ?>
                                <input type="hidden" name="id" value="<?= (int)$w['id'] ?>">
                                <button type="submit" name="action" value="paid"
                                    class="wd-btn wd-btn-paid" title="Mark Paid">💳</button>
                            </form>
                        <?php else: ?>
                            <span style="color:var(--gray-400);font-size:12px;"><?= e($w['admin_note'] ?: '—') ?></span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if ($totalPages > 1): ?>
    <div class="wd-pages">
        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <a href="withdrawals.php?<?= e(wd_qs(['page' => $i])) ?>"
               class="wd-pg <?= $i === $page ? 'wd-pg-active' : '' ?>"><?= $i ?></a>
        <?php endfor; ?>
    </div>
    <?php endif; ?>
</div>

<?php adminFooter(); ?>
