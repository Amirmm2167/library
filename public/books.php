<?php
require_once dirname(__DIR__) . '/bootstrap.php';
Auth::requireLogin();

$pageTitle  = 'کاتالوگ کتاب‌ها';
$categories = Book::categories();
$perPage    = 20;
$page       = max(1, (int)($_GET['page'] ?? 1));
$filters    = [
    'q'         => $_GET['q'] ?? '',
    'category'  => $_GET['category'] ?? '',
    'available' => isset($_GET['available']),
];
$total  = Book::count($filters);
$pag    = paginate($total, $perPage, $page);
$books  = Book::all($filters, $perPage, $pag['offset']);

require_once dirname(__DIR__) . '/src/views/shared/header.php';
require_once dirname(__DIR__) . '/src/views/shared/sidebar.php';
require_once dirname(__DIR__) . '/src/views/shared/topbar.php';
?>

<!-- فیلتر و جستجو -->
<div class="card mb-3">
  <form method="GET" action="">
    <div style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end">
      <div style="flex:1;min-width:200px">
        <label class="form-label">جستجو</label>
        <div class="search-bar" style="border-radius:var(--radius)">
          <span class="search-icon">🔍</span>
          <input type="text" name="q" value="<?= e($filters['q']) ?>" placeholder="عنوان، نویسنده یا ISBN...">
        </div>
      </div>
      <div style="min-width:160px">
        <label class="form-label">دسته‌بندی</label>
        <select name="category" class="form-control">
          <option value="">همه دسته‌ها</option>
          <?php foreach ($categories as $cat): ?>
            <option value="<?= $cat['id'] ?>" <?= $filters['category'] == $cat['id'] ? 'selected' : '' ?>>
              <?= e($cat['icon'] . ' ' . $cat['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div style="display:flex;align-items:center;gap:8px;padding-bottom:2px">
        <input type="checkbox" name="available" id="avail" <?= $filters['available'] ? 'checked' : '' ?> style="width:16px;height:16px">
        <label for="avail" class="form-label" style="margin:0;cursor:pointer">فقط موجود</label>
      </div>
      <button type="submit" class="btn btn-primary">اعمال فیلتر</button>
      <?php if ($filters['q'] || $filters['category'] || $filters['available']): ?>
        <a href="<?= BASE_URL ?>/books.php" class="btn btn-ghost">حذف فیلتر</a>
      <?php endif; ?>
    </div>
  </form>
</div>

<!-- نتایج -->
<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px">
  <p class="text-muted text-sm">
    <?= number_format($total) ?> کتاب <?= $filters['q'] ? 'برای «' . e($filters['q']) . '»' : '' ?> یافت شد
  </p>
</div>

<?php if ($books): ?>
<div class="books-grid">
  <?php foreach ($books as $book): ?>
  <div class="book-card">
    <a href="<?= BASE_URL ?>/book.php?id=<?= $book['id'] ?>" style="display:contents">
      <div class="book-card-cover">
        <?php if ($book['cover_image']): ?>
          <img src="<?= UPLOAD_URL . e($book['cover_image']) ?>" alt="<?= e($book['title']) ?>">
        <?php else: ?>
          <span style="font-size:48px;z-index:1">📖</span>
        <?php endif; ?>
        <?php if ($book['available_copies'] == 0): ?>
          <div style="position:absolute;top:8px;right:8px">
            <span class="badge badge-danger">ناموجود</span>
          </div>
        <?php endif; ?>
      </div>
    </a>
    <div class="book-card-body">
      <a href="<?= BASE_URL ?>/book.php?id=<?= $book['id'] ?>" class="book-card-title" style="color:var(--c-text)"><?= e($book['title']) ?></a>
      <div class="book-card-author"><?= e($book['author']) ?></div>
      <?php if ($book['category_name']): ?>
        <div class="text-xs text-muted"><?= e($book['category_name']) ?></div>
      <?php endif; ?>
    </div>
    <div class="book-card-footer">
      <?php if ($book['available_copies'] > 0): ?>
        <span class="book-available">✅ <?= $book['available_copies'] ?> موجود</span>
      <?php else: ?>
        <span class="book-unavailable">❌ ناموجود</span>
      <?php endif; ?>
      <a href="<?= BASE_URL ?>/book.php?id=<?= $book['id'] ?>" class="btn btn-outline btn-sm">مشاهده</a>
    </div>
  </div>
  <?php endforeach; ?>
</div>
<?php else: ?>
  <div class="empty-state">
    <div class="empty-icon">📭</div>
    <h3>کتابی یافت نشد</h3>
    <p>با فیلترهای متفاوت جستجو کنید.</p>
  </div>
<?php endif; ?>

<!-- صفحه‌بندی -->
<?php if ($pag['pages'] > 1): ?>
<div class="pagination">
  <?php if ($page > 1): ?>
    <a href="?<?= http_build_query(array_merge($filters, ['page'=>$page-1])) ?>" class="page-btn">‹</a>
  <?php endif; ?>
  <?php for ($i = max(1, $page-2); $i <= min($pag['pages'], $page+2); $i++): ?>
    <a href="?<?= http_build_query(array_merge($filters, ['page'=>$i])) ?>" class="page-btn <?= $i==$page?'active':'' ?>"><?= $i ?></a>
  <?php endfor; ?>
  <?php if ($page < $pag['pages']): ?>
    <a href="?<?= http_build_query(array_merge($filters, ['page'=>$page+1])) ?>" class="page-btn">›</a>
  <?php endif; ?>
</div>
<?php endif; ?>

<?php require_once dirname(__DIR__) . '/src/views/shared/footer.php'; ?>
