<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config.php';
require_once 'database.php';

echo "<h1>TSFlix Diagnostic</h1>";

try {
    $db = new Database();
    $conn = $db->getConnection();
    echo "<p style='color:green'>✅ Database Connected!</p>";

    $required_tables = ['users', 'movies', 'movie_rentals', 'ott_plans', 'ott_subscriptions', 'transactions', 'user_dashboard_settings'];
    $existing_tables = $conn->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);

    echo "<h3>Table Check:</h3><ul>";
    foreach ($required_tables as $table) {
        if (in_array($table, $existing_tables)) {
            echo "<li>✅ $table: Found</li>";
        } else {
            echo "<li style='color:red'>❌ $table: MISSING!</li>";
        }
    }
    echo "</ul>";

    if (isset($_SESSION['user_id'])) {
        echo "<p>Logged in as User ID: " . $_SESSION['user_id'] . "</p>";
        $user = $db->selectOne('users', '*', 'id = :id', ['id' => $_SESSION['user_id']]);
        if ($user) {
            echo "<p style='color:green'>✅ User found in database: " . $user['username'] . "</p>";
        } else {
            echo "<p style='color:red'>❌ User ID " . $_SESSION['user_id'] . " NOT FOUND in 'users' table!</p>";
        }
    } else {
        echo "<p>Not logged in.</p>";
    }

} catch (Exception $e) {
    echo "<p style='color:red'>🔥 Error: " . $e->getMessage() . "</p>";
}
