<?php
class User {
    public static function find(int $id): ?array {
        return DB::fetch('SELECT * FROM users WHERE id = ?', [$id]);
    }

    public static function findByEmail(string $email): ?array {
        return DB::fetch('SELECT * FROM users WHERE email = ?', [$email]);
    }

    public static function create(array $data): int {
        return DB::insert(
            'INSERT INTO users (name, email, phone, password_hash, role) VALUES (?, ?, ?, ?, ?)',
            [
                $data['name'],
                $data['email'],
                $data['phone'] ?? null,
                Auth::hashPassword($data['password']),
                $data['role'] ?? 'member'
            ]
        );
    }

    public static function update(int $id, array $data): void {
        $fields = [];
        $params = [];
        $allowed = ['name','phone','email'];
        foreach ($allowed as $f) {
            if (array_key_exists($f, $data)) {
                $fields[] = "$f = ?";
                $params[] = $data[$f];
            }
        }
        if (!empty($data['password'])) {
            $fields[] = 'password_hash = ?';
            $params[] = Auth::hashPassword($data['password']);
        }
        if (!$fields) return;
        $params[] = $id;
        DB::query('UPDATE users SET ' . implode(', ', $fields) . ' WHERE id = ?', $params);
    }

    public static function all(int $limit = 30, int $offset = 0, string $q = ''): array {
        if ($q) {
            return DB::fetchAll(
                'SELECT * FROM users WHERE role = "member" AND (name LIKE ? OR email LIKE ?) ORDER BY created_at DESC LIMIT ? OFFSET ?',
                ['%'.$q.'%','%'.$q.'%', $limit, $offset]
            );
        }
        return DB::fetchAll(
            'SELECT * FROM users WHERE role = "member" ORDER BY created_at DESC LIMIT ? OFFSET ?',
            [$limit, $offset]
        );
    }

    public static function countAll(string $q = ''): int {
        if ($q) {
            return DB::count('SELECT COUNT(*) FROM users WHERE role = "member" AND (name LIKE ? OR email LIKE ?)', ['%'.$q.'%','%'.$q.'%']);
        }
        return DB::count('SELECT COUNT(*) FROM users WHERE role = "member"');
    }

    public static function toggleActive(int $id): void {
        DB::query('UPDATE users SET is_active = NOT is_active WHERE id = ?', [$id]);
    }
}
