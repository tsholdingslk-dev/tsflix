<?php
session_start();
require_once 'config.php';
require_once 'database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$db = new Database();
$userId = $_SESSION['user_id'];
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['pin'])) {
    $pin = trim($_POST['pin']);
    
    try {
        // 1. Check if card exists and is available
        $card = $db->selectOne("SELECT vc.*, p.duration_days, p.name as plan_name 
                                FROM virtual_cards vc 
                                JOIN ott_plans p ON vc.plan_id = p.id 
                                WHERE vc.pin = :pin AND vc.status = 'available'", ['pin' => $pin]);
        
        if ($card) {
            $duration = $card['duration_days'];
            $expiresAt = date('Y-m-d H:i:s', strtotime("+$duration days"));
            
            // 2. Start Transaction
            $db->query("START TRANSACTION");
            
            // 3. Mark card as used
            $db->update('virtual_cards', [
                'status' => 'used',
                'used_by' => $userId,
                'used_at' => date('Y-m-d H:i:s'),
                'expires_at' => $expiresAt
            ], 'id = :id', ['id' => $card['id']]);
            
            // 4. Activate subscription for user
            $db->insert('ott_subscriptions', [
                'user_id' => $userId,
                'plan_id' => $card['plan_id'],
                'status' => 'active',
                'start_date' => date('Y-m-d'),
                'end_date' => date('Y-m-d', strtotime("+$duration days")),
                'payment_status' => 'paid',
                'payment_method' => 'Virtual Card'
            ]);
            
            // 5. Log Transaction
            $db->insert('transactions', [
                'user_id' => $userId,
                'amount' => 0,
                'type' => 'debit',
                'service_type' => 'OTT Subscription',
                'status' => 'success',
                'reference_id' => 'VC-' . $card['pin'],
                'created_at' => date('Y-m-d H:i:s')
            ]);
            
            $db->query("COMMIT");
            $message = "&#2997;&#3006;&#2996;&#3021;&#2980;&#3021;&#2980;&#3009;&#2965;&#3021;&#2965;&#2995;&#3021;! &#2953;&#2969;&#3021;&#2965;&#2995;&#3021; &#2970;&#2986;&#3021;&#2970;&#3021;&#2965;&#3007;&#2992;&#3007;&#2866;&#3021;&#2866;&#2985;&#3021; &#2499;&#2965;&#3021;&#2975;&#3007;&#2997;&#3015;&#2975;&#3021; &#2970;&#3015;&#2991;&#3021;&#2991;&#2866;&#3021;&#2866;&#2986;&#3021;&#2866;&#2975;&#3021;&#2975;&#2866;&#3009;: " . $card['plan_name'];
            
            // Trigger WhatsApp Alert
            require_once 'includes/whatsapp_helper.php';
            $user = $db->selectOne("SELECT username FROM users WHERE id = :id", ['id' => $userId]);
            WhatsAppHelper::notifyCardActivation($user['username'], $card['plan_name'], $card['pin']);
            
        } else {
            $error = "&#2866;&#2997;&#2993;&#3006;&#2985; &#2951;&#2994;&#2965;&#3021;&#2965;&#2990;&#3021; &#2499;&#2994;&#3021;&#2994;&#2866;&#3009; &#2951;&#2984;&#3021;&#2866;&#2866; &#2965;&#3006;&#2992;&#3021;&#2975;&#3009; &#2443;&#2993;&#2965;&#2984;&#3015; &#2866;&#2991;&#2985;&#3021;&#2866;&#2975;&#3009;&#2866;&#3021;&#2866;&#2866;&#2986;&#3021;&#2866;&#2975;&#3021;&#2975;&#2866;&#3009;.";
        }
    } catch (Exception $e) {
        if(isset($db)) $db->query("ROLLBACK");
        $error = "Error: " . $e->getMessage();
    }
}

$pageTitle = "Redeem Virtual Card";
?>
<!DOCTYPE html>
<html lang="ta">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - TSFlix</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700;900&family=Arima+Madurai:wght@400;700&family=Noto+Sans+Tamil:wght@400;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['Outfit', 'Noto Sans Tamil', 'Arima Madurai', 'sans-serif'] },
                    colors: {
                        brand: '#E50914',
                        dark: '#000000',
                        surface: '#0A0A0A',
                        card: '#121212'
                    }
                }
            }
        }
    </script>
    <style>
        body { background-color: #000; color: #fff; font-family: 'Outfit', 'Noto Sans Tamil', sans-serif; }
        .glass-card { background: rgba(255, 255, 255, 0.03); backdrop-filter: blur(20px); border: 1px solid rgba(255,255,255,0.05); }
        .btn-brand { background-color: #E50914; transition: all 0.3s; }
        .btn-brand:hover { background-color: #f40612; transform: scale(1.05); }
        .ts { background: linear-gradient(135deg, #e50914, #b5179e, #7209b7); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-6 bg-[url('https://images.unsplash.com/photo-1616530940355-351fabd9524b?auto=format&fit=crop&q=80')] bg-cover bg-center">
    <div class="absolute inset-0 bg-black/80 backdrop-blur-sm"></div>

    <div class="relative z-10 w-full max-w-md">
        <div class="text-center mb-10">
            <a href="index.php" class="inline-flex items-center gap-2 mb-6">
                <i class="fas fa-film text-brand text-4xl"></i>
                <span class="text-3xl font-black uppercase tracking-tighter">TS<span class="text-brand">FLIX</span></span>
            </a>
            <h1 class="text-2xl font-bold italic">&#2997;&#2992;&#3021;&#2970;&#3009;&#2997;&#2994;&#3021; &#2965;&#3006;&#2992;&#3021;&#2975;&#3009; <span class="ts">&#2499;&#2965;&#3021;&#2975;&#3007;&#2997;&#3015;&#2975;&#3021;&#2970;&#2985;&#3021;</span></h1>
            <p class="text-gray-400 mt-2">&#2953;&#2969;&#3021;&#2965;&#2995;&#3021; &#2965;&#3006;&#2992;&#3021;&#2975;&#3007;&#2994;&#3021; &#2953;&#2995;&#3021;&#2994; &#2992;&#2965;&#2970;&#3007;&#2991; &#2951;&#2994;&#2965;&#3021;&#2965;&#2866;&#3021;&#2866;&#3016; &#2953;&#2995;&#3021;&#2995;&#3007;&#2975;&#2997;&#3009;&#2990;&#3021;.</p>
        </div>

        <div class="glass-card p-8 rounded-[2.5rem] shadow-2xl border border-white/10">
            <?php if ($message): ?>
                <div class="bg-green-500/10 border border-green-500/20 text-green-500 p-4 rounded-2xl mb-6 text-center font-bold">
                    <i class="fas fa-check-circle mr-2"></i> <?php echo $message; ?>
                    <div class="mt-4">
                        <a href="user_dashboard.php" class="text-sm underline">&#2975;&#3015;&#2999;&#3021;&#2866;&#3019;&#2992;&#3021;&#2975;&#3007;&#2993;&#3021;&#2965;&#3009;&#2970;&#3021; &#2970;&#3014;&#2994;&#3021;&#2994;&#2997;&#3009;&#2990;&#3021;</a>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="bg-brand/10 border border-brand/20 text-brand p-4 rounded-2xl mb-6 text-center font-bold">
                    <i class="fas fa-exclamation-triangle mr-2"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="space-y-6">
                <div>
                    <label class="block text-xs font-black text-gray-500 uppercase tracking-widest mb-3 ml-1">Card PIN Number</label>
                    <input type="text" name="pin" required placeholder="1234567890" 
                           class="w-full bg-white/5 border border-white/10 rounded-2xl px-6 py-4 text-xl font-mono tracking-widest text-center focus:border-brand focus:ring-1 focus:ring-brand outline-none transition">
                </div>

                <button type="submit" class="w-full btn-brand py-5 rounded-2xl font-black text-lg shadow-2xl shadow-brand/30">
                    &#2499;&#2965;&#3021;&#2975;&#3007;&#2997;&#3015;&#2975;&#3021; &#2970;&#3014;&#2991;&#3021; (ACTIVATE)
                </button>
            </form>

            <div class="mt-8 text-center">
                <p class="text-xs text-gray-500 mb-4 uppercase tracking-widest font-bold">Need Help?</p>
                <div class="flex justify-center gap-4">
                    <a href="https://wa.me/94700000000" class="flex items-center gap-2 text-xs font-bold hover:text-brand transition">
                        <i class="fab fa-whatsapp text-green-500"></i> &#2997;&#3006;&#2975;&#3021;&#2970;&#3021;&#2443;&#2866;&#3021;&#2866; &#2953;&#2866;&#2997;&#3007;
                    </a>
                </div>
            </div>
        </div>

        <div class="mt-10 text-center">
            <a href="user_dashboard.php" class="text-gray-500 hover:text-white transition text-sm font-bold flex items-center justify-center gap-2">
                <i class="fas fa-arrow-left text-xs"></i> Return to Dashboard
            </a>
        </div>
    </div>
</body>
</html>
