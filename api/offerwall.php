<?php
require_once '../core/bootstrap.php';
Session::start();

$db = Database::getInstance();

// GET: Display offerwall widget placeholder (iframe target)
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $provider = $_GET['provider'] ?? 'cpx';
    $userId = (int) ($_GET['user'] ?? 0);
    $user = $userId ? $db->fetch("SELECT id FROM users WHERE id = ? AND status = 'active'", [$userId]) : null;
    ?>
    <!DOCTYPE html>
    <html><head><meta charset="UTF-8"><title>Offerwall - <?= e($provider) ?></title>
    <link rel="stylesheet" href="../assets/css/style.css"></head>
    <body style="background:#f1f5f9;">
    <div class="container" style="padding:40px 20px;">
        <div class="card"><div class="card-body" style="text-align:center;">
            <h2>Offerwall: <?= e(strtoupper($provider)) ?></h2>
            <p>This is where the <?= e($provider) ?> offerwall would be embedded.</p>
            <?php if (!$user): ?>
                <div class="alert alert-warning">Invalid or missing user. Please login again.</div>
            <?php else: ?>
                <div class="alert alert-info">Complete offers below to earn. Rewards are credited automatically via postback.</div>
                <div class="empty-state"><div class="icon">🎁</div><h3>Offers loading...</h3><p>Integration with <?= e($provider) ?> will appear here.</p></div>
            <?php endif; ?>
        </div></div>
    </div>
    </body></html>
    <?php
    exit;
}

// POST: Postback handler (called by offer provider)
// Expected params: provider, user (id), amount, transaction_id, signature
$data = $_POST;
$provider = $data['provider'] ?? '';
$userId = (int) ($data['user'] ?? 0);
$amount = (float) ($data['amount'] ?? 0);
$transactionId = $data['transaction_id'] ?? '';
$signature = $data['signature'] ?? '';

$providerRow = $db->fetch("SELECT * FROM offerwall_providers WHERE slug = ? AND status = 'active'", [$provider]);
if (!$providerRow || $userId <= 0 || $amount <= 0) {
    http_response_code(400);
    echo 'ERROR';
    exit;
}

// Verify signature (HMAC with api_secret)
$secret = $providerRow['api_secret'] ?? '';
$expectedSig = hash_hmac('sha256', $userId . $amount . $transactionId, $secret);
if ($secret && !hash_equals($expectedSig, $signature)) {
    http_response_code(403);
    echo 'INVALID_SIGNATURE';
    exit;
}

// Check for duplicate transaction
$existing = $db->fetch("SELECT id FROM transactions WHERE reference = ?", ['OW-' . $provider . '-' . $transactionId]);
if ($existing) {
    echo 'DUPLICATE';
    exit;
}

Wallet::credit($userId, $amount, 'task_earning', "Offerwall reward from " . $providerRow['name'], 'main', 'OW-' . $provider . '-' . $transactionId);
Notification::create($userId, 'Offerwall Reward', 'You earned ' . format_amount($amount) . ' from ' . $providerRow['name'] . '!', 'success');
Logger::log($userId, 'offerwall_credit', "Earned " . $amount . " from " . $provider);

echo 'OK';
