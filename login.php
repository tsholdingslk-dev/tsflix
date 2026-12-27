<?php
session_start();
require_once 'config.php';
require_once 'database.php';
@include_once 'includes/whatsapp_helper.php';

$db = new Database();
$error = '';

$redirect = isset($_GET['redirect']) ? $_GET['redirect'] : (isset($_POST['redirect']) ? $_POST['redirect'] : '');
if ($redirect && (strpos($redirect, 'http') === 0 || strpos($redirect, '//') === 0)) {
    $redirect = '';
}
if (empty($redirect) && isset($_SESSION['content_id']) && $_SESSION['content_id'] > 0) {
    $redirect = 'watch.php?id=' . $_SESSION['content_id'];
}


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifier = trim($_POST['identifier'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($identifier) || empty($password)) {
        $error = "Please fill in all fields.";
    } else {
        try {
            // Format identifier if it looks like a phone number to allow seamless login via phone
            $phoneClean = preg_replace('/[^0-9]/', '', $identifier);
            if (substr($phoneClean, 0, 1) === '0') {
                $phoneClean = '94' . substr($phoneClean, 1);
            }
            if (strlen($phoneClean) === 9) {
                $phoneClean = '94' . $phoneClean;
            }
            
            $user = $db->selectOne('users', '*', '(email = :id OR username = :id OR phone = :id OR phone = :phone)', [
                'id' => $identifier,
                'phone' => $phoneClean
            ]);
            
            if ($user && password_verify($password, $user['password'])) {
                if ($user['is_active'] == 0) {
                    $error = "Your account is inactive. Please contact support.";
                } else {
                    // Success - check device restrictions for non-admins
                    if ($user['role'] !== 'admin') {
                        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
                        $fingerprint = md5($userAgent);
                        
                        // Check if there are ANY registered devices for this user
                        $registeredDevices = $db->select('user_devices', '*', 'user_id = :uid', ['uid' => $user['id']]);
                        
                        if (empty($registeredDevices)) {
                            // Register and approve current device if none exists
                            $dev = WhatsAppHelper::getDeviceDetails($userAgent);
                            $db->insert('user_devices', [
                                'user_id' => $user['id'],
                                'device_fingerprint' => $fingerprint,
                                'os' => $dev['os'],
                                'device' => $dev['device'],
                                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? '',
                                'is_approved' => 1
                            ]);
                            $hasDeviceMatch = true;
                        } else {
                            // Check if current fingerprint is registered
                            $hasDeviceMatch = false;
                            foreach ($registeredDevices as $rd) {
                                if ($rd['device_fingerprint'] === $fingerprint) {
                                    $hasDeviceMatch = true;
                                    break;
                                }
                            }
                        }

                        if (!$hasDeviceMatch) {
                            // Unauthorized secondary device! Block login, notify admin and user!
                            $dev = WhatsAppHelper::getDeviceDetails($userAgent);
                            
                            if (class_exists('WhatsAppHelper')) {
                                $details = "Attempted login from unapproved device. OS: " . $dev['os'] . " | Model: " . $dev['device'] . " | IP: " . ($_SERVER['REMOTE_ADDR'] ?? '');
                                WhatsAppHelper::notifySuspiciousActivity($user['username'], 'Multi-Device Login Blocked', $details);
                                
                                // Send WhatsApp warning to the user
                                if (!empty($user['phone'])) {
                                    $user_warn_msg = "வணக்கம்! ⚠️\n\n" .
                                                     "வேறு ஒரு சாதனத்தில் இருந்து உங்களின் TSFlix கணக்கில் உள்நுழைய முயற்சி செய்யப்பட்டுள்ளது.\n\n" .
                                                     "பாதுகாப்பு காரணங்களுக்காக இந்த உள்நுழைவு தடுக்கப்பட்டுள்ளது. இது நீங்கள் இல்லை என்றால், தயவுசெய்து எங்களை தொடர்பு கொள்ளவும்.";
                                    WhatsAppHelper::sendMessage($user['phone'], $user_warn_msg);
                                }
                            }
                            
                            $error = "This account is already registered on another device (Unauthorized Device).";
                        } else {
                            // Proceed to login
                            $_SESSION['user_id'] = $user['id'];
                            $_SESSION['username'] = $user['username'];
                            $_SESSION['role'] = $user['role'];
                            $_SESSION['full_name'] = $user['full_name'];

                            if (!empty($redirect)) {
                                header('Location: ' . $redirect);
                            } else {
                                header('Location: dashboard.php');
                            }
                            exit();
                        }
                    } else {
                        // Admin login
                        $_SESSION['user_id'] = $user['id'];
                        $_SESSION['username'] = $user['username'];
                        $_SESSION['role'] = $user['role'];
                        $_SESSION['full_name'] = $user['full_name'];

                        header('Location: admin_dashboard.php');
                        exit();
                    }
                }
            } else {
                $error = "Invalid email/username or password.";
            }
        } catch (Exception $e) {
            $error = "An error occurred. Please try again.";
            error_log($e->getMessage());
        }
    }
}

// Handle Google Login POST or GET
if (isset($_POST['credential']) || isset($_GET['credential'])) {
    $jwt = $_POST['credential'] ?? $_GET['credential'];
    $parts = explode('.', $jwt);
    if (count($parts) === 3) {
        $payload = json_decode(base64_decode(str_replace(['-', '_'], ['+', '/'], $parts[1])), true);
        if ($payload && isset($payload['email']) && $payload['aud'] === GOOGLE_CLIENT_ID) {
            $email = $payload['email'];
            $name = $payload['name'] ?? 'Google User';
            $googleId = $payload['sub'];
            
            $user = $db->selectOne("SELECT * FROM users WHERE google_id = :gid OR email = :email", ['gid' => $googleId, 'email' => $email]);
            
            if ($user) {
                if (!$user['google_id']) {
                    $db->update('users', ['google_id' => $googleId], 'id = :id', ['id' => $user['id']]);
                }
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['full_name'] = $user['full_name'];
                
                // Notify Admin (Optional)
                if (class_exists('WhatsAppHelper')) {
                    WhatsAppHelper::notifyLogin($user['username'], $email, 'Google');
                }
                
                $target = !empty($redirect) ? $redirect : ($user['role'] === 'admin' ? 'admin_dashboard.php' : 'dashboard.php');
                header('Location: ' . $target);
                exit();
            } else {
                $baseUsername = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $name));
                $username = $baseUsername . mt_rand(100, 999);
                $userId = $db->insert('users', [
                    'email' => $email, 'username' => $username, 'full_name' => $name,
                    'password' => password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT),
                    'role' => 'member', 'google_id' => $googleId, 'is_active' => 1, 'created_at' => date('Y-m-d H:i:s')
                ]);
                if ($userId) {
                    $_SESSION['user_id'] = $userId;
                    $_SESSION['username'] = $username;
                    $_SESSION['role'] = 'member';
                    $_SESSION['full_name'] = $name;
                    
                    // Notify Admin of NEW Google Registration (Optional)
                    if (class_exists('WhatsAppHelper')) {
                        WhatsAppHelper::notifyNewUser($username, $email, 'Google');
                    }
                    
                    $target = !empty($redirect) ? $redirect : 'dashboard.php';
                    header('Location: ' . $target);
                    exit();
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?php echo APP_NAME; ?></title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700;900&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['Outfit', 'sans-serif'] },
                }
            }
        }
    </script>
    <style>
        :root {
            --red: #e50914;
            --grad: linear-gradient(135deg, #e50914, #b5179e, #7209b7);
        }
        body { background: #050508; color: #e5e5e5; }
        .glass-box { background: rgba(20, 20, 20, 0.6); backdrop-filter: blur(40px); border: 1px solid rgba(255,255,255,0.05); }
        .ts { background: var(--grad); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        .btn-premium { background: var(--grad); transition: 0.3s ease; }
        .btn-premium:hover { transform: translateY(-2px); box-shadow: 0 10px 20px rgba(229, 9, 20, 0.3); }
        .input-field { background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); transition: 0.3s; }
        .input-field:focus { border-color: var(--red); background: rgba(255,255,255,0.1); outline: none; }
    </style>
    <script src="https://accounts.google.com/gsi/client" async defer></script>
</head>
<body class="min-h-screen flex items-center justify-center px-4 py-8 pb-28 lg:pb-8 relative">
    
    <!-- Background Decor -->
    <div class="absolute -top-20 -left-20 w-96 h-96 bg-netflix/20 rounded-full blur-[100px]"></div>
    <div class="absolute -bottom-20 -right-20 w-96 h-96 bg-purple-600/10 rounded-full blur-[100px]"></div>
 
    <div class="max-w-md w-full relative z-10">
        <div class="text-center mb-10">
            <a href="index.php" class="inline-flex items-center gap-2 mb-4">
                <i class="fas fa-film text-netflix text-4xl"></i>
                <span class="text-3xl font-black uppercase tracking-tighter">
                    <span class="ts">TS</span>FLIX
                </span>
            </a>
            <h1 class="text-2xl font-bold">Welcome Back</h1>
            <p class="text-gray-500 mt-2">Login to access your premium library</p>
        </div>
 
        <div class="glass-box p-6 md:p-10 rounded-[20px] md:rounded-[30px] shadow-2xl">
            <?php if ($error): ?>
                <div class="bg-red-500/10 border border-red-500/20 text-red-500 px-4 py-3 rounded-xl mb-6 text-sm font-bold flex items-center gap-3">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <form action="login.php<?php echo !empty($redirect) ? '?redirect=' . urlencode($redirect) : ''; ?>" method="POST" class="space-y-6">
                <?php if (!empty($redirect)): ?>
                    <input type="hidden" name="redirect" value="<?php echo htmlspecialchars($redirect); ?>">
                <?php endif; ?>
                <div>
                    <label class="block text-xs font-black uppercase tracking-widest text-gray-500 mb-2 ml-1">Email or Phone Number</label>
                    <div class="relative">
                        <i class="fas fa-envelope absolute left-4 top-1/2 -translate-y-1/2 text-gray-600"></i>
                        <input type="text" name="identifier" class="input-field w-full py-4 pl-12 pr-4 rounded-xl font-semibold" placeholder="Enter your email or phone number" required>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-black uppercase tracking-widest text-gray-500 mb-2 ml-1">Password</label>
                    <div class="relative">
                        <i class="fas fa-lock absolute left-4 top-1/2 -translate-y-1/2 text-gray-600"></i>
                        <input type="password" name="password" class="input-field w-full py-4 pl-12 pr-4 rounded-xl font-semibold" placeholder="••••••••" required>
                    </div>
                </div>

                <div class="flex items-center justify-between text-xs font-bold uppercase tracking-widest mb-4">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" class="accent-netflix"> Remember Me
                    </label>
                    <a href="forgot-password.php" class="text-netflix hover:underline">Forgot Password?</a>
                </div>

                <button type="submit" class="w-full btn-premium py-4 rounded-xl font-black text-lg uppercase tracking-widest mt-4">
                    Sign In
                </button>
            </form>

            <div class="my-6 flex items-center gap-4 text-gray-700">
                <div class="h-px bg-white/5 flex-grow"></div>
                <span class="text-[10px] font-black uppercase tracking-widest text-gray-500">OR CONTINUE WITH</span>
                <div class="h-px bg-white/5 flex-grow"></div>
            </div>

            <div id="g_id_onload"
                 data-client_id="<?php echo GOOGLE_CLIENT_ID; ?>"
                 data-context="signin"
                 data-ux_mode="popup"
                 data-login_uri="<?php echo APP_URL; ?>/login.php"
                 data-auto_prompt="false">
            </div>

            <div class="g_id_signin"
                 data-type="standard"
                 data-shape="rectangular"
                 data-theme="dark"
                 data-text="signin_with"
                 data-size="large"
                 data-logo_alignment="left"
                 data-width="100%">
            </div>

            <div class="mt-10 pt-10 border-t border-white/5 text-center text-sm text-gray-500">
                Don't have an account? <a href="register.php" class="text-white font-black hover:text-netflix transition">JOIN NOW</a>
            </div>
        </div>

        <div class="mt-8 text-center">
            <a href="index.php" class="text-gray-600 hover:text-white transition text-xs font-bold uppercase tracking-[0.2em] flex items-center justify-center gap-2">
                <i class="fas fa-arrow-left"></i> Back to Home
            </a>
        </div>
    </div>

    <?php include 'includes/mobile_nav.php'; ?>
</body>
</html>
