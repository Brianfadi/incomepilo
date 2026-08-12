<?php
require_once '../core/bootstrap.php';
Session::start();

header('Content-Type: application/json');

$amount = (float) ($_GET['amount'] ?? 0);
$user = Auth::check() ? Auth::user() : null;

if ($amount <= 0) {
    echo json_encode(['formattedFee' => format_amount(0), 'formattedNet' => format_amount(0), 'fee' => 0, 'net' => 0]);
    exit;
}

$fee = Wallet::calculateWithdrawalFee($amount);
$net = $amount - $fee;

echo json_encode([
    'formattedFee' => format_amount($fee),
    'formattedNet' => format_amount($net),
    'fee' => $fee,
    'net' => $net,
]);
