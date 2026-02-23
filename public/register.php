<?php
require_once dirname(__DIR__) . '/bootstrap.php';

if (Auth::check()) redirect(BASE_URL . '/index.php');

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name     = trim($_POST['name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $phone    = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm'] ?? '';

    if (!$name)               $errors[] = 'نام الزامی است.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'ایمیل معتبر نیست.';
    if (User::findByEmail($email))  $errors[] = 'این ایمیل قبلاً ثبت شده است.';
    if (strlen($password) < 8)      $errors[] = 'رمز عبور باید حداقل ۸ کاراکتر باشد.';
    if ($password !== $confirm)     $errors[] = 'تکرار رمز عبور مطابقت ندارد.';

    if (!$errors) {
        $id = User::create(['name'=>$name,'email'=>$email,'phone'=>$phone,'password'=>$password]);
        $user = User::find($id);
        Auth::login($user);
        flash('success', 'خوش آمدید، ' . $name . '!');
        redirect(BASE_URL . '/index.php');
    }
}
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>ثبت‌نام — <?= APP_NAME ?></title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/../assets/css/main.css">
</head>
<body>
<div class="auth-page">
  <div class="auth-card" style="max-width:460px">
    <div class="auth-logo">
      <div class="logo-big">📚</div>
      <h1><?= APP_NAME ?></h1>
      <p>ایجاد حساب کاربری جدید</p>
    </div>

    <?php foreach ($errors as $err): ?>
      <div class="alert alert-danger">❌ <?= e($err) ?></div>
    <?php endforeach; ?>

    <form method="POST" action="">
      <?= csrf_field() ?>
      <div class="form-group">
        <label class="form-label">نام و نام خانوادگی <span class="required">*</span></label>
        <input type="text" name="name" class="form-control" value="<?= e($_POST['name'] ?? '') ?>" placeholder="نام کامل" required>
      </div>
      <div class="form-group">
        <label class="form-label">ایمیل <span class="required">*</span></label>
        <input type="email" name="email" class="form-control" value="<?= e($_POST['email'] ?? '') ?>" placeholder="example@email.com" required>
      </div>
      <div class="form-group">
        <label class="form-label">شماره موبایل</label>
        <input type="tel" name="phone" class="form-control" value="<?= e($_POST['phone'] ?? '') ?>" placeholder="09xxxxxxxxx">
      </div>
      <div class="form-grid-2">
        <div class="form-group">
          <label class="form-label">رمز عبور <span class="required">*</span></label>
          <input type="password" name="password" class="form-control" placeholder="حداقل ۸ کاراکتر" required>
        </div>
        <div class="form-group">
          <label class="form-label">تکرار رمز <span class="required">*</span></label>
          <input type="password" name="confirm" class="form-control" placeholder="تکرار رمز" required>
        </div>
      </div>
      <button type="submit" class="btn btn-primary w-100 btn-lg">ثبت‌نام</button>
    </form>

    <div class="text-center mt-2">
      <a href="<?= BASE_URL ?>/login.php" class="text-sm">قبلاً ثبت‌نام کرده‌اید؟ ورود</a>
    </div>
  </div>
</div>
<script src="<?= BASE_URL ?>/../assets/js/app.js"></script>
</body>
</html>
