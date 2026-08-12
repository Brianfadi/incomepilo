<?php
class Logger {
    public static function log($userId, $action, $details = null) {
        $db = Database::getInstance();
        $db->insert('audit_logs', [
            'user_id' => $userId,
            'action' => $action,
            'details' => $details,
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
        ]);
    }
}
