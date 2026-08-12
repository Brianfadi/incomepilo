<?php
$fv = $fv ?? [];
$types = ['visit','install','register','survey','screenshot','social','custom'];
$difficulties = ['easy','medium','hard'];
$expiryVal = '';
if (!empty($fv['expiry_date'])) {
    $dt = date_create($fv['expiry_date']);
    if ($dt) $expiryVal = date_format($dt, 'Y-m-d\TH:i');
}
?>
<div class="tf-section">
    <div class="tf-section-title">📝 Basics</div>
    <div class="tf-grid">
        <div class="form-group tf-span-2">
            <label>Title</label>
            <input type="text" name="title" class="form-control" value="<?= e($fv['title'] ?? '') ?>" placeholder="e.g. Follow us on Twitter" required>
        </div>
        <div class="form-group tf-span-2">
            <label>Description</label>
            <textarea name="description" class="form-control" rows="2" placeholder="Short summary shown to users"><?= e($fv['description'] ?? '') ?></textarea>
        </div>
        <div class="form-group tf-span-2">
            <label>Instructions</label>
            <textarea name="instructions" class="form-control" rows="2" placeholder="Steps the user must follow"><?= e($fv['instructions'] ?? '') ?></textarea>
        </div>
    </div>
</div>

<div class="tf-section">
    <div class="tf-section-title">⚙️ Configuration</div>
    <div class="tf-grid">
        <div class="form-group">
            <label>Type</label>
            <select name="type" class="form-control" required>
                <?php foreach ($types as $tp): ?>
                    <option value="<?= $tp ?>" <?= ($fv['type'] ?? '') === $tp ? 'selected' : '' ?>><?= ucfirst($tp) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Difficulty</label>
            <select name="difficulty" class="form-control" required>
                <?php foreach ($difficulties as $df): ?>
                    <option value="<?= $df ?>" <?= ($fv['difficulty'] ?? '') === $df ? 'selected' : '' ?>><?= ucfirst($df) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group tf-span-2">
            <label>URL</label>
            <input type="url" name="url" class="form-control" value="<?= e($fv['url'] ?? '') ?>" placeholder="https://…">
        </div>
        <div class="form-group">
            <label>Reward</label>
            <input type="number" step="0.01" name="reward" class="form-control" value="<?= e($fv['reward'] ?? '') ?>" placeholder="0.00" required>
        </div>
        <div class="form-group">
            <label>Max Completions (0 = ∞)</label>
            <input type="number" name="max_completions" class="form-control" value="<?= e($fv['max_completions'] ?? 0) ?>">
        </div>
        <div class="form-group">
            <label>Daily Limit</label>
            <input type="number" name="daily_limit" class="form-control" value="<?= e($fv['daily_limit'] ?? 0) ?>">
        </div>
        <div class="form-group">
            <label>Expiry Date</label>
            <input type="datetime-local" name="expiry_date" class="form-control" value="<?= e($expiryVal) ?>">
        </div>
    </div>
</div>

<div class="tf-section">
    <div class="tf-section-title">🚦 Visibility</div>
    <div class="tf-grid">
        <div class="form-group">
            <label>Status</label>
            <select name="status" class="form-control">
                <option value="active" <?= ($fv['status'] ?? '') === 'active' ? 'selected' : '' ?>>Active</option>
                <option value="inactive" <?= ($fv['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
            </select>
        </div>
        <div class="form-group tf-switch">
            <label class="switch">
                <input type="checkbox" name="require_proof" value="1" <?= !empty($fv['require_proof']) ? 'checked' : '' ?>>
                <span class="switch-track"><span class="switch-thumb"></span></span>
            </label>
            <span class="tf-switch-label">Require Proof Upload</span>
        </div>
    </div>
</div>
