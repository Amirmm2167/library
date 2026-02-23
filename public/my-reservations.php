<?php
require_once dirname(__DIR__) . '/bootstrap.php';
Auth::requireLogin();

$userId = Auth::id();

// لغو رزرو
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['cancel_id'])) {
    csrf_check();
    Reservation::cancel((int)$_POST['cancel_id'], $userId);
    flash('success','رزرو لغو شد.');
    redirect(BASE_URL.'/my-reservations.php');
}

$reservs   = Reservation::forUser($userId);
$pageTitle = 'رزروهای من';

require_once dirname(__DIR__) . '/src/views/shared/header.php';
require_once dirname(__DIR__) . '/src/views/shared/sidebar.php';
require_once dirname(__DIR__) . '/src/views/shared/topbar.php';
?>

<?php if ($reservs): ?>
<div class="books-grid">
  <?php foreach ($reservs as $r):
    $statusLabels = ['pending'=>'در انتظار','notified'=>'موجود شد!','fulfilled'=>'تکمیل شده'];
    $statusClasses = ['pending'=>'badge-warning','notified'=>'badge-success','fulfilled'=>'badge-secondary'];
  ?>
  <div class="book-card">
    <a href="<?= BASE_URL ?>/book.php?id=<?= $r['book_id'] ?>" style="display:contents">
      <div class="book-card-cover">
        <?php if ($r['cover_image']): ?>
          <img src="<?= UPLOAD_URL.e($r['cover_image']) ?>">
        <?php else: ?><span style="z-index:1">📖</span><?php endif; ?>
      </div>
    </a>
    <div class="book-card-body">
      <div class="book-card-title"><?= e($r['book_title']) ?></div>
      <div class="book-card-author"><?= e($r['author']) ?></div>
      <div style="margin-top:6px">
        <span class="badge <?= $statusClasses[$r['status']]??'badge-secondary' ?>"><?= $statusLabels[$r['status']]??$r['status'] ?></span>
      </div>
      <?php if ($r['status']==='notified' && $r['expires_at']): ?>
        <p class="text-xs text-danger mt-1">⏳ مهلت تحویل: <?= jalali_date($r['expires_at']) ?></p>
      <?php endif; ?>
    </div>
    <div class="book-card-footer">
      <span class="text-xs text-muted"><?= jalali_date($r['created_at']) ?></span>
      <?php if ($r['status']==='pending'): ?>
        <form method="POST">
          <?= csrf_field() ?>
          <input type="hidden" name="cancel_id" value="<?= $r['id'] ?>">
          <button type="submit" class="btn btn-ghost btn-sm text-danger"
                  data-confirm="آیا این رزرو را لغو کنید؟">لغو</button>
        </form>
      <?php endif; ?>
    </div>
  </div>
  <?php endforeach; ?>
</div>
<?php else: ?>
<div class="empty-state">
  <div class="empty-icon">🔖</div>
  <h3>رزروی ندارید</h3>
  <p>وقتی کتاب مورد نظرتان موجود نباشد، می‌توانید آن را رزرو کنید.</p>
  <a href="<?= BASE_URL ?>/books.php" class="btn btn-primary mt-2">مرور کتاب‌ها</a>
</div>
<?php endif; ?>

<?php require_once dirname(__DIR__) . '/src/views/shared/footer.php'; ?>
