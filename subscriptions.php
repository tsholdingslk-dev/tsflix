<?php
session_start();
require_once 'config.php';
require_once 'database.php';

$db = new Database();

// Auth check (Optional, but recommended for personalized view)
$isLoggedIn = isset($_SESSION['user_id']);
$userId = $isLoggedIn ? $_SESSION['user_id'] : null;

// Get current active subscription if logged in
$activeSub = null;
if ($isLoggedIn) {
    $activeSub = $db->selectOne(
        'ott_subscriptions s JOIN ott_plans p ON s.plan_id = p.id', 
        'p.name as plan_name, s.end_date, s.status, p.price', 
        's.user_id = :uid AND s.status = "active"', 
        ['uid' => $userId]
    );
}

// Get all available plans
$plans = $db->select('ott_plans', '*', 'is_active = 1', [], 'price ASC');

$pageTitle = "Membership Plans";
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
        .ts { background: var(--grad); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        .glass-card { background: rgba(20, 20, 20, 0.4); backdrop-filter: blur(20px); border: 1px solid rgba(255,255,255,0.05); }
        .btn-premium { background: var(--grad); transition: 0.3s; }
        .btn-premium:hover { transform: translateY(-2px); box-shadow: 0 10px 20px rgba(229, 9, 20, 0.3); }
        .plan-card { transition: 0.4s; }
        .plan-card:hover { transform: translateY(-10px); border-color: rgba(229, 9, 20, 0.3); }
        .active-ring { border: 2px solid #e50914; box-shadow: 0 0 20px rgba(229, 9, 20, 0.2); }
    </style>
</head>
<body class="overflow-x-hidden pb-28 md:pb-8">

    <!-- Navbar -->
    <nav class="fixed top-0 left-0 right-0 z-50 px-4 py-4 flex items-center justify-between glass-card border-none bg-black/50 backdrop-blur-xl">
        <a href="index.php" class="flex items-center gap-2">
            <i class="fas fa-film text-netflix text-2xl md:text-3xl"></i>
            <span class="text-xl md:text-2xl font-black uppercase tracking-tighter">
                <span class="ts">TS</span>FLIX
            </span>
        </a>
        <div class="flex items-center gap-4 md:gap-6">
            <?php if($isLoggedIn): ?>
                <a href="dashboard.php" class="text-[10px] md:text-xs font-black uppercase tracking-widest hover:text-netflix transition">Dashboard</a>
            <?php else: ?>
                <a href="login.php" class="text-[10px] md:text-xs font-black uppercase tracking-widest hover:text-netflix transition">Login</a>
            <?php endif; ?>
        </div>
    </nav>

    <main class="pt-24 md:pt-36 pb-32 px-4 md:px-16">
        
        <div class="max-w-4xl mx-auto text-center mb-12 md:mb-20">
            <h1 class="text-2xl md:text-5xl font-black uppercase tracking-tighter mb-4 md:mb-6 leading-tight">Elevate Your <br><span class="ts">Experience</span></h1>
            <p class="text-xs md:text-lg text-gray-500 font-bold uppercase tracking-wider md:tracking-widest leading-relaxed">Choose a plan that unlocks the full potential of Tamil cinema.</p>
        </div>

        <?php if ($activeSub): ?>
            <!-- Current Plan Banner -->
            <div class="max-w-5xl mx-auto mb-12 md:mb-20">
                <div class="glass-card p-6 md:p-12 rounded-[24px] md:rounded-[40px] border-l-4 md:border-l-8 border-l-netflix flex flex-col md:flex-row items-center justify-between gap-6 md:gap-8">
                    <div class="text-center md:text-left">
                        <div class="flex items-center justify-center md:justify-start gap-3 mb-2">
                            <span class="bg-netflix text-white text-[9px] font-black px-2 py-0.5 rounded uppercase tracking-widest">Active Plan</span>
                            <span class="text-[10px] text-gray-500 font-bold uppercase tracking-widest">Since <?php echo date('d M Y', strtotime($activeSub['end_date'] . ' -30 days')); ?></span>
                        </div>
                        <h2 class="text-xl md:text-4xl font-black uppercase tracking-tighter mb-1"><?php echo htmlspecialchars($activeSub['plan_name']); ?> Membership</h2>
                        <p class="text-gray-400 font-bold uppercase tracking-widest text-[10px] md:text-xs">Your subscription will renew/expire on <span class="text-white"><?php echo date('d M Y', strtotime($activeSub['end_date'])); ?></span></p>
                    </div>
                    <div class="text-center md:text-right">
                        <div class="text-2xl md:text-3xl font-black mb-2">LKR <?php echo number_format($activeSub['price'], 0); ?> <span class="text-xs md:text-sm text-gray-500">/mo</span></div>
                        <a href="#plans" class="text-[9px] font-black text-netflix hover:underline uppercase tracking-widest">Upgrade or Change Plan</a>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <div id="plans" class="grid grid-cols-1 md:grid-cols-3 gap-8 max-w-7xl mx-auto">
            <?php foreach($plans as $plan): 
                $isCurrent = ($activeSub && $activeSub['plan_name'] === $plan['name']);
            ?>
                <div class="plan-card glass-card p-6 md:p-10 rounded-[24px] md:rounded-[40px] relative overflow-hidden flex flex-col <?php echo $isCurrent ? 'active-ring' : ''; ?> <?php echo $plan['name'] === 'Premium' ? 'border-netflix/30' : ''; ?>">
                    
                    <?php if($isCurrent): ?>
                        <div class="absolute top-0 left-0 right-0 py-2 bg-netflix text-[10px] font-black uppercase tracking-[0.3em] text-center">Your Current Plan</div>
                    <?php elseif($plan['name'] === 'Premium'): ?>
                        <div class="absolute top-0 left-0 right-0 py-2 bg-grad text-[10px] font-black uppercase tracking-[0.3em] text-center">Most Popular</div>
                    <?php endif; ?>

                    <div class="mb-10 mt-4">
                        <h3 class="text-xl font-black uppercase tracking-widest mb-2 <?php echo $isCurrent ? 'text-netflix' : ''; ?>"><?php echo htmlspecialchars($plan['name']); ?></h3>
                        <div class="text-5xl font-black mb-4"><span class="text-xl align-top mr-1 font-bold">LKR</span><?php echo number_format($plan['price'], 0); ?></div>
                        <div class="text-[10px] font-black text-gray-500 uppercase tracking-widest">Valid for <?php echo $plan['duration_days']; ?> Days</div>
                    </div>

                    <ul class="space-y-4 mb-10 text-left flex-grow">
                        <li class="flex items-center gap-3 text-xs font-bold text-gray-300">
                            <i class="fas fa-check-circle text-netflix"></i> 4K Ultra HD Streaming
                        </li>
                        <li class="flex items-center gap-3 text-xs font-bold text-gray-300">
                            <i class="fas fa-check-circle text-netflix"></i> Ad-Free Experience
                        </li>
                        <li class="flex items-center gap-3 text-xs font-bold text-gray-300">
                            <i class="fas fa-check-circle text-netflix"></i> Multi-device Sync
                        </li>
                        <li class="flex items-center gap-3 text-xs font-bold text-gray-300">
                            <i class="fas fa-check-circle text-netflix"></i> Download to Watch Offline
                        </li>
                    </ul>

                    <?php if($isCurrent): ?>
                        <button disabled class="w-full bg-white/5 py-4 rounded-2xl font-black text-sm uppercase tracking-widest text-gray-500 cursor-not-allowed">
                            ALREADY ACTIVE
                        </button>
                    <?php else: ?>
                        <a href="checkout.php?type=subscription&id=<?php echo $plan['id']; ?>" class="w-full btn-premium py-4 rounded-2xl font-black text-sm uppercase tracking-widest text-center shadow-lg shadow-netflix/20">
                            <?php echo $activeSub ? 'SWITCH TO THIS' : 'GET STARTED'; ?>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="mt-32 max-w-4xl mx-auto">
            <div class="glass-card p-6 md:p-12 rounded-[24px] md:rounded-[40px] text-center">
                <h3 class="text-xl md:text-2xl font-black uppercase tracking-tighter mb-3">Why Go <span class="ts">Premium?</span></h3>
                <p class="text-gray-500 text-[10px] md:text-sm font-bold uppercase tracking-widest mb-8 md:mb-12">Experience cinema the way it was meant to be seen.</p>
                
                <div class="grid grid-cols-2 md:grid-cols-4 gap-8">
                    <div class="space-y-3">
                        <div class="w-12 h-12 rounded-2xl bg-white/5 flex items-center justify-center mx-auto text-netflix">
                            <i class="fas fa-bolt"></i>
                        </div>
                        <div class="text-[10px] font-black uppercase tracking-widest">No Buffering</div>
                    </div>
                    <div class="space-y-3">
                        <div class="w-12 h-12 rounded-2xl bg-white/5 flex items-center justify-center mx-auto text-netflix">
                            <i class="fas fa-tv"></i>
                        </div>
                        <div class="text-[10px] font-black uppercase tracking-widest">TV Support</div>
                    </div>
                    <div class="space-y-3">
                        <div class="w-12 h-12 rounded-2xl bg-white/5 flex items-center justify-center mx-auto text-netflix">
                            <i class="fas fa-language"></i>
                        </div>
                        <div class="text-[10px] font-black uppercase tracking-widest">Subtitles</div>
                    </div>
                    <div class="space-y-3">
                        <div class="w-12 h-12 rounded-2xl bg-white/5 flex items-center justify-center mx-auto text-netflix">
                            <i class="fas fa-headset"></i>
                        </div>
                        <div class="text-[10px] font-black uppercase tracking-widest">24/7 Support</div>
                    </div>
                </div>
            </div>
        </div>

    </main>

    <footer class="py-20 text-center border-t border-white/5">
        <div class="flex justify-center gap-8 mb-8 text-[10px] font-black uppercase tracking-widest text-gray-500">
            <a href="terms.php" class="hover:text-white transition">Terms</a>
            <a href="privacy.php" class="hover:text-white transition">Privacy</a>
            <a href="contact.php" class="hover:text-white transition">Support</a>
        </div>
        <p class="text-gray-600 text-[10px] font-black uppercase tracking-[0.3em]">© <?php echo date('Y'); ?> TSFLIX OTT</p>
    </footer>

    <?php include 'includes/mobile_nav.php'; ?>
</body>
</html>
