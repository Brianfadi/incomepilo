<?php
require_once '../core/bootstrap.php';
Session::start();
Auth::requireAdmin();
$db = Database::getInstance();

$providers = $db->fetchAll("SELECT * FROM offerwall_providers ORDER BY id ASC");

$totalProviders = count($providers);
$activeProviders = 0;
$configuredProviders = 0;
foreach ($providers as $p) {
    if ($p['status'] === 'active') $activeProviders++;
    if (!empty($p['api_key']) && !empty($p['widget_id'])) $configuredProviders++;
}

$editProv = null;
if (isset($_GET['edit'])) {
    $editProv = $db->fetch("SELECT * FROM offerwall_providers WHERE id = ?", [(int)$_GET['edit']]);
}

if (is_post() && CSRF::verify($_POST[CSRF_TOKEN_NAME] ?? '')) {
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    if ($action === 'toggle') {
        $prov = $db->fetch("SELECT status FROM offerwall_providers WHERE id = ?", [$id]);
        if ($prov) {
            $newStatus = $prov['status'] === 'active' ? 'inactive' : 'active';
            $db->update('offerwall_providers', ['status' => $newStatus], 'id = ?', [$id]);
            flash('success', "Provider " . ($newStatus === 'active' ? 'enabled' : 'disabled') . ".");
            Logger::log(Auth::id(), 'admin_toggle_offerwall', "Toggled offerwall #{$id} to {$newStatus}");
        }
        redirect('offerwall.php');
    }

    if ($action === 'edit') {
        $data = [
            'api_key'    => trim($_POST['api_key'] ?? ''),
            'api_secret' => trim($_POST['api_secret'] ?? ''),
            'widget_id'  => trim($_POST['widget_id'] ?? ''),
        ];
        $db->update('offerwall_providers', $data, 'id = ?', [$id]);
        flash('success', 'Provider credentials updated.');
        Logger::log(Auth::id(), 'admin_edit_offerwall', "Updated offerwall #{$id}");
        redirect('offerwall.php');
    }
}

$csrfInput = CSRF::field();
require_once 'includes/layout.php';
adminHeader('Offerwall Providers', 'offerwall');
?>

<div class="settings-hero">
    <div class="settings-hero-icon">🎁</div>
    <div>
        <h1 class="settings-hero-title">Offerwall Providers</h1>
        <p class="settings-hero-sub">Manage third-party offerwalls that power earning opportunities for your users.</p>
    </div>
</div>

<div class="ow-stats">
    <div class="uv-stat-card">
        <div class="uv-stat-icon uv-stat-icon-total">🧩</div>
        <div class="uv-stat-info"><span class="uv-stat-label">Total Providers</span><span class="uv-stat-value"><?= number_format($totalProviders) ?></span></div>
    </div>
    <div class="uv-stat-card">
        <div class="uv-stat-icon uv-stat-icon-active">✓</div>
        <div class="uv-stat-info"><span class="uv-stat-label">Active</span><span class="uv-stat-value"><?= number_format($activeProviders) ?></span></div>
    </div>
    <div class="uv-stat-card">
        <div class="uv-stat-icon uv-stat-icon-suspended">🔧</div>
        <div class="uv-stat-info"><span class="uv-stat-label">Configured</span><span class="uv-stat-value"><?= number_format($configuredProviders) ?></span></div>
    </div>
    <div class="uv-stat-card">
        <div class="uv-stat-icon uv-stat-icon-banned">⏸</div>
        <div class="uv-stat-info"><span class="uv-stat-label">Inactive</span><span class="uv-stat-value"><?= number_format($totalProviders - $activeProviders) ?></span></div>
    </div>
</div>

<?php if ($editProv): ?>
<div class="card ow-edit-card">
    <div class="card-header"><h2>Edit Credentials: <?= e($editProv['name']) ?></h2>
        <a href="offerwall.php" class="btn btn-sm btn-outline">Cancel</a></div>
    <div class="card-body">
        <form method="POST">
            <?= $csrfInput ?>
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" value="<?= e($editProv['id']) ?>">
            <div class="settings-grid">
                <div class="form-group">
                    <label>API Key</label>
                    <input type="text" name="api_key" class="form-control" value="<?= e($editProv['api_key']) ?>" placeholder="Provider API key">
                </div>
                <div class="form-group">
                    <label>API Secret</label>
                    <input type="text" name="api_secret" class="form-control" value="<?= e($editProv['api_secret']) ?>" placeholder="Provider API secret">
                </div>
                <div class="form-group">
                    <label>Widget ID</label>
                    <input type="text" name="widget_id" class="form-control" value="<?= e($editProv['widget_id']) ?>" placeholder="Widget / App ID">
                </div>
            </div>
            <div class="ow-edit-actions">
                <button type="submit" class="btn btn-primary">💾 Save Credentials</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<div class="ow-grid">
    <?php if (empty($providers)): ?>
        <div class="ow-empty">No providers found.</div>
    <?php endif; ?>
    <?php foreach ($providers as $p):
        $isActive = $p['status'] === 'active';
        $isConfigured = !empty($p['api_key']) && !empty($p['widget_id']);
    ?>
        <div class="ow-card <?= $isActive ? 'is-active' : 'is-inactive' ?>">
            <div class="ow-card-top">
                <div class="ow-card-logo"><?= strtoupper(substr($p['name'], 0, 1)) ?></div>
                <div class="ow-card-id">#<?= e($p['id']) ?></div>
            </div>
            <div class="ow-card-name"><?= e($p['name']) ?></div>
            <div class="ow-card-slug"><span class="badge badge-gray"><?= e($p['slug']) ?></span></div>
            <div class="ow-card-meta">
                <span class="ow-pill <?= $isConfigured ? 'ok' : 'warn' ?>">
                    <?= $isConfigured ? '🔑 Key set' : '⚠ Key missing' ?>
                </span>
                <span class="badge badge-<?= $isActive ? 'success' : 'warning' ?>"><?= ucfirst($p['status']) ?></span>
            </div>
            <div class="ow-card-actions">
                <form method="POST" style="display:inline;">
                    <?= $csrfInput ?>
                    <input type="hidden" name="id" value="<?= e($p['id']) ?>">
                    <button type="submit" name="action" value="toggle" class="btn btn-sm <?= $isActive ? 'btn-warning' : 'btn-success' ?>">
                        <?= $isActive ? 'Disable' : 'Enable' ?>
                    </button>
                </form>
                <a href="offerwall.php?edit=<?= e($p['id']) ?>" class="btn btn-sm btn-outline">Edit Keys</a>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<?php adminFooter(); ?>
