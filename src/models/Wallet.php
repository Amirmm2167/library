<?php
class Wallet {
    public static function balance(int $userId): int {
        return (int) DB::fetch('SELECT wallet_balance FROM users WHERE id = ?', [$userId])['wallet_balance'];
    }

    public static function deposit(int $userId, int $amount, string $type, string $desc = '', ?string $ref = null): bool {
        DB::conn()->beginTransaction();
        try {
            DB::query('UPDATE users SET wallet_balance = wallet_balance + ? WHERE id = ?', [$amount, $userId]);
            $balance = self::balance($userId);
            DB::insert('INSERT INTO wallet_transactions (user_id, amount, type, reference, description, balance_after) VALUES (?,?,?,?,?,?)',
                [$userId, $amount, $type, $ref, $desc, $balance]);
            DB::conn()->commit();
            return true;
        } catch (Exception $e) {
            DB::conn()->rollBack();
            return false;
        }
    }

    public static function deduct(int $userId, int $amount, string $type, string $desc = '', ?int $loanId = null): bool {
        DB::conn()->beginTransaction();
        try {
            $balance = self::balance($userId);
            if ($balance < $amount) throw new Exception('موجودی کافی نیست');
            DB::query('UPDATE users SET wallet_balance = wallet_balance - ? WHERE id = ?', [$amount, $userId]);
            $newBalance = $balance - $amount;
            DB::insert('INSERT INTO wallet_transactions (user_id, amount, type, loan_id, description, balance_after) VALUES (?,?,?,?,?,?)',
                [$userId, -$amount, $type, $loanId, $desc, $newBalance]);
            DB::conn()->commit();
            return true;
        } catch (Exception $e) {
            DB::conn()->rollBack();
            return false;
        }
    }

    public static function transactions(int $userId, int $limit = 20, int $offset = 0): array {
        return DB::fetchAll(
            'SELECT * FROM wallet_transactions WHERE user_id = ? ORDER BY created_at DESC LIMIT ? OFFSET ?',
            [$userId, $limit, $offset]
        );
    }

    public static function transactionCount(int $userId): int {
        return DB::count('SELECT COUNT(*) FROM wallet_transactions WHERE user_id = ?', [$userId]);
    }
}
