<?php
require_once '../core/bootstrap.php';
Session::start();
Auth::requireAdmin();
$db = Database::getInstance();

$statusFilter = $_GET['status'] ?? '';
$types = ['visit','install','register','survey','screenshot','social','custom'];
$difficulties = ['easy','medium','hard'];

$where = '1';
$whereParams = [];
if ($statusFilter !== '') {
    $where .= ' AND status = ?';
    $whereParams[] = $statusFilter;
}

$tasks = $db->fetchAll("SELECT * FROM tasks WHERE {$where} ORDER BY created_at DESC", $whereParams);

$totalTasks = count($tasks);
$activeTasks = 0;
$expiredTasks = 0;
$totalRewardPool = 0;
foreach ($tasks as $t) {
    if ($t['status'] === 'active') $activeTasks++;
    if ($t['status'] === 'expired') $expiredTasks++;
    $totalRewardPool += (float)($t['reward'] ?? 0);
}

$taskTypeIcons = [
    'visit'      => '🌐', 'install' => '📲', 'register' => '📝',
    'survey'     => '📊', 'screenshot' => '📸', 'social' => '💬', 'custom' => '⚙️',
];

// Edit task prefill
$editTask = null;
if (isset($_GET['edit'])) {
    $editTask = $db->fetch("SELECT * FROM tasks WHERE id = ?", [(int)$_GET['edit']]);
}

function tasks_qs($override = []) {
    $params = ['status' => $_GET['status'] ?? ''];
    $params = array_merge($params, $override);
    $params = array_filter($params, function ($v) { return $v !== '' && $v !== null; });
    return http_build_query($params);
}

function parseDateTime($val) {
    if (empty($val)) return null;
    return str_replace('T', ' ', $val) . ':00';
}

if (is_post() && CSRF::verify($_POST[CSRF_TOKEN_NAME] ?? '')) {
    $action = $_POST['action'] ?? '';

    if ($action === 'add' || $action === 'edit') {
        $data = [
            'title'           => trim($_POST['title'] ?? ''),
            'description'     => trim($_POST['description'] ?? ''),
            'instructions'    => trim($_POST['instructions'] ?? ''),
            'type'            => $_POST['type'] ?? 'visit',
            'url'             => trim($_POST['url'] ?? ''),
            'reward'          => (float)($_POST['reward'] ?? 0),
            'difficulty'      => $_POST['difficulty'] ?? 'easy',
            'max_completions' => (int)($_POST['max_completions'] ?? 0),
            'expiry_date'     => parseDateTime($_POST['expiry_date'] ?? ''),
            'require_proof'   => isset($_POST['require_proof']) ? 1 : 0,
            'daily_limit'     => (int)($_POST['daily_limit'] ?? 0),
            'status'          => $_POST['status'] ?? 'active',
        ];
        if ($data['title'] === '') {
            flash('error', 'Title is required.');
        } elseif (!in_array($data['type'], $types)) {
            flash('error', 'Invalid task type.');
        } else {
            if ($action === 'add') {
                $data['created_by'] = Auth::id();
                $db->insert('tasks', $data);
                flash('success', 'Task created successfully.');
                Logger::log(Auth::id(), 'admin_add_task', "Created task {$data['title']}");
            } else {
                $id = (int)$_POST['id'];
                $db->update('tasks', $data, 'id = ?', [$id]);
                flash('success', 'Task updated successfully.');
                Logger::log(Auth::id(), 'admin_edit_task', "Updated task #{$id}");
            }
        }
        redirect('tasks.php?' . tasks_qs());
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $db->delete('tasks', 'id = ?', [$id]);
        flash('success', 'Task deleted.');
        Logger::log(Auth::id(), 'admin_delete_task', "Deleted task #{$id}");
        redirect('tasks.php?' . tasks_qs());
    }
}

$csrfInput = CSRF::field();
require_once 'includes/layout.php';
adminHeader('Task Management', 'tasks');
?>

<style>
/* ── Hero ─────────────────────────────────────────────────────────────── */
.tm-hero {
    background: linear-gradient(135deg,#4F46E5 0%,#7C3AED 55%,#DB2777 100%);
    border-radius:16px; color:#fff; padding:20px 18px; margin-bottom:18px;
    display:flex; align-items:center; justify-content:space-between;
    gap:12px; flex-wrap:wrap; position:relative; overflow:hidden;
    box-shadow:0 14px 32px -12px rgba(79,70,229,.55);
}
.tm-hero::before {
    content:''; position:absolute; inset:0; pointer-events:none;
    background:url("data:image/svg+xml,%3Csvg width='400' height='160' xmlns='http://www.w3.org/2000/svg'%3E%3Ccircle cx='360' cy='20' r='110' fill='rgba(255,255,255,0.07)'/%3E%3Ccircle cx='50' cy='140' r='70' fill='rgba(255,255,255,0.05)'/%3E%3C/svg%3E") no-repeat right center;
}
.tm-hero-text { position:relative; flex:1; min-width:0; }
.tm-hero h1 { font-size:20px; font-weight:800; margin:0 0 4px; }
.tm-hero p  { opacity:.85; font-size:13px; margin:0; }
.tm-hero-actions { display:flex; gap:8px; flex-wrap:wrap; position:relative; }
.tm-hero .btn-white { background:#fff; color:#4F46E5; border:none; font-weight:700; font-size:13px; padding:8px 16px; }
.tm-hero .btn-white:hover { background:#f0efff; }

/* ── Stat cards ──────────────────────────────────────────────────────── */
.tm-stats {
    display:grid; grid-template-columns:repeat(4,1fr); gap:14px; margin-bottom:18px;
}
.tm-stat {
    background:var(--card-bg); border-radius:14px; padding:16px 18px;
    box-shadow:var(--shadow); border-top:3px solid var(--s-color,#4F46E5);
    display:flex; align-items:center; gap:12px; transition:transform .2s,box-shadow .2s;
    min-width:0;
}
.tm-stat:hover { transform:translateY(-3px); box-shadow:var(--shadow-lg); }
.tm-stat-ic {
    width:44px; height:44px; border-radius:11px; display:grid; place-items:center;
    font-size:18px; flex-shrink:0;
}
.tm-stat-body { flex:1; min-width:0; }
.tm-stat-label { font-size:10px; font-weight:700; color:var(--gray-500);
    text-transform:uppercase; letter-spacing:.6px; }
.tm-stat-val { font-size:24px; font-weight:800; color:var(--gray-900); line-height:1.1; }
@media(max-width:860px) { .tm-stats { grid-template-columns:repeat(2,1fr); } }
@media(max-width:400px) { .tm-stats { gap:10px; } .tm-stat { padding:12px 14px; } .tm-stat-val { font-size:20px; } }

/* ── Filter bar ──────────────────────────────────────────────────────── */
.tm-filter {
    background:var(--card-bg); border-radius:14px; padding:14px 16px;
    box-shadow:var(--shadow); margin-bottom:18px;
    display:flex; align-items:center; gap:10px; flex-wrap:wrap;
}
.tm-filter form { display:flex; align-items:center; gap:8px; flex:1; flex-wrap:wrap; min-width:0; }
.tm-select {
    padding:9px 32px 9px 12px; border:2px solid var(--border); border-radius:10px;
    font-size:13px; font-weight:600; color:var(--gray-700); background:var(--white);
    appearance:none; cursor:pointer; transition:all .2s; font-family:inherit;
    background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='18' height='18' viewBox='0 0 24 24' fill='none' stroke='%2364748b' stroke-width='2'%3E%3Cpath d='M6 9l6 6 6-6'/%3E%3C/svg%3E");
    background-repeat:no-repeat; background-position:right 8px center; min-width:130px;
}
.tm-select:focus { outline:none; border-color:var(--primary); }
@media(max-width:560px) {
    .tm-filter { flex-direction:column; align-items:stretch; }
    .tm-filter form { width:100%; }
    .tm-select { width:100%; }
}

/* ── Task grid ───────────────────────────────────────────────────────── */
.tm-grid {
    display:grid;
    grid-template-columns:repeat(auto-fill, minmax(280px,1fr));
    gap:16px; margin-bottom:24px;
}
@media(max-width:640px) { .tm-grid { grid-template-columns:1fr; } }

/* ── Task card ───────────────────────────────────────────────────────── */
.tm-card {
    background:var(--card-bg); border-radius:14px; box-shadow:var(--shadow);
    border:1px solid var(--border); overflow:hidden; position:relative;
    transition:transform .22s, box-shadow .22s, border-color .22s;
    display:flex; flex-direction:column;
}
.tm-card:hover { transform:translateY(-4px); box-shadow:var(--shadow-lg); border-color:rgba(79,70,229,.25); }
.tm-card-stripe {
    height:4px; width:100%;
}
.tm-card-stripe-active   { background:linear-gradient(90deg,#4F46E5,#7C3AED); }
.tm-card-stripe-inactive { background:linear-gradient(90deg,#F59E0B,#D97706); }
.tm-card-stripe-expired  { background:linear-gradient(90deg,#94A3B8,#64748B); }

.tm-card-body { padding:16px; flex:1; }
.tm-card-top { display:flex; align-items:flex-start; justify-content:space-between; gap:10px; margin-bottom:12px; }
.tm-card-ic {
    width:46px; height:46px; border-radius:12px; flex-shrink:0;
    display:grid; place-items:center; font-size:22px; color:#fff;
    background:linear-gradient(135deg,#4F46E5,#7C3AED);
    box-shadow:0 6px 16px -4px rgba(79,70,229,.5);
}
.tm-card-ic-expired { background:linear-gradient(135deg,#94A3B8,#64748B); box-shadow:none; }

.tm-status-chip { font-size:11px; font-weight:700; padding:3px 10px;
    border-radius:999px; white-space:nowrap; }
.tm-chip-active   { background:#DCFCE7; color:#16A34A; }
.tm-chip-inactive { background:#FEF3C7; color:#D97706; }
.tm-chip-expired  { background:#F1F5F9; color:#64748B; }

.tm-card-title { font-size:15px; font-weight:700; color:var(--gray-900);
    margin-bottom:6px; line-height:1.3; }
.tm-card-desc  { font-size:12px; color:var(--gray-500); line-height:1.5;
    margin-bottom:12px; display:-webkit-box; -webkit-line-clamp:2;
    -webkit-box-orient:vertical; overflow:hidden; }

.tm-card-badges { display:flex; gap:6px; flex-wrap:wrap; margin-bottom:12px; }
.tm-badge { font-size:11px; font-weight:700; padding:3px 9px; border-radius:999px; }
.tm-badge-type { background:var(--gray-100); color:var(--gray-600); }
.tm-badge-easy   { background:#DCFCE7; color:#16A34A; }
.tm-badge-medium { background:#FEF3C7; color:#D97706; }
.tm-badge-hard   { background:#FEE2E2; color:#DC2626; }

.tm-card-stats { display:grid; grid-template-columns:repeat(3,1fr); gap:8px; margin-bottom:14px; }
.tm-mini-stat {
    background:var(--gray-50); border:1px solid var(--border); border-radius:8px;
    padding:8px 10px; display:flex; flex-direction:column; gap:2px;
}
.tm-mini-label { font-size:9px; font-weight:700; text-transform:uppercase;
    letter-spacing:.6px; color:var(--gray-400); }
.tm-mini-val   { font-size:13px; font-weight:700; color:var(--gray-800); }
.tm-mini-val.reward { color:var(--primary); }

.tm-card-footer {
    padding:12px 16px; border-top:1px solid var(--border);
    display:flex; align-items:center; gap:8px; background:var(--gray-50);
}
.tm-act-btn {
    display:inline-flex; align-items:center; gap:5px;
    padding:7px 14px; border-radius:8px; font-size:12px; font-weight:600;
    border:1px solid var(--border); background:var(--card-bg);
    color:var(--gray-700); cursor:pointer; transition:all .18s; text-decoration:none;
}
.tm-act-btn:hover { border-color:var(--primary); color:var(--primary); background:#F5F3FF; }
.tm-act-del { margin-left:auto; }
.tm-act-del:hover { border-color:#EF4444; color:#EF4444; background:#FEF2F2; }

/* ── Empty state ─────────────────────────────────────────────────────── */
.tm-empty {
    grid-column:1/-1; text-align:center; padding:52px 20px;
    background:var(--card-bg); border:2px dashed var(--border);
    border-radius:14px; color:var(--gray-400);
}
.tm-empty-ic { font-size:44px; margin-bottom:12px; display:block; }
.tm-empty h3 { font-size:16px; font-weight:700; color:var(--gray-600); margin-bottom:6px; }
.tm-empty p  { font-size:13px; }

/* ── Edit card ───────────────────────────────────────────────────────── */
.tm-edit-card { margin-bottom:20px; border-radius:14px; overflow:hidden; }
.tm-edit-head {
    background:linear-gradient(135deg,#4F46E5,#7C3AED);
    padding:16px 20px; display:flex; align-items:center;
    justify-content:space-between; color:#fff;
}
.tm-edit-head h2 { font-size:16px; font-weight:700; color:#fff; margin:0; }

/* ── Modal ───────────────────────────────────────────────────────────── */
.tm-modal { max-width:660px; border-radius:18px; overflow:hidden; }
.tm-modal-head {
    background:linear-gradient(135deg,#4F46E5,#7C3AED);
    padding:20px 24px; display:flex; align-items:center; gap:14px;
    position:relative;
}
.tm-modal-ic {
    width:46px; height:46px; flex-shrink:0; border-radius:13px;
    background:rgba(255,255,255,.2); display:grid; place-items:center; font-size:22px;
}
.tm-modal-head h3 { font-size:17px; font-weight:800; color:#fff; margin:0; }
.tm-modal-head p  { font-size:12px; opacity:.8; margin:2px 0 0; }
.tm-modal-close {
    position:absolute; top:14px; right:16px;
    width:32px; height:32px; border-radius:8px; border:none;
    background:rgba(255,255,255,.18); color:#fff; font-size:18px;
    cursor:pointer; display:grid; place-items:center; transition:all .2s;
}
.tm-modal-close:hover { background:rgba(255,255,255,.32); transform:rotate(90deg); }
.tm-modal-body { padding:20px 24px 8px; max-height:70vh; overflow-y:auto; }
.tm-modal-foot {
    padding:14px 24px 20px; border-top:1px solid var(--border);
    display:flex; align-items:center; justify-content:flex-end; gap:10px;
}
@media(max-width:560px) {
    .tm-modal-body { padding:14px 16px 8px; }
    .tm-modal-foot { padding:12px 16px 16px; }
    .tm-modal-head  { padding:16px; }
}

/* ── Task form fields ─────────────────────────────────────────────────── */
.tf-section {
    padding:14px 16px; margin-bottom:14px; border-radius:10px;
    background:var(--gray-50); border:1px solid var(--border);
}
.tf-section-title {
    font-size:11px; font-weight:800; color:var(--primary); text-transform:uppercase;
    letter-spacing:.8px; margin-bottom:10px;
}
.tf-grid {
    display:grid; grid-template-columns:1fr 1fr; gap:12px;
}
.tf-span-2 { grid-column:1/-1; }
.tf-switch { display:flex; align-items:center; gap:10px; }
.tf-switch-label { font-size:13px; font-weight:600; color:var(--gray-700); }
@media(max-width:500px) { .tf-grid { grid-template-columns:1fr; } .tf-span-2 { grid-column:1; } }
</style>


<!-- ════ HERO ════ -->
<div class="tm-hero">
    <div class="tm-hero-text">
        <h1>📋 Task Management</h1>
        <p><?= number_format($totalTasks) ?> tasks total &mdash; create and manage earning tasks for your users.</p>
    </div>
    <div class="tm-hero-actions">
        <button class="btn tm-hero .btn-white" data-modal="taskModal"
            style="background:#fff;color:#4F46E5;border:none;font-weight:700;font-size:13px;padding:8px 16px;">
            ＋ Add Task
        </button>
    </div>
</div>

<!-- ════ STATS ════ -->
<div class="tm-stats">
    <div class="tm-stat" style="--s-color:#6366F1;">
        <div class="tm-stat-ic" style="background:#EDE9FE;">📋</div>
        <div class="tm-stat-body">
            <div class="tm-stat-label">Total Tasks</div>
            <div class="tm-stat-val"><?= number_format($totalTasks) ?></div>
        </div>
    </div>
    <div class="tm-stat" style="--s-color:#10B981;">
        <div class="tm-stat-ic" style="background:#DCFCE7;">✅</div>
        <div class="tm-stat-body">
            <div class="tm-stat-label">Active</div>
            <div class="tm-stat-val"><?= number_format($activeTasks) ?></div>
        </div>
    </div>
    <div class="tm-stat" style="--s-color:#F59E0B;">
        <div class="tm-stat-ic" style="background:#FEF3C7;">⏰</div>
        <div class="tm-stat-body">
            <div class="tm-stat-label">Expired</div>
            <div class="tm-stat-val"><?= number_format($expiredTasks) ?></div>
        </div>
    </div>
    <div class="tm-stat" style="--s-color:#4F46E5;">
        <div class="tm-stat-ic" style="background:#E0E7FF;">💰</div>
        <div class="tm-stat-body">
            <div class="tm-stat-label">Reward Pool</div>
            <div class="tm-stat-val"><?= format_amount($totalRewardPool) ?></div>
        </div>
    </div>
</div>

<!-- ════ FILTER BAR ════ -->
<div class="tm-filter">
    <form method="GET">
        <select name="status" class="tm-select">
            <option value="">All Status</option>
            <option value="active"   <?= $statusFilter==='active'   ? 'selected':'' ?>>✅ Active</option>
            <option value="inactive" <?= $statusFilter==='inactive' ? 'selected':'' ?>>⏸️ Inactive</option>
            <option value="expired"  <?= $statusFilter==='expired'  ? 'selected':'' ?>>⏰ Expired</option>
        </select>
        <button type="submit" class="btn btn-primary btn-sm">Filter</button>
        <?php if ($statusFilter !== ''): ?>
            <a href="tasks.php" class="btn btn-outline btn-sm">✕ Reset</a>
        <?php endif; ?>
    </form>
    <button class="btn btn-primary btn-sm" data-modal="taskModal" style="margin-left:auto;">＋ Add Task</button>
</div>

<?php if ($editTask): ?>
<!-- ════ EDIT CARD ════ -->
<div class="card tm-edit-card">
    <div class="tm-edit-head">
        <h2>✏️ Edit Task #<?= e($editTask['id']) ?> — <?= e($editTask['title']) ?></h2>
        <a href="tasks.php?<?= e(tasks_qs(['edit'=>''])) ?>" class="btn btn-sm"
           style="background:rgba(255,255,255,.2);color:#fff;border:1px solid rgba(255,255,255,.35);">✕ Cancel</a>
    </div>
    <div class="card-body">
        <form method="POST">
            <?= $csrfInput ?>
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" value="<?= e($editTask['id']) ?>">
            <?php $fv = $editTask; include 'includes/task-form-fields.php'; ?>
            <div style="display:flex;justify-content:flex-end;margin-top:6px;">
                <button type="submit" class="btn btn-primary">💾 Update Task</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- ════ TASK GRID ════ -->
<div class="tm-grid">
    <?php if (empty($tasks)): ?>
        <div class="tm-empty">
            <span class="tm-empty-ic">📋</span>
            <h3>No tasks found</h3>
            <p>Create your first task to start rewarding users.</p>
        </div>
    <?php endif; ?>

    <?php foreach ($tasks as $t):
        $typeIcon  = $taskTypeIcons[$t['type']] ?? '⚙️';
        $stripeClass = 'tm-card-stripe-' . $t['status'];
        $icClass     = $t['status'] === 'expired' ? 'tm-card-ic tm-card-ic-expired' : 'tm-card-ic';
        $chipClass   = 'tm-status-chip tm-chip-' . $t['status'];
        $diffBadge   = 'tm-badge tm-badge-' . $t['difficulty'];
    ?>
    <div class="tm-card">
        <div class="tm-card-stripe <?= $stripeClass ?>"></div>
        <div class="tm-card-body">
            <div class="tm-card-top">
                <div class="<?= $icClass ?>"><?= $typeIcon ?></div>
                <span class="<?= $chipClass ?>"><?= ucfirst($t['status']) ?></span>
            </div>
            <div class="tm-card-title"><?= e($t['title']) ?></div>
            <?php if (!empty($t['description'])): ?>
                <div class="tm-card-desc"><?= e($t['description']) ?></div>
            <?php endif; ?>
            <div class="tm-card-badges">
                <span class="tm-badge tm-badge-type"><?= ucfirst($t['type']) ?></span>
                <span class="<?= $diffBadge ?>"><?= ucfirst($t['difficulty']) ?></span>
            </div>
            <div class="tm-card-stats">
                <div class="tm-mini-stat">
                    <span class="tm-mini-label">Reward</span>
                    <span class="tm-mini-val reward"><?= format_amount($t['reward']) ?></span>
                </div>
                <div class="tm-mini-stat">
                    <span class="tm-mini-label">Done</span>
                    <span class="tm-mini-val"><?= (int)$t['current_completions'] ?>/<?= $t['max_completions'] == 0 ? '∞' : (int)$t['max_completions'] ?></span>
                </div>
                <div class="tm-mini-stat">
                    <span class="tm-mini-label">Added</span>
                    <span class="tm-mini-val"><?= time_ago($t['created_at']) ?></span>
                </div>
            </div>
        </div>
        <div class="tm-card-footer">
            <a href="tasks.php?<?= e(tasks_qs(['edit'=>$t['id']])) ?>" class="tm-act-btn">✏️ Edit</a>
            <form method="POST" style="display:inline-flex;align-items:center;">
                <?= $csrfInput ?>
                <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                <button type="submit" name="action" value="delete" class="tm-act-btn tm-act-del"
                    onclick="return confirm('Delete this task permanently?')">🗑 Delete</button>
            </form>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- ════ ADD TASK MODAL ════ -->
<div class="modal-overlay" id="taskModal">
    <div class="modal tm-modal">
        <div class="tm-modal-head">
            <div class="tm-modal-ic">📋</div>
            <div>
                <h3>Create New Task</h3>
                <p>Fill in the details to publish an earning task</p>
            </div>
            <button class="modal-close tm-modal-close" type="button">&times;</button>
        </div>
        <form method="POST">
            <?= $csrfInput ?>
            <input type="hidden" name="action" value="add">
            <div class="tm-modal-body">
                <?php
                $fv = [
                    'title'=>'','description'=>'','instructions'=>'','type'=>'visit',
                    'url'=>'','reward'=>'','difficulty'=>'easy','max_completions'=>0,
                    'expiry_date'=>'','require_proof'=>0,'daily_limit'=>0,'status'=>'active'
                ];
                include 'includes/task-form-fields.php';
                ?>
            </div>
            <div class="tm-modal-foot">
                <button type="button" class="btn btn-outline btn-sm modal-close">Cancel</button>
                <button type="submit" class="btn btn-primary btn-sm"
                    style="background:linear-gradient(135deg,#4F46E5,#7C3AED);border:none;box-shadow:0 4px 14px -4px rgba(79,70,229,.6);">
                    ✓ Create Task
                </button>
            </div>
        </form>
    </div>
</div>

<?php adminFooter(); ?>

