<?php
require_once '../core/bootstrap.php';
Session::start();
Auth::requireAdmin();
$db = Database::getInstance();

$settingsGroups = [
    'general' => [
        'label' => 'General',
        'icon' => '⚙️',
        'desc' => 'Core branding, currency and site description.',
        'fields' => [
            ['key' => 'site_name', 'label' => 'Website Name', 'type' => 'text', 'hint' => 'Shown in the browser tab and emails.'],
            ['key' => 'site_logo', 'label' => 'Logo Path', 'type' => 'text', 'hint' => 'Relative path from the site root, e.g. /assets/img/logo.png'],
            ['key' => 'site_currency', 'label' => 'Currency Symbol', 'type' => 'text', 'hint' => 'Symbol used across the platform, e.g. $'],
            ['key' => 'site_description', 'label' => 'Site Description', 'type' => 'textarea', 'hint' => 'Used for SEO and social sharing.'],
        ],
    ],
    'payment' => [
        'label' => 'Payment',
        'icon' => '💳',
        'desc' => 'Withdrawal limits and processing fees.',
        'fields' => [
            ['key' => 'min_withdrawal', 'label' => 'Minimum Withdrawal', 'type' => 'text'],
            ['key' => 'max_withdrawal', 'label' => 'Maximum Withdrawal', 'type' => 'text'],
            ['key' => 'withdrawal_fee_percent', 'label' => 'Withdrawal Fee (%)', 'type' => 'text'],
            ['key' => 'withdrawal_fee_fixed', 'label' => 'Withdrawal Fixed Fee', 'type' => 'text'],
        ],
    ],
    'earning' => [
        'label' => 'Earning',
        'icon' => '💸',
        'desc' => 'Bonuses and optional earning modules.',
        'fields' => [
            ['key' => 'welcome_bonus', 'label' => 'Welcome Bonus', 'type' => 'text'],
            ['key' => 'daily_checkin_enabled', 'label' => 'Enable Daily Check-in', 'type' => 'checkbox'],
            ['key' => 'spin_enabled', 'label' => 'Enable Spin & Win', 'type' => 'checkbox'],
        ],
    ],
    'referral' => [
        'label' => 'Referral',
        'icon' => '👥',
        'desc' => 'Referral rewards and commission structure.',
        'fields' => [
            ['key' => 'referral_bonus', 'label' => 'Referral Signup Bonus', 'type' => 'text'],
            ['key' => 'referral_commission_percent', 'label' => 'Referral Commission (%)', 'type' => 'text'],
            ['key' => 'max_referral_reward', 'label' => 'Max Referral Reward', 'type' => 'text'],
        ],
    ],
    'email' => [
        'label' => 'Email',
        'icon' => '📧',
        'desc' => 'SMTP credentials for outgoing mail.',
        'fields' => [
            ['key' => 'smtp_host', 'label' => 'SMTP Host', 'type' => 'text'],
            ['key' => 'smtp_port', 'label' => 'SMTP Port', 'type' => 'text'],
            ['key' => 'smtp_user', 'label' => 'SMTP Username', 'type' => 'text'],
            ['key' => 'smtp_pass', 'label' => 'SMTP Password', 'type' => 'text'],
            ['key' => 'smtp_from', 'label' => 'From Email', 'type' => 'text'],
        ],
    ],
    'security' => [
        'label' => 'Security',
        'icon' => '🛡️',
        'desc' => 'Maintenance mode and anti-bot protection.',
        'fields' => [
            ['key' => 'maintenance_mode', 'label' => 'Maintenance Mode', 'type' => 'checkbox'],
            ['key' => 'captcha_site_key', 'label' => 'Captcha Site Key', 'type' => 'text'],
            ['key' => 'captcha_secret_key', 'label' => 'Captcha Secret Key', 'type' => 'text'],
        ],
    ],
    'social' => [
        'label' => 'Social',
        'icon' => '🌐',
        'desc' => 'Link your social media profiles.',
        'fields' => [
            ['key' => 'social_facebook', 'label' => 'Facebook URL', 'type' => 'text'],
            ['key' => 'social_twitter', 'label' => 'Twitter URL', 'type' => 'text'],
            ['key' => 'social_telegram', 'label' => 'Telegram URL', 'type' => 'text'],
            ['key' => 'social_instagram', 'label' => 'Instagram URL', 'type' => 'text'],
        ],
    ],
    'seo' => [
        'label' => 'SEO',
        'icon' => '🔍',
        'desc' => 'Meta tags for search engines.',
        'fields' => [
            ['key' => 'seo_title', 'label' => 'Meta Title', 'type' => 'text'],
            ['key' => 'seo_description', 'label' => 'Meta Description', 'type' => 'textarea'],
            ['key' => 'seo_keywords', 'label' => 'Meta Keywords', 'type' => 'text'],
        ],
    ],
];

$knownKeys = [];
foreach ($settingsGroups as $g) {
    foreach ($g['fields'] as $f) {
        $knownKeys[] = $f['key'];
    }
}

if (is_post() && CSRF::verify($_POST[CSRF_TOKEN_NAME] ?? '')) {
    foreach ($knownKeys as $key) {
        if (isset($_POST[$key])) {
            $val = $_POST[$key];
        } elseif (in_array($key, ['maintenance_mode', 'daily_checkin_enabled', 'spin_enabled'])) {
            $val = 0;
        } else {
            continue;
        }
        Settings::set($key, $val);
    }
    flash('success', 'Settings saved successfully.');
    Logger::log(Auth::id(), 'admin_update_settings', 'Updated website settings');
    redirect('settings.php');
}

$csrfInput = CSRF::field();
require_once 'includes/layout.php';
adminHeader('Website & System Settings', 'settings');
?>

<div class="settings-hero">
    <div class="settings-hero-icon">⚙️</div>
    <div>
        <h1 class="settings-hero-title">Website &amp; System Settings</h1>
        <p class="settings-hero-sub">Tune how IncomePilo looks, earns and runs. Changes apply site-wide.</p>
    </div>
</div>

<form method="POST" class="settings-form">
    <?= $csrfInput ?>
    <div class="settings-tabs" role="tablist">
        <?php $first = true; foreach ($settingsGroups as $gid => $g): ?>
            <button type="button" class="settings-tab <?= $first ? 'active' : '' ?>" onclick="showSettingsTab('<?= $gid ?>')" data-tab="<?= $gid ?>">
                <span class="settings-tab-ic"><?= $g['icon'] ?></span>
                <span class="settings-tab-label"><?= e($g['label']) ?></span>
            </button>
            <?php $first = false; ?>
        <?php endforeach; ?>
    </div>

    <?php $first = true; foreach ($settingsGroups as $gid => $g): ?>
        <section class="settings-panel card" id="<?= $gid ?>" style="display:<?= $first ? 'block' : 'none' ?>;">
            <div class="card-header settings-panel-head">
                <div class="settings-panel-title">
                    <span class="settings-panel-ic"><?= $g['icon'] ?></span>
                    <div>
                        <h2><?= e($g['label']) ?> Settings</h2>
                        <p><?= e($g['desc'] ?? '') ?></p>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <div class="settings-grid">
                    <?php foreach ($g['fields'] as $f):
                        $val = Settings::get($f['key'], '');
                    ?>
                        <div class="form-group<?= $f['type'] === 'checkbox' ? ' form-group-switch' : '' ?>">
                            <div class="form-group-head">
                                <label for="<?= e($f['key']) ?>"><?= e($f['label']) ?></label>
                                <?php if ($f['type'] === 'checkbox'): ?>
                                    <span class="switch-state" data-for="<?= e($f['key']) ?>"><?= $val == 1 ? 'Enabled' : 'Disabled' ?></span>
                                <?php endif; ?>
                            </div>
                            <?php if ($f['type'] === 'textarea'): ?>
                                <textarea id="<?= e($f['key']) ?>" name="<?= e($f['key']) ?>" class="form-control" rows="3"><?= e($val) ?></textarea>
                            <?php elseif ($f['type'] === 'checkbox'): ?>
                                <label class="switch">
                                    <input type="checkbox" id="<?= e($f['key']) ?>" name="<?= e($f['key']) ?>" value="1" <?= $val == 1 ? 'checked' : '' ?>>
                                    <span class="switch-track"><span class="switch-thumb"></span></span>
                                </label>
                            <?php else: ?>
                                <input type="text" id="<?= e($f['key']) ?>" name="<?= e($f['key']) ?>" class="form-control" value="<?= e($val) ?>" placeholder="<?= e($f['label']) ?>">
                            <?php endif; ?>
                            <?php if (!empty($f['hint'])): ?>
                                <small class="form-hint"><?= e($f['hint']) ?></small>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
        <?php $first = false; ?>
    <?php endforeach; ?>

    <div class="settings-actions">
        <a href="settings.php" class="btn btn-ghost">Reset</a>
        <button type="submit" class="btn btn-primary">💾 Save Settings</button>
    </div>
</form>

<?php adminFooter(); ?>

<script>
function showSettingsTab(id) {
    document.querySelectorAll('.settings-panel').forEach(function (p) { p.style.display = 'none'; });
    document.querySelectorAll('.settings-tab').forEach(function (t) { t.classList.remove('active'); });
    var el = document.getElementById(id);
    if (el) el.style.display = 'block';
    var btn = document.querySelector('.settings-tab[data-tab="' + id + '"]');
    if (btn) btn.classList.add('active');
}

document.querySelectorAll('.switch input').forEach(function (input) {
    input.addEventListener('change', function () {
        var badge = document.querySelector('.switch-state[data-for="' + input.id + '"]');
        if (!badge) return;
        badge.textContent = input.checked ? 'Enabled' : 'Disabled';
        if (input.checked) {
            badge.style.background = 'rgba(34,197,94,0.14)';
            badge.style.color = '#16A34A';
        } else {
            badge.style.background = 'rgba(239,68,68,0.12)';
            badge.style.color = '#DC2626';
        }
    });
});
window.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.switch input:checked').forEach(function (input) {
        var badge = document.querySelector('.switch-state[data-for="' + input.id + '"]');
        if (!badge) return;
        badge.style.background = 'rgba(34,197,94,0.14)';
        badge.style.color = '#16A34A';
    });
});
</script>
