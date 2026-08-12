<?php
$fv = $fv ?? [];
?>
<div class="form-group">
    <label>Title</label>
    <input type="text" name="title" class="form-control" value="<?= e($fv['title'] ?? '') ?>" required>
</div>
<div class="form-group">
    <label>URL (short link)</label>
    <input type="url" name="url" class="form-control" value="<?= e($fv['url'] ?? '') ?>" required>
</div>
<div class="form-group">
    <label>Destination URL</label>
    <input type="url" name="destination_url" class="form-control" value="<?= e($fv['destination_url'] ?? '') ?>" required>
</div>
<div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
    <div class="form-group">
        <label>Reward</label>
        <input type="number" step="0.01" name="reward" class="form-control" value="<?= e($fv['reward'] ?? '') ?>" required>
    </div>
    <div class="form-group">
        <label>Wait Time (seconds)</label>
        <input type="number" name="wait_time" class="form-control" value="<?= e($fv['wait_time'] ?? 10) ?>">
    </div>
</div>
<div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
    <div class="form-group">
        <label>Max Clicks (0 = unlimited)</label>
        <input type="number" name="max_clicks" class="form-control" value="<?= e($fv['max_clicks'] ?? 0) ?>">
    </div>
    <div class="form-group">
        <label>Status</label>
        <select name="status" class="form-control">
            <option value="active" <?= ($fv['status'] ?? '') === 'active' ? 'selected' : '' ?>>Active</option>
            <option value="inactive" <?= ($fv['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
        </select>
    </div>
</div>
