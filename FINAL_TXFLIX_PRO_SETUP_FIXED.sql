-- =====================================================
-- TXFLIX PRO - FINAL UNIFIED DATABASE SETUP (CLEAN INSTALL)
-- Combined: Legacy User Data + New Platform Features
-- Date: May 09, 2026
-- =====================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+00:00";

-- -----------------------------------------------------
-- 1. USERS TABLE
-- -----------------------------------------------------
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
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
  `google_id` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`),
  UNIQUE KEY `referral_code` (`referral_code`),
  UNIQUE KEY `google_id` (`google_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `users` (`id`, `username`, `email`, `password`, `role`, `full_name`, `phone`, `balance`, `is_active`, `referral_code`, `created_at`) VALUES
(1, 'admin', 'admin@tsflix.com', '$2y$10$c6U4MrV25rO9cCOaXsjYguPhGDjsvzf38PdBIHJxEU/QwbPoqqhWq', 'admin', 'System Administrator', '', 0.00, 1, NULL, '2026-04-04 07:14:22'),
(2, 'thushi', 'thusi@mail.com', '$2y$10$kpVxQyF4YagBOZ7oOCcsaOC90pA2tVJHSp1unSOF3.E9DWZaL0Mam', 'member', 'thusi', '+94768820300', 0.00, 1, 'thushi', '2026-04-04 07:44:18'),
(3, 'thusi_2', 'thusi1@mail.com', '$2y$10$ojwX/3558ghw7u4.2MdU5OEDi2vWrCdO7kNzrC2h81QhkaehnBnt2', 'member', 'thusi', '+94751280200', 0.00, 1, 'thusi_2', '2026-04-04 08:48:42'),
(4, 'www.joemax1993@gmail.com', 'www.joemax1993@gmail.com', '$2y$10$yg.ot3/sfPXK8H1HlHjF4uwNX.EvhAW5hc15pKEcVPwafid0/WZ1a', 'member', 'Joseph', '+94742301203', 0.00, 1, 'www.joemax1993@gmail.com', '2026-04-05 14:31:49'),
(5, 'Krishigan', 'mkrishigan@gmail.com', '$2y$10$21O48E35IRZGcN4deB61oOz5aapkLeoTJBxn9iz.SvUGxxlfmBgmO', 'member', 'Mohan krishigan', '+94779881237', 0.00, 1, 'Krishigan', '2026-04-05 19:43:35'),
(6, 'priya01', 'samriky45@gmail.com', '$2y$10$SZhpEMN9xq7l3u5644jszeRJgOzp0BX2rdKWXYapj4AU/pD3rn756', 'publisher', 'punidha priya', '+947512825', 0.00, 1, 'priya01', '2026-04-07 08:08:17'),
(7, 'ankrishna', 'krfilmsp@gmail.com', '$2y$10$xeus.PpK2jUY5fqFWwG.gu7KjoHtsN/0kSrsxcC61g9L7JcBVWQY.', 'member', 'krishna', '+94753573647', 0.00, 1, 'ankrishna', '2026-04-07 08:26:21'),
(8, 'ankrishna01', 'krfilmsp1@gmail.com', '$2y$10$bFYKw3CYipjk7CCfi/BKyOyem.SNMOH5TkZYC8oTlOQKm9onF/hD.', 'publisher', 'krishnawarthan', '+94753573644', 0.00, 1, 'ankrishna01', '2026-04-07 08:28:15'),
(9, 'Sanathanan', 'psanathanan@yahoo.cpm', '$2y$10$ZIpYCw8w7y4Crh3kaY63Tem3s.d8uVKodwQDjfnqofxAEKULn3zeC', 'publisher', 'Sanathanan', '+94763598404', 0.00, 1, 'Sanathanan', '2026-04-08 05:33:31'),
(10, 'moviebuddy', 'moviebuddy116@gmail.com', '$2y$10$JR9EsN3v9Z.rL/bMygErA.490zqrRe1HdGSeRTOL2/AckO3YKDkui', 'member', 'movie buddy', '+94772224356', 0.00, 1, 'moviebuddy', '2026-04-10 01:46:17'),
(11, 'udara1', 'kaveeshaudara600@gmail.com', '$2y$10$l8TRTd1ROPKYpioTAGcg.O2k/aBOI4DHGGWwvN5DbvJwbjXq3asyK', 'member', 'kaveesha', '+94751865102', 0.00, 1, 'udara1', '2026-04-15 08:56:13'),
(12, 'vktharshi', 'vktharshi@mail.com', '$2y$10$ZtTcjAfzlbj7nNBL5QZ43.yl20CLT6CU6IlcAJwMXRAgt9BS5Gs6u', 'member', 'V.K Tharshi', '+94773910786', 0.00, 1, 'vktharshi', '2026-04-21 14:05:45'),
(13, 'S.a.b_11', 'saybezaf@gmail.com', '$2y$10$vfaoc6YvgQ438B1blA.qguJWEkXwM9dWxNhB835WBKl7dWXroTPsC', 'member', 'Saybe', '+94597198934', 0.00, 1, 'S.a.b_11', '2026-04-21 18:38:25');

-- -----------------------------------------------------
-- 2. MOVIES TABLE
-- -----------------------------------------------------
DROP TABLE IF EXISTS `movies`;
CREATE TABLE `movies` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `video_url` varchar(500) DEFAULT NULL,
  `trailer_url` varchar(500) DEFAULT NULL,
  `bunny_video_id` varchar(100) DEFAULT NULL,
  `thumbnail_url` varchar(500) DEFAULT NULL,
  `genre` varchar(100) DEFAULT NULL,
  `category` varchar(100) DEFAULT 'TSFlix Originals',
  `release_year` int(4) DEFAULT 2026,
  `rating` decimal(3,1) DEFAULT 0.0,
  `price` decimal(10,2) DEFAULT 0.00,
  `usd_price` decimal(10,2) DEFAULT 0.00,
  `status` enum('Active','Inactive','Coming Soon','Pending') DEFAULT 'Active',
  `featured` tinyint(1) DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `is_free_preview` tinyint(1) DEFAULT 0,
  `is_prebooking` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `movies` (`id`, `title`, `description`, `trailer_url`, `thumbnail_url`, `genre`, `category`, `price`, `usd_price`, `status`, `is_active`) VALUES
(2, 'Mouna Mozhi', 'An uneducated village girl moving from her village to the city to improve her life style.', 'https://vz-7f254706-3da.b-cdn.net/5545dced-d082-4743-9c46-66d561897b1c/playlist.m3u8', 'https://www.image2url.com/r2/default/images/1776152656725-ba914509-656c-4b5d-9f02-d5a558d8f438.jpg', 'Drama', 'Independent Cinema', 1000.00, 3.00, 'Active', 1),
(3, 'VIZHIPPUNARVU (AWARENESS)', 'Vizhppunarvu (Awareness) is a Tamil short film inspired by a true incident.', 'https://www.youtube.com/watch?v=phm63Z0zQ9I', 'https://image2url.com/r2/default/images/1775418829082-46928160-5e87-452f-881c-fb5f036c2d53.blob', 'Awareness', 'TSFlix Originals', 0.00, 0.00, 'Active', 1);

-- -----------------------------------------------------
-- 3. VIRTUAL CARDS TABLE
-- -----------------------------------------------------
DROP TABLE IF EXISTS `virtual_cards`;
CREATE TABLE `virtual_cards` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `pin` varchar(20) NOT NULL,
  `plan_id` int(11) NOT NULL,
  `status` enum('available','used','expired') DEFAULT 'available',
  `used_by` int(11) DEFAULT NULL,
  `used_at` datetime DEFAULT NULL,
  `expires_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pin` (`pin`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- 4. OTT PLANS TABLE
-- -----------------------------------------------------
DROP TABLE IF EXISTS `ott_plans`;
CREATE TABLE `ott_plans` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `usd_price` decimal(10,2) DEFAULT 0.00,
  `duration_days` int(11) NOT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `ott_plans` (`id`, `name`, `price`, `duration_days`, `is_active`) VALUES
(1, 'FREE PREVIEW', 0.00, 7, 1),
(2, 'BASIC PLAN', 1000.00, 30, 1),
(3, 'PREMIUM PLAN', 3000.00, 30, 1);

-- -----------------------------------------------------
-- 5. SETTINGS & OTHER TABLES
-- -----------------------------------------------------
DROP TABLE IF EXISTS `user_dashboard_settings`;
CREATE TABLE `user_dashboard_settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `hero_title` text DEFAULT NULL,
  `hero_subtitle` text DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `user_dashboard_settings` (`id`, `hero_title`, `hero_subtitle`) VALUES
(1, '<h1><span class=\"ts\">TS</span><span class=\"flix\">Flix</span> — <span class=\"ts\">Stream</span><br>Without Limits</h1>', 'Sri Lanka\'s fastest-growing Tamil Cinema OTT platform.');

DROP TABLE IF EXISTS `ott_subscriptions`;
CREATE TABLE `ott_subscriptions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `plan_id` int(11) NOT NULL,
  `status` enum('active','expired','cancelled') DEFAULT 'active',
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `transactions`;
CREATE TABLE `transactions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `type` enum('credit','debit') NOT NULL,
  `service_type` varchar(50) DEFAULT 'OTT',
  `status` enum('pending','success','failed') DEFAULT 'success',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

COMMIT;
