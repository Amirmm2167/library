<?php
class Reservation {
    public static function create(int $userId, int $bookId): bool {
        // بررسی رزرو تکراری
        $existing = DB::fetch(
            'SELECT id FROM reservations WHERE user_id = ? AND book_id = ? AND status = "pending"',
            [$userId, $bookId]
        );
        if ($existing) return false;

        DB::insert(
            'INSERT INTO reservations (user_id, book_id, status) VALUES (?, ?, "pending")',
            [$userId, $bookId]
        );
        return true;
    }

    public static function cancel(int $id, int $userId): bool {
        DB::query(
            'UPDATE reservations SET status = "cancelled" WHERE id = ? AND user_id = ?',
            [$id, $userId]
        );
        return true;
    }

    public static function notifyNext(int $bookId): void {
        $book = Book::find($bookId);
        if (!$book || $book['available_copies'] < 1) return;

        $next = DB::fetch(
            'SELECT * FROM reservations WHERE book_id = ? AND status = "pending" ORDER BY created_at ASC LIMIT 1',
            [$bookId]
        );
        if (!$next) return;

        $expires = date('Y-m-d H:i:s', strtotime('+' . RESERVATION_EXPIRE_HOURS . ' hours'));
        DB::query(
            'UPDATE reservations SET status = "notified", notified_at = NOW(), expires_at = ? WHERE id = ?',
            [$expires, $next['id']]
        );
        // در اینجا می‌توان SMS یا ایمیل ارسال کرد
    }

    public static function expireOld(): void {
        DB::query(
            'UPDATE reservations SET status = "expired" WHERE status = "notified" AND expires_at < NOW()'
        );
    }

    public static function forUser(int $userId): array {
        return DB::fetchAll(
            'SELECT r.*, b.title AS book_title, b.cover_image, b.author
             FROM reservations r JOIN books b ON r.book_id = b.id
             WHERE r.user_id = ? AND r.status NOT IN ("cancelled","expired","fulfilled")
             ORDER BY r.created_at DESC',
            [$userId]
        );
    }

    public static function forBook(int $bookId): array {
        return DB::fetchAll(
            'SELECT r.*, u.name AS user_name FROM reservations r JOIN users u ON r.user_id = u.id
             WHERE r.book_id = ? AND r.status = "pending" ORDER BY r.created_at ASC',
            [$bookId]
        );
    }

    public static function countForBook(int $bookId): int {
        return DB::count(
            'SELECT COUNT(*) FROM reservations WHERE book_id = ? AND status = "pending"',
            [$bookId]
        );
    }

    public static function allPending(int $limit = 20, int $offset = 0): array {
        return DB::fetchAll(
            'SELECT r.*, b.title AS book_title, u.name AS user_name, u.email AS user_email
             FROM reservations r JOIN books b ON r.book_id = b.id JOIN users u ON r.user_id = u.id
             WHERE r.status = "pending"
             ORDER BY r.created_at ASC LIMIT ? OFFSET ?',
            [$limit, $offset]
        );
    }
}
