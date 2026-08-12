<?php
class CSRF {
    private static function key() {
        return defined('CSRF_TOKEN_NAME') ? CSRF_TOKEN_NAME : '_csrf_token';
    }

    public static function generate() {
        $token = bin2hex(random_bytes(32));
        Session::set(self::key(), $token);
        return $token;
    }

    public static function field() {
        $token = self::generate();
        return '<input type="hidden" name="' . self::key() . '" value="' . e($token) . '">';
    }

    public static function token() {
        if (Session::has(self::key())) {
            return Session::get(self::key());
        }
        return self::generate();
    }

    public static function verify($token) {
        $stored = Session::get(self::key());
        if (!$stored || !$token) return false;
        return hash_equals($stored, $token);
    }

    public static function check() {
        if (!is_post()) return true;
        $key = self::key();
        $token = $_POST[$key] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        return self::verify($token);
    }
}
