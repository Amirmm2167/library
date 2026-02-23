<?php
require_once dirname(dirname(__DIR__)) . '/bootstrap.php';
Auth::requireAdmin();

$recentTxns = DB::fetchAll(
    'SELECT wt.*, u.name AS user_name FROM wallet_transactions wt
     JOIN users u ON wt.user_id = u.id
     ORDER BY wt.created_at DESC LIMIT 50'
);

$totalWallets = DB::count('SELECT COALESCE(SUM(wallet_balance),0) FROM users WHERE role="member"');
$totalDeposits = DB::count('SELECT COALESCE(SUM(amount),0) FROM wallet_transactions WHERE type IN ("deposit_admin","deposit_gateway") AND amount>0');

$pageTitle = 'مدیریت کیف پول‌ها';
require_once dirname(dirname(__DIR__)) . '/src/views/shared/header.php';
require_once dirname(dirname(__DIR__)) . '/src/views/shared/sidebar.php';
require_once dirname(dirname(__DIR__)) . '/src/views/shared/topbar.php';
?>

<div class="stats-grid">
  <div class="stat-card accent"><div class="stat-icon">💰</div><div class="stat-value" style="font-size:18px"><?= toman($totalWallets) ?></div><div class="stat-label">موجودی کل همه کیف پول‌ها</div></div>
  <div class="stat-card success"><div class="stat-icon">📥</div><div class="stat-value" style="font-size:18px"><?= toman($totalDeposits) ?></div><div class="stat-label">کل واریزی‌ها</div></div>
</div>

<div class="card">
  <div class="card-header"><div class="card-title">آخرین تراکنش‌ها</div></div>
  <?php
  $typeLabels = ['deposit_admin'=>'شارژ مدیر','deposit_gateway'=>'شارژ آنلاین','loan_charge'=>'کسر امانت','fine'=>'جریمه','refund'=>'برگشت وجه'];
  if ($recentTxns): ?>
  <div class="table-wrap">
    <table>
      <thead><tr><th>تاریخ</th><th>کاربر</th><th>نوع</th><th>مبلغ</th><th>توضیح</th><th>موجودی بعد</th></tr></thead>
      <tbody>
        <?php foreach ($recentTxns as $t):
          $pos = $t['amount']>0; ?>
        <tr>
          <td class="text-sm text-muted"><?= jalali_date($t['created_at']) ?></td>
          <td class="text-sm" style="font-weight:600"><?= e($t['user_name']) ?></td>
          <td><span class="badge <?= $pos?'badge-success':'badge-danger' ?>"><?= $typeLabels[$t['type']]??$t['type'] ?></span></td>
          <td style="font-weight:700;color:<?= $pos?'var(--c-success)':'var(--c-danger)' ?>"><?= $pos?'+':'' ?><?= toman(abs($t['amount'])) ?></td>
          <td class="text-sm"><?= e($t['description']??'—') ?></td>
          <td class="text-sm"><?= toman($t['balance_after']) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php else: ?><div class="empty-state"><p>تراکنشی یافت نشد</p></div><?php endif; ?>
</div>

<?php require_once dirname(dirname(__DIR__)) . '/src/views/shared/footer.php'; ?>
