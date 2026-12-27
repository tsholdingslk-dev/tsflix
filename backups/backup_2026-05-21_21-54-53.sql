-- TSFlix Database Backup
-- Generated: 2026-05-21 21:54:53

DROP TABLE IF EXISTS `announcements`;
CREATE TABLE `announcements` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `type` enum('info','warning','success','danger','promotion') DEFAULT 'info',
  `priority` enum('low','medium','high','critical') DEFAULT 'medium',
  `target_roles` varchar(255) DEFAULT '',
  `start_date` datetime DEFAULT NULL,
  `end_date` datetime DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;



DROP TABLE IF EXISTS `backend_config`;
CREATE TABLE `backend_config` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `app_name` varchar(255) DEFAULT 'Tsflix',
  `app_version` varchar(50) DEFAULT '1.0.0',
  `maintenance_mode` tinyint(1) DEFAULT 0,
  `debug_mode` tinyint(1) DEFAULT 0,
  `max_file_size` int(11) DEFAULT 10485760,
  `session_timeout` int(11) DEFAULT 3600,
  `email_from` varchar(255) DEFAULT 'noreply@tsflix.com',
  `smtp_host` varchar(255) DEFAULT '',
  `smtp_port` int(11) DEFAULT 587,
  `smtp_username` varchar(255) DEFAULT '',
  `smtp_password` varchar(255) DEFAULT '',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `backend_config` VALUES("1","TSFlix OTT","1.1.0","0","0","10485760","3600","noreply@tsflix.com","","587","","","2026-04-03 18:37:46","2026-04-03 18:37:46");


DROP TABLE IF EXISTS `frontend_content`;
CREATE TABLE `frontend_content` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `homepage_title` varchar(255) DEFAULT 'Tsflix',
  `homepage_subtitle` varchar(255) DEFAULT 'Your Complete Digital Lifestyle Platform',
  `homepage_description` text DEFAULT NULL,
  `footer_text` text DEFAULT NULL,
  `contact_email` varchar(255) DEFAULT 'support@tsflix.com',
  `contact_phone` varchar(50) DEFAULT '+94 77 123 4567',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `frontend_content` VALUES("1","Tsflix","Your Complete Digital Lifestyle Platform","","� 2026 TSFlix. All Rights Reserved.","tsholdingslk@gmail.com","+94 759189329","2026-04-03 18:37:46","2026-04-06 16:12:08");


DROP TABLE IF EXISTS `movie_rentals`;
CREATE TABLE `movie_rentals` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `movie_id` int(11) NOT NULL,
  `transaction_id` int(11) DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL,
  `views_limit` int(11) DEFAULT NULL,
  `views_count` int(11) DEFAULT 0,
  `status` enum('active','expired') NOT NULL DEFAULT 'active',
  `expiry_date` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `movie_rentals` VALUES("1","3","2","7","1000.00",NULL,"1","active","2026-05-11 03:58:57","2026-05-09 03:58:57");


DROP TABLE IF EXISTS `movie_reviews`;
CREATE TABLE `movie_reviews` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `movie_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `rating` int(1) NOT NULL,
  `comment` text DEFAULT NULL,
  `status` enum('pending','approved','rejected') DEFAULT 'approved',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_movie` (`movie_id`),
  KEY `idx_user_review` (`user_id`),
  KEY `idx_status_review` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `movie_reviews` VALUES("1","1","1","5","Absolutely stunning cinematography and storytelling! A must-watch for every Tamil cinema fan.","approved","2026-04-04 12:44:22");


DROP TABLE IF EXISTS `movies`;
CREATE TABLE `movies` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `video_url` varchar(500) DEFAULT NULL,
  `trailer_url` varchar(500) DEFAULT NULL,
  `bunny_video_id` varchar(100) DEFAULT NULL COMMENT 'Bunny.net Stream GUID',
  `thumbnail_url` varchar(500) DEFAULT NULL,
  `genre` varchar(100) DEFAULT NULL,
  `category` varchar(100) DEFAULT 'TSFlix Originals',
  `sub_genre` varchar(100) DEFAULT NULL,
  `language` varchar(100) DEFAULT 'Tamil',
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
  `rental_duration_type` varchar(20) DEFAULT NULL,
  `rental_duration_days` int(11) DEFAULT NULL,
  `rental_max_views` int(11) DEFAULT NULL,
  `publisher_id` int(11) DEFAULT NULL,
  `views` int(11) DEFAULT 0,
  `sales_count` int(11) DEFAULT 0,
  `total_revenue` decimal(10,2) DEFAULT 0.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `movies` VALUES("2","Mouna Mozhi","An uneducated village girl moving from her village to the city to improve her life style. But because of the co incidents she had to choose to fight for her dignity and own rights. Finally she got a respectful place in the society by standing on her own.",NULL,"https://vz-7f254706-3da.b-cdn.net/5545dced-d082-4743-9c46-66d561897b1c/playlist.m3u8","","https://www.image2url.com/r2/default/images/1776152656725-ba914509-656c-4b5d-9f02-d5a558d8f438.jpg","???????? ????","Independent Cinema","Full Length","Tamil","2026",NULL,"10.0","350.00","1.50","Active","0","1","0","1","0.00","2026-06-21","views","7","3",NULL,"0","0","0.00","2026-04-04 13:41:26","2026-05-21 10:51:42");
INSERT INTO `movies` VALUES("3","VIZHIPPUNARVU","Vizhppunarvu (Awareness) is a Tamil short film inspired by a true incident that occurred during a young woman’s final year of university.\r\nIn today’s paperless world, a phone is not just a device It carries our identity, our dreams, our studies, and our memories.\r\n\r\nHer entire digital life academic work, personal files, medical records, and over 40,000 irreplaceable photos were stored in her phone.\r\nIn one unexpected moment, that phone was stolen… and her world collapsed.\r\n\r\nThis film is not just her story.\r\nIt is an awareness for everyone living in the digital age.\r\n\r\nA phone is not just a phone.\r\nIt is someone’s world.\r\nProtect it. Back it up. Value it.",NULL,"","https://iframe.mediadelivery.net/play/662763/4058e4eb-9ae6-4d62-a3c9-caa92beaf482","https://image2url.com/r2/default/images/1775418829082-46928160-5e87-452f-881c-fb5f036c2d53.blob","Social Drama","TSFlix Originals","Mini-series","Tamil","2026",NULL,"10.0","0.00","0.00","Active","0","1","1","0","0.00",NULL,"views","365","10000",NULL,"8","0","0.00","2026-04-06 01:24:18","2026-05-21 11:15:06");
INSERT INTO `movies` VALUES("4","Crime Area","Crime Area | Crime Thriller Sinhala Short Film 2026\r\n??? ???????:\r\n??????? ??????? ????? ?? ????? ??????? ????? ?????? ?????? ???????? ?????? ??? ?????? ???????. ???????? ?????? ??? ???? ?????, ???????? ??????? ?? ?????? \"(Crime Area)\" ??? ??????? ????????? ?????? ????? ??????? ?? ???????? ??? ????? ??????????? ????? ?????? ?????????? ???? ?????????? ????? ??????.\r\n\r\n? ??????????: ??????????? (Mahendran)\r\n? ?????? ?? ?????: 2026\r\n? ?????????: ????? / ?????????? / Thriller\r\n\r\n\r\nCrime Area .. Crime Thriller Sinhala Short Film 2026\r\n\r\nStory Outline:\r\nEnter the deepest depths of the underworld, where survival is a daily battle and trust is a deadly luxury.  (The Dark Zone) is a gripping Sri Lankan crime thriller that explores the gritty reality of crime-ridden neighborhoods, underground deals, and the ultimate price of betrayal. Will justice prevail in a place ruled by shadows? Watch till the end to find out!\r\n\r\n? A Film By: Mahendran\r\n? Year of Release: 2026\r\n? Language: Sinhala (with Tamil & English elements)\r\n? Genre: Crime / Action / Suspense Thriller\r\n\r\nCast & Crew:\r\nDirection & Screenplay: Mahendran\r\nCinematography & Editing:  Mahendran & Sam Richard\r\nMusic & BGM: Sam Richard\r\nProduced By:\r\nCast: Prasha Rajendran\r\nMahendran\r\nArunthawam Aruna\r\nJeeva Kanagarathnam\r\nManoj\r\nR. Thilak\r\nDinuka\r\nKalai\r\nAarumugam Kaneshan\r\nNishanth",NULL,"","cac928a6-a54f-4da7-8fb6-c0643b458a39","https://www.image2url.com/r2/default/images/1779340852711-556112d7-282f-42a2-9e4a-b917a3e2f12d.jpg","Action & Thriller","Short Films","Mini-series","Tamil","2026",NULL,"10.0","0.00","0.00","Active","0","1","1","0","0.00",NULL,"both","365","100",NULL,"0","0","0.00","2026-05-21 00:42:17","2026-05-21 10:51:21");


DROP TABLE IF EXISTS `ott_plans`;
CREATE TABLE `ott_plans` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `usd_price` decimal(10,2) DEFAULT 0.00,
  `duration_days` int(11) NOT NULL,
  `features` text DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;



DROP TABLE IF EXISTS `ott_subscriptions`;
CREATE TABLE `ott_subscriptions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `plan_id` int(11) NOT NULL,
  `transaction_id` varchar(255) DEFAULT NULL,
  `payment_status` varchar(50) DEFAULT 'pending',
  `payment_method` varchar(50) DEFAULT NULL,
  `status` enum('active','expired','cancelled','suspended') DEFAULT 'active',
  `amount_paid` decimal(10,2) DEFAULT 0.00,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `ott_subscriptions` VALUES("1","1","2","8","paid",NULL,"active","1000.00","2026-05-09","2026-05-11","2026-05-09 18:43:46");


DROP TABLE IF EXISTS `pages`;
CREATE TABLE `pages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `slug` varchar(100) NOT NULL,
  `title` varchar(255) NOT NULL,
  `content` longtext DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `pages` VALUES("2","privacy","Privacy Policy",NULL,"2026-04-21 14:04:54");
INSERT INTO `pages` VALUES("3","terms","Terms of Service",NULL,"2026-04-21 14:04:54");
INSERT INTO `pages` VALUES("4","refund","Refund Policy",NULL,"2026-04-21 14:04:54");
INSERT INTO `pages` VALUES("5","contact","Contact Us / අප අමතන්න","\n<div class=\"info-card\">\n    <i class=\"fas fa-map-marker-alt\"></i>\n    <div>\n        <h4 style=\"color: white;\">Administrative Offices (පරිපාලන කාර්යාල):</h4>\n        <p>Kannagi Kalalayam, Colombo 14 & Colombo 09, Sri Lanka.</p>\n    </div>\n</div>\n<div class=\"info-card\">\n    <i class=\"fas fa-phone-alt\"></i>\n    <div>\n        <h4>Phone (දුරකථන):</h4>\n        <p style=\"font-size: 1.1rem; color: #e50914; font-weight: 700;\">071 5180852 | 076 7111752 | 072 414 6942</p>\n    </div>\n</div>\n<div class=\"info-card\">\n    <i class=\"fas fa-globe\"></i>\n    <div>\n        <h4>Website (වෙබ් අඩවිය):</h4>\n        <p>www.kannagikalalayam.art</p>\n    </div>\n</div>\n","2026-04-21 14:23:37");
INSERT INTO `pages` VALUES("6","submit-movie","Submit Movie",NULL,"2026-04-21 14:04:54");


DROP TABLE IF EXISTS `system_settings`;
CREATE TABLE `system_settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `setting_key` (`setting_key`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `system_settings` VALUES("1","whatsapp_api_url","https://bot.yourpayit.xyz/","2026-05-20 01:52:43");
INSERT INTO `system_settings` VALUES("2","whatsapp_api_key","LWCNcY3L1A2B9BteVRVH9aQqcVlzuJ","2026-05-20 01:52:43");
INSERT INTO `system_settings` VALUES("3","admin_whatsapp_number","94759189329","2026-05-20 01:52:43");


DROP TABLE IF EXISTS `trailer_watch_videos`;
CREATE TABLE `trailer_watch_videos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `category` varchar(100) DEFAULT 'General',
  `duration` varchar(20) DEFAULT '',
  `video_url` varchar(500) NOT NULL,
  `thumbnail` varchar(500) DEFAULT '',
  `is_featured` tinyint(1) DEFAULT 0,
  `status` enum('active','inactive') DEFAULT 'active',
  `views` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;



DROP TABLE IF EXISTS `transactions`;
CREATE TABLE `transactions` (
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
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_user` (`user_id`),
  KEY `idx_status` (`status`),
  KEY `idx_content` (`content_id`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `transactions` VALUES("1","3",NULL,"","0.00","Rental: VIZHIPPUNARVU (AWARENESS) | விழிப்புணர்வு",NULL,NULL,"OTT","success","2026-05-09 02:04:31");
INSERT INTO `transactions` VALUES("2","3",NULL,"credit","10000.00","Deposit via Card",NULL,NULL,"Wallet Deposit","success","2026-05-09 02:41:35");
INSERT INTO `transactions` VALUES("3","3",NULL,"credit","10000.00","Deposit via Card",NULL,NULL,"Wallet Deposit","success","2026-05-09 02:41:50");
INSERT INTO `transactions` VALUES("4","3",NULL,"credit","10000.00","Deposit via Card",NULL,NULL,"Wallet Deposit","success","2026-05-09 02:41:55");
INSERT INTO `transactions` VALUES("5","3",NULL,"debit","0.00","Rental: VIZHIPPUNARVU (AWARENESS) | ?????????????",NULL,NULL,"Movie Rental","success","2026-05-09 02:58:43");
INSERT INTO `transactions` VALUES("6","3",NULL,"debit","1000.00","Rental: Mouna Mozhi ( ??? ????  )",NULL,NULL,"Movie Rental","success","2026-05-09 03:52:12");
INSERT INTO `transactions` VALUES("7","3",NULL,"debit","1000.00","Rental: Mouna Mozhi ( ??? ???? )",NULL,NULL,"Movie Rental","success","2026-05-09 03:58:57");
INSERT INTO `transactions` VALUES("8","1",NULL,"debit","1000.00","Subscription: BASIC PLAN Plan (VC-1223936905)",NULL,NULL,"OTT Subscription","success","2026-05-09 18:43:46");


DROP TABLE IF EXISTS `user_dashboard_settings`;
CREATE TABLE `user_dashboard_settings` (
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
  `features_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`features_json`)),
  `cats_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`cats_json`)),
  `steps_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`steps_json`)),
  `referral_commission_rate` decimal(10,2) DEFAULT 50.00,
  `publisher_referral_commission` decimal(10,2) DEFAULT 0.00,
  `publisher_revenue_share` int(11) DEFAULT 80,
  `enable_referral` tinyint(1) DEFAULT 1,
  `hero_slider_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`hero_slider_json`)),
  `promo_title` varchar(255) DEFAULT 'Featured Promotions',
  `promo_subtitle` text DEFAULT NULL,
  `promo_slider_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`promo_slider_json`)),
  `rental_duration_days` int(11) DEFAULT 7,
  `rental_duration_type` varchar(20) DEFAULT 'days',
  `rental_max_views` int(11) DEFAULT 3,
  `enable_add_funds` tinyint(1) DEFAULT 1,
  `enable_lkr_payment` tinyint(1) DEFAULT 1,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `user_dashboard_settings` VALUES("1","<h1><span class=\"ts\">TS</span><span class=\"flix\">Flix</span> � <span class=\"ts\">Stream</span><br>Without Limits</h1>","Sri Lanka\'s fastest-growing Tamil Cinema OTT platform. Movies, series, trailers & exclusive content � anytime, anywhere.","Welcome to TSFlix Our Srilanka Ott Plattform","15","Tamil Movies","HD","Crystal Clear Quality","24/7","Streaming Available","LKR 0","Free Preview","","","Pick Your Mood","Every genre, every emotion.","","[]",NULL,"[]","20.00","0.00","80","0","[{\"img\":\"uploads\\/sliders\\/img_69d0f341dd5d8_1775301441.jpg\",\"title\":\"Mouna Mozhi\",\"desc\":\"\",\"link\":\"\"}]","Featured Promotions","","[{\"img\":\"uploads\\/sliders\\/img_69d0c6bfe56c9_1775290047.jpg\",\"link\":\"\"},{\"img\":\"uploads\\/sliders\\/img_69d163523d475_1775330130.jpeg\",\"link\":\"\"},{\"img\":\"uploads\\/sliders\\/img_69d0f62870584_1775302184.jfif\",\"link\":\"\"}]","1","days","3","0","1","2026-04-27 17:05:15");


DROP TABLE IF EXISTS `user_devices`;
CREATE TABLE `user_devices` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `device_fingerprint` varchar(255) NOT NULL,
  `os` varchar(50) DEFAULT NULL,
  `device` varchar(100) DEFAULT NULL,
  `ip_address` varchar(50) DEFAULT NULL,
  `is_approved` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `device_fingerprint` (`device_fingerprint`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `user_devices` VALUES("1","3","90daa551604269dbcdcf237b5cc700f3","Windows","Desktop PC","::1","1","2026-05-20 02:44:59");
INSERT INTO `user_devices` VALUES("2","18","90daa551604269dbcdcf237b5cc700f3","Windows","Desktop PC","::1","1","2026-05-20 03:04:59");
INSERT INTO `user_devices` VALUES("3","19","90daa551604269dbcdcf237b5cc700f3","Windows","Desktop PC","::1","1","2026-05-20 03:19:46");
INSERT INTO `user_devices` VALUES("4","20","90daa551604269dbcdcf237b5cc700f3","Windows","Desktop PC","203.189.188.78","1","2026-05-20 03:56:14");
INSERT INTO `user_devices` VALUES("5","21","661db36a4ad4b497adaff392ed1fbfa5","Android","K","203.189.188.78","1","2026-05-20 09:17:19");
INSERT INTO `user_devices` VALUES("6","25","661db36a4ad4b497adaff392ed1fbfa5","Android","K","43.252.15.125","1","2026-05-21 00:02:05");
INSERT INTO `user_devices` VALUES("7","26","138f52133925053a3deaedd081a2f2b8","Android","Nokia 5.1 Plus","43.252.15.125","1","2026-05-21 00:04:39");
INSERT INTO `user_devices` VALUES("8","27","661db36a4ad4b497adaff392ed1fbfa5","Android","K","103.247.51.154","1","2026-05-21 00:27:04");
INSERT INTO `user_devices` VALUES("9","28","661db36a4ad4b497adaff392ed1fbfa5","Android","K","203.189.188.202","1","2026-05-21 18:18:11");
INSERT INTO `user_devices` VALUES("10","29","ac02ac7b85774164054d9cb7b4f86ff7","Android","K","175.157.178.243","1","2026-05-21 18:44:48");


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
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`),
  UNIQUE KEY `referral_code` (`referral_code`),
  UNIQUE KEY `google_id` (`google_id`),
  KEY `idx_role` (`role`),
  KEY `idx_active` (`is_active`)
) ENGINE=InnoDB AUTO_INCREMENT=30 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `users` VALUES("1","admin","admin@tsflix.com","$2y$10$MKSUXy3vla1N97edMDiUYOXtEoELOUBZQx7h5xGr.ZStlXRCDxs4i","admin","System Administrator","","","0.00","1",NULL,NULL,NULL,"2026-04-04 12:44:22","2026-05-20 12:08:12");
INSERT INTO `users` VALUES("2","thushi","thusi@mail.com","$2y$10$kpVxQyF4YagBOZ7oOCcsaOC90pA2tVJHSp1unSOF3.E9DWZaL0Mam","member","thusi","+94768820300",NULL,"0.00","1",NULL,"thushi",NULL,"2026-04-04 13:14:18","2026-04-04 13:14:18");
INSERT INTO `users` VALUES("3","thusi","thusi1@mail.com","$2y$10$ojwX/3558ghw7u4.2MdU5OEDi2vWrCdO7kNzrC2h81QhkaehnBnt2","member","thusi","+94751280200",NULL,"28000.00","1",NULL,"thusi",NULL,"2026-04-04 14:18:42","2026-05-09 03:58:57");
INSERT INTO `users` VALUES("4","www.joemax1993@gmail.com","www.joemax1993@gmail.com","$2y$10$yg.ot3/sfPXK8H1HlHjF4uwNX.EvhAW5hc15pKEcVPwafid0/WZ1a","member","Joseph","+94742301203",NULL,"0.00","1",NULL,"www.joemax1993@gmail.com",NULL,"2026-04-05 20:01:49","2026-04-05 20:01:49");
INSERT INTO `users` VALUES("5","Krishigan","mkrishigan@gmail.com","$2y$10$21O48E35IRZGcN4deB61oOz5aapkLeoTJBxn9iz.SvUGxxlfmBgmO","member","Mohan krishigan","+94779881237",NULL,"0.00","1",NULL,"Krishigan",NULL,"2026-04-06 01:13:35","2026-04-06 01:13:35");
INSERT INTO `users` VALUES("6","priya01","samriky45@gmail.com","$2y$10$SZhpEMN9xq7l3u5644jszeRJgOzp0BX2rdKWXYapj4AU/pD3rn756","publisher","punidha priya","+947512825",NULL,"0.00","1",NULL,"priya01",NULL,"2026-04-07 13:38:17","2026-04-07 13:38:17");
INSERT INTO `users` VALUES("7","ankrishna","krfilmsp@gmail.com","$2y$10$xeus.PpK2jUY5fqFWwG.gu7KjoHtsN/0kSrsxcC61g9L7JcBVWQY.","member","krishna","+94753573647",NULL,"0.00","1",NULL,"ankrishna",NULL,"2026-04-07 13:56:21","2026-04-07 13:56:21");
INSERT INTO `users` VALUES("8","ankrishna01","krfilmsp1@gmail.com","$2y$10$bFYKw3CYipjk7CCfi/BKyOyem.SNMOH5TkZYC8oTlOQKm9onF/hD.","publisher","krishnawarthan","+94753573644",NULL,"0.00","1",NULL,"ankrishna01",NULL,"2026-04-07 13:58:15","2026-04-07 13:59:11");
INSERT INTO `users` VALUES("9","Sanathanan","psanathanan@yahoo.cpm","$2y$10$ZIpYCw8w7y4Crh3kaY63Tem3s.d8uVKodwQDjfnqofxAEKULn3zeC","publisher","Sanathanan","+94763598404",NULL,"0.00","1",NULL,"Sanathanan",NULL,"2026-04-08 11:03:31","2026-04-08 11:03:31");
INSERT INTO `users` VALUES("10","moviebuddy","moviebuddy116@gmail.com","$2y$10$JR9EsN3v9Z.rL/bMygErA.490zqrRe1HdGSeRTOL2/AckO3YKDkui","member","movie buddy","+94772224356",NULL,"0.00","1",NULL,"moviebuddy",NULL,"2026-04-10 07:16:17","2026-04-10 07:16:17");
INSERT INTO `users` VALUES("11","udara1","kaveeshaudara600@gmail.com","$2y$10$l8TRTd1ROPKYpioTAGcg.O2k/aBOI4DHGGWwvN5DbvJwbjXq3asyK","member","kaveesha","+94751865102",NULL,"0.00","1",NULL,"udara1",NULL,"2026-04-15 14:26:13","2026-04-15 14:26:13");
INSERT INTO `users` VALUES("12","vktharshi","vktharshi@mail.com","$2y$10$ZtTcjAfzlbj7nNBL5QZ43.yl20CLT6CU6IlcAJwMXRAgt9BS5Gs6u","member","V.K Tharshi","+94773910786",NULL,"0.00","1",NULL,"vktharshi",NULL,"2026-04-21 19:35:45","2026-04-21 19:35:45");
INSERT INTO `users` VALUES("13","S.a.b_11","saybezaf@gmail.com","$2y$10$vfaoc6YvgQ438B1blA.qguJWEkXwM9dWxNhB835WBKl7dWXroTPsC","member","Saybe","+94597198934",NULL,"0.00","1",NULL,"S.a.b_11",NULL,"2026-04-22 00:08:25","2026-04-22 00:08:25");
INSERT INTO `users` VALUES("14","jesu","test@example.com","$2y$10$yBBj6B4IH/gHhBe4JRFH/evsvvxNM0B7Vykm4FhOewXxaeqq29NEi","member","Jesu","+94771234567",NULL,"0.00","1",NULL,"jesu",NULL,"2026-05-09 04:17:37","2026-05-09 04:17:37");
INSERT INTO `users` VALUES("15","0751280800","0751280800@tsflix.local","$2y$10$38WTTqqIXFViNEz4lRvSvuM2dKnnDRIYYKysAokQFMLdLL4hiyppi","user","","0751280800",NULL,"0.00","1",NULL,"0751280800",NULL,"2026-05-18 01:35:03","2026-05-18 01:35:03");
INSERT INTO `users` VALUES("16","0771234567","0771234567@tsflix.local","$2y$10$97gNHPSEHEU/Z1zFyg96DOOmWWpmplzISSt1kc66Tpr9vkOsmqyC.","user","","0771234567",NULL,"0.00","1",NULL,"0771234567",NULL,"2026-05-19 22:18:39","2026-05-19 22:18:39");
INSERT INTO `users` VALUES("17","0779998887","0779998887@tsflix.local","$2y$10$2wTxIaDpPPzX0Stqdi/9lOpwDyeKJYJp.4sTkOY7XGEM/c5VAE4C2","user","","0779998887",NULL,"0.00","1",NULL,"0779998887",NULL,"2026-05-19 23:38:29","2026-05-19 23:38:29");
INSERT INTO `users` VALUES("18","punidhapriya4969","vizhiththiraimedia@gmail.com","$2y$10$aaAFdb09Hm3ueftfmas7S.dE4yr6CDElwkUgA5GdiXB1IHlKMR7Qi","member","punidha priya","94778716763",NULL,"0.00","1",NULL,NULL,NULL,"2026-05-20 03:04:53","2026-05-20 03:04:53");
INSERT INTO `users` VALUES("19","navarendiranthushanthi2981","tsholdingslk@gmail.com","$2y$10$J6ncyjF6NF/otsAqBl8/XOEx17qO2AkkOHI1/1E9BKRJRkZSYD2Oa","member","Navarendiran Thushanthi","94759189329",NULL,"0.00","1",NULL,NULL,"103306313609122654591","2026-05-20 03:19:39","2026-05-20 20:50:58");
INSERT INTO `users` VALUES("20","dhusima5341","9474000703@tsflix.local","$2y$10$z0rJaDNhJoApLsLhO2S/ku.qdpOUEGmtxfwngFkyTaDpHDB6s9iLC","member","dhusima","9474000703",NULL,"0.00","1",NULL,NULL,NULL,"2026-05-20 03:56:11","2026-05-20 03:56:11");
INSERT INTO `users` VALUES("21","adhil8427","94776087224@tsflix.local","$2y$10$shsDEbw/mSZ5y1urfWDgI.uLwQto.v593Udcyo5KN8ZmTk/CKd4Na","member","Adhil","94776087224",NULL,"0.00","1",NULL,NULL,NULL,"2026-05-20 09:17:17","2026-05-20 09:17:17");
INSERT INTO `users` VALUES("22","aadhillramzi683","aadhillramzi123@gmail.com","$2y$10$UR4RT/mMOALvZqgzh8jKZu4UZMkT4LLK8fbXrTefGZhpHFvDSyYrK","member","Aadhill Ramzi",NULL,NULL,"0.00","1",NULL,NULL,"100143557468931301121","2026-05-20 11:16:52","2026-05-20 11:16:52");
INSERT INTO `users` VALUES("23","mohanasundramkumuthini824","samriky39@gmail.com","$2y$10$t5Iyc0HYOex7NHHGoxOaR.MkmnCBbqg0qu5owg0dMyCQMkHLKcc56","member","mohanasundram kumuthini",NULL,NULL,"0.00","1",NULL,NULL,"113998535312036203101","2026-05-20 19:09:07","2026-05-20 19:09:07");
INSERT INTO `users` VALUES("24","blacksmixhs368","blacksixsh123@gmail.com","$2y$10$IQ01clbJNAk6rD8eTZKoY.5tZ7l6KFUEsZVS7l.72ARa3KhZsCYNe","member","Black Smixhs",NULL,NULL,"0.00","1",NULL,NULL,"114253031743528964131","2026-05-20 22:00:53","2026-05-20 22:00:53");
INSERT INTO `users` VALUES("25","tsf_8241","94766968241@tsflix.guest","$2y$10$6GJT/s4NL.Z4Ha1GuY5ar.pZtrPnwJMR8yGilfHHOs1KMEQzsb65.","member","TSFlix User 8241","+94766968241",NULL,"0.00","1",NULL,"tsf_8241",NULL,"2026-05-21 00:02:05","2026-05-21 00:02:05");
INSERT INTO `users` VALUES("26","tsf_4445","94764374445@tsflix.guest","$2y$10$XDBcQA6MjY5qz5szu9DBROJ2slQuoINbfW9P8x9tPCeE./Gc6HKia","member","TSFlix User 4445","+94764374445",NULL,"0.00","1",NULL,"tsf_4445",NULL,"2026-05-21 00:04:39","2026-05-21 00:04:39");
INSERT INTO `users` VALUES("27","tsf_3890","94721803890@tsflix.guest","$2y$10$debu3JZ.DWTsOlb2QljZDOtH3hMoJwiTWcRDewyGz4VK27RFhh3yi","member","TSFlix User 3890","+94721803890",NULL,"0.00","1",NULL,"tsf_3890",NULL,"2026-05-21 00:27:04","2026-05-21 00:27:04");
INSERT INTO `users` VALUES("28","tsf_0800","94751280800@tsflix.guest","$2y$10$9fxmxlOyK1JyxprZ3fd2I.JekMXRtrsNHuXKL.69L7wUaQNUoKeny","member","TSFlix User 0800","+94751280800",NULL,"0.00","1",NULL,"tsf_0800",NULL,"2026-05-21 18:18:11","2026-05-21 18:18:11");
INSERT INTO `users` VALUES("29","tsf_1392","94767281392@tsflix.guest","$2y$10$fCfW64SIOPG5MIUuCQtgseDvQHb7peAoh1Q.Mqn64yZyC2IkrakvO","member","TSFlix User 1392","+94767281392",NULL,"0.00","1",NULL,"tsf_1392",NULL,"2026-05-21 18:44:48","2026-05-21 18:44:48");


DROP TABLE IF EXISTS `virtual_cards`;
CREATE TABLE `virtual_cards` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `pin` varchar(20) NOT NULL,
  `plan_id` int(11) NOT NULL,
  `status` enum('available','used','expired') DEFAULT 'available',
  `used_by` int(11) DEFAULT NULL,
  `used_at` datetime DEFAULT NULL,
  `expires_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `movie_id` int(11) DEFAULT NULL,
  `mobile_number` varchar(20) DEFAULT NULL,
  `device_fingerprint` varchar(255) DEFAULT NULL,
  `ip_address` varchar(50) DEFAULT NULL,
  `max_views` int(11) DEFAULT 3,
  `view_count` int(11) DEFAULT 0,
  `secret_pin` varchar(6) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pin` (`pin`),
  KEY `pin_2` (`pin`),
  KEY `status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `virtual_cards` VALUES("1","3627651953","0","","29","2026-05-21 18:45:03",NULL,"2026-05-21 18:42:27","4","94767281392","ac02ac7b85774164054d9cb7b4f86ff7","175.157.178.243","100","0","4595");


DROP TABLE IF EXISTS `withdrawals`;
CREATE TABLE `withdrawals` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `bank_name` varchar(255) NOT NULL,
  `account_number` varchar(100) NOT NULL,
  `account_holder_name` varchar(255) NOT NULL,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `admin_note` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;



