<?php
require_once 'config.php';
require_once 'database.php';

$db = new Database();
$user = $db->selectOne('users', '*', 'username = "admin" OR email = "admin"');

if ($user) {
    echo "User Found:\n";
    echo "ID: " . $user['id'] . "\n";
    echo "Username: " . $user['username'] . "\n";
    echo "Email: " . $user['email'] . "\n";
    echo "Role: " . $user['role'] . "\n";
    echo "Status (is_active): " . $user['is_active'] . "\n";
    echo "Password Hash Matches 'admin123': " . (password_verify('admin123', $user['password']) ? 'YES' : 'NO') . "\n";
} else {
    echo "User NOT found in database.";
}
?>
