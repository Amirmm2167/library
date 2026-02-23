<?php
require_once dirname(__DIR__) . '/bootstrap.php';

if (Auth::check()) {
    redirect(BASE_URL . '/index.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $user = User::findByEmail($email);
    if ($user && $user['is_active'] && Auth::verifyPassword($password, $user['password_hash'])) {
        Auth::login($user);
        redirect(BASE_URL . '/index.php');
    } else {
        $error = 'ایمیل یا رمز عبور اشتباه است.';
    }
}
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>ورود — <?= APP_NAME ?></title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/../assets/css/main.css">
</head>
<body>
<div class="auth-page">
  <div class="auth-card">
    <div class="auth-logo">
      <div class="logo-big">📚</div>
      <h1><?= APP_NAME ?></h1>
      <p>ورود به حساب کاربری</p>
    </div>

    <?php if ($error): ?>
      <div class="alert alert-danger">❌ <?= e($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="">
      <?= csrf_field() ?>
      <div class="form-group">
        <label class="form-label" for="email">ایمیل <span class="required">*</span></label>
        <input type="email" id="email" name="email" class="form-control"
               value="<?= e($_POST['email'] ?? '') ?>" placeholder="example@email.com" required autofocus>
      </div>
      <div class="form-group">
        <label class="form-label" for="password">رمز عبور <span class="required">*</span></label>
        <input type="password" id="password" name="password" class="form-control"
               placeholder="رمز عبور خود را وارد کنید" required>
      </div>
      <button type="submit" class="btn btn-primary w-100 btn-lg">ورود به سیستم</button>
    </form>

    <div class="text-center mt-2">
      <a href="<?= BASE_URL ?>/register.php" class="text-sm">حساب ندارید؟ ثبت‌نام کنید</a>
    </div>
  </div>
</div>
<script src="<?= BASE_URL ?>/../assets/js/app.js"></script>
</body>
</html>
