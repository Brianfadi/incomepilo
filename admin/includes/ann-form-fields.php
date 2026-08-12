<?php
$fv = $fv ?? [];
$annTypes = ['info','warning','maintenance','promotion'];
?>
<div class="form-group">
    <label>Title</label>
    <input type="text" name="title" class="form-control" value="<?= e($fv['title'] ?? '') ?>" required>
</div>
<div class="form-group">
    <label>Message</label>
    <textarea name="message" class="form-control" rows="3" required><?= e($fv['message'] ?? '') ?></textarea>
</div>
<div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
    <div class="form-group">
        <label>Type</label>
        <select name="type" class="form-control">
            <?php foreach ($annTypes as $t): ?>
                <option value="<?= $t ?>" <?= ($fv['type'] ?? '') === $t ? 'selected' : '' ?>><?= ucfirst($t) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="form-group">
        <label>Target</label>
        <select name="target" class="form-control">
            <option value="all" <?= ($fv['target'] ?? '') === 'all' ? 'selected' : '' ?>>All Users</option>
            <option value="selected" <?= ($fv['target'] ?? '') === 'selected' ? 'selected' : '' ?>>Selected</option>
        </select>
    </div>
</div>
<div class="form-group">
    <label style="display:flex;gap:8px;align-items:center;font-weight:500;">
        <input type="checkbox" name="is_active" value="1" <?= !empty($fv['is_active']) ? 'checked' : '' ?>> Active
    </label>
</div>
