<?php
session_start();
require_once '../config.php';
require_once '../database.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

// Handle both GET and POST requests
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $userId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
} else {
    $userId = isset($_POST['user_id']) ? (int)$_POST['user_id'] : 0;
}

if ($userId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid user ID']);
    exit();
}

$db = new Database();

try {
    // Prevent admin from deleting themselves
    if ($userId == $_SESSION['user_id']) {
        header('Location: users-list.php?error=You cannot delete your own account');
        exit();
    }
    
    // Check if user exists
    $user = $db->selectOne('users', 'id, role', 'id = :id', ['id' => $userId]);
    
    if (!$user) {
        header('Location: users-list.php?error=User not found');
        exit();
    }
    
    // Check if user has any transactions (optional safety check)
    $transactions = $db->query("SELECT COUNT(*) as count FROM transactions WHERE user_id = :user_id", ['user_id' => $userId]);
    $hasTransactions = $transactions[0]['count'] > 0;
    
    if ($hasTransactions) {
        header('Location: users-list.php?error=Cannot delete user with transaction history. Consider deactivating instead.');
        exit();
    }
    
    // Delete user
    $success = $db->delete('users', 'id = :id', ['id' => $userId]);
    
    if ($success) {
        header('Location: users-list.php?success=User deleted successfully');
    } else {
        header('Location: users-list.php?error=Failed to delete user');
    }
    
} catch (Exception $e) {
    header('Location: users-list.php?error=Database error: ' . urlencode($e->getMessage()));
}
?>



