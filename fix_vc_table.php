<?php
require_once 'config.php';
require_once 'database.php';

$db = new Database();

$columns = [
    "movie_id" => "INT DEFAULT NULL AFTER plan_id",
    "max_views" => "INT DEFAULT 1 AFTER movie_id",
    "view_count" => "INT DEFAULT 0 AFTER max_views",
    "mobile_number" => "VARCHAR(20) DEFAULT NULL AFTER view_count",
    "ip_address" => "VARCHAR(45) DEFAULT NULL AFTER mobile_number",
    "device_fingerprint" => "VARCHAR(255) DEFAULT NULL AFTER ip_address",
    "secret_pin" => "VARCHAR(10) DEFAULT NULL AFTER device_fingerprint"
];

echo "<h3>Database Repair Tool</h3>";

foreach ($columns as $col => $definition) {
    try {
        $db->getConnection()->exec("ALTER TABLE virtual_cards ADD COLUMN $col $definition");
        echo "✅ Column <b>'$col'</b> added successfully.<br>";
    } catch (Exception $e) {
        if (strpos($e->getMessage(), 'Duplicate column name') !== false) {
            echo "ℹ️ Column <b>'$col'</b> already exists.<br>";
        } else {
            echo "❌ Error adding '$col': " . $e->getMessage() . "<br>";
        }
    }
}

echo "<br><b>Done! All columns checked. You can now refresh the Virtual Card Manager.</b>";
?>
