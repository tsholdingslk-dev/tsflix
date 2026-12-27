<?php
/**
 * TSFlix Production Configuration Template
 * Rename this file to config.php on your cPanel server.
 */

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'yourdomain_tsflix'); // Replace with your cPanel DB Name
define('DB_USER', 'yourdomain_tsuser'); // Replace with your cPanel DB User
define('DB_PASS', 'your_secure_password'); // Replace with your cPanel DB Password

// Application URL
define('APP_URL', 'https://yourdomain.com'); // Replace with your actual domain

// Error Reporting (Disabled for Production)
error_reporting(0);
ini_set('display_errors', 0);

// Session Settings
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_secure', 1); // Set to 1 if using HTTPS

// Timezone
date_default_timezone_set('Asia/Colombo');

/**
 * PRO TIP: 
 * Ensure your uploads/ folder has 755 or 777 permissions
 * depending on your hosting provider's security policy.
 */
?>
