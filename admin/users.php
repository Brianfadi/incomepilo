<?php
require_once '../core/bootstrap.php';
Session::start();
Auth::requireAdmin();
$db = Database::getInstance();

// Build preserved query string (filters + page)
function users_qs($override = []) {
    $params = [
        'search' => $_GET['search'] ?? '',
        'status' => $_GET['status'] ?? '',
        'page'   => $_GET['page'] ?? 1,
    ];
    $params = array_merge($params, $override);
    $params = array_filter($params, function ($v) { return $v !== '' && $v !== null; });
    return http_build_query($params);
}

$search = trim($_GET['search'] ?? '');
$statusFilter = $_GET['status'] ?? '';
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;
$offset = ($page - 1) * $perPage;

$where = '1';
$whereParams = [];
if ($search !== '') {
    $where .= ' AND (username LIKE ? OR email LIKE ?)';
    $whereParams[] = "%{$search}%";
    $whereParams[] = "%{$search}%";
}
if ($statusFilter !== '') {
    $where .= ' AND status = ?';
    $whereParams[] = $statusFilter;
}

$totalUsers = $db->count('users', $where, $whereParams);
$activeCount = $db->count('users', 'status = ?', ['active']);
$suspendedCount = $db->count('users', 'status = ?', ['suspended']);
$bannedCount = $db->count('users', 'status = ?', ['banned']);
$totalPages = max(1, ceil($totalUsers / $perPage));

$sql = "SELECT id, full_name, username, email, status, balance, total_earned, total_referrals, created_at
        FROM users WHERE {$where} ORDER BY created_at DESC LIMIT {$perPage} OFFSET {$offset}";
$users = $db->fetchAll($sql, $whereParams);

// View single user
$viewUser = null;
if (isset($_GET['view'])) {
    $viewUser = $db->fetch("SELECT * FROM users WHERE id = ?", [(int)$_GET['view']]);
}

// Handle POST actions
if (is_post() && CSRF::verify($_POST[CSRF_TOKEN_NAME] ?? '')) {
    $action = $_POST['action'] ?? '';
    $userId = (int)($_POST['user_id'] ?? 0);

    if ($action === 'add') {
        $fullName = trim($_POST['full_name'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $balance = (float)($_POST['balance'] ?? 0);

        if ($fullName === '' || $username === '' || $email === '' || $password === '') {
            flash('error', 'All fields are required.');
        } elseif ($db->fetch("SELECT id FROM users WHERE email = ? OR username = ?", [$email, $username])) {
            flash('error', 'Email or username already exists.');
        } else {
            $referralCode = strtoupper(substr(md5(uniqid(mt_rand(), true)), 0, 8));
            while ($db->fetch("SELECT id FROM users WHERE referral_code = ?", [$referralCode])) {
                $referralCode = strtoupper(substr(md5(uniqid(mt_rand(), true)), 0, 8));
            }
            $db->insert('users', [
                'full_name'     => $fullName,
                'username'      => $username,
                'email'         => $email,
                'password'      => password_hash($password, PASSWORD_BCRYPT),
                'referral_code' => $referralCode,
                'balance'       => $balance,
                'status'        => 'active',
                'role'          => 'user',
                'email_verified'=> 1,
            ]);
            flash('success', 'User created successfully.');
            Logger::log(Auth::id(), 'admin_add_user', "Created user {$username}");
        }
        redirect('users.php?' . users_qs());
    }

    if ($userId > 0) {
        $target = $db->fetch("SELECT username FROM users WHERE id = ?", [$userId]);
        $uname = $target['username'] ?? $userId;
        switch ($action) {
            case 'suspend':
                $db->update('users', ['status' => 'suspended'], 'id = ?', [$userId]);
                flash('success', "User {$uname} suspended.");
                Logger::log(Auth::id(), 'admin_suspend_user', "Suspended user {$uname}");
                break;
            case 'activate':
                $db->update('users', ['status' => 'active'], 'id = ?', [$userId]);
                flash('success', "User {$uname} activated.");
                Logger::log(Auth::id(), 'admin_activate_user', "Activated user {$uname}");
                break;
            case 'ban':
                $db->update('users', ['status' => 'banned'], 'id = ?', [$userId]);
                flash('success', "User {$uname} banned.");
                Logger::log(Auth::id(), 'admin_ban_user', "Banned user {$uname}");
                break;
            case 'delete':
                $db->delete('users', 'id = ?', [$userId]);
                flash('success', "User {$uname} deleted.");
                Logger::log(Auth::id(), 'admin_delete_user', "Deleted user {$uname}");
                break;
        }
    }
    redirect('users.php?' . users_qs());
}

$csrfInput = CSRF::field();
require_once 'includes/layout.php';
adminHeader('User Management', 'users');
?>

<style>
/* ── Page hero ───────────────────────────────────────────────────────── */
.um-hero {
    background: linear-gradient(135deg,#4F46E5 0%,#7C3AED 55%,#DB2777 100%);
    border-radius:16px; color:#fff; padding:22px 20px; margin-bottom:20px;
    display:flex; align-items:center; justify-content:space-between;
    gap:14px; flex-wrap:wrap;
    box-shadow:0 14px 32px -12px rgba(79,70,229,.55);
    position:relative; overflow:hidden;
}
.um-hero::before {
    content:''; position:absolute; inset:0;
    background:url("data:image/svg+xml,%3Csvg width='400' height='160' xmlns='http://www.w3.org/2000/svg'%3E%3Ccircle cx='360' cy='20' r='110' fill='rgba(255,255,255,0.07)'/%3E%3Ccircle cx='50' cy='140' r='70' fill='rgba(255,255,255,0.05)'/%3E%3C/svg%3E") no-repeat right center;
    pointer-events:none;
}
.um-hero-text { position:relative; flex:1; min-width:0; }
.um-hero h1 { font-size:20px; font-weight:800; margin:0 0 4px; }
.um-hero p  { opacity:.85; font-size:13px; margin:0; }
.um-hero-actions { display:flex; gap:8px; position:relative; flex-wrap:wrap; }
.um-hero .btn-white { background:#fff; color:#4F46E5; border:none; font-weight:700; padding:8px 16px; font-size:13px; }
.um-hero .btn-white:hover { background:#f0efff; }
.um-hero .btn-glass { background:rgba(255,255,255,.18); color:#fff; border:1px solid rgba(255,255,255,.35); padding:8px 16px; font-size:13px; }
.um-hero .btn-glass:hover { background:rgba(255,255,255,.28); }

/* ── Stat cards ──────────────────────────────────────────────────────── */
.um-stats {
    display:grid; grid-template-columns:repeat(4,1fr); gap:14px; margin-bottom:20px;
}
.um-stat {
    background:var(--card-bg); border-radius:14px; padding:16px 18px;
    box-shadow:var(--shadow); border-top:3px solid var(--s-color,#4F46E5);
    display:flex; align-items:center; gap:12px; transition:transform .2s,box-shadow .2s;
    min-width:0;
}
.um-stat:hover { transform:translateY(-3px); box-shadow:var(--shadow-lg); }
.um-stat-ic {
    width:44px; height:44px; border-radius:11px; display:grid; place-items:center;
    font-size:18px; flex-shrink:0; background:var(--gray-100);
}
.um-stat-body { flex:1; min-width:0; overflow:hidden; }
.um-stat-label { font-size:10px; font-weight:700; color:var(--gray-500);
    text-transform:uppercase; letter-spacing:.6px; white-space:nowrap;
    overflow:hidden; text-overflow:ellipsis; }
.um-stat-val { font-size:24px; font-weight:800; color:var(--gray-900); line-height:1.1; }

@media(max-width:860px) { .um-stats { grid-template-columns:repeat(2,1fr); } }
@media(max-width:380px) { .um-stats { grid-template-columns:1fr 1fr; gap:10px; }
    .um-stat { padding:14px; } .um-stat-val { font-size:20px; } }

/* ── Filter bar ──────────────────────────────────────────────────────── */
.um-filter {
    background:var(--card-bg); border-radius:14px; padding:14px 16px;
    box-shadow:var(--shadow); margin-bottom:18px;
    display:flex; flex-direction:column; gap:10px;
}
.um-filter-row1 { display:flex; gap:10px; flex-wrap:wrap; align-items:center; }
.um-filter-row2 { display:flex; gap:8px; flex-wrap:wrap; }
.um-search {
    display:flex; align-items:center; gap:8px;
    background:var(--gray-50); border:2px solid var(--border); border-radius:10px;
    padding:9px 12px; flex:1; min-width:0; transition:all .2s;
}
.um-search:focus-within { background:#fff; border-color:var(--primary);
    box-shadow:0 0 0 3px rgba(79,70,229,.1); }
.um-search input { border:none; background:transparent; outline:none;
    font-size:14px; width:100%; min-width:0; color:var(--gray-700); font-family:inherit; }
.um-search input::placeholder { color:var(--gray-400); }
.um-select {
    padding:9px 32px 9px 12px; border:2px solid var(--border); border-radius:10px;
    font-size:13px; font-weight:600; color:var(--gray-700); background:var(--white);
    appearance:none; cursor:pointer; transition:all .2s; font-family:inherit;
    background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='18' height='18' viewBox='0 0 24 24' fill='none' stroke='%2364748b' stroke-width='2'%3E%3Cpath d='M6 9l6 6 6-6'/%3E%3C/svg%3E");
    background-repeat:no-repeat; background-position:right 8px center;
    flex-shrink:0;
}
.um-select:focus { outline:none; border-color:var(--primary); }
@media(max-width:560px) {
    .um-filter-row1 { flex-direction:column; }
    .um-search { width:100%; }
    .um-select { width:100%; }
}
</style>

<?php if ($viewUser): ?>
<?php
$statusColor = match($viewUser['status']) {
    'active'    => ['bg'=>'#DCFCE7','text'=>'#16A34A','grad'=>'#10B981,#059669'],
    'suspended' => ['bg'=>'#FEF3C7','text'=>'#D97706','grad'=>'#F59E0B,#D97706'],
    default     => ['bg'=>'#FEE2E2','text'=>'#DC2626','grad'=>'#EF4444,#DC2626'],
};
?>
<div class="uv-panel" style="margin-bottom:24px;">
    <!-- Panel header with gradient avatar -->
    <div style="background:linear-gradient(135deg,#4F46E5,#7C3AED,#DB2777);padding:24px 28px;display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;">
        <div style="display:flex;align-items:center;gap:16px;">
            <div style="width:60px;height:60px;border-radius:16px;background:rgba(255,255,255,.22);display:grid;place-items:center;font-size:26px;font-weight:800;color:#fff;flex-shrink:0;box-shadow:0 4px 14px rgba(0,0,0,.15);">
                <?= strtoupper(substr($viewUser['full_name'],0,1)) ?>
            </div>
            <div>
                <h2 style="font-size:20px;font-weight:800;color:#fff;margin:0;"><?= e($viewUser['full_name']) ?></h2>
                <div style="display:flex;align-items:center;gap:10px;margin-top:4px;">
                    <span style="font-size:13px;color:rgba(255,255,255,.8);">@<?= e($viewUser['username']) ?></span>
                    <span style="background:<?= $statusColor['bg'] ?>;color:<?= $statusColor['text'] ?>;font-size:11px;font-weight:700;padding:2px 10px;border-radius:999px;"><?= ucfirst($viewUser['status']) ?></span>
                </div>
            </div>
        </div>
        <a href="users.php?<?= e(users_qs(['view'=>''])) ?>" class="btn btn-sm" style="background:rgba(255,255,255,.2);color:#fff;border:1px solid rgba(255,255,255,.35);">✕ Close</a>
    </div>

    <div class="uv-panel-body">
        <!-- Account Info + Wallet side by side on wide screens -->
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:24px 32px;" class="um-view-grid">

            <div class="uv-section">
                <h4 class="uv-section-title">Account Info</h4>
                <div style="display:flex;flex-direction:column;gap:12px;">
                    <div style="display:flex;justify-content:space-between;align-items:center;font-size:13px;padding:10px 14px;background:var(--gray-50);border-radius:8px;">
                        <span style="color:var(--gray-500);font-weight:600;flex-shrink:0;margin-right:10px;">Email</span>
                        <span style="font-weight:600;color:var(--gray-800);word-break:break-all;text-align:right;"><?= e($viewUser['email']) ?></span>
                    </div>
                    <div style="display:flex;justify-content:space-between;font-size:13px;padding:10px 14px;background:var(--gray-50);border-radius:8px;">
                        <span style="color:var(--gray-500);font-weight:600;">Role</span>
                        <span style="font-weight:600;color:var(--gray-800);"><?= ucfirst($viewUser['role'] ?? 'user') ?></span>
                    </div>
                    <div style="display:flex;justify-content:space-between;font-size:13px;padding:10px 14px;background:var(--gray-50);border-radius:8px;">
                        <span style="color:var(--gray-500);font-weight:600;">Joined</span>
                        <span style="font-weight:600;color:var(--gray-800);"><?= date('M j, Y', strtotime($viewUser['created_at'])) ?></span>
                    </div>
                    <div style="display:flex;justify-content:space-between;font-size:13px;padding:10px 14px;background:var(--gray-50);border-radius:8px;">
                        <span style="color:var(--gray-500);font-weight:600;">Last Login</span>
                        <span style="font-weight:600;color:var(--gray-800);"><?= $viewUser['last_login'] ? date('M j, Y', strtotime($viewUser['last_login'])) : 'Never' ?></span>
                    </div>
                    <div style="display:flex;justify-content:space-between;font-size:13px;padding:10px 14px;background:var(--gray-50);border-radius:8px;">
                        <span style="color:var(--gray-500);font-weight:600;">Referral Code</span>
                        <code style="background:var(--gray-200);padding:2px 10px;border-radius:6px;font-size:12px;font-weight:700;color:var(--primary);"><?= e($viewUser['referral_code']) ?></code>
                    </div>
                    <div style="display:flex;justify-content:space-between;font-size:13px;padding:10px 14px;background:var(--gray-50);border-radius:8px;">
                        <span style="color:var(--gray-500);font-weight:600;">Referrals</span>
                        <span style="font-weight:600;color:var(--gray-800);"><?= e($viewUser['total_referrals']) ?> total &bull; <?= e($viewUser['active_referrals'] ?? 0) ?> active</span>
                    </div>
                </div>
            </div>

            <div class="uv-section">
                <h4 class="uv-section-title">Wallet Balances</h4>
                <div class="um-wallet-grid">
                    <?php
                    $wallets = [
                        ['label'=>'Balance',        'val'=>$viewUser['balance'],          'color'=>'#4F46E5', 'bg'=>'#EDE9FE'],
                        ['label'=>'Pending',         'val'=>$viewUser['pending_balance'],  'color'=>'#F59E0B', 'bg'=>'#FEF3C7'],
                        ['label'=>'Referral',        'val'=>$viewUser['referral_balance'], 'color'=>'#3B82F6', 'bg'=>'#DBEAFE'],
                        ['label'=>'Bonus',           'val'=>$viewUser['bonus_balance'],    'color'=>'#10B981', 'bg'=>'#DCFCE7'],
                        ['label'=>'Total Earned',    'val'=>$viewUser['total_earned'],     'color'=>'#8B5CF6', 'bg'=>'#EDE9FE'],
                        ['label'=>'Total Withdrawn', 'val'=>$viewUser['total_withdrawn'],  'color'=>'#EF4444', 'bg'=>'#FEE2E2'],
                    ];
                    foreach ($wallets as $w): ?>
                    <div style="padding:12px 14px;border-radius:10px;background:<?= $w['bg'] ?>;border-left:3px solid <?= $w['color'] ?>;">
                        <div style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:<?= $w['color'] ?>;margin-bottom:4px;"><?= $w['label'] ?></div>
                        <div style="font-size:16px;font-weight:800;color:var(--gray-900);"><?= format_amount($w['val']) ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<style>
/* ── View panel responsive ───────────────────────────────────────────── */
.um-view-grid { display:grid; grid-template-columns:1fr 1fr; gap:20px 28px; }
.um-wallet-grid { display:grid; grid-template-columns:1fr 1fr; gap:10px; }
.uv-panel-body { padding: 20px; }
.uv-section { margin-bottom: 20px; }
.uv-section-title {
    font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:.7px;
    color:var(--gray-500); margin-bottom:10px; padding-bottom:6px;
    border-bottom:1px solid var(--gray-100);
}
@media(max-width:700px) {
    .um-view-grid  { grid-template-columns:1fr; }
    .um-wallet-grid { grid-template-columns:1fr 1fr; }
}
@media(max-width:420px) {
    .um-wallet-grid { grid-template-columns:1fr; }
    .uv-panel-body  { padding:14px; }
}
</style>
<?php endif; ?>

<!-- ════ HERO ════ -->
<div class="um-hero">
    <div class="um-hero-text">
        <h1>👥 User Management</h1>
        <p><?= number_format($totalUsers) ?> registered members &mdash; manage accounts, status &amp; access.</p>
    </div>
    <div class="um-hero-actions">
        <button class="btn btn-white" data-modal="addUserModal">＋ Add User</button>
        <a href="reports.php" class="btn btn-glass">📈 Reports</a>
    </div>
</div>

<!-- ════ STATS ════ -->
<div class="um-stats">
    <div class="um-stat" style="--s-color:#6366F1;">
        <div class="um-stat-ic" style="background:#EDE9FE;">👥</div>
        <div class="um-stat-body">
            <div class="um-stat-label">Total Users</div>
            <div class="um-stat-val"><?= number_format($totalUsers) ?></div>
        </div>
    </div>
    <div class="um-stat" style="--s-color:#10B981;">
        <div class="um-stat-ic" style="background:#DCFCE7;">✅</div>
        <div class="um-stat-body">
            <div class="um-stat-label">Active</div>
            <div class="um-stat-val"><?= number_format($activeCount) ?></div>
        </div>
    </div>
    <div class="um-stat" style="--s-color:#F59E0B;">
        <div class="um-stat-ic" style="background:#FEF3C7;">⏸️</div>
        <div class="um-stat-body">
            <div class="um-stat-label">Suspended</div>
            <div class="um-stat-val"><?= number_format($suspendedCount) ?></div>
        </div>
    </div>
    <div class="um-stat" style="--s-color:#EF4444;">
        <div class="um-stat-ic" style="background:#FEE2E2;">⛔</div>
        <div class="um-stat-body">
            <div class="um-stat-label">Banned</div>
            <div class="um-stat-val"><?= number_format($bannedCount) ?></div>
        </div>
    </div>
</div>

<!-- ════ FILTER BAR ════ -->
<div class="um-filter">
    <form method="GET" id="um-filter-form" style="display:contents;">
        <div class="um-filter-row1">
            <div class="um-search">
                <span style="font-size:14px;opacity:.45;flex-shrink:0;">🔍</span>
                <input type="text" name="search" placeholder="Search username or email…"
                       value="<?= e($search) ?>" autocomplete="off">
            </div>
            <select name="status" class="um-select">
                <option value="">All Status</option>
                <option value="active"    <?= $statusFilter==='active'    ? 'selected':'' ?>>Active</option>
                <option value="suspended" <?= $statusFilter==='suspended' ? 'selected':'' ?>>Suspended</option>
                <option value="banned"    <?= $statusFilter==='banned'    ? 'selected':'' ?>>Banned</option>
            </select>
        </div>
        <div class="um-filter-row2">
            <button type="submit" class="btn btn-primary btn-sm">🔍 Filter</button>
            <?php if ($search !== '' || $statusFilter !== ''): ?>
                <a href="users.php" class="btn btn-outline btn-sm">✕ Reset</a>
            <?php endif; ?>
            <div style="margin-left:auto;">
                <button type="button" class="btn btn-primary btn-sm" data-modal="addUserModal">＋ Add User</button>
            </div>
        </div>
    </form>
</div>

<!-- ════ USER TABLE ════ -->
<style>
/* ── Users table ─────────────────────────────────────────────────────── */
.um-table-wrap { background:var(--card-bg); border-radius:14px; box-shadow:var(--shadow); overflow:hidden; }
.um-table-head {
    padding:16px 22px; border-bottom:1px solid var(--border);
    display:flex; align-items:center; justify-content:space-between; gap:12px; flex-wrap:wrap;
}
.um-table-head h2 { font-size:15px; font-weight:700; color:var(--gray-800); }
.um-count { display:inline-flex; align-items:center; padding:2px 10px;
    background:var(--gray-100); color:var(--gray-500); font-size:12px;
    font-weight:700; border-radius:999px; margin-left:8px; }

.um-table { width:100%; border-collapse:collapse; }
.um-table thead th {
    padding:11px 16px; font-size:11px; font-weight:700; text-transform:uppercase;
    letter-spacing:.7px; color:var(--gray-500); background:var(--gray-50);
    border-bottom:1px solid var(--border); white-space:nowrap;
}
.um-table tbody td { padding:13px 16px; vertical-align:middle; border-bottom:1px solid var(--gray-100); font-size:13px; }
.um-table tbody tr:last-child td { border-bottom:none; }
.um-table tbody tr { transition:background .15s; }
.um-table tbody tr:hover { background:#F8FAFF; }

/* user cell */
.um-user-cell { display:flex; align-items:center; gap:10px; }
.um-av {
    width:36px; height:36px; border-radius:50%; flex-shrink:0;
    display:grid; place-items:center; font-size:14px; font-weight:700; color:#fff;
}
.um-av-active    { background:linear-gradient(135deg,#4F46E5,#7C3AED); }
.um-av-suspended { background:linear-gradient(135deg,#F59E0B,#F97316); }
.um-av-banned    { background:linear-gradient(135deg,#EF4444,#DC2626); }
.um-uname  { font-size:13px; font-weight:700; color:var(--gray-900); white-space:nowrap; }
.um-fname  { font-size:11px; color:var(--gray-400); white-space:nowrap; }

/* status chip */
.um-chip { display:inline-flex; align-items:center; gap:4px; padding:3px 10px;
    border-radius:999px; font-size:11px; font-weight:700; white-space:nowrap; }
.um-chip-active    { background:#DCFCE7; color:#16A34A; }
.um-chip-suspended { background:#FEF3C7; color:#D97706; }
.um-chip-banned    { background:#FEE2E2; color:#DC2626; }

/* action buttons */
.um-acts { display:flex; align-items:center; gap:5px; }
.um-btn {
    width:32px; height:32px; border-radius:8px; border:none; background:var(--gray-100);
    color:var(--gray-600); font-size:14px; cursor:pointer; display:grid;
    place-items:center; transition:all .18s; text-decoration:none; line-height:1;
}
.um-btn:hover { transform:translateY(-1px); }
.um-btn-view:hover    { background:#DBEAFE; color:#2563EB; }
.um-btn-ok:hover      { background:#DCFCE7; color:#16A34A; }
.um-btn-suspend:hover { background:#FEF3C7; color:#D97706; }
.um-btn-ban:hover     { background:#FEE2E2; color:#DC2626; }
.um-btn-del:hover     { background:#FEE2E2; color:#DC2626; }

/* empty state */
.um-empty { text-align:center; padding:52px 20px; }
.um-empty-ic { font-size:44px; margin-bottom:12px; }
.um-empty h3 { font-size:16px; font-weight:700; color:var(--gray-700); margin-bottom:6px; }
.um-empty p  { font-size:13px; color:var(--gray-400); }

/* mobile: stack to cards */
@media(max-width:720px) {
    /* Remove the scroll wrapper on mobile — let rows become cards instead */
    .um-table-wrap .table-responsive { overflow-x:visible; }
    .um-table { display:block; width:100%; }
    .um-table thead { display:none; }
    .um-table tbody { display:block; }
    .um-table tbody tr {
        display:block; margin:0 0 10px;
        border:1px solid var(--border); border-radius:12px;
        background:var(--card-bg); box-shadow:var(--shadow); overflow:hidden;
    }
    .um-table tbody td {
        display:flex; align-items:center; justify-content:space-between;
        padding:10px 14px; border-bottom:1px solid var(--gray-100) !important;
        font-size:13px; gap:10px;
    }
    .um-table tbody td:last-child { border-bottom:none !important; }
    .um-table tbody td::before {
        content:attr(data-label); font-size:10px; font-weight:700;
        text-transform:uppercase; letter-spacing:.5px;
        color:var(--gray-400); flex-shrink:0; white-space:nowrap;
    }
    /* User cell: let the avatar+name sit on the right naturally */
    .um-table tbody td:first-child::before { content:attr(data-label); }
    .um-table tbody td:first-child { align-items:center; }
    /* Actions: wrap form buttons into a flex row without display:contents */
    .um-acts { flex-wrap:wrap; }
    /* Email: allow wrapping instead of ellipsis */
    .um-table tbody td[data-label="Email"] {
        max-width:none; white-space:normal; word-break:break-all;
    }
}
</style>

<div class="um-table-wrap">
    <div class="um-table-head">
        <h2>All Users <span class="um-count"><?= number_format($totalUsers) ?></span></h2>
        <?php if ($search !== '' || $statusFilter !== ''): ?>
            <span style="font-size:12px;color:var(--gray-500);">Filtered results</span>
        <?php endif; ?>
    </div>
    <div class="table-responsive">
        <table class="um-table">
            <thead>
                <tr>
                    <th>User</th>
                    <th>Email</th>
                    <th>Status</th>
                    <th>Balance</th>
                    <th>Earned</th>
                    <th>Refs</th>
                    <th>Joined</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($users)): ?>
                <tr><td colspan="8" style="border:none;">
                    <div class="um-empty">
                        <div class="um-empty-ic">🔍</div>
                        <h3>No users found</h3>
                        <p>Try adjusting your search or filter criteria.</p>
                    </div>
                </td></tr>
            <?php endif; ?>
            <?php foreach ($users as $u):
                $avClass = match($u['status']) {
                    'active'    => 'um-av-active',
                    'suspended' => 'um-av-suspended',
                    default     => 'um-av-banned',
                };
                $chipClass = 'um-chip-' . $u['status'];
            ?>
                <tr>
                    <td data-label="User">
                        <div class="um-user-cell">
                            <div class="um-av <?= $avClass ?>"><?= strtoupper(substr($u['full_name'],0,1)) ?></div>
                            <div>
                                <div class="um-uname"><?= e($u['username']) ?></div>
                                <div class="um-fname"><?= e($u['full_name']) ?></div>
                            </div>
                        </div>
                    </td>
                    <td data-label="Email" style="color:var(--gray-600);max-width:180px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= e($u['email']) ?></td>
                    <td data-label="Status">
                        <span class="um-chip <?= $chipClass ?>"><?= ucfirst($u['status']) ?></span>
                    </td>
                    <td data-label="Balance" style="font-weight:700;color:var(--gray-800);"><?= format_amount($u['balance']) ?></td>
                    <td data-label="Earned"  style="font-weight:600;color:#16A34A;"><?= format_amount($u['total_earned']) ?></td>
                    <td data-label="Refs"    style="font-weight:700;text-align:center;color:var(--gray-700);"><?= (int)$u['total_referrals'] ?></td>
                    <td data-label="Joined"  style="color:var(--gray-400);font-size:12px;white-space:nowrap;"><?= time_ago($u['created_at']) ?></td>
                    <td data-label="Actions">
                        <div class="um-acts">
                            <a href="users.php?<?= e(users_qs(['view'=>$u['id']])) ?>"
                               class="um-btn um-btn-view" title="View profile">👁</a>
                            <form method="POST" style="display:inline-flex;align-items:center;gap:5px;">
                                <?= $csrfInput ?>
                                <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                                <?php if ($u['status'] !== 'active'): ?>
                                    <button type="submit" name="action" value="activate"
                                        class="um-btn um-btn-ok" title="Activate">✓</button>
                                <?php endif; ?>
                                <?php if ($u['status'] !== 'suspended'): ?>
                                    <button type="submit" name="action" value="suspend"
                                        class="um-btn um-btn-suspend" title="Suspend">⏸</button>
                                <?php endif; ?>
                                <?php if ($u['status'] !== 'banned'): ?>
                                    <button type="submit" name="action" value="ban"
                                        class="um-btn um-btn-ban" title="Ban">⛔</button>
                                <?php endif; ?>
                                <button type="submit" name="action" value="delete"
                                    class="um-btn um-btn-del" title="Delete"
                                    onclick="return confirm('Permanently delete this user?')">🗑</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- ════ PAGINATION ════ -->
<?php if ($totalPages > 1): ?>
<style>
.um-pages { display:flex; align-items:center; justify-content:center; gap:6px; margin-top:22px; flex-wrap:wrap; }
.um-pg {
    display:inline-flex; align-items:center; justify-content:center;
    min-width:40px; height:40px; padding:0 12px; border-radius:10px;
    font-size:14px; font-weight:600; color:var(--gray-600);
    background:var(--card-bg); border:1px solid var(--border);
    text-decoration:none; transition:all .2s;
}
.um-pg:hover { border-color:var(--primary); color:var(--primary); background:#F5F3FF; }
.um-pg-active {
    background:linear-gradient(135deg,#4F46E5,#7C3AED) !important;
    color:#fff !important; border-color:transparent !important;
    box-shadow:0 4px 14px -4px rgba(79,70,229,.6);
}
.um-pg-active:hover { background:var(--primary-dark) !important; }
.um-pg-dots { color:var(--gray-400); padding:0 2px; }
</style>
<nav class="um-pages" aria-label="Pagination">
    <?php if ($page > 1): ?>
        <a href="users.php?<?= e(users_qs(['page'=>$page-1])) ?>" class="um-pg">‹ Prev</a>
    <?php endif; ?>
    <?php
    $start = max(1, $page-2);
    $end   = min($totalPages, $page+2);
    if ($start > 1): ?>
        <a href="users.php?<?= e(users_qs(['page'=>1])) ?>" class="um-pg">1</a>
        <?php if ($start > 2): ?><span class="um-pg-dots">…</span><?php endif; ?>
    <?php endif; ?>
    <?php for ($i = $start; $i <= $end; $i++): ?>
        <a href="users.php?<?= e(users_qs(['page'=>$i])) ?>"
           class="um-pg <?= $i===$page ? 'um-pg-active':'' ?>"><?= $i ?></a>
    <?php endfor; ?>
    <?php if ($end < $totalPages): ?>
        <?php if ($end < $totalPages-1): ?><span class="um-pg-dots">…</span><?php endif; ?>
        <a href="users.php?<?= e(users_qs(['page'=>$totalPages])) ?>" class="um-pg"><?= $totalPages ?></a>
    <?php endif; ?>
    <?php if ($page < $totalPages): ?>
        <a href="users.php?<?= e(users_qs(['page'=>$page+1])) ?>" class="um-pg">Next ›</a>
    <?php endif; ?>
</nav>
<?php endif; ?>

<!-- ════ ADD USER MODAL ════ -->
<style>
.um-modal { max-width:520px; border-radius:18px; overflow:hidden; }
.um-modal-head {
    background:linear-gradient(135deg,#4F46E5,#7C3AED);
    padding:22px 26px; display:flex; align-items:flex-start; gap:14px;
    position:relative; color:#fff;
}
.um-modal-head-ic {
    width:46px; height:46px; flex-shrink:0; border-radius:13px;
    background:rgba(255,255,255,.2); display:grid; place-items:center;
    font-size:22px; backdrop-filter:blur(4px);
}
.um-modal-head h3 { font-size:17px; font-weight:800; color:#fff; margin:0; }
.um-modal-head p  { font-size:12.5px; opacity:.8; margin:3px 0 0; }
.um-modal-close {
    position:absolute; top:14px; right:16px;
    width:32px; height:32px; border-radius:8px; border:none;
    background:rgba(255,255,255,.18); color:#fff; font-size:18px;
    cursor:pointer; display:grid; place-items:center; transition:all .2s;
}
.um-modal-close:hover { background:rgba(255,255,255,.32); transform:rotate(90deg); }
.um-modal-body { padding:22px 26px 8px; }
.um-modal-row  { display:grid; grid-template-columns:1fr 1fr; gap:14px; }
.um-modal-field { margin-bottom:16px; }
.um-modal-label {
    display:flex; align-items:center; gap:6px; margin-bottom:6px;
    font-size:13px; font-weight:700; color:var(--gray-700);
}
.um-modal-input {
    width:100%; padding:10px 14px; border:2px solid var(--border);
    border-radius:10px; font-size:14px; font-family:inherit; color:var(--gray-800);
    background:var(--gray-50); transition:all .2s;
}
.um-modal-input:focus { outline:none; border-color:var(--primary);
    box-shadow:0 0 0 3px rgba(79,70,229,.1); background:#fff; }
.um-modal-input::placeholder { color:var(--gray-400); }
.um-pass-wrap { position:relative; }
.um-pass-wrap .um-modal-input { padding-right:40px; }
.um-pass-toggle {
    position:absolute; right:6px; top:50%; transform:translateY(-50%);
    width:28px; height:28px; border-radius:7px; border:none;
    background:transparent; cursor:pointer; font-size:13px;
    display:grid; place-items:center; transition:background .15s;
}
.um-pass-toggle:hover { background:var(--gray-100); }
.um-bal-wrap { position:relative; }
.um-bal-prefix {
    position:absolute; left:13px; top:50%; transform:translateY(-50%);
    font-size:13px; font-weight:700; color:var(--gray-400); pointer-events:none;
}
.um-bal-wrap .um-modal-input { padding-left:26px; }
.um-modal-foot {
    padding:14px 26px 22px; display:flex; align-items:center;
    justify-content:flex-end; gap:10px;
    border-top:1px solid var(--border); margin-top:6px;
}
@media(max-width:500px) { .um-modal-row { grid-template-columns:1fr; } }
</style>

<div class="modal-overlay" id="addUserModal">
    <div class="modal um-modal">
        <div class="um-modal-head">
            <div class="um-modal-head-ic">👤</div>
            <div>
                <h3>Create New User</h3>
                <p>Fill in the details below to add a member</p>
            </div>
            <button class="modal-close um-modal-close" type="button">&times;</button>
        </div>
        <form method="POST">
            <?= $csrfInput ?>
            <input type="hidden" name="action" value="add">
            <div class="um-modal-body">
                <div class="um-modal-row">
                    <div class="um-modal-field">
                        <label class="um-modal-label">👤 Full Name</label>
                        <input type="text" name="full_name" class="um-modal-input" placeholder="John Doe" required>
                    </div>
                    <div class="um-modal-field">
                        <label class="um-modal-label">🏷 Username</label>
                        <input type="text" name="username" class="um-modal-input" placeholder="johndoe" required autocomplete="off">
                    </div>
                </div>
                <div class="um-modal-field">
                    <label class="um-modal-label">✉️ Email Address</label>
                    <input type="email" name="email" class="um-modal-input" placeholder="john@example.com" required autocomplete="off">
                </div>
                <div class="um-modal-row">
                    <div class="um-modal-field">
                        <label class="um-modal-label">🔒 Password</label>
                        <div class="um-pass-wrap">
                            <input type="password" name="password" class="um-modal-input" placeholder="Min. 6 characters" required autocomplete="new-password" id="um-pwd">
                            <button type="button" class="um-pass-toggle" onclick="var i=document.getElementById('um-pwd');i.type=i.type==='password'?'text':'password';this.textContent=i.type==='password'?'👁':'🙈';">👁</button>
                        </div>
                    </div>
                    <div class="um-modal-field">
                        <label class="um-modal-label">💰 Initial Balance</label>
                        <div class="um-bal-wrap">
                            <span class="um-bal-prefix">$</span>
                            <input type="number" step="0.01" name="balance" class="um-modal-input" value="0" min="0">
                        </div>
                    </div>
                </div>
            </div>
            <div class="um-modal-foot">
                <button type="button" class="btn btn-outline btn-sm modal-close">Cancel</button>
                <button type="submit" class="btn btn-primary btn-sm" style="background:linear-gradient(135deg,#4F46E5,#7C3AED);border:none;box-shadow:0 4px 14px -4px rgba(79,70,229,.6);">
                    ✓ Create User
                </button>
            </div>
        </form>
    </div>
</div>

<?php adminFooter(); ?>
