-- ==========================================
-- TSFlix DATABASE UNIFIED FIX
-- This script ensures all payment and registration
-- columns exist across the whole database.
-- ==========================================

-- 1. Users Table Fixes
ALTER TABLE `users` 
ADD COLUMN IF NOT EXISTS `referred_by` int(11) DEFAULT NULL AFTER `is_active`,
ADD COLUMN IF NOT EXISTS `referral_code` varchar(50) DEFAULT NULL AFTER `referred_by`,
MODIFY COLUMN `role` enum('admin','user','free_user','publisher','member') NOT NULL DEFAULT 'member';

-- 2. Movies Table (Add Rental Pricing)
ALTER TABLE `movies`
ADD COLUMN IF NOT EXISTS `price` decimal(10,2) DEFAULT 0.00 AFTER `total_revenue`,
ADD COLUMN IF NOT EXISTS `usd_price` decimal(10,2) DEFAULT 0.00 AFTER `price`;

-- 3. OTT Plans (Add USD Pricing)
ALTER TABLE `ott_plans`
ADD COLUMN IF NOT EXISTS `usd_price` decimal(10,2) DEFAULT 0.00 AFTER `price`;

-- 4. Transactions Table (Add Currency & Content Support)
-- Ensure 'content_id' and 'service_type' exist
ALTER TABLE `transactions`
ADD COLUMN IF NOT EXISTS `content_id` int(11) DEFAULT NULL AFTER `user_id`,
ADD COLUMN IF NOT EXISTS `service_type` varchar(50) DEFAULT 'OTT' AFTER `reference_id`;

-- 5. User Dashboard Settings
ALTER TABLE `user_dashboard_settings` 
ADD COLUMN IF NOT EXISTS `referral_commission_rate` decimal(10,2) DEFAULT 0.00 AFTER `steps_json`,
ADD COLUMN IF NOT EXISTS `enable_add_funds` tinyint(1) DEFAULT 1 AFTER `referral_commission_rate`;

-- Initial Data Fixes
UPDATE `user_dashboard_settings` SET `referral_commission_rate` = 50.00 WHERE `id` = 1 AND (`referral_commission_rate` IS NULL OR `referral_commission_rate` = 0);
