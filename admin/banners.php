<?php
require_once '../core/bootstrap.php';
Session::start();
Auth::requireAdmin();
$db = Database::getInstance();

$positions = ['header','sidebar','between_tasks','dashboard','profile','footer','popup'];
$banners = $db->fetchAll("SELECT * FROM banners ORDER BY id ASC");

$editBanner = null;
if (isset($_GET['edit'])) {
    $editBanner = $db->fetch("SELECT * FROM banners WHERE id = ?", [(int)$_GET['edit']]);
}

if (is_post() && CSRF::verify($_POST[CSRF_TOKEN_NAME] ?? '')) {
    $action = $_POST['action'] ?? '';

    if ($action === 'add' || $action === 'edit') {
        $data = [
            'title'    => trim($_POST['title'] ?? ''),
            'position' => $_POST['position'] ?? 'header',
            'code'     => $_POST['code'] ?? '',
            'status'   => $_POST['status'] ?? 'active',
        ];
        if ($data['title'] === '') {
            flash('error', 'Title is required.');
        } elseif (!in_array($data['position'], $positions)) {
            flash('error', 'Invalid position.');
        } else {
            if ($action === 'add') {
                $db->insert('banners', $data);
                flash('success', 'Banner created.');
                Logger::log(Auth::id(), 'admin_add_banner', "Created banner {$data['title']}");
            } else {
                $id = (int)$_POST['id'];
                $db->update('banners', $data, 'id = ?', [$id]);
                flash('success', 'Banner updated.');
                Logger::log(Auth::id(), 'admin_edit_banner', "Updated banner #{$id}");
            }
        }
        redirect('banners.php');
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $db->delete('banners', 'id = ?', [$id]);
        flash('success', 'Banner deleted.');
        Logger::log(Auth::id(), 'admin_delete_banner', "Deleted banner #{$id}");
        redirect('banners.php');
    }
}

// Compute stats
$totalBanners  = count($banners);
$activeBanners = 0; $inactiveBanners = 0;
$positionCounts = [];
foreach ($banners as $b) {
    if ($b['status'] === 'active') $activeBanners++; else $inactiveBanners++;
    $positionCounts[$b['position']] = ($positionCounts[$b['position']] ?? 0) + 1;
}
$uniquePositions = count($positionCounts);

$csrfInput = CSRF::field();
require_once 'includes/layout.php';
adminHeader('Ad Banner Management', 'banners');
?>

<style>
/* ── Hero ─────────────────────────────────────────────────────────────── */
.bn-hero {
    background: linear-gradient(135deg,#0F172A 0%,#1E1B4B 40%,#4F46E5 70%,#DB2777 100%);
    border-radius:16px; color:#fff; padding:22px 20px; margin-bottom:18px;
    display:flex; align-items:center; justify-content:space-between;
    gap:12px; flex-wrap:wrap; position:relative; overflow:hidden;
    box-shadow:0 14px 32px -12px rgba(79,70,229,.6);
}
.bn-hero::before {
    content:''; position:absolute; inset:0; pointer-events:none;
    background:url("data:image/svg+xml,%3Csvg width='460' height='160' xmlns='http://www.w3.org/2000/svg'%3E%3Ccircle cx='420' cy='20' r='140' fill='rgba(255,255,255,0.06)'/%3E%3Ccircle cx='30' cy='150' r='90' fill='rgba(255,255,255,0.04)'/%3E%3C/svg%3E") no-repeat right center;
}
.bn-hero-text { position:relative; flex:1; min-width:0; }
.bn-hero h1   { font-size:20px; font-weight:800; margin:0 0 4px; }
.bn-hero p    { opacity:.85; font-size:13px; margin:0; }
.bn-hero-actions { display:flex; gap:8px; flex-wrap:wrap; position:relative; }
.bn-btn-white { background:#fff; color:#4F46E5; border:none; font-weight:700; font-size:13px;
    padding:9px 18px; border-radius:9px; cursor:pointer; transition:.2s; }
.bn-btn-white:hover { background:#f0efff; transform:translateY(-1px); }

/* ── Stats ───────────────────────────────────────────────────────────── */
.bn-stats { display:grid; grid-template-columns:repeat(4,1fr); gap:14px; margin-bottom:18px; }
.bn-stat {
    background:var(--card-bg); border-radius:14px; padding:16px 18px;
    box-shadow:var(--shadow); border-top:3px solid var(--s-color,#4F46E5);
    display:flex; align-items:center; gap:12px;
    transition:transform .2s,box-shadow .2s; min-width:0;
}
.bn-stat:hover { transform:translateY(-3px); box-shadow:var(--shadow-lg); }
.bn-stat-ic { width:44px; height:44px; border-radius:11px; display:grid; place-items:center; font-size:18px; flex-shrink:0; }
.bn-stat-label { font-size:10px; font-weight:700; color:var(--gray-500); text-transform:uppercase; letter-spacing:.6px; }
.bn-stat-val   { font-size:24px; font-weight:800; color:var(--gray-900); line-height:1.1; }
@media(max-width:860px) { .bn-stats { grid-template-columns:repeat(2,1fr); } }
@media(max-width:400px) { .bn-stats { gap:10px; } .bn-stat { padding:12px 14px; } .bn-stat-val { font-size:20px; } }

/* ── Toolbar ─────────────────────────────────────────────────────────── */
.bn-toolbar {
    background:var(--card-bg); border-radius:14px; padding:14px 16px;
    box-shadow:var(--shadow); margin-bottom:18px;
    display:flex; align-items:center; justify-content:space-between; gap:10px; flex-wrap:wrap;
}
.bn-toolbar-info { font-size:13px; color:var(--gray-500); }

/* ── Edit card ───────────────────────────────────────────────────────── */
.bn-edit-head {
    background:linear-gradient(135deg,#4F46E5,#DB2777);
    padding:16px 20px; display:flex; align-items:center;
    justify-content:space-between; gap:10px; flex-wrap:wrap;
    border-radius:14px 14px 0 0;
}
.bn-edit-head h2 { font-size:15px; font-weight:700; color:#fff; margin:0; }

/* ── Banner cards grid ───────────────────────────────────────────────── */
.bn-grid {
    display:grid; grid-template-columns:repeat(auto-fill,minmax(300px,1fr)); gap:16px;
    margin-bottom:24px;
}
@media(max-width:640px) { .bn-grid { grid-template-columns:1fr; } }

/* ── Single banner card ──────────────────────────────────────────────── */
.bn-card {
    background:var(--card-bg); border-radius:14px; box-shadow:var(--shadow);
    border:1px solid var(--border); overflow:hidden;
    display:flex; flex-direction:column;
    transition:transform .22s,box-shadow .22s,border-color .22s;
}
.bn-card:hover { transform:translateY(-3px); box-shadow:var(--shadow-lg); border-color:rgba(79,70,229,.25); }

.bn-card-stripe { height:4px; width:100%; }
.bn-card-stripe-active   { background:linear-gradient(90deg,#4F46E5,#DB2777); }
.bn-card-stripe-inactive { background:linear-gradient(90deg,#94A3B8,#CBD5E1); }

.bn-card-body { padding:16px; flex:1; }
.bn-card-top { display:flex; align-items:flex-start; justify-content:space-between; gap:10px; margin-bottom:12px; }
.bn-card-ic {
    width:44px; height:44px; border-radius:12px; flex-shrink:0;
    display:grid; place-items:center; font-size:22px; color:#fff;
    background:linear-gradient(135deg,#4F46E5,#DB2777);
    box-shadow:0 6px 16px -4px rgba(79,70,229,.45);
}
.bn-card-title { font-size:15px; font-weight:700; color:var(--gray-900); margin-bottom:8px; line-height:1.3; }

.bn-position-chip {
    display:inline-flex; align-items:center; gap:5px; padding:3px 10px;
    border-radius:999px; font-size:11px; font-weight:700;
    background:var(--gray-100); color:var(--gray-700); margin-bottom:10px;
}
.bn-status-chip { font-size:11px; font-weight:700; padding:3px 10px; border-radius:999px; white-space:nowrap; }
.bn-chip-active   { background:#DCFCE7; color:#16A34A; }
.bn-chip-inactive { background:#FEF3C7; color:#D97706; }

.bn-code-preview {
    background:var(--gray-50); border:1px solid var(--border); border-radius:8px;
    padding:8px 12px; font-size:11px; font-family:'SF Mono','Consolas',monospace;
    color:var(--gray-600); line-height:1.4; overflow:hidden;
    display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical;
}

.bn-card-footer {
    padding:12px 16px; border-top:1px solid var(--border);
    display:flex; align-items:center; gap:8px; background:var(--gray-50);
}
.bn-act-btn {
    display:inline-flex; align-items:center; gap:5px;
    padding:7px 14px; border-radius:8px; font-size:12px; font-weight:600;
    border:1px solid var(--border); background:var(--card-bg);
    color:var(--gray-700); cursor:pointer; transition:all .18s; text-decoration:none;
}
.bn-act-btn:hover { border-color:var(--primary); color:var(--primary); background:#F5F3FF; }
.bn-act-del { margin-left:auto; }
.bn-act-del:hover { border-color:#EF4444; color:#EF4444; background:#FEF2F2; }

/* Empty state */
.bn-empty { grid-column:1/-1; text-align:center; padding:52px 20px;
    background:var(--card-bg); border:2px dashed var(--border); border-radius:14px; color:var(--gray-400); }
.bn-empty-ic { font-size:44px; display:block; margin-bottom:12px; }

/* ── Modal ───────────────────────────────────────────────────────────── */
.bn-modal { max-width:560px; border-radius:18px; overflow:hidden; }
.bn-modal-head {
    background:linear-gradient(135deg,#4F46E5,#DB2777);
    padding:20px 24px; display:flex; align-items:center; gap:14px; position:relative;
}
.bn-modal-ic { width:46px; height:46px; flex-shrink:0; border-radius:13px;
    background:rgba(255,255,255,.2); display:grid; place-items:center; font-size:22px; }
.bn-modal-head h3 { font-size:17px; font-weight:800; color:#fff; margin:0; }
.bn-modal-head p  { font-size:12px; opacity:.8; margin:2px 0 0; }
.bn-modal-close {
    position:absolute; top:14px; right:16px;
    width:32px; height:32px; border-radius:8px; border:none;
    background:rgba(255,255,255,.18); color:#fff; font-size:18px;
    cursor:pointer; display:grid; place-items:center; transition:all .2s;
}
.bn-modal-close:hover { background:rgba(255,255,255,.32); transform:rotate(90deg); }
.bn-modal-body { padding:20px 24px 8px; max-height:65vh; overflow-y:auto; }
.bn-modal-foot { padding:14px 24px 20px; border-top:1px solid var(--border);
    display:flex; align-items:center; justify-content:flex-end; gap:10px; }
@media(max-width:500px) {
    .bn-modal-body { padding:14px 16px 8px; }
    .bn-modal-foot { padding:12px 16px 16px; }
    .bn-modal-head  { padding:16px; }
}
</style>

<!-- ════ HERO ════ -->
<div class="bn-hero">
    <div class="bn-hero-text">
        <h1>🖼️ Ad Banner Management</h1>
        <p><?= number_format($totalBanners) ?> banners across <?= $uniquePositions ?> position<?= $uniquePositions !== 1 ? 's' : '' ?> &mdash; manage your ad placements.</p>
    </div>
    <div class="bn-hero-actions">
        <button class="bn-btn-white" data-modal="bannerModal">＋ Add Banner</button>
    </div>
</div>

<!-- ════ STATS ════ -->
<div class="bn-stats">
    <div class="bn-stat" style="--s-color:#6366F1;">
        <div class="bn-stat-ic" style="background:#EDE9FE;">🖼️</div>
        <div>
            <div class="bn-stat-label">Total Banners</div>
            <div class="bn-stat-val"><?= number_format($totalBanners) ?></div>
        </div>
    </div>
    <div class="bn-stat" style="--s-color:#10B981;">
        <div class="bn-stat-ic" style="background:#DCFCE7;">✅</div>
        <div>
            <div class="bn-stat-label">Active</div>
            <div class="bn-stat-val"><?= number_format($activeBanners) ?></div>
        </div>
    </div>
    <div class="bn-stat" style="--s-color:#F59E0B;">
        <div class="bn-stat-ic" style="background:#FEF3C7;">⏸️</div>
        <div>
            <div class="bn-stat-label">Inactive</div>
            <div class="bn-stat-val"><?= number_format($inactiveBanners) ?></div>
        </div>
    </div>
    <div class="bn-stat" style="--s-color:#DB2777;">
        <div class="bn-stat-ic" style="background:#FCE7F3;">📍</div>
        <div>
            <div class="bn-stat-label">Positions Used</div>
            <div class="bn-stat-val"><?= number_format($uniquePositions) ?></div>
        </div>
    </div>
</div>

<?php if ($editBanner): ?>
<!-- ════ EDIT CARD ════ -->
<div class="card" style="margin-bottom:18px;border-radius:14px;overflow:hidden;">
    <div class="bn-edit-head">
        <h2>✏️ Edit Banner #<?= e($editBanner['id']) ?> — <?= e($editBanner['title']) ?></h2>
        <a href="banners.php" class="btn btn-sm"
           style="background:rgba(255,255,255,.2);color:#fff;border:1px solid rgba(255,255,255,.35);">✕ Cancel</a>
    </div>
    <div class="card-body">
        <form method="POST">
            <?= $csrfInput ?>
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" value="<?= e($editBanner['id']) ?>">
            <?php $fv = $editBanner; include 'includes/banner-form-fields.php'; ?>
            <div style="display:flex;justify-content:flex-end;margin-top:8px;">
                <button type="submit" class="btn btn-primary">💾 Update Banner</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- ════ TOOLBAR ════ -->
<div class="bn-toolbar">
    <span class="bn-toolbar-info">
        <?= number_format($totalBanners) ?> banner<?= $totalBanners !== 1 ? 's' : '' ?> total
        &bull; <?= number_format($activeBanners) ?> active
    </span>
    <button class="btn btn-primary btn-sm" data-modal="bannerModal">＋ Add Banner</button>
</div>

<!-- ════ BANNER GRID ════ -->
<div class="bn-grid">
    <?php if (empty($banners)): ?>
    <div class="bn-empty">
        <span class="bn-empty-ic">🖼️</span>
        <p>No banners yet. Add your first ad placement.</p>
    </div>
    <?php endif; ?>
    <?php
    $positionIcons = [
        'header'=>'🔝','sidebar'=>'◀️','between_tasks'=>'⚡',
        'dashboard'=>'🏠','profile'=>'👤','footer'=>'⬇️','popup'=>'💬',
    ];
    foreach ($banners as $b):
        $stripeClass = 'bn-card-stripe-' . $b['status'];
        $chipClass   = 'bn-status-chip bn-chip-' . $b['status'];
        $posIcon     = $positionIcons[$b['position']] ?? '📍';
        $codePreview = mb_substr(strip_tags($b['code']), 0, 80);
    ?>
    <div class="bn-card">
        <div class="bn-card-stripe <?= $stripeClass ?>"></div>
        <div class="bn-card-body">
            <div class="bn-card-top">
                <div class="bn-card-ic"><?= $posIcon ?></div>
                <span class="<?= $chipClass ?>"><?= ucfirst($b['status']) ?></span>
            </div>
            <div class="bn-card-title"><?= e($b['title']) ?></div>
            <div class="bn-position-chip">
                📍 <?= str_replace('_', ' ', ucfirst($b['position'])) ?>
            </div>
            <?php if (!empty(trim($b['code']))): ?>
            <div class="bn-code-preview"><?= e($codePreview) ?><?= mb_strlen(strip_tags($b['code'])) > 80 ? '…' : '' ?></div>
            <?php endif; ?>
        </div>
        <div class="bn-card-footer">
            <a href="banners.php?edit=<?= (int)$b['id'] ?>" class="bn-act-btn">✏️ Edit</a>
            <form method="POST" style="display:inline-flex;">
                <?= $csrfInput ?>
                <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
                <button type="submit" name="action" value="delete" class="bn-act-btn bn-act-del"
                    onclick="return confirm('Delete this banner?')">🗑 Delete</button>
            </form>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- ════ ADD MODAL ════ -->
<div class="modal-overlay" id="bannerModal">
    <div class="modal bn-modal">
        <div class="bn-modal-head">
            <div class="bn-modal-ic">🖼️</div>
            <div>
                <h3>Create Ad Banner</h3>
                <p>Add a new ad placement to your platform</p>
            </div>
            <button class="modal-close bn-modal-close" type="button">&times;</button>
        </div>
        <form method="POST">
            <?= $csrfInput ?>
            <input type="hidden" name="action" value="add">
            <div class="bn-modal-body">
                <?php $fv = ['title'=>'','position'=>'header','code'=>'','status'=>'active']; include 'includes/banner-form-fields.php'; ?>
            </div>
            <div class="bn-modal-foot">
                <button type="button" class="btn btn-outline btn-sm modal-close">Cancel</button>
                <button type="submit" class="btn btn-primary btn-sm"
                    style="background:linear-gradient(135deg,#4F46E5,#DB2777);border:none;box-shadow:0 4px 14px -4px rgba(79,70,229,.6);">
                    ✓ Create Banner
                </button>
            </div>
        </form>
    </div>
</div>

<?php adminFooter(); ?>
