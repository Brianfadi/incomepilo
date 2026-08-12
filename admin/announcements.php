<?php
require_once '../core/bootstrap.php';
Session::start();
Auth::requireAdmin();
$db = Database::getInstance();

$announcements = $db->fetchAll("SELECT * FROM announcements ORDER BY created_at DESC");

$editAnn = null;
if (isset($_GET['edit'])) {
    $editAnn = $db->fetch("SELECT * FROM announcements WHERE id = ?", [(int)$_GET['edit']]);
}

function ann_type_badge($t) {
    return match ($t) {
        'warning' => 'warning',
        'maintenance' => 'danger',
        'promotion' => 'purple',
        default => 'info',
    };
}

if (is_post() && CSRF::verify($_POST[CSRF_TOKEN_NAME] ?? '')) {
    $action = $_POST['action'] ?? '';

    if ($action === 'add' || $action === 'edit') {
        $isActive = isset($_POST['is_active']) ? 1 : 0;
        $data = [
            'title'   => trim($_POST['title'] ?? ''),
            'message' => trim($_POST['message'] ?? ''),
            'type'    => $_POST['type'] ?? 'info',
            'target'  => $_POST['target'] ?? 'all',
            'is_active' => $isActive,
        ];
        if ($data['title'] === '' || $data['message'] === '') {
            flash('error', 'Title and message are required.');
        } else {
            if ($action === 'add') {
                $data['created_by'] = Auth::id();
                $id = $db->insert('announcements', $data);
                if ($data['target'] === 'all' && $isActive) {
                    Notification::notifyAll($data['title'], $data['message'], $data['type']);
                }
                flash('success', 'Announcement created successfully.');
                Logger::log(Auth::id(), 'admin_add_announcement', "Created announcement {$data['title']}");
            } else {
                $id = (int)$_POST['id'];
                $db->update('announcements', $data, 'id = ?', [$id]);
                flash('success', 'Announcement updated successfully.');
                Logger::log(Auth::id(), 'admin_edit_announcement', "Updated announcement #{$id}");
            }
        }
        redirect('announcements.php');
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $db->delete('announcements', 'id = ?', [$id]);
        flash('success', 'Announcement deleted.');
        Logger::log(Auth::id(), 'admin_delete_announcement', "Deleted announcement #{$id}");
        redirect('announcements.php');
    }
}

$csrfInput = CSRF::field();

// Compute stats
$totalAnn  = count($announcements);
$activeAnn = 0;
$infoCount = 0;
$warnCount = 0;
foreach ($announcements as $a) {
    if (!empty($a['is_active'])) $activeAnn++;
    if ($a['type'] === 'info')    $infoCount++;
    if ($a['type'] === 'warning') $warnCount++;
}

require_once 'includes/layout.php';
adminHeader('Announcements', 'announcements');
?>

<style>
.ann-hero {
    background: linear-gradient(135deg,#4F46E5 0%,#7C3AED 45%,#DB2777 100%);
    border-radius:16px; color:#fff; padding:22px 20px; margin-bottom:18px;
    display:flex; align-items:center; justify-content:space-between;
    gap:12px; flex-wrap:wrap; position:relative; overflow:hidden;
    box-shadow:0 14px 32px -12px rgba(79,70,229,.55);
}
.ann-hero::before {
    content:''; position:absolute; inset:0; pointer-events:none;
    background:url("data:image/svg+xml,%3Csvg width='420' height='160' xmlns='http://www.w3.org/2000/svg'%3E%3Ccircle cx='390' cy='15' r='130' fill='rgba(255,255,255,0.07)'/%3E%3Ccircle cx='30' cy='155' r='80' fill='rgba(255,255,255,0.05)'/%3E%3C/svg%3E") no-repeat right center;
}
.ann-hero-text { position:relative; flex:1; min-width:0; }
.ann-hero h1   { font-size:20px; font-weight:800; margin:0 0 4px; }
.ann-hero p    { opacity:.85; font-size:13px; margin:0; }
.ann-hero-actions { position:relative; display:flex; gap:8px; flex-wrap:wrap; }
.ann-btn-white { background:#fff; color:#4F46E5; border:none; font-weight:700; font-size:13px; padding:9px 18px; border-radius:9px; cursor:pointer; transition:.2s; }
.ann-btn-white:hover { background:#f0efff; transform:translateY(-1px); }
.ann-stats { display:grid; grid-template-columns:repeat(4,1fr); gap:14px; margin-bottom:18px; }
.ann-stat {
    background:var(--card-bg); border-radius:14px; padding:16px 18px;
    box-shadow:var(--shadow); border-top:3px solid var(--s-color,#6366F1);
    display:flex; align-items:center; gap:12px;
    transition:transform .2s,box-shadow .2s; min-width:0;
}
.ann-stat:hover { transform:translateY(-3px); box-shadow:var(--shadow-lg); }
.ann-stat-ic { width:44px; height:44px; border-radius:11px; display:grid; place-items:center; font-size:18px; flex-shrink:0; }
.ann-stat-label { font-size:10px; font-weight:700; color:var(--gray-500); text-transform:uppercase; letter-spacing:.6px; }
.ann-stat-val   { font-size:24px; font-weight:800; color:var(--gray-900); line-height:1.1; }
@media(max-width:860px) { .ann-stats { grid-template-columns:repeat(2,1fr); } }
@media(max-width:400px) { .ann-stats { gap:10px; } .ann-stat { padding:12px 14px; } .ann-stat-val { font-size:20px; } }
.ann-filter {
    background:var(--card-bg); border-radius:14px; padding:14px 16px;
    box-shadow:var(--shadow); margin-bottom:18px;
    display:flex; align-items:center; gap:10px; flex-wrap:wrap; justify-content:flex-end;
}
.ann-edit-head {
    background:linear-gradient(135deg,#4F46E5,#DB2777);
    padding:16px 20px; display:flex; align-items:center;
    justify-content:space-between; gap:10px; flex-wrap:wrap;
    border-radius:14px 14px 0 0;
}
.ann-edit-head h2 { font-size:15px; font-weight:700; color:#fff; margin:0; }
.ann-cards { display:grid; grid-template-columns:repeat(2,1fr); gap:16px; }
@media(max-width:720px) { .ann-cards { grid-template-columns:1fr; } }
.ann-card {
    background:var(--card-bg); border-radius:14px; box-shadow:var(--shadow);
    border:1px solid var(--border); overflow:hidden;
    transition:transform .2s,box-shadow .2s; display:flex; flex-direction:column;
}
.ann-card:hover { transform:translateY(-3px); box-shadow:var(--shadow-lg); }
.ann-card-head {
    padding:14px 16px; display:flex; align-items:center; gap:10px;
    border-left:4px solid var(--ac,#6366F1);
    background: linear-gradient(90deg, rgba(99,102,241,.06), transparent);
}
.ann-card-type { font-size:11px; font-weight:800; padding:3px 10px;
    border-radius:999px; text-transform:uppercase; letter-spacing:.5px; }
.ann-type-info        { background:#DBEAFE; color:#2563EB; }
.ann-type-warning     { background:#FEF3C7; color:#D97706; }
.ann-type-maintenance { background:#FEE2E2; color:#DC2626; }
.ann-type-promotion   { background:#EDE9FE; color:#7C3AED; }
.ann-card-title { font-size:14px; font-weight:700; color:var(--gray-900); flex:1; min-width:0;
    white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.ann-card-body { padding:12px 16px; flex:1; }
.ann-card-msg {
    font-size:13px; color:var(--gray-600); line-height:1.5;
    display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; overflow:hidden;
    margin-bottom:10px;
}
.ann-card-meta { display:flex; align-items:center; gap:8px; flex-wrap:wrap; }
.ann-badge { font-size:11px; font-weight:700; padding:3px 10px; border-radius:999px; }
.ann-badge-active   { background:#DCFCE7; color:#16A34A; }
.ann-badge-inactive { background:#FEF3C7; color:#D97706; }
.ann-badge-target   { background:var(--gray-100); color:var(--gray-600); }
.ann-card-date { font-size:11px; color:var(--gray-400); margin-left:auto; white-space:nowrap; }
.ann-card-foot {
    padding:10px 16px; border-top:1px solid var(--gray-100);
    display:flex; align-items:center; justify-content:flex-end; gap:8px;
}
.ann-act-btn {
    width:32px; height:32px; border-radius:8px; border:none; background:var(--gray-100);
    color:var(--gray-600); font-size:14px; cursor:pointer; display:grid;
    place-items:center; transition:all .18s; text-decoration:none; line-height:1;
}
.ann-act-btn:hover { transform:translateY(-1px); }
.ann-act-edit:hover { background:#DBEAFE; color:#2563EB; }
.ann-act-del:hover  { background:#FEE2E2; color:#DC2626; }
.ann-empty { grid-column:1/-1; text-align:center; padding:48px 20px; color:var(--gray-400);
    background:var(--card-bg); border:1px dashed var(--border); border-radius:14px; }
.ann-empty-ic { font-size:42px; display:block; margin-bottom:10px; }
.ann-modal { max-width:560px; border-radius:18px; overflow:hidden; }
.ann-modal-head {
    background:linear-gradient(135deg,#4F46E5,#DB2777);
    padding:20px 24px; display:flex; align-items:center; gap:14px; position:relative;
}
.ann-modal-ic { width:46px; height:46px; flex-shrink:0; border-radius:13px;
    background:rgba(255,255,255,.2); display:grid; place-items:center; font-size:22px; }
.ann-modal-head h3 { font-size:17px; font-weight:800; color:#fff; margin:0; }
.ann-modal-head p  { font-size:12px; opacity:.8; margin:2px 0 0; }
.ann-modal-close {
    position:absolute; top:14px; right:16px;
    width:32px; height:32px; border-radius:8px; border:none;
    background:rgba(255,255,255,.18); color:#fff; font-size:18px;
    cursor:pointer; display:grid; place-items:center; transition:all .2s;
}
.ann-modal-close:hover { background:rgba(255,255,255,.32); transform:rotate(90deg); }
.ann-modal-body { padding:20px 24px 8px; max-height:62vh; overflow-y:auto; }
.ann-modal-foot { padding:14px 24px 20px; border-top:1px solid var(--border);
    display:flex; align-items:center; justify-content:flex-end; gap:10px; }
@media(max-width:500px) {
    .ann-modal-body { padding:14px 16px 8px; }
    .ann-modal-foot { padding:12px 16px 16px; }
    .ann-modal-head  { padding:16px; }
}
</style>

<div class="ann-hero">
    <div class="ann-hero-text">
        <h1>📢 Announcements</h1>
        <p><?= number_format($totalAnn) ?> announcements &mdash; broadcast messages to your users.</p>
    </div>
    <div class="ann-hero-actions">
        <button class="ann-btn-white" data-modal="annModal">＋ Add Announcement</button>
    </div>
</div>

<div class="ann-stats">
    <div class="ann-stat" style="--s-color:#6366F1;">
        <div class="ann-stat-ic" style="background:#EDE9FE;">📢</div>
        <div><div class="ann-stat-label">Total</div><div class="ann-stat-val"><?= number_format($totalAnn) ?></div></div>
    </div>
    <div class="ann-stat" style="--s-color:#10B981;">
        <div class="ann-stat-ic" style="background:#DCFCE7;">✅</div>
        <div><div class="ann-stat-label">Active</div><div class="ann-stat-val"><?= number_format($activeAnn) ?></div></div>
    </div>
    <div class="ann-stat" style="--s-color:#2563EB;">
        <div class="ann-stat-ic" style="background:#DBEAFE;">ℹ️</div>
        <div><div class="ann-stat-label">Info Type</div><div class="ann-stat-val"><?= number_format($infoCount) ?></div></div>
    </div>
    <div class="ann-stat" style="--s-color:#F59E0B;">
        <div class="ann-stat-ic" style="background:#FEF3C7;">⚠️</div>
        <div><div class="ann-stat-label">Warning Type</div><div class="ann-stat-val"><?= number_format($warnCount) ?></div></div>
    </div>
</div>

<?php if ($editAnn): ?>
<div class="card" style="margin-bottom:18px;border-radius:14px;overflow:hidden;">
    <div class="ann-edit-head">
        <h2>✏️ Edit Announcement #<?= e($editAnn['id']) ?> — <?= e($editAnn['title']) ?></h2>
        <a href="announcements.php" class="btn btn-sm"
           style="background:rgba(255,255,255,.2);color:#fff;border:1px solid rgba(255,255,255,.35);">✕ Cancel</a>
    </div>
    <div class="card-body">
        <form method="POST">
            <?= $csrfInput ?>
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" value="<?= e($editAnn['id']) ?>">
            <?php $fv = $editAnn; include 'includes/ann-form-fields.php'; ?>
            <div style="display:flex;justify-content:flex-end;margin-top:14px;">
                <button type="submit" class="btn btn-primary">💾 Update Announcement</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<div class="ann-filter">
    <span style="font-size:13px;color:var(--gray-500);flex:1;">
        Showing <?= number_format(count($announcements)) ?> announcement<?= count($announcements) !== 1 ? 's' : '' ?>
    </span>
    <button class="btn btn-primary btn-sm" data-modal="annModal">＋ Add Announcement</button>
</div>

<?php if (empty($announcements)): ?>
<div class="ann-empty">
    <span class="ann-empty-ic">📢</span>
    <p>No announcements yet. Create your first one.</p>
</div>
<?php else: ?>
<div class="ann-cards">
    <?php foreach ($announcements as $a):
        $typeClass = 'ann-type-' . $a['type'];
    ?>
    <div class="ann-card">
        <div class="ann-card-head">
            <span class="ann-card-type <?= $typeClass ?>"><?= ucfirst($a['type']) ?></span>
            <span class="ann-card-title"><?= e($a['title']) ?></span>
        </div>
        <div class="ann-card-body">
            <div class="ann-card-msg"><?= e($a['message']) ?></div>
            <div class="ann-card-meta">
                <span class="ann-badge <?= $a['is_active'] ? 'ann-badge-active' : 'ann-badge-inactive' ?>">
                    <?= $a['is_active'] ? '● Active' : '○ Inactive' ?>
                </span>
                <span class="ann-badge ann-badge-target">🎯 <?= ucfirst($a['target']) ?></span>
                <span class="ann-card-date"><?= time_ago($a['created_at']) ?></span>
            </div>
        </div>
        <div class="ann-card-foot">
            <a href="announcements.php?edit=<?= (int)$a['id'] ?>" class="ann-act-btn ann-act-edit" title="Edit">✏️</a>
            <form method="POST" style="display:inline-flex;">
                <?= $csrfInput ?>
                <input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
                <button type="submit" name="action" value="delete" class="ann-act-btn ann-act-del" title="Delete"
                    onclick="return confirm('Delete this announcement?')">🗑</button>
            </form>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<div class="modal-overlay" id="annModal">
    <div class="modal ann-modal">
        <div class="ann-modal-head">
            <div class="ann-modal-ic">📢</div>
            <div>
                <h3>Create Announcement</h3>
                <p>Broadcast a new message to your users</p>
            </div>
            <button class="modal-close ann-modal-close" type="button">&times;</button>
        </div>
        <form method="POST">
            <?= $csrfInput ?>
            <input type="hidden" name="action" value="add">
            <div class="ann-modal-body">
                <?php $fv = ['title'=>'','message'=>'','type'=>'info','target'=>'all','is_active'=>1]; include 'includes/ann-form-fields.php'; ?>
            </div>
            <div class="ann-modal-foot">
                <button type="button" class="btn btn-outline btn-sm modal-close">Cancel</button>
                <button type="submit" class="btn btn-primary btn-sm"
                    style="background:linear-gradient(135deg,#4F46E5,#DB2777);border:none;box-shadow:0 4px 14px -4px rgba(79,70,229,.6);">
                    ✓ Create Announcement
                </button>
            </div>
        </form>
    </div>
</div>

<?php adminFooter(); ?>
