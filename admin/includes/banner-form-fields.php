<?php
$fv = $fv ?? [];
$positions = ['header','sidebar','between_tasks','dashboard','profile','footer','popup'];
?>
<div class="form-group">
    <label>Title</label>
    <input type="text" name="title" class="form-control" value="<?= e($fv['title'] ?? '') ?>" required>
</div>
<div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
    <div class="form-group">
        <label>Position</label>
        <select name="position" class="form-control">
            <?php foreach ($positions as $p): ?>
                <option value="<?= $p ?>" <?= ($fv['position'] ?? '') === $p ? 'selected' : '' ?>><?= str_replace('_', ' ', ucfirst($p)) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="form-group">
        <label>Status</label>
        <select name="status" class="form-control">
            <option value="active" <?= ($fv['status'] ?? '') === 'active' ? 'selected' : '' ?>>Active</option>
            <option value="inactive" <?= ($fv['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
        </select>
    </div>
</div>
<div class="form-group">
    <label>Ad Code (HTML / JS)</label>
    <textarea name="code" class="form-control" rows="5"><?= e($fv['code'] ?? '') ?></textarea>
</div>
