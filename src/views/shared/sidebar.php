<?php
// src/views/shared/sidebar.php
$currentPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
function navLink(string $href, string $icon, string $label, string $currentPath): string {
    $active = (basename($currentPath, '.php') === basename($href, '.php')) ? 'active' : '';
    return "<a href='{$href}' class='{$active}'><span class='nav-icon'>{$icon}</span> {$label}</a>";
}
$isAdmin = Auth::isAdmin();
$user    = Auth::user();
$balance = $user['wallet_balance'] ?? 0;
?>
<!-- سایدبار -->
<aside class="sidebar">
  <div class="sidebar-logo">
    <div class="logo-icon">📚</div>
    <div>
      <div class="logo-text"><?= APP_NAME ?></div>
      <div class="logo-sub"><?= $isAdmin ? 'پنل مدیریت' : 'پنل کاربری' ?></div>
    </div>
  </div>

  <div class="sidebar-section">
    <div class="sidebar-section-title">اصلی</div>
    <nav class="sidebar-nav">
      <?= navLink(BASE_URL . '/index.php', '🏠', 'داشبورد', $currentPath) ?>
      <?= navLink(BASE_URL . '/books.php', '📖', 'کاتالوگ کتاب‌ها', $currentPath) ?>
    </nav>
  </div>

  <?php if ($isAdmin): ?>
  <div class="sidebar-section">
    <div class="sidebar-section-title">مدیریت</div>
    <nav class="sidebar-nav">
      <?= navLink(BASE_URL . '/admin/books.php', '📚', 'مدیریت کتاب‌ها', $currentPath) ?>
      <?= navLink(BASE_URL . '/admin/loans.php', '🔄', 'امانت‌ها', $currentPath) ?>
      <?= navLink(BASE_URL . '/admin/users.php', '👥', 'کاربران', $currentPath) ?>
      <?= navLink(BASE_URL . '/admin/reservations.php', '🔖', 'رزروها', $currentPath) ?>
      <?= navLink(BASE_URL . '/admin/wallet.php', '💰', 'کیف پول‌ها', $currentPath) ?>
      <?= navLink(BASE_URL . '/admin/reports.php', '📊', 'گزارشات', $currentPath) ?>
    </nav>
  </div>
  <?php else: ?>
  <div class="sidebar-section">
    <div class="sidebar-section-title">حساب من</div>
    <nav class="sidebar-nav">
      <?= navLink(BASE_URL . '/my-loans.php', '🔄', 'امانت‌های من', $currentPath) ?>
      <?= navLink(BASE_URL . '/my-reservations.php', '🔖', 'رزروهای من', $currentPath) ?>
      <?= navLink(BASE_URL . '/wallet.php', '💰', 'کیف پول', $currentPath) ?>
      <?= navLink(BASE_URL . '/bookshelf.php', '🗂️', 'قفسه‌ام', $currentPath) ?>
      <?= navLink(BASE_URL . '/profile.php', '👤', 'پروفایل', $currentPath) ?>
    </nav>
  </div>
  <?php endif; ?>

  <div class="sidebar-footer">
    <div class="sidebar-user">
      <div class="avatar"><?= mb_substr($user['name'] ?? 'U', 0, 1) ?></div>
      <div class="user-info">
        <div class="user-name"><?= e($user['name'] ?? '') ?></div>
        <div class="user-role"><?= $isAdmin ? 'مدیر' : toman((int)$balance) ?></div>
      </div>
      <a href="<?= BASE_URL ?>/logout.php" class="logout-btn" title="خروج">↩</a>
    </div>
  </div>
</aside>
