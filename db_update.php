<?php
require_once 'config.php';
require_once 'database.php';

/**
 * TSFlix Database Migration Script
 * Syncs the local database with recent schema updates.
 */

$db = new Database();

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>TSFlix Database Update</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f4f6f9; padding: 50px; }
        .card { background: white; border-radius: 12px; padding: 40px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); max-width: 600px; margin: 0 auto; border-top: 5px solid #e50914; }
        h2 { color: #2c3e50; margin-top: 0; }
        .success { color: #28a745; background: #d4edda; padding: 10px; border-radius: 6px; margin: 10px 0; }
        .info { color: #0c5460; background: #d1ecf1; padding: 10px; border-radius: 6px; margin: 10px 0; }
        .error { color: #721c24; background: #f8d7da; padding: 10px; border-radius: 6px; margin: 10px 0; }
        .btn { display: inline-block; background: #e50914; color: white; padding: 12px 25px; border-radius: 8px; text-decoration: none; font-weight: 600; margin-top: 20px; }
    </style>
</head>
<body>
    <div class="card">
        <h2>TSFlix Migration Tool</h2>
        <p>Synchronizing your database schema...</p>

        <?php
        try {
            // 1. Add rental_duration_days column
            $columnExists = $db->query("SHOW COLUMNS FROM `user_dashboard_settings` LIKE 'rental_duration_days'");
            if (empty($columnExists)) {
                $db->execute("ALTER TABLE `user_dashboard_settings` ADD COLUMN `rental_duration_days` int(11) DEFAULT 7 AFTER `referral_commission_rate`;");
                echo "<div class='success'>✅ Added 'rental_duration_days' column to settings.</div>";
            } else {
                echo "<div class='info'>ℹ️ 'rental_duration_days' column already exists.</div>";
            }

            // 2. Add hero_slider_json column
            $colSliderExists = $db->query("SHOW COLUMNS FROM `user_dashboard_settings` LIKE 'hero_slider_json'");
            if (empty($colSliderExists)) {
                $db->execute("ALTER TABLE `user_dashboard_settings` ADD COLUMN `hero_slider_json` json DEFAULT (JSON_ARRAY()) AFTER `referral_commission_rate`;");
                echo "<div class='success'>✅ Added 'hero_slider_json' column to settings.</div>";
            } else {
                echo "<div class='info'>ℹ️ 'hero_slider_json' column already exists.</div>";
            }

            // 3. Ensure row 1 exists in settings
            $settings = $db->selectOne('user_dashboard_settings', 'id', 'id = 1');
            if (!$settings) {
                $db->execute("INSERT INTO `user_dashboard_settings` (`id`, `rental_duration_days`) VALUES (1, 7)");
                echo "<div class='success'>✅ Initialized default settings row.</div>";
            }

            echo "<p style='margin-top:20px; font-weight:bold;'>Migration complete! You can safely delete this file.</p>";
            echo "<a href='index.php' class='btn'>Back to Dashboard</a>";

        } catch (Exception $e) {
            echo "<div class='error'>❌ Migration Error: " . htmlspecialchars($e->getMessage()) . "</div>";
            echo "<p>Please ensure your DB_USER and DB_PASS in config.php are correct.</p>";
        }
        ?>
    </div>
</body>
</html>
