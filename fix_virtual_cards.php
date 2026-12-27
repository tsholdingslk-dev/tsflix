<?php
/**
 * Database Fixer for Virtual Cards System
 * Upload this to your server and run it to fix missing tables or columns.
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config.php';
require_once 'database.php';

echo "<h2>TSFlix Database Fixer</h2>";

try {
    $db = new Database();
    $conn = $db->getConnection();
    echo "<p style='color: green;'>✅ Database connection successful.</p>";

    // 1. Create ott_plans table if it doesn't exist
    $sql_ott_plans = "CREATE TABLE IF NOT EXISTS `ott_plans` (
      `id` int(11) NOT NULL AUTO_INCREMENT,
      `name` varchar(255) NOT NULL,
      `price` decimal(10,2) NOT NULL,
      `usd_price` decimal(10,2) DEFAULT 0.00,
      `duration_days` int(11) NOT NULL,
      `is_active` tinyint(1) DEFAULT 1,
      PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
    
    $conn->exec($sql_ott_plans);
    echo "<p>✅ Table 'ott_plans' checked/created.</p>";

    // 2. Insert default plans if empty
    $count = $conn->query("SELECT COUNT(*) FROM ott_plans")->fetchColumn();
    if ($count == 0) {
        $sql_insert_plans = "INSERT INTO `ott_plans` (`id`, `name`, `price`, `duration_days`, `is_active`) VALUES
        (1, 'FREE PREVIEW', 0.00, 7, 1),
        (2, 'BASIC PLAN', 1000.00, 30, 1),
        (3, 'PREMIUM PLAN', 3000.00, 30, 1);";
        $conn->exec($sql_insert_plans);
        echo "<p>✅ Default plans inserted into 'ott_plans'.</p>";
    }

    // 3. Create virtual_cards table if it doesn't exist
    $sql_virtual_cards = "CREATE TABLE IF NOT EXISTS `virtual_cards` (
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
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
    
    $conn->exec($sql_virtual_cards);
    echo "<p>✅ Table 'virtual_cards' checked/created.</p>";

    // 4. Create ott_subscriptions table if it doesn't exist
    $sql_ott_subs = "CREATE TABLE IF NOT EXISTS `ott_subscriptions` (
      `id` int(11) NOT NULL AUTO_INCREMENT,
      `user_id` int(11) NOT NULL,
      `plan_id` int(11) NOT NULL,
      `status` enum('active','expired','cancelled') DEFAULT 'active',
      `start_date` date DEFAULT NULL,
      `end_date` date DEFAULT NULL,
      `payment_status` varchar(20) DEFAULT 'paid',
      `payment_method` varchar(50) DEFAULT 'Virtual Card',
      PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
    
    $conn->exec($sql_ott_subs);
    echo "<p>✅ Table 'ott_subscriptions' checked/created.</p>";

    // 5. Create transactions table if it doesn't exist
    $sql_transactions = "CREATE TABLE IF NOT EXISTS `transactions` (
      `id` int(11) NOT NULL AUTO_INCREMENT,
      `user_id` int(11) NOT NULL,
      `amount` decimal(10,2) NOT NULL,
      `type` enum('credit','debit') NOT NULL,
      `service_type` varchar(100) DEFAULT NULL,
      `reference_id` varchar(100) DEFAULT NULL,
      `description` text DEFAULT NULL,
      `status` enum('pending','success','failed') DEFAULT 'success',
      `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
    
    $conn->exec($sql_transactions);
    echo "<p>✅ Table 'transactions' checked/created.</p>";

    // 6. Ensure created_at column exists in virtual_cards
    try { $conn->query("SELECT created_at FROM virtual_cards LIMIT 1"); } 
    catch (Exception $e) { 
        $conn->exec("ALTER TABLE virtual_cards ADD COLUMN created_at timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP");
        echo "<p>✅ Added 'created_at' column to 'virtual_cards'.</p>";
    }

    // 7. Ensure payment columns exist in ott_subscriptions
    try { $conn->query("SELECT payment_status FROM ott_subscriptions LIMIT 1"); } 
    catch (Exception $e) { 
        $conn->exec("ALTER TABLE ott_subscriptions ADD COLUMN payment_status varchar(20) DEFAULT 'paid'");
        $conn->exec("ALTER TABLE ott_subscriptions ADD COLUMN payment_method varchar(50) DEFAULT 'Virtual Card'");
        echo "<p>✅ Added payment columns to 'ott_subscriptions'.</p>";
    }

    // 8. Ensure service_type and reference_id columns exist in transactions
    try { $conn->query("SELECT service_type FROM transactions LIMIT 1"); } 
    catch (Exception $e) { 
        $conn->exec("ALTER TABLE transactions ADD COLUMN service_type varchar(100) DEFAULT NULL");
        $conn->exec("ALTER TABLE transactions ADD COLUMN reference_id varchar(100) DEFAULT NULL");
        echo "<p>✅ Added service_type/reference_id columns to 'transactions'.</p>";
    }


    echo "<h3 style='color: blue;'>Done! Now try refreshing the Manage Virtual Cards page.</h3>";
    echo "<p><a href='admin/manage-virtual-cards.php'>Go to Virtual Card Manager</a></p>";

} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}
