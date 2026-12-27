-- =====================================================
-- TSFlix PRODUCTION DATABASE (UNIFIED)
-- Deployment Date: March 2026
-- =====================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

-- -----------------------------------------------------
-- 1. USERS TABLE
-- -----------------------------------------------------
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
CREATE TABLE IF NOT EXISTS `transactions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `type` enum('credit','debit') NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `description` text NOT NULL,
  `reference_id` varchar(100) DEFAULT NULL,
  `service_type` varchar(50) DEFAULT 'OTT',
  `status` enum('pending','success','failed','cancelled') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user` (`user_id`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- 3. MOVIES TABLE
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `movies` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `video_url` varchar(500) DEFAULT NULL,
  `thumbnail_url` varchar(500) DEFAULT NULL,
  `genre` varchar(100) DEFAULT NULL,
  `release_year` int(4) DEFAULT 2026,
  `duration` varchar(50) DEFAULT NULL,
  `rating` decimal(3,1) DEFAULT 0.0,
  `status` enum('Active','Inactive','Coming Soon') DEFAULT 'Active',
  `featured` tinyint(1) DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_active` (`is_active`),
  KEY `idx_genre` (`genre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- 4. OTT PLANS TABLE
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `ott_plans` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `duration_days` int(11) NOT NULL,
  `features` text DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- 5. OTT SUBSCRIPTIONS TABLE
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `ott_subscriptions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `plan_id` int(11) NOT NULL,
  `status` enum('active','expired','cancelled','suspended') DEFAULT 'active',
  `amount_paid` decimal(10,2) DEFAULT 0.00,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user_ott` (`user_id`),
  KEY `idx_plan_ott` (`plan_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- 6. USER DASHBOARD SETTINGS TABLE
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `user_dashboard_settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `hero_title` text DEFAULT NULL,
  `hero_subtitle` text DEFAULT NULL,
  `stat_1_val` varchar(50) DEFAULT NULL,
  `stat_1_lbl` varchar(100) DEFAULT NULL,
  `features_json` json DEFAULT (JSON_ARRAY()),
  `cats_json` json DEFAULT (JSON_ARRAY()),
  `steps_json` json DEFAULT (JSON_ARRAY()),
  `referral_commission_rate` decimal(10,2) DEFAULT 0.00,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- 7. ANNOUNCEMENTS TABLE
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `announcements` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `content` text NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- 10. INSERT INITIAL DATA
-- -----------------------------------------------------

-- Default Admin (Password: password)
INSERT IGNORE INTO `users` (`id`, `username`, `email`, `password`, `role`, `full_name`, `balance`, `is_active`) VALUES
(1, 'admin', 'admin@tsflix.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'System Administrator', 0.00, 1);

-- Dashboard Settings
INSERT IGNORE INTO `user_dashboard_settings` (`id`, `hero_title`, `hero_subtitle`, `stat_1_val`, `stat_1_lbl`, `cats_json`, `referral_commission_rate`) VALUES
(1, '<h1><span class=\"ts\">TS</span><span class=\"flix\">Flix</span> — <span class=\"ts\">Stream</span><br>Without Limits</h1>', 'Sri Lanka\'s fastest-growing Tamil Cinema OTT platform. Movies, series, trailers & exclusive content — anytime, anywhere.', '5000+', 'Tamil Movies', '[{\"name\": \"Action\", \"emoji\": \"🔥\"}, {\"name\": \"Comedy\", \"emoji\": \"😂\"}, {\"name\": \"Drama\", \"emoji\": \"🎭\"}, {\"name\": \"Horror\", \"emoji\": \"👻\"}, {\"name\": \"Romance\", \"emoji\": \"❤️\"}, {\"name\": \"Thriller\", \"emoji\": \"🕵️\"}]', 50.00);

-- OTT Plans
INSERT IGNORE INTO `ott_plans` (`id`, `name`, `description`, `price`, `duration_days`, `features`, `is_active`) VALUES
(1, 'FREE PREVIEW', 'Limited selection movies', 0.00, 7, '[\"Limited Access\", \"SD Quality\"]', 1),
(2, 'BASIC PLAN', 'Standard access', 299.00, 30, '[\"HD Quality\", \"1 Device\"]', 1),
(3, 'PREMIUM PLAN', 'Ultimate experience', 599.00, 30, '[\"4K Quality\", \"4 Devices\"]', 1);

-- Sample Movie
INSERT IGNORE INTO `movies` (`id`, `title`, `description`, `video_url`, `thumbnail_url`, `genre`, `release_year`, `duration`, `rating`, `status`, `is_active`) VALUES
(1, 'Ratha Ruthra', 'Starring - RathanRaj, Jeen, Abinaya, Cherin, Danu.Chaaya...', 'https://www.youtube.com/watch?v=TbArzIBpi_o', 'https://img.youtube.com/vi/TbArzIBpi_o/maxresdefault.jpg', 'Horror', 2026, '2 min', 10.0, 'Active', 1);

COMMIT;
