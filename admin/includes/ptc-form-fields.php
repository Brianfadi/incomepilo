<?php
$fv = $fv ?? [];
?>
<div class="form-group">
    <label>Title</label>
    <input type="text" name="title" class="form-control" value="<?= e($fv['title'] ?? '') ?>" required>
</div>
<div class="form-group">
    <label>URL</label>
    <input type="url" name="url" class="form-control" value="<?= e($fv['url'] ?? '') ?>" required>
</div>
<div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
    <div class="form-group">
        <label>Duration (seconds)</label>
        <input type="number" name="duration" class="form-control" value="<?= e($fv['duration'] ?? 30) ?>" required>
    </div>
    <div class="form-group">
        <label>Reward</label>
        <input type="number" step="0.01" name="reward" class="form-control" value="<?= e($fv['reward'] ?? '') ?>" required>
    </div>
</div>
<div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
    <div class="form-group">
        <label>Max Clicks Per User</label>
        <input type="number" name="max_clicks_per_user" class="form-control" value="<?= e($fv['max_clicks_per_user'] ?? 1) ?>">
    </div>
    <div class="form-group">
        <label>Daily Clicks (0 = unlimited)</label>
        <input type="number" name="daily_clicks" class="form-control" value="<?= e($fv['daily_clicks'] ?? 0) ?>">
    </div>
</div>
<div class="form-group">
    <label>Status</label>
    <select name="status" class="form-control">
        <option value="active" <?= ($fv['status'] ?? '') === 'active' ? 'selected' : '' ?>>Active</option>
        <option value="inactive" <?= ($fv['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
    </select>
</div>
