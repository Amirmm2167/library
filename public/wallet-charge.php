<?php
require_once dirname(__DIR__) . '/bootstrap.php';
Auth::requireLogin();

/**
 * شارژ کیف پول از طریق ZarinPal
 * مراحل:
 * 1. کاربر مبلغ را وارد می‌کند
 * 2. ارسال درخواست به ZarinPal API
 * 3. هدایت به درگاه
 * 4. بازگشت از درگاه و تأیید تراکنش
 */

$step    = $_GET['step'] ?? 'form'; // form | callback
$userId  = Auth::id();
$errors  = [];
$success = '';

// ---- مرحله ۱: فرم ----
if ($step === 'form' && $_SERVER['REQUEST_METHOD']==='POST') {
    csrf_check();
    $amount = (int)($_POST['amount'] ?? 0);
    if ($amount < 10000) { $errors[] = 'حداقل مبلغ ۱۰,۰۰۰ تومان است.'; }
    else {
        // فراخوانی ZarinPal API
        $amountRials = $amount * 10; // تبدیل به ریال
        $callbackUrl = BASE_URL . '/wallet-charge.php?step=callback';
        $description = 'شارژ کیف پول کتابخانه';

        $sandbox = ZARINPAL_SANDBOX ? 'sandbox' : 'www';
        $apiUrl  = "https://{$sandbox}.zarinpal.com/pg/rest/WebGate/PaymentRequest.json";

        $postData = json_encode([
            'MerchantID'  => ZARINPAL_MERCHANT,
            'Amount'      => $amountRials,
            'CallbackURL' => $callbackUrl,
            'Description' => $description,
            'Email'       => Auth::user()['email'],
            'Mobile'      => Auth::user()['phone'] ?? '',
        ]);

        $ch = curl_init($apiUrl);
        curl_setopt_array($ch,[
            CURLOPT_USERAGENT      => 'ZarinPal/1.0',
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $postData,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_TIMEOUT        => 30,
        ]);
        $result = curl_exec($ch);
        curl_close($ch);

        if ($result) {
            $data = json_decode($result, true);
            if (isset($data['Status']) && $data['Status'] === 100) {
                // ذخیره مبلغ در session
                $_SESSION['pending_charge_amount'] = $amount;
                $authority = $data['Authority'];
                $payUrl = "https://{$sandbox}.zarinpal.com/pg/StartPay/{$authority}";
                redirect($payUrl);
            } else {
                $errors[] = 'خطا در اتصال به درگاه. کد: ' . ($data['Status']??'unknown');
            }
        } else {
            $errors[] = 'عدم اتصال به درگاه پرداخت. لطفاً بعداً تلاش کنید.';
        }
    }
}

// ---- مرحله ۲: بازگشت از درگاه ----
if ($step === 'callback') {
    $status    = $_GET['Status'] ?? '';
    $authority = $_GET['Authority'] ?? '';
    $amount    = (int)($_SESSION['pending_charge_amount'] ?? 0);

    if ($status === 'OK' && $authority && $amount > 0) {
        $amountRials = $amount * 10;
        $sandbox = ZARINPAL_SANDBOX ? 'sandbox' : 'www';
        $apiUrl  = "https://{$sandbox}.zarinpal.com/pg/rest/WebGate/PaymentVerification.json";

        $postData = json_encode([
            'MerchantID' => ZARINPAL_MERCHANT,
            'Authority'  => $authority,
            'Amount'     => $amountRials,
        ]);

        $ch = curl_init($apiUrl);
        curl_setopt_array($ch,[
            CURLOPT_USERAGENT      => 'ZarinPal/1.0',
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $postData,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_TIMEOUT        => 30,
        ]);
        $result = curl_exec($ch);
        curl_close($ch);

        if ($result) {
            $data = json_decode($result, true);
            if (in_array($data['Status'] ?? 0, [100, 101])) {
                // موفق
                $refId = $data['RefID'];
                Wallet::deposit($userId, $amount, 'deposit_gateway', 'شارژ آنلاین کیف پول', (string)$refId);
                unset($_SESSION['pending_charge_amount']);
                flash('success', "کیف پول با موفقیت شارژ شد. مبلغ: " . toman($amount) . " | کد پیگیری: " . $refId);
                redirect(BASE_URL.'/wallet.php');
            } else {
                $errors[] = 'تراکنش ناموفق یا قبلاً پردازش شده. کد: ' . ($data['Status']??'');
            }
        } else {
            $errors[] = 'خطا در تأیید پرداخت.';
        }
    } else {
        $errors[] = 'پرداخت لغو شد یا ناموفق بود.';
    }
}

$pageTitle = 'شارژ کیف پول';
require_once dirname(__DIR__) . '/src/views/shared/header.php';
require_once dirname(__DIR__) . '/src/views/shared/sidebar.php';
require_once dirname(__DIR__) . '/src/views/shared/topbar.php';
?>

<?php foreach ($errors as $err): ?><div class="alert alert-danger">❌ <?= e($err) ?></div><?php endforeach; ?>

<div style="max-width:460px;margin:0 auto">
  <div class="card">
    <div class="card-header"><div class="card-title">💳 شارژ آنلاین کیف پول</div></div>
    <div class="card-sm">
      <?php $bal = Auth::user()['wallet_balance']; ?>
      <div class="alert alert-info mb-2">💰 موجودی فعلی: <strong><?= toman((int)$bal) ?></strong></div>
      <form method="POST">
        <?= csrf_field() ?>
        <div class="form-group">
          <label class="form-label">مبلغ شارژ (تومان)</label>
          <input type="number" name="amount" class="form-control" placeholder="حداقل ۱۰,۰۰۰ تومان" min="10000" step="1000" required>
          <div class="form-hint">پرداخت از طریق درگاه امن ZarinPal انجام می‌شود.</div>
        </div>
        <button type="submit" class="btn btn-accent w-100">پرداخت آنلاین ›</button>
      </form>
    </div>
  </div>
</div>

<?php require_once dirname(__DIR__) . '/src/views/shared/footer.php'; ?>
