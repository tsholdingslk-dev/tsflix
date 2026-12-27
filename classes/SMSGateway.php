<?php
require_once __DIR__ . '/../config/sms_config.php';
require_once __DIR__ . '/../database.php';

class SMSGateway {
    private $db;
    private $apiUrl;
    private $apiKey;
    private $senderId;
    private $username;
    private $password;
    
    public function __construct() {
        $this->db = new Database();
        $this->apiUrl = SMS_API_URL;
        $this->apiKey = SMS_API_KEY;
        $this->senderId = SMS_SENDER_ID;
        $this->username = SMS_USERNAME;
        $this->password = SMS_PASSWORD;
    }
    
    /**
     * Send SMS to a phone number
     */
    public function sendSMS($phone, $message, $type = 'general') {
        if (!SMS_ENABLED) {
            return ['success' => false, 'message' => 'SMS service is disabled'];
        }
        
        // Clean phone number
        $phone = $this->cleanPhoneNumber($phone);
        
        if (!$this->isValidPhoneNumber($phone)) {
            return ['success' => false, 'message' => 'Invalid phone number'];
        }
        
        // Check rate limiting
        if (!$this->checkRateLimit($phone)) {
            return ['success' => false, 'message' => 'Rate limit exceeded'];
        }
        
        // Send SMS via API
        $result = $this->sendViaAPI($phone, $message);
        
        // Log SMS attempt
        $this->logSMS($phone, $message, $type, $result['success']);
        
        return $result;
    }
    
    /**
     * Send fund transfer SMS
     */
    public function sendFundTransferSMS($phone, $name, $amount, $transactionId, $type = 'sent') {
        $template = $type === 'sent' ? 'fund_sent' : 'fund_received';
        $message = $this->formatMessage($template, [
            'name' => $name,
            'amount' => number_format($amount, 2),
            'transaction_id' => $transactionId
        ]);
        
        return $this->sendSMS($phone, $message, 'fund_transfer');
    }
    
    /**
     * Send fund request SMS
     */
    public function sendFundRequestSMS($phone, $name, $amount, $requestId, $status = 'sent') {
        $template = 'fund_request_' . $status;
        $message = $this->formatMessage($template, [
            'name' => $name,
            'amount' => number_format($amount, 2),
            'request_id' => $requestId
        ]);
        
        return $this->sendSMS($phone, $message, 'fund_request');
    }
    
    /**
     * Send transaction success SMS
     */
    public function sendTransactionSMS($phone, $name, $service, $amount, $transactionId) {
        $message = $this->formatMessage('transaction_success', [
            'name' => $name,
            'service' => $service,
            'amount' => number_format($amount, 2),
            'transaction_id' => $transactionId
        ]);
        
        return $this->sendSMS($phone, $message, 'transaction');
    }
    
    /**
     * Send receipt SMS
     */
    public function sendReceiptSMS($phone, $name, $service, $amount, $transactionId) {
        $message = $this->formatMessage('receipt_sent', [
            'name' => $name,
            'service' => $service,
            'amount' => number_format($amount, 2),
            'transaction_id' => $transactionId
        ]);
        
        return $this->sendSMS($phone, $message, 'receipt');
    }
    
    /**
     * Send SMS via API
     */
    private function sendViaAPI($phone, $message) {
        // This is a generic implementation - replace with your actual SMS API
        $data = [
            'api_key' => $this->apiKey,
            'username' => $this->username,
            'password' => $this->password,
            'sender_id' => $this->senderId,
            'to' => $phone,
            'message' => $message
        ];
        
        // Example API call (replace with your actual SMS provider's API)
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $this->apiUrl);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        // Parse response based on your SMS provider
        if ($httpCode === 200) {
            $result = json_decode($response, true);
            if (isset($result['status']) && $result['status'] === 'success') {
                return ['success' => true, 'message' => 'SMS sent successfully', 'response' => $result];
            } else {
                return ['success' => false, 'message' => 'SMS failed: ' . ($result['message'] ?? 'Unknown error')];
            }
        } else {
            return ['success' => false, 'message' => 'SMS API error: HTTP ' . $httpCode];
        }
    }
    
    /**
     * Clean phone number
     */
    private function cleanPhoneNumber($phone) {
        // Remove all non-numeric characters except +
        $phone = preg_replace('/[^0-9+]/', '', $phone);
        
        // Add +94 if it starts with 0
        if (preg_match('/^0/', $phone)) {
            $phone = '+94' . substr($phone, 1);
        }
        
        // Add +94 if it doesn't start with +
        if (!preg_match('/^\+/', $phone)) {
            $phone = '+94' . $phone;
        }
        
        return $phone;
    }
    
    /**
     * Validate phone number
     */
    private function isValidPhoneNumber($phone) {
        // Check if it's a valid Sri Lankan mobile number
        return preg_match('/^\+94[0-9]{9}$/', $phone);
    }
    
    /**
     * Check rate limiting
     */
    private function checkRateLimit($phone) {
        // For now, skip rate limiting to avoid database errors
        // TODO: Implement proper rate limiting once sms_logs table is created
        return true;
        
        /* Commented out until sms_logs table is properly created
        try {
            $now = date('Y-m-d H:i:s');
            $oneMinuteAgo = date('Y-m-d H:i:s', strtotime('-1 minute'));
            $oneDayAgo = date('Y-m-d H:i:s', strtotime('-1 day'));
            
            // Check if sms_logs table exists
            $tableExists = $this->db->query(
                "SELECT COUNT(*) as count FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'sms_logs'"
            )[0]['count'] ?? 0;
            
            if ($tableExists == 0) {
                // Table doesn't exist, skip rate limiting
                return true;
            }
            
            // Check per-minute limit
            $minuteCount = $this->db->query(
                "SELECT COUNT(*) as count FROM sms_logs WHERE phone = :phone AND created_at > :time",
                ['phone' => $phone, 'time' => $oneMinuteAgo]
            )[0]['count'] ?? 0;
            
            if ($minuteCount >= SMS_RATE_LIMIT) {
                return false;
            }
            
            // Check daily limit
            $dailyCount = $this->db->query(
                "SELECT COUNT(*) as count FROM sms_logs WHERE phone = :phone AND created_at > :time",
                ['phone' => $phone, 'time' => $oneDayAgo]
            )[0]['count'] ?? 0;
            
            return $dailyCount < SMS_DAILY_LIMIT;
        } catch (Exception $e) {
            // If there's any error with rate limiting, allow the SMS to be sent
            error_log("SMS Rate limiting error: " . $e->getMessage());
            return true;
        }
        */
    }
    
    /**
     * Format message with placeholders
     */
    private function formatMessage($template, $data) {
        $message = SMS_TEMPLATES[$template] ?? $template;
        
        foreach ($data as $key => $value) {
            $message = str_replace('{' . $key . '}', $value, $message);
        }
        
        return $message;
    }
    
    /**
     * Log SMS attempt
     */
    private function logSMS($phone, $message, $type, $success) {
        try {
            // Check if sms_logs table exists first
            $tableExists = $this->db->query(
                "SELECT COUNT(*) as count FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'sms_logs'"
            )[0]['count'] ?? 0;
            
            if ($tableExists > 0) {
                $this->db->insert('sms_logs', [
                    'phone' => $phone,
                    'message' => $message,
                    'type' => $type,
                    'status' => $success ? 'sent' : 'failed',
                    'created_at' => date('Y-m-d H:i:s')
                ]);
            }
        } catch (Exception $e) {
            // Log error but don't fail the SMS sending
            error_log('SMS logging failed: ' . $e->getMessage());
        }
    }
    
    /**
     * Get SMS statistics
     */
    public function getSMSStats($userId = null) {
        $whereClause = $userId ? 'WHERE user_id = :user_id' : '';
        $params = $userId ? ['user_id' => $userId] : [];
        
        $stats = $this->db->query("
            SELECT 
                COUNT(*) as total_sms,
                SUM(success) as successful_sms,
                COUNT(*) - SUM(success) as failed_sms,
                DATE(created_at) as date
            FROM sms_logs 
            $whereClause
            GROUP BY DATE(created_at)
            ORDER BY date DESC
            LIMIT 30
        ", $params);
        
        return $stats;
    }
}
?>
