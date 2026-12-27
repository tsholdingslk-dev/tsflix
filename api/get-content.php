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

$db = new Database();
$userId = $_SESSION['user_id'];
$contentId = $_GET['id'] ?? '';

if (empty($contentId)) {
    echo json_encode(['success' => false, 'message' => 'Content ID required']);
    exit();
}

try {
    // Get content details
    $content = $db->selectOne('ott_content', '*', 'id = :id AND is_active = 1', ['id' => $contentId]);
    
    if (!$content) {
        echo json_encode(['success' => false, 'message' => 'Content not found']);
        exit();
    }
    
    // Check if user has active subscription for premium content
    if ($content['requires_premium']) {
        $subscription = $db->query("
            SELECT * FROM ott_subscriptions 
            WHERE user_id = :user_id AND status = 'active' AND end_date > NOW()
            ORDER BY created_at DESC LIMIT 1
        ", ['user_id' => $userId]);
        
        if (empty($subscription)) {
            echo json_encode(['success' => false, 'message' => 'Premium subscription required']);
            exit();
        }
    }
    
    // Get content categories
    $categories = $db->query("
        SELECT c.name, c.name_tamil, c.color, c.icon
        FROM ott_categories c
        INNER JOIN ott_content_categories cc ON c.id = cc.category_id
        WHERE cc.content_id = :content_id AND c.is_active = 1
    ", ['content_id' => $contentId]);
    
    // Get content reviews
    $reviews = $db->query("
        SELECT r.*, u.full_name, u.username
        FROM ott_reviews r
        INNER JOIN users u ON r.user_id = u.id
        WHERE r.content_id = :content_id AND r.is_active = 1
        ORDER BY r.created_at DESC
        LIMIT 10
    ", ['content_id' => $contentId]);
    
    // Get average rating
    $ratingStats = $db->query("
        SELECT 
            AVG(rating) as average_rating,
            COUNT(*) as total_reviews
        FROM ott_reviews 
        WHERE content_id = :content_id AND is_active = 1
    ", ['content_id' => $contentId]);
    
    $averageRating = $ratingStats[0]['average_rating'] ?? 0;
    $totalReviews = $ratingStats[0]['total_reviews'] ?? 0;
    
    // Get user's watch progress
    $watchProgress = $db->selectOne('ott_usage', 
        'watch_duration, status', 
        'user_id = :user_id AND content_id = :content_id', 
        ['user_id' => $userId, 'content_id' => $contentId]
    );
    
    // Get episodes if it's a series
    $episodes = [];
    if ($content['content_type'] === 'series') {
        $episodes = $db->query("
            SELECT * FROM ott_episodes 
            WHERE series_id = :series_id AND is_active = 1
            ORDER BY season_number ASC, episode_number ASC
        ", ['series_id' => $contentId]);
    }
    
    // Check if content is in user's watchlist
    $inWatchlist = $db->selectOne('ott_watchlist', 'id', 
        'user_id = :user_id AND content_id = :content_id', 
        ['user_id' => $userId, 'content_id' => $contentId]
    ) ? true : false;
    
    // Check if content is in user's favorites
    $inFavorites = $db->selectOne('ott_favorites', 'id', 
        'user_id = :user_id AND content_id = :content_id', 
        ['user_id' => $userId, 'content_id' => $contentId]
    ) ? true : false;
    
    echo json_encode([
        'success' => true,
        'content' => [
            'id' => $content['id'],
            'title' => $content['title'],
            'title_tamil' => $content['title_tamil'],
            'description' => $content['description'],
            'content_type' => $content['content_type'],
            'genre' => $content['genre'],
            'duration' => $content['duration'],
            'release_year' => $content['release_year'],
            'rating' => $content['rating'],
            'video_url' => $content['video_url'],
            'trailer_url' => $content['trailer_url'],
            'thumbnail_url' => $content['thumbnail_url'],
            'poster_url' => $content['poster_url'],
            'is_featured' => $content['is_featured'],
            'is_new_release' => $content['is_new_release'],
            'requires_premium' => $content['requires_premium'],
            'age_rating' => $content['age_rating'],
            'language' => $content['language'],
            'views' => $content['views'],
            'average_rating' => round($averageRating, 1),
            'total_reviews' => $totalReviews,
            'categories' => $categories,
            'episodes' => $episodes,
            'reviews' => $reviews,
            'watch_progress' => $watchProgress,
            'in_watchlist' => $inWatchlist,
            'in_favorites' => $inFavorites
        ]
    ]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>





