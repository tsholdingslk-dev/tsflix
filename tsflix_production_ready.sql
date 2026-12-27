-- =====================================================
-- TSFlix UNIFIED PRODUCTION DATABASE (FINAL RELEASE - VERIFIED)
-- Generated: April 2026
-- Includes: Pre-booking, PayPal, Referral Rewards, Announcements, Trailers & Reviews
-- =====================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+00:00";

-- -----------------------------------------------------
-- 1. USERS TABLE
-- -----------------------------------------------------
DROP TABLE IF EXISTS `users`;
CREATE TABLE IF NOT EXISTS `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL UNIQUE,
  `email` varchar(100) NOT NULL UNIQUE,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','user','free_user','publisher','member') NOT NULL DEFAULT 'member',
  `full_name` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `balance` decimal(10,2) NOT NULL DEFAULT 0.00,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `referred_by` int(11) DEFAULT NULL,
  `referral_code` varchar(50) DEFAULT NULL UNIQUE,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_role` (`role`),
  KEY `idx_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- 2. TRANSACTIONS TABLE
-- -----------------------------------------------------
DROP TABLE IF EXISTS `transactions`;
CREATE TABLE IF NOT EXISTS `transactions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `content_id` int(11) DEFAULT NULL,
  `type` enum('credit','debit') NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `description` text NOT NULL,
  `reference_id` varchar(100) DEFAULT NULL,
  `merchant_ref` varchar(255) DEFAULT NULL,
  `service_type` varchar(50) DEFAULT 'OTT',
  `status` enum('pending','success','failed','cancelled') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user` (`user_id`),
  KEY `idx_status` (`status`),
  KEY `idx_content` (`content_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- 3. MOVIES TABLE
-- -----------------------------------------------------
DROP TABLE IF EXISTS `movies`;
CREATE TABLE IF NOT EXISTS `movies` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `video_url` varchar(500) DEFAULT NULL,
  `trailer_url` varchar(500) DEFAULT NULL,
  `bunny_video_id` varchar(100) DEFAULT NULL COMMENT 'Bunny.net Stream GUID',
  `thumbnail_url` varchar(500) DEFAULT NULL,
  `genre` varchar(100) DEFAULT NULL,
  `release_year` int(4) DEFAULT 2026,
  `duration` varchar(50) DEFAULT NULL,
  `rating` decimal(3,1) DEFAULT 0.0,
  `price` decimal(10,2) DEFAULT 0.00,
  `usd_price` decimal(10,2) DEFAULT 0.00,
  `status` enum('Active','Inactive','Coming Soon','Pending','Rejected') DEFAULT 'Active',
  `featured` tinyint(1) DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `is_free_preview` tinyint(1) DEFAULT 0,
  `is_prebooking` tinyint(1) DEFAULT 0,
  `prebooking_discount` decimal(10,2) DEFAULT 0.00,
  `prebooking_release_date` date DEFAULT NULL,
  `publisher_id` int(11) DEFAULT NULL,
  `views` int(11) DEFAULT 0,
  `sales_count` int(11) DEFAULT 0,
  `total_revenue` decimal(10,2) DEFAULT 0.00,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- 4. MOVIE REVIEWS TABLE
-- -----------------------------------------------------
DROP TABLE IF EXISTS `movie_reviews`;
CREATE TABLE IF NOT EXISTS `movie_reviews` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `movie_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `rating` int(1) NOT NULL,
  `comment` text DEFAULT NULL,
  `status` enum('pending','approved','rejected') DEFAULT 'approved',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_movie` (`movie_id`),
  KEY `idx_user_review` (`user_id`),
  KEY `idx_status_review` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- 5. OTT PLANS TABLE
-- -----------------------------------------------------
DROP TABLE IF EXISTS `ott_plans`;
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
-- 6. OTT SUBSCRIPTIONS TABLE
-- -----------------------------------------------------
DROP TABLE IF EXISTS `ott_subscriptions`;
CREATE TABLE IF NOT EXISTS `ott_subscriptions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `plan_id` int(11) NOT NULL,
  `transaction_id` varchar(255) DEFAULT NULL,
  `payment_status` varchar(50) DEFAULT 'pending',
  `payment_method` varchar(50) DEFAULT NULL,
  `status` enum('active', 'expired', 'cancelled', 'suspended') DEFAULT 'active',
  `amount_paid` decimal(10,2) DEFAULT 0.00,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- 7. USER DASHBOARD SETTINGS TABLE
-- -----------------------------------------------------
DROP TABLE IF EXISTS `user_dashboard_settings`;
CREATE TABLE IF NOT EXISTS `user_dashboard_settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `hero_title` text DEFAULT NULL,
  `hero_subtitle` text DEFAULT NULL,
  `hero_badge_text` varchar(255) DEFAULT 'Welcome to TSFlix',
  `stat_1_val` varchar(50) DEFAULT NULL,
  `stat_1_lbl` varchar(100) DEFAULT NULL,
  `stat_2_val` varchar(50) DEFAULT 'HD',
  `stat_2_lbl` varchar(100) DEFAULT 'Crystal Clear Quality',
  `stat_3_val` varchar(50) DEFAULT '24/7',
  `stat_3_lbl` varchar(100) DEFAULT 'Streaming Available',
  `stat_4_val` varchar(50) DEFAULT 'LKR 0',
  `stat_4_lbl` varchar(100) DEFAULT 'Free Preview',
  `features_title` varchar(255) DEFAULT 'Everything You Love About Tamil Cinema',
  `features_subtitle` text DEFAULT NULL,
  `cats_title` varchar(255) DEFAULT 'Pick Your Mood',
  `cats_subtitle` text DEFAULT NULL,
  `steps_title` varchar(255) DEFAULT 'Start Streaming in 3 Easy Steps',
  `features_json` json DEFAULT NULL,
  `cats_json` json DEFAULT NULL,
  `steps_json` json DEFAULT NULL,
  `referral_commission_rate` decimal(10,2) DEFAULT 50.00,
  `hero_slider_json` json DEFAULT NULL,
  `promo_title` varchar(255) DEFAULT 'Featured Promotions',
  `promo_subtitle` text DEFAULT NULL,
  `promo_slider_json` json DEFAULT NULL,
  `rental_duration_days` int(11) DEFAULT 7,
  `enable_add_funds` tinyint(1) DEFAULT 1,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- 8. MOVIE RENTALS TABLE
-- -----------------------------------------------------
DROP TABLE IF EXISTS `movie_rentals`;
CREATE TABLE IF NOT EXISTS `movie_rentals` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `movie_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `status` enum('active','expired') NOT NULL DEFAULT 'active',
  `expiry_date` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- 9. WITHDRAWALS TABLE
-- -----------------------------------------------------
DROP TABLE IF EXISTS `withdrawals`;
CREATE TABLE IF NOT EXISTS `withdrawals` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `bank_name` varchar(255) NOT NULL,
  `account_number` varchar(100) NOT NULL,
  `account_holder_name` varchar(255) NOT NULL,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `admin_note` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- 10. ANNOUNCEMENTS TABLE
-- -----------------------------------------------------
DROP TABLE IF EXISTS `announcements`;
CREATE TABLE IF NOT EXISTS `announcements` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `type` enum('info', 'warning', 'success', 'danger', 'promotion') DEFAULT 'info',
  `priority` enum('low', 'medium', 'high', 'critical') DEFAULT 'medium',
  `target_roles` varchar(255) DEFAULT '',
  `start_date` datetime DEFAULT NULL,
  `end_date` datetime DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- 11. INSERT INITIAL DATA
-- -----------------------------------------------------

-- Default Admin (Password: password)
INSERT IGNORE INTO `users` (`id`, `username`, `email`, `password`, `role`, `full_name`, `balance`, `is_active`) VALUES
(1, 'admin', 'admin@tsflix.com', '$2y$10$XyQ463Q0RxXKw0o/M1bW.etxbgMol.WVEzosit633lX.m1cFNES8y', 'admin', 'System Administrator', 0.00, 1);

-- Dashboard Settings
INSERT IGNORE INTO `user_dashboard_settings` (`id`, `hero_title`, `hero_subtitle`, `hero_badge_text`, `stat_1_val`, `stat_1_lbl`, `stat_2_val`, `stat_2_lbl`, `stat_3_val`, `stat_3_lbl`, `stat_4_val`, `stat_4_lbl`, `features_title`, `features_subtitle`, `cats_title`, `cats_subtitle`, `steps_title`, `referral_commission_rate`, `rental_duration_days`, `enable_add_funds`) VALUES
(1, '<h1><span class=\"ts\">TS</span><span class=\"flix\">Flix</span> — <span class=\"ts\">Stream</span><br>Without Limits</h1>', 'Sri Lanka\'s fastest-growing Tamil Cinema OTT platform. Movies, series, trailers & exclusive content — anytime, anywhere.', 'Welcome to TSFlix', '5000+', 'Tamil Movies', 'HD', 'Crystal Clear Quality', '24/7', 'Streaming Available', 'LKR 0', 'Free Preview', 'Everything You Love About Tamil Cinema', 'Experience movies the way they were meant to be.', 'Pick Your Mood', 'Every genre, every emotion.', 'Start Streaming in 3 Easy Steps', 50.00, 7, 1);

-- OTT Plans
INSERT IGNORE INTO `ott_plans` (`id`, `name`, `description`, `price`, `usd_price`, `duration_days`, `features`, `is_active`) VALUES
(1, 'FREE PREVIEW', 'Limited selection movies', 0.00, 0.00, 7, '[\"Limited Access\", \"SD Quality\"]', 1),
(2, 'BASIC PLAN', 'Standard access', 299.00, 1.00, 30, '[\"HD Quality\", \"1 Device\"]', 1),
(3, 'PREMIUM PLAN', 'Ultimate experience', 599.00, 2.00, 30, '[\"4K Quality\", \"4 Devices\"]', 1);

-- Sample Movie with Trailer
INSERT IGNORE INTO `movies` (`id`, `title`, `description`, `genre`, `release_year`, `duration`, `rating`, `price`, `usd_price`, `thumbnail_url`, `trailer_url`, `status`, `featured`) VALUES
(1, 'Jan Nayagan', 'A powerful political drama unfolding in the heart of Sri Lanka.', 'Drama', 2024, '2h 15m', 4.8, 800.00, 2.50, 'https://raw.githubusercontent.com/tsflix/assets/main/jan-nayagan.jpg', 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'Active', 1);

-- Sample Reviews
INSERT IGNORE INTO `movie_reviews` (`movie_id`, `user_id`, `rating`, `comment`) VALUES
(1, 1, 5, 'Absolutely stunning cinematography and storytelling! A must-watch for every Tamil cinema fan.');

COMMIT;
SET AUTOCOMMIT = 1;
