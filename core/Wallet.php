<?php
class Wallet {
    private static $db;

    public static function init() {
        self::$db = Database::getInstance();
    }

    public static function getBalance($userId, $wallet = 'main') {
        self::init();
        $user = self::$db->fetch("SELECT balance, pending_balance, referral_balance, bonus_balance FROM users WHERE id = ?", [$userId]);
        if (!$user) return 0;
        // The main wallet column is named 'balance', others follow the pattern {wallet}_balance
        $column = $wallet === 'main' ? 'balance' : $wallet . '_balance';
        return (float) ($user[$column] ?? 0);
    }

    public static function getTotalBalance($userId) {
        $user = self::$db->fetch("SELECT balance, referral_balance, bonus_balance FROM users WHERE id = ?", [$userId]);
        if (!$user) return 0;
        return (float) $user['balance'] + (float) $user['referral_balance'] + (float) $user['bonus_balance'];
    }

    public static function credit($userId, $amount, $type, $description, $wallet = 'main', $reference = null) {
        self::init();
        $amount = (float) $amount;
        if ($amount <= 0) return false;

        $column = $wallet === 'main' ? 'balance' : $wallet . '_balance';
        $before = self::getBalance($userId, $wallet);
        $after = $before + $amount;

        self::$db->beginTransaction();
        try {
            self::$db->query(
                "UPDATE users SET {$column} = {$column} + ?, total_earned = total_earned + ? WHERE id = ?",
                [$amount, $amount, $userId]
            );

            self::$db->insert('transactions', [
                'user_id' => $userId,
                'type' => $type,
                'amount' => $amount,
                'balance_before' => $before,
                'balance_after' => $after,
                'wallet' => $wallet,
                'description' => $description,
                'reference' => $reference,
                'status' => 'completed',
            ]);

            self::$db->commit();
            return true;
        } catch (Exception $e) {
            self::$db->rollBack();
            return false;
        }
    }

    public static function debit($userId, $amount, $type, $description, $wallet = 'main', $reference = null) {
        self::init();
        $amount = (float) $amount;
        $balance = self::getBalance($userId, $wallet);
        if ($balance < $amount) return false;

        $column = $wallet === 'main' ? 'balance' : $wallet . '_balance';
        $before = $balance;
        $after = $before - $amount;

        self::$db->beginTransaction();
        try {
            if ($type === 'withdrawal') {
                self::$db->query(
                    "UPDATE users SET {$column} = {$column} - ?, total_withdrawn = total_withdrawn + ? WHERE id = ?",
                    [$amount, $amount, $userId]
                );
            } else {
                self::$db->query(
                    "UPDATE users SET {$column} = {$column} - ? WHERE id = ?",
                    [$amount, $userId]
                );
            }

            self::$db->insert('transactions', [
                'user_id' => $userId,
                'type' => $type,
                'amount' => -$amount,
                'balance_before' => $before,
                'balance_after' => $after,
                'wallet' => $wallet,
                'description' => $description,
                'reference' => $reference,
                'status' => 'completed',
            ]);

            self::$db->commit();
            return true;
        } catch (Exception $e) {
            self::$db->rollBack();
            return false;
        }
    }

    public static function transfer($userId, $amount, $fromWallet, $toWallet, $description) {
        self::init();
        if (!self::debit($userId, $amount, 'adjustment', $description, $fromWallet)) return false;
        return self::credit($userId, $amount, 'adjustment', $description, $toWallet);
    }

    public static function getAvailableBalance($userId) {
        return self::getBalance($userId, 'main') + self::getBalance($userId, 'referral') + self::getBalance($userId, 'bonus');
    }

    public static function withdraw($userId, $amount, $type, $description, $reference = null) {
        self::init();
        $amount = (float) $amount;
        $available = self::getAvailableBalance($userId);
        if ($available < $amount) return false;

        $wallets = ['main', 'referral', 'bonus'];
        $remaining = $amount;
        $before = $available;

        self::$db->beginTransaction();
        try {
            foreach ($wallets as $wallet) {
                if ($remaining <= 0) break;
                $balance = self::getBalance($userId, $wallet);
                if ($balance <= 0) continue;
                $fromThis = min($balance, $remaining);
                $column = $wallet === 'main' ? 'balance' : $wallet . '_balance';
                self::$db->query(
                    "UPDATE users SET {$column} = {$column} - ?, total_withdrawn = total_withdrawn + ? WHERE id = ?",
                    [$fromThis, $fromThis, $userId]
                );
                $after = $before - $fromThis;
                self::$db->insert('transactions', [
                    'user_id' => $userId,
                    'type' => $type,
                    'amount' => -$fromThis,
                    'balance_before' => $before,
                    'balance_after' => $after,
                    'wallet' => $wallet,
                    'description' => $description,
                    'reference' => $reference,
                    'status' => 'completed',
                ]);
                $remaining -= $fromThis;
                $before = $after;
            }
            self::$db->commit();
            return true;
        } catch (Exception $e) {
            self::$db->rollBack();
            return false;
        }
    }

    public static function getTransactions($userId, $limit = 50, $offset = 0, $type = null) {
        self::init();
        $sql = "SELECT * FROM transactions WHERE user_id = ?";
        $params = [$userId];
        if ($type) {
            $sql .= " AND type = ?";
            $params[] = $type;
        }
        $sql .= " ORDER BY created_at DESC LIMIT {$limit} OFFSET {$offset}";
        return self::$db->fetchAll($sql, $params);
    }

    public static function totalCredits($userId, $type = null) {
        self::init();
        $sql = "SELECT COALESCE(SUM(amount), 0) as total FROM transactions WHERE user_id = ? AND amount > 0";
        $params = [$userId];
        if ($type) {
            $sql .= " AND type = ?";
            $params[] = $type;
        }
        return (float) self::$db->fetch($sql, $params)['total'];
    }

    public static function calculateWithdrawalFee($amount) {
        $percentFee = (float) Settings::get('withdrawal_fee_percent', 5);
        $fixedFee = (float) Settings::get('withdrawal_fee_fixed', 100);
        $percentAmount = $amount * ($percentFee / 100);
        return max($percentAmount, $fixedFee);
    }
}
