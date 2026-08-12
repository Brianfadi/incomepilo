<?php
require_once '../core/bootstrap.php';
Session::start();
Auth::requireAdmin();
$db = Database::getInstance();

$rewards = $db->fetchAll("SELECT * FROM spin_rewards ORDER BY id ASC");
$types = ['cash','bonus','referral_boost','free_spin','no_reward'];

$editRw = null;
if (isset($_GET['edit'])) {
    $editRw = $db->fetch("SELECT * FROM spin_rewards WHERE id = ?", [(int)$_GET['edit']]);
}

if (is_post() && CSRF::verify($_POST[CSRF_TOKEN_NAME] ?? '')) {
    $action = $_POST['action'] ?? '';

    if ($action === 'add' || $action === 'edit') {
        $data = [
            'label'       => trim($_POST['label'] ?? ''),
            'type'        => $_POST['type'] ?? 'cash',
            'value'       => (float)($_POST['value'] ?? 0),
            'probability' => (float)($_POST['probability'] ?? 0),
            'color'       => trim($_POST['color'] ?? '#6366f1'),
            'status'      => $_POST['status'] ?? 'active',
        ];
        if ($data['label'] === '') {
            flash('error', 'Label is required.');
        } elseif (!in_array($data['type'], $types)) {
            flash('error', 'Invalid reward type.');
        } else {
            if ($action === 'add') {
                $db->insert('spin_rewards', $data);
                flash('success', 'Spin reward created.');
                Logger::log(Auth::id(), 'admin_add_spin', "Created spin reward {$data['label']}");
            } else {
                $id = (int)$_POST['id'];
                $db->update('spin_rewards', $data, 'id = ?', [$id]);
                flash('success', 'Spin reward updated.');
                Logger::log(Auth::id(), 'admin_edit_spin', "Updated spin reward #{$id}");
            }
        }
        redirect('spin.php');
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $db->delete('spin_rewards', 'id = ?', [$id]);
        flash('success', 'Spin reward deleted.');
        Logger::log(Auth::id(), 'admin_delete_spin', "Deleted spin reward #{$id}");
        redirect('spin.php');
    }
}

// Compute stats
$totalRewards  = count($rewards);
$activeRewards = 0; $inactiveRewards = 0;
$totalProb = 0; $cashRewards = 0;
foreach ($rewards as $r) {
    if ($r['status'] === 'active') $activeRewards++; else $inactiveRewards++;
    $totalProb  += (float)($r['probability'] ?? 0);
    if ($r['type'] === 'cash') $cashRewards++;
}

$csrfInput = CSRF::field();
require_once 'includes/layout.php';
adminHeader('Spin Rewards', 'spin');
?>

<style>
/* ── Hero ─────────────────────────────────────────────────────────────── */
.sp-hero {
    background: linear-gradient(135deg,#7C3AED 0%,#4F46E5 40%,#F59E0B 100%);
    border-radius:16px; color:#fff; padding:22px 20px; margin-bottom:18px;
    display:flex; align-items:center; justify-content:space-between;
    gap:12px; flex-wrap:wrap; position:relative; overflow:hidden;
    box-shadow:0 14px 32px -12px rgba(124,58,237,.6);
}
.sp-hero::before {
    content:''; position:absolute; inset:0; pointer-events:none;
    background:url("data:image/svg+xml,%3Csvg width='460' height='160' xmlns='http://www.w3.org/2000/svg'%3E%3Ccircle cx='420' cy='20' r='140' fill='rgba(255,255,255,0.07)'/%3E%3Ccircle cx='30' cy='150' r='90' fill='rgba(255,255,255,0.04)'/%3E%3C/svg%3E") no-repeat right center;
}
.sp-hero-text { position:relative; flex:1; min-width:0; }
.sp-hero h1   { font-size:20px; font-weight:800; margin:0 0 4px; }
.sp-hero p    { opacity:.85; font-size:13px; margin:0; }
.sp-hero-actions { display:flex; gap:8px; flex-wrap:wrap; position:relative; }
.sp-btn-white { background:#fff; color:#7C3AED; border:none; font-weight:700; font-size:13px;
    padding:9px 18px; border-radius:9px; cursor:pointer; transition:.2s; }
.sp-btn-white:hover { background:#f5f3ff; transform:translateY(-1px); }

/* ── Stats ───────────────────────────────────────────────────────────── */
.sp-stats { display:grid; grid-template-columns:repeat(4,1fr); gap:14px; margin-bottom:18px; }
.sp-stat {
    background:var(--card-bg); border-radius:14px; padding:16px 18px;
    box-shadow:var(--shadow); border-top:3px solid var(--s-color,#7C3AED);
    display:flex; align-items:center; gap:12px;
    transition:transform .2s,box-shadow .2s; min-width:0;
}
.sp-stat:hover { transform:translateY(-3px); box-shadow:var(--shadow-lg); }
.sp-stat-ic { width:44px; height:44px; border-radius:11px; display:grid; place-items:center; font-size:18px; flex-shrink:0; }
.sp-stat-label { font-size:10px; font-weight:700; color:var(--gray-500); text-transform:uppercase; letter-spacing:.6px; }
.sp-stat-val   { font-size:24px; font-weight:800; color:var(--gray-900); line-height:1.1; }
@media(max-width:860px) { .sp-stats { grid-template-columns:repeat(2,1fr); } }
@media(max-width:400px) { .sp-stats { gap:10px; } .sp-stat { padding:12px 14px; } .sp-stat-val { font-size:20px; } }

/* ── Toolbar ─────────────────────────────────────────────────────────── */
.sp-toolbar {
    background:var(--card-bg); border-radius:14px; padding:14px 16px;
    box-shadow:var(--shadow); margin-bottom:18px;
    display:flex; align-items:center; justify-content:space-between; gap:10px; flex-wrap:wrap;
}
.sp-toolbar-info { font-size:13px; color:var(--gray-500); }

/* ── Prob warning ────────────────────────────────────────────────────── */
.sp-prob-bar {
    background:var(--card-bg); border-radius:14px; padding:14px 18px;
    box-shadow:var(--shadow); margin-bottom:18px;
    display:flex; align-items:center; gap:14px; flex-wrap:wrap;
}
.sp-prob-label { font-size:13px; font-weight:700; color:var(--gray-700); white-space:nowrap; }
.sp-prob-track { flex:1; height:8px; background:var(--gray-100); border-radius:999px; overflow:hidden; min-width:80px; }
.sp-prob-fill  { height:100%; border-radius:999px; transition:width .4s; }
.sp-prob-fill-ok   { background:linear-gradient(90deg,#10B981,#059669); }
.sp-prob-fill-over { background:linear-gradient(90deg,#EF4444,#DC2626); }
.sp-prob-val { font-size:13px; font-weight:800; white-space:nowrap; }
.sp-prob-ok   { color:#16A34A; }
.sp-prob-over { color:#DC2626; }

/* ── Edit card ───────────────────────────────────────────────────────── */
.sp-edit-head {
    background:linear-gradient(135deg,#7C3AED,#F59E0B);
    padding:16px 20px; display:flex; align-items:center;
    justify-content:space-between; gap:10px; flex-wrap:wrap;
    border-radius:14px 14px 0 0;
}
.sp-edit-head h2 { font-size:15px; font-weight:700; color:#fff; margin:0; }

/* ── Reward cards grid ───────────────────────────────────────────────── */
.sp-grid {
    display:grid; grid-template-columns:repeat(auto-fill,minmax(240px,1fr)); gap:16px;
    margin-bottom:24px;
}
@media(max-width:640px) { .sp-grid { grid-template-columns:1fr; } }

/* ── Single reward card ──────────────────────────────────────────────── */
.sp-card {
    background:var(--card-bg); border-radius:14px; box-shadow:var(--shadow);
    border:1px solid var(--border); overflow:hidden;
    display:flex; flex-direction:column;
    transition:transform .22s,box-shadow .22s,border-color .22s;
}
.sp-card:hover { transform:translateY(-3px); box-shadow:var(--shadow-lg); border-color:rgba(124,58,237,.25); }

.sp-card-color-bar { height:5px; width:100%; }
.sp-card-body { padding:16px; flex:1; }
.sp-card-top { display:flex; align-items:center; justify-content:space-between; gap:10px; margin-bottom:12px; }

.sp-card-ic {
    width:44px; height:44px; border-radius:12px; flex-shrink:0;
    display:grid; place-items:center; font-size:22px; font-weight:900;
    color:#fff; box-shadow:0 4px 12px -3px rgba(0,0,0,.25);
}
.sp-card-title { font-size:15px; font-weight:700; color:var(--gray-900); margin-bottom:4px; }
.sp-status-chip { font-size:11px; font-weight:700; padding:3px 10px; border-radius:999px; }
.sp-chip-active   { background:#DCFCE7; color:#16A34A; }
.sp-chip-inactive { background:#FEF3C7; color:#D97706; }

.sp-type-chip { display:inline-flex; padding:3px 9px; border-radius:999px;
    font-size:11px; font-weight:700; background:var(--gray-100); color:var(--gray-600);
    margin-bottom:12px; }

.sp-card-stats { display:grid; grid-template-columns:1fr 1fr; gap:8px; }
.sp-mini-stat {
    background:var(--gray-50); border:1px solid var(--border); border-radius:8px;
    padding:8px 10px; display:flex; flex-direction:column; gap:2px;
}
.sp-mini-label { font-size:9px; font-weight:700; text-transform:uppercase; letter-spacing:.5px; color:var(--gray-400); }
.sp-mini-val   { font-size:14px; font-weight:800; color:var(--gray-800); }
.sp-mini-val.reward { color:#7C3AED; }

.sp-card-footer {
    padding:12px 16px; border-top:1px solid var(--border);
    display:flex; align-items:center; gap:8px; background:var(--gray-50);
}
.sp-act-btn {
    display:inline-flex; align-items:center; gap:5px;
    padding:7px 14px; border-radius:8px; font-size:12px; font-weight:600;
    border:1px solid var(--border); background:var(--card-bg);
    color:var(--gray-700); cursor:pointer; transition:all .18s; text-decoration:none;
}
.sp-act-btn:hover { border-color:#7C3AED; color:#7C3AED; background:#F5F3FF; }
.sp-act-del { margin-left:auto; }
.sp-act-del:hover { border-color:#EF4444; color:#EF4444; background:#FEF2F2; }

/* Empty state */
.sp-empty { grid-column:1/-1; text-align:center; padding:52px 20px;
    background:var(--card-bg); border:2px dashed var(--border); border-radius:14px; color:var(--gray-400); }
.sp-empty-ic { font-size:44px; display:block; margin-bottom:12px; }

/* ── Modal ───────────────────────────────────────────────────────────── */
.sp-modal { max-width:520px; border-radius:18px; overflow:hidden; }
.sp-modal-head {
    background:linear-gradient(135deg,#7C3AED,#F59E0B);
    padding:20px 24px; display:flex; align-items:center; gap:14px; position:relative;
}
.sp-modal-ic { width:46px; height:46px; flex-shrink:0; border-radius:13px;
    background:rgba(255,255,255,.2); display:grid; place-items:center; font-size:22px; }
.sp-modal-head h3 { font-size:17px; font-weight:800; color:#fff; margin:0; }
.sp-modal-head p  { font-size:12px; opacity:.8; margin:2px 0 0; }
.sp-modal-close {
    position:absolute; top:14px; right:16px;
    width:32px; height:32px; border-radius:8px; border:none;
    background:rgba(255,255,255,.18); color:#fff; font-size:18px;
    cursor:pointer; display:grid; place-items:center; transition:all .2s;
}
.sp-modal-close:hover { background:rgba(255,255,255,.32); transform:rotate(90deg); }
.sp-modal-body { padding:20px 24px 8px; max-height:65vh; overflow-y:auto; }
.sp-modal-foot { padding:14px 24px 20px; border-top:1px solid var(--border);
    display:flex; align-items:center; justify-content:flex-end; gap:10px; }
@media(max-width:500px) {
    .sp-modal-body { padding:14px 16px 8px; }
    .sp-modal-foot { padding:12px 16px 16px; }
    .sp-modal-head  { padding:16px; }
}
</style>

<!-- ════ HERO ════ -->
<div class="sp-hero">
    <div class="sp-hero-text">
        <h1>🎰 Spin Rewards</h1>
        <p><?= number_format($totalRewards) ?> reward<?= $totalRewards !== 1 ? 's' : '' ?> configured &mdash; manage your spin wheel prizes.</p>
    </div>
    <div class="sp-hero-actions">
        <button class="sp-btn-white" data-modal="spinModal">＋ Add Reward</button>
    </div>
</div>

<!-- ════ STATS ════ -->
<div class="sp-stats">
    <div class="sp-stat" style="--s-color:#7C3AED;">
        <div class="sp-stat-ic" style="background:#EDE9FE;">🎰</div>
        <div>
            <div class="sp-stat-label">Total Rewards</div>
            <div class="sp-stat-val"><?= number_format($totalRewards) ?></div>
        </div>
    </div>
    <div class="sp-stat" style="--s-color:#10B981;">
        <div class="sp-stat-ic" style="background:#DCFCE7;">✅</div>
        <div>
            <div class="sp-stat-label">Active</div>
            <div class="sp-stat-val"><?= number_format($activeRewards) ?></div>
        </div>
    </div>
    <div class="sp-stat" style="--s-color:#F59E0B;">
        <div class="sp-stat-ic" style="background:#FEF3C7;">💵</div>
        <div>
            <div class="sp-stat-label">Cash Rewards</div>
            <div class="sp-stat-val"><?= number_format($cashRewards) ?></div>
        </div>
    </div>
    <div class="sp-stat" style="--s-color:<?= abs($totalProb - 100) < 0.01 ? '#10B981' : ($totalProb > 100 ? '#EF4444' : '#F59E0B') ?>;">
        <div class="sp-stat-ic" style="background:<?= abs($totalProb - 100) < 0.01 ? '#DCFCE7' : ($totalProb > 100 ? '#FEE2E2' : '#FEF3C7') ?>;">🎯</div>
        <div>
            <div class="sp-stat-label">Total Probability</div>
            <div class="sp-stat-val" style="color:<?= abs($totalProb - 100) < 0.01 ? '#16A34A' : ($totalProb > 100 ? '#DC2626' : '#D97706') ?>;"><?= number_format($totalProb, 1) ?>%</div>
        </div>
    </div>
</div>

<!-- ════ PROBABILITY BAR ════ -->
<?php $probPct = min($totalProb, 100); $probOver = $totalProb > 100; ?>
<div class="sp-prob-bar">
    <span class="sp-prob-label">🎯 Probability coverage:</span>
    <div class="sp-prob-track">
        <div class="sp-prob-fill <?= $probOver ? 'sp-prob-fill-over' : 'sp-prob-fill-ok' ?>"
             style="width:<?= $probPct ?>%"></div>
    </div>
    <span class="sp-prob-val <?= $probOver ? 'sp-prob-over' : 'sp-prob-ok' ?>">
        <?= number_format($totalProb, 2) ?>%
        <?= abs($totalProb - 100) < 0.01 ? '✅' : ($probOver ? '⚠️ Over 100%' : '— target: 100%') ?>
    </span>
</div>

<?php if ($editRw): ?>
<!-- ════ EDIT CARD ════ -->
<div class="card" style="margin-bottom:18px;border-radius:14px;overflow:hidden;">
    <div class="sp-edit-head">
        <h2>✏️ Edit Reward #<?= e($editRw['id']) ?> — <?= e($editRw['label']) ?></h2>
        <a href="spin.php" class="btn btn-sm"
           style="background:rgba(255,255,255,.2);color:#fff;border:1px solid rgba(255,255,255,.35);">✕ Cancel</a>
    </div>
    <div class="card-body">
        <form method="POST">
            <?= $csrfInput ?>
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" value="<?= e($editRw['id']) ?>">
            <?php $fv = $editRw; include 'includes/spin-form-fields.php'; ?>
            <div style="display:flex;justify-content:flex-end;margin-top:8px;">
                <button type="submit" class="btn btn-primary">💾 Update Reward</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- ════ TOOLBAR ════ -->
<div class="sp-toolbar">
    <span class="sp-toolbar-info">
        <?= number_format($totalRewards) ?> reward<?= $totalRewards !== 1 ? 's' : '' ?>
        &bull; <?= number_format($activeRewards) ?> active
    </span>
    <button class="btn btn-primary btn-sm" data-modal="spinModal">＋ Add Reward</button>
</div>

<!-- ════ REWARDS GRID ════ -->
<?php
$typeIcons = [
    'cash'=>'💵','bonus'=>'🎁','referral_boost'=>'🔗',
    'free_spin'=>'🔄','no_reward'=>'😔',
];
?>
<div class="sp-grid">
    <?php if (empty($rewards)): ?>
    <div class="sp-empty">
        <span class="sp-empty-ic">🎰</span>
        <p>No rewards configured yet. Add your first spin prize.</p>
    </div>
    <?php endif; ?>
    <?php foreach ($rewards as $r):
        $typeIcon  = $typeIcons[$r['type']] ?? '🎁';
        $chipClass = 'sp-status-chip sp-chip-' . $r['status'];
    ?>
    <div class="sp-card">
        <div class="sp-card-color-bar" style="background:<?= e($r['color']) ?>;"></div>
        <div class="sp-card-body">
            <div class="sp-card-top">
                <div class="sp-card-ic" style="background:<?= e($r['color']) ?>;"><?= $typeIcon ?></div>
                <span class="<?= $chipClass ?>"><?= ucfirst($r['status']) ?></span>
            </div>
            <div class="sp-card-title"><?= e($r['label']) ?></div>
            <div class="sp-type-chip"><?= str_replace('_',' ',ucfirst($r['type'])) ?></div>
            <div class="sp-card-stats">
                <div class="sp-mini-stat">
                    <span class="sp-mini-label">Value</span>
                    <span class="sp-mini-val reward">
                        <?= $r['type'] === 'no_reward' ? '—' : e($r['value']) ?>
                    </span>
                </div>
                <div class="sp-mini-stat">
                    <span class="sp-mini-label">Probability</span>
                    <span class="sp-mini-val"><?= number_format((float)$r['probability'],2) ?>%</span>
                </div>
            </div>
        </div>
        <div class="sp-card-footer">
            <a href="spin.php?edit=<?= (int)$r['id'] ?>" class="sp-act-btn">✏️ Edit</a>
            <form method="POST" style="display:inline-flex;">
                <?= $csrfInput ?>
                <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                <button type="submit" name="action" value="delete" class="sp-act-btn sp-act-del"
                    onclick="return confirm('Delete this reward?')">🗑 Delete</button>
            </form>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- ════ ADD MODAL ════ -->
<div class="modal-overlay" id="spinModal">
    <div class="modal sp-modal">
        <div class="sp-modal-head">
            <div class="sp-modal-ic">🎰</div>
            <div>
                <h3>Create Spin Reward</h3>
                <p>Add a new prize to the spin wheel</p>
            </div>
            <button class="modal-close sp-modal-close" type="button">&times;</button>
        </div>
        <form method="POST">
            <?= $csrfInput ?>
            <input type="hidden" name="action" value="add">
            <div class="sp-modal-body">
                <?php $fv = ['label'=>'','type'=>'cash','value'=>'','probability'=>'','color'=>'#6366f1','status'=>'active']; include 'includes/spin-form-fields.php'; ?>
            </div>
            <div class="sp-modal-foot">
                <button type="button" class="btn btn-outline btn-sm modal-close">Cancel</button>
                <button type="submit" class="btn btn-primary btn-sm"
                    style="background:linear-gradient(135deg,#7C3AED,#F59E0B);border:none;box-shadow:0 4px 14px -4px rgba(124,58,237,.6);">
                    ✓ Create Reward
                </button>
            </div>
        </form>
    </div>
</div>

<?php adminFooter(); ?>
