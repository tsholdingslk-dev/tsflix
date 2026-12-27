<?php
require 'config.php';
require 'database.php';

$db = new Database();

$movies = $db->query('SELECT id, title FROM movies');
echo "All Movies:\n";
print_r($movies);

$plans = $db->query('SELECT id, name FROM ott_plans');
echo "\nAll Plans:\n";
print_r($plans);
?>
