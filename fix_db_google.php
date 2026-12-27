<?php
require_once 'config.php';
require_once 'database.php';

$db = new Database();

try {
    $conn = $db->getConnection();
    
    // Debug: List all tables
    $tables = $conn->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    echo "<div style='font-family: sans-serif; background: #f4f4f4; padding: 20px; border-radius: 10px;'>";
    echo "<h3>Database Debug Info:</h3>";
    echo "Current Database: <b>" . DB_NAME . "</b><br>";
    echo "Tables found: " . (count($tables) > 0 ? implode(', ', $tables) : "NONE") . "<br>";
    echo "</div><hr>";

    if (!in_array('users', $tables)) {
        die("<h2 style='color: red;'>Error: The 'users' table was not found in this database!</h2><p>Please check your CPanel phpMyAdmin to see if the table exists or if it has a different name.</p>");
    }

    // Check if column exists
    $check = $conn->query("SHOW COLUMNS FROM users LIKE 'google_id'")->fetch();
    
    if (!$check) {
        $conn->exec("ALTER TABLE users ADD COLUMN google_id VARCHAR(100) DEFAULT NULL AFTER referral_code");
        $conn->exec("ALTER TABLE users ADD UNIQUE KEY (google_id)");
        echo "<h1 style='color: green; font-family: sans-serif;'>Success!</h1>";
        echo "<p style='font-family: sans-serif;'>The 'google_id' column has been added to your production database.</p>";
    } else {
        echo "<h1 style='color: orange; font-family: sans-serif;'>Already fixed!</h1>";
        echo "<p style='font-family: sans-serif;'>The 'google_id' column already exists.</p>";
    }
    
    echo "<br><a href='login.php' style='padding: 10px 20px; background: #e50914; color: white; text-decoration: none; border-radius: 5px; font-family: sans-serif; font-weight: bold;'>GO TO LOGIN</a>";

} catch (Exception $e) {
    echo "<h1 style='color: red; font-family: sans-serif;'>Error!</h1>";
    echo "<pre style='font-family: sans-serif;'>" . $e->getMessage() . "</pre>";
}
?>
