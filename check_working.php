<?php
require_once 'config.php';
require_once 'database.php';

header('Content-Type: application/json');

$response = [
    'status' => 'unknown',
    'database' => 'disconnected',
    'php_version' => PHP_VERSION,
    'server' => $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown',
    'is_local' => $isLocal,
    'app_url' => APP_URL,
    'errors' => []
];

try {
    $db = new Database();
    $conn = $db->getConnection();
    if ($conn) {
        $response['database'] = 'connected';
        
        // Check if basic tables exist
        $stmt = $conn->query("SHOW TABLES");
        $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
        $response['tables'] = $tables;
        
        if (empty($tables)) {
            $response['status'] = 'warning';
            $response['message'] = 'Database connected but no tables found.';
        } else {
            $response['status'] = 'success';
            $response['message'] = 'System is working and database is connected.';
        }
    }
} catch (Exception $e) {
    $response['status'] = 'error';
    $response['database'] = 'failed';
    $response['message'] = $e->getMessage();
    $response['errors'][] = $e->getMessage();
}

echo json_encode($response, JSON_PRETTY_PRINT);
