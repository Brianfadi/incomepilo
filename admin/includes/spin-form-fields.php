<?php
$fv = $fv ?? [];
$types = ['cash','bonus','referral_boost','free_spin','no_reward'];
?>
<div class="form-group">
    <label>Label</label>
    <input type="text" name="label" class="form-control" value="<?= e($fv['label'] ?? '') ?>" required>
</div>
<div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
    <div class="form-group">
        <label>Type</label>
        <select name="type" class="form-control">
            <?php foreach ($types as $t): ?>
                <option value="<?= $t ?>" <?= ($fv['type'] ?? '') === $t ? 'selected' : '' ?>><?= str_replace('_', ' ', ucfirst($t)) ?></option>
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
<div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
    <div class="form-group">
        <label>Value</label>
        <input type="number" step="0.01" name="value" class="form-control" value="<?= e($fv['value'] ?? '') ?>">
    </div>
    <div class="form-group">
        <label>Probability (%)</label>
        <input type="number" step="0.01" name="probability" class="form-control" value="<?= e($fv['probability'] ?? '') ?>">
    </div>
</div>
<div class="form-group">
    <label>Color</label>
    <input type="color" name="color" class="form-control" value="<?= e($fv['color'] ?? '#6366f1') ?>" style="height:42px;padding:4px;">
</div>
