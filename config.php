<?php
// Environment Detection
mb_internal_encoding("UTF-8");
header('Content-Type: text/html; charset=UTF-8');
$isLocal = in_array($_SERVER['HTTP_HOST'] ?? 'localhost', ['localhost', '127.0.0.1']);

// Database Configuration
if (getenv('MYSQLHOST')) {
    define('DB_HOST', getenv('MYSQLHOST'));
    define('DB_PORT', getenv('MYSQLPORT') ?: '3306');
    define('DB_NAME', getenv('MYSQLDATABASE') ?: 'railway');
    define('DB_USER', getenv('MYSQLUSER') ?: 'root');
    define('DB_PASS', getenv('MYSQLPASSWORD') ?: '');
} elseif ($isLocal) {
    define('DB_HOST', 'localhost');
    define('DB_PORT', '3306');
    define('DB_NAME', 'tsflix');
    define('DB_USER', 'root');
    define('DB_PASS', '');
} else {
    define('DB_HOST', 'localhost');
    define('DB_PORT', '3306');
    define('DB_NAME', 'kannagik_tsflixnewpro');
    define('DB_USER', 'kannagik_tsflixnewpro');
    define('DB_PASS', '19850108@ASDasd');
}

// App Configuration
define('APP_NAME', 'Tsflix');
define('APP_VERSION', '1.1.0');

// Dynamic APP_URL Detection
if ($isLocal) {
    // Localhost XAMPP
    define('APP_URL', 'http://localhost/tsflix');
} else {
    // Production (Railway or custom domain)
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') ? 'https' : 'http';
    define('APP_URL', $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'tsflix.net'));
}

// Security
define('ENCRYPTION_KEY', 'your-secret-key-here');
define('SESSION_TIMEOUT', 3600); // 1 hour

// Theme Configuration
define('DEFAULT_THEME', 'ezlanka');

// File Upload
define('UPLOAD_PATH', 'uploads/');
define('MAX_FILE_SIZE', 5242880); // 5MB

// Error Reporting
// Secure internal debug: Add ?debug=ts-secret to URL to see errors on live domain
$isDebug = (isset($_GET['debug']) && $_GET['debug'] === 'ts-secret');
error_reporting($isLocal || $isDebug ? E_ALL : 0);
ini_set('display_errors', $isLocal || $isDebug ? 1 : 0);

// Timezone
date_default_timezone_set('Asia/Colombo');

// Currency Configuration
define('DEFAULT_CURRENCY', 'LKR');
define('CURRENCY_CONVERSION_RATE', 300.00); // 1 USD = 300 LKR (Example rate)
define('CURRENCY_API_URL', 'https://api.exchangerate-api.com/v4/latest/USD');

// WebXPay Configuration
define('WEBXPAY_PUBLIC_KEY', '-----BEGIN PUBLIC KEY-----
MIGfMA0GCSqGSIb3DQEBAQUAA4GNADCBiQKBgQC912HykxDIDVZeyDPJU4pA0imf
3nWsuyJgb3zTsnN8B0mFX6u5squ5NQcnQO3L8uQ56b4/isHBgiyKwfMr4cpEpCTY
/t1WSdJ5EokCI/F7hCM7aSSSY85S7IY0ic6pKR4WbaOYmVAkMn5gC0bEPtosmPLz
gh8Lo3b8UsjPq2W26QIDAQAB
-----END PUBLIC KEY-----');

// Google Authentication - Replace with your actual Client ID from Google Cloud Console
define('GOOGLE_CLIENT_ID', '812736199192-90ku3it0amiufhadoga2mqs2lkhq4uuk.apps.googleusercontent.com');

// WhatsApp API Configuration
define('WHATSAPP_API_URL', 'https://bot.yourpayit.xyz/'); // Change to your API endpoint
define('WHATSAPP_API_KEY', '75K6Fsqy9GSPTJfKlSxaZYLZK7L9QH');
define('ADMIN_WHATSAPP_NUMBER', '94759189329'); // Admin's phone number

// PayPal Configuration
define('PAYPAL_CLIENT_ID', 'AVvWjXwy3RiFhpSBdpfbjU44fWSy7G-GLmgzynMJ4JGU9tpyhgxFF7qO6G9WpnYXaQFdQU95L6TdzIS6'); 
define('PAYPAL_SECRET', 'EHU7dSJcBg6mkzcR_j2KNZp0CoGi4xgtAcXDg-83nU_sbPu8k3mFGZTKum_iDPj9RhbryzLUDj4as-U_');
define('PAYPAL_MODE', 'live'); // sandbox or live

// Session will be started in individual files as needed
?>
