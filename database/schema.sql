-- ================================================================
-- کتابخانه آنلاین — Schema دیتابیس
-- ================================================================

SET NAMES utf8mb4;
SET time_zone = '+03:30';

CREATE DATABASE IF NOT EXISTS `library_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_persian_ci;

USE `library_db`;

-- ----------------------------------------------------------------
-- کاربران
-- ----------------------------------------------------------------
CREATE TABLE `users` (
  `id`            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name`          VARCHAR(100) NOT NULL,
  `email`         VARCHAR(150) NOT NULL UNIQUE,
  `phone`         VARCHAR(15) DEFAULT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role`          ENUM('admin','member') NOT NULL DEFAULT 'member',
  `avatar`        VARCHAR(255) DEFAULT NULL,
  `is_active`     TINYINT(1) NOT NULL DEFAULT 1,
  `wallet_balance` DECIMAL(12,0) NOT NULL DEFAULT 0,
  `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_persian_ci;

-- ----------------------------------------------------------------
-- دسته‌بندی‌ها
-- ----------------------------------------------------------------
CREATE TABLE `categories` (
  `id`      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name`    VARCHAR(100) NOT NULL,
  `slug`    VARCHAR(100) NOT NULL UNIQUE,
  `icon`    VARCHAR(50) DEFAULT '📚'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_persian_ci;

-- ----------------------------------------------------------------
-- کتاب‌ها
-- ----------------------------------------------------------------
CREATE TABLE `books` (
  `id`            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `title`         VARCHAR(255) NOT NULL,
  `author`        VARCHAR(255) NOT NULL,
  `publisher`     VARCHAR(255) DEFAULT NULL,
  `isbn`          VARCHAR(20) DEFAULT NULL UNIQUE,
  `year`          YEAR DEFAULT NULL,
  `description`   TEXT DEFAULT NULL,
  `cover_image`   VARCHAR(255) DEFAULT NULL,
  `category_id`   INT UNSIGNED DEFAULT NULL,
  `total_copies`  INT UNSIGNED NOT NULL DEFAULT 1,
  `available_copies` INT UNSIGNED NOT NULL DEFAULT 1,
  `buy_price`     DECIMAL(12,0) DEFAULT NULL COMMENT 'قیمت خرید دائم',
  `status`        ENUM('active','retired') NOT NULL DEFAULT 'active',
  `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_persian_ci;

-- ----------------------------------------------------------------
-- امانت‌ها
-- ----------------------------------------------------------------
CREATE TABLE `loans` (
  `id`              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `book_id`         INT UNSIGNED NOT NULL,
  `user_id`         INT UNSIGNED NOT NULL,
  `admin_id`        INT UNSIGNED NOT NULL COMMENT 'ادمین ثبت‌کننده',
  `loan_type`       ENUM('daily','period','permanent') NOT NULL,
  `daily_rate`      DECIMAL(12,0) DEFAULT NULL COMMENT 'نرخ روزانه (تومان)',
  `period_price`    DECIMAL(12,0) DEFAULT NULL COMMENT 'مبلغ دوره‌ای',
  `period_days`     INT UNSIGNED DEFAULT NULL COMMENT 'تعداد روز',
  `buy_price`       DECIMAL(12,0) DEFAULT NULL COMMENT 'مبلغ خرید دائم',
  `amount_paid`     DECIMAL(12,0) NOT NULL DEFAULT 0,
  `due_date`        DATE DEFAULT NULL,
  `returned_at`     DATETIME DEFAULT NULL,
  `returned_to_lib` TINYINT(1) DEFAULT NULL COMMENT 'برای خرید دائم: آیا برگشت داده شد؟',
  `fine_amount`     DECIMAL(12,0) NOT NULL DEFAULT 0,
  `fine_waived`     TINYINT(1) NOT NULL DEFAULT 0,
  `status`          ENUM('active','returned','overdue','purchased') NOT NULL DEFAULT 'active',
  `notes`           TEXT DEFAULT NULL,
  `created_at`      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`book_id`) REFERENCES `books`(`id`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`),
  FOREIGN KEY (`admin_id`) REFERENCES `users`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_persian_ci;

-- ----------------------------------------------------------------
-- رزروها
-- ----------------------------------------------------------------
CREATE TABLE `reservations` (
  `id`         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `book_id`    INT UNSIGNED NOT NULL,
  `user_id`    INT UNSIGNED NOT NULL,
  `status`     ENUM('pending','notified','fulfilled','cancelled','expired') NOT NULL DEFAULT 'pending',
  `notified_at` DATETIME DEFAULT NULL,
  `expires_at` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`book_id`) REFERENCES `books`(`id`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_persian_ci;

-- ----------------------------------------------------------------
-- تراکنش‌های کیف پول
-- ----------------------------------------------------------------
CREATE TABLE `wallet_transactions` (
  `id`          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id`     INT UNSIGNED NOT NULL,
  `amount`      DECIMAL(12,0) NOT NULL COMMENT 'مثبت=واریز، منفی=برداشت',
  `type`        ENUM('deposit_admin','deposit_gateway','loan_charge','fine','refund') NOT NULL,
  `reference`   VARCHAR(100) DEFAULT NULL COMMENT 'کد پیگیری درگاه',
  `loan_id`     INT UNSIGNED DEFAULT NULL,
  `description` VARCHAR(255) DEFAULT NULL,
  `balance_after` DECIMAL(12,0) NOT NULL,
  `created_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`),
  FOREIGN KEY (`loan_id`) REFERENCES `loans`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_persian_ci;

-- ----------------------------------------------------------------
-- قفسه شخصی
-- ----------------------------------------------------------------
CREATE TABLE `user_bookshelves` (
  `id`      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `book_id` INT UNSIGNED NOT NULL,
  `shelf`   ENUM('read','reading','want') NOT NULL DEFAULT 'want',
  `rating`  TINYINT UNSIGNED DEFAULT NULL COMMENT '1-5',
  `note`    TEXT DEFAULT NULL,
  `added_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `user_book` (`user_id`,`book_id`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`),
  FOREIGN KEY (`book_id`) REFERENCES `books`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_persian_ci;

-- ----------------------------------------------------------------
-- داده‌های اولیه
-- ----------------------------------------------------------------
INSERT INTO `categories` (`name`,`slug`,`icon`) VALUES
('رمان','novel','📖'),
('علمی تخیلی','sci-fi','🚀'),
('تاریخ','history','🏛️'),
('علوم','science','🔬'),
('فلسفه','philosophy','💭'),
('کودک و نوجوان','kids','🧸'),
('هنر','art','🎨'),
('اقتصاد','economy','📊');