<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config.php';
require_once 'database.php';

try {
    $db = new Database();
    echo "Database connection successful.<br>";
    
    // Check tables
    $tables = ['users', 'ott_plans', 'virtual_cards'];
    foreach ($tables as $table) {
        try {
            $db->query("SELECT 1 FROM $table LIMIT 1");
            echo "Table '$table' exists.<br>";
        } catch (Exception $e) {
            echo "Table '$table' DOES NOT exist or error: " . $e->getMessage() . "<br>";
        }
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
