<?php
require_once '../core/bootstrap.php';
Session::start();
Auth::requireAdmin();
$db = Database::getInstance();

$statusFilter = $_GET['status'] ?? '';
$where = '1';
$whereParams = [];
if ($statusFilter !== '') {
    $where .= ' AND status = ?';
    $whereParams[] = $statusFilter;
}

$links = $db->fetchAll("SELECT * FROM shortlinks WHERE {$where} ORDER BY created_at DESC", $whereParams);

$editLink = null;
if (isset($_GET['edit'])) {
    $editLink = $db->fetch("SELECT * FROM shortlinks WHERE id = ?", [(int)$_GET['edit']]);
}

function sl_qs($override = []) {
    $params = ['status' => $_GET['status'] ?? ''];
    $params = array_merge($params, $override);
    $params = array_filter($params, function ($v) { return $v !== '' && $v !== null; });
    return http_build_query($params);
}

if (is_post() && CSRF::verify($_POST[CSRF_TOKEN_NAME] ?? '')) {
    $action = $_POST['action'] ?? '';

    if ($action === 'add' || $action === 'edit') {
        $data = [
            'title'            => trim($_POST['title'] ?? ''),
            'url'              => trim($_POST['url'] ?? ''),
            'destination_url'  => trim($_POST['destination_url'] ?? ''),
            'reward'           => (float)($_POST['reward'] ?? 0),
            'wait_time'        => (int)($_POST['wait_time'] ?? 0),
            'max_clicks'       => (int)($_POST['max_clicks'] ?? 0),
            'status'           => $_POST['status'] ?? 'active',
        ];
        if ($data['title'] === '' || $data['url'] === '') {
            flash('error', 'Title and URL are required.');
        } else {
            if ($action === 'add') {
                $db->insert('shortlinks', $data);
                flash('success', 'Shortlink created successfully.');
                Logger::log(Auth::id(), 'admin_add_shortlink', "Created shortlink {$data['title']}");
            } else {
                $id = (int)$_POST['id'];
                $db->update('shortlinks', $data, 'id = ?', [$id]);
                flash('success', 'Shortlink updated successfully.');
                Logger::log(Auth::id(), 'admin_edit_shortlink', "Updated shortlink #{$id}");
            }
        }
        redirect('shortlinks.php?' . sl_qs());
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $db->delete('shortlinks', 'id = ?', [$id]);
        flash('success', 'Shortlink deleted.');
        Logger::log(Auth::id(), 'admin_delete_shortlink', "Deleted shortlink #{$id}");
        redirect('shortlinks.php?' . sl_qs());
    }
}

$csrfInput = CSRF::field();

// Compute stats
$totalLinks  = count($links);
$activeLinks = 0; $inactiveLinks = 0; $totalClicks = 0;
foreach ($links as $l) {
    if ($l['status'] === 'active') $activeLinks++;
    else $inactiveLinks++;
    $totalClicks += (int)($l['current_clicks'] ?? 0);
}

require_once 'includes/layout.php';
adminHeader('Shortlink Management', 'shortlinks');
?>

<style>
/* ── Hero ─────────────────────────────────────────────────────────────── */
.sl-hero {
    background: linear-gradient(135deg,#0EA5E9 0%,#6366F1 60%,#4F46E5 100%);
    border-radius:16px; color:#fff; padding:22px 20px; margin-bottom:18px;
    display:flex; align-items:center; justify-content:space-between;
    gap:12px; flex-wrap:wrap; position:relative; overflow:hidden;
    box-shadow:0 14px 32px -12px rgba(14,165,233,.5);
}
.sl-hero::before {
    content:''; position:absolute; inset:0; pointer-events:none;
    background:url("data:image/svg+xml,%3Csvg width='420' height='160' xmlns='http://www.w3.org/2000/svg'%3E%3Ccircle cx='380' cy='20' r='120' fill='rgba(255,255,255,0.07)'/%3E%3Ccircle cx='40' cy='150' r='80' fill='rgba(255,255,255,0.05)'/%3E%3C/svg%3E") no-repeat right center;
}
.sl-hero-text { position:relative; flex:1; min-width:0; }
.sl-hero h1   { font-size:20px; font-weight:800; margin:0 0 4px; }
.sl-hero p    { opacity:.85; font-size:13px; margin:0; }
.sl-hero-actions { display:flex; gap:8px; flex-wrap:wrap; position:relative; }
.btn-white { background:#fff; color:#4F46E5; border:none; font-weight:700; font-size:13px; padding:9px 18px; border-radius:9px; cursor:pointer; transition:.2s; }
.btn-white:hover { background:#f0efff; transform:translateY(-1px); }
.btn-glass { background:rgba(255,255,255,.18); color:#fff; border:1px solid rgba(255,255,255,.35); font-weight:700; font-size:13px; padding:9px 18px; border-radius:9px; cursor:pointer; transition:.2s; text-decoration:none; display:inline-flex; align-items:center; }
.btn-glass:hover { background:rgba(255,255,255,.28); }

/* ── Stats ───────────────────────────────────────────────────────────── */
.sl-stats { display:grid; grid-template-columns:repeat(4,1fr); gap:14px; margin-bottom:18px; }
.sl-stat {
    background:var(--card-bg); border-radius:14px; padding:16px 18px;
    box-shadow:var(--shadow); border-top:3px solid var(--s-color,#6366F1);
    display:flex; align-items:center; gap:12px;
    transition:transform .2s,box-shadow .2s; min-width:0;
}
.sl-stat:hover { transform:translateY(-3px); box-shadow:var(--shadow-lg); }
.sl-stat-ic { width:44px; height:44px; border-radius:11px; display:grid; place-items:center; font-size:18px; flex-shrink:0; }
.sl-stat-label { font-size:10px; font-weight:700; color:var(--gray-500); text-transform:uppercase; letter-spacing:.6px; }
.sl-stat-val   { font-size:24px; font-weight:800; color:var(--gray-900); line-height:1.1; }
@media(max-width:860px) { .sl-stats { grid-template-columns:repeat(2,1fr); } }
@media(max-width:400px) { .sl-stats { gap:10px; } .sl-stat { padding:12px 14px; } .sl-stat-val { font-size:20px; } }

/* ── Filter bar ──────────────────────────────────────────────────────── */
.sl-filter {
    background:var(--card-bg); border-radius:14px; padding:14px 16px;
    box-shadow:var(--shadow); margin-bottom:18px;
    display:flex; align-items:center; gap:10px; flex-wrap:wrap;
}
.sl-filter form { display:flex; align-items:center; gap:8px; flex:1; flex-wrap:wrap; min-width:0; }
.sl-select {
    padding:9px 32px 9px 12px; border:2px solid var(--border); border-radius:10px;
    font-size:13px; font-weight:600; color:var(--gray-700); background:var(--white);
    appearance:none; cursor:pointer; font-family:inherit; transition:all .2s; min-width:130px;
    background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='18' height='18' viewBox='0 0 24 24' fill='none' stroke='%2364748b' stroke-width='2'%3E%3Cpath d='M6 9l6 6 6-6'/%3E%3C/svg%3E");
    background-repeat:no-repeat; background-position:right 8px center;
}
.sl-select:focus { outline:none; border-color:#0EA5E9; }
@media(max-width:540px) {
    .sl-filter { flex-direction:column; align-items:stretch; }
    .sl-filter form { width:100%; }
    .sl-select { width:100%; }
}

/* ── Edit card header ────────────────────────────────────────────────── */
.sl-edit-head {
    background:linear-gradient(135deg,#0EA5E9,#6366F1);
    padding:16px 20px; display:flex; align-items:center;
    justify-content:space-between; gap:10px; flex-wrap:wrap;
    border-radius:14px 14px 0 0;
}
.sl-edit-head h2 { font-size:15px; font-weight:700; color:#fff; margin:0; }

/* ── Table card ──────────────────────────────────────────────────────── */
.sl-table-card { background:var(--card-bg); border-radius:14px; box-shadow:var(--shadow); overflow:hidden; }
.sl-table-head {
    padding:15px 20px; border-bottom:1px solid var(--border);
    display:flex; align-items:center; justify-content:space-between; gap:8px; flex-wrap:wrap;
}
.sl-table-head h2 { font-size:15px; font-weight:700; color:var(--gray-800); }
.sl-count { display:inline-flex; padding:2px 10px; background:var(--gray-100);
    color:var(--gray-500); font-size:12px; font-weight:700; border-radius:999px; margin-left:8px; }

/* ── Responsive table ────────────────────────────────────────────────── */
.sl-table-wrap { overflow-x:auto; }
.sl-table { width:100%; border-collapse:collapse; }
.sl-table thead th {
    padding:10px 14px; font-size:10px; font-weight:700; text-transform:uppercase;
    letter-spacing:.6px; color:var(--gray-500); background:var(--gray-50);
    border-bottom:1px solid var(--border); white-space:nowrap;
}
.sl-table tbody td { padding:12px 14px; font-size:13px; vertical-align:middle;
    border-bottom:1px solid var(--gray-100); }
.sl-table tbody tr:last-child td { border-bottom:none; }
.sl-table tbody tr { transition:background .15s; }
.sl-table tbody tr:hover { background:var(--gray-50); }

.sl-title-cell { display:flex; flex-direction:column; gap:2px; }
.sl-title-cell strong { font-size:13px; font-weight:700; color:var(--gray-900); }
.sl-title-cell a { font-size:11px; color:#0EA5E9; text-decoration:none;
    white-space:nowrap; overflow:hidden; text-overflow:ellipsis; max-width:180px; display:block; }
.sl-title-cell a:hover { text-decoration:underline; }

/* Chips */
.sl-chip { display:inline-flex; align-items:center; padding:3px 10px;
    border-radius:999px; font-size:11px; font-weight:700; }
.sl-chip-active   { background:#DCFCE7; color:#16A34A; }
.sl-chip-inactive { background:#FEF3C7; color:#D97706; }

/* Action buttons */
.sl-acts { display:flex; align-items:center; gap:6px; }
.sl-btn {
    width:32px; height:32px; border-radius:8px; border:none; background:var(--gray-100);
    color:var(--gray-600); font-size:14px; cursor:pointer; display:grid;
    place-items:center; transition:all .18s; text-decoration:none; line-height:1;
}
.sl-btn:hover { transform:translateY(-1px); }
.sl-btn-edit:hover { background:#DBEAFE; color:#2563EB; }
.sl-btn-del:hover  { background:#FEE2E2; color:#DC2626; }

/* Empty state */
.sl-empty { text-align:center; padding:48px 20px; color:var(--gray-400); }
.sl-empty-ic { font-size:42px; display:block; margin-bottom:10px; }

/* Card-flip on mobile */
@media(max-width:680px) {
    .sl-table-wrap { overflow-x:visible; }
    .sl-table { display:block; }
    .sl-table thead { display:none; }
    .sl-table tbody { display:block; }
    .sl-table tbody tr {
        display:block; margin:0 0 10px;
        border:1px solid var(--border); border-radius:12px;
        background:var(--card-bg); overflow:hidden;
    }
    .sl-table tbody td {
        display:flex; justify-content:space-between; align-items:center;
        padding:10px 14px; border-bottom:1px solid var(--gray-100) !important; gap:8px;
    }
    .sl-table tbody td:last-child { border-bottom:none !important; }
    .sl-table tbody td::before {
        content:attr(data-label); font-size:10px; font-weight:700;
        text-transform:uppercase; letter-spacing:.4px; color:var(--gray-400);
        flex-shrink:0; white-space:nowrap;
    }
    .sl-title-cell a { max-width:140px; }
}

/* ── Form grid ───────────────────────────────────────────────────────── */
.sl-form-grid { display:grid; grid-template-columns:1fr 1fr; gap:14px; }
.sl-form-span { grid-column:1/-1; }
@media(max-width:500px) { .sl-form-grid { grid-template-columns:1fr; } .sl-form-span { grid-column:1; } }

/* ── Modal ───────────────────────────────────────────────────────────── */
.sl-modal { max-width:580px; border-radius:18px; overflow:hidden; }
.sl-modal-head {
    background:linear-gradient(135deg,#0EA5E9,#6366F1);
    padding:20px 24px; display:flex; align-items:center; gap:14px; position:relative;
}
.sl-modal-ic {
    width:46px; height:46px; flex-shrink:0; border-radius:13px;
    background:rgba(255,255,255,.2); display:grid; place-items:center; font-size:22px;
}
.sl-modal-head h3 { font-size:17px; font-weight:800; color:#fff; margin:0; }
.sl-modal-head p  { font-size:12px; opacity:.8; margin:2px 0 0; }
.sl-modal-close {
    position:absolute; top:14px; right:16px;
    width:32px; height:32px; border-radius:8px; border:none;
    background:rgba(255,255,255,.18); color:#fff; font-size:18px;
    cursor:pointer; display:grid; place-items:center; transition:all .2s;
}
.sl-modal-close:hover { background:rgba(255,255,255,.32); transform:rotate(90deg); }
.sl-modal-body { padding:20px 24px 8px; max-height:60vh; overflow-y:auto; }
.sl-modal-foot {
    padding:14px 24px 20px; border-top:1px solid var(--border);
    display:flex; align-items:center; justify-content:flex-end; gap:10px;
}
@media(max-width:500px) {
    .sl-modal-body { padding:14px 16px 8px; }
    .sl-modal-foot { padding:12px 16px 16px; }
    .sl-modal-head  { padding:16px; }
}
</style>

<!-- ════ HERO ════ -->
<div class="sl-hero">
    <div class="sl-hero-text">
        <h1>🔗 Shortlink Management</h1>
        <p><?= number_format($totalLinks) ?> shortlinks total &mdash; manage your earning links for users.</p>
    </div>
    <div class="sl-hero-actions">
        <button class="btn-white" data-modal="slModal">＋ Add Shortlink</button>
    </div>
</div>

<!-- ════ STATS ════ -->
<div class="sl-stats">
    <div class="sl-stat" style="--s-color:#6366F1;">
        <div class="sl-stat-ic" style="background:#EDE9FE;">🔗</div>
        <div>
            <div class="sl-stat-label">Total Links</div>
            <div class="sl-stat-val"><?= number_format($totalLinks) ?></div>
        </div>
    </div>
    <div class="sl-stat" style="--s-color:#10B981;">
        <div class="sl-stat-ic" style="background:#DCFCE7;">✅</div>
        <div>
            <div class="sl-stat-label">Active</div>
            <div class="sl-stat-val"><?= number_format($activeLinks) ?></div>
        </div>
    </div>
    <div class="sl-stat" style="--s-color:#F59E0B;">
        <div class="sl-stat-ic" style="background:#FEF3C7;">⏸️</div>
        <div>
            <div class="sl-stat-label">Inactive</div>
            <div class="sl-stat-val"><?= number_format($inactiveLinks) ?></div>
        </div>
    </div>
    <div class="sl-stat" style="--s-color:#0EA5E9;">
        <div class="sl-stat-ic" style="background:#E0F2FE;">🖱️</div>
        <div>
            <div class="sl-stat-label">Total Clicks</div>
            <div class="sl-stat-val"><?= number_format($totalClicks) ?></div>
        </div>
    </div>
</div>

<!-- ════ FILTER BAR ════ -->
<div class="sl-filter">
    <form method="GET">
        <select name="status" class="sl-select">
            <option value="">All Status</option>
            <option value="active"   <?= $statusFilter === 'active'   ? 'selected' : '' ?>>✅ Active</option>
            <option value="inactive" <?= $statusFilter === 'inactive' ? 'selected' : '' ?>>⏸️ Inactive</option>
        </select>
        <button type="submit" class="btn btn-primary btn-sm">Filter</button>
        <?php if ($statusFilter !== ''): ?>
            <a href="shortlinks.php" class="btn btn-outline btn-sm">✕ Reset</a>
        <?php endif; ?>
    </form>
    <button class="btn btn-primary btn-sm" data-modal="slModal" style="margin-left:auto;">＋ Add Shortlink</button>
</div>

<?php if ($editLink): ?>
<!-- ════ EDIT CARD ════ -->
<div class="card" style="margin-bottom:18px;border-radius:14px;overflow:hidden;">
    <div class="sl-edit-head">
        <h2>✏️ Edit Shortlink #<?= e($editLink['id']) ?> — <?= e($editLink['title']) ?></h2>
        <a href="shortlinks.php?<?= e(sl_qs(['edit' => ''])) ?>" class="btn btn-sm"
           style="background:rgba(255,255,255,.2);color:#fff;border:1px solid rgba(255,255,255,.35);">✕ Cancel</a>
    </div>
    <div class="card-body">
        <form method="POST">
            <?= $csrfInput ?>
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" value="<?= e($editLink['id']) ?>">
            <div class="sl-form-grid">
                <?php $fv = $editLink; include 'includes/sl-form-fields.php'; ?>
            </div>
            <div style="display:flex;justify-content:flex-end;margin-top:14px;">
                <button type="submit" class="btn btn-primary">💾 Update Shortlink</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- ════ SHORTLINKS TABLE ════ -->
<div class="sl-table-card">
    <div class="sl-table-head">
        <h2>Shortlinks <span class="sl-count"><?= number_format(count($links)) ?></span></h2>
    </div>
    <div class="sl-table-wrap">
        <table class="sl-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Title / URL</th>
                    <th>Destination</th>
                    <th>Reward</th>
                    <th>Wait</th>
                    <th>Clicks</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($links)): ?>
                <tr><td colspan="8" style="border:none;">
                    <div class="sl-empty">
                        <span class="sl-empty-ic">🔗</span>
                        <p>No shortlinks found. Create your first one.</p>
                    </div>
                </td></tr>
            <?php endif; ?>
            <?php foreach ($links as $l): ?>
                <tr>
                    <td data-label="ID" style="color:var(--gray-400);font-size:12px;">#<?= (int)$l['id'] ?></td>
                    <td data-label="Title / URL">
                        <div class="sl-title-cell">
                            <strong><?= e($l['title']) ?></strong>
                            <a href="<?= e($l['url']) ?>" target="_blank" rel="noopener">
                                <?= e(substr($l['url'], 0, 30)) ?>…
                            </a>
                        </div>
                    </td>
                    <td data-label="Destination">
                        <a href="<?= e($l['destination_url']) ?>" target="_blank" rel="noopener"
                           style="font-size:12px;color:var(--gray-500);text-decoration:none;">
                            <?= e(substr($l['destination_url'], 0, 28)) ?>…
                        </a>
                    </td>
                    <td data-label="Reward" style="font-weight:700;color:var(--primary);">
                        <?= format_amount($l['reward']) ?>
                    </td>
                    <td data-label="Wait" style="font-weight:600;color:var(--gray-700);">
                        ⏱ <?= (int)$l['wait_time'] ?>s
                    </td>
                    <td data-label="Clicks" style="font-weight:700;color:var(--gray-800);">
                        <?= number_format((int)$l['current_clicks']) ?>
                        <span style="color:var(--gray-400);font-weight:500;font-size:11px;">
                            / <?= $l['max_clicks'] == 0 ? '∞' : number_format((int)$l['max_clicks']) ?>
                        </span>
                    </td>
                    <td data-label="Status">
                        <span class="sl-chip sl-chip-<?= $l['status'] === 'active' ? 'active' : 'inactive' ?>">
                            <?= ucfirst($l['status']) ?>
                        </span>
                    </td>
                    <td data-label="Actions">
                        <div class="sl-acts">
                            <a href="shortlinks.php?<?= e(sl_qs(['edit' => $l['id']])) ?>"
                               class="sl-btn sl-btn-edit" title="Edit">✏️</a>
                            <form method="POST" style="display:inline-flex;">
                                <?= $csrfInput ?>
                                <input type="hidden" name="id" value="<?= (int)$l['id'] ?>">
                                <button type="submit" name="action" value="delete"
                                    class="sl-btn sl-btn-del" title="Delete"
                                    onclick="return confirm('Delete this shortlink?')">🗑</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- ════ ADD MODAL ════ -->
<div class="modal-overlay" id="slModal">
    <div class="modal sl-modal">
        <div class="sl-modal-head">
            <div class="sl-modal-ic">🔗</div>
            <div>
                <h3>Create Shortlink</h3>
                <p>Set up a new earning shortlink for users</p>
            </div>
            <button class="modal-close sl-modal-close" type="button">&times;</button>
        </div>
        <form method="POST">
            <?= $csrfInput ?>
            <input type="hidden" name="action" value="add">
            <div class="sl-modal-body">
                <?php $fv = ['title'=>'','url'=>'','destination_url'=>'','reward'=>'','wait_time'=>10,'max_clicks'=>0,'status'=>'active']; include 'includes/sl-form-fields.php'; ?>
            </div>
            <div class="sl-modal-foot">
                <button type="button" class="btn btn-outline btn-sm modal-close">Cancel</button>
                <button type="submit" class="btn btn-primary btn-sm"
                    style="background:linear-gradient(135deg,#0EA5E9,#6366F1);border:none;box-shadow:0 4px 14px -4px rgba(99,102,241,.6);">
                    ✓ Create Shortlink
                </button>
            </div>
        </form>
    </div>
</div>

<?php adminFooter(); ?>
