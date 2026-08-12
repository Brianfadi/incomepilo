<?php
class Notification {
    public static function create($userId, $title, $message, $type = 'info', $link = null) {
        $db = Database::getInstance();
        return $db->insert('notifications', [
            'user_id' => $userId,
            'title' => $title,
            'message' => $message,
            'type' => $type,
            'link' => $link,
        ]);
    }

    public static function getUnread($userId) {
        $db = Database::getInstance();
        return $db->fetchAll("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 20", [$userId]);
    }

    public static function unreadCount($userId) {
        $db = Database::getInstance();
        return (int) $db->count('notifications', 'user_id = ? AND is_read = 0', [$userId]);
    }

    public static function markRead($id, $userId) {
        $db = Database::getInstance();
        $db->update('notifications', ['is_read' => 1], 'id = ? AND user_id = ?', [$id, $userId]);
    }

    public static function markAllRead($userId) {
        $db = Database::getInstance();
        $db->update('notifications', ['is_read' => 1], 'user_id = ?', [$userId]);
    }

    public static function notifyAll($title, $message, $type = 'announcement') {
        $db = Database::getInstance();
        $users = $db->fetchAll("SELECT id FROM users WHERE status = 'active'");
        foreach ($users as $user) {
            self::create($user['id'], $title, $message, $type);
        }
    }

    public static function sendEmail($email, $subject, $body) {
        $host = parse_url(SITE_URL, PHP_URL_HOST);
        $headers = "From: " . SITE_NAME . " <noreply@{$host}>\r\n";
        $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
        return mail($email, $subject, $body, $headers);
    }
}
