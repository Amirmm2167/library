<?php
// ================================================================
// توابع کمکی عمومی
// ================================================================

function toman(int|float $amount): string {
    return number_format($amount) . ' تومان';
}

function e(string $str): string {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

function redirect(string $url): void {
    header('Location: ' . $url);
    exit;
}

function csrf_token(): string {
    Auth::start();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_check(): void {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== ($_SESSION['csrf_token'] ?? '')) {
        http_response_code(403);
        die('درخواست نامعتبر');
    }
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">';
}

function flash(string $key, string $message = ''): ?string {
    Auth::start();
    if ($message !== '') {
        $_SESSION['flash'][$key] = $message;
        return null;
    }
    $msg = $_SESSION['flash'][$key] ?? null;
    unset($_SESSION['flash'][$key]);
    return $msg;
}

function jalali_date(string $datetime): string {
    // تبدیل ساده میلادی به شمسی
    if (empty($datetime)) return '—';
    $timestamp = strtotime($datetime);
    $jDate = gregorian_to_jalali(
        (int)date('Y', $timestamp),
        (int)date('n', $timestamp),
        (int)date('j', $timestamp)
    );
    $months = ['فروردین','اردیبهشت','خرداد','تیر','مرداد','شهریور','مهر','آبان','آذر','دی','بهمن','اسفند'];
    return $jDate[2] . ' ' . $months[$jDate[1]-1] . ' ' . $jDate[0];
}

function gregorian_to_jalali(int $gy, int $gm, int $gd): array {
    $g_d_no = 365 * $gy + (int)(($gy + 3) / 4) - (int)(($gy + 99) / 100) + (int)(($gy + 399) / 400);
    for ($i = 0; $i < $gm - 1; $i++) $g_d_no += [0,31,28,31,30,31,30,31,31,30,31,30,31][$i + 1];
    if ($gm > 2 && (($gy % 4 == 0 && $gy % 100 != 0) || ($gy % 400 == 0))) $g_d_no++;
    $g_d_no += $gd - 1;
    $j_d_no = $g_d_no - 79;
    $j_np = (int)($j_d_no / 12053);
    $j_d_no %= 12053;
    $jy = 979 + 33 * $j_np + 4 * (int)($j_d_no / 1461);
    $j_d_no %= 1461;
    if ($j_d_no >= 366) { $jy += (int)(($j_d_no - 1) / 365); $j_d_no = ($j_d_no - 1) % 365; }
    for ($i = 0; $i < 11 && $j_d_no >= [31,31,31,31,31,31,30,30,30,30,30,29][$i]; $i++) $j_d_no -= [31,31,31,31,31,31,30,30,30,30,30,29][$i];
    return [$jy, $i + 1, $j_d_no + 1];
}

function days_until(string $date): int {
    $now  = new DateTime('today');
    $due  = new DateTime($date);
    $diff = $now->diff($due);
    return $diff->invert ? -$diff->days : $diff->days;
}

function loan_type_label(string $type): string {
    return match($type) {
        'daily'     => 'روزانه',
        'period'    => 'دوره‌ای',
        'permanent' => 'خرید دائم',
        default     => $type
    };
}

function loan_status_label(string $status): string {
    return match($status) {
        'active'    => 'فعال',
        'returned'  => 'برگشت داده شده',
        'overdue'   => 'دیرکرد',
        'purchased' => 'خریداری شده',
        default     => $status
    };
}

function loan_status_class(string $status): string {
    return match($status) {
        'active'    => 'badge-info',
        'returned'  => 'badge-success',
        'overdue'   => 'badge-danger',
        'purchased' => 'badge-purple',
        default     => 'badge-secondary'
    };
}

function upload_cover(array $file): ?string {
    if ($file['error'] !== UPLOAD_ERR_OK) return null;
    if ($file['size'] > MAX_UPLOAD_SIZE) return null;
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg','jpeg','png','webp'])) return null;
    $name = uniqid('cover_', true) . '.' . $ext;
    $dest = UPLOAD_PATH . $name;
    if (!move_uploaded_file($file['tmp_name'], $dest)) return null;
    return $name;
}

function paginate(int $total, int $perPage, int $current): array {
    $pages = (int)ceil($total / $perPage);
    return [
        'total'   => $total,
        'pages'   => $pages,
        'current' => $current,
        'offset'  => ($current - 1) * $perPage,
        'perPage' => $perPage,
    ];
}
