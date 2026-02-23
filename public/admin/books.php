<?php
require_once dirname(dirname(__DIR__)) . '/bootstrap.php';
Auth::requireAdmin();

$categories = Book::categories();
$errors     = [];
$success    = '';

// ---- ایجاد کتاب ----
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='create') {
    csrf_check();
    $data = [
        'title'        => trim($_POST['title']??''),
        'author'       => trim($_POST['author']??''),
        'publisher'    => trim($_POST['publisher']??''),
        'isbn'         => trim($_POST['isbn']??'') ?: null,
        'year'         => !empty($_POST['year']) ? (int)$_POST['year'] : null,
        'description'  => trim($_POST['description']??''),
        'category_id'  => !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null,
        'total_copies' => max(1,(int)($_POST['total_copies']??1)),
        'buy_price'    => !empty($_POST['buy_price']) ? (int)$_POST['buy_price'] : null,
        'cover_image'  => null,
    ];
    if (!$data['title']) $errors[] = 'عنوان الزامی است.';
    if (!$data['author']) $errors[] = 'نام نویسنده الزامی است.';
    if (!$errors) {
        if (!empty($_FILES['cover_image']['name'])) {
            $data['cover_image'] = upload_cover($_FILES['cover_image']);
            if (!$data['cover_image']) $errors[] = 'خطا در آپلود تصویر (فقط JPG/PNG/WebP تا 5MB).';
        }
    }
    if (!$errors) {
        Book::create($data);
        flash('success','کتاب با موفقیت اضافه شد.');
        redirect(BASE_URL.'/admin/books.php');
    }
}

// ---- ویرایش ----
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='update') {
    csrf_check();
    $bid  = (int)($_POST['book_id']??0);
    $data = [
        'title'       => trim($_POST['title']??''),
        'author'      => trim($_POST['author']??''),
        'publisher'   => trim($_POST['publisher']??''),
        'isbn'        => trim($_POST['isbn']??'') ?: null,
        'year'        => !empty($_POST['year']) ? (int)$_POST['year'] : null,
        'description' => trim($_POST['description']??''),
        'category_id' => !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null,
        'total_copies'=> max(1,(int)($_POST['total_copies']??1)),
        'buy_price'   => !empty($_POST['buy_price']) ? (int)$_POST['buy_price'] : null,
        'status'      => $_POST['status'] ?? 'active',
    ];
    if (!empty($_FILES['cover_image']['name'])) {
        $img = upload_cover($_FILES['cover_image']);
        if ($img) $data['cover_image'] = $img;
    }
    Book::update($bid, $data);
    flash('success','کتاب ویرایش شد.');
    redirect(BASE_URL.'/admin/books.php');
}

// ---- بازنشسته ----
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='retire') {
    csrf_check();
    Book::update((int)$_POST['book_id'], ['status'=>'retired']);
    flash('success','کتاب بازنشسته شد.');
    redirect(BASE_URL.'/admin/books.php');
}

// ---- لیست ----
$perPage = 20;
$page    = max(1,(int)($_GET['page']??1));
$q       = $_GET['q']??'';
$cat     = $_GET['category']??'';
$filters = ['q'=>$q,'category'=>$cat];
$total   = Book::count($filters);
$pag     = paginate($total,$perPage,$page);
$books   = Book::all($filters,$perPage,$pag['offset']);

// ویرایش modal
$editBook = null;
if (!empty($_GET['edit'])) $editBook = Book::find((int)$_GET['edit']);

$pageTitle = 'مدیریت کتاب‌ها';
require_once dirname(dirname(__DIR__)) . '/src/views/shared/header.php';
require_once dirname(dirname(__DIR__)) . '/src/views/shared/sidebar.php';
require_once dirname(dirname(__DIR__)) . '/src/views/shared/topbar.php';
?>

<!-- خطاها -->
<?php foreach ($errors as $err): ?>
  <div class="alert alert-danger">❌ <?= e($err) ?></div>
<?php endforeach; ?>

<!-- جستجو و دکمه -->
<div style="display:flex;gap:12px;align-items:flex-end;margin-bottom:20px;flex-wrap:wrap">
  <form method="GET" style="display:flex;gap:10px;flex:1;flex-wrap:wrap">
    <div class="search-bar" style="flex:1;min-width:180px">
      <span class="search-icon">🔍</span>
      <input type="text" name="q" value="<?= e($q) ?>" placeholder="جستجوی کتاب...">
    </div>
    <select name="category" class="form-control" style="width:160px">
      <option value="">همه دسته‌ها</option>
      <?php foreach ($categories as $c): ?>
        <option value="<?=$c['id']?>" <?=$cat==$c['id']?'selected':''?>><?= e($c['name']) ?></option>
      <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-outline">اعمال</button>
  </form>
  <button class="btn btn-primary" data-modal-open="modal-add-book">➕ افزودن کتاب</button>
</div>

<!-- جدول کتاب‌ها -->
<div class="card">
  <?php if ($books): ?>
  <div class="table-wrap">
    <table>
      <thead>
        <tr><th>کتاب</th><th>نویسنده</th><th>دسته</th><th>موجودی</th><th>قیمت خرید</th><th>وضعیت</th><th>عملیات</th></tr>
      </thead>
      <tbody>
        <?php foreach ($books as $book): ?>
        <tr>
          <td>
            <div style="display:flex;gap:10px;align-items:center">
              <div style="width:32px;height:44px;border-radius:4px;overflow:hidden;flex-shrink:0;background:var(--c-primary);display:flex;align-items:center;justify-content:center;color:rgba(255,255,255,.5)">
                <?php if ($book['cover_image']): ?><img src="<?= UPLOAD_URL.e($book['cover_image']) ?>" style="width:100%;height:100%;object-fit:cover">
                <?php else: ?>📖<?php endif; ?>
              </div>
              <div>
                <div style="font-weight:700;font-size:13px"><?= e($book['title']) ?></div>
                <?php if ($book['isbn']): ?><div class="text-xs text-muted">ISBN: <?= e($book['isbn']) ?></div><?php endif; ?>
              </div>
            </div>
          </td>
          <td class="text-sm"><?= e($book['author']) ?></td>
          <td class="text-sm"><?= e($book['category_name']??'—') ?></td>
          <td>
            <span class="badge <?= $book['available_copies']>0?'badge-success':'badge-danger' ?>">
              <?= $book['available_copies'] ?> / <?= $book['total_copies'] ?>
            </span>
          </td>
          <td class="text-sm"><?= $book['buy_price'] ? toman($book['buy_price']) : '—' ?></td>
          <td><span class="badge <?= $book['status']==='active'?'badge-info':'badge-secondary' ?>"><?= $book['status']==='active'?'فعال':'بازنشسته' ?></span></td>
          <td>
            <div style="display:flex;gap:6px">
              <a href="?edit=<?= $book['id'] ?>" class="btn btn-outline btn-sm">✏️</a>
              <a href="<?= BASE_URL ?>/admin/loans.php?new=1&book_id=<?= $book['id'] ?>" class="btn btn-primary btn-sm">🔄</a>
              <?php if ($book['status']==='active'): ?>
              <form method="POST" style="display:inline">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="retire">
                <input type="hidden" name="book_id" value="<?= $book['id'] ?>">
                <button type="submit" class="btn btn-ghost btn-sm" data-confirm="آیا این کتاب را بازنشسته کنید؟">🗃️</button>
              </form>
              <?php endif; ?>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php else: ?>
    <div class="empty-state"><div class="empty-icon">📭</div><h3>کتابی یافت نشد</h3><p>اولین کتاب را اضافه کنید.</p></div>
  <?php endif; ?>
</div>

<?php if ($pag['pages']>1): ?>
<div class="pagination">
  <?php for($i=max(1,$page-2);$i<=min($pag['pages'],$page+2);$i++): ?>
    <a href="?q=<?=urlencode($q)?>&page=<?=$i?>" class="page-btn <?=$i==$page?'active':''?>"><?=$i?></a>
  <?php endfor; ?>
</div>
<?php endif; ?>

<!-- مودال افزودن کتاب -->
<div class="modal-overlay" id="modal-add-book">
  <div class="modal" style="max-width:640px">
    <div class="modal-header">
      <div class="modal-title">➕ افزودن کتاب جدید</div>
      <button class="modal-close" data-modal-close>×</button>
    </div>
    <form method="POST" enctype="multipart/form-data">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="create">
      <div class="modal-body">
        <div class="form-grid-2">
          <div class="form-group">
            <label class="form-label">عنوان کتاب <span class="required">*</span></label>
            <input type="text" name="title" class="form-control" placeholder="عنوان" required>
          </div>
          <div class="form-group">
            <label class="form-label">نویسنده <span class="required">*</span></label>
            <input type="text" name="author" class="form-control" placeholder="نام نویسنده" required>
          </div>
        </div>
        <div class="form-grid-2">
          <div class="form-group">
            <label class="form-label">ناشر</label>
            <input type="text" name="publisher" class="form-control" placeholder="نام ناشر">
          </div>
          <div class="form-group">
            <label class="form-label">ISBN</label>
            <input type="text" name="isbn" class="form-control" placeholder="978-xxx">
          </div>
        </div>
        <div class="form-grid-3">
          <div class="form-group">
            <label class="form-label">سال انتشار</label>
            <input type="number" name="year" class="form-control" placeholder="1402" min="1000" max="1500">
          </div>
          <div class="form-group">
            <label class="form-label">دسته‌بندی</label>
            <select name="category_id" class="form-control">
              <option value="">بدون دسته</option>
              <?php foreach ($categories as $c): ?>
                <option value="<?=$c['id']?>"><?= e($c['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">تعداد نسخه</label>
            <input type="number" name="total_copies" class="form-control" value="1" min="1">
          </div>
        </div>
        <div class="form-grid-2">
          <div class="form-group">
            <label class="form-label">قیمت خرید دائم (تومان)</label>
            <input type="number" name="buy_price" class="form-control" placeholder="اختیاری">
          </div>
          <div class="form-group">
            <label class="form-label">تصویر جلد</label>
            <input type="file" id="cover_input" name="cover_image" class="form-control" accept="image/*">
            <img id="cover_preview" style="display:none;margin-top:8px;border-radius:6px;max-height:80px">
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">توضیحات</label>
          <textarea name="description" class="form-control" placeholder="خلاصه کتاب..."></textarea>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-ghost" data-modal-close>لغو</button>
        <button type="submit" class="btn btn-primary">ذخیره کتاب</button>
      </div>
    </form>
  </div>
</div>

<!-- مودال ویرایش -->
<?php if ($editBook): ?>
<div class="modal-overlay is-open" id="modal-edit-book">
  <div class="modal" style="max-width:640px">
    <div class="modal-header">
      <div class="modal-title">✏️ ویرایش کتاب</div>
      <a href="<?= BASE_URL ?>/admin/books.php" class="modal-close">×</a>
    </div>
    <form method="POST" enctype="multipart/form-data">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="update">
      <input type="hidden" name="book_id" value="<?= $editBook['id'] ?>">
      <div class="modal-body">
        <div class="form-grid-2">
          <div class="form-group">
            <label class="form-label">عنوان <span class="required">*</span></label>
            <input type="text" name="title" class="form-control" value="<?= e($editBook['title']) ?>" required>
          </div>
          <div class="form-group">
            <label class="form-label">نویسنده <span class="required">*</span></label>
            <input type="text" name="author" class="form-control" value="<?= e($editBook['author']) ?>" required>
          </div>
        </div>
        <div class="form-grid-2">
          <div class="form-group">
            <label class="form-label">ناشر</label>
            <input type="text" name="publisher" class="form-control" value="<?= e($editBook['publisher']??'') ?>">
          </div>
          <div class="form-group">
            <label class="form-label">ISBN</label>
            <input type="text" name="isbn" class="form-control" value="<?= e($editBook['isbn']??'') ?>">
          </div>
        </div>
        <div class="form-grid-3">
          <div class="form-group">
            <label class="form-label">سال</label>
            <input type="number" name="year" class="form-control" value="<?= $editBook['year'] ?>">
          </div>
          <div class="form-group">
            <label class="form-label">دسته</label>
            <select name="category_id" class="form-control">
              <option value="">بدون دسته</option>
              <?php foreach ($categories as $c): ?>
                <option value="<?=$c['id']?>" <?= $editBook['category_id']==$c['id']?'selected':''?>><?= e($c['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">کل نسخه</label>
            <input type="number" name="total_copies" class="form-control" value="<?= $editBook['total_copies'] ?>" min="1">
          </div>
        </div>
        <div class="form-grid-2">
          <div class="form-group">
            <label class="form-label">قیمت خرید (تومان)</label>
            <input type="number" name="buy_price" class="form-control" value="<?= $editBook['buy_price']??'' ?>">
          </div>
          <div class="form-group">
            <label class="form-label">وضعیت</label>
            <select name="status" class="form-control">
              <option value="active" <?= $editBook['status']==='active'?'selected':'' ?>>فعال</option>
              <option value="retired" <?= $editBook['status']==='retired'?'selected':'' ?>>بازنشسته</option>
            </select>
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">تصویر جلد جدید (اختیاری)</label>
          <input type="file" name="cover_image" class="form-control" accept="image/*">
          <?php if ($editBook['cover_image']): ?>
            <img src="<?= UPLOAD_URL.e($editBook['cover_image']) ?>" style="margin-top:8px;border-radius:6px;max-height:80px">
          <?php endif; ?>
        </div>
        <div class="form-group">
          <label class="form-label">توضیحات</label>
          <textarea name="description" class="form-control"><?= e($editBook['description']??'') ?></textarea>
        </div>
      </div>
      <div class="modal-footer">
        <a href="<?= BASE_URL ?>/admin/books.php" class="btn btn-ghost">لغو</a>
        <button type="submit" class="btn btn-primary">ذخیره تغییرات</button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<?php require_once dirname(dirname(__DIR__)) . '/src/views/shared/footer.php'; ?>
