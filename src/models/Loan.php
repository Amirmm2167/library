<?php
class Loan {
    public static function create(array $data): int|false {
        $db = DB::conn();
        $db->beginTransaction();
        try {
            // بررسی موجودی کتاب
            $book = Book::find($data['book_id']);
            if (!$book || $book['available_copies'] < 1) throw new Exception('کتاب موجود نیست');

            // بررسی کیف پول
            $amount = (int)$data['amount_paid'];
            if ($amount > 0) {
                $balance = Wallet::balance($data['user_id']);
                if ($balance < $amount) throw new Exception('موجودی کیف پول کافی نیست');
            }

            // محاسبه تاریخ موعد
            $dueDate = null;
            if ($data['loan_type'] === 'period' && !empty($data['period_days'])) {
                $dueDate = date('Y-m-d', strtotime('+' . $data['period_days'] . ' days'));
            } elseif ($data['loan_type'] === 'daily' && !empty($data['due_date'])) {
                $dueDate = $data['due_date'];
            }

            // ثبت امانت
            $loanId = DB::insert(
                'INSERT INTO loans (book_id, user_id, admin_id, loan_type, daily_rate, period_price, period_days, buy_price, amount_paid, due_date, status, notes)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    $data['book_id'], $data['user_id'], $data['admin_id'],
                    $data['loan_type'],
                    $data['daily_rate'] ?? null,
                    $data['period_price'] ?? null,
                    $data['period_days'] ?? null,
                    $data['buy_price'] ?? null,
                    $amount, $dueDate,
                    $data['loan_type'] === 'permanent' ? 'purchased' : 'active',
                    $data['notes'] ?? null
                ]
            );

            // کسر از کیف پول
            if ($amount > 0) {
                Wallet::deduct(
                    $data['user_id'], $amount,
                    'loan_charge',
                    'امانت کتاب: ' . $book['title'],
                    $loanId
                );
            }

            // کاهش موجودی کتاب
            Book::decrementAvailable($data['book_id']);

            $db->commit();
            return $loanId;
        } catch (Exception $e) {
            $db->rollBack();
            return false;
        }
    }

    public static function returnBook(int $loanId, bool $returnToLib = false): bool {
        $loan = self::find($loanId);
        if (!$loan || $loan['returned_at']) return false;

        $fine = 0;
        if ($loan['due_date'] && $loan['loan_type'] !== 'permanent') {
            $daysLate = -days_until($loan['due_date']);
            if ($daysLate > 0 && !$loan['fine_waived']) {
                $rate = $loan['loan_type'] === 'daily'
                    ? (int)$loan['daily_rate']
                    : (int)(($loan['period_price'] / $loan['period_days']));
                $fine = (int)($daysLate * $rate * FINE_RATE_MULTIPLIER);
            }
        }

        DB::query(
            'UPDATE loans SET returned_at = NOW(), returned_to_lib = ?, fine_amount = ?, status = "returned" WHERE id = ?',
            [$returnToLib ? 1 : 0, $fine, $loanId]
        );

        if ($fine > 0) {
            Wallet::deduct($loan['user_id'], $fine, 'fine', 'جریمه دیرکرد کتاب', $loanId);
        }

        // اگر برگشت داد (خرید دائم) یا امانت بود
        if ($loan['loan_type'] !== 'permanent' || $returnToLib) {
            Book::incrementAvailable($loan['book_id']);
        }

        // بررسی رزرو
        Reservation::notifyNext($loan['book_id']);

        return true;
    }

    public static function find(int $id): ?array {
        return DB::fetch(
            'SELECT l.*, b.title AS book_title, b.cover_image, u.name AS user_name, u.email AS user_email
             FROM loans l
             JOIN books b ON l.book_id = b.id
             JOIN users u ON l.user_id = u.id
             WHERE l.id = ?',
            [$id]
        );
    }

    public static function forUser(int $userId, int $limit = 20, int $offset = 0): array {
        return DB::fetchAll(
            'SELECT l.*, b.title AS book_title, b.cover_image, b.author
             FROM loans l JOIN books b ON l.book_id = b.id
             WHERE l.user_id = ? ORDER BY l.created_at DESC LIMIT ? OFFSET ?',
            [$userId, $limit, $offset]
        );
    }

    public static function all(array $filters = [], int $limit = 20, int $offset = 0): array {
        $where = ['1=1'];
        $params = [];
        if (!empty($filters['status'])) { $where[] = 'l.status = ?'; $params[] = $filters['status']; }
        if (!empty($filters['user_id'])) { $where[] = 'l.user_id = ?'; $params[] = $filters['user_id']; }
        if (!empty($filters['book_id'])) { $where[] = 'l.book_id = ?'; $params[] = $filters['book_id']; }
        $whereStr = implode(' AND ', $where);
        $params[] = $limit; $params[] = $offset;
        return DB::fetchAll(
            "SELECT l.*, b.title AS book_title, u.name AS user_name, u.email AS user_email
             FROM loans l JOIN books b ON l.book_id = b.id JOIN users u ON l.user_id = u.id
             WHERE $whereStr ORDER BY l.created_at DESC LIMIT ? OFFSET ?",
            $params
        );
    }

    public static function countAll(array $filters = []): int {
        $where = ['1=1'];
        $params = [];
        if (!empty($filters['status'])) { $where[] = 'l.status = ?'; $params[] = $filters['status']; }
        $whereStr = implode(' AND ', $where);
        return DB::count("SELECT COUNT(*) FROM loans l WHERE $whereStr", $params);
    }

    public static function activeForBook(int $bookId): array {
        return DB::fetchAll(
            'SELECT l.*, u.name AS user_name FROM loans l JOIN users u ON l.user_id = u.id
             WHERE l.book_id = ? AND l.status IN ("active","overdue","purchased") AND l.returned_at IS NULL',
            [$bookId]
        );
    }

    public static function markOverdue(): int {
        return DB::query(
            'UPDATE loans SET status = "overdue" WHERE status = "active" AND due_date < CURDATE() AND returned_at IS NULL'
        )->rowCount();
    }

    public static function adminStats(): array {
        return [
            'total_loans'     => DB::count('SELECT COUNT(*) FROM loans'),
            'active_loans'    => DB::count('SELECT COUNT(*) FROM loans WHERE status IN ("active","overdue")'),
            'overdue_loans'   => DB::count('SELECT COUNT(*) FROM loans WHERE status = "overdue"'),
            'total_revenue'   => DB::count('SELECT COALESCE(SUM(amount_paid),0) FROM loans'),
            'total_books'     => DB::count('SELECT COUNT(*) FROM books WHERE status = "active"'),
            'total_users'     => DB::count('SELECT COUNT(*) FROM users WHERE role = "member"'),
        ];
    }
}
