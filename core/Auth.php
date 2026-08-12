<?php
class Auth {
    private static $db;

    public static function init() {
        self::$db = Database::getInstance();
    }

    public static function register($data) {
        self::init();
        $db = self::$db;

        $existing = $db->fetch("SELECT id FROM users WHERE email = ? OR username = ?", [$data['email'], $data['username']]);
        if ($existing) {
            return ['success' => false, 'message' => 'Email or username already taken.'];
        }

        $referralCode = strtoupper(substr(md5(uniqid(mt_rand(), true)), 0, 8));
        while ($db->fetch("SELECT id FROM users WHERE referral_code = ?", [$referralCode])) {
            $referralCode = strtoupper(substr(md5(uniqid(mt_rand(), true)), 0, 8));
        }

        $userId = $db->insert('users', [
            'full_name' => $data['full_name'],
            'username' => $data['username'],
            'email' => $data['email'],
            'password' => password_hash($data['password'], PASSWORD_BCRYPT),
            'referral_code' => $referralCode,
            'referred_by' => $data['referred_by'] ?? null,
            'verification_token' => generate_token(32),
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null,
        ]);

        if ($userId && !empty($data['referred_by'])) {
            $db->query("UPDATE users SET total_referrals = total_referrals + 1 WHERE id = ?", [$data['referred_by']]);
        }

        return ['success' => true, 'user_id' => $userId, 'verification_token' => $db->fetch("SELECT verification_token FROM users WHERE id = ?", [$userId])['verification_token']];
    }

    public static function login($identifier, $password) {
        self::init();
        $db = self::$db;

        $user = $db->fetch("SELECT * FROM users WHERE (email = ? OR username = ?) AND status = 'active'", [$identifier, $identifier]);
        if (!$user || !password_verify($password, $user['password'])) {
            return ['success' => false, 'message' => 'Invalid credentials.'];
        }

        $settings = $db->fetch("SELECT setting_value FROM settings WHERE setting_key = 'require_email_verification'");
        if ($settings && $settings['setting_value'] == '1' && !$user['email_verified']) {
            return ['success' => false, 'message' => 'Please verify your email first.', 'needs_verification' => true];
        }

        $db->update('users', [
            'last_login' => date('Y-m-d H:i:s'),
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
        ], 'id = ?', [$user['id']]);

        Session::regenerate();
        Session::set('user_id', $user['id']);
        Session::set('user_role', $user['role']);

        Logger::log($user['id'], 'login', 'User logged in');

        return ['success' => true, 'user' => $user];
    }

    public static function logout() {
        Logger::log(self::id(), 'logout', 'User logged out');
        Session::destroy();
        session_start();
    }

    public static function check() {
        return Session::has('user_id');
    }

    public static function id() {
        return Session::get('user_id');
    }

    public static function role() {
        return Session::get('user_role', 'user');
    }

    public static function isAdmin() {
        return self::role() === 'admin';
    }

    public static function user() {
        if (!self::check()) return null;
        $db = Database::getInstance();
        return $db->fetch("SELECT * FROM users WHERE id = ?", [self::id()]);
    }

    public static function requireLogin() {
        if (!self::check()) {
            flash('error', 'Please login to continue.');
            redirect(site_url('/pages/login.php'));
        }
    }

    public static function requireAdmin() {
        self::requireLogin();
        if (!self::isAdmin()) {
            flash('error', 'Access denied.');
            redirect(site_url('/pages/dashboard.php'));
        }
    }

    public static function verifyEmail($token) {
        self::init();
        $user = self::$db->fetch("SELECT id, referred_by FROM users WHERE verification_token = ?", [$token]);
        if (!$user) return false;
        self::$db->update('users', ['email_verified' => 1, 'verification_token' => null], 'id = ?', [$user['id']]);

        $settings = self::$db->fetch("SELECT setting_value FROM settings WHERE setting_key = 'welcome_bonus'");
        if ($settings && $settings['setting_value'] > 0) {
            $bonus = (float) $settings['setting_value'];
            self::$db->query(
                "UPDATE users SET bonus_balance = bonus_balance + ?, total_earned = total_earned + ? WHERE id = ?",
                [$bonus, $bonus, $user['id']]
            );

            self::$db->insert('transactions', [
                'user_id' => $user['id'],
                'type' => 'bonus',
                'amount' => $bonus,
                'wallet' => 'bonus',
                'description' => 'Welcome bonus',
            ]);
        }

        if (!empty($user['referred_by'])) {
            Referral::processReferral($user['id'], $user['referred_by']);
        }

        return true;
    }

    public static function sendVerificationEmail($email, $token) {
        $verifyUrl = site_url("/pages/verify.php?token=" . $token);
        $subject = "Verify your " . SITE_NAME . " account";
        $body = "Welcome to " . SITE_NAME . "!\n\nPlease verify your email by clicking the link below:\n\n{$verifyUrl}\n\nIf you did not create this account, please ignore this email.";
        $headers = "From: " . SITE_NAME . " <noreply@" . parse_url(SITE_URL, PHP_URL_HOST) . ">";
        return mail($email, $subject, $body, $headers);
    }
}
