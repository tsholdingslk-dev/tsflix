<?php
require_once 'config.php';
require_once 'database.php';

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    $sql = "ALTER TABLE virtual_cards 
            ADD COLUMN IF NOT EXISTS movie_id int(11) DEFAULT NULL,
            ADD COLUMN IF NOT EXISTS mobile_number varchar(20) DEFAULT NULL,
            ADD COLUMN IF NOT EXISTS device_fingerprint varchar(255) DEFAULT NULL,
            ADD COLUMN IF NOT EXISTS ip_address varchar(50) DEFAULT NULL,
            ADD COLUMN IF NOT EXISTS max_views int(11) DEFAULT 3,
            ADD COLUMN IF NOT EXISTS view_count int(11) DEFAULT 0,
            ADD COLUMN IF NOT EXISTS secret_pin varchar(6) DEFAULT NULL";
            
    $conn->exec($sql);
    echo "Database updated successfully for QR system.";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
