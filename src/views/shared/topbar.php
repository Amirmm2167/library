<?php
// src/views/shared/topbar.php
// متغیر مورد نیاز: $pageTitle
?>
<div class="main-content">
  <div class="topbar">
    <button class="menu-toggle" style="display:none">☰</button>
    <h1 class="topbar-title"><?= e($pageTitle ?? '') ?></h1>
    <div class="topbar-actions">
      <?php if (!Auth::isAdmin()): ?>
        <?php $bal = Auth::user()['wallet_balance'] ?? 0; ?>
        <a href="<?= BASE_URL ?>/wallet.php" class="wallet-chip">
          💰 <?= toman((int)$bal) ?>
        </a>
      <?php endif; ?>
    </div>
  </div>
  <div class="page-body">
  <?php
  // نمایش flash messages
  foreach (['success','danger','info','warning'] as $type) {
      $msg = flash($type);
      if ($msg): ?>
        <div class="alert alert-<?= $type ?>" data-auto-dismiss="5000">
          <?= $type === 'success' ? '✅' : ($type === 'danger' ? '❌' : ($type === 'warning' ? '⚠️' : 'ℹ️')) ?>
          <?= e($msg) ?>
        </div>
      <?php endif;
  }
  ?>
