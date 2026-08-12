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

$ads = $db->fetchAll("SELECT * FROM ptc_ads WHERE {$where} ORDER BY created_at DESC", $whereParams);

$editAd = null;
if (isset($_GET['edit'])) {
    $editAd = $db->fetch("SELECT * FROM ptc_ads WHERE id = ?", [(int)$_GET['edit']]);
}

function ptc_qs($override = []) {
    $params = ['status' => $_GET['status'] ?? ''];
    $params = array_merge($params, $override);
    $params = array_filter($params, function ($v) { return $v !== '' && $v !== null; });
    return http_build_query($params);
}

if (is_post() && CSRF::verify($_POST[CSRF_TOKEN_NAME] ?? '')) {
    $action = $_POST['action'] ?? '';

    if ($action === 'add' || $action === 'edit') {
        $data = [
            'title'                => trim($_POST['title'] ?? ''),
            'url'                  => trim($_POST['url'] ?? ''),
            'duration'             => (int)($_POST['duration'] ?? 0),
            'reward'               => (float)($_POST['reward'] ?? 0),
            'max_clicks_per_user'  => (int)($_POST['max_clicks_per_user'] ?? 0),
            'daily_clicks'         => (int)($_POST['daily_clicks'] ?? 0),
            'status'               => $_POST['status'] ?? 'active',
        ];
        if ($data['title'] === '' || $data['url'] === '') {
            flash('error', 'Title and URL are required.');
        } else {
            if ($action === 'add') {
                $data['created_by'] = Auth::id();
                $db->insert('ptc_ads', $data);
                flash('success', 'PTC ad created successfully.');
                Logger::log(Auth::id(), 'admin_add_ptc', "Created PTC ad {$data['title']}");
            } else {
                $id = (int)$_POST['id'];
                $db->update('ptc_ads', $data, 'id = ?', [$id]);
                flash('success', 'PTC ad updated successfully.');
                Logger::log(Auth::id(), 'admin_edit_ptc', "Updated PTC ad #{$id}");
            }
        }
        redirect('ptc.php?' . ptc_qs());
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $db->delete('ptc_ads', 'id = ?', [$id]);
        flash('success', 'PTC ad deleted.');
        Logger::log(Auth::id(), 'admin_delete_ptc', "Deleted PTC ad #{$id}");
        redirect('ptc.php?' . ptc_qs());
    }
}

$csrfInput = CSRF::field();

// Compute stats
$totalAds  = count($ads);
$activeAds = 0; $inactiveAds = 0; $totalClicks = 0; $totalReward = 0;
foreach ($ads as $a) {
    if ($a['status'] === 'active') $activeAds++;
    else $inactiveAds++;
    $totalClicks += (int)($a['total_clicks'] ?? 0);
    $totalReward += (float)($a['reward'] ?? 0) * (int)($a['total_clicks'] ?? 0);
}

require_once 'includes/layout.php';
adminHeader('PTC Ads Management', 'ptc');
?>

<style>
/* ── Hero ─────────────────────────────────────────────────────────────── */
.ptc-hero {
    background: linear-gradient(135deg,#4F46E5 0%,#7C3AED 55%,#0EA5E9 100%);
    border-radius:16px; color:#fff; padding:20px 18px; margin-bottom:18px;
    display:flex; align-items:center; justify-content:space-between;
    gap:12px; flex-wrap:wrap; position:relative; overflow:hidden;
    box-shadow:0 14px 32px -12px rgba(79,70,229,.55);
}
.ptc-hero::before {
    content:''; position:absolute; inset:0; pointer-events:none;
    background:url("data:image/svg+xml,%3Csvg width='400' height='160' xmlns='http://www.w3.org/2000/svg'%3E%3Ccircle cx='360' cy='20' r='110' fill='rgba(255,255,255,0.07)'/%3E%3Ccircle cx='50' cy='140' r='70' fill='rgba(255,255,255,0.05)'/%3E%3C/svg%3E") no-repeat right center;
}
.ptc-hero-text { position:relative; flex:1; min-width:0; }
.ptc-hero h1 { font-size:20px; font-weight:800; margin:0 0 4px; }
.ptc-hero p  { opacity:.85; font-size:13px; margin:0; }
.ptc-hero-actions { display:flex; gap:8px; flex-wrap:wrap; position:relative; }
.ptc-hero .btn-white { background:#fff; color:#4F46E5; border:none; font-weight:700; font-size:13px; padding:8px 16px; border-radius:8px; cursor:pointer; transition:.2s; }
.ptc-hero .btn-white:hover { background:#f0efff; }

/* ── Stats ───────────────────────────────────────────────────────────── */
.ptc-stats { display:grid; grid-template-columns:repeat(4,1fr); gap:14px; margin-bottom:18px; }
.ptc-stat {
    background:var(--card-bg); border-radius:14px; padding:16px 18px;
    box-shadow:var(--shadow); border-top:3px solid var(--s-color,#4F46E5);
    display:flex; align-items:center; gap:12px;
    transition:transform .2s,box-shadow .2s; min-width:0;
}
.ptc-stat:hover { transform:translateY(-3px); box-shadow:var(--shadow-lg); }
.ptc-stat-ic { width:44px; height:44px; border-radius:11px; display:grid; place-items:center; font-size:18px; flex-shrink:0; }
.ptc-stat-body { flex:1; min-width:0; }
.ptc-stat-label { font-size:10px; font-weight:700; color:var(--gray-500); text-transform:uppercase; letter-spacing:.6px; }
.ptc-stat-val   { font-size:24px; font-weight:800; color:var(--gray-900); line-height:1.1; }
@media(max-width:860px) { .ptc-stats { grid-template-columns:repeat(2,1fr); } }
@media(max-width:400px) { .ptc-stats { gap:10px; } .ptc-stat { padding:12px 14px; } .ptc-stat-val { font-size:20px; } }

/* ── Filter bar ──────────────────────────────────────────────────────── */
.ptc-filter {
    background:var(--card-bg); border-radius:14px; padding:14px 16px;
    box-shadow:var(--shadow); margin-bottom:18px;
    display:flex; align-items:center; gap:10px; flex-wrap:wrap;
}
.ptc-filter form { display:flex; align-items:center; gap:8px; flex:1; flex-wrap:wrap; min-width:0; }
.ptc-select {
    padding:9px 32px 9px 12px; border:2px solid var(--border); border-radius:10px;
    font-size:13px; font-weight:600; color:var(--gray-700); background:var(--white);
    appearance:none; cursor:pointer; font-family:inherit; transition:all .2s; min-width:130px;
    background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='18' height='18' viewBox='0 0 24 24' fill='none' stroke='%2364748b' stroke-width='2'%3E%3Cpath d='M6 9l6 6 6-6'/%3E%3C/svg%3E");
    background-repeat:no-repeat; background-position:right 8px center;
}
.ptc-select:focus { outline:none; border-color:var(--primary); }
@media(max-width:540px) { .ptc-filter { flex-direction:column; align-items:stretch; }
    .ptc-filter form { width:100%; } .ptc-select { width:100%; } }

/* ── Edit card ───────────────────────────────────────────────────────── */
.ptc-edit-head {
    background:linear-gradient(135deg,#4F46E5,#0EA5E9);
    padding:16px 20px; display:flex; align-items:center;
    justify-content:space-between; gap:10px; flex-wrap:wrap;
    border-radius:14px 14px 0 0;
}
.ptc-edit-head h2 { font-size:15px; font-weight:700; color:#fff; margin:0; }

/* ── Table card ──────────────────────────────────────────────────────── */
.ptc-table-card { background:var(--card-bg); border-radius:14px; box-shadow:var(--shadow); overflow:hidden; }
.ptc-table-head {
    padding:15px 20px; border-bottom:1px solid var(--border);
    display:flex; align-items:center; justify-content:space-between; gap:8px; flex-wrap:wrap;
}
.ptc-table-head h2 { font-size:15px; font-weight:700; color:var(--gray-800); }
.ptc-count { display:inline-flex; padding:2px 10px; background:var(--gray-100);
    color:var(--gray-500); font-size:12px; font-weight:700; border-radius:999px; margin-left:8px; }

/* ── Responsive table ────────────────────────────────────────────────── */
.ptc-table { width:100%; border-collapse:collapse; }
.ptc-table thead th {
    padding:10px 14px; font-size:10px; font-weight:700; text-transform:uppercase;
    letter-spacing:.6px; color:var(--gray-500); background:var(--gray-50);
    border-bottom:1px solid var(--border); white-space:nowrap;
}
.ptc-table tbody td { padding:12px 14px; font-size:13px; vertical-align:middle;
    border-bottom:1px solid var(--gray-100); }
.ptc-table tbody tr:last-child td { border-bottom:none; }
.ptc-table tbody tr { transition:background .15s; }
.ptc-table tbody tr:hover { background:var(--gray-50); }

/* title+url cell */
.ptc-title-cell { display:flex; flex-direction:column; gap:2px; }
.ptc-title-cell strong { font-size:13px; font-weight:700; color:var(--gray-900); }
.ptc-title-cell a { font-size:11px; color:var(--primary); text-decoration:none;
    white-space:nowrap; overflow:hidden; text-overflow:ellipsis; max-width:180px; display:block; }
.ptc-title-cell a:hover { text-decoration:underline; }

/* chip */
.ptc-chip { display:inline-flex; align-items:center; padding:3px 10px;
    border-radius:999px; font-size:11px; font-weight:700; }
.ptc-chip-active   { background:#DCFCE7; color:#16A34A; }
.ptc-chip-inactive { background:#FEF3C7; color:#D97706; }

/* action buttons */
.ptc-acts { display:flex; align-items:center; gap:6px; }
.ptc-btn {
    width:32px; height:32px; border-radius:8px; border:none; background:var(--gray-100);
    color:var(--gray-600); font-size:14px; cursor:pointer; display:grid;
    place-items:center; transition:all .18s; text-decoration:none; line-height:1;
}
.ptc-btn:hover { transform:translateY(-1px); }
.ptc-btn-edit:hover { background:#DBEAFE; color:#2563EB; }
.ptc-btn-del:hover  { background:#FEE2E2; color:#DC2626; }

/* empty state */
.ptc-empty { text-align:center; padding:48px 20px; color:var(--gray-400); }
.ptc-empty-ic { font-size:40px; display:block; margin-bottom:10px; }

/* mobile card-flip */
.ptc-table-wrap { overflow-x:auto; }
@media(max-width:680px) {
    .ptc-table-wrap { overflow-x:visible; }
    .ptc-table { display:block; }
    .ptc-table thead { display:none; }
    .ptc-table tbody { display:block; }
    .ptc-table tbody tr {
        display:block; margin:0 0 10px;
        border:1px solid var(--border); border-radius:12px;
        background:var(--card-bg); overflow:hidden;
    }
    .ptc-table tbody td {
        display:flex; justify-content:space-between; align-items:center;
        padding:10px 14px; border-bottom:1px solid var(--gray-100) !important; font-size:13px; gap:8px;
    }
    .ptc-table tbody td:last-child { border-bottom:none !important; }
    .ptc-table tbody td::before {
        content:attr(data-label); font-size:10px; font-weight:700;
        text-transform:uppercase; letter-spacing:.4px; color:var(--gray-400);
        flex-shrink:0; white-space:nowrap;
    }
    .ptc-title-cell a { max-width:140px; }
}

/* ── Form grid (used inside modal and edit card) ─────────────────────── */
.ptc-form-grid { display:grid; grid-template-columns:1fr 1fr; gap:14px; }
.ptc-form-span { grid-column:1/-1; }
@media(max-width:500px) { .ptc-form-grid { grid-template-columns:1fr; } .ptc-form-span { grid-column:1; } }

/* ── Modal ───────────────────────────────────────────────────────────── */
.ptc-modal { max-width:580px; border-radius:18px; overflow:hidden; }
.ptc-modal-head {
    background:linear-gradient(135deg,#4F46E5,#0EA5E9);
    padding:20px 24px; display:flex; align-items:center; gap:14px; position:relative;
}
.ptc-modal-ic {
    width:46px; height:46px; flex-shrink:0; border-radius:13px;
    background:rgba(255,255,255,.2); display:grid; place-items:center; font-size:22px;
}
.ptc-modal-head h3 { font-size:17px; font-weight:800; color:#fff; margin:0; }
.ptc-modal-head p  { font-size:12px; opacity:.8; margin:2px 0 0; }
.ptc-modal-close {
    position:absolute; top:14px; right:16px;
    width:32px; height:32px; border-radius:8px; border:none;
    background:rgba(255,255,255,.18); color:#fff; font-size:18px;
    cursor:pointer; display:grid; place-items:center; transition:all .2s;
}
.ptc-modal-close:hover { background:rgba(255,255,255,.32); transform:rotate(90deg); }
.ptc-modal-body {
    padding:20px 24px 8px;
    max-height:58vh; overflow-y:auto;
}
.ptc-modal-foot {
    padding:14px 24px 20px; border-top:1px solid var(--border);
    display:flex; align-items:center; justify-content:flex-end; gap:10px;
    flex-shrink:0;
}
@media(max-width:500px) {
    .ptc-modal-body { padding:14px 16px 8px; max-height:52vh; }
    .ptc-modal-foot { padding:12px 16px 16px; }
    .ptc-modal-head  { padding:16px; }
}
</style>


<!-- ════ HERO ════ -->
<div class="ptc-hero">
    <div class="ptc-hero-text">
        <h1>👁️ PTC Ads Management</h1>
        <p><?= number_format($totalAds) ?> ads total &mdash; paid-to-click campaigns for your users.</p>
    </div>
    <div class="ptc-hero-actions">
        <button class="btn-white" data-modal="ptcModal">＋ Add PTC Ad</button>
    </div>
</div>

<!-- ════ STATS ════ -->
<div class="ptc-stats">
    <div class="ptc-stat" style="--s-color:#6366F1;">
        <div class="ptc-stat-ic" style="background:#EDE9FE;">👁️</div>
        <div class="ptc-stat-body">
            <div class="ptc-stat-label">Total Ads</div>
            <div class="ptc-stat-val"><?= number_format($totalAds) ?></div>
        </div>
    </div>
    <div class="ptc-stat" style="--s-color:#10B981;">
        <div class="ptc-stat-ic" style="background:#DCFCE7;">✅</div>
        <div class="ptc-stat-body">
            <div class="ptc-stat-label">Active</div>
            <div class="ptc-stat-val"><?= number_format($activeAds) ?></div>
        </div>
    </div>
    <div class="ptc-stat" style="--s-color:#F59E0B;">
        <div class="ptc-stat-ic" style="background:#FEF3C7;">⏸️</div>
        <div class="ptc-stat-body">
            <div class="ptc-stat-label">Inactive</div>
            <div class="ptc-stat-val"><?= number_format($inactiveAds) ?></div>
        </div>
    </div>
    <div class="ptc-stat" style="--s-color:#0EA5E9;">
        <div class="ptc-stat-ic" style="background:#E0F2FE;">🖱️</div>
        <div class="ptc-stat-body">
            <div class="ptc-stat-label">Total Clicks</div>
            <div class="ptc-stat-val"><?= number_format($totalClicks) ?></div>
        </div>
    </div>
</div>

<!-- ════ FILTER BAR ════ -->
<div class="ptc-filter">
    <form method="GET">
        <select name="status" class="ptc-select">
            <option value="">All Status</option>
            <option value="active"   <?= $statusFilter==='active'   ? 'selected':'' ?>>✅ Active</option>
            <option value="inactive" <?= $statusFilter==='inactive' ? 'selected':'' ?>>⏸️ Inactive</option>
        </select>
        <button type="submit" class="btn btn-primary btn-sm">Filter</button>
        <?php if ($statusFilter !== ''): ?>
            <a href="ptc.php" class="btn btn-outline btn-sm">✕ Reset</a>
        <?php endif; ?>
    </form>
    <button class="btn btn-primary btn-sm" data-modal="ptcModal" style="margin-left:auto;">＋ Add PTC Ad</button>
</div>

<?php if ($editAd): ?>
<!-- ════ EDIT CARD ════ -->
<div class="card" style="margin-bottom:18px;border-radius:14px;overflow:hidden;">
    <div class="ptc-edit-head">
        <h2>✏️ Edit PTC Ad #<?= e($editAd['id']) ?> — <?= e($editAd['title']) ?></h2>
        <a href="ptc.php?<?= e(ptc_qs(['edit'=>''])) ?>" class="btn btn-sm"
           style="background:rgba(255,255,255,.2);color:#fff;border:1px solid rgba(255,255,255,.35);">✕ Cancel</a>
    </div>
    <div class="card-body">
        <form method="POST">
            <?= $csrfInput ?>
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" value="<?= e($editAd['id']) ?>">
            <div class="ptc-form-grid">
                <div class="form-group ptc-form-span">
                    <label>Title</label>
                    <input type="text" name="title" class="form-control" value="<?= e($editAd['title']) ?>" required>
                </div>
                <div class="form-group ptc-form-span">
                    <label>URL</label>
                    <input type="url" name="url" class="form-control" value="<?= e($editAd['url']) ?>" required>
                </div>
                <div class="form-group">
                    <label>Duration (seconds)</label>
                    <input type="number" name="duration" class="form-control" value="<?= e($editAd['duration']) ?>" required>
                </div>
                <div class="form-group">
                    <label>Reward</label>
                    <input type="number" step="0.01" name="reward" class="form-control" value="<?= e($editAd['reward']) ?>" required>
                </div>
                <div class="form-group">
                    <label>Max Clicks Per User</label>
                    <input type="number" name="max_clicks_per_user" class="form-control" value="<?= e($editAd['max_clicks_per_user']) ?>">
                </div>
                <div class="form-group">
                    <label>Daily Clicks (0 = unlimited)</label>
                    <input type="number" name="daily_clicks" class="form-control" value="<?= e($editAd['daily_clicks']) ?>">
                </div>
                <div class="form-group">
                    <label>Status</label>
                    <select name="status" class="form-control">
                        <option value="active"   <?= $editAd['status']==='active'   ? 'selected':'' ?>>Active</option>
                        <option value="inactive" <?= $editAd['status']==='inactive' ? 'selected':'' ?>>Inactive</option>
                    </select>
                </div>
            </div>
            <div style="display:flex;justify-content:flex-end;margin-top:8px;">
                <button type="submit" class="btn btn-primary">💾 Update Ad</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- ════ ADS TABLE ════ -->
<div class="ptc-table-card">
    <div class="ptc-table-head">
        <h2>PTC Ads <span class="ptc-count"><?= number_format(count($ads)) ?></span></h2>
    </div>
    <div class="ptc-table-wrap">
        <table class="ptc-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Title / URL</th>
                    <th>Duration</th>
                    <th>Reward</th>
                    <th>Clicks</th>
                    <th>Limits</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($ads)): ?>
                <tr><td colspan="8" style="border:none;">
                    <div class="ptc-empty">
                        <span class="ptc-empty-ic">👁️</span>
                        <p>No PTC ads found. Create your first ad.</p>
                    </div>
                </td></tr>
            <?php endif; ?>
            <?php foreach ($ads as $a): ?>
                <tr>
                    <td data-label="ID" style="color:var(--gray-400);font-size:12px;">#<?= (int)$a['id'] ?></td>
                    <td data-label="Title">
                        <div class="ptc-title-cell">
                            <strong><?= e($a['title']) ?></strong>
                            <a href="<?= e($a['url']) ?>" target="_blank" rel="noopener">
                                <?= e(parse_url($a['url'], PHP_URL_HOST) ?: substr($a['url'],0,30)) ?>
                            </a>
                        </div>
                    </td>
                    <td data-label="Duration" style="font-weight:600;color:var(--gray-700);">
                        ⏱ <?= (int)$a['duration'] ?>s
                    </td>
                    <td data-label="Reward" style="font-weight:700;color:var(--primary);">
                        <?= format_amount($a['reward']) ?>
                    </td>
                    <td data-label="Total Clicks" style="font-weight:700;color:var(--gray-800);">
                        <?= number_format($a['total_clicks'] ?? 0) ?>
                        <?php if ($a['daily_clicks'] > 0): ?>
                            <span style="font-size:11px;color:var(--gray-400);font-weight:500;">/ <?= (int)$a['daily_clicks'] ?> daily</span>
                        <?php endif; ?>
                    </td>
                    <td data-label="Per User" style="font-size:12px;color:var(--gray-600);">
                        Max <?= (int)$a['max_clicks_per_user'] ?>/user
                    </td>
                    <td data-label="Status">
                        <span class="ptc-chip ptc-chip-<?= $a['status'] ?>"><?= ucfirst($a['status']) ?></span>
                    </td>
                    <td data-label="Actions">
                        <div class="ptc-acts">
                            <a href="ptc.php?<?= e(ptc_qs(['edit'=>$a['id']])) ?>"
                               class="ptc-btn ptc-btn-edit" title="Edit">✏️</a>
                            <form method="POST" style="display:inline-flex;">
                                <?= $csrfInput ?>
                                <input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
                                <button type="submit" name="action" value="delete"
                                    class="ptc-btn ptc-btn-del" title="Delete"
                                    onclick="return confirm('Delete this PTC ad?')">🗑</button>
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
<div class="modal-overlay" id="ptcModal">
    <div class="modal ptc-modal">
        <div class="ptc-modal-head">
            <div class="ptc-modal-ic">👁️</div>
            <div>
                <h3>Create PTC Ad</h3>
                <p>Set up a new paid-to-click advertisement</p>
            </div>
            <button class="modal-close ptc-modal-close" type="button">&times;</button>
        </div>
        <form method="POST">
            <?= $csrfInput ?>
            <input type="hidden" name="action" value="add">
            <div class="ptc-modal-body">
                <div class="ptc-form-grid">
                    <div class="form-group ptc-form-span">
                        <label>Title</label>
                        <input type="text" name="title" class="form-control" placeholder="e.g. Check out our new product" required>
                    </div>
                    <div class="form-group ptc-form-span">
                        <label>URL</label>
                        <input type="url" name="url" class="form-control" placeholder="https://example.com" required>
                    </div>
                    <div class="form-group">
                        <label>Duration (seconds)</label>
                        <input type="number" name="duration" class="form-control" value="30" min="5" required>
                    </div>
                    <div class="form-group">
                        <label>Reward per click</label>
                        <input type="number" step="0.01" name="reward" class="form-control" placeholder="0.00" required>
                    </div>
                    <div class="form-group">
                        <label>Max Clicks Per User</label>
                        <input type="number" name="max_clicks_per_user" class="form-control" value="1" min="1">
                    </div>
                    <div class="form-group">
                        <label>Daily Clicks (0 = unlimited)</label>
                        <input type="number" name="daily_clicks" class="form-control" value="0" min="0">
                    </div>
                    <div class="form-group">
                        <label>Status</label>
                        <select name="status" class="form-control">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="ptc-modal-foot">
                <button type="button" class="btn btn-outline btn-sm modal-close">Cancel</button>
                <button type="submit" class="btn btn-primary btn-sm"
                    style="background:linear-gradient(135deg,#4F46E5,#0EA5E9);border:none;box-shadow:0 4px 14px -4px rgba(79,70,229,.6);">
                    ✓ Create Ad
                </button>
            </div>
        </form>
    </div>
</div>

<?php adminFooter(); ?>

