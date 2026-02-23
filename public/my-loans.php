<?php
require_once dirname(__DIR__) . '/bootstrap.php';
Auth::requireLogin();

$userId   = Auth::id();
$perPage  = 15;
$page     = max(1,(int)($_GET['page']??1));
$filters  = [];
$total    = DB::count('SELECT COUNT(*) FROM loans WHERE user_id=?',[$userId]);
$pag      = paginate($total,$perPage,$page);
$loans    = Loan::forUser($userId,$perPage,$pag['offset']);
$pageTitle= 'امانت‌های من';

require_once dirname(__DIR__) . '/src/views/shared/header.php';
require_once dirname(__DIR__) . '/src/views/shared/sidebar.php';
require_once dirname(__DIR__) . '/src/views/shared/topbar.php';
?>

<?php if ($loans): ?>
<div class="card">
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>کتاب</th>
          <th>نوع امانت</th>
          <th>مبلغ پرداختی</th>
          <th>موعد بازگشت</th>
          <th>وضعیت</th>
          <th>تاریخ ثبت</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($loans as $loan):
          $daysLeft = $loan['due_date'] ? days_until($loan['due_date']) : null;
        ?>
        <tr>
          <td>
            <div style="display:flex;gap:10px;align-items:center">
              <div style="width:36px;height:50px;border-radius:4px;overflow:hidden;flex-shrink:0;background:var(--c-primary);display:flex;align-items:center;justify-content:center;color:rgba(255,255,255,.5);font-size:16px">
                <?php if ($loan['cover_image']): ?>
                  <img src="<?= UPLOAD_URL.e($loan['cover_image']) ?>" style="width:100%;height:100%;object-fit:cover">
                <?php else: ?>📖<?php endif; ?>
              </div>
              <div>
                <div style="font-weight:700;font-size:13px"><?= e($loan['book_title']) ?></div>
                <div class="text-xs text-muted"><?= e($loan['author']) ?></div>
              </div>
            </div>
          </td>
          <td><?= loan_type_label($loan['loan_type']) ?></td>
          <td><?= toman($loan['amount_paid']) ?></td>
          <td>
            <?php if ($loan['due_date']): ?>
              <div class="<?= $daysLeft<0?'text-danger':($daysLeft<=2?'text-accent':'') ?>" style="font-size:13px;font-weight:600">
                <?= jalali_date($loan['due_date']) ?>
              </div>
              <div class="text-xs text-muted">
                <?= $daysLeft===null?'':($daysLeft<0?abs($daysLeft).' روز دیرکرد':($daysLeft===0?'امروز!':$daysLeft.' روز مانده')) ?>
              </div>
            <?php else: ?>
              <span class="text-muted">—</span>
            <?php endif; ?>
          </td>
          <td><span class="badge <?= loan_status_class($loan['status']) ?>"><?= loan_status_label($loan['status']) ?></span></td>
          <td class="text-sm text-muted"><?= jalali_date($loan['created_at']) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if ($pag['pages']>1): ?>
<div class="pagination">
  <?php for($i=max(1,$page-2);$i<=min($pag['pages'],$page+2);$i++): ?>
    <a href="?page=<?=$i?>" class="page-btn <?=$i==$page?'active':''?>"><?=$i?></a>
  <?php endfor; ?>
</div>
<?php endif; ?>

<?php else: ?>
<div class="empty-state">
  <div class="empty-icon">📚</div>
  <h3>هنوز هیچ امانتی ندارید</h3>
  <p>برو کاتالوگ کتاب‌ها را ببین و یه کتاب خوب پیدا کن!</p>
  <a href="<?= BASE_URL ?>/books.php" class="btn btn-primary mt-2">مرور کتاب‌ها</a>
</div>
<?php endif; ?>

<?php require_once dirname(__DIR__) . '/src/views/shared/footer.php'; ?>
