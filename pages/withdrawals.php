<?php
require_once '../core/bootstrap.php';
Session::start();
Auth::requireLogin();

$db = Database::getInstance();
$user = Auth::user();

$availableBalance = Wallet::getBalance($user['id']) + $user['referral_balance'] + $user['bonus_balance'];
$minWithdrawal = (float) Settings::get('min_withdrawal', 1000);
$maxWithdrawal = (float) Settings::get('max_withdrawal', 500000);

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!CSRF::verify($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Please try again.';
    } else {
        $amount = (float) ($_POST['amount'] ?? 0);
        $method = $_POST['payment_method'] ?? '';

        if ($amount < $minWithdrawal) {
            $error = 'Minimum withdrawal is ' . format_amount($minWithdrawal);
        } elseif ($amount > $maxWithdrawal) {
            $error = 'Maximum withdrawal is ' . format_amount($maxWithdrawal);
        } elseif ($amount > $availableBalance) {
            $error = 'Insufficient balance. You have ' . format_amount($availableBalance);
        } else {
            $paymentDetails = [];

            if ($method === 'bank') {
                $paymentDetails = [
                    'account_number' => trim($_POST['account_number'] ?? ''),
                    'bank_name' => trim($_POST['bank_name'] ?? ''),
                    'account_name' => trim($_POST['account_name'] ?? ''),
                ];
                if (empty($paymentDetails['account_number']) || empty($paymentDetails['bank_name'])) {
                    $error = 'Please fill in your bank details.';
                }
            } else {
                $paymentDetails = ['wallet_address' => trim($_POST['wallet_address'] ?? '')];
                if (empty($paymentDetails['wallet_address'])) {
                    $error = 'Please enter your wallet address.';
                }
            }

            if (empty($error)) {
                $fee = Wallet::calculateWithdrawalFee($amount);
                $netAmount = $amount - $fee;

                $debited = Wallet::withdraw($user['id'], $amount, 'withdrawal', "Withdrawal request via " . ucfirst($method) . " (fee " . format_amount($fee) . ")");

                if ($debited) {
                    $withdrawalId = $db->insert('withdrawals', [
                        'user_id' => $user['id'],
                        'amount' => $amount,
                        'fee' => $fee,
                        'net_amount' => $netAmount,
                        'payment_method' => $method,
                        'payment_details' => json_encode($paymentDetails),
                        'status' => 'pending',
                    ]);

                    Notification::create($user['id'], 'Withdrawal Submitted', 'Your withdrawal request of ' . format_amount($netAmount) . ' is pending review.', 'warning', '/pages/withdrawals.php');
                    Logger::log($user['id'], 'withdrawal_request', "Requested " . format_amount($amount));
                    $success = 'Withdrawal request submitted successfully! It will be reviewed by an admin.';
                } else {
                    $error = 'Something went wrong processing your withdrawal. Please try again.';
                }
            }
        }
    }
}

$withdrawals = $db->fetchAll(
    "SELECT * FROM withdrawals WHERE user_id = ? ORDER BY created_at DESC LIMIT 20",
    [$user['id']]
);

$currentPage = 'withdrawals';

// Compute individual balance components for the hero
$earnedBalance   = Wallet::getBalance($user['id']);
$referralBalance = (float)($user['referral_balance'] ?? 0);
$bonusBalance    = (float)($user['bonus_balance'] ?? 0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Withdrawals - IncomePilo</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'] . '/IncomePilo/assets/css/style.css') ?>">
    <link rel="stylesheet" href="../assets/css/dashboard.css?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'] . '/IncomePilo/assets/css/dashboard.css') ?>">
    <style>
        /* ── Withdrawal page enhancements ── */
        .wd-hero {
            background: linear-gradient(135deg, #064E3B 0%, #065F46 40%, #059669 100%);
            border-radius: var(--radius-xl); padding: 36px 32px 32px; color: #fff;
            position: relative; overflow: hidden; margin-bottom: 28px;
            box-shadow: 0 16px 40px -8px rgba(5,150,105,0.45);
        }
        .wd-hero::before {
            content: ""; position: absolute; top: -60px; right: -60px;
            width: 240px; height: 240px; border-radius: 50%;
            background: rgba(255,255,255,0.06); pointer-events: none;
        }
        .wd-hero::after {
            content: ""; position: absolute; bottom: -80px; left: -40px;
            width: 200px; height: 200px; border-radius: 50%;
            background: rgba(255,255,255,0.04); pointer-events: none;
        }
        .wd-hero-top {
            display: flex; align-items: flex-start; justify-content: space-between;
            gap: 16px; flex-wrap: wrap; margin-bottom: 24px; position: relative; z-index: 1;
        }
        .wd-hero-label {
            font-size: 12px; font-weight: 700; text-transform: uppercase;
            letter-spacing: 1.5px; opacity: 0.7; margin-bottom: 6px;
        }
        .wd-hero-amount {
            font-size: 44px; font-weight: 900; line-height: 1;
            text-shadow: 0 2px 16px rgba(0,0,0,0.2);
        }
        .wd-hero-badge {
            display: inline-flex; align-items: center; gap: 6px; padding: 7px 14px;
            background: rgba(255,255,255,0.15); border-radius: 20px;
            font-size: 13px; font-weight: 700; backdrop-filter: blur(6px);
            border: 1px solid rgba(255,255,255,0.2); white-space: nowrap;
        }
        .wd-hero-badge .dot { width: 8px; height: 8px; border-radius: 50%; background: #6EE7B7; }
        .wd-hero-breakdown {
            display: flex; gap: 12px; flex-wrap: wrap; position: relative; z-index: 1;
        }
        .wd-hero-pill {
            flex: 1; min-width: 120px; padding: 12px 16px;
            background: rgba(255,255,255,0.12); border-radius: 12px;
            border: 1px solid rgba(255,255,255,0.15); backdrop-filter: blur(6px);
            transition: background 0.2s;
        }
        .wd-hero-pill:hover { background: rgba(255,255,255,0.2); }
        .wd-hero-pill-label {
            font-size: 11px; font-weight: 700; opacity: 0.65;
            text-transform: uppercase; letter-spacing: 0.8px; display: block; margin-bottom: 4px;
        }
        .wd-hero-pill-value { font-size: 17px; font-weight: 800; }
        .wd-hero-limits {
            display: flex; gap: 10px; flex-wrap: wrap; margin-top: 14px;
            position: relative; z-index: 1;
        }
        .wd-hero-limit {
            display: flex; align-items: center; gap: 5px; font-size: 12px;
            font-weight: 600; opacity: 0.75;
        }
        .wd-hero-limit span { opacity: 1; font-weight: 800; }

        /* Form card upgrade */
        .wd-form-card-v2 {
            background: var(--card-bg); border-radius: var(--radius-lg);
            box-shadow: var(--shadow-md); border: 1px solid var(--border); overflow: hidden;
        }
        .wd-form-card-v2-header {
            padding: 20px 24px; border-bottom: 1px solid var(--border);
            background: linear-gradient(135deg, #F0FDF4, #ECFDF5);
            display: flex; align-items: center; gap: 10px;
        }
        .wd-form-card-v2-header .hdr-icon {
            width: 38px; height: 38px; border-radius: 10px;
            background: linear-gradient(135deg, #059669, #10B981);
            display: grid; place-items: center; font-size: 17px;
            box-shadow: 0 4px 12px -2px rgba(5,150,105,0.4);
        }
        .wd-form-card-v2-header h3 {
            font-size: 16px; font-weight: 800; color: var(--gray-800);
        }
        .wd-form-card-v2-header small {
            display: block; font-size: 12px; color: var(--gray-500); margin-top: 1px;
        }

        /* Method tabs v2 */
        .wd-method-tabs-v2 {
            display: grid; grid-template-columns: repeat(5,1fr); gap: 8px; margin-bottom: 20px;
        }
        .wd-method-tab-v2 {
            padding: 12px 6px; border: 2px solid var(--border); border-radius: 12px;
            background: var(--gray-50); cursor: pointer; text-align: center;
            transition: all 0.2s cubic-bezier(0.4,0,0.2,1);
            display: flex; flex-direction: column; align-items: center; gap: 5px;
        }
        .wd-method-tab-v2:hover {
            border-color: var(--primary); background: #EEF2FF; transform: translateY(-2px);
        }
        .wd-method-tab-v2.active {
            border-color: var(--secondary); background: #ECFDF5; color: #065F46;
            box-shadow: 0 4px 16px -4px rgba(5,150,105,0.35);
            transform: translateY(-2px);
        }
        .wd-method-tab-v2 .tab-ico { font-size: 22px; }
        .wd-method-tab-v2 .tab-lbl {
            font-size: 11px; font-weight: 700; color: var(--gray-500);
        }
        .wd-method-tab-v2.active .tab-lbl { color: #065F46; }

        /* Amount input with icon */
        .wd-amount-wrap { position: relative; }
        .wd-amount-wrap .wd-currency {
            position: absolute; left: 14px; top: 50%; transform: translateY(-50%);
            font-size: 16px; font-weight: 800; color: var(--gray-500); pointer-events: none;
        }
        .wd-amount-wrap .wd-form-input { padding-left: 34px; font-size: 18px; font-weight: 800; }
        .wd-amount-wrap .wd-quick-fill {
            position: absolute; right: 10px; top: 50%; transform: translateY(-50%);
            display: flex; gap: 4px;
        }
        .wd-qf-btn {
            padding: 4px 9px; border-radius: 6px; border: 1px solid var(--border);
            background: var(--gray-100); font-size: 11px; font-weight: 700;
            color: var(--gray-500); cursor: pointer; transition: all 0.15s;
        }
        .wd-qf-btn:hover { background: #EEF2FF; border-color: var(--primary); color: var(--primary); }

        /* Fee preview v2 */
        .wd-fee-box {
            background: linear-gradient(135deg, #F0FDF4, #ECFDF5);
            border: 1.5px solid #A7F3D0; border-radius: 12px;
            padding: 16px 20px; margin-bottom: 20px; display: flex;
            align-items: center; gap: 0;
        }
        .wd-fee-col { flex: 1; }
        .wd-fee-col + .wd-fee-col { border-left: 1.5px solid #A7F3D0; padding-left: 20px; }
        .wd-fee-col-label {
            font-size: 11px; font-weight: 700; text-transform: uppercase;
            letter-spacing: 0.8px; color: #059669; margin-bottom: 4px;
        }
        .wd-fee-col-val { font-size: 14px; font-weight: 700; color: var(--gray-700); }
        .wd-fee-col-val.big { font-size: 22px; font-weight: 900; color: #059669; }
        .wd-fee-divider { font-size: 18px; color: #A7F3D0; padding: 0 16px; flex-shrink: 0; }

        /* Submit button v2 */
        .wd-submit-v2 {
            width: 100%; padding: 16px; border: none; border-radius: 12px;
            background: linear-gradient(135deg, #059669, #10B981);
            color: #fff; font-size: 16px; font-weight: 800; cursor: pointer;
            display: flex; align-items: center; justify-content: center; gap: 10px;
            transition: all 0.25s; letter-spacing: 0.3px;
            box-shadow: 0 6px 20px -4px rgba(5,150,105,0.45);
        }
        .wd-submit-v2:hover { transform: translateY(-2px); box-shadow: 0 12px 30px -4px rgba(5,150,105,0.55); }
        .wd-submit-v2:active { transform: translateY(0); }

        /* History card v2 */
        .wd-hist-card-v2 {
            background: var(--card-bg); border-radius: var(--radius-lg);
            box-shadow: var(--shadow-md); border: 1px solid var(--border); overflow: hidden;
        }
        .wd-hist-header-v2 {
            padding: 20px 24px; border-bottom: 1px solid var(--border);
            display: flex; align-items: center; justify-content: space-between;
            background: linear-gradient(135deg, #FFFBEB, #FEF3C7);
        }
        .wd-hist-header-v2 .hdr-left { display: flex; align-items: center; gap: 10px; }
        .wd-hist-header-v2 .hdr-icon {
            width: 38px; height: 38px; border-radius: 10px;
            background: linear-gradient(135deg, #F59E0B, #D97706);
            display: grid; place-items: center; font-size: 17px;
            box-shadow: 0 4px 12px -2px rgba(245,158,11,0.4);
        }
        .wd-hist-header-v2 h3 { font-size: 16px; font-weight: 800; color: var(--gray-800); }
        .wd-hist-count-v2 {
            padding: 5px 14px; border-radius: 20px;
            background: rgba(245,158,11,0.15); border: 1px solid rgba(245,158,11,0.3);
            font-size: 12px; font-weight: 700; color: #92400E;
        }
        .wd-hist-item-v2 {
            display: flex; align-items: center; gap: 14px;
            padding: 16px 24px; border-bottom: 1px solid var(--border);
            transition: background 0.15s; position: relative;
        }
        .wd-hist-item-v2:last-child { border-bottom: none; }
        .wd-hist-item-v2:hover { background: var(--gray-50); }
        .wd-hist-item-v2::before {
            content: ""; position: absolute; left: 0; top: 20%; bottom: 20%;
            width: 3px; border-radius: 0 3px 3px 0; opacity: 0;
            transition: opacity 0.15s;
        }
        .wd-hist-item-v2:hover::before { opacity: 1; background: var(--primary); }
        .wd-hist-icon-v2 {
            width: 44px; height: 44px; border-radius: 12px; display: grid;
            place-items: center; font-size: 20px; flex-shrink: 0;
        }
        .wd-hist-icon-v2.pending { background: linear-gradient(135deg, #FEF3C7, #FDE68A); }
        .wd-hist-icon-v2.approved { background: linear-gradient(135deg, #DCFCE7, #BBF7D0); }
        .wd-hist-icon-v2.paid { background: linear-gradient(135deg, #DBEAFE, #BFDBFE); }
        .wd-hist-icon-v2.rejected { background: linear-gradient(135deg, #FEE2E2, #FECACA); }
        .wd-hist-info-v2 { flex: 1; min-width: 0; }
        .wd-hist-method-v2 { font-size: 14px; font-weight: 700; color: var(--gray-800); }
        .wd-hist-meta-v2 {
            display: flex; align-items: center; gap: 6px; margin-top: 3px;
            font-size: 12px; color: var(--gray-400); font-weight: 600;
        }
        .wd-hist-meta-v2 .id-tag {
            padding: 1px 7px; border-radius: 5px; background: var(--gray-100);
            font-size: 11px; font-weight: 700; color: var(--gray-500);
        }
        .wd-status-v2 {
            display: inline-flex; align-items: center; gap: 5px;
            padding: 3px 10px; border-radius: 7px; font-size: 11px;
            font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; margin-top: 5px;
        }
        .wd-status-v2::before { content: ""; width: 6px; height: 6px; border-radius: 50%; }
        .wd-status-v2.pending { background: #FEF3C7; color: #92400E; }
        .wd-status-v2.pending::before { background: #F59E0B; }
        .wd-status-v2.approved { background: #DCFCE7; color: #166534; }
        .wd-status-v2.approved::before { background: #22C55E; }
        .wd-status-v2.paid { background: #DBEAFE; color: #1E40AF; }
        .wd-status-v2.paid::before { background: #3B82F6; }
        .wd-status-v2.rejected { background: #FEE2E2; color: #991B1B; }
        .wd-status-v2.rejected::before { background: #EF4444; }
        .wd-hist-right-v2 { text-align: right; flex-shrink: 0; }
        .wd-hist-amount-v2 { font-size: 16px; font-weight: 800; color: var(--gray-900); }
        .wd-hist-net-v2 { font-size: 12px; font-weight: 700; color: #059669; margin-top: 3px; }
        .wd-hist-empty-v2 { text-align: center; padding: 56px 24px; }
        .wd-hist-empty-v2 .emp-ico {
            width: 72px; height: 72px; border-radius: 20px; margin: 0 auto 16px;
            background: linear-gradient(135deg, #ECFDF5, #D1FAE5);
            display: grid; place-items: center; font-size: 32px;
        }
        .wd-hist-empty-v2 h4 { font-size: 16px; font-weight: 800; color: var(--gray-700); margin-bottom: 6px; }
        .wd-hist-empty-v2 p { font-size: 13px; color: var(--gray-400); }

        /* Input field enhancement */
        .wd-input-with-icon { position: relative; }
        .wd-input-with-icon .inp-icon {
            position: absolute; left: 14px; top: 50%; transform: translateY(-50%);
            font-size: 15px; pointer-events: none; opacity: 0.5;
        }
        .wd-input-with-icon .wd-form-input { padding-left: 38px; }

        @media (max-width: 640px) {
            .wd-hero-amount { font-size: 32px; }
            .wd-method-tabs-v2 { grid-template-columns: repeat(3, 1fr); }
            .wd-fee-box { flex-direction: column; gap: 12px; }
            .wd-fee-col + .wd-fee-col { border-left: none; border-top: 1.5px solid #A7F3D0; padding-left: 0; padding-top: 12px; }
        }
    </style>
</head>
<body>
    <div class="layout">
        <?php require __DIR__ . '/includes/user-sidebar.php'; ?>

        <main class="main-content">
            <header class="topbar">
                <div class="topbar-left">
                    <button class="sidebar-toggle" aria-label="Toggle sidebar">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="16" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
                    </button>
                    <h1 class="topbar-title">Withdrawals</h1>
                </div>
                <div class="topbar-actions">
                    <a href="notifications.php" class="notification-bell">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                        <?php if (Notification::unreadCount($user['id']) > 0): ?>
                            <span class="badge"><?= e(Notification::unreadCount($user['id'])) ?></span>
                        <?php endif; ?>
                    </a>
                    <div class="user-menu">
                        <div class="avatar"><?= strtoupper(substr($user['full_name'], 0, 1)) ?></div>
                        <span class="user-name"><?= e($user['full_name']) ?></span>
                        <div class="dropdown">
                            <a href="profile.php">Profile</a>
                            <a href="logout.php">Logout</a>
                        </div>
                    </div>
                </div>
            </header>

            <div class="content">
                <?php if ($error): ?>
                    <div class="alert alert-danger" style="margin-bottom:20px;"><?= e($error) ?></div>
                <?php endif; ?>
                <?php if ($success): ?>
                    <div class="alert alert-success" style="margin-bottom:20px;"><?= e($success) ?></div>
                <?php endif; ?>

                <!-- ── Balance Hero ── -->
                <div class="wd-hero">
                    <div class="wd-hero-top">
                        <div>
                            <div class="wd-hero-label">Total Available Balance</div>
                            <div class="wd-hero-amount"><?= format_amount($availableBalance) ?></div>
                        </div>
                        <div class="wd-hero-badge">
                            <span class="dot"></span>
                            Ready to Withdraw
                        </div>
                    </div>
                    <div class="wd-hero-breakdown">
                        <div class="wd-hero-pill">
                            <span class="wd-hero-pill-label">💼 Earnings</span>
                            <span class="wd-hero-pill-value"><?= format_amount($earnedBalance) ?></span>
                        </div>
                        <div class="wd-hero-pill">
                            <span class="wd-hero-pill-label">👥 Referrals</span>
                            <span class="wd-hero-pill-value"><?= format_amount($referralBalance) ?></span>
                        </div>
                        <div class="wd-hero-pill">
                            <span class="wd-hero-pill-label">🎁 Bonus</span>
                            <span class="wd-hero-pill-value"><?= format_amount($bonusBalance) ?></span>
                        </div>
                    </div>
                    <div class="wd-hero-limits">
                        <div class="wd-hero-limit">Min withdrawal: <span><?= format_amount($minWithdrawal) ?></span></div>
                        <div class="wd-hero-limit" style="opacity:0.4;">·</div>
                        <div class="wd-hero-limit">Max withdrawal: <span><?= format_amount($maxWithdrawal) ?></span></div>
                    </div>
                </div>

                <div class="withdrawal-layout">
                    <!-- ── Request Form ── -->
                    <div class="wd-form-card-v2">
                        <div class="wd-form-card-v2-header">
                            <div class="hdr-icon">💸</div>
                            <div>
                                <h3>Request Withdrawal</h3>
                                <small>Funds sent within 24–48 hours after approval</small>
                            </div>
                        </div>
                        <div class="withdrawal-form-body">
                            <form method="POST" id="withdrawalForm">
                                <?= CSRF::field() ?>

                                <div class="wd-form-group">
                                    <label class="wd-form-label">Payment Method</label>
                                    <div class="wd-method-tabs-v2" id="methodTabs">
                                        <div class="wd-method-tab-v2 active" data-method="bank">
                                            <span class="tab-ico">🏦</span>
                                            <span class="tab-lbl">Bank</span>
                                        </div>
                                        <div class="wd-method-tab-v2" data-method="usdt_trc20">
                                            <span class="tab-ico">💲</span>
                                            <span class="tab-lbl">USDT</span>
                                        </div>
                                        <div class="wd-method-tab-v2" data-method="btc">
                                            <span class="tab-ico">₿</span>
                                            <span class="tab-lbl">Bitcoin</span>
                                        </div>
                                        <div class="wd-method-tab-v2" data-method="eth">
                                            <span class="tab-ico">⟠</span>
                                            <span class="tab-lbl">Ethereum</span>
                                        </div>
                                        <div class="wd-method-tab-v2" data-method="ltc">
                                            <span class="tab-ico">Ł</span>
                                            <span class="tab-lbl">Litecoin</span>
                                        </div>
                                    </div>
                                    <input type="hidden" name="payment_method" id="paymentMethod" value="bank">
                                </div>

                                <div id="bankFields">
                                    <div class="wd-form-group">
                                        <label class="wd-form-label">Account Number</label>
                                        <div class="wd-input-with-icon">
                                            <span class="inp-icon">🔢</span>
                                            <input type="text" name="account_number" class="wd-form-input" placeholder="Enter account number">
                                        </div>
                                    </div>
                                    <div class="wd-form-row">
                                        <div class="wd-form-group">
                                            <label class="wd-form-label">Bank Name</label>
                                            <div class="wd-input-with-icon">
                                                <span class="inp-icon">🏦</span>
                                                <input type="text" name="bank_name" class="wd-form-input" placeholder="e.g. Access Bank">
                                            </div>
                                        </div>
                                        <div class="wd-form-group">
                                            <label class="wd-form-label">Account Name</label>
                                            <div class="wd-input-with-icon">
                                                <span class="inp-icon">👤</span>
                                                <input type="text" name="account_name" class="wd-form-input" placeholder="Account holder">
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div id="cryptoFields" style="display:none;">
                                    <div class="wd-form-group">
                                        <label class="wd-form-label">Wallet Address</label>
                                        <div class="wd-input-with-icon">
                                            <span class="inp-icon">🔑</span>
                                            <input type="text" name="wallet_address" class="wd-form-input" placeholder="Enter your wallet address">
                                        </div>
                                    </div>
                                </div>

                                <div class="wd-form-group">
                                    <label class="wd-form-label">Amount (₦)</label>
                                    <div class="wd-amount-wrap">
                                        <span class="wd-currency">₦</span>
                                        <input type="number" name="amount" id="amount" class="wd-form-input"
                                               min="<?= $minWithdrawal ?>" max="<?= $maxWithdrawal ?>"
                                               step="0.01" required placeholder="0.00">
                                        <div class="wd-quick-fill">
                                            <button type="button" class="wd-qf-btn" data-pct="25">25%</button>
                                            <button type="button" class="wd-qf-btn" data-pct="50">50%</button>
                                            <button type="button" class="wd-qf-btn" data-pct="100">Max</button>
                                        </div>
                                    </div>
                                </div>

                                <div class="wd-fee-box">
                                    <div class="wd-fee-col">
                                        <div class="wd-fee-col-label">Processing Fee</div>
                                        <div class="wd-fee-col-val" id="feePreview"><?= format_amount(Wallet::calculateWithdrawalFee(0)) ?></div>
                                    </div>
                                    <div class="wd-fee-divider">→</div>
                                    <div class="wd-fee-col">
                                        <div class="wd-fee-col-label">You Receive</div>
                                        <div class="wd-fee-col-val big" id="netPreview">₦0.00</div>
                                    </div>
                                </div>

                                <button type="submit" class="wd-submit-v2">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22V12M12 12L8 16M12 12l4 4"/><rect x="2" y="4" width="20" height="8" rx="2"/></svg>
                                    Submit Withdrawal Request
                                </button>
                            </form>
                        </div>
                    </div>

                    <!-- ── Withdrawal History ── -->
                    <div class="wd-hist-card-v2">
                        <div class="wd-hist-header-v2">
                            <div class="hdr-left">
                                <div class="hdr-icon">📋</div>
                                <h3>Withdrawal History</h3>
                            </div>
                            <?php if (!empty($withdrawals)): ?>
                                <span class="wd-hist-count-v2"><?= count($withdrawals) ?> records</span>
                            <?php endif; ?>
                        </div>

                        <?php if (empty($withdrawals)): ?>
                            <div class="wd-hist-empty-v2">
                                <div class="emp-ico">💸</div>
                                <h4>No Withdrawals Yet</h4>
                                <p>Submit your first withdrawal request to see the history here.</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($withdrawals as $w): ?>
                                <div class="wd-hist-item-v2">
                                    <div class="wd-hist-icon-v2 <?= e($w['status']) ?>">
                                        <?php
                                            $icons = ['pending'=>'⏳','approved'=>'✅','paid'=>'💰','rejected'=>'❌'];
                                            echo $icons[$w['status']] ?? '💸';
                                        ?>
                                    </div>
                                    <div class="wd-hist-info-v2">
                                        <div class="wd-hist-method-v2">
                                            <?= e(ucfirst(str_replace('_', ' ', $w['payment_method']))) ?>
                                        </div>
                                        <div class="wd-hist-meta-v2">
                                            <span class="id-tag">#<?= e($w['id']) ?></span>
                                            <span>·</span>
                                            <span><?= time_ago($w['created_at']) ?></span>
                                        </div>
                                        <span class="wd-status-v2 <?= e($w['status']) ?>"><?= e(ucfirst($w['status'])) ?></span>
                                    </div>
                                    <div class="wd-hist-right-v2">
                                        <div class="wd-hist-amount-v2"><?= format_amount($w['amount']) ?></div>
                                        <div class="wd-hist-net-v2">Net: <?= format_amount($w['net_amount']) ?></div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script src="../assets/js/app.js?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'] . '/IncomePilo/assets/js/app.js') ?>"></script>
    <script>
        const methodTabs = document.getElementById('methodTabs');
        const methodInput = document.getElementById('paymentMethod');
        const bankFields  = document.getElementById('bankFields');
        const cryptoFields = document.getElementById('cryptoFields');
        const amountInput = document.getElementById('amount');
        const feePreview  = document.getElementById('feePreview');
        const netPreview  = document.getElementById('netPreview');

        // Payment method switching
        methodTabs.addEventListener('click', function(e) {
            const tab = e.target.closest('.wd-method-tab-v2');
            if (!tab) return;
            methodTabs.querySelectorAll('.wd-method-tab-v2').forEach(t => t.classList.remove('active'));
            tab.classList.add('active');
            const method = tab.dataset.method;
            methodInput.value = method;
            bankFields.style.display   = method === 'bank' ? 'block' : 'none';
            cryptoFields.style.display = method !== 'bank' ? 'block' : 'none';
        });

        // Live fee preview
        function updatePreview() {
            const amount = parseFloat(amountInput.value) || 0;
            fetch('/IncomePilo/api/withdrawal-calc.php?amount=' + amount)
                .then(r => r.json())
                .then(data => {
                    feePreview.textContent = data.formattedFee;
                    netPreview.textContent = data.formattedNet;
                })
                .catch(() => {});
        }
        amountInput.addEventListener('input', updatePreview);

        // Quick-fill percentage buttons
        const availBal = <?= json_encode($availableBalance) ?>;
        document.querySelectorAll('.wd-qf-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const pct = parseInt(this.dataset.pct, 10);
                const val = pct === 100
                    ? Math.min(availBal, <?= json_encode($maxWithdrawal) ?>)
                    : (availBal * pct / 100);
                amountInput.value = Math.floor(val * 100) / 100;
                updatePreview();
            });
        });
    </script>
</body>
</html>
