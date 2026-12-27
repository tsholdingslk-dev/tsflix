<?php
require_once 'config.php';
require_once 'database.php';

try {
    $db = new Database();
    $results = $db->query("DESCRIBE users");
    echo json_encode($results, JSON_PRETTY_PRINT);
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
