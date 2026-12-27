<?php
// 1. Session மற்றும் Database Connection-ஐ தொடங்குதல்
session_start();

require_once 'config.php';
require_once 'database.php';
@include_once 'includes/whatsapp_helper.php';

$db = new Database();

// QR கோடில் இருந்து வரும் Movie ID-யை பெற்றுக்கொள்ளுதல்
$movie_id = isset($_GET['movie_id']) ? intval($_GET['movie_id']) : (isset($_SESSION['content_id']) ? intval($_SESSION['content_id']) : 0);
$message = "";

// 2. மொபைல் எண் Submit செய்யப்பட்டதும் நடக்கும் செயல்முறை
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['mobile_number'])) {
    $mobile_number = trim($_POST['mobile_number']);
    
    // மொபைல் எண்ணில் உள்ள தேவையற்ற எழுத்துக்களை நீக்குதல்
    $clean_phone = preg_replace('/[^0-9+]/', '', $mobile_number);
    
    if (!empty($clean_phone)) {
        // Build all possible formats of the phone number for maximum database compatibility
        $raw_digits = preg_replace('/[^0-9]/', '', $clean_phone);
        
        $phone_94 = $raw_digits;
        if (substr($phone_94, 0, 1) === '0') {
            $phone_94 = '94' . substr($phone_94, 1);
        } elseif (strlen($phone_94) === 9) {
            $phone_94 = '94' . $phone_94;
        }
        
        $phone_plus94 = '+' . $phone_94;
        
        $phone_zero = $phone_94;
        if (substr($phone_zero, 0, 2) === '94') {
            $phone_zero = '0' . substr($phone_zero, 2);
        }
        
        // பயனர் ஏற்கனவே இருக்கிறாரா என்று சோதித்தல் (எல்லா வடிவங்களிலும்)
        $user = $db->selectOne('users', '*', 
            'username = :p1 OR phone = :p1 OR username = :p2 OR phone = :p2 OR username = :p3 OR phone = :p3 OR username = :p4 OR phone = :p4', 
            [
                'p1' => $clean_phone,
                'p2' => $phone_94,
                'p3' => $phone_plus94,
                'p4' => $phone_zero
            ]
        );
        
        if ($user) {
            // Check device fingerprint for existing user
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
                // Unauthorized secondary device! Block login and alert admin/user.
                $dev = WhatsAppHelper::getDeviceDetails($userAgent);
                if (class_exists('WhatsAppHelper')) {
                    $details = "Attempted login from unapproved device. OS: " . $dev['os'] . " | Model: " . $dev['device'] . " | IP: " . ($_SERVER['REMOTE_ADDR'] ?? '');
                    WhatsAppHelper::notifySuspiciousActivity($user['username'], 'Multi-Device Login Blocked', $details);
                    
                    $user_warn_msg = "வணக்கம்! ⚠️\n\n" .
                                     "வேறு ஒரு சாதனத்தில் இருந்து உங்களின் TSFlix கணக்கில் உள்நுழைய முயற்சி செய்யப்பட்டுள்ளது.\n\n" .
                                     "பாதுகாப்பு காரணங்களுக்காக இந்த உள்நுழைவு தடுக்கப்பட்டுள்ளது. இது நீங்கள் இல்லை என்றால், தயவுசெய்து எங்களை தொடர்பு கொள்ளவும்.";
                    WhatsAppHelper::sendMessage($user['phone'] ?: $phone_zero, $user_warn_msg);
                }
                
                $message = "இந்தக் கணக்கு வேறு சாதனத்தில் பயன்படுத்தப்படுகிறது (Unauthorized Device).";
            } else {
                // பயனர் ஏற்கனவே இருந்தால் -> வெற்றிகரமான நேரடி லாகின்
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'] ?? 'user';
                
                // Send WhatsApp Alert to User & Admin
                if (class_exists('WhatsAppHelper')) {
                    $user_msg = "வணக்கம்! 😍\n\n" .
                                "நீங்கள் TSFlix தளத்தில் வெற்றிகரமாக லாகின் செய்துள்ளீர்கள்.\n\n" .
                                "👤 பயனர் பெயர்: " . $user['username'] . "\n\n" .
                                "மீண்டும் வந்தமைக்கு நன்றி! திரைப்படங்களை கண்டு மகிழுங்கள்! 🎬🍿";
                    
                    $dev = WhatsAppHelper::getDeviceDetails($userAgent);
                    $admin_msg = "🔑 *TSFlix Alert: QR Login*\n\n" .
                                 "📞 மொபைல் எண்: " . $phone_94 . "\n" .
                                 "👤 பயனர் பெயர்: " . $user['username'] . "\n" .
                                 "🔗 முறை: Direct Login\n" .
                                 "🖥 OS: " . $dev['os'] . "\n" .
                                 "📱 Device: " . $dev['device'] . "\n" .
                                 "📅 தேதி: " . date('Y-m-d H:i:s');
                    
                    WhatsAppHelper::sendMessage($phone_94, $user_msg);
                    WhatsAppHelper::sendAdminAlert($admin_msg);
                }
            }
        } else {
            // பயனர் இல்லை என்றால் -> புதிய கணக்கு உருவாக்குதல் (Auto-Registration)
            
            // 6 இலக்க தற்காலிக பாஸ்வேர்ட்
            $plain_password = rand(100000, 999999);
            $random_password = password_hash($plain_password, PASSWORD_DEFAULT);
            $fake_email = $phone_94 . '@tsflix.local';
            
            $data = [
                'username' => $phone_94,
                'email' => $fake_email,
                'password' => $random_password,
                'phone' => $phone_94,
                'role' => 'user',
                'balance' => 0.00,
                'is_active' => 1,
                'referral_code' => null,
                'referred_by' => null,
                'created_at' => date('Y-m-d H:i:s')
            ];
            
            $insert_id = $db->insert('users', $data);
            
            if ($insert_id) {
                $_SESSION['user_id'] = $insert_id;
                $_SESSION['username'] = $phone_94;
                $_SESSION['role'] = 'user';
                
                // Auto-register first device fingerprint
                $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
                $fingerprint = md5($userAgent);
                $dev = WhatsAppHelper::getDeviceDetails($userAgent);
                $db->insert('user_devices', [
                    'user_id' => $insert_id,
                    'device_fingerprint' => $fingerprint,
                    'os' => $dev['os'],
                    'device' => $dev['device'],
                    'ip_address' => $_SERVER['REMOTE_ADDR'] ?? '',
                    'is_approved' => 1
                ]);
                
                // Send WhatsApp Welcome Message to User and Registration Alert to Admin
                if (class_exists('WhatsAppHelper')) {
                    $user_msg = "வணக்கம்! 😍\n\n" .
                                "நீங்கள் TSFlix தளத்தில் வெற்றிகரமாக இணைந்துள்ளீர்கள்.\n\n" .
                                "👤 பயனர் பெயர்: " . $phone_94 . "\n" .
                                "🔑 தற்காலிக கடவுச்சொல்: " . $plain_password . "\n\n" .
                                "இனி உங்களுக்கு பிடித்த திரைப்படங்களை தடையின்றி பார்த்து மகிழுங்கள்! 🎬🍿";
                    
                    $admin_msg = "🆕 *TSFlix Alert: Auto QR Registration*\n\n" .
                                 "📞 மொபைல் எண்: " . $phone_94 . "\n" .
                                 "👤 பயனர் பெயர்: User_" . $phone_94 . "\n" .
                                 "🔗 முறை: Registration & Login\n" .
                                 "🖥 OS: " . $dev['os'] . "\n" .
                                 "📱 Device: " . $dev['device'] . "\n" .
                                 "📅 தேதி: " . date('Y-m-d H:i:s');
                    
                    WhatsAppHelper::sendMessage($phone_94, $user_msg);
                    WhatsAppHelper::sendAdminAlert($admin_msg);
                }
            } else {
                $message = "Error creating account. Please try again.";
            }
        }
        
        // 3. வெற்றிகரமாக லாகின்/பதிவு முடிந்ததும் நேரடியாக மூவி பக்கத்திற்கு அல்லது டேஷ்போர்டிற்கு அனுப்புதல்
        if (isset($_SESSION['user_id'])) {
            if ($movie_id > 0) {
                // குறிப்பிட்ட மூவி பக்கத்திற்கு செல்ல
                header("Location: watch.php?id=" . $movie_id);
            } else {
                // பொதுவான டேஷ்போர்டு பக்கத்திற்கு செல்ல
                header("Location: dashboard.php");
            }
            exit();
        }
        
    } else {
        $message = "Please enter a valid mobile number.";
    }
}
?>

<!DOCTYPE html>
<html lang="ta">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TSFlix - Quick Login</title>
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
</head>
<body class="min-h-screen flex items-center justify-center px-6 relative">
    
    <!-- Background Decor -->
    <div class="absolute -top-20 -left-20 w-96 h-96 bg-red-600/10 rounded-full blur-[120px]"></div>
    <div class="absolute -bottom-20 -right-20 w-96 h-96 bg-purple-600/10 rounded-full blur-[120px]"></div>

    <div class="max-w-md w-full relative z-10">
        <div class="text-center mb-8">
            <div class="inline-flex items-center gap-2 mb-4">
                <i class="fas fa-qrcode text-red-600 text-4xl"></i>
                <span class="text-3xl font-black uppercase tracking-tighter">
                    <span class="ts">TS</span>FLIX
                </span>
            </div>
            <h1 class="text-2xl font-bold">QR Quick Access</h1>
            <p class="text-gray-500 mt-2">உங்களுக்கு பிடித்த திரைப்படங்களை உடனடியாக காணுங்கள்</p>
        </div>

        <div class="glass-box p-10 rounded-[30px] shadow-2xl">
            <?php if (!empty($message)): ?>
                <div class="bg-red-500/10 border border-red-500/20 text-red-500 px-4 py-3 rounded-xl mb-6 text-sm font-bold flex items-center gap-3">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $message; ?>
                </div>
            <?php endif; ?>

            <form method="post" action="?movie_id=<?php echo $movie_id; ?>" class="space-y-6">
                <div>
                    <label class="block text-xs font-black uppercase tracking-widest text-gray-500 mb-2 ml-1">Mobile Number (மொபைல் எண்)</label>
                    <div class="relative">
                        <i class="fas fa-phone-alt absolute left-4 top-1/2 -translate-y-1/2 text-gray-600"></i>
                        <input type="text" name="mobile_number" class="input-field w-full py-4 pl-12 pr-4 rounded-xl font-semibold" placeholder="e.g. 077XXXXXXXX or +9477XXXXXXX" required autocomplete="off">
                    </div>
                    <p class="text-[10px] text-gray-500 mt-2 ml-1 italic font-semibold leading-relaxed">* புதிய எண்ணாக இருப்பின், தானாகவே கணக்கு உருவாக்கப்பட்டு உங்கள் வாட்ஸ்அப்பிற்கு தற்காலிக கடவுச்சொல் அனுப்பப்படும்.</p>
                </div>

                <button type="submit" class="w-full btn-premium py-4 rounded-xl font-black text-lg uppercase tracking-widest mt-4 flex items-center justify-center gap-2">
                    <i class="fas fa-play"></i> உடனே காண்க (Watch Now)
                </button>
            </form>

            <div class="mt-8 pt-6 border-t border-white/5 text-center text-xs text-gray-500 uppercase tracking-widest font-bold">
                🔒 Safe & Secure Authentication
            </div>
        </div>

        <div class="mt-8 text-center">
            <a href="index.php" class="text-gray-600 hover:text-white transition text-xs font-bold uppercase tracking-[0.2em] flex items-center justify-center gap-2">
                <i class="fas fa-arrow-left"></i> Back to Home
            </a>
        </div>
    </div>

</body>
</html>
