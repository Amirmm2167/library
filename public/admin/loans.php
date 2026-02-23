<?php
require_once dirname(dirname(__DIR__)) . '/bootstrap.php';
Auth::requireAdmin();

$errors = [];

// ---- ثبت امانت جدید ----
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='create_loan') {
    csrf_check();
    $loanType  = $_POST['loan_type']??'';
    $bookId    = (int)($_POST['book_id']??0);
    $userId    = (int)($_POST['user_id']??0);

    if (!in_array($loanType,['daily','period','permanent'])) $errors[]='نوع امانت نامعتبر.';
    if (!$bookId) $errors[]='کتاب انتخاب نشده.';
    if (!$userId) $errors[]='کاربر انتخاب نشده.';

    $data = [
        'book_id'   => $bookId,
        'user_id'   => $userId,
        'admin_id'  => Auth::id(),
        'loan_type' => $loanType,
        'notes'     => trim($_POST['notes']??''),
    ];

    if ($loanType === 'daily') {
        $data['daily_rate']  = max(0,(int)($_POST['daily_rate']??0));
        $data['due_date']    = $_POST['due_date']??'';
        $data['amount_paid'] = 0; // کسر روزانه هنگام بازگشت یا بر اساس تنظیمات
        // مبلغ اولیه می‌تواند صفر باشد یا یک واریز اولیه
        if (!empty($_POST['initial_payment'])) $data['amount_paid'] = (int)$_POST['initial_payment'];
    } elseif ($loanType === 'period') {
        $data['period_price'] = max(0,(int)($_POST['period_price']??0));
        $data['period_days']  = max(1,(int)($_POST['period_days']??1));
        $data['amount_paid']  = $data['period_price'];
    } elseif ($loanType === 'permanent') {
        $data['buy_price']   = max(0,(int)($_POST['buy_price']??0));
        $data['amount_paid'] = $data['buy_price'];
    }

    if (!$errors) {
        $loanId = Loan::create($data);
        if ($loanId) {
            flash('success','امانت با موفقیت ثبت شد. شناسه: #' . $loanId);
            redirect(BASE_URL.'/admin/loans.php');
        } else {
            $errors[] = 'خطا در ثبت امانت. موجودی کیف پول یا موجودی کتاب را بررسی کنید.';
        }
    }
}

// ---- بازگشت کتاب ----
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='return_book') {
    csrf_check();
    $lid = (int)($_POST['loan_id']??0);
    $rtl = isset($_POST['return_to_lib']);
    if (Loan::returnBook($lid, $rtl)) {
        flash('success','کتاب با موفقیت بازگشت داده شد.');
    } else {
        flash('danger','خطا در ثبت بازگشت.');
    }
    redirect(BASE_URL.'/admin/loans.php');
}

// ---- بخشودگی جریمه ----
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='waive_fine') {
    csrf_check();
    DB::query('UPDATE loans SET fine_waived=1 WHERE id=?', [(int)($_POST['loan_id']??0)]);
    flash('success','جریمه بخشیده شد.');
    redirect(BASE_URL.'/admin/loans.php');
}

// ---- لیست ----
$perPage  = 20;
$page     = max(1,(int)($_GET['page']??1));
$status   = $_GET['status']??'';
$filters  = $status ? ['status'=>$status] : [];
$total    = Loan::countAll($filters);
$pag      = paginate($total,$perPage,$page);
$loans    = Loan::all($filters,$perPage,$pag['offset']);

// اگر از صفحه کتاب اومدیم
$preBookId = (int)($_GET['book_id']??0);
$preBook   = $preBookId ? Book::find($preBookId) : null;
$showNew   = isset($_GET['new']) || $errors;

// لیست کتاب‌ها و کاربران برای فرم
$allBooks = DB::fetchAll('SELECT id,title,author,available_copies FROM books WHERE status="active" ORDER BY title');
$allUsers = DB::fetchAll('SELECT id,name,email,wallet_balance FROM users WHERE role="member" AND is_active=1 ORDER BY name');

$pageTitle = 'مدیریت امانت‌ها';
require_once dirname(dirname(__DIR__)) . '/src/views/shared/header.php';
require_once dirname(dirname(__DIR__)) . '/src/views/shared/sidebar.php';
require_once dirname(dirname(__DIR__)) . '/src/views/shared/topbar.php';
?>

<?php foreach ($errors as $e): ?>
  <div class="alert alert-danger">❌ <?= e($e) ?></div>
<?php endforeach; ?>

<!-- هدر -->
<div style="display:flex;gap:12px;align-items:center;margin-bottom:20px;flex-wrap:wrap">
  <div class="tabs" style="margin-bottom:0;flex:1">
    <a href="?" class="tab <?= !$status?'active':'' ?>">همه</a>
    <a href="?status=active" class="tab <?= $status==='active'?'active':'' ?>">فعال</a>
    <a href="?status=overdue" class="tab <?= $status==='overdue'?'active':'' ?>">⏰ دیرکرد</a>
    <a href="?status=returned" class="tab <?= $status==='returned'?'active':'' ?>">بازگشت</a>
    <a href="?status=purchased" class="tab <?= $status==='purchased'?'active':'' ?>">خریداری</a>
  </div>
  <button class="btn btn-primary" data-modal-open="modal-new-loan">➕ امانت جدید</button>
</div>

<!-- جدول -->
<div class="card">
  <?php if ($loans): ?>
  <div class="table-wrap">
    <table>
      <thead>
        <tr><th>#</th><th>کتاب</th><th>کاربر</th><th>نوع</th><th>مبلغ</th><th>موعد</th><th>جریمه</th><th>وضعیت</th><th>عملیات</th></tr>
      </thead>
      <tbody>
        <?php foreach ($loans as $loan):
          $daysLeft = $loan['due_date'] ? days_until($loan['due_date']) : null;
        ?>
        <tr>
          <td class="text-muted text-xs">#<?= $loan['id'] ?></td>
          <td style="max-width:160px"><div style="font-weight:700;font-size:13px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= e($loan['book_title']) ?></div></td>
          <td>
            <div class="text-sm" style="font-weight:600"><?= e($loan['user_name']) ?></div>
            <div class="text-xs text-muted"><?= e($loan['user_email']) ?></div>
          </td>
          <td class="text-sm"><?= loan_type_label($loan['loan_type']) ?></td>
          <td class="text-sm"><?= toman($loan['amount_paid']) ?></td>
          <td>
            <?php if ($loan['due_date']): ?>
              <div class="text-sm <?= ($daysLeft!==null&&$daysLeft<0)?'text-danger':'' ?>"><?= jalali_date($loan['due_date']) ?></div>
              <?php if ($daysLeft!==null&&$daysLeft<0): ?><div class="text-xs text-danger"><?= abs($daysLeft) ?> روز دیرکرد</div><?php endif; ?>
            <?php else: ?>—<?php endif; ?>
          </td>
          <td class="text-sm">
            <?php if ($loan['fine_amount']>0): ?>
              <span class="<?= $loan['fine_waived']?'text-muted':'text-danger' ?>"><?= toman($loan['fine_amount']) ?><?= $loan['fine_waived']?' (بخشیده)':'' ?></span>
            <?php else: ?>—<?php endif; ?>
          </td>
          <td><span class="badge <?= loan_status_class($loan['status']) ?>"><?= loan_status_label($loan['status']) ?></span></td>
          <td>
            <?php if (in_array($loan['status'],['active','overdue'])): ?>
            <div style="display:flex;gap:4px;flex-wrap:wrap">
              <form method="POST" style="display:inline">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="return_book">
                <input type="hidden" name="loan_id" value="<?= $loan['id'] ?>">
                <?php if ($loan['loan_type']==='permanent'): ?>
                  <label style="font-size:11px;display:flex;align-items:center;gap:4px;cursor:pointer">
                    <input type="checkbox" name="return_to_lib" value="1"> برگشت به کتابخانه
                  </label>
                <?php endif; ?>
                <button type="submit" class="btn btn-success btn-sm" data-confirm="ثبت بازگشت کتاب؟">✅ بازگشت</button>
              </form>
              <?php if ($loan['fine_amount']>0 && !$loan['fine_waived']): ?>
              <form method="POST" style="display:inline">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="waive_fine">
                <input type="hidden" name="loan_id" value="<?= $loan['id'] ?>">
                <button type="submit" class="btn btn-ghost btn-sm text-muted" data-confirm="جریمه بخشیده شود؟">🎁 بخشودن</button>
              </form>
              <?php endif; ?>
            </div>
            <?php else: ?>—<?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php else: ?>
    <div class="empty-state"><div class="empty-icon">📭</div><h3>امانتی یافت نشد</h3></div>
  <?php endif; ?>
</div>

<?php if ($pag['pages']>1): ?>
<div class="pagination">
  <?php for($i=max(1,$page-2);$i<=min($pag['pages'],$page+2);$i++): ?>
    <a href="?status=<?=urlencode($status)?>&page=<?=$i?>" class="page-btn <?=$i==$page?'active':''?>"><?=$i?></a>
  <?php endfor; ?>
</div>
<?php endif; ?>

<!-- مودال امانت جدید -->
<div class="modal-overlay <?= $showNew?'is-open':'' ?>" id="modal-new-loan">
  <div class="modal" style="max-width:600px">
    <div class="modal-header">
      <div class="modal-title">➕ ثبت امانت جدید</div>
      <button class="modal-close" data-modal-close>×</button>
    </div>
    <form method="POST" action="">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="create_loan">
      <input type="hidden" name="loan_type" id="loan_type_input" value="daily">
      <div class="modal-body">

        <!-- انتخاب نوع امانت -->
        <div class="loan-type-selector">
          <div class="loan-type-card" data-type="daily">
            <div class="lt-icon">📅</div>
            <div class="lt-label">روزانه</div>
            <div class="lt-desc">هزینه به ازای هر روز</div>
          </div>
          <div class="loan-type-card" data-type="period">
            <div class="lt-icon">📦</div>
            <div class="lt-label">دوره‌ای</div>
            <div class="lt-desc">مبلغ ثابت برای بازه</div>
          </div>
          <div class="loan-type-card" data-type="permanent">
            <div class="lt-icon">💰</div>
            <div class="lt-label">خرید دائم</div>
            <div class="lt-desc">مالکیت دائمی</div>
          </div>
        </div>

        <div class="form-grid-2">
          <div class="form-group">
            <label class="form-label">کتاب <span class="required">*</span></label>
            <select name="book_id" class="form-control" required>
              <option value="">انتخاب کتاب...</option>
              <?php foreach ($allBooks as $b): ?>
                <option value="<?=$b['id']?>" <?= $preBookId==$b['id']?'selected':'' ?> <?= $b['available_copies']<1?'style="color:var(--c-danger)"':'' ?>>
                  <?= e($b['title']) ?> — <?= e($b['author']) ?> (<?= $b['available_copies'] ?> موجود)
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">کاربر <span class="required">*</span></label>
            <select name="user_id" class="form-control" required>
              <option value="">انتخاب کاربر...</option>
              <?php foreach ($allUsers as $u): ?>
                <option value="<?=$u['id']?>">
                  <?= e($u['name']) ?> — کیف پول: <?= toman($u['wallet_balance']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <!-- فرم روزانه -->
        <div data-loan-form="daily" style="display:none">
          <div class="form-grid-2">
            <div class="form-group">
              <label class="form-label">نرخ روزانه (تومان) <span class="required">*</span></label>
              <input type="number" name="daily_rate" class="form-control" placeholder="مثال: 10000" min="0">
            </div>
            <div class="form-group">
              <label class="form-label">موعد بازگشت</label>
              <input type="date" name="due_date" class="form-control">
            </div>
          </div>
          <div class="form-group">
            <label class="form-label">پرداخت اولیه (تومان)</label>
            <input type="number" name="initial_payment" class="form-control" placeholder="اختیاری — کسر از کیف پول" min="0">
            <div class="form-hint">می‌توانید یک مبلغ اولیه از کیف پول کاربر کسر کنید.</div>
          </div>
        </div>

        <!-- فرم دوره‌ای -->
        <div data-loan-form="period" style="display:none">
          <div class="form-grid-2">
            <div class="form-group">
              <label class="form-label">مبلغ کل (تومان) <span class="required">*</span></label>
              <input type="number" name="period_price" class="form-control" placeholder="مثال: 50000" min="0">
            </div>
            <div class="form-group">
              <label class="form-label">تعداد روز <span class="required">*</span></label>
              <input type="number" name="period_days" class="form-control" placeholder="مثال: 10" min="1">
            </div>
          </div>
          <div class="alert alert-info">ℹ️ مبلغ بلافاصله از کیف پول کاربر کسر می‌شود.</div>
        </div>

        <!-- فرم خرید دائم -->
        <div data-loan-form="permanent" style="display:none">
          <div class="form-group">
            <label class="form-label">قیمت خرید (تومان) <span class="required">*</span></label>
            <input type="number" name="buy_price" class="form-control" placeholder="قیمت نهایی خرید" min="0">
          </div>
          <div class="alert alert-info">ℹ️ مبلغ از کیف پول کسر می‌شود. کاربر می‌تواند کتاب را نگه دارد یا به کتابخانه برگرداند.</div>
        </div>

        <div class="form-group">
          <label class="form-label">یادداشت (اختیاری)</label>
          <textarea name="notes" class="form-control" rows="2" placeholder="توضیحات..."></textarea>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-ghost" data-modal-close>لغو</button>
        <button type="submit" class="btn btn-primary">ثبت امانت</button>
      </div>
    </form>
  </div>
</div>

<?php require_once dirname(dirname(__DIR__)) . '/src/views/shared/footer.php'; ?>
