<?php
require_once dirname(__DIR__) . '/bootstrap.php';
Auth::requireLogin();
if (Auth::isAdmin()) redirect(BASE_URL.'/index.php');

$userId    = Auth::id();
$tab       = $_GET['tab'] ?? 'read';
$tab       = in_array($tab,['read','reading','want']) ? $tab : 'read';
$shelf     = DB::fetchAll(
    'SELECT bs.*, b.title, b.author, b.cover_image, b.available_copies
     FROM user_bookshelves bs JOIN books b ON bs.book_id = b.id
     WHERE bs.user_id = ? AND bs.shelf = ? ORDER BY bs.added_at DESC',
    [$userId, $tab]
);

$labels = ['read'=>'خوانده‌ام ✅','reading'=>'در حال خواندن 📖','want'=>'می‌خواهم بخوانم ⭐'];
$pageTitle = 'قفسه من';

require_once dirname(__DIR__) . '/src/views/shared/header.php';
require_once dirname(__DIR__) . '/src/views/shared/sidebar.php';
require_once dirname(__DIR__) . '/src/views/shared/topbar.php';
?>

<div class="tabs">
  <?php foreach ($labels as $key => $label): ?>
    <a href="?tab=<?= $key ?>" class="tab <?= $tab===$key?'active':'' ?>"><?= $label ?></a>
  <?php endforeach; ?>
</div>

<?php if ($shelf): ?>
<div class="books-grid">
  <?php foreach ($shelf as $item): ?>
  <div class="book-card">
    <a href="<?= BASE_URL ?>/book.php?id=<?= $item['book_id'] ?>" style="display:contents">
      <div class="book-card-cover">
        <?php if ($item['cover_image']): ?><img src="<?= UPLOAD_URL.e($item['cover_image']) ?>"><?php else: ?><span style="z-index:1">📖</span><?php endif; ?>
      </div>
    </a>
    <div class="book-card-body">
      <a href="<?= BASE_URL ?>/book.php?id=<?= $item['book_id'] ?>" class="book-card-title" style="color:var(--c-text)"><?= e($item['title']) ?></a>
      <div class="book-card-author"><?= e($item['author']) ?></div>
      <?php if ($item['rating']): ?>
        <div class="text-xs mt-1"><?= str_repeat('⭐',$item['rating']) ?></div>
      <?php endif; ?>
      <?php if ($item['note']): ?>
        <div class="text-xs text-muted mt-1" style="font-style:italic">"<?= e(mb_substr($item['note'],0,60)) ?><?= mb_strlen($item['note'])>60?'...':'' ?>"</div>
      <?php endif; ?>
    </div>
    <div class="book-card-footer">
      <span class="text-xs text-muted"><?= jalali_date($item['added_at']) ?></span>
      <a href="<?= BASE_URL ?>/book.php?id=<?= $item['book_id'] ?>" class="btn btn-outline btn-sm">ویرایش</a>
    </div>
  </div>
  <?php endforeach; ?>
</div>
<?php else: ?>
<div class="empty-state">
  <div class="empty-icon"><?= $tab==='read'?'📚':($tab==='reading'?'📖':'⭐') ?></div>
  <h3>این قفسه خالی است</h3>
  <p>کتاب‌هایی که <?= $labels[$tab] ?> را اینجا اضافه کنید.</p>
  <a href="<?= BASE_URL ?>/books.php" class="btn btn-primary mt-2">مرور کتاب‌ها</a>
</div>
<?php endif; ?>

<?php require_once dirname(__DIR__) . '/src/views/shared/footer.php'; ?>
