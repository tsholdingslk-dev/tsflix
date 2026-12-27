<?php
session_start();
require_once 'config.php';
require_once 'database.php';

$db = new Database();

// Get plans
$plans = $db->select('ott_plans', '*', 'is_active = 1', [], 'price ASC');

$pageTitle = "Pricing Plans";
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
    </style>
</head>
<body class="overflow-x-hidden pb-28 md:pb-8">

    <!-- Navbar -->
    <nav class="fixed top-0 left-0 right-0 z-50 px-4 py-4 md:py-10 flex items-center justify-center bg-black/80 backdrop-blur-xl border-b border-white/5 md:bg-transparent md:backdrop-blur-none md:border-none">
        <a href="index.php" class="flex items-center gap-2">
            <i class="fas fa-film text-netflix text-2xl md:text-3xl"></i>
            <span class="text-xl md:text-2xl font-black uppercase tracking-tighter">
                <span class="ts">TS</span>FLIX
            </span>
        </a>
    </nav>

    <main class="pt-28 md:pt-48 pb-32 px-4 md:px-16 text-center">
        <div class="max-w-3xl mx-auto mb-12 md:mb-20">
            <h1 class="text-3xl md:text-7xl font-black uppercase tracking-tighter mb-6 md:mb-8 leading-tight">Simple Pricing for <br><span class="ts">Unlimited Magic</span></h1>
            <p class="text-xs md:text-xl text-gray-500 font-bold uppercase tracking-wider md:tracking-widest leading-relaxed">Choose the plan that fits your cinematic lifestyle. No hidden fees, cancel anytime.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-8 max-w-7xl mx-auto">
            <?php foreach($plans as $plan): ?>
                <div class="plan-card glass-card p-6 md:p-12 rounded-[24px] md:rounded-[50px] relative overflow-hidden flex flex-col <?php echo $plan['name'] === 'Premium' ? 'border-netflix/50 ring-1 ring-netflix/20' : ''; ?>">
                    <?php if($plan['name'] === 'Premium'): ?>
                        <div class="absolute top-0 left-0 right-0 py-2 bg-grad text-xs font-black uppercase tracking-[0.3em]">Most Popular</div>
                    <?php endif; ?>

                    <div class="mb-12">
                        <h3 class="text-2xl font-black uppercase tracking-widest mb-2"><?php echo htmlspecialchars($plan['name']); ?></h3>
                        <div class="text-6xl font-black mb-4"><span class="text-2xl align-top mr-1 font-bold">LKR</span><?php echo number_format($plan['price'], 0); ?></div>
                        <div class="text-xs font-black text-gray-500 uppercase tracking-widest">Per Month</div>
                    </div>

                    <ul class="space-y-6 mb-12 text-left flex-grow">
                        <li class="flex items-center gap-4 text-sm font-bold text-gray-300">
                            <i class="fas fa-check-circle text-green-500"></i> Full HD Streaming
                        </li>
                        <li class="flex items-center gap-4 text-sm font-bold text-gray-300">
                            <i class="fas fa-check-circle text-green-500"></i> No Commercials
                        </li>
                        <li class="flex items-center gap-4 text-sm font-bold text-gray-300">
                            <i class="fas fa-check-circle text-green-500"></i> All Movies Included
                        </li>
                        <li class="flex items-center gap-4 text-sm font-bold text-gray-300">
                            <i class="fas fa-check-circle text-green-500"></i> <?php echo $plan['duration_days']; ?> Days Validity
                        </li>
                    </ul>

                    <a href="checkout.php?type=subscription&id=<?php echo $plan['id']; ?>" class="w-full btn-premium py-5 rounded-2xl font-black text-lg uppercase tracking-widest">
                        GET STARTED
                    </a>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="mt-24 pt-24 border-t border-white/5 max-w-4xl mx-auto">
            <h4 class="text-xl font-black uppercase tracking-tighter mb-12">Frequently Asked <span class="ts">Questions</span></h4>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-12 text-left">
                <div>
                    <h5 class="font-black text-sm uppercase tracking-widest mb-4">Can I cancel anytime?</h5>
                    <p class="text-sm text-gray-500 leading-relaxed">Yes, you can cancel your subscription from your dashboard at any time. You'll still have access until the end of your billing period.</p>
                </div>
                <div>
                    <h5 class="font-black text-sm uppercase tracking-widest mb-4">Which payment methods?</h5>
                    <p class="text-sm text-gray-500 leading-relaxed">We accept all major credit cards, bank transfers, and local payment wallets in Sri Lanka.</p>
                </div>
            </div>
        </div>
    </main>

    <footer class="py-12 text-center text-gray-600 text-[10px] font-black uppercase tracking-[0.3em]">
        <a href="index.php" class="hover:text-white transition">Back to Home</a>
    </footer>

    <?php include 'includes/mobile_nav.php'; ?>
</body>
</html>
