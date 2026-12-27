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
    $status = $_GET['status'] ?? '';
} else {
    $userId = isset($_POST['user_id']) ? (int)$_POST['user_id'] : 0;
    $status = $_POST['status'] ?? '';
}

if ($userId <= 0 || !in_array($status, ['active', 'inactive'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
    exit();
}

$db = new Database();

try {
    // Get current user status
    $user = $db->selectOne('users', 'is_active', 'id = :id', ['id' => $userId]);
    
    if (!$user) {
        header('Location: users-list.php?error=User not found');
        exit();
    }
    
    // Prevent admin from deactivating themselves
    if ($userId == $_SESSION['user_id']) {
        header('Location: users-list.php?error=You cannot deactivate your own account');
        exit();
    }
    
    // Update user status
    $newStatus = $status === 'active' ? 1 : 0;
    $success = $db->update('users', [
        'is_active' => $newStatus,
        'updated_at' => date('Y-m-d H:i:s')
    ], 'id = :id', ['id' => $userId]);
    
    if ($success) {
        header('Location: users-list.php?success=User status updated successfully');
    } else {
        header('Location: users-list.php?error=Failed to update user status');
    }
    
} catch (Exception $e) {
    header('Location: users-list.php?error=Database error: ' . urlencode($e->getMessage()));
}
?>



