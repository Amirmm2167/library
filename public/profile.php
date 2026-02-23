<?php
require_once dirname(__DIR__) . '/bootstrap.php';
Auth::requireLogin();

$userId = Auth::id();
$errors = [];

if ($_SERVER['REQUEST_METHOD']==='POST') {
    csrf_check();
    $name  = trim($_POST['name']??'');
    $phone = trim($_POST['phone']??'');
    $pass  = $_POST['new_password']??'';
    $curr  = $_POST['current_password']??'';
    if (!$name) $errors[]='نام الزامی است.';
    if ($pass) {
        $user = Auth::user();
        if (!Auth::verifyPassword($curr, $user['password_hash'])) $errors[]='رمز فعلی اشتباه است.';
        elseif (strlen($pass)<8) $errors[]='رمز جدید باید حداقل ۸ کاراکتر باشد.';
    }
    if (!$errors) {
        $upd = ['name'=>$name,'phone'=>$phone];
        if ($pass) $upd['password'] = $pass;
        User::update($userId,$upd);
        flash('success','پروفایل به‌روزرسانی شد.');
        redirect(BASE_URL.'/profile.php');
    }
}

$user      = Auth::user();
$pageTitle = 'پروفایل من';

require_once dirname(__DIR__) . '/src/views/shared/header.php';
require_once dirname(__DIR__) . '/src/views/shared/sidebar.php';
require_once dirname(__DIR__) . '/src/views/shared/topbar.php';
?>

<?php foreach ($errors as $err): ?><div class="alert alert-danger">❌ <?= e($err) ?></div><?php endforeach; ?>

<div style="display:grid;grid-template-columns:260px 1fr;gap:24px;align-items:flex-start">
  <!-- اطلاعات سریع -->
  <div class="card text-center">
    <div style="width:72px;height:72px;border-radius:50%;background:var(--c-primary);display:flex;align-items:center;justify-content:center;color:#fff;font-size:28px;font-weight:800;margin:0 auto 12px">
      <?= mb_substr($user['name'],0,1) ?>
    </div>
    <div style="font-weight:700;font-size:16px"><?= e($user['name']) ?></div>
    <div class="text-muted text-sm"><?= e($user['email']) ?></div>
    <hr class="divider">
    <div class="wallet-chip" style="justify-content:center">💰 <?= toman((int)$user['wallet_balance']) ?></div>
    <div class="text-xs text-muted mt-1">عضو از <?= jalali_date($user['created_at']) ?></div>
  </div>

  <!-- فرم ویرایش -->
  <div class="card">
    <div class="card-header"><div class="card-title">ویرایش اطلاعات</div></div>
    <form method="POST">
      <?= csrf_field() ?>
      <div class="form-group">
        <label class="form-label">نام و نام خانوادگی <span class="required">*</span></label>
        <input type="text" name="name" class="form-control" value="<?= e($user['name']) ?>" required>
      </div>
      <div class="form-group">
        <label class="form-label">ایمیل (غیرقابل تغییر)</label>
        <input type="email" class="form-control" value="<?= e($user['email']) ?>" disabled>
      </div>
      <div class="form-group">
        <label class="form-label">شماره موبایل</label>
        <input type="tel" name="phone" class="form-control" value="<?= e($user['phone']??'') ?>" placeholder="09xxxxxxxxx">
      </div>
      <hr class="divider">
      <p class="text-sm text-muted mb-2">برای تغییر رمز عبور، فیلدهای زیر را پر کنید:</p>
      <div class="form-grid-2">
        <div class="form-group">
          <label class="form-label">رمز فعلی</label>
          <input type="password" name="current_password" class="form-control" placeholder="رمز فعلی">
        </div>
        <div class="form-group">
          <label class="form-label">رمز جدید</label>
          <input type="password" name="new_password" class="form-control" placeholder="حداقل ۸ کاراکتر">
        </div>
      </div>
      <button type="submit" class="btn btn-primary">ذخیره تغییرات</button>
    </form>
  </div>
</div>

<?php require_once dirname(__DIR__) . '/src/views/shared/footer.php'; ?>
