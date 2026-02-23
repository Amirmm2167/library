<?php
require_once dirname(dirname(__DIR__)) . '/bootstrap.php';
Auth::requireAdmin();

if ($_SERVER['REQUEST_METHOD']==='POST') {
    csrf_check();
    $rid = (int)($_POST['reservation_id']??0);
    if (($_POST['action']??'')==='cancel') {
        DB::query('UPDATE reservations SET status="cancelled" WHERE id=?', [$rid]);
        flash('success','رزرو لغو شد.');
    }
    redirect(BASE_URL.'/admin/reservations.php');
}

$pending = Reservation::allPending(50);
$pageTitle='مدیریت رزروها';

require_once dirname(dirname(__DIR__)) . '/src/views/shared/header.php';
require_once dirname(dirname(__DIR__)) . '/src/views/shared/sidebar.php';
require_once dirname(dirname(__DIR__)) . '/src/views/shared/topbar.php';
?>

<div class="card">
  <div class="card-header">
    <div class="card-title">🔖 رزروهای در انتظار</div>
    <span class="badge badge-warning"><?= count($pending) ?> رزرو</span>
  </div>
  <?php if ($pending): ?>
  <div class="table-wrap">
    <table>
      <thead><tr><th>#</th><th>کتاب</th><th>کاربر</th><th>تاریخ رزرو</th><th>عملیات</th></tr></thead>
      <tbody>
        <?php foreach ($pending as $r): ?>
        <tr>
          <td class="text-muted text-xs">#<?= $r['id'] ?></td>
          <td><div style="font-weight:700;font-size:13px"><?= e($r['book_title']) ?></div></td>
          <td>
            <div class="text-sm" style="font-weight:600"><?= e($r['user_name']) ?></div>
            <div class="text-xs text-muted"><?= e($r['user_email']) ?></div>
          </td>
          <td class="text-sm text-muted"><?= jalali_date($r['created_at']) ?></td>
          <td>
            <form method="POST" style="display:inline">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="cancel">
              <input type="hidden" name="reservation_id" value="<?= $r['id'] ?>">
              <button type="submit" class="btn btn-ghost btn-sm text-danger" data-confirm="این رزرو لغو شود؟">لغو</button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php else: ?>
    <div class="empty-state"><div class="empty-icon">✅</div><h3>هیچ رزروی در انتظار نیست</h3></div>
  <?php endif; ?>
</div>

<?php require_once dirname(dirname(__DIR__)) . '/src/views/shared/footer.php'; ?>
