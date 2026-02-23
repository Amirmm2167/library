# 📚 کتابخانه آنلاین — راهنمای نصب

## پیش‌نیازها
- PHP 8.1+
- MySQL 8.0+ یا MariaDB 10.5+
- Apache / Nginx با mod_rewrite
- Extension های PHP: `pdo_mysql`, `curl`, `mbstring`, `gd`

---

## نصب سریع

### ۱. قرار دادن فایل‌ها
پوشه `library/` را در `htdocs` یا `www` سرور قرار دهید.

### ۲. ایجاد دیتابیس
```sql
mysql -u root -p < database/schema.sql
```

### ۳. تنظیم config
فایل `src/core/config.php` را ویرایش کنید:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'library_db');
define('DB_USER', 'your_user');
define('DB_PASS', 'your_password');
define('BASE_URL', 'http://localhost/library/public');
```

### ۴. فونت پینار
فونت‌ها را در پوشه `assets/fonts/` قرار دهید:

```
assets/fonts/
├── PINAR-BLACK.TTF
├── PINAR-BLACK.woff2
├── PINAR-BOLD.TTF
├── PINAR-BOLD.woff2
├── PINAR-EXTRABOLD.TTF
├── PINAR-EXTRABOLD.woff2
├── PINAR-LIGHT.TTF
├── PINAR-LIGHT.woff2
├── PINAR-MEDIUM.TTF
├── PINAR-MEDIUM.woff2
├── PINAR-REGULAR.TTF
├── PINAR-REGULAR.woff2
├── PINAR-SEMIBOLD.TTF
└── PINAR-SEMIBOLD.woff2
```

اگر فقط TTF دارید، سیستم TTF را استفاده می‌کند — هر دو format در CSS تعریف شده‌اند.

### ۵. تنظیم مجوزها
```bash
chmod 755 uploads/covers
chmod 644 assets/css/main.css
```

### ۶. ورود ادمین پیش‌فرض
- ایمیل: `admin@library.ir`
- رمز: `admin1234`

> ⚠️ حتماً بعد از ورود اول، رمز را تغییر دهید!

---

## ساختار پروژه

```
library/
├── bootstrap.php          ← autoloader
├── database/
│   └── schema.sql         ← schema کامل
├── src/
│   ├── core/
│   │   ├── config.php     ← تنظیمات
│   │   ├── Database.php   ← wrapper PDO
│   │   └── Auth.php       ← session و auth
│   ├── models/
│   │   ├── Book.php
│   │   ├── Loan.php
│   │   ├── Reservation.php
│   │   ├── User.php
│   │   └── Wallet.php
│   ├── helpers/
│   │   └── functions.php  ← توابع کمکی
│   └── views/shared/      ← header/sidebar/footer
├── public/                ← صفحات عمومی
│   ├── index.php          ← داشبورد
│   ├── books.php          ← کاتالوگ
│   ├── book.php           ← جزئیات کتاب
│   ├── login.php
│   ├── register.php
│   ├── logout.php
│   ├── wallet.php
│   ├── wallet-charge.php  ← ZarinPal
│   ├── my-loans.php
│   ├── my-reservations.php
│   ├── bookshelf.php
│   ├── profile.php
│   └── admin/
│       ├── books.php      ← مدیریت کتاب‌ها
│       ├── loans.php      ← مدیریت امانت‌ها
│       ├── users.php      ← مدیریت کاربران
│       ├── reservations.php
│       ├── wallet.php
│       └── reports.php    ← گزارشات
├── assets/
│   ├── css/main.css
│   ├── js/app.js
│   ├── fonts/             ← اینجا فونت پینار را بگذارید
│   └── img/
└── uploads/
    └── covers/            ← تصاویر جلد کتاب‌ها
```

---

## ویژگی‌های اصلی پیاده‌سازی شده

### ✅ کامل شده
- سه مدل امانت (روزانه، دوره‌ای، خرید دائم) با قیمت‌گذاری per-session
- سیستم کیف پول کامل با تاریخچه تراکنش
- شارژ دستی توسط ادمین + درگاه ZarinPal
- رزرو کتاب با صف FIFO
- جریمه دیرکرد خودکار
- بخشودگی جریمه توسط ادمین
- قفسه شخصی (خوانده‌ام / در حال خواندن / می‌خواهم بخوانم)
- امتیازدهی و یادداشت برای کتاب‌ها
- داشبورد ادمین با گزارشات کامل
- مدیریت کامل کتاب‌ها (CRUD + تصویر جلد)
- مدیریت کاربران + شارژ کیف پول
- رابط کاربری RTL کامل با فونت پینار
- طراحی واکنش‌گرا (موبایل)

### 🔜 توسعه‌های بعدی
- ارسال SMS/ایمیل واقعی (نیاز به SDK)
- PWA + Service Worker
- Auto-fill ISBN از Open Library API
- Import/Export Excel
- اسکن بارکد موبایل
- جستجوی Elasticsearch

---

## امنیت

- همه form ها CSRF token دارند
- رمز عبور با bcrypt hash شده
- ورودی‌ها با PDO Prepared Statements sanitize می‌شوند
- XSS Protection با `htmlspecialchars`
- Session Regeneration در ورود

---

## درگاه پرداخت ZarinPal

در حالت Sandbox (پیش‌فرض) نیاز به merchant واقعی ندارید.
برای تولید:
1. در zarinpal.com ثبت‌نام کنید
2. Merchant ID را در `config.php` وارد کنید
3. `ZARINPAL_SANDBOX` را به `false` تغییر دهید
