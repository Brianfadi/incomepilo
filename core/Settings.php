<?php
class Settings {
    private static $cache = [];

    public static function get($key, $default = null) {
        if (isset(self::$cache[$key])) return self::$cache[$key];
        $db = Database::getInstance();
        $row = $db->fetch("SELECT setting_value FROM settings WHERE setting_key = ?", [$key]);
        self::$cache[$key] = $row ? $row['setting_value'] : $default;
        return self::$cache[$key];
    }

    public static function set($key, $value) {
        $db = Database::getInstance();
        $existing = $db->fetch("SELECT id FROM settings WHERE setting_key = ?", [$key]);
        if ($existing) {
            $db->update('settings', ['setting_value' => $value], 'setting_key = ?', [$key]);
        } else {
            $db->insert('settings', ['setting_key' => $key, 'setting_value' => $value]);
        }
        self::$cache[$key] = $value;
    }

    public static function getGroup($group) {
        $db = Database::getInstance();
        $rows = $db->fetchAll("SELECT setting_key, setting_value FROM settings WHERE setting_group = ?", [$group]);
        $settings = [];
        foreach ($rows as $row) {
            $settings[$row['setting_key']] = $row['setting_value'];
            self::$cache[$row['setting_key']] = $row['setting_value'];
        }
        return $settings;
    }

    public static function getAll() {
        $db = Database::getInstance();
        $rows = $db->fetchAll("SELECT setting_key, setting_value FROM settings");
        $settings = [];
        foreach ($rows as $row) {
            $settings[$row['setting_key']] = $row['setting_value'];
            self::$cache[$row['setting_key']] = $row['setting_value'];
        }
        return $settings;
    }

    public static function updateMultiple($data) {
        $db = Database::getInstance();
        foreach ($data as $key => $value) {
            self::set($key, $value);
        }
    }
}
