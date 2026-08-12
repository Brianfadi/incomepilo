<?php
require_once '../core/bootstrap.php';
Session::start();
Auth::requireLogin();

$db = Database::getInstance();
$user = Auth::user();

$balance = Wallet::getBalance($user['id']);
$totalEarned = $db->query("SELECT SUM(amount) as total FROM transactions WHERE user_id = ?", [$user['id']])->fetch()['total'] ?? 0;
$pendingBalance = $db->query("SELECT SUM(amount) as total FROM transactions WHERE user_id = ? AND status = 'pending'", [$user['id']])->fetch()['total'] ?? 0;
$referralCount = $user['total_referrals'] ?? 0;
$recentTransactions = $db->query("SELECT * FROM transactions WHERE user_id = ? ORDER BY created_at DESC LIMIT 5", [$user['id']])->fetchAll();
$availableTasks = $db->query("SELECT COUNT(*) as count FROM tasks WHERE status = 'active' AND (expiry_date IS NULL OR expiry_date > NOW())")->fetch()['count'] ?? 0;
$lastCheckin = $user['last_checkin'] ? ['checkin_date' => $user['last_checkin'], 'streak' => $user['daily_checkin_streak']] : null;
$todayCheckedIn = $user['last_checkin'] && date('Y-m-d') === $user['last_checkin'];
$unreadCount = Notification::unreadCount($user['id']);
$unreadNotifications = Notification::getUnread($user['id']);

$currentPage = 'dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - IncomePilo.one</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'] . '/IncomePilo/assets/css/style.css') ?>">
    <link rel="stylesheet" href="../assets/css/dashboard.css?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'] . '/IncomePilo/assets/css/dashboard.css') ?>">
    <style>
        /* ── Dashboard page enhancements ── */

        /* Welcome Banner */
        .db-welcome {
            background: linear-gradient(135deg, #312E81 0%, #4F46E5 50%, #7C3AED 100%);
            border-radius: var(--radius-xl); padding: 32px 36px;
            color: #fff; display: flex; align-items: center;
            justify-content: space-between; gap: 24px;
            margin-bottom: 28px; position: relative; overflow: hidden;
            box-shadow: 0 16px 40px -8px rgba(79,70,229,0.5);
        }
        .db-welcome::before {
            content: ""; position: absolute; top: -60px; right: -60px;
            width: 260px; height: 260px; border-radius: 50%;
            background: rgba(255,255,255,0.07); pointer-events: none;
        }
        .db-welcome::after {
            content: ""; position: absolute; bottom: -80px; left: 30%;
            width: 200px; height: 200px; border-radius: 50%;
            background: rgba(255,255,255,0.04); pointer-events: none;
        }
        .db-welcome-left { position: relative; z-index: 1; }
        .db-welcome-greeting {
            font-size: 13px; font-weight: 700; opacity: 0.7;
            text-transform: uppercase; letter-spacing: 1.2px; margin-bottom: 6px;
        }
        .db-welcome-name {
            font-size: 28px; font-weight: 900; line-height: 1.1; margin-bottom: 8px;
            text-shadow: 0 2px 12px rgba(0,0,0,0.15);
        }
        .db-welcome-sub {
            font-size: 14px; opacity: 0.75; line-height: 1.5;
        }
        .db-welcome-right {
            display: flex; gap: 10px; flex-wrap: wrap; flex-shrink: 0;
            position: relative; z-index: 1;
        }
        .db-welcome-btn {
            display: inline-flex; align-items: center; gap: 7px;
            padding: 10px 18px; border-radius: 10px; font-size: 13px; font-weight: 700;
            text-decoration: none; transition: all 0.2s; white-space: nowrap;
        }
        .db-welcome-btn.primary {
            background: rgba(255,255,255,0.2); color: #fff;
            border: 1px solid rgba(255,255,255,0.3); backdrop-filter: blur(6px);
        }
        .db-welcome-btn.primary:hover { background: rgba(255,255,255,0.32); color: #fff; transform: translateY(-2px); }
        .db-welcome-btn.accent {
            background: linear-gradient(135deg, #F59E0B, #FBBF24); color: #1E293B;
            box-shadow: 0 4px 14px -2px rgba(245,158,11,0.5);
        }
        .db-welcome-btn.accent:hover { transform: translateY(-2px); color: #1E293B; box-shadow: 0 8px 20px -2px rgba(245,158,11,0.6); }
        .db-welcome-streak {
            display: flex; align-items: center; gap: 8px; margin-top: 14px;
            background: rgba(255,255,255,0.1); border-radius: 10px;
            padding: 8px 14px; backdrop-filter: blur(4px);
            border: 1px solid rgba(255,255,255,0.15); width: fit-content;
        }
        .db-welcome-streak .streak-fire { font-size: 18px; }
        .db-welcome-streak .streak-text { font-size: 13px; font-weight: 700; }
        .db-welcome-streak .streak-text span { opacity: 0.7; font-weight: 600; }

        /* Stat cards v2 */
        .db-stats-v2 {
            display: grid; grid-template-columns: repeat(4, 1fr);
            gap: 18px; margin-bottom: 28px;
        }
        .db-stat-v2 {
            background: var(--card-bg); border-radius: var(--radius-lg);
            padding: 22px 20px; box-shadow: var(--shadow);
            border: 1px solid var(--border);
            display: flex; flex-direction: column; gap: 14px;
            transition: all 0.25s ease; position: relative; overflow: hidden;
        }
        .db-stat-v2:hover { transform: translateY(-4px); box-shadow: var(--shadow-lg); }
        .db-stat-v2-top { display: flex; align-items: center; justify-content: space-between; }
        .db-stat-v2-icon {
            width: 46px; height: 46px; border-radius: 13px;
            display: grid; place-items: center; font-size: 20px; flex-shrink: 0;
        }
        .db-stat-v2-icon.blue   { background: linear-gradient(135deg, #DBEAFE, #BFDBFE); }
        .db-stat-v2-icon.green  { background: linear-gradient(135deg, #DCFCE7, #BBF7D0); }
        .db-stat-v2-icon.amber  { background: linear-gradient(135deg, #FEF3C7, #FDE68A); }
        .db-stat-v2-icon.purple { background: linear-gradient(135deg, #EDE9FE, #DDD6FE); }
        .db-stat-v2-trend {
            font-size: 11px; font-weight: 700; padding: 3px 9px;
            border-radius: 20px; white-space: nowrap;
        }
        .db-stat-v2-trend.up   { background: #DCFCE7; color: #16A34A; }
        .db-stat-v2-trend.gray { background: var(--gray-100); color: var(--gray-500); }
        .db-stat-v2-value {
            font-size: 26px; font-weight: 900; color: var(--gray-900); line-height: 1;
        }
        .db-stat-v2-label {
            font-size: 12px; font-weight: 600; color: var(--gray-500);
            text-transform: uppercase; letter-spacing: 0.5px; margin-top: 4px;
        }
        .db-stat-v2-bar {
            height: 4px; background: var(--gray-100); border-radius: 2px; overflow: hidden;
        }
        .db-stat-v2-bar-fill {
            height: 100%; border-radius: 2px;
            background: linear-gradient(90deg, var(--primary), #818CF8);
        }
        .db-stat-v2-bar-fill.green  { background: linear-gradient(90deg, #22C55E, #4ADE80); }
        .db-stat-v2-bar-fill.amber  { background: linear-gradient(90deg, #F59E0B, #FCD34D); }
        .db-stat-v2-bar-fill.purple { background: linear-gradient(90deg, #8B5CF6, #A78BFA); }

        /* Dashboard grid v2 */
        .db-grid-v2 {
            display: grid; grid-template-columns: 1fr;
            gap: 24px; margin-bottom: 28px;
        }

        /* Transaction card v2 */
        .db-card-v2 {
            background: var(--card-bg); border-radius: var(--radius-lg);
            box-shadow: var(--shadow); border: 1px solid var(--border); overflow: hidden;
        }
        .db-card-header-v2 {
            padding: 18px 22px; border-bottom: 1px solid var(--border);
            display: flex; align-items: center; justify-content: space-between;
            background: var(--gray-50);
        }
        .db-card-header-v2 .hdr-left { display: flex; align-items: center; gap: 10px; }
        .db-card-header-v2 .hdr-icon {
            width: 34px; height: 34px; border-radius: 9px;
            display: grid; place-items: center; font-size: 15px;
        }
        .db-card-header-v2 .hdr-icon.tx-hdr  { background: linear-gradient(135deg, #DBEAFE, #BFDBFE); }
        .db-card-header-v2 .hdr-icon.qa-hdr  { background: linear-gradient(135deg, #FEF3C7, #FDE68A); }
        .db-card-header-v2 h3 {
            font-size: 15px; font-weight: 800; color: var(--gray-800);
        }
        .db-card-header-v2 .view-all {
            font-size: 12px; font-weight: 700; color: var(--primary);
            text-decoration: none; padding: 5px 12px; border-radius: 7px;
            background: #EEF2FF; transition: all 0.2s;
        }
        .db-card-header-v2 .view-all:hover { background: var(--primary); color: #fff; }

        /* Transaction items v2 */
        .tx-list-v2 { list-style: none; }
        .tx-item-v2 {
            display: flex; align-items: center; gap: 13px;
            padding: 14px 22px; border-bottom: 1px solid var(--gray-100);
            transition: background 0.15s; position: relative;
        }
        .tx-item-v2:last-child { border-bottom: none; }
        .tx-item-v2:hover { background: #F8FAFC; }
        .tx-item-v2::before {
            content: ""; position: absolute; left: 0; top: 25%; bottom: 25%;
            width: 3px; border-radius: 0 3px 3px 0; opacity: 0; transition: opacity 0.15s;
        }
        .tx-item-v2:hover::before { opacity: 1; }
        .tx-item-v2.is-credit::before { background: #22C55E; }
        .tx-item-v2.is-debit::before  { background: #EF4444; }
        .tx-item-v2.is-pending::before { background: #F59E0B; }
        .tx-icon-v2 {
            width: 40px; height: 40px; border-radius: 11px; flex-shrink: 0;
            display: grid; place-items: center; font-size: 16px;
        }
        .tx-icon-v2.credit  { background: linear-gradient(135deg, #DCFCE7, #BBF7D0); }
        .tx-icon-v2.debit   { background: linear-gradient(135deg, #FEE2E2, #FECACA); }
        .tx-icon-v2.pending { background: linear-gradient(135deg, #FEF3C7, #FDE68A); }
        .tx-details-v2 { flex: 1; min-width: 0; }
        .tx-desc-v2 {
            font-size: 13px; font-weight: 600; color: var(--gray-800);
            white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
        }
        .tx-meta-v2 { font-size: 11px; color: var(--gray-400); font-weight: 600; margin-top: 2px; }
        .tx-amount-v2 { font-size: 14px; font-weight: 800; text-align: right; white-space: nowrap; }
        .tx-amount-v2.credit  { color: #16A34A; }
        .tx-amount-v2.debit   { color: #DC2626; }
        .tx-amount-v2.pending { color: #D97706; }
        .tx-empty-v2 {
            text-align: center; padding: 48px 24px;
        }
        .tx-empty-v2 .emp-ico {
            width: 64px; height: 64px; border-radius: 18px; margin: 0 auto 14px;
            background: linear-gradient(135deg, #EEF2FF, #E0E7FF);
            display: grid; place-items: center; font-size: 28px;
        }
        .tx-empty-v2 p { font-size: 13px; color: var(--gray-500); line-height: 1.5; }

        /* Image Slider */
        .db-slider-wrap {
            position: relative; border-radius: var(--radius-xl); overflow: hidden;
            box-shadow: 0 16px 40px -8px rgba(0,0,0,0.18); margin-bottom: 28px;
            background: #0F172A;
        }
        .db-slider-track {
            display: flex; transition: transform 0.55s cubic-bezier(0.4,0,0.2,1);
            will-change: transform;
        }
        .db-slide {
            flex: 0 0 100%; position: relative; overflow: hidden;
        }
        .db-slide img {
            width: 100%; height: 480px; object-fit: cover; display: block;
            transition: transform 6s ease; transform: scale(1);
        }
        .db-slide.active img { transform: scale(1.04); }
        .db-slide-overlay {
            position: absolute; inset: 0;
            background: linear-gradient(135deg, rgba(15,23,42,0.72) 0%, rgba(15,23,42,0.15) 60%, transparent 100%);
        }
        .db-slide-content {
            position: absolute; bottom: 32px; left: 36px; right: 36px; z-index: 2; color: #fff;
        }
        .db-slide-badge {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 5px 13px; border-radius: 20px; font-size: 11px; font-weight: 700;
            text-transform: uppercase; letter-spacing: 0.8px; margin-bottom: 10px;
            backdrop-filter: blur(6px); border: 1px solid rgba(255,255,255,0.2);
        }
        .db-slide-badge.blue   { background: rgba(79,70,229,0.55); }
        .db-slide-badge.green  { background: rgba(5,150,105,0.55); }
        .db-slide-badge.amber  { background: rgba(245,158,11,0.55); }
        .db-slide-title {
            font-size: 26px; font-weight: 900; line-height: 1.2; margin-bottom: 6px;
            text-shadow: 0 2px 12px rgba(0,0,0,0.3);
        }
        .db-slide-desc {
            font-size: 14px; opacity: 0.8; line-height: 1.5; max-width: 480px;
        }
        .db-slide-cta {
            display: inline-flex; align-items: center; gap: 7px; margin-top: 16px;
            padding: 10px 20px; border-radius: 10px; font-size: 13px; font-weight: 700;
            text-decoration: none; transition: all 0.2s; color: #fff;
            border: 1.5px solid rgba(255,255,255,0.35);
            background: rgba(255,255,255,0.15); backdrop-filter: blur(8px);
        }
        .db-slide-cta:hover { background: rgba(255,255,255,0.28); color: #fff; transform: translateY(-2px); }

        /* Slider controls */
        .db-slider-prev, .db-slider-next {
            position: absolute; top: 50%; transform: translateY(-50%); z-index: 10;
            width: 44px; height: 44px; border-radius: 50%; border: none; cursor: pointer;
            background: rgba(255,255,255,0.15); backdrop-filter: blur(8px);
            color: #fff; font-size: 18px; display: grid; place-items: center;
            transition: all 0.2s; border: 1.5px solid rgba(255,255,255,0.2);
        }
        .db-slider-prev { left: 16px; }
        .db-slider-next { right: 16px; }
        .db-slider-prev:hover, .db-slider-next:hover {
            background: rgba(255,255,255,0.3); transform: translateY(-50%) scale(1.08);
        }

        /* Dots */
        .db-slider-dots {
            position: absolute; bottom: 16px; right: 36px; z-index: 10;
            display: flex; gap: 7px; align-items: center;
        }
        .db-slider-dot {
            width: 8px; height: 8px; border-radius: 4px; border: none; cursor: pointer;
            background: rgba(255,255,255,0.4); transition: all 0.3s; padding: 0;
        }
        .db-slider-dot.active {
            width: 24px; background: #fff;
            box-shadow: 0 2px 8px rgba(0,0,0,0.3);
        }

        /* Progress bar */
        .db-slider-progress {
            position: absolute; bottom: 0; left: 0; height: 3px; z-index: 10;
            background: linear-gradient(90deg, #818CF8, #C4B5FD);
            transition: width 0.1s linear; border-radius: 0 2px 0 0;
        }

        /* Earn more strip */
        .db-earn-strip {
            display: grid; grid-template-columns: repeat(3,1fr); gap: 16px; margin-bottom: 28px;
        }
        .db-earn-card {
            border-radius: 16px; padding: 24px 20px;
            display: flex; align-items: center; gap: 16px;
            text-decoration: none; color: #fff; transition: transform 0.28s cubic-bezier(0.4,0,0.2,1), box-shadow 0.28s cubic-bezier(0.4,0,0.2,1);
            position: relative; overflow: hidden;
        }
        .db-earn-card:hover { transform: translateY(-5px) scale(1.02); color: #fff; }
        .db-earn-card.tasks-card { background: linear-gradient(135deg, #1E3A8A 0%, #2563EB 60%, #3B82F6 100%); box-shadow: 0 8px 28px -6px rgba(37,99,235,0.45); }
        .db-earn-card.ptc-card   { background: linear-gradient(135deg, #064E3B 0%, #059669 60%, #10B981 100%); box-shadow: 0 8px 28px -6px rgba(5,150,105,0.45); }
        .db-earn-card.spin-card  { background: linear-gradient(135deg, #4C1D95 0%, #7C3AED 60%, #8B5CF6 100%); box-shadow: 0 8px 28px -6px rgba(124,58,237,0.45); }
        .db-earn-card.tasks-card:hover { box-shadow: 0 16px 40px -6px rgba(37,99,235,0.6); }
        .db-earn-card.ptc-card:hover   { box-shadow: 0 16px 40px -6px rgba(5,150,105,0.6); }
        .db-earn-card.spin-card:hover  { box-shadow: 0 16px 40px -6px rgba(124,58,237,0.6); }
        .db-earn-card::before {
            content: ""; position: absolute; top: -40px; right: -40px;
            width: 130px; height: 130px; border-radius: 50%;
            background: rgba(255,255,255,0.1); pointer-events: none;
        }
        .db-earn-card::after {
            content: ""; position: absolute; bottom: -20px; left: 10px;
            width: 70px; height: 70px; border-radius: 50%;
            background: rgba(255,255,255,0.06); pointer-events: none;
        }
        .db-earn-ico-wrap {
            width: 52px; height: 52px; flex-shrink: 0; border-radius: 14px;
            display: grid; place-items: center;
            background: rgba(255,255,255,0.18); backdrop-filter: blur(6px);
            border: 1px solid rgba(255,255,255,0.22);
            position: relative; z-index: 1; transition: transform 0.25s ease;
        }
        .db-earn-card:hover .db-earn-ico-wrap { transform: scale(1.1) rotate(-4deg); }
        .db-earn-ico { font-size: 26px; line-height: 1; }
        .db-earn-info { flex: 1; position: relative; z-index: 1; min-width: 0; }
        .db-earn-info strong { display: block; font-size: 15px; font-weight: 800; letter-spacing: -0.2px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .db-earn-info small  { display: block; font-size: 12px; opacity: 0.75; margin-top: 3px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .db-earn-arrow {
            flex-shrink: 0; width: 32px; height: 32px; border-radius: 50%;
            background: rgba(255,255,255,0.15); border: 1px solid rgba(255,255,255,0.2);
            display: grid; place-items: center; position: relative; z-index: 1; transition: all 0.25s ease;
        }
        .db-earn-arrow svg { transition: transform 0.25s ease; }
        .db-earn-card:hover .db-earn-arrow { background: rgba(255,255,255,0.3); }
        .db-earn-card:hover .db-earn-arrow svg { transform: translateX(3px); }

        /* Notifications preview */
        .db-notif-preview {
            background: var(--card-bg); border-radius: var(--radius-lg);
            box-shadow: var(--shadow); border: 1px solid var(--border);
            overflow: hidden; margin-bottom: 28px;
        }
        .db-notif-item {
            display: flex; align-items: flex-start; gap: 12px;
            padding: 14px 20px; border-bottom: 1px solid var(--gray-100);
            transition: background 0.15s;
        }
        .db-notif-item:last-child { border-bottom: none; }
        .db-notif-item:hover { background: var(--gray-50); }
        .db-notif-dot {
            width: 8px; height: 8px; border-radius: 50%; margin-top: 5px; flex-shrink: 0;
        }
        .db-notif-dot.success { background: #22C55E; }
        .db-notif-dot.warning { background: #F59E0B; }
        .db-notif-dot.info    { background: #3B82F6; }
        .db-notif-dot.danger  { background: #EF4444; }
        .db-notif-text { flex: 1; font-size: 13px; font-weight: 600; color: var(--gray-700); line-height: 1.4; }
        .db-notif-time { font-size: 11px; color: var(--gray-400); font-weight: 600; white-space: nowrap; }

        /* Check-in banner strip */
        .db-checkin-strip {
            display: flex; align-items: center; gap: 16px;
            background: linear-gradient(135deg, #FFFBEB 0%, #FEF3C7 50%, #FDE68A 100%);
            border: 1.5px solid #FCD34D; border-radius: var(--radius-lg);
            padding: 16px 22px; margin-bottom: 24px;
            box-shadow: 0 4px 16px -4px rgba(245,158,11,0.25);
            position: relative; overflow: hidden;
        }
        .db-checkin-strip::before {
            content: ""; position: absolute; right: -20px; top: -20px;
            width: 100px; height: 100px; border-radius: 50%;
            background: rgba(245,158,11,0.1); pointer-events: none;
        }
        .db-checkin-strip-ico {
            width: 48px; height: 48px; flex-shrink: 0; border-radius: 13px;
            background: linear-gradient(135deg, #F59E0B, #D97706);
            display: grid; place-items: center; font-size: 22px;
            box-shadow: 0 4px 14px -4px rgba(245,158,11,0.55);
            position: relative; z-index: 1;
        }
        .db-checkin-strip-body { flex: 1; min-width: 0; position: relative; z-index: 1; }
        .db-checkin-strip-body strong {
            display: block; font-size: 14px; font-weight: 800; color: #78350F; margin-bottom: 2px;
        }
        .db-checkin-strip-body span {
            font-size: 12px; color: #92400E; font-weight: 600;
        }
        .db-checkin-strip-done {
            display: flex; align-items: center; gap: 6px;
            padding: 10px 18px; border-radius: 10px;
            background: rgba(5,150,105,0.12); border: 1.5px solid #6EE7B7;
            font-size: 13px; font-weight: 700; color: #065F46;
            flex-shrink: 0; white-space: nowrap; position: relative; z-index: 1;
        }
        .db-checkin-strip-btn {
            display: inline-flex; align-items: center; gap: 7px;
            padding: 11px 22px; border-radius: 10px; border: none; cursor: pointer;
            background: linear-gradient(135deg, #D97706, #F59E0B);
            color: #fff; font-size: 13px; font-weight: 800; white-space: nowrap;
            box-shadow: 0 4px 14px -4px rgba(217,119,6,0.5);
            transition: all 0.2s; flex-shrink: 0;
            position: relative; z-index: 1; text-decoration: none;
        }
        .db-checkin-strip-btn:hover {
            transform: translateY(-2px); color: #fff;
            box-shadow: 0 8px 20px -4px rgba(217,119,6,0.6);
        }
        @media (max-width: 600px) {
            .db-checkin-strip { flex-wrap: wrap; gap: 12px; padding: 14px 16px; }
            .db-checkin-strip-btn, .db-checkin-strip-done { width: 100%; justify-content: center; }
        }
            .db-stats-v2 { grid-template-columns: repeat(2, 1fr); }
            .db-earn-strip { grid-template-columns: 1fr; gap: 12px; }
            .db-earn-card { padding: 20px 18px; }
            .db-slide img { height: 380px; }
            .db-slide-title { font-size: 20px; }
            .db-slide-content { left: 22px; right: 22px; bottom: 22px; }
        }
        @media (max-width: 600px) {
            .db-earn-strip { gap: 10px; }
            .db-earn-card { padding: 16px 14px; gap: 12px; border-radius: 13px; }
            .db-earn-ico-wrap { width: 44px; height: 44px; border-radius: 11px; }
            .db-earn-ico { font-size: 20px; }
            .db-earn-info strong { font-size: 14px; }
            .db-earn-info small  { font-size: 11px; }
            .db-earn-arrow { width: 28px; height: 28px; }
        }
        @media (max-width: 600px) {
            .db-welcome { flex-direction: column; align-items: flex-start; padding: 24px 22px; }
            .db-welcome-name { font-size: 22px; }
            .db-welcome-right {
                width: 100%; display: flex; flex-wrap: nowrap; gap: 6px;
            }
            .db-welcome-btn {
                flex: 1; justify-content: center;
                padding: 9px 6px; font-size: 11px; gap: 4px; min-width: 0;
            }
            .db-welcome-btn svg { width: 13px; height: 13px; flex-shrink: 0; }
            .db-stats-v2 { grid-template-columns: 1fr 1fr; gap: 12px; }
            .db-stat-v2-value { font-size: 20px; }
            .db-slide img { height: 420px; }
            .db-slide-title { font-size: 17px; }
            .db-slider-prev, .db-slider-next { width: 36px; height: 36px; font-size: 14px; }
        }
    </style>
</head>
<body>
    <div class="layout">
        <?php require __DIR__ . '/includes/user-sidebar.php'; ?>

        <main class="main-content">
            <header class="topbar">
                <div class="topbar-title">
                    <button class="sidebar-toggle" aria-label="Toggle sidebar">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="16" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
                    </button>
                    <h1>Dashboard</h1>
                </div>
                <div class="topbar-actions">
                    <a href="notifications.php" class="notification-bell">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                        <?php if ($unreadCount > 0): ?>
                            <span class="badge"><?= e($unreadCount) ?></span>
                        <?php endif; ?>
                    </a>
                    <div class="user-menu">
                        <div class="avatar"><?= strtoupper(substr($user['full_name'], 0, 1)) ?></div>
                        <span class="user-name"><?= e($user['full_name']) ?></span>
                        <div class="dropdown">
                            <a href="profile.php">👤 Profile</a>
                            <a href="logout.php">⏻ Logout</a>
                        </div>
                    </div>
                </div>
            </header>

            <div class="content">
                <?php flash(); ?>

                <!-- ── Welcome Banner ── -->
                <div class="db-welcome">
                    <div class="db-welcome-left">
                        <div class="db-welcome-greeting">
                            <?php
                                $hour = (int) date('H');
                                echo $hour < 12 ? 'Good Morning' : ($hour < 17 ? 'Good Afternoon' : 'Good Evening');
                            ?>
                        </div>
                        <div class="db-welcome-name"><?= e(explode(' ', $user['full_name'])[0]) ?> 👋</div>
                        <div class="db-welcome-sub">Your dashboard is live. Keep earning and track your progress below.</div>
                        <?php if ($lastCheckin && $lastCheckin['streak'] > 0): ?>
                            <div class="db-welcome-streak">
                                <span class="streak-fire">🔥</span>
                                <span class="streak-text"><?= e($lastCheckin['streak']) ?>-day streak <span>— keep it going!</span></span>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="db-welcome-right">
                        <a href="daily-checkin.php" class="db-welcome-btn <?= $todayCheckedIn ? 'primary' : 'accent' ?>">
                            <?php if ($todayCheckedIn): ?>
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><polyline points="20 6 9 17 4 12"/></svg>
                                Checked In ✓
                            <?php else: ?>
                                📅 Check In
                            <?php endif; ?>
                        </a>
                        <a href="withdrawals.php" class="db-welcome-btn primary">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect x="2" y="6" width="20" height="14" rx="2"/><path d="M2 10h20"/></svg>
                            Withdraw
                        </a>
                        <a href="referrals.php" class="db-welcome-btn accent">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                            Invite & Earn
                        </a>
                    </div>
                </div>

                <!-- ── Stats ── -->
                <?php
                    $referralBal = (float)($user['referral_balance'] ?? 0);
                    $bonusBal    = (float)($user['bonus_balance'] ?? 0);
                    $totalBal    = $balance + $referralBal + $bonusBal;
                ?>
                <div class="db-stats-v2">
                    <div class="db-stat-v2">
                        <div class="db-stat-v2-top">
                            <div class="db-stat-v2-icon blue">💰</div>
                            <span class="db-stat-v2-trend up">Available</span>
                        </div>
                        <div>
                            <div class="db-stat-v2-value"><?= format_amount($totalBal) ?></div>
                            <div class="db-stat-v2-label">Wallet Balance</div>
                        </div>
                        <div class="db-stat-v2-bar"><div class="db-stat-v2-bar-fill" style="width:<?= $totalEarned > 0 ? min(100, round($totalBal / $totalEarned * 100)) : 5 ?>%"></div></div>
                    </div>
                    <div class="db-stat-v2">
                        <div class="db-stat-v2-top">
                            <div class="db-stat-v2-icon green">📈</div>
                            <span class="db-stat-v2-trend up">↑ Lifetime</span>
                        </div>
                        <div>
                            <div class="db-stat-v2-value"><?= format_amount($totalEarned) ?></div>
                            <div class="db-stat-v2-label">Total Earned</div>
                        </div>
                        <div class="db-stat-v2-bar"><div class="db-stat-v2-bar-fill green" style="width:80%"></div></div>
                    </div>
                    <div class="db-stat-v2">
                        <div class="db-stat-v2-top">
                            <div class="db-stat-v2-icon amber">⏳</div>
                            <span class="db-stat-v2-trend gray">In Review</span>
                        </div>
                        <div>
                            <div class="db-stat-v2-value"><?= format_amount($pendingBalance) ?></div>
                            <div class="db-stat-v2-label">Pending</div>
                        </div>
                        <div class="db-stat-v2-bar"><div class="db-stat-v2-bar-fill amber" style="width:<?= $totalEarned > 0 ? min(100, round($pendingBalance / $totalEarned * 100)) : 5 ?>%"></div></div>
                    </div>
                    <div class="db-stat-v2">
                        <div class="db-stat-v2-top">
                            <div class="db-stat-v2-icon purple">👥</div>
                            <span class="db-stat-v2-trend up">Active</span>
                        </div>
                        <div>
                            <div class="db-stat-v2-value"><?= e($referralCount) ?></div>
                            <div class="db-stat-v2-label">Referrals</div>
                        </div>
                        <div class="db-stat-v2-bar"><div class="db-stat-v2-bar-fill purple" style="width:<?= min(100, max(5, $referralCount * 10)) ?>%"></div></div>
                    </div>
                </div>

                <!-- ── Daily Check-in Strip ── -->
                <div class="db-checkin-strip">
                    <div class="db-checkin-strip-ico">📅</div>
                    <div class="db-checkin-strip-body">
                        <?php if ($todayCheckedIn): ?>
                            <strong>You've checked in today! 🎉</strong>
                            <span>🔥 <?= e($lastCheckin['streak']) ?>-day streak — come back tomorrow for more rewards.</span>
                        <?php else: ?>
                            <strong>Daily Check-in Available!</strong>
                            <span><?= $lastCheckin && $lastCheckin['streak'] > 0 ? '🔥 ' . e($lastCheckin['streak']) . '-day streak — don\'t break it!' : 'Start your streak today and earn daily rewards.' ?></span>
                        <?php endif; ?>
                    </div>
                    <?php if ($todayCheckedIn): ?>
                        <div class="db-checkin-strip-done">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><polyline points="20 6 9 17 4 12"/></svg>
                            Done for Today
                        </div>
                    <?php else: ?>
                        <a href="daily-checkin.php" class="db-checkin-strip-btn">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><polyline points="20 6 9 17 4 12"/></svg>
                            Check In Now
                        </a>
                    <?php endif; ?>
                </div>

                <!-- ── Earn More Strip ── -->
                <div class="db-earn-strip">
                    <a href="tasks.php" class="db-earn-card tasks-card">
                        <div class="db-earn-ico-wrap">
                            <span class="db-earn-ico">📋</span>
                        </div>
                        <div class="db-earn-info">
                            <strong>Complete Tasks</strong>
                            <small><?= e($availableTasks) ?> tasks available now</small>
                        </div>
                        <span class="db-earn-arrow">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
                        </span>
                    </a>
                    <a href="ptc.php" class="db-earn-card ptc-card">
                        <div class="db-earn-ico-wrap">
                            <span class="db-earn-ico">👁️</span>
                        </div>
                        <div class="db-earn-info">
                            <strong>View PTC Ads</strong>
                            <small>Earn per ad you watch</small>
                        </div>
                        <span class="db-earn-arrow">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
                        </span>
                    </a>
                    <a href="spin.php" class="db-earn-card spin-card">
                        <div class="db-earn-ico-wrap">
                            <span class="db-earn-ico">🎰</span>
                        </div>
                        <div class="db-earn-info">
                            <strong>Spin &amp; Win</strong>
                            <small>Try your luck today</small>
                        </div>
                        <span class="db-earn-arrow">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
                        </span>
                    </a>
                </div>

                <!-- ── Image Slider ── -->
                <div class="db-slider-wrap" id="dbSlider">
                    <div class="db-slider-track" id="sliderTrack">

                        <div class="db-slide active">
                            <img src="../assets/images/banner1.jpg" alt="Earn with IncomePilo">
                            <div class="db-slide-overlay"></div>
                            <div class="db-slide-content">
                                <div class="db-slide-badge blue">🚀 Featured</div>
                                <div class="db-slide-title">Start Earning Today</div>
                                <div class="db-slide-desc">Complete tasks, view ads and spin the wheel to grow your balance every single day.</div>
                                <a href="tasks.php" class="db-slide-cta">
                                    Browse Tasks
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
                                </a>
                            </div>
                        </div>

                        <div class="db-slide">
                            <img src="../assets/images/banner2.jpg" alt="Refer and Earn">
                            <div class="db-slide-overlay"></div>
                            <div class="db-slide-content">
                                <div class="db-slide-badge green">👥 Referrals</div>
                                <div class="db-slide-title">Invite Friends &amp; Earn More</div>
                                <div class="db-slide-desc">Share your referral link and earn a bonus for every friend who joins and completes tasks.</div>
                                <a href="referrals.php" class="db-slide-cta">
                                    Get Referral Link
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
                                </a>
                            </div>
                        </div>

                        <div class="db-slide">
                            <img src="../assets/images/banner3.jpg" alt="Withdraw your earnings">
                            <div class="db-slide-overlay"></div>
                            <div class="db-slide-content">
                                <div class="db-slide-badge amber">💸 Withdrawals</div>
                                <div class="db-slide-title">Withdraw Anytime</div>
                                <div class="db-slide-desc">Cash out to your bank account or crypto wallet. Fast processing within 24–48 hours.</div>
                                <a href="withdrawals.php" class="db-slide-cta">
                                    Withdraw Now
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
                                </a>
                            </div>
                        </div>

                    </div>

                    <button class="db-slider-prev" id="sliderPrev" aria-label="Previous slide">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M15 18l-6-6 6-6"/></svg>
                    </button>
                    <button class="db-slider-next" id="sliderNext" aria-label="Next slide">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M9 18l6-6-6-6"/></svg>
                    </button>

                    <div class="db-slider-dots" id="sliderDots">
                        <button class="db-slider-dot active" data-index="0" aria-label="Slide 1"></button>
                        <button class="db-slider-dot" data-index="1" aria-label="Slide 2"></button>
                        <button class="db-slider-dot" data-index="2" aria-label="Slide 3"></button>
                    </div>

                    <div class="db-slider-progress" id="sliderProgress"></div>
                </div>

                <!-- ── Main Grid ── -->
                <div class="db-grid-v2">
                    <!-- Transactions (full width) -->
                    <div class="db-card-v2">
                        <div class="db-card-header-v2">
                            <div class="hdr-left">
                                <div class="hdr-icon tx-hdr">📄</div>
                                <h3>Recent Transactions</h3>
                            </div>
                            <a href="transactions.php" class="view-all">View All →</a>
                        </div>
                        <?php if (empty($recentTransactions)): ?>
                            <div class="tx-empty-v2">
                                <div class="emp-ico">📭</div>
                                <p>No transactions yet.<br>Start earning to see them here!</p>
                            </div>
                        <?php else: ?>
                            <ul class="tx-list-v2">
                                <?php foreach ($recentTransactions as $tx):
                                    $isCredit  = $tx['amount'] > 0;
                                    $isPending = $tx['status'] === 'pending';
                                    $cls = $isPending ? 'pending' : ($isCredit ? 'credit' : 'debit');
                                    $icon = $isPending ? '⏳' : ($isCredit ? '↗' : '↘');
                                ?>
                                    <li class="tx-item-v2 is-<?= $cls ?>">
                                        <div class="tx-icon-v2 <?= $cls ?>"><?= $icon ?></div>
                                        <div class="tx-details-v2">
                                            <div class="tx-desc-v2"><?= e($tx['description']) ?></div>
                                            <div class="tx-meta-v2"><?= time_ago($tx['created_at']) ?></div>
                                        </div>
                                        <div class="tx-amount-v2 <?= $cls ?>">
                                            <?= $isCredit ? '+' : '' ?><?= format_amount($tx['amount']) ?>
                                        </div>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>

                </div><!-- end db-grid-v2 -->

                <?php if (!empty($unreadNotifications)): ?>
                <!-- ── Notifications Preview ── -->
                <div class="db-card-v2 db-notif-preview">
                    <div class="db-card-header-v2">
                        <div class="hdr-left">
                            <div class="hdr-icon" style="background:linear-gradient(135deg,#FEE2E2,#FECACA)">🔔</div>
                            <h3>Recent Notifications</h3>
                        </div>
                        <a href="notifications.php" class="view-all">See All →</a>
                    </div>
                    <?php foreach (array_slice($unreadNotifications, 0, 3) as $notif): ?>
                        <div class="db-notif-item">
                            <span class="db-notif-dot <?= e($notif['type'] ?? 'info') ?>"></span>
                            <span class="db-notif-text"><?= e($notif['message']) ?></span>
                            <span class="db-notif-time"><?= time_ago($notif['created_at']) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

            </div>
        </main>
    </div>

    <script src="../assets/js/app.js?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'] . '/IncomePilo/assets/js/app.js') ?>"></script>
    <script>
        (function () {
            const track    = document.getElementById('sliderTrack');
            const slides   = track.querySelectorAll('.db-slide');
            const dots     = document.querySelectorAll('.db-slider-dot');
            const progress = document.getElementById('sliderProgress');
            const DURATION = 5000; // ms per slide
            let current = 0, timer, elapsed = 0, raf, startTs;

            function goTo(idx) {
                slides[current].classList.remove('active');
                dots[current].classList.remove('active');
                current = (idx + slides.length) % slides.length;
                track.style.transform = `translateX(-${current * 100}%)`;
                slides[current].classList.add('active');
                dots[current].classList.add('active');
                resetTimer();
            }

            function resetTimer() {
                clearInterval(timer);
                cancelAnimationFrame(raf);
                elapsed = 0;
                startTs = null;
                animateProgress();
            }

            function animateProgress(ts) {
                if (!startTs) startTs = ts;
                elapsed = ts - startTs;
                const pct = Math.min((elapsed / DURATION) * 100, 100);
                progress.style.width = pct + '%';
                if (elapsed < DURATION) {
                    raf = requestAnimationFrame(animateProgress);
                } else {
                    goTo(current + 1);
                }
            }
            raf = requestAnimationFrame(animateProgress);

            document.getElementById('sliderPrev').addEventListener('click', () => goTo(current - 1));
            document.getElementById('sliderNext').addEventListener('click', () => goTo(current + 1));
            dots.forEach(dot => dot.addEventListener('click', () => goTo(+dot.dataset.index)));

            // Pause on hover
            const wrap = document.getElementById('dbSlider');
            wrap.addEventListener('mouseenter', () => { cancelAnimationFrame(raf); });
            wrap.addEventListener('mouseleave', () => {
                startTs = performance.now() - elapsed;
                raf = requestAnimationFrame(animateProgress);
            });

            // Swipe support
            let touchX = 0;
            wrap.addEventListener('touchstart', e => { touchX = e.touches[0].clientX; }, { passive: true });
            wrap.addEventListener('touchend',   e => {
                const diff = touchX - e.changedTouches[0].clientX;
                if (Math.abs(diff) > 40) goTo(diff > 0 ? current + 1 : current - 1);
            });
        })();
    </script>
</body>
</html>
