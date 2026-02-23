<?php
require_once dirname(dirname(__DIR__)) . '/bootstrap.php';
Auth::requireAdmin();

$errors = [];

// ---- افزودن کاربر ----
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='create_user') {
    csrf_check();
    $name  = trim($_POST['name']??'');
    $email = trim($_POST['email']??'');
    $pass  = $_POST['password']??'';
    $phone = trim($_POST['phone']??'');
    if (!$name)  $errors[]='نام الزامی است.';
    if (!filter_var($email,FILTER_VALIDATE_EMAIL)) $errors[]='ایمیل نامعتبر.';
    if (User::findByEmail($email)) $errors[]='این ایمیل قبلاً ثبت شده.';
    if (strlen($pass)<6) $errors[]='رمز باید حداقل ۶ کاراکتر باشد.';
    if (!$errors) {
        User::create(['name'=>$name,'email'=>$email,'phone'=>$phone,'password'=>$pass]);
        flash('success','کاربر ایجاد شد.');
        redirect(BASE_URL.'/admin/users.php');
    }
}

// ---- شارژ کیف پول ----
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='deposit') {
    csrf_check();
    $uid    = (int)($_POST['user_id']??0);
    $amount = (int)($_POST['amount']??0);
    $desc   = trim($_POST['desc']??'');
    if ($amount > 0) {
        Wallet::deposit($uid, $amount, 'deposit_admin', $desc ?: 'شارژ دستی توسط مدیر');
        flash('success','کیف پول شارژ شد.');
    } else {
        flash('danger','مبلغ نامعتبر.');
    }
    redirect(BASE_URL.'/admin/users.php');
}

// ---- فعال/غیرفعال ----
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='toggle') {
    csrf_check();
    User::toggleActive((int)$_POST['user_id']);
    flash('success','وضعیت کاربر تغییر کرد.');
    redirect(BASE_URL.'/admin/users.php');
}

$perPage = 25;
$page    = max(1,(int)($_GET['page']??1));
$q       = $_GET['q']??'';
$total   = User::countAll($q);
$pag     = paginate($total,$perPage,$page);
$users   = User::all($perPage,$pag['offset'],$q);
$pageTitle='مدیریت کاربران';

require_once dirname(dirname(__DIR__)) . '/src/views/shared/header.php';
require_once dirname(dirname(__DIR__)) . '/src/views/shared/sidebar.php';
require_once dirname(dirname(__DIR__)) . '/src/views/shared/topbar.php';
?>

<?php foreach ($errors as $err): ?><div class="alert alert-danger">❌ <?= e($err) ?></div><?php endforeach; ?>

<div style="display:flex;gap:12px;margin-bottom:20px;flex-wrap:wrap;align-items:flex-end">
  <form method="GET" style="flex:1">
    <div class="search-bar">
      <span class="search-icon">🔍</span>
      <input type="text" name="q" value="<?= e($q) ?>" placeholder="جستجوی کاربر...">
    </div>
  </form>
  <button class="btn btn-primary" data-modal-open="modal-add-user">➕ کاربر جدید</button>
</div>

<div class="card">
  <?php if ($users): ?>
  <div class="table-wrap">
    <table>
      <thead><tr><th>نام</th><th>ایمیل</th><th>موبایل</th><th>کیف پول</th><th>وضعیت</th><th>تاریخ عضویت</th><th>عملیات</th></tr></thead>
      <tbody>
        <?php foreach ($users as $u): ?>
        <tr>
          <td>
            <div style="display:flex;align-items:center;gap:8px">
              <div style="width:32px;height:32px;border-radius:50%;background:var(--c-primary);display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;font-size:13px;flex-shrink:0">
                <?= mb_substr($u['name'],0,1) ?>
              </div>
              <span style="font-weight:600;font-size:13px"><?= e($u['name']) ?></span>
            </div>
          </td>
          <td class="text-sm"><?= e($u['email']) ?></td>
          <td class="text-sm"><?= e($u['phone']??'—') ?></td>
          <td style="font-weight:700"><?= toman($u['wallet_balance']) ?></td>
          <td>
            <span class="badge <?= $u['is_active']?'badge-success':'badge-danger' ?>">
              <?= $u['is_active']?'فعال':'غیرفعال' ?>
            </span>
          </td>
          <td class="text-sm text-muted"><?= jalali_date($u['created_at']) ?></td>
          <td>
            <div style="display:flex;gap:4px">
              <button class="btn btn-accent btn-sm" data-modal-open="modal-deposit-<?= $u['id'] ?>">💰</button>
              <form method="POST" style="display:inline">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="toggle">
                <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                <button type="submit" class="btn btn-outline btn-sm" data-confirm="وضعیت این کاربر تغییر کند؟">
                  <?= $u['is_active']?'🔒':'🔓' ?>
                </button>
              </form>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php else: ?>
    <div class="empty-state"><div class="empty-icon">👥</div><h3>کاربری یافت نشد</h3></div>
  <?php endif; ?>
</div>

<?php if ($pag['pages']>1): ?>
<div class="pagination">
  <?php for($i=max(1,$page-2);$i<=min($pag['pages'],$page+2);$i++): ?>
    <a href="?q=<?=urlencode($q)?>&page=<?=$i?>" class="page-btn <?=$i==$page?'active':''?>"><?=$i?></a>
  <?php endfor; ?>
</div>
<?php endif; ?>

<!-- مودال شارژ کیف پول (برای هر کاربر) -->
<?php foreach ($users as $u): ?>
<div class="modal-overlay" id="modal-deposit-<?= $u['id'] ?>">
  <div class="modal" style="max-width:400px">
    <div class="modal-header">
      <div class="modal-title">💰 شارژ کیف پول — <?= e($u['name']) ?></div>
      <button class="modal-close" data-modal-close>×</button>
    </div>
    <form method="POST">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="deposit">
      <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
      <div class="modal-body">
        <p class="text-sm text-muted mb-2">موجودی فعلی: <strong><?= toman($u['wallet_balance']) ?></strong></p>
        <div class="form-group">
          <label class="form-label">مبلغ شارژ (تومان) <span class="required">*</span></label>
          <input type="number" name="amount" class="form-control" placeholder="مثال: 100000" min="1000" required>
        </div>
        <div class="form-group">
          <label class="form-label">توضیح</label>
          <input type="text" name="desc" class="form-control" placeholder="اختیاری">
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-ghost" data-modal-close>لغو</button>
        <button type="submit" class="btn btn-accent">شارژ کیف پول</button>
      </div>
    </form>
  </div>
</div>
<?php endforeach; ?>

<!-- مودال افزودن کاربر -->
<div class="modal-overlay" id="modal-add-user">
  <div class="modal" style="max-width:460px">
    <div class="modal-header">
      <div class="modal-title">➕ کاربر جدید</div>
      <button class="modal-close" data-modal-close>×</button>
    </div>
    <form method="POST">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="create_user">
      <div class="modal-body">
        <div class="form-group"><label class="form-label">نام <span class="required">*</span></label><input type="text" name="name" class="form-control" required placeholder="نام کامل"></div>
        <div class="form-group"><label class="form-label">ایمیل <span class="required">*</span></label><input type="email" name="email" class="form-control" required placeholder="email@example.com"></div>
        <div class="form-group"><label class="form-label">موبایل</label><input type="tel" name="phone" class="form-control" placeholder="09xxxxxxxxx"></div>
        <div class="form-group"><label class="form-label">رمز عبور <span class="required">*</span></label><input type="password" name="password" class="form-control" required placeholder="حداقل ۶ کاراکتر"></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-ghost" data-modal-close>لغو</button>
        <button type="submit" class="btn btn-primary">ایجاد کاربر</button>
      </div>
    </form>
  </div>
</div>

<?php require_once dirname(dirname(__DIR__)) . '/src/views/shared/footer.php'; ?>
