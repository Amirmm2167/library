<?php
class Book {
    public static function all(array $filters = [], int $limit = 20, int $offset = 0): array {
        $where = ['b.status = "active"'];
        $params = [];
        if (!empty($filters['q'])) {
            $where[] = '(b.title LIKE ? OR b.author LIKE ? OR b.isbn LIKE ?)';
            $q = '%' . $filters['q'] . '%';
            array_push($params, $q, $q, $q);
        }
        if (!empty($filters['category'])) {
            $where[] = 'b.category_id = ?';
            $params[] = $filters['category'];
        }
        if (isset($filters['available']) && $filters['available']) {
            $where[] = 'b.available_copies > 0';
        }
        $whereStr = implode(' AND ', $where);
        $sql = "SELECT b.*, c.name AS category_name
                FROM books b
                LEFT JOIN categories c ON b.category_id = c.id
                WHERE $whereStr
                ORDER BY b.created_at DESC
                LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;
        return DB::fetchAll($sql, $params);
    }

    public static function count(array $filters = []): int {
        $where = ['b.status = "active"'];
        $params = [];
        if (!empty($filters['q'])) {
            $where[] = '(b.title LIKE ? OR b.author LIKE ? OR b.isbn LIKE ?)';
            $q = '%' . $filters['q'] . '%';
            array_push($params, $q, $q, $q);
        }
        if (!empty($filters['category'])) {
            $where[] = 'b.category_id = ?';
            $params[] = $filters['category'];
        }
        if (isset($filters['available']) && $filters['available']) {
            $where[] = 'b.available_copies > 0';
        }
        $whereStr = implode(' AND ', $where);
        return DB::count("SELECT COUNT(*) FROM books b WHERE $whereStr", $params);
    }

    public static function find(int $id): ?array {
        return DB::fetch(
            'SELECT b.*, c.name AS category_name FROM books b LEFT JOIN categories c ON b.category_id = c.id WHERE b.id = ?',
            [$id]
        );
    }

    public static function create(array $data): int {
        return DB::insert(
            'INSERT INTO books (title, author, publisher, isbn, year, description, cover_image, category_id, total_copies, available_copies, buy_price)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $data['title'], $data['author'], $data['publisher'] ?? null,
                $data['isbn'] ?? null, $data['year'] ?? null,
                $data['description'] ?? null, $data['cover_image'] ?? null,
                $data['category_id'] ?? null, $data['total_copies'],
                $data['total_copies'], // available = total on create
                $data['buy_price'] ?? null
            ]
        );
    }

    public static function update(int $id, array $data): void {
        $fields = [];
        $params = [];
        $allowed = ['title','author','publisher','isbn','year','description','cover_image','category_id','total_copies','buy_price','status'];
        foreach ($allowed as $f) {
            if (array_key_exists($f, $data)) {
                $fields[] = "$f = ?";
                $params[]  = $data[$f];
            }
        }
        if (!$fields) return;
        $params[] = $id;
        DB::query('UPDATE books SET ' . implode(', ', $fields) . ' WHERE id = ?', $params);
    }

    public static function decrementAvailable(int $id): void {
        DB::query('UPDATE books SET available_copies = available_copies - 1 WHERE id = ? AND available_copies > 0', [$id]);
    }

    public static function incrementAvailable(int $id): void {
        DB::query('UPDATE books SET available_copies = available_copies + 1 WHERE id = ?', [$id]);
    }

    public static function categories(): array {
        return DB::fetchAll('SELECT * FROM categories ORDER BY name');
    }

    public static function recentLoaned(int $limit = 5): array {
        return DB::fetchAll(
            'SELECT b.*, COUNT(l.id) AS loan_count
             FROM books b LEFT JOIN loans l ON b.id = l.book_id
             WHERE b.status = "active"
             GROUP BY b.id ORDER BY loan_count DESC LIMIT ?',
            [$limit]
        );
    }
}
