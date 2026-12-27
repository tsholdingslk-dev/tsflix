<?php
/**
 * DB FIX UTILITY FOR TSFLIX
 * Run this on your production server once to fix table columns that had typos in the initial SQL.
 */

require_once 'config.php';
require_once 'database.php';

$db = new Database();
$conn = $db->getConnection();

echo "<h2>TSFlix Database Repair Utility</h2>";

$fixes = [
    // [Table, Old Column, New Definition]
    ['movies', 'created_at?', '`created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP'],
    ['ott_plans', 'name?', '`name` varchar(255) NOT NULL'],
    ['ott_subscriptions', 'user_id?', '`user_id` int(11) NOT NULL'],
    ['ott_subscriptions', 'created_at?', '`created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP'],
    ['user_dashboard_settings', 'stat_2_val?', '`stat_2_val` varchar(50) DEFAULT "HD"'],
    ['movie_rentals', 'amount?', '`amount` decimal(10,2) NOT NULL'],
    ['withdrawals', 'updated_at?', '`updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP']
];

foreach ($fixes as $fix) {
    list($table, $oldCol, $definition) = $fix;
    
    // Check if table exists
    try {
        $checkTable = $conn->query("SHOW TABLES LIKE '$table'");
        if ($checkTable->rowCount() == 0) {
            echo "<p style='color: orange;'>Table <b>$table</b> does not exist. Skipping.</p>";
            continue;
        }

        // Check if old column exists
        $checkCol = $conn->query("SHOW COLUMNS FROM `$table` LIKE '$oldCol'");
        if ($checkCol->rowCount() > 0) {
            echo "Attempting to fix <b>$table.$oldCol</b>... ";
            $conn->exec("ALTER TABLE `$table` CHANGE `$oldCol` $definition");
            echo "<span style='color: green;'>FIXED</span><br>";
        } else {
            // Check if new column already exists
            $newCol = trim(explode(' ', $definition)[0], '`');
            $checkNewCol = $conn->query("SHOW COLUMNS FROM `$table` LIKE '$newCol'");
            if ($checkNewCol->rowCount() > 0) {
                echo "<p style='color: blue;'>Column <b>$table.$newCol</b> already exists. No fix needed.</p>";
            } else {
                echo "<p style='color: red;'>Neither <b>$oldCol</b> nor <b>$newCol</b> found in <b>$table</b>.</p>";
            }
        }
    } catch (Exception $e) {
        echo "<p style='color: red;'>Error fixing $table: " . $e->getMessage() . "</p>";
    }
}

echo "<h3>Repair Complete!</h3>";
echo "<p>Please delete this file (<code>fix_production_db.php</code>) from your server for security.</p>";
echo "<a href='index.php'>Go to Homepage</a>";
?>
