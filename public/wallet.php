<?php
require_once dirname(__DIR__) . '/bootstrap.php';
Auth::requireLogin();

$userId   = Auth::id();
$user     = Auth::user();
$perPage  = 20;
$page     = max(1,(int)($_GET['page']??1));
$total    = Wallet::transactionCount($userId);
$pag      = paginate($total,$perPage,$page);
$txns     = Wallet::transactions($userId,$perPage,$pag['offset']);
$pageTitle= 'کیف پول من';

require_once dirname(__DIR__) . '/src/views/shared/header.php';
require_once dirname(__DIR__) . '/src/views/shared/sidebar.php';
require_once dirname(__DIR__) . '/src/views/shared/topbar.php';
?>

<div class="stats-grid">
  <div class="stat-card accent">
    <div class="stat-icon">💰</div>
    <div class="stat-value" style="font-size:20px"><?= toman((int)$user['wallet_balance']) ?></div>
    <div class="stat-label">موجودی فعلی</div>
  </div>
  <div class="stat-card">
    <div class="stat-icon">📋</div>
    <div class="stat-value"><?= number_format($total) ?></div>
    <div class="stat-label">کل تراکنش‌ها</div>
  </div>
</div>

<!-- اطلاعات شارژ -->
<div class="card mb-3">
  <div class="card-title" style="margin-bottom:12px">💳 شارژ کیف پول</div>
  <p class="text-muted text-sm" style="margin-bottom:12px">برای شارژ آنلاین با کارت بانکی یا افزایش دستی توسط مدیر کتابخانه با ما تماس بگیرید.</p>
  <a href="<?= BASE_URL ?>/wallet-charge.php" class="btn btn-accent">➕ شارژ آنلاین (ZarinPal)</a>
</div>

<!-- تاریخچه -->
<div class="card">
  <div class="card-header">
    <div class="card-title">تاریخچه تراکنش‌ها</div>
  </div>
  <?php if ($txns): ?>
  <div class="table-wrap">
    <table>
      <thead><tr><th>تاریخ</th><th>نوع</th><th>شرح</th><th>مبلغ</th><th>موجودی بعد</th></tr></thead>
      <tbody>
        <?php
        $typeLabels = ['deposit_admin'=>'شارژ توسط مدیر','deposit_gateway'=>'شارژ آنلاین','loan_charge'=>'کسر امانت','fine'=>'جریمه دیرکرد','refund'=>'برگشت وجه'];
        foreach ($txns as $t):
          $isPositive = $t['amount'] > 0;
        ?>
        <tr>
          <td class="text-sm text-muted"><?= jalali_date($t['created_at']) ?></td>
          <td><span class="badge <?= $isPositive?'badge-success':'badge-danger' ?>"><?= $typeLabels[$t['type']] ?? $t['type'] ?></span></td>
          <td class="text-sm"><?= e($t['description'] ?? '—') ?></td>
          <td style="font-weight:700;color:<?= $isPositive?'var(--c-success)':'var(--c-danger)' ?>">
            <?= $isPositive?'+':'' ?><?= toman(abs($t['amount'])) ?>
          </td>
          <td class="text-sm"><?= toman($t['balance_after']) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php else: ?>
    <div class="empty-state"><div class="empty-icon">📭</div><p>هنوز هیچ تراکنشی وجود ندارد.</p></div>
  <?php endif; ?>
</div>

<?php if ($pag['pages']>1): ?>
<div class="pagination">
  <?php for($i=max(1,$page-2);$i<=min($pag['pages'],$page+2);$i++): ?>
    <a href="?page=<?=$i?>" class="page-btn <?=$i==$page?'active':''?>"><?=$i?></a>
  <?php endfor; ?>
</div>
<?php endif; ?>

<?php require_once dirname(__DIR__) . '/src/views/shared/footer.php'; ?>
