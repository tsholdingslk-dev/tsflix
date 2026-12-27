<?php
session_start();
require_once '../config.php';
require_once '../database.php';
require_once '../includes/whatsapp_helper.php';

// Debug: Enable error reporting for this file to see what's wrong
error_reporting(E_ALL);
ini_set('display_errors', 1);

$db = new Database();

// Handle the request
$jwt = $_POST['credential'] ?? $_GET['credential'] ?? null;

if ($jwt) {
    
    // Decode the JWT
    // NOTE: In production, it's recommended to use Google's PHP Client Library to verify signatures
    $parts = explode('.', $jwt);
    if (count($parts) !== 3) {
        die("Invalid token format");
    }
    
    $payload = json_decode(base64_decode(str_replace(['-', '_'], ['+', '/'], $parts[1])), true);
    
    if ($payload && isset($payload['email'])) {
        // Validate Audience (matches our Client ID)
        if ($payload['aud'] !== GOOGLE_CLIENT_ID) {
            die("Invalid audience");
        }
        
        // Validate Issuer
        if ($payload['iss'] !== 'accounts.google.com' && $payload['iss'] !== 'https://accounts.google.com') {
            die("Invalid issuer");
        }

        $email = $payload['email'];
        $name = $payload['name'] ?? 'Google User';
        $googleId = $payload['sub'];
        $picture = $payload['picture'] ?? null;
        
        // 1. Check if user exists by google_id first (most secure)
        $user = $db->selectOne("SELECT * FROM users WHERE google_id = :gid", ['gid' => $googleId]);
        
        // 2. If not found by google_id, check by email
        if (!$user) {
            $user = $db->selectOne("SELECT * FROM users WHERE email = :email", ['email' => $email]);
            
            // If found by email, link the google_id to this account
            if ($user) {
                $db->update('users', ['google_id' => $googleId], 'id = :id', ['id' => $user['id']]);
            }
        }
        
        if ($user) {
            // Log them in
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['full_name'] = $user['full_name'];
            
            // Redirect to dashboard
            $redirect = ($user['role'] === 'admin') ? '../admin_dashboard.php' : '../dashboard.php';
            header("Location: $redirect");
            exit();
        } else {
            // 3. Create new user
            // Generate a clean username from name
            $baseUsername = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $name));
            $username = $baseUsername . mt_rand(100, 999);
            
            // Ensure username uniqueness
            while ($db->selectOne("SELECT id FROM users WHERE username = :u", ['u' => $username])) {
                $username = $baseUsername . mt_rand(1000, 9999);
            }

            $userId = $db->insert('users', [
                'email' => $email,
                'username' => $username,
                'full_name' => $name,
                'password' => password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT), // Secure random password
                'role' => 'member',
                'google_id' => $googleId,
                'is_active' => 1,
                'created_at' => date('Y-m-d H:i:s')
            ]);
            
            if ($userId) {
                $_SESSION['user_id'] = $userId;
                $_SESSION['username'] = $username;
                $_SESSION['role'] = 'member';
                $_SESSION['full_name'] = $name;
                
                // Trigger WhatsApp Alert if helper exists
                if (class_exists('WhatsAppHelper')) {
                    WhatsAppHelper::notifyNewUser($name, $email, 'Google');
                }
                
                header('Location: ../dashboard.php');
                exit();
            }
        }
    }
}

header('Location: ../login.php?error=google_failed');
exit();
