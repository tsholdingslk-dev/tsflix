<?php
require 'config.php';
require 'database.php';

$db = new Database();

// Get counts of cards generated in that period, grouped by movie_id and plan_id
$sql = "SELECT DATE(created_at) as date, movie_id, plan_id, COUNT(*) as count 
        FROM virtual_cards 
        WHERE created_at BETWEEN '2026-05-20 00:00:00' AND '2026-05-30 23:59:59'
        GROUP BY DATE(created_at), movie_id, plan_id";

$results = $db->query($sql);

echo "Cards generated between May 20 and May 30, 2026:\n";
print_r($results);

// Also fetch Mounamoli movie ID
$mounamoli = $db->selectOne('movies', 'id, title', 'title LIKE "%Mounamoli%" OR title LIKE "%மௌனமொழி%"');
echo "\nMounamoli Movie Info:\n";
print_r($mounamoli);

// Also fetch Mounamoli plan ID if exists
$mounamoli_plan = $db->selectOne('ott_plans', 'id, name', 'name LIKE "%Mounamoli%" OR name LIKE "%மௌனமொழி%"');
echo "\nMounamoli Plan Info:\n";
print_r($mounamoli_plan);
?>
