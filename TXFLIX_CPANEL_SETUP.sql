-- =====================================================
-- TXFLIX PRODUCTION DATABASE SETUP (CPANEL COMPATIBLE)
-- Generated for: TXFLIX.NET
-- Includes: User Auth, Movies, Rentals, OTT Plans, Virtual Cards, Settings
-- =====================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+00:00";

-- -----------------------------------------------------
-- 1. USERS TABLE
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','user','free_user','publisher','member') NOT NULL DEFAULT 'member',
  `full_name` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `balance` decimal(10,2) NOT NULL DEFAULT 0.00,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `referred_by` int(11) DEFAULT NULL,
  `referral_code` varchar(50) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`),
  UNIQUE KEY `referral_code` (`referral_code`),
  KEY `idx_role` (`role`),
  KEY `idx_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- 2. OTT PLANS TABLE
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `ott_plans` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `usd_price` decimal(10,2) DEFAULT 0.00,
  `duration_days` int(11) NOT NULL,
  `features` text DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- 3. MOVIES TABLE
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `movies` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `category` varchar(100) DEFAULT 'Movie',
  `genre` varchar(100) DEFAULT NULL,
  `release_year` int(4) DEFAULT 2026,
  `video_url` varchar(500) DEFAULT NULL,
  `trailer_url` varchar(500) DEFAULT NULL,
  `thumbnail_url` varchar(500) DEFAULT NULL,
  `rating` decimal(3,1) DEFAULT 0.0,
  `price` decimal(10,2) DEFAULT 0.00,
  `status` enum('Active','Inactive','Coming Soon','Pending') DEFAULT 'Active',
  `featured` tinyint(1) DEFAULT 0,
  `is_free_preview` tinyint(1) DEFAULT 0,
  `is_prebooking` tinyint(1) DEFAULT 0,
  `publisher_id` int(11) DEFAULT NULL,
  `views` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- 4. VIRTUAL CARDS TABLE
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `virtual_cards` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `pin` varchar(20) NOT NULL,
  `plan_id` int(11) NOT NULL,
  `status` enum('available','used','expired') DEFAULT 'available',
  `used_by` int(11) DEFAULT NULL,
  `used_at` datetime DEFAULT NULL,
  `expires_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pin` (`pin`),
  KEY `status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- 5. OTT SUBSCRIPTIONS TABLE
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `ott_subscriptions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `plan_id` int(11) NOT NULL,
  `transaction_id` varchar(255) DEFAULT NULL,
  `payment_status` varchar(50) DEFAULT 'paid',
  `status` enum('active','expired','cancelled') DEFAULT 'active',
  `amount_paid` decimal(10,2) DEFAULT 0.00,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- 6. TRANSACTIONS TABLE
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `transactions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `type` enum('credit','debit') NOT NULL,
  `service_type` varchar(50) DEFAULT 'OTT',
  `description` text DEFAULT NULL,
  `status` enum('pending','success','failed') DEFAULT 'success',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- 7. SETTINGS TABLE
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `user_dashboard_settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `hero_title` text DEFAULT NULL,
  `hero_subtitle` text DEFAULT NULL,
  `hero_badge_text` varchar(255) DEFAULT 'Premium OTT Experience',
  `referral_commission_rate` decimal(10,2) DEFAULT 50.00,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- INITIAL DATA
-- -----------------------------------------------------

-- Default Admin (Pass: admin123) - You should change this after login
INSERT IGNORE INTO `users` (`id`, `username`, `email`, `password`, `role`, `full_name`, `is_active`) VALUES
(1, 'admin', 'admin@txflix.net', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'TXFlix Admin', 1);

-- Default OTT Plans
INSERT IGNORE INTO `ott_plans` (`id`, `name`, `price`, `duration_days`, `is_active`) VALUES
(1, 'FREE PREVIEW', 0.00, 7, 1),
(2, 'BASIC PLAN', 1000.00, 30, 1),
(3, 'PREMIUM PLAN', 2000.00, 30, 1);

-- Default Settings
INSERT IGNORE INTO `user_dashboard_settings` (`id`, `hero_title`, `hero_subtitle`) VALUES
(1, '<h1><span class=\"ts\">TX</span><span class=\"flix\">Flix</span> — <span class=\"ts\">Stream</span><br>Without Limits</h1>', 'Sri Lanka\'s premium Tamil Cinema platform.');

COMMIT;
