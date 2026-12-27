<?php
session_start();
require_once 'config.php';
require_once 'database.php';
require_once 'includes/whatsapp_helper.php';

$db = new Database();
$pin = isset($_GET['pin']) ? trim($_GET['pin']) : (isset($_POST['pin']) ? trim($_POST['pin']) : '');

$message = '';
$error = '';
$card = null;
$showForm = true;

if ($pin) {
    try {
        // Fetch card details
        $card = $db->selectOne("SELECT vc.*, p.name as plan_name, m.title as movie_title, m.id as m_id 
                                FROM virtual_cards vc 
                                LEFT JOIN ott_plans p ON vc.plan_id = p.id 
                                LEFT JOIN movies m ON vc.movie_id = m.id
                                WHERE vc.pin = :pin", ['pin' => $pin]);

        if (!$card) {
            $error = "செல்லாத குறியீடு (Invalid PIN).";
            $showForm = false;
        } else if ($card['status'] === 'expired') {
            $error = "இந்தக் குறியீடு காலாவதியானது (PIN Expired).";
            $showForm = false;
        } else {
            $checkMaxViews = intval($card['max_views'] ?: 3);
            
            if ($card['view_count'] >= $checkMaxViews) {
                $error = "அனுமதிக்கப்பட்ட பார்வைகளின் எண்ணிக்கை முடிந்தது (View limit reached).";
                $showForm = false;
            } else {
            // Check for device locking
            $currentFingerprint = md5($_SERVER['HTTP_USER_AGENT']);
            if ($card['device_fingerprint'] && $card['device_fingerprint'] !== $currentFingerprint) {
                $error = "இந்தக் குறியீடு வேறு சாதனத்தில் பயன்படுத்தப்பட்டுள்ளது (Device locked).";
                $showForm = false;
                
                $mobile = !empty($card['mobile_number']) ? $card['mobile_number'] : 'Unknown QR User';
                $devDetails = WhatsAppHelper::getDeviceDetails($_SERVER['HTTP_USER_AGENT']);
                $details = "PIN: {$pin} tried to be accessed by a different device: {$devDetails['device']} ({$devDetails['os']}) with IP: {$_SERVER['REMOTE_ADDR']}. Locked Fingerprint: {$card['device_fingerprint']}. Tried Fingerprint: {$currentFingerprint}";
                WhatsAppHelper::notifySuspiciousActivity($mobile, 'QR Unauthorized Device Access Attempt', $details);
            } else if ($card['device_fingerprint'] && $card['device_fingerprint'] === $currentFingerprint) {
                // Same device scanning again -> bypass form and auto-login!
                $_SESSION['active_pin'] = $pin;
                $_SESSION['content_id'] = $card['movie_id'];
                $_SESSION['plan_id'] = $card['plan_id'];
                
                if ($card['movie_id']) {
                    header("Location: watch.php?id=" . $card['movie_id']);
                } else {
                    header("Location: dashboard.php");
                }
                exit();
            }
        }
        }
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
        $showForm = false;
    }
} else {
    $error = "குறியீடு எதுவும் வழங்கப்படவில்லை (No PIN provided).";
    $showForm = false;
}

// Handle Mobile Number Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mobile']) && $card) {
    $mobileInput = trim($_POST['mobile']);
    $ip = $_SERVER['REMOTE_ADDR'];
    $userAgent = $_SERVER['HTTP_USER_AGENT'];
    $fingerprint = md5($userAgent);
    
    // Clean and normalize mobile number to 94XXXXXXXXX format (e.g. 94771234567)
    $clean_mobile = preg_replace('/[^0-9]/', '', $mobileInput);
    if (substr($clean_mobile, 0, 1) === '0') {
        $clean_mobile = '94' . substr($clean_mobile, 1);
    }
    if (strlen($clean_mobile) === 9) {
        $clean_mobile = '94' . $clean_mobile;
    }
    
    if (strlen($clean_mobile) !== 11 || substr($clean_mobile, 0, 2) !== '94') {
        $error = "சரியான மொபைல் எண்ணை உள்ளிடவும் (Invalid Mobile Number).";
    } else {
        try {
            // Check if user exists
            $existingUser = $db->selectOne('users', '*', 'phone = :phone OR username = :uname', [
                'phone' => '+' . $clean_mobile,
                'uname' => $clean_mobile
            ]);
            
            $userId = null;
            if ($existingUser) {
                $userId = $existingUser['id'];
            } else {
                // Auto create user
                $autoPassword = (string)mt_rand(100000, 999999);
                $hashedPassword = password_hash($autoPassword, PASSWORD_BCRYPT);
                $newUserData = [
                    'username' => $clean_mobile,
                    'email' => $clean_mobile . '@tsflix.guest',
                    'password' => $hashedPassword,
                    'role' => 'member',
                    'full_name' => 'Guest User',
                    'phone' => '+' . $clean_mobile,
                    'is_active' => 1,
                    'created_at' => date('Y-m-d H:i:s')
                ];
                $userId = $db->insert('users', $newUserData);
                
                // Send WhatsApp with credentials
                $welcomeMsg = "வணக்கம்! 🎉\n\n" .
                              "உங்களுக்கான TSFlix கணக்கு தானாகவே உருவாக்கப்பட்டது!\n\n" .
                              "பயனர்பெயர் (Username): {$clean_mobile}\n" .
                              "கடவுச்சொல் (Password): {$autoPassword}\n\n" .
                              "இப்போது நீங்கள் திரைப்படத்தை இடையூறின்றி காணலாம். மகிழுங்கள்! 🎬";
                WhatsAppHelper::sendMessage($clean_mobile, $welcomeMsg);
            }
            
            // Perform Auto Login
            $_SESSION['user_id'] = $userId;

            // Update Card
            $updateData = [
                'mobile_number' => $clean_mobile,
                'ip_address' => $ip,
                'device_fingerprint' => $fingerprint,
                'view_count' => $card['view_count'] + 1,
                'status' => 'used'
            ];
            
            // Generate Secret PIN on first view
            if (!$card['secret_pin']) {
                $updateData['secret_pin'] = mt_rand(1000, 9999);
            }
            
            $db->update('virtual_cards', $updateData, 'id = :id', ['id' => $card['id']]);
            
            // Auto Activate Subscription Package or Movie Rental
            if (!empty($card['plan_id'])) {
                $existingSub = $db->selectOne('ott_subscriptions', '*', 'user_id = :uid AND plan_id = :pid AND status = "active"', ['uid' => $userId, 'pid' => $card['plan_id']]);
                if (!$existingSub) {
                    $plan = $db->selectOne('ott_plans', '*', 'id = :id', ['id' => $card['plan_id']]);
                    if ($plan) {
                        $endDate = date('Y-m-d H:i:s', strtotime("+{$plan['duration_days']} days"));
                        $db->insert('ott_subscriptions', [
                            'user_id' => $userId,
                            'plan_id' => $card['plan_id'],
                            'start_date' => date('Y-m-d H:i:s'),
                            'end_date' => $endDate,
                            'status' => 'active',
                            'payment_status' => 'completed',
                            'payment_method' => 'qr_scan',
                            'created_at' => date('Y-m-d H:i:s')
                        ]);
                    }
                }
            } else if (!empty($card['movie_id'])) {
                $existingRental = $db->selectOne('movie_rentals', '*', 'user_id = :uid AND movie_id = :mid AND status = "active"', ['uid' => $userId, 'mid' => $card['movie_id']]);
                if (!$existingRental) {
                    $movieObj = $db->selectOne('movies', '*', 'id = :id', ['id' => $card['movie_id']]);
                    $days = 30; // default rental days
                    if ($movieObj && !empty($movieObj['rental_duration_days'])) {
                        $days = $movieObj['rental_duration_days'];
                    }
                    $db->insert('movie_rentals', [
                        'user_id' => $userId,
                        'movie_id' => $card['movie_id'],
                        'created_at' => date('Y-m-d H:i:s'),
                        'expiry_date' => date('Y-m-d H:i:s', strtotime("+{$days} days")),
                        'status' => 'active',
                        'views_limit' => $card['max_views'] ?: 3,
                        'views_count' => 0
                    ]);
                }
            }
            
            // Notify Admin
            $contentName = $card['movie_title'] ?: $card['plan_name'];
            WhatsAppHelper::notifyQRScan($clean_mobile, $contentName, $pin, $ip, $userAgent);
            
            // Log for session
            $_SESSION['active_pin'] = $pin;
            $_SESSION['content_id'] = $card['movie_id'];
            $_SESSION['plan_id'] = $card['plan_id'];
            
            // Redirect to Movie or Dashboard
            session_write_close();
            
            if ($card['movie_id']) {
                header("Location: watch.php?id=" . $card['movie_id']);
            } else {
                header("Location: dashboard.php");
            }
            exit();
            
        } catch (Exception $e) {
            $error = "Error: " . $e->getMessage();
        }
    }
}

?>
<!DOCTYPE html>
<html lang="ta">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Activate Your Content - TSFlix</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700;900&family=Noto+Sans+Tamil:wght@400;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { background: #000; color: #fff; font-family: 'Outfit', 'Noto Sans Tamil', sans-serif; }
        .glass-card { background: rgba(255, 255, 255, 0.03); backdrop-filter: blur(20px); border: 1px solid rgba(255,255,255,0.05); }
        .btn-brand { background-color: #E50914; transition: all 0.3s; }
        .btn-brand:hover { background-color: #f40612; transform: scale(1.02); }
        .ts { background: linear-gradient(135deg, #e50914, #b5179e); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-6 bg-[url('https://images.unsplash.com/photo-1626814026160-2237a95fc5a0?q=80&w=2070')] bg-cover bg-center">
    <div class="absolute inset-0 bg-black/85 backdrop-blur-sm"></div>

    <div class="relative z-10 w-full max-w-md">
        <div class="text-center mb-8">
            <div class="inline-flex items-center gap-2 mb-4">
                <i class="fas fa-film text-[#E50914] text-4xl"></i>
                <span class="text-3xl font-black tracking-tighter">TS<span class="text-[#E50914]">FLIX</span></span>
            </div>
            <h1 class="text-2xl font-bold italic">உள்ளடக்க <span class="ts">செயல்படுத்துங்கள்</span></h1>
        </div>

        <div class="glass-card p-8 rounded-[2rem] shadow-2xl">
            <?php if ($error): ?>
                <div class="bg-red-500/10 border border-red-500/20 text-red-500 p-4 rounded-2xl mb-6 text-center font-bold text-sm">
                    <i class="fas fa-exclamation-triangle mr-2"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <?php if ($showForm && $card): ?>
                <div class="text-center mb-8">
                    <p class="text-gray-400 text-sm mb-1 uppercase tracking-widest font-bold">You are activating:</p>
                    <h2 class="text-xl font-black"><?php echo $card['movie_title'] ?: $card['plan_name']; ?></h2>
                </div>

                <form method="POST" class="space-y-6">
                    <input type="hidden" name="pin" value="<?php echo $pin; ?>">
                    <div>
                        <label class="block text-xs font-black text-gray-500 uppercase tracking-widest mb-3 ml-1">
                            மொபைல் எண் (Mobile Number)
                        </label>
                        <input type="tel" name="mobile" required placeholder="07XXXXXXXX" 
                               class="w-full bg-white/5 border border-white/10 rounded-2xl px-6 py-4 text-xl font-bold tracking-widest text-center focus:border-[#E50914] focus:ring-1 focus:ring-[#E50914] outline-none transition">
                    </div>

                    <div class="p-4 bg-white/5 rounded-2xl text-[11px] text-gray-400 leading-relaxed italic">
                        <i class="fas fa-shield-alt mr-1"></i> பாதுகாப்பு காரணங்களுக்காக உங்கள் IP மற்றும் சாதன விவரங்கள் பதிவு செய்யப்படும்.
                    </div>

                    <button type="submit" class="w-full btn-brand py-5 rounded-2xl font-black text-lg shadow-2xl shadow-[#E50914]/20">
                        செயல்படுத்துக (ACTIVATE)
                    </button>
                </form>
            <?php else: ?>
                <div class="text-center py-6">
                    <a href="index.php" class="inline-block px-8 py-3 bg-white/10 hover:bg-white/20 rounded-xl font-bold transition">
                        முகப்புப் பக்கத்திற்குச் செல்லவும்
                    </a>
                </div>
            <?php endif; ?>
        </div>

        <div class="mt-8 text-center">
            <p class="text-gray-500 text-xs font-bold uppercase tracking-widest">&copy; 2026 TSFlix Media Group</p>
        </div>
    </div>
</body>
</html>
