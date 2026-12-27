<?php
/**
 * Database Configuration for TsFlix
 * Copy this file to config.php and update with your cPanel database details
 */

// Database Configuration
define('DB_HOST', 'localhost'); // Usually 'localhost' for cPanel
define('DB_NAME', 'your_database_name'); // Your cPanel database name
define('DB_USER', 'your_database_username'); // Your cPanel database username
define('DB_PASS', 'your_database_password'); // Your cPanel database password
define('DB_CHARSET', 'utf8mb4');

// Site Configuration
define('SITE_NAME', 'TsFlix');
define('SITE_URL', 'https://yourdomain.com'); // Your domain name
define('SITE_EMAIL', 'admin@yourdomain.com');

// API Configuration (Update with your actual API details)
define('API_USERNAME', 'your_api_username');
define('API_PASSWORD', 'your_api_password');
define('API_URL', 'https://api.example.com');

// Security Configuration
define('JWT_SECRET', 'your_jwt_secret_key_here'); // Generate a random string
define('ENCRYPTION_KEY', 'your_encryption_key_here'); // Generate a random string

// File Upload Configuration
define('UPLOAD_PATH', 'uploads/');
define('MAX_FILE_SIZE', 10485760); // 10MB in bytes

// Email Configuration (if using email features)
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', 'your_email@gmail.com');
define('SMTP_PASSWORD', 'your_app_password');
define('SMTP_FROM_EMAIL', 'noreply@yourdomain.com');
define('SMTP_FROM_NAME', 'TsFlix');

// Commission Configuration
define('DEFAULT_COMMISSION_RATE', 2.0); // Default commission rate in percentage
define('MIN_COMMISSION_RATE', 0.1); // Minimum commission rate
define('MAX_COMMISSION_RATE', 10.0); // Maximum commission rate

// Movie Subscription Configuration
define('DEFAULT_DEVICE_LIMIT', 1);
define('MAX_DEVICE_LIMIT', 10);
define('SUBSCRIPTION_GRACE_PERIOD', 24); // Hours

// Advertisement Configuration
define('AD_CLICK_EXPIRY', 24); // Hours
define('MAX_ADS_PER_PAGE', 3);

// Timezone
date_default_timezone_set('Asia/Colombo');

// Error Reporting (Set to 0 in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Session Configuration
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_secure', 0); // Set to 1 if using HTTPS

?>



