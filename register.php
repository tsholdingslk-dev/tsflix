<?php
session_start();
require_once 'config.php';
require_once 'database.php';
@include_once 'includes/whatsapp_helper.php';

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

$error = '';
$success = '';


if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email'] ?? '');
    $fullName = trim($_POST['full_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    
    // Validation
    if (empty($fullName)) {
        $error = 'Please enter your full name.';
    } elseif (empty($email) && empty($phone)) {
        $error = 'Please enter either a phone number or an email address.';
    } elseif (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (!empty($phone) && (!preg_match('/^[0-9+\-\s()+]+$/', $phone) || strlen(preg_replace('/[^0-9]/', '', $phone)) < 9)) {
        $error = 'Please enter a valid phone number.';
    } else {
        $db = new Database();
        
        $cleanPhone = null;
        if (!empty($phone)) {
            // Clean phone number (remove spaces, dashes, parentheses)
            $cleanPhone = preg_replace('/[^0-9]/', '', $phone);
            
            // AUTOMATIC 94 PREFIX LOGIC
            if (substr($cleanPhone, 0, 1) === '0') {
                $cleanPhone = '94' . substr($cleanPhone, 1);
            }
            if (strlen($cleanPhone) === 9) {
                $cleanPhone = '94' . $cleanPhone;
            }
        }
        
        // Mock email generation if email is empty but phone is provided
        if (empty($email) && !empty($cleanPhone)) {
            $email = $cleanPhone . '@tsflix.local';
        }
        
        // Check if email or phone already exists
        $whereClauses = [];
        $params = [];
        if (!empty($email)) {
            $whereClauses[] = 'email = :email';
            $params['email'] = $email;
        }
        if (!empty($cleanPhone)) {
            $whereClauses[] = 'phone = :phone';
            $params['phone'] = $cleanPhone;
        }
        
        $existingUser = null;
        if (!empty($whereClauses)) {
            $existingUser = $db->selectOne('users', '*', implode(' OR ', $whereClauses), $params);
        }
        
        if ($existingUser) {
            if (!empty($email) && $existingUser['email'] === $email) {
                $error = 'Email address already registered. Please use a different email or try logging in.';
            } else {
                $error = 'Phone number already registered. Please use a different phone number.';
            }
        } else {
            try {
                // Generate a secure, unique username based on Full Name
                $baseUsername = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $fullName));
                if (empty($baseUsername)) {
                    $baseUsername = 'user';
                }
                
                $isUnique = false;
                $username = '';
                while (!$isUnique) {
                    $username = $baseUsername . mt_rand(1000, 9999);
                    $existing = $db->selectOne('users', 'id', 'username = :username', ['username' => $username]);
                    if (!$existing) {
                        $isUnique = true;
                    }
                }
                
                // Generate a random alphanumeric 8-character password
                $plain_password = bin2hex(random_bytes(4));
                $hashedPassword = password_hash($plain_password, PASSWORD_DEFAULT);
                

                // Get role from post, default to member
                $role = $_POST['role'] ?? 'member';
                if (!in_array($role, ['member', 'publisher'])) {
                    $role = 'member';
                }

                // Insert new user
                $userId = $db->insert('users', [
                    'username' => $username,
                    'email' => $email,
                    'password' => $hashedPassword,
                    'full_name' => $fullName,
                    'phone' => $cleanPhone,
                    'role' => $role,
                    'balance' => 0.00,
                    'is_active' => 1,
                    'referred_by' => null,
                    'referral_code' => null,
                    'created_at' => date('Y-m-d H:i:s')
                ]);
                
                
                // Registration successful
                require_once 'includes/whatsapp_helper.php';
                
                // Send WhatsApp Welcome Message to User if phone is provided
                if (!empty($cleanPhone)) {
                    $user_msg = "வணக்கம்! 😍\n\n" .
                                "TSFlix தளத்திற்கு உங்களை அன்புடன் வரவேற்கிறோம்!\n\n" .
                                "உங்களின் கணக்கு வெற்றிகரமாக உருவாக்கப்பட்டுள்ளது. உங்களின் உள்நுழைவு விபரங்கள் கீழே தரப்பட்டுள்ளன:\n\n" .
                                "👤 பயனர் பெயர்: " . $username . "\n" .
                                "🔑 கடவுச்சொல்: " . $plain_password . "\n\n" .
                                "இப்போது நீங்கள் இந்த விபரங்களைப் பயன்படுத்தி லாகின் செய்து, திரைப்படங்களை கண்டு மகிழலாம்! 🎬🍿";
                    WhatsAppHelper::sendMessage($cleanPhone, $user_msg);
                }
                
                // Send WhatsApp Alert to Admin
                $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
                $methodStr = !empty($cleanPhone) && !empty($_POST['email']) ? 'Email & Phone Registration' : (!empty($cleanPhone) ? 'Phone Registration' : 'Email Registration');
                WhatsAppHelper::notifyNewUser($username, $email, $methodStr, $userAgent);
                
                // Auto-register first device fingerprint
                $fingerprint = md5($userAgent);
                $dev = WhatsAppHelper::getDeviceDetails($userAgent);
                $db->insert('user_devices', [
                    'user_id' => $userId,
                    'device_fingerprint' => $fingerprint,
                    'os' => $dev['os'],
                    'device' => $dev['device'],
                    'ip_address' => $_SERVER['REMOTE_ADDR'] ?? '',
                    'is_approved' => 1
                ]);
                
                $redirectTime = empty($cleanPhone) ? 15 : 5;
                $success = 'வணக்கம்! கணக்கு வெற்றிகரமாக உருவாக்கப்பட்டது (Account Created Successfully)!<br><br>' .
                           '👤 <strong>Username:</strong> ' . $username . '<br>' .
                           '🔑 <strong>Password:</strong> ' . $plain_password . '<br><br>';
                
                if (empty($cleanPhone)) {
                    $success .= '⚠️ <strong>பாதுகாப்பு குறிப்பு:</strong> உங்களின் உள்நுழைவு விபரங்களை குறித்துக் கொள்ளவும் (தயவுசெய்து மேலே உள்ள விபரங்களை சேமிக்கவும்). ' . $redirectTime . ' விநாடிகளில் நீங்கள் லாகின் பக்கத்திற்கு அழைத்துச் செல்லப்படுவீர்கள்.<br><br><a href="login.php" class="text-white underline font-bold">இப்போதே உள்நுழைய இங்கே கிளிக் செய்யவும்</a>';
                } else {
                    $success .= '✅ உங்களின் உள்நுழைவு விபரங்கள் WhatsApp எண்ணுக்கும் அனுப்பப்பட்டுள்ளன. ' . $redirectTime . ' விநாடிகளில் நீங்கள் லாகின் பக்கத்திற்கு அழைத்துச் செல்லப்படுவீர்கள்.<br><br><a href="login.php" class="text-white underline font-bold">உள்நுழைய இங்கே கிளிக் செய்யவும்</a>';
                }
                
                // Redirect to login after dynamic seconds
                header('refresh:' . $redirectTime . ';url=login.php');
                
            } catch (Exception $e) {
                $error = 'Registration failed: ' . $e->getMessage();
            }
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
            $db = new Database();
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
                
                header('Location: ' . ($user['role'] === 'admin' ? 'admin_dashboard.php' : 'dashboard.php'));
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
                    
                    header('Location: dashboard.php');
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
    <title>Register - <?php echo APP_NAME; ?></title>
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
        .role-option input:checked + label { border-color: var(--red); background: rgba(229, 9, 20, 0.1); color: white; }
    </style>
    <script src="https://accounts.google.com/gsi/client" async defer></script>
</head>
<body class="min-h-screen flex items-center justify-center py-8 pb-28 lg:pb-8 px-4 relative overflow-x-hidden">
    
    <div class="absolute -top-20 -right-20 w-96 h-96 bg-netflix/10 rounded-full blur-[100px]"></div>
    <div class="absolute -bottom-20 -left-20 w-96 h-96 bg-purple-600/10 rounded-full blur-[100px]"></div>
 
    <div class="max-w-xl w-full relative z-10">
        <div class="text-center mb-10">
            <a href="index.php" class="inline-flex items-center gap-2 mb-4">
                <i class="fas fa-film text-netflix text-4xl"></i>
                <span class="text-3xl font-black uppercase tracking-tighter">
                    <span class="ts">TS</span>FLIX
                </span>
            </a>
            <h1 class="text-2xl font-bold">Create Account</h1>
            <p class="text-gray-500 mt-2">Join the premium Tamil cinema community</p>
        </div>
 
        <div class="glass-box p-6 md:p-12 rounded-[24px] md:rounded-[40px] shadow-2xl">
            <?php if ($error): ?>
                <div class="bg-red-500/10 border border-red-500/20 text-red-500 px-4 py-3 rounded-xl mb-6 text-sm font-bold flex items-center gap-3">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="bg-green-500/10 border border-green-500/20 text-green-500 px-4 py-3 rounded-xl mb-6 text-sm font-bold flex items-center gap-3">
                    <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="space-y-6">
                <div class="grid grid-cols-1 gap-6">
                    <div>
                        <label class="block text-xs font-black uppercase tracking-widest text-gray-500 mb-2 ml-1">Full Name</label>
                        <input type="text" name="full_name" class="input-field w-full py-4 px-6 rounded-xl font-semibold" placeholder="John Doe" value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>" required>
                    </div>

                    <div>
                        <label class="block text-xs font-black uppercase tracking-widest text-gray-500 mb-3 ml-1">Account Type</label>
                        <div class="grid grid-cols-2 gap-4">
                            <div class="role-option">
                                <input type="radio" id="role_member" name="role" value="member" class="hidden" <?php echo (isset($_GET['role']) && $_GET['role'] === 'member' || !isset($_GET['role'])) ? 'checked' : ''; ?>>
                                <label for="role_member" class="flex flex-col items-center justify-center p-4 border border-white/10 rounded-2xl cursor-pointer transition text-gray-500">
                                    <i class="fas fa-user-circle text-xl mb-2"></i>
                                    <span class="text-xs font-black uppercase">Member</span>
                                </label>
                            </div>
                            <div class="role-option">
                                <input type="radio" id="role_publisher" name="role" value="publisher" class="hidden" <?php echo (isset($_GET['role']) && $_GET['role'] === 'publisher') ? 'checked' : ''; ?>>
                                <label for="role_publisher" class="flex flex-col items-center justify-center p-4 border border-white/10 rounded-2xl cursor-pointer transition text-gray-500">
                                    <i class="fas fa-video text-xl mb-2"></i>
                                    <span class="text-xs font-black uppercase">Publisher</span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-black uppercase tracking-widest text-gray-500 mb-2 ml-1">Phone (மொபைல் எண்) - Optional if Email is filled</label>
                        <input type="tel" name="phone" id="phone" class="input-field w-full py-4 px-6 rounded-xl font-semibold" placeholder="+94..." value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>">
                    </div>

                    <div>
                        <label class="block text-xs font-black uppercase tracking-widest text-gray-500 mb-2 ml-1">Email Address (மின்னஞ்சல் முகவரி) - Optional if Phone is filled</label>
                        <input type="email" name="email" class="input-field w-full py-4 px-6 rounded-xl font-semibold" placeholder="john@example.com" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                    </div>
                </div>

                <button type="submit" class="w-full btn-premium py-5 rounded-2xl font-black text-lg uppercase tracking-widest mt-4">
                    Create Account
                </button>
            </form>

            <div class="my-8 flex items-center gap-4 text-gray-700">
                <div class="h-px bg-white/5 flex-grow"></div>
                <span class="text-[10px] font-black uppercase tracking-widest text-gray-500">OR JOIN WITH</span>
                <div class="h-px bg-white/5 flex-grow"></div>
            </div>

            <div id="g_id_onload"
                 data-client_id="<?php echo GOOGLE_CLIENT_ID; ?>"
                 data-context="signup"
                 data-ux_mode="popup"
                 data-login_uri="<?php echo APP_URL; ?>/register.php"
                 data-auto_prompt="false">
            </div>

            <div class="g_id_signin"
                 data-type="standard"
                 data-shape="rectangular"
                 data-theme="dark"
                 data-text="signup_with"
                 data-size="large"
                 data-logo_alignment="left"
                 data-width="100%">
            </div>

            <div class="mt-10 pt-10 border-t border-white/5 text-center text-sm text-gray-500">
                Already have an account? <a href="login.php" class="text-white font-black hover:text-netflix transition">LOG IN</a>
            </div>
        </div>
    </div>

    <script>
        // Phone number formatting
        document.getElementById('phone').addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value === '') {
                e.target.value = '';
                return;
            }
            if (value.startsWith('94')) {
                value = '+' + value;
            } else if (value.startsWith('0')) {
                value = '+94' + value.substring(1);
            } else if (!value.startsWith('+')) {
                value = '+94' + value;
            }
            e.target.value = value;
        });
    </script>
    <?php include 'includes/mobile_nav.php'; ?>
</body>
</html>

