<?php
require_once dirname(__DIR__) . '/bootstrap.php';
Auth::requireLogin();

$id   = (int)($_GET['id'] ?? 0);
$book = Book::find($id);
if (!$book) { flash('danger','کتاب یافت نشد.'); redirect(BASE_URL.'/books.php'); }

$reservCount  = Reservation::countForBook($id);
$activeLoans  = Loan::activeForBook($id);
$userId       = Auth::id();
$hasReserved  = DB::fetch('SELECT id FROM reservations WHERE user_id=? AND book_id=? AND status="pending"', [$userId,$id]);

// ثبت رزرو
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['action'])) {
    csrf_check();
    if ($_POST['action'] === 'reserve') {
        if ($book['available_copies'] > 0) { flash('info','کتاب موجود است — مستقیم امانت بگیرید.'); }
        elseif ($hasReserved) { flash('warning','قبلاً رزرو کرده‌اید.'); }
        else {
            Reservation::create($userId, $id);
            flash('success','رزرو با موفقیت ثبت شد. وقتی کتاب موجود شد خبر می‌دهیم.');
        }
    }
    redirect(BASE_URL.'/book.php?id='.$id);
}

// اضافه/ویرایش قفسه
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['shelf'])) {
    csrf_check();
    $shelf  = in_array($_POST['shelf'],['read','reading','want']) ? $_POST['shelf'] : 'want';
    $rating = !empty($_POST['rating']) ? (int)$_POST['rating'] : null;
    $note   = trim($_POST['note'] ?? '');
    $exists = DB::fetch('SELECT id FROM user_bookshelves WHERE user_id=? AND book_id=?', [$userId,$id]);
    if ($exists) {
        DB::query('UPDATE user_bookshelves SET shelf=?,rating=?,note=? WHERE user_id=? AND book_id=?', [$shelf,$rating,$note,$userId,$id]);
    } else {
        DB::insert('INSERT INTO user_bookshelves (user_id,book_id,shelf,rating,note) VALUES (?,?,?,?,?)', [$userId,$id,$shelf,$rating,$note]);
    }
    flash('success','قفسه به‌روزرسانی شد.');
    redirect(BASE_URL.'/book.php?id='.$id);
}

$shelfEntry = DB::fetch('SELECT * FROM user_bookshelves WHERE user_id=? AND book_id=?', [$userId,$id]);
$pageTitle  = $book['title'];

require_once dirname(__DIR__) . '/src/views/shared/header.php';
require_once dirname(__DIR__) . '/src/views/shared/sidebar.php';
require_once dirname(__DIR__) . '/src/views/shared/topbar.php';
?>

<div class="breadcrumb">
  <a href="<?= BASE_URL ?>/books.php">کتاب‌ها</a>
  <span class="sep">›</span>
  <span class="current"><?= e($book['title']) ?></span>
</div>

<div style="display:grid;grid-template-columns:240px 1fr;gap:28px;align-items:flex-start">

  <!-- کاور -->
  <div>
    <div style="aspect-ratio:2/3;border-radius:var(--radius-lg);overflow:hidden;box-shadow:var(--shadow-lg);background:var(--c-primary);display:flex;align-items:center;justify-content:center;font-size:60px">
      <?php if ($book['cover_image']): ?>
        <img src="<?= UPLOAD_URL . e($book['cover_image']) ?>" style="width:100%;height:100%;object-fit:cover">
      <?php else: ?>
        📖
      <?php endif; ?>
    </div>

    <!-- وضعیت -->
    <div style="margin-top:16px;text-align:center">
      <?php if ($book['available_copies'] > 0): ?>
        <span class="badge badge-success" style="font-size:13px;padding:6px 16px">✅ <?= $book['available_copies'] ?> نسخه موجود</span>
      <?php else: ?>
        <span class="badge badge-danger" style="font-size:13px;padding:6px 16px">❌ ناموجود</span>
        <?php if (!$hasReserved && !Auth::isAdmin()): ?>
          <form method="POST" style="margin-top:10px">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="reserve">
            <button class="btn btn-outline w-100">🔖 رزرو کتاب</button>
          </form>
        <?php elseif ($hasReserved): ?>
          <p class="text-sm text-muted mt-1">شما در صف رزرو هستید.</p>
        <?php endif; ?>
      <?php endif; ?>

      <?php if ($reservCount > 0): ?>
        <p class="text-xs text-muted mt-1"><?= $reservCount ?> نفر در صف رزرو</p>
      <?php endif; ?>
    </div>

    <?php if (Auth::isAdmin()): ?>
      <div style="margin-top:16px;display:flex;flex-direction:column;gap:8px">
        <a href="<?= BASE_URL ?>/admin/loans.php?new=1&book_id=<?= $id ?>" class="btn btn-primary">➕ ثبت امانت</a>
        <a href="<?= BASE_URL ?>/admin/books.php?edit=<?= $id ?>" class="btn btn-outline">✏️ ویرایش کتاب</a>
      </div>
    <?php endif; ?>
  </div>

  <!-- جزئیات -->
  <div>
    <h1 style="font-size:26px;font-weight:800;color:var(--c-primary);margin-bottom:6px"><?= e($book['title']) ?></h1>
    <p style="font-size:16px;color:var(--c-muted);margin-bottom:16px"><?= e($book['author']) ?></p>

    <div style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:20px">
      <?php if ($book['category_name']): ?>
        <span class="badge badge-info"><?= e($book['category_name']) ?></span>
      <?php endif; ?>
      <?php if ($book['year']): ?>
        <span class="badge badge-secondary">📅 <?= $book['year'] ?></span>
      <?php endif; ?>
      <?php if ($book['publisher']): ?>
        <span class="badge badge-secondary">🏢 <?= e($book['publisher']) ?></span>
      <?php endif; ?>
      <?php if ($book['isbn']): ?>
        <span class="badge badge-secondary">ISBN: <?= e($book['isbn']) ?></span>
      <?php endif; ?>
    </div>

    <?php if ($book['buy_price']): ?>
      <div style="background:var(--c-bg);border-radius:var(--radius);padding:12px 16px;margin-bottom:16px;display:flex;align-items:center;gap:10px">
        <span style="font-size:20px">💰</span>
        <div>
          <div class="text-sm text-muted">قیمت خرید دائم</div>
          <div style="font-weight:800;font-size:17px;color:var(--c-accent)"><?= toman($book['buy_price']) ?></div>
        </div>
      </div>
    <?php endif; ?>

    <?php if ($book['description']): ?>
      <div class="card card-sm" style="margin-bottom:20px">
        <div class="card-title" style="margin-bottom:8px">درباره کتاب</div>
        <p style="font-size:14px;line-height:1.9;color:#44403C"><?= nl2br(e($book['description'])) ?></p>
      </div>
    <?php endif; ?>

    <!-- قفسه کاربر -->
    <?php if (!Auth::isAdmin()): ?>
    <div class="card card-sm">
      <div class="card-title" style="margin-bottom:12px">قفسه‌ام 🗂️</div>
      <form method="POST" action="">
        <?= csrf_field() ?>
        <div class="form-grid-3" style="margin-bottom:12px">
          <?php
          $shelves = ['read'=>['خوانده‌ام','✅'],'reading'=>['در حال خواندن','📖'],'want'=>['می‌خواهم بخوانم','⭐']];
          foreach ($shelves as $val => [$label,$icon]): ?>
            <label style="display:flex;align-items:center;gap:6px;cursor:pointer;font-size:13px;font-weight:600">
              <input type="radio" name="shelf" value="<?= $val ?>" <?= ($shelfEntry['shelf']??'')====$val?'checked':'' ?>>
              <?= $icon ?> <?= $label ?>
            </label>
          <?php endforeach; ?>
        </div>
        <div class="form-group">
          <label class="form-label">امتیاز (اختیاری)</label>
          <select name="rating" class="form-control">
            <option value="">انتخاب امتیاز</option>
            <?php for($i=1;$i<=5;$i++): ?>
              <option value="<?=$i?>" <?= ($shelfEntry['rating']??'')==$i?'selected':'' ?>><?= str_repeat('⭐',$i) ?></option>
            <?php endfor; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">یادداشت (اختیاری)</label>
          <textarea name="note" class="form-control" rows="2" placeholder="نظر یا یادداشت شما..."><?= e($shelfEntry['note']??'') ?></textarea>
        </div>
        <button type="submit" class="btn btn-primary btn-sm">ذخیره در قفسه</button>
      </form>
    </div>
    <?php endif; ?>
  </div>
</div>

<?php require_once dirname(__DIR__) . '/src/views/shared/footer.php'; ?>
