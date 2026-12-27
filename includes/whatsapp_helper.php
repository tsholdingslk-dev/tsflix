<?php
/**
 * WhatsApp Helper for TSFlix
 * Handles sending automated alerts to administrators via WhatsApp API.
 */

if (!class_exists('Database')) {
    require_once dirname(__DIR__) . '/database.php';
}

class WhatsAppHelper {
    
    /**
     * Send a WhatsApp message to an arbitrary number
     * @param string $to The recipient's phone number
     * @param string $message The message content
     * @return bool Success or failure
     */
    public static function sendMessage($to, $message) {
        $db = new Database();
        
        // Fetch Settings from Database
        $sysSettings = $db->select('system_settings', '*');
        $config = [];
        foreach ($sysSettings as $s) {
            $config[$s['setting_key']] = $s['setting_value'];
        }

        $apiUrl = $config['whatsapp_api_url'] ?? WHATSAPP_API_URL;
        $apiKey = $config['whatsapp_api_key'] ?? WHATSAPP_API_KEY;
        $senderNumber = $config['admin_whatsapp_number'] ?? ADMIN_WHATSAPP_NUMBER;
        
        // Clean and format recipient's phone number to 947XXXXXXXX format (without '+' or leading '0')
        $clean_to = preg_replace('/[^0-9]/', '', $to);
        if (substr($clean_to, 0, 1) === '0') {
            $clean_to = '94' . substr($clean_to, 1);
        }
        if (strlen($clean_to) === 9) {
            $clean_to = '94' . $clean_to;
        }

        // Clean and format sender's phone number
        $clean_sender = preg_replace('/[^0-9]/', '', $senderNumber);
        if (substr($clean_sender, 0, 1) === '0') {
            $clean_sender = '94' . substr($clean_sender, 1);
        }
        if (strlen($clean_sender) === 9) {
            $clean_sender = '94' . $clean_sender;
        }

        // Ensure API URL ends with '/send-message'
        $apiUrl = rtrim($apiUrl ?: 'http://localhost:3000', '/');
        if (strpos($apiUrl, 'send-message') === false) {
            $apiUrl .= '/send-message';
        }

        $payload = json_encode([
            'phone' => $clean_to,
            'message' => $message
        ]);

        try {
            $ch = curl_init($apiUrl);
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST');
            curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 15);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Content-Type: application/json',
                'Content-Length: ' . strlen($payload)
            ]);
            
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            
            return ($httpCode >= 200 && $httpCode < 300);
        } catch (Exception $e) {
            error_log("WhatsApp Send Error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Send a WhatsApp message to the admin
     * @param string $message The message content
     * @return bool Success or failure
     */
    public static function sendAdminAlert($message) {
        $db = new Database();
        
        // Fetch Settings from Database
        $sysSettings = $db->select('system_settings', '*');
        $config = [];
        foreach ($sysSettings as $s) {
            $config[$s['setting_key']] = $s['setting_value'];
        }

        $adminNumber = $config['admin_whatsapp_number'] ?? ADMIN_WHATSAPP_NUMBER;
        
        return self::sendMessage($adminNumber, $message);
    }

    /**
     * Notify admin of a new virtual card activation
     */
    public static function notifyCardActivation($username, $planName, $pin) {
        $msg = "🚀 *TSFlix Alert: Card Activated*\n\n" .
               "👤 User: $username\n" .
               "🎟 Plan: $planName\n" .
               "🔑 PIN: $pin\n" .
               "📅 Date: " . date('Y-m-d H:i:s');
        return self::sendAdminAlert($msg);
    }

    /**
     * Parse User Agent to extract OS and phone model/device info
     */
    public static function getDeviceDetails($userAgent) {
        $os = "Unknown OS";
        $device = "Unknown Device";
        if (empty($userAgent)) {
            return ['os' => $os, 'device' => $device];
        }
        if (preg_match('/iphone/i', $userAgent)) {
            $os = "iOS";
            $device = "iPhone";
        } elseif (preg_match('/ipad/i', $userAgent)) {
            $os = "iOS";
            $device = "iPad";
        } elseif (preg_match('/android/i', $userAgent)) {
            $os = "Android";
            if (preg_match('/\(([^)]+)\)/', $userAgent, $matches)) {
                $parts = explode(';', $matches[1]);
                foreach ($parts as $part) {
                    $part = trim($part);
                    if (stripos($part, 'android') === false && stripos($part, 'linux') === false && stripos($part, 'wv') === false && stripos($part, 'build') === false) {
                        $device = $part;
                        break;
                    }
                }
            }
        } elseif (preg_match('/windows/i', $userAgent)) {
            $os = "Windows";
            $device = "Desktop PC";
        } elseif (preg_match('/macintosh|mac os x/i', $userAgent)) {
            $os = "macOS";
            $device = "Mac Desktop";
        }
        return ['os' => $os, 'device' => $device];
    }

    /**
     * Notify admin of a new user registration
     */
    public static function notifyNewUser($username, $email, $method = 'Email', $userAgent = null) {
        $dev = self::getDeviceDetails($userAgent ?: ($_SERVER['HTTP_USER_AGENT'] ?? ''));
        $msg = "🆕 *TSFlix Alert: New User*\n\n" .
               "👤 Name: $username\n" .
               "📧 Email: $email\n" .
               "🔗 Method: $method\n" .
               "🖥 OS: " . $dev['os'] . "\n" .
               "📱 Device: " . $dev['device'] . "\n" .
               "📅 Date: " . date('Y-m-d H:i:s');
        return self::sendAdminAlert($msg);
    }

    /**
     * Notify admin of a user login
     */
    public static function notifyLogin($username, $email, $method = 'Google') {
        $msg = "🔑 *TSFlix Alert: User Login*\n\n" .
               "👤 User: $username\n" .
               "📧 Email: $email\n" .
               "🔗 Method: $method\n" .
               "📅 Date: " . date('Y-m-d H:i:s');
        return self::sendAdminAlert($msg);
    }

    /**
     * Notify admin of a QR Code Scan
     */
    public static function notifyQRScan($mobile, $movieOrPlan, $pin, $ip, $userAgent) {
        $dev = self::getDeviceDetails($userAgent);
        $msg = "📲 *TSFlix Alert: QR CODE SCANNED*\n\n" .
               "📞 Mobile/User: $mobile\n" .
               "🎬 Content: $movieOrPlan\n" .
               "🔑 PIN: $pin\n" .
               "🌐 IP: $ip\n" .
               "🖥 OS: " . $dev['os'] . "\n" .
               "📱 Device: " . $dev['device'] . "\n" .
               "📅 Date: " . date('Y-m-d H:i:s');
        return self::sendAdminAlert($msg);
    }

    /**
     * Notify admin of a movie rental or purchase
     */
    public static function notifyRental($username, $movieTitle) {
        $msg = "🎬 *TSFlix Alert: Movie Rented/Bought*\n\n" .
               "👤 User: $username\n" .
               "🎥 Movie: $movieTitle\n" .
               "📅 Date: " . date('Y-m-d H:i:s');
        return self::sendAdminAlert($msg);
    }

    /**
     * Notify admin of suspicious/illegal activities (multi-device, blocks, etc.)
     */
    public static function notifySuspiciousActivity($username, $actionType, $details) {
        $msg = "🚨 *TSFlix ALERT: Suspicious Activity*\n\n" .
               "👤 User/Identifier: $username\n" .
               "🛡 Action/Type: $actionType\n" .
               "📝 Details: $details\n" .
               "📅 Date: " . date('Y-m-d H:i:s');
        return self::sendAdminAlert($msg);
    }
}
