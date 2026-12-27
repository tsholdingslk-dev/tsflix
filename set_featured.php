<?php
require_once 'config.php';
require_once 'database.php';

$db = new Database();

// Mark the latest 3 movies as featured so the slider is not empty
$latestMovies = $db->select('movies', 'id', 'status = "Active"', [], 'id DESC LIMIT 3');

foreach($latestMovies as $movie) {
    $db->update('movies', ['featured' => 1], 'id = :id', ['id' => $movie['id']]);
}

echo "Success! The latest 3 movies are now marked as FEATURED. Your dashboard slider will now show them.";
?>
