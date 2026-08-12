<?php
class Referral {
    private static $db;

    public static function init() {
        self::$db = Database::getInstance();
    }

    public static function processReferral($newUserId, $referrerId) {
        self::init();
        if (!$referrerId || $newUserId == $referrerId) return false;

        $bonusAmount = (float) Settings::get('referral_bonus', 200);
        $commissionPercent = (float) Settings::get('referral_commission_percent', 10);

        self::$db->update('users', [
            'total_referrals' => 'total_referrals + 1',
            'active_referrals' => 'active_referrals + 1',
        ], 'id = ?', [$referrerId]);

        if ($bonusAmount > 0) {
            Wallet::credit($referrerId, $bonusAmount, 'referral_earning', "Referral bonus for inviting user #{$newUserId}", 'referral');
            self::$db->update('users', [
                'referral_earned' => "referral_earned + {$bonusAmount}",
            ], 'id = ?', [$referrerId]);
        }

        Notification::create($referrerId, 'New Referral!', "You earned " . format_amount($bonusAmount) . " for referring a new member.", 'success', '/pages/referrals.php');
        return true;
    }

    public static function getReferralLink($username) {
        return site_url("/pages/register.php?ref=" . urlencode($username));
    }

    public static function getReferrals($userId, $limit = 50) {
        self::init();
        return self::$db->fetchAll(
            "SELECT id, username, email, created_at, status FROM users WHERE referred_by = ? ORDER BY created_at DESC LIMIT ?",
            [$userId, $limit]
        );
    }

    public static function getReferralStats($userId) {
        self::init();
        $user = self::$db->fetch(
            "SELECT total_referrals, active_referrals, referral_earned FROM users WHERE id = ?",
            [$userId]
        );
        return $user ?: ['total_referrals' => 0, 'active_referrals' => 0, 'referral_earned' => 0];
    }

    public static function findByCode($code) {
        self::init();
        return self::$db->fetch("SELECT id, username FROM users WHERE referral_code = ? OR username = ?", [$code, $code]);
    }

    public static function getTopReferrers($limit = 10) {
        self::init();
        return self::$db->fetchAll(
            "SELECT u.username, u.total_referrals, u.referral_earned FROM users u WHERE u.total_referrals > 0 AND u.status = 'active' ORDER BY u.total_referrals DESC LIMIT ?",
            [$limit]
        );
    }
}
