<?php
require_once '../core/bootstrap.php';
Session::start();

header('Content-Type: application/json');

if (!Auth::check()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$userId = Auth::id();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if (!CSRF::verify($_POST['_csrf_token'] ?? '')) {
        echo json_encode(['success' => false, 'error' => 'Invalid token']);
        exit;
    }
    if ($action === 'read') {
        Notification::markRead((int) ($_POST['id'] ?? 0), $userId);
        echo json_encode(['success' => true]);
    } elseif ($action === 'read_all') {
        Notification::markAllRead($userId);
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false]);
    }
} else {
    $count = Notification::unreadCount($userId);
    $items = Notification::getUnread($userId);
    echo json_encode(['count' => $count, 'items' => $items]);
}
