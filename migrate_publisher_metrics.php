<?php
require_once 'd:/xampp/htdocs/tsflix/database.php';

$db = new Database();
$conn = $db->getConnection();

try {
    echo "Starting publisher metrics migration...\n";

    // Update movies table
    $conn->exec("ALTER TABLE `movies` ADD COLUMN IF NOT EXISTS `views` INT DEFAULT 0");
    $conn->exec("ALTER TABLE `movies` ADD COLUMN IF NOT EXISTS `sales_count` INT DEFAULT 0");
    $conn->exec("ALTER TABLE `movies` ADD COLUMN IF NOT EXISTS `total_revenue` DECIMAL(10,2) DEFAULT 0.00");
    echo "Updated movies table metrics.\n";

    // Update ott_content table
    $conn->exec("ALTER TABLE `ott_content` ADD COLUMN IF NOT EXISTS `views` INT DEFAULT 0");
    $conn->exec("ALTER TABLE `ott_content` ADD COLUMN IF NOT EXISTS `sales_count` INT DEFAULT 0");
    $conn->exec("ALTER TABLE `ott_content` ADD COLUMN IF NOT EXISTS `total_revenue` DECIMAL(10,2) DEFAULT 0.00");
    $conn->exec("ALTER TABLE `ott_content` ADD COLUMN IF NOT EXISTS `publisher_id` INT DEFAULT NULL");
    echo "Updated ott_content table metrics and publisher_id.\n";

    // Update transactions table to track per-content revenue
    $conn->exec("ALTER TABLE `transactions` ADD COLUMN IF NOT EXISTS `content_id` INT DEFAULT NULL");
    echo "Updated transactions table with content_id.\n";

    echo "Publisher metrics migration completed successfully!\n";
} catch (Exception $e) {
    echo "Publisher metrics migration failed: " . $e->getMessage() . "\n";
}
?>
