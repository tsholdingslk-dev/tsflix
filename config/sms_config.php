<?php
/**
 * SMS Gateway Configuration
 * Add your SMS API credentials here
 */

// SMS Gateway Settings
define('SMS_ENABLED', true); // Set to false to disable SMS
define('SMS_API_URL', 'https://api.smsprovider.com/send'); // Replace with your SMS API URL
define('SMS_API_KEY', 'your_api_key_here'); // Replace with your actual API key
define('SMS_SENDER_ID', 'TSFLIX'); // Your sender ID
define('SMS_USERNAME', 'your_username'); // Your SMS API username
define('SMS_PASSWORD', 'your_password'); // Your SMS API password

// SMS Templates
define('SMS_TEMPLATES', [
    'fund_sent' => 'Dear {name}, Your fund transfer of LKR {amount} has been sent successfully via Tsflix. Transaction ID: {transaction_id}. Thank you!',
    'fund_received' => 'Dear {name}, You have received LKR {amount} from {sender} via Tsflix. Transaction ID: {transaction_id}. Thank you!',
    'fund_request_sent' => 'Dear {name}, Your fund request of LKR {amount} has been submitted successfully. Request ID: {request_id}. We will process it soon. Thank you!',
    'fund_request_approved' => 'Dear {name}, Your fund request of LKR {amount} has been approved and credited to your account. Request ID: {request_id}. Thank you!',
    'fund_request_rejected' => 'Dear {name}, Your fund request of LKR {amount} has been rejected. Request ID: {request_id}. Please contact support for details.',
    'transaction_success' => 'Dear {name}, Your {service} transaction of LKR {amount} was successful. Transaction ID: {transaction_id}. Thank you for using Tsflix!',
    'receipt_sent' => 'Dear {name}, Your receipt for {service} transaction of LKR {amount} has been sent. Transaction ID: {transaction_id}. Thank you!'
]);

// SMS Rate Limiting (optional)
define('SMS_RATE_LIMIT', 5); // Max SMS per minute per user
define('SMS_DAILY_LIMIT', 50); // Max SMS per day per user
?>

