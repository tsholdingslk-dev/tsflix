<?php
session_start();
require_once 'config.php';
require_once 'database.php';

// Auth check
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
    exit();
}

$db = new Database();
$userId = $_SESSION['user_id'];
$type = $_GET['type'] ?? ''; // 'movie' or 'subscription'
$id = $_GET['id'] ?? 0;

if (!$type || !$id) {
    header('Location: index.php');
    exit();
}

$item = null;
$price = 0;
$usdPrice = 0;
$title = '';

if ($type === 'movie') {
    $item = $db->selectOne('movies', '*', 'id = :id', ['id' => $id]);
    if ($item) {
        $price = $item['price'];
        $usdPrice = (isset($item['usd_price']) && $item['usd_price'] > 0) ? $item['usd_price'] : round($price / 350, 2);
        $title = "Rental: " . $item['title'];
    }
} elseif ($type === 'subscription') {
    $item = $db->selectOne('ott_plans', '*', 'id = :id', ['id' => $id]);
    if ($item) {
        $price = $item['price'];
        $usdPrice = (isset($item['usd_price']) && $item['usd_price'] > 0) ? $item['usd_price'] : round($price / 350, 2);
        $title = "Subscription: " . $item['name'] . " Plan";
    }
}

if (!$item) {
    header('Location: index.php');
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_payment'])) {
    $method = $_POST['payment_method'] ?? '';
    $pin = $_POST['card_pin'] ?? '';

    if ($method === 'card' && empty($pin)) {
        $error = "Please enter your Virtual Card PIN.";
    } elseif ($method === 'card') {
        try {
            $db->beginTransaction();

            // Validate Card
            $card = $db->selectOne("SELECT vc.*, p.price as card_value 
                                    FROM virtual_cards vc 
                                    JOIN ott_plans p ON vc.plan_id = p.id 
                                    WHERE vc.pin = :pin AND vc.status = 'available'", ['pin' => $pin]);
            
            if (!$card) {
                throw new Exception("Invalid or used Virtual Card PIN.");
            }

            if ($card['card_value'] < $price) {
                throw new Exception("Card value (LKR " . $card['card_value'] . ") is insufficient for this purchase (LKR " . $price . ").");
            }

            // Mark card as used
            $db->update('virtual_cards', [
                'status' => 'used',
                'used_by' => $userId,
                'used_at' => date('Y-m-d H:i:s')
            ], 'id = :id', ['id' => $card['id']]);
            
            $txRef = 'VC-' . $pin;

            // Create transaction
            $txId = $db->insert('transactions', [
                'user_id' => $userId,
                'amount' => $price,
                'type' => 'debit',
                'service_type' => $type === 'movie' ? 'Movie Rental' : 'OTT Subscription',
                'description' => $title . " ($txRef)",
                'status' => 'success',
                'created_at' => date('Y-m-d H:i:s')
            ]);

            if ($type === 'movie') {
                $db->insert('movie_rentals', [
                    'user_id' => $userId,
                    'movie_id' => $id,
                    'transaction_id' => $txId,
                    'amount' => $price,
                    'views_limit' => 3,
                    'views_count' => 0,
                    'expiry_date' => date('Y-m-d H:i:s', strtotime('+48 hours')),
                    'status' => 'active',
                    'created_at' => date('Y-m-d H:i:s')
                ]);
                
                // Notify admin of rental via WhatsApp
                @include_once 'includes/whatsapp_helper.php';
                if (class_exists('WhatsAppHelper')) {
                    $movieTitle = $item['title'] ?? 'Unknown Movie';
                    $username = $_SESSION['username'] ?? 'User';
                    WhatsAppHelper::notifyRental($username, $movieTitle);
                }
                
                $redirect = "watch.php?id=" . $id;
            } else {
                $db->insert('ott_subscriptions', [
                    'user_id' => $userId,
                    'plan_id' => $id,
                    'transaction_id' => $txId,
                    'payment_status' => 'paid',
                    'amount_paid' => $price,
                    'start_date' => date('Y-m-d'),
                    'end_date' => date('Y-m-d', strtotime('+' . $item['duration_days'] . ' days')),
                    'status' => 'active',
                    'created_at' => date('Y-m-d H:i:s')
                ]);
                $redirect = "user_dashboard.php?msg=subscribed";
            }

            $db->commit();
            header('Location: ' . $redirect);
            exit();

        } catch (Exception $e) {
            $db->rollback();
            $error = "Transaction failed: " . $e->getMessage();
        }
    } else {
        $error = "Invalid payment method selected.";
    }
}

$pageTitle = "Checkout";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - <?php echo APP_NAME; ?></title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700;900&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['Outfit', 'sans-serif'] },
                    colors: {
                        netflix: '#e50914',
                    }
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
        .glass-card { background: rgba(20, 20, 20, 0.6); backdrop-filter: blur(40px); border: 1px solid rgba(255,255,255,0.05); }
        .ts { background: var(--grad); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        .btn-premium { background: var(--grad); transition: 0.3s ease; }
        .btn-premium:hover { transform: translateY(-2px); box-shadow: 0 10px 20px rgba(229, 9, 20, 0.3); }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center py-10 md:py-20 px-4 md:px-6 relative overflow-x-hidden">
    
    <div class="absolute -top-20 -left-20 w-96 h-96 bg-red-600/10 rounded-full blur-[100px]"></div>
    <div class="absolute -bottom-20 -right-20 w-96 h-96 bg-purple-600/10 rounded-full blur-[100px]"></div>
 
    <div class="max-w-4xl w-full relative z-10">
        <div class="text-center mb-8 md:mb-10">
            <h1 class="text-3xl md:text-4xl font-black uppercase tracking-tighter">Secure <span class="ts">Checkout</span></h1>
            <p class="text-gray-500 mt-2 font-bold uppercase tracking-widest text-[10px] md:text-xs">Choose payment method to start watching</p>
        </div>
 
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 md:gap-8">
            
            <!-- Summary -->
            <div class="glass-card p-6 md:p-10 rounded-[2rem] flex flex-col justify-between">
                <div>
                    <h3 class="text-xl font-black uppercase tracking-tighter mb-6 md:mb-8 italic">Order <span class="ts">Summary</span></h3>
                    <div class="space-y-6">
                        <div>
                            <div class="text-[10px] font-black text-gray-500 uppercase tracking-widest mb-1"><?php echo strtoupper($type); ?></div>
                            <div class="font-black text-lg text-white"><?php echo htmlspecialchars($title); ?></div>
                        </div>
                        
                        <div class="border-t border-white/5 pt-6 space-y-4">
                            <div class="flex justify-between items-center">
                                <span class="text-xs font-black uppercase tracking-widest text-gray-400">Baseline Price (LKR)</span>
                                <span class="text-lg font-black text-white">LKR <?php echo number_format($price, 2); ?></span>
                            </div>
                            <div class="flex justify-between items-center border-t border-white/5 pt-4">
                                <span class="text-xs font-black uppercase tracking-widest text-gray-400">Total Price (USD)</span>
                                <span class="text-2xl font-black text-purple-400">USD $<?php echo number_format($usdPrice, 2); ?></span>
                            </div>
                        </div>
                    </div>
                </div>
 
                <div class="mt-8 md:mt-12 p-6 bg-white/5 rounded-3xl border border-white/5 text-xs text-gray-400 space-y-2">
                    <p class="font-bold text-[10px] uppercase tracking-wider text-gray-300">
                        <i class="fas fa-info-circle mr-1 text-purple-400"></i> Dynamic Conversions Removed
                    </p>
                    <p class="leading-relaxed">To ensure billing consistency, internal wallet accounts and dynamic conversion rates are discontinued. Purchases are processed directly in USD via PayPal using fixed database prices.</p>
                </div>
            </div>
 
            <!-- Payment -->
            <div class="glass-card p-6 md:p-10 rounded-[2rem]">
                <h3 class="text-xl font-black uppercase tracking-tighter mb-6 md:mb-8 italic">Select <span class="ts">Payment</span></h3>
                
                <?php if ($error): ?>
                    <div class="bg-red-500/10 border border-red-500/20 text-red-500 p-4 rounded-2xl mb-6 text-xs font-bold">
                        <i class="fas fa-exclamation-circle mr-2"></i> <?php echo $error; ?>
                    </div>
                <?php endif; ?>

                <!-- Custom premium tabs -->
                <div class="flex justify-between border-b border-white/5 pb-4 mb-6">
                    <button onclick="switchTab('paypal')" id="tab-paypal" class="flex-1 pb-2 text-center text-xs font-black uppercase tracking-widest border-b-2 border-netflix text-white transition-all duration-300 focus:outline-none">
                        <i class="fab fa-paypal mr-2 text-blue-400"></i> PayPal
                    </button>
                    <button onclick="switchTab('card')" id="tab-card" class="flex-1 pb-2 text-center text-xs font-black uppercase tracking-widest border-b-2 border-transparent text-gray-500 hover:text-white transition-all duration-300 focus:outline-none">
                        <i class="fas fa-ticket-alt mr-2 text-purple-400"></i> Virtual PIN
                    </button>
                </div>

                <!-- PayPal Button Wrapper -->
                <div id="paypal-container-wrapper" class="block space-y-6">
                    <div class="text-center py-4 bg-white/5 rounded-2xl border border-white/5 mb-4">
                        <span class="text-[10px] font-black uppercase tracking-widest text-gray-400">Pay Instantly with PayPal or Debit/Credit Card</span>
                    </div>
                    <div id="paypal-button-container"></div>
                </div>

                <!-- Virtual Card PIN Form -->
                <div id="card-pin-wrapper" class="hidden">
                    <form method="POST" class="space-y-6">
                        <input type="hidden" name="payment_method" value="card">
                        <input type="hidden" name="confirm_payment" value="1">
                        
                        <div class="space-y-3">
                            <label class="text-[10px] font-black uppercase tracking-widest text-gray-400">Enter Virtual Card PIN</label>
                            <input type="text" name="card_pin" placeholder="VC-XXXXXXXXXXXXXXXX" 
                                   class="w-full bg-white/5 border border-white/10 rounded-2xl py-4 px-6 text-center font-mono tracking-widest text-sm outline-none focus:border-purple-500 transition-all text-white uppercase" required>
                        </div>
                        
                        <button type="submit" 
                                class="w-full btn-premium py-4 rounded-2xl font-black text-sm uppercase tracking-widest transition-all">
                            REDEEM & ACTIVATE
                        </button>
                    </form>
                </div>

                <div class="border-t border-white/5 mt-8 pt-6">
                    <p class="text-[8px] text-gray-600 text-center font-black uppercase tracking-[0.2em]">Secure 256-bit SSL encrypted transaction</p>
                </div>
            </div>

        </div>

        <div class="mt-12 text-center">
            <a href="index.php" class="text-gray-500 hover:text-white transition text-xs font-bold uppercase tracking-[0.2em] flex items-center justify-center gap-2">
                <i class="fas fa-arrow-left"></i> Cancel and Return to Home
            </a>
        </div>
    </div>

    <!-- Load PayPal JS SDK dynamically -->
    <script src="https://www.paypal.com/sdk/js?client-id=<?php echo PAYPAL_CLIENT_ID; ?>&currency=USD"></script>
    <script>
        function switchTab(tab) {
            const paypalTab = document.getElementById('tab-paypal');
            const cardTab = document.getElementById('tab-card');
            const paypalWrapper = document.getElementById('paypal-container-wrapper');
            const cardWrapper = document.getElementById('card-pin-wrapper');

            if (tab === 'paypal') {
                // Activate PayPal tab
                paypalTab.classList.add('border-netflix', 'text-white');
                paypalTab.classList.remove('border-transparent', 'text-gray-500');
                // Deactivate Card tab
                cardTab.classList.add('border-transparent', 'text-gray-500');
                cardTab.classList.remove('border-netflix', 'text-white');
                // Toggle sections
                paypalWrapper.classList.replace('hidden', 'block');
                cardWrapper.classList.replace('block', 'hidden');
            } else if (tab === 'card') {
                // Activate Card tab
                cardTab.classList.add('border-netflix', 'text-white');
                cardTab.classList.remove('border-transparent', 'text-gray-500');
                // Deactivate PayPal tab
                paypalTab.classList.add('border-transparent', 'text-gray-500');
                paypalTab.classList.remove('border-netflix', 'text-white');
                // Toggle sections
                cardWrapper.classList.replace('hidden', 'block');
                paypalWrapper.classList.replace('block', 'hidden');
            }
        }

        // Render PayPal buttons
        paypal.Buttons({
            createOrder: function(data, actions) {
                return actions.order.create({
                    purchase_units: [{
                        amount: { 
                            value: "<?php echo number_format($usdPrice, 2, '.', ''); ?>" 
                        },
                        description: "<?php echo addslashes($title); ?>"
                    }]
                });
            },
            onApprove: function(data, actions) {
                return actions.order.capture().then(function(details) {
                    window.location.href = `api/paypal_success.php?orderID=${data.orderID}&type=<?php echo $type; ?>&id=<?php echo $id; ?>`;
                });
            }
        }).render('#paypal-button-container');
    </script>
</body>
</html>
