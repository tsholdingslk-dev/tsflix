<?php
require_once 'config.php';
require_once 'database.php';

$db = new Database();

// Create system_settings table
$sql = "CREATE TABLE IF NOT EXISTS system_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)";

try {
    $db->getConnection()->exec($sql);
    
    // Seed initial WhatsApp settings from config.php
    $initialSettings = [
        'whatsapp_api_url' => WHATSAPP_API_URL,
        'whatsapp_api_key' => WHATSAPP_API_KEY,
        'admin_whatsapp_number' => ADMIN_WHATSAPP_NUMBER
    ];
    
    foreach ($initialSettings as $key => $val) {
        $exists = $db->selectOne('system_settings', 'id', 'setting_key = :k', ['k' => $key]);
        if (!$exists) {
            $db->insert('system_settings', ['setting_key' => $key, 'setting_value' => $val]);
        }
    }
    
    echo "Success! Database table 'system_settings' created and seeded.";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
