<?php
session_start();
require_once '../config.php';
require_once '../database.php';

$db = new Database();

// Get settings
$settings = $db->selectOne('user_dashboard_settings', '*', 'id = 1');
if (!$settings) {
    $settings = [
        'hero_title' => '<h1><span class="ts">TS</span><span class="flix">Flix</span> — <span class="ts">Stream</span><br>Without Limits</h1>',
        'hero_subtitle' => "Sri Lanka's fastest-growing Tamil Cinema OTT platform.",
        'hero_badge_text' => 'Premium OTT Experience',
        'referral_commission_rate' => 50.00
    ];
}

// Get movies for different sections
$featuredMovies = $db->select('movies', '*', 'status = "Active" AND featured = 1', [], 'id DESC', '6');
if (empty($featuredMovies)) {
    $featuredMovies = $db->select('movies', '*', 'status = "Active"', [], 'id DESC', '6');
}

$latestMovies = $db->select('movies', '*', 'status = "Active"', [], 'created_at DESC', '6');
$prebookingMovies = $db->select('movies', '*', 'status = "Active" AND is_prebooking = 1', [], 'id DESC', '6');

// OTT Plans
$plans = $db->select('ott_plans', '*', 'is_active = 1', [], 'price ASC');

$pageTitle = "OTT Preview";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo APP_NAME; ?> - Premium OTT Preview</title>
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
                        dark: '#050508',
                        card: '#141414'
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
        body { background-color: #050508; color: #e5e5e5; }
        .ts { background: var(--grad); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        .glass-box { background: rgba(255, 255, 255, 0.03); backdrop-filter: blur(20px); border: 1px solid rgba(255,255,255,0.05); }
        .btn-premium { background: var(--grad); transition: all 0.3s ease; }
        .btn-premium:hover { transform: translateY(-2px); box-shadow: 0 10px 20px rgba(229, 9, 20, 0.3); }
        .movie-card { transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275); cursor: pointer; }
        .movie-card:hover { transform: scale(1.05); z-index: 10; }
        .movie-card:hover .info { opacity: 1; transform: translateY(0); }
        .scrollbar-hide::-webkit-scrollbar { display: none; }
        .scrollbar-hide { -ms-overflow-style: none; scrollbar-width: none; }
        /* Dynamic raw HTML title protection */
        .hero-title-container h1, 
        .hero-title-container h2, 
        .hero-title-container h3, 
        .hero-title-container span, 
        .hero-title-container br {
            font-size: inherit !important;
            line-height: inherit !important;
            word-break: break-word !important;
            overflow-wrap: break-word !important;
        }
    </style>
</head>
<body class="overflow-x-hidden pb-20">

    <!-- Hero Banner -->
    <section class="relative min-h-[60vh] md:h-[70vh] flex items-center px-4 md:px-16 py-12 overflow-hidden">
        <div class="absolute inset-0 z-0">
            <img src="https://images.unsplash.com/photo-1626814026160-2237a95fc5a0?auto=format&fit=crop&q=80&w=2070" class="w-full h-full object-cover opacity-30" alt="Hero Background">
            <div class="absolute inset-0 bg-gradient-to-t from-dark via-dark/50 to-transparent"></div>
        </div>
        
        <div class="relative z-10 max-w-4xl w-full">
            <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full glass-box text-netflix text-xs font-black uppercase tracking-widest mb-6">
                <i class="fas fa-crown"></i> <?php echo htmlspecialchars($settings['hero_badge_text'] ?? 'PREMIUM OTT EXPERIENCE'); ?>
            </div>
            <div class="hero-title-container text-3xl sm:text-4xl md:text-7xl font-black leading-tight mb-6">
                <?php echo $settings['hero_title']; ?>
            </div>
            <p class="text-sm md:text-xl text-gray-400 mb-6 md:mb-10 max-w-2xl leading-relaxed">
                <?php echo htmlspecialchars($settings['hero_subtitle']); ?>
            </p>
            <div class="flex flex-wrap gap-3 md:gap-4">
                <button class="btn-premium px-6 py-3.5 md:px-8 md:py-4 rounded-2xl font-black text-sm md:text-lg flex items-center gap-3">
                    WATCH NOW <i class="fas fa-play"></i>
                </button>
                <button class="px-6 py-3.5 md:px-8 md:py-4 rounded-2xl glass-box font-bold flex items-center gap-3 hover:bg-white/10 transition text-sm md:text-base">
                    <i class="fas fa-plus"></i> ADD TO LIST
                </button>
            </div>
        </div>
    </section>

    <!-- Sections -->
    <div class="space-y-12 md:space-y-16 px-4 md:px-16 -mt-10 md:-mt-20 relative z-20">

        <!-- Featured Row -->
        <section>
            <div class="flex items-center justify-between mb-6">
                <h2 class="text-2xl font-black uppercase tracking-tighter italic">Featured <span class="ts">Originals</span></h2>
                <div class="flex gap-2">
                    <button class="w-10 h-10 rounded-full glass-box flex items-center justify-center hover:bg-white/10 transition"><i class="fas fa-chevron-left"></i></button>
                    <button class="w-10 h-10 rounded-full glass-box flex items-center justify-center hover:bg-white/10 transition"><i class="fas fa-chevron-right"></i></button>
                </div>
            </div>
            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4 md:gap-6">
                <?php foreach($featuredMovies as $m): ?>
                    <div class="movie-card relative aspect-[2/3] rounded-2xl overflow-hidden group border border-white/5 bg-card">
                        <img src="<?php echo !empty($m['thumbnail_url']) ? $m['thumbnail_url'] : 'https://via.placeholder.com/400x600?text=' . urlencode($m['title']); ?>" 
                             class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-110" alt="<?php echo htmlspecialchars($m['title']); ?>">
                        <div class="info absolute inset-0 bg-gradient-to-t from-black via-black/20 to-transparent p-4 flex flex-col justify-end opacity-0 transform translate-y-4 transition-all duration-300">
                            <h3 class="font-bold text-sm line-clamp-1"><?php echo htmlspecialchars($m['title']); ?></h3>
                            <div class="flex items-center gap-2 mt-2 text-[10px] font-bold text-gray-400">
                                <span><?php echo $m['release_year']; ?></span>
                                <span class="w-1 h-1 rounded-full bg-gray-600"></span>
                                <span class="text-yellow-500"><i class="fas fa-star text-[8px]"></i> <?php echo $m['rating']; ?></span>
                            </div>
                        </div>
                        <?php if($m['is_prebooking']): ?>
                            <div class="absolute top-2 left-2 px-2 py-0.5 bg-yellow-500 text-black text-[8px] font-black rounded uppercase">Pre-Book</div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- Pre-booking Section -->
        <?php if(!empty($prebookingMovies)): ?>
        <section>
            <div class="flex items-center gap-4 mb-6">
                <h2 class="text-2xl font-black uppercase tracking-tighter italic">Upcoming <span class="text-purple-500">Exclusives</span></h2>
                <span class="px-3 py-1 rounded-full bg-purple-500/20 text-purple-400 text-[10px] font-bold uppercase tracking-widest border border-purple-500/30">Pre-Booking Open</span>
            </div>
            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4 md:gap-6">
                <?php foreach($prebookingMovies as $m): ?>
                    <div class="movie-card relative aspect-[2/3] rounded-2xl overflow-hidden group border border-white/5 bg-card">
                        <img src="<?php echo !empty($m['thumbnail_url']) ? $m['thumbnail_url'] : 'https://via.placeholder.com/400x600?text=' . urlencode($m['title']); ?>" 
                             class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-110" alt="<?php echo htmlspecialchars($m['title']); ?>">
                        <div class="info absolute inset-0 bg-gradient-to-t from-purple-900/80 via-transparent to-transparent p-4 flex flex-col justify-end opacity-0 transform translate-y-4 transition-all duration-300">
                            <h3 class="font-bold text-sm line-clamp-1"><?php echo htmlspecialchars($m['title']); ?></h3>
                            <button class="mt-3 w-full bg-purple-600 hover:bg-purple-500 text-white text-[10px] py-2 rounded-lg font-bold transition">PRE-ORDER NOW</button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>

        <!-- Subscription Plans -->
        <section class="py-10">
            <div class="text-center mb-8 md:mb-12">
                <h2 class="text-2xl md:text-3xl font-black uppercase tracking-tighter italic mb-4">Choose Your <span class="ts">Experience</span></h2>
                <p class="text-sm md:text-base text-gray-500 max-w-xl mx-auto">Flexible plans tailored for your cinematic needs. Upgrade or cancel anytime.</p>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 md:gap-8 max-w-6xl mx-auto">
                <?php foreach($plans as $p): ?>
                    <div class="glass-box p-6 md:p-8 rounded-[2rem] relative overflow-hidden group hover:border-netflix/50 transition duration-500">
                        <?php if($p['price'] > 500): ?>
                            <div class="absolute -right-12 top-8 rotate-45 bg-netflix text-white text-[10px] font-black py-1 px-12 shadow-xl uppercase">Best Value</div>
                        <?php endif; ?>
                        
                        <h3 class="text-xl font-black mb-2 uppercase"><?php echo htmlspecialchars($p['name']); ?></h3>
                        <div class="flex items-baseline gap-2 mb-6">
                            <span class="text-4xl font-black">LKR <?php echo number_format($p['price'], 0); ?></span>
                            <span class="text-gray-500 font-bold text-sm">/<?php echo $p['duration_days']; ?> Days</span>
                        </div>
                        
                        <ul class="space-y-4 mb-8">
                            <?php 
                                $features = explode(',', $p['features'] ?? '');
                                foreach($features as $f): if(trim($f)):
                            ?>
                                <li class="flex items-center gap-3 text-sm text-gray-400">
                                    <i class="fas fa-check text-netflix"></i> <?php echo htmlspecialchars(trim($f)); ?>
                                </li>
                            <?php endif; endforeach; ?>
                        </ul>
                        
                        <button class="w-full py-4 rounded-2xl border border-white/10 font-bold group-hover:bg-white group-hover:text-black transition duration-500">
                            GET STARTED
                        </button>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

    </div>

    <!-- Live Preview Badge (Hidden on small viewports to avoid blocking sticky mobile bottom nav or user clicks) -->
    <div class="fixed bottom-24 right-6 md:bottom-6 z-[100] hidden sm:block">
        <div class="glass-box px-6 py-3 rounded-full flex items-center gap-3 shadow-2xl border-netflix/30">
            <span class="relative flex h-3 w-3">
              <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-netflix opacity-75"></span>
              <span class="relative inline-flex rounded-full h-3 w-3 bg-netflix"></span>
            </span>
            <span class="text-xs font-black uppercase tracking-widest text-white">Live Preview Mode</span>
        </div>
    </div>

    <?php include '../includes/mobile_nav.php'; ?>
</body>
</html>
