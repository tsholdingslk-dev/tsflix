<?php
require_once 'database.php';
$db = new Database();

try {
    // 1. Add trailer_url column to movies
    $db->execute("ALTER TABLE movies ADD COLUMN IF NOT EXISTS trailer_url VARCHAR(500) AFTER bunny_video_id");
    echo "Column 'trailer_url' added successfully.\n";

    // 2. Create movie_reviews table
    $db->execute("
        CREATE TABLE IF NOT EXISTS `movie_reviews` (
          `id` int(11) NOT NULL AUTO_INCREMENT,
          `movie_id` int(11) NOT NULL,
          `user_id` int(11) NOT NULL,
          `rating` int(11) NOT NULL DEFAULT 5,
          `comment` text,
          `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'approved',
          `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY (`id`),
          KEY `idx_movie` (`movie_id`),
          KEY `idx_user` (`user_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
    echo "Table 'movie_reviews' created successfully.\n";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
