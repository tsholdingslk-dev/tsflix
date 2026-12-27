<?php
session_start();
require_once 'config.php';
require_once 'database.php';

// Auth check - ensure only admin can run this
if (!isset($_SESSION['user_id'])) {
    die("Unauthorized access. Please login as Admin first.");
}

$db = new Database();
$user = $db->selectOne("SELECT * FROM users WHERE id = :id", ['id' => $_SESSION['user_id']]);

if (!$user || $user['role'] !== 'admin') {
    die("Unauthorized access. Admin privileges required.");
}

try {
    // Delete all records from virtual_cards and reset auto-increment
    $db->execute("TRUNCATE TABLE virtual_cards");
    
    echo "<div style='font-family: sans-serif; padding: 40px; text-align: center;'>";
    echo "<h2 style='color: #10B981;'>✅ Success!</h2>";
    echo "<p>All QR codes have been successfully deleted and the table has been reset.</p>";
    echo "<a href='admin/manage-virtual-cards.php' style='display: inline-block; margin-top: 20px; padding: 10px 20px; background: #4F46E5; color: white; text-decoration: none; border-radius: 8px; font-weight: bold;'>Return to QR Manager</a>";
    echo "</div>";
    
} catch (Exception $e) {
    echo "<div style='font-family: sans-serif; padding: 40px; text-align: center;'>";
    echo "<h2 style='color: #EF4444;'>❌ Error!</h2>";
    echo "<p>Failed to clear the table: " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "</div>";
}
?>
