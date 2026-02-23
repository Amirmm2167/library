<?php
require_once dirname(dirname(__DIR__)) . '/bootstrap.php';
Auth::requireAdmin();

// گزارشات آماری
$stats = Loan::adminStats();

// درآمد ۳۰ روز اخیر
$last30 = DB::fetchAll(
    'SELECT DATE(created_at) AS day, SUM(amount_paid) AS total
     FROM loans WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
     GROUP BY day ORDER BY day ASC'
);

// پرطرفدارترین کتاب‌ها
$topBooks = DB::fetchAll(
    'SELECT b.title, b.author, COUNT(l.id) AS cnt, SUM(l.amount_paid) AS revenue
     FROM loans l JOIN books b ON l.book_id = b.id
     GROUP BY b.id ORDER BY cnt DESC LIMIT 10'
);

// فعال‌ترین کاربران
$topUsers = DB::fetchAll(
    'SELECT u.name, u.email, COUNT(l.id) AS cnt, SUM(l.amount_paid) AS total_paid
     FROM loans l JOIN users u ON l.user_id = u.id
     GROUP BY u.id ORDER BY cnt DESC LIMIT 10'
);

// درآمد بر اساس نوع
$byType = DB::fetchAll(
    'SELECT loan_type, COUNT(*) AS cnt, SUM(amount_paid) AS revenue
     FROM loans GROUP BY loan_type'
);

// امانت‌های دیرکرد
$overdueList = Loan::all(['status'=>'overdue'], 20);

$pageTitle = 'گزارشات و آمار';
require_once dirname(dirname(__DIR__)) . '/src/views/shared/header.php';
require_once dirname(dirname(__DIR__)) . '/src/views/shared/sidebar.php';
require_once dirname(dirname(__DIR__)) . '/src/views/shared/topbar.php';
?>

<!-- آمار کلی -->
<div class="stats-grid">
  <div class="stat-card"><div class="stat-icon">📚</div><div class="stat-value"><?= number_format($stats['total_books']) ?></div><div class="stat-label">کل کتاب‌ها</div></div>
  <div class="stat-card accent"><div class="stat-icon">🔄</div><div class="stat-value"><?= number_format($stats['active_loans']) ?></div><div class="stat-label">امانت فعال</div></div>
  <div class="stat-card danger"><div class="stat-icon">⏰</div><div class="stat-value"><?= number_format($stats['overdue_loans']) ?></div><div class="stat-label">دیرکرد</div></div>
  <div class="stat-card"><div class="stat-icon">👥</div><div class="stat-value"><?= number_format($stats['total_users']) ?></div><div class="stat-label">اعضا</div></div>
  <div class="stat-card success"><div class="stat-icon">💰</div><div class="stat-value" style="font-size:16px"><?= toman($stats['total_revenue']) ?></div><div class="stat-label">کل درآمد</div></div>
  <div class="stat-card"><div class="stat-icon">📋</div><div class="stat-value"><?= number_format($stats['total_loans']) ?></div><div class="stat-label">کل امانت‌ها</div></div>
</div>

<!-- درآمد بر اساس نوع -->
<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:20px">
  <div class="card">
    <div class="card-header"><div class="card-title">📊 درآمد بر اساس نوع امانت</div></div>
    <?php if ($byType): ?>
    <div class="table-wrap">
      <table>
        <thead><tr><th>نوع</th><th>تعداد</th><th>درآمد</th></tr></thead>
        <tbody>
          <?php foreach ($byType as $b): ?>
          <tr>
            <td><?= loan_type_label($b['loan_type']) ?></td>
            <td><?= number_format($b['cnt']) ?></td>
            <td style="font-weight:700"><?= toman($b['revenue']) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php else: ?><div class="empty-state" style="padding:24px"><p>داده‌ای موجود نیست</p></div><?php endif; ?>
  </div>

  <div class="card">
    <div class="card-header"><div class="card-title">⏰ امانت‌های دیرکرد</div></div>
    <?php if ($overdueList): ?>
    <div class="table-wrap">
      <table>
        <thead><tr><th>کتاب</th><th>کاربر</th><th>دیرکرد</th></tr></thead>
        <tbody>
          <?php foreach (array_slice($overdueList,0,8) as $ol):
            $daysLate = abs(days_until($ol['due_date']));
          ?>
          <tr>
            <td class="text-sm" style="font-weight:600"><?= e(mb_substr($ol['book_title'],0,22)) ?></td>
            <td class="text-sm"><?= e($ol['user_name']) ?></td>
            <td><span class="badge badge-danger"><?= $daysLate ?> روز</span></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php else: ?><div class="empty-state" style="padding:24px"><div class="empty-icon">✅</div><p>هیچ دیرکردی وجود ندارد!</p></div><?php endif; ?>
  </div>
</div>

<!-- پرطرفدارترین کتاب‌ها -->
<div class="card mb-3">
  <div class="card-header"><div class="card-title">📖 پرطرفدارترین کتاب‌ها</div></div>
  <?php if ($topBooks): ?>
  <div class="table-wrap">
    <table>
      <thead><tr><th>رتبه</th><th>عنوان</th><th>نویسنده</th><th>تعداد امانت</th><th>درآمد کل</th></tr></thead>
      <tbody>
        <?php foreach ($topBooks as $i => $b): ?>
        <tr>
          <td style="font-weight:800;color:var(--c-accent)"><?= $i+1 ?></td>
          <td style="font-weight:700"><?= e($b['title']) ?></td>
          <td class="text-sm"><?= e($b['author']) ?></td>
          <td><span class="badge badge-info"><?= $b['cnt'] ?></span></td>
          <td style="font-weight:700;color:var(--c-success)"><?= toman($b['revenue']) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php else: ?><div class="empty-state"><p>داده‌ای موجود نیست</p></div><?php endif; ?>
</div>

<!-- فعال‌ترین کاربران -->
<div class="card">
  <div class="card-header"><div class="card-title">👥 فعال‌ترین کاربران</div></div>
  <?php if ($topUsers): ?>
  <div class="table-wrap">
    <table>
      <thead><tr><th>رتبه</th><th>نام</th><th>ایمیل</th><th>تعداد امانت</th><th>کل پرداخت</th></tr></thead>
      <tbody>
        <?php foreach ($topUsers as $i => $u): ?>
        <tr>
          <td style="font-weight:800;color:var(--c-accent)"><?= $i+1 ?></td>
          <td style="font-weight:700"><?= e($u['name']) ?></td>
          <td class="text-sm text-muted"><?= e($u['email']) ?></td>
          <td><span class="badge badge-info"><?= $u['cnt'] ?></span></td>
          <td style="font-weight:700"><?= toman($u['total_paid']) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php else: ?><div class="empty-state"><p>داده‌ای موجود نیست</p></div><?php endif; ?>
</div>

<?php require_once dirname(dirname(__DIR__)) . '/src/views/shared/footer.php'; ?>
