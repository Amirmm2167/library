<?php
require_once dirname(__DIR__) . '/bootstrap.php';
Auth::requireLogin();

$pageTitle = 'داشبورد';
$isAdmin   = Auth::isAdmin();

if ($isAdmin) {
    $stats       = Loan::adminStats();
    $recentLoans = Loan::all([], 8);
} else {
    $userId      = Auth::id();
    $user        = Auth::user();
    $myLoans     = Loan::forUser($userId, 5);
    $myReservs   = Reservation::forUser($userId);
    $recentBooks = Book::all([], 8);
}

require_once dirname(__DIR__) . '/src/views/shared/header.php';
require_once dirname(__DIR__) . '/src/views/shared/sidebar.php';
require_once dirname(__DIR__) . '/src/views/shared/topbar.php';
?>

<?php if ($isAdmin): ?>
<!-- ===== داشبورد ادمین ===== -->
<div class="stats-grid">
  <div class="stat-card">
    <div class="stat-icon">📚</div>
    <div class="stat-value"><?= number_format($stats['total_books']) ?></div>
    <div class="stat-label">کل کتاب‌ها</div>
  </div>
  <div class="stat-card accent">
    <div class="stat-icon">🔄</div>
    <div class="stat-value"><?= number_format($stats['active_loans']) ?></div>
    <div class="stat-label">امانت فعال</div>
  </div>
  <div class="stat-card danger">
    <div class="stat-icon">⏰</div>
    <div class="stat-value"><?= number_format($stats['overdue_loans']) ?></div>
    <div class="stat-label">دیرکرد</div>
  </div>
  <div class="stat-card">
    <div class="stat-icon">👥</div>
    <div class="stat-value"><?= number_format($stats['total_users']) ?></div>
    <div class="stat-label">کاربران عضو</div>
  </div>
  <div class="stat-card success">
    <div class="stat-icon">💰</div>
    <div class="stat-value" style="font-size:18px"><?= toman($stats['total_revenue']) ?></div>
    <div class="stat-label">کل درآمد</div>
  </div>
</div>

<div class="card">
  <div class="card-header">
    <div class="card-title">آخرین امانت‌ها</div>
    <a href="<?= BASE_URL ?>/admin/loans.php" class="btn btn-ghost btn-sm">مشاهده همه</a>
  </div>
  <?php if ($recentLoans): ?>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>#</th>
          <th>کتاب</th>
          <th>کاربر</th>
          <th>نوع</th>
          <th>مبلغ</th>
          <th>وضعیت</th>
          <th>تاریخ</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($recentLoans as $loan): ?>
        <tr>
          <td class="text-muted text-sm"><?= $loan['id'] ?></td>
          <td><strong><?= e($loan['book_title']) ?></strong></td>
          <td><?= e($loan['user_name']) ?></td>
          <td><?= loan_type_label($loan['loan_type']) ?></td>
          <td><?= toman($loan['amount_paid']) ?></td>
          <td><span class="badge <?= loan_status_class($loan['status']) ?>"><?= loan_status_label($loan['status']) ?></span></td>
          <td class="text-sm text-muted"><?= jalali_date($loan['created_at']) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php else: ?>
    <div class="empty-state"><div class="empty-icon">📭</div><p>هنوز هیچ امانتی ثبت نشده است.</p></div>
  <?php endif; ?>
</div>

<?php else: ?>
<!-- ===== داشبورد کاربر ===== -->
<div class="stats-grid">
  <div class="stat-card">
    <div class="stat-icon">🔄</div>
    <?php $activeCount = DB::count('SELECT COUNT(*) FROM loans WHERE user_id = ? AND status IN ("active","overdue")', [Auth::id()]); ?>
    <div class="stat-value"><?= $activeCount ?></div>
    <div class="stat-label">امانت فعال</div>
  </div>
  <div class="stat-card accent">
    <div class="stat-icon">💰</div>
    <div class="stat-value" style="font-size:18px"><?= toman((int)($user['wallet_balance'] ?? 0)) ?></div>
    <div class="stat-label">موجودی کیف پول</div>
  </div>
  <div class="stat-card">
    <div class="stat-icon">🔖</div>
    <div class="stat-value"><?= count($myReservs) ?></div>
    <div class="stat-label">رزرو فعال</div>
  </div>
  <div class="stat-card success">
    <div class="stat-icon">📖</div>
    <?php $readCount = DB::count('SELECT COUNT(*) FROM user_bookshelves WHERE user_id = ? AND shelf = "read"', [Auth::id()]); ?>
    <div class="stat-value"><?= $readCount ?></div>
    <div class="stat-label">کتاب خوانده شده</div>
  </div>
</div>

<div class="d-flex gap-2" style="flex-wrap:wrap;align-items:flex-start">

  <!-- امانت‌های فعال -->
  <div class="card" style="flex:1;min-width:300px">
    <div class="card-header">
      <div class="card-title">امانت‌های اخیر</div>
      <a href="<?= BASE_URL ?>/my-loans.php" class="btn btn-ghost btn-sm">همه</a>
    </div>
    <?php if ($myLoans): ?>
      <?php foreach ($myLoans as $loan): ?>
        <?php $daysLeft = $loan['due_date'] ? days_until($loan['due_date']) : null; ?>
        <div style="display:flex;gap:12px;align-items:center;padding:10px 0;border-bottom:1px solid var(--c-border)">
          <div style="width:44px;height:60px;border-radius:6px;overflow:hidden;flex-shrink:0;background:var(--c-primary)">
            <?php if ($loan['cover_image']): ?>
              <img src="<?= UPLOAD_URL . e($loan['cover_image']) ?>" style="width:100%;height:100%;object-fit:cover">
            <?php else: ?>
              <div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;color:rgba(255,255,255,.6);font-size:20px">📖</div>
            <?php endif; ?>
          </div>
          <div style="flex:1;min-width:0">
            <div style="font-weight:700;font-size:13px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= e($loan['book_title']) ?></div>
            <div class="text-xs text-muted"><?= e($loan['author']) ?></div>
            <?php if ($daysLeft !== null): ?>
              <div class="text-xs <?= $daysLeft < 0 ? 'text-danger' : ($daysLeft <= 2 ? 'text-accent' : 'text-success') ?>" style="margin-top:4px">
                <?= $daysLeft < 0 ? abs($daysLeft) . ' روز دیرکرد' : ($daysLeft === 0 ? 'امروز موعد است!' : $daysLeft . ' روز مانده') ?>
              </div>
            <?php endif; ?>
          </div>
          <span class="badge <?= loan_status_class($loan['status']) ?>"><?= loan_status_label($loan['status']) ?></span>
        </div>
      <?php endforeach; ?>
    <?php else: ?>
      <div class="empty-state" style="padding:24px">
        <div class="empty-icon">📭</div>
        <p>هنوز هیچ کتابی امانت نگرفته‌اید.</p>
        <a href="<?= BASE_URL ?>/books.php" class="btn btn-primary btn-sm mt-1">مرور کتاب‌ها</a>
      </div>
    <?php endif; ?>
  </div>

  <!-- کتاب‌های جدید -->
  <div class="card" style="flex:1;min-width:300px">
    <div class="card-header">
      <div class="card-title">کتاب‌های موجود</div>
      <a href="<?= BASE_URL ?>/books.php" class="btn btn-ghost btn-sm">همه</a>
    </div>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
      <?php foreach (array_slice($recentBooks, 0, 6) as $book): ?>
        <a href="<?= BASE_URL ?>/book.php?id=<?= $book['id'] ?>" style="display:flex;gap:8px;align-items:center;text-decoration:none;padding:6px;border-radius:8px;transition:background .1s" onmouseover="this.style.background='var(--c-bg)'" onmouseout="this.style.background='transparent'">
          <div style="width:32px;height:44px;border-radius:4px;overflow:hidden;flex-shrink:0;background:var(--c-primary)">
            <?php if ($book['cover_image']): ?>
              <img src="<?= UPLOAD_URL . e($book['cover_image']) ?>" style="width:100%;height:100%;object-fit:cover">
            <?php else: ?>
              <div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;color:rgba(255,255,255,.6);font-size:14px">📖</div>
            <?php endif; ?>
          </div>
          <div style="min-width:0">
            <div style="font-size:12px;font-weight:700;color:var(--c-text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= e($book['title']) ?></div>
            <div style="font-size:10px;color:var(--c-muted)"><?= $book['available_copies'] > 0 ? '<span style="color:var(--c-success)">موجود</span>' : '<span style="color:var(--c-danger)">ناموجود</span>' ?></div>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  </div>

</div>
<?php endif; ?>

<?php
require_once dirname(__DIR__) . '/src/views/shared/footer.php';
?>
