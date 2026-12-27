<?php
session_start();
require_once '../config.php';
require_once '../database.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit();
}

// Check if request method is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

$db = new Database();
$userId = $_SESSION['user_id'];

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);
$contentId = $input['content_id'] ?? '';
$duration = intval($input['duration'] ?? 0);

if (empty($contentId) || $duration < 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
    exit();
}

try {
    // Check if user has active subscription
    $subscription = $db->query("
        SELECT * FROM ott_subscriptions 
        WHERE user_id = :user_id AND status = 'active' AND end_date > NOW()
        ORDER BY created_at DESC LIMIT 1
    ", ['user_id' => $userId]);
    
    if (empty($subscription)) {
        echo json_encode(['success' => false, 'message' => 'No active subscription']);
        exit();
    }
    
    $subscriptionId = $subscription[0]['id'];
    
    // Get content details - checks ott_content first, then movies
    $content = $db->selectOne('ott_content', 'duration', 'id = :id AND is_active = 1', ['id' => $contentId]);
    $tableUsed = 'ott_content';
    
    if (!$content) {
        $content = $db->selectOne('movies', 'duration', 'id = :id AND is_active = 1', ['id' => $contentId]);
        $tableUsed = 'movies';
    }
    
    if (!$content) {
        echo json_encode(['success' => false, 'message' => 'Content not found']);
        exit();
    }
    
    $totalDuration = $content['duration'] * 60; // Convert to seconds
    $completionPercentage = $totalDuration > 0 ? ($duration / $totalDuration) * 100 : 0;
    
    // Determine watch status
    $status = 'started';
    if ($completionPercentage >= 90) {
        $status = 'completed';
    } elseif ($completionPercentage >= 10) {
        $status = 'paused';
    }
    
    // Check if usage record exists
    $existingUsage = $db->selectOne('ott_usage', 
        'id, watch_duration', 
        'user_id = :user_id AND content_id = :content_id', 
        ['user_id' => $userId, 'content_id' => $contentId]
    );
    
    if ($existingUsage) {
        // Update existing record
        $newDuration = max($existingUsage['watch_duration'], $duration);
        $db->update('ott_usage', [
            'watch_duration' => $newDuration,
            'status' => $status,
            'completed_at' => $status === 'completed' ? date('Y-m-d H:i:s') : null
        ], 'id = :id', ['id' => $existingUsage['id']]);
    } else {
        // Create new record
        $db->insert('ott_usage', [
            'user_id' => $userId,
            'subscription_id' => $subscriptionId,
            'content_id' => $contentId,
            'watch_duration' => $duration,
            'total_duration' => $totalDuration,
            'status' => $status,
            'watch_date' => date('Y-m-d H:i:s'),
            'completed_at' => $status === 'completed' ? date('Y-m-d H:i:s') : null,
            'device_type' => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown',
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? 'Unknown'
        ]);
    }
    
    // Update content view count in the appropriate table
    $db->query("UPDATE $tableUsed SET views = views + 1 WHERE id = :id", ['id' => $contentId]);
    
    // Log analytics
    $db->insert('ott_analytics', [
        'content_id' => $contentId,
        'user_id' => $userId,
        'action_type' => 'play',
        'duration_watched' => $duration,
        'device_type' => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown',
        'ip_address' => $_SERVER['REMOTE_ADDR'] ?? 'Unknown',
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown'
    ]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Watch progress tracked',
        'data' => [
            'duration' => $duration,
            'completion_percentage' => round($completionPercentage, 2),
            'status' => $status
        ]
    ]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>





