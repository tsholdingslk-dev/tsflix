<?php
// Aggressive error reporting for debugging live server
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
require_once 'config.php';
require_once 'database.php';


// Get dashboard settings
$db = new Database();
$dashboardSettings = $db->selectOne('user_dashboard_settings', '*', 'id = 1');
if (!$dashboardSettings) {
    $dashboardSettings = [
        'hero_title' => '<h1>Stream Without Limits</h1>',
        'hero_subtitle' => "Sri Lanka's fastest-growing Tamil Cinema OTT platform.",
        'hero_badge_text' => 'Welcome to TSFlix',
        'features_json' => '[]', 'steps_json' => '[]', 'hero_slider_json' => '[]', 'promo_slider_json' => '[]',
        'enable_lkr_payment' => 1
    ];
}

$enable_lkr = intval($dashboardSettings['enable_lkr_payment'] ?? 1);

// Currency handling
if ($enable_lkr === 0) {
    $_SESSION['user_currency'] = 'USD';
} else {
    if (!isset($_SESSION['user_currency'])) {
        $_SESSION['user_currency'] = 'LKR'; 
    }
}
$currentCurrency = $_SESSION['user_currency'];
$currencySymbol  = ($currentCurrency === 'LKR') ? 'LKR' : 'USD';


if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Prevent admin and publisher from accessing user dashboard
if ($_SESSION['role'] === 'admin') {
    header('Location: admin_dashboard.php');
    exit();
} elseif ($_SESSION['role'] === 'publisher') {
    header('Location: publisher_dashboard.php');
    exit();
}

$db = new Database();

// Auto-migration for Pre-booking columns
try {
    $db->query("ALTER TABLE movies ADD COLUMN IF NOT EXISTS is_prebooking TINYINT(1) DEFAULT 0 AFTER is_free_preview");
    $db->query("ALTER TABLE movies ADD COLUMN IF NOT EXISTS prebooking_discount DECIMAL(5,2) DEFAULT 0.00 AFTER is_prebooking");
    $db->query("ALTER TABLE movies ADD COLUMN IF NOT EXISTS prebooking_release_date DATE NULL AFTER prebooking_discount");
} catch (Exception $e) { }

$userId = $_SESSION['user_id'];
$user = $db->selectOne('users', '*', 'id = :id', ['id' => $userId]);
$referralEarnings = 0;

// Settings already fetched above


$dbSlider = json_decode((string)($dashboardSettings['hero_slider_json'] ?? '[]'), true) ?: [];
$dbPromo = json_decode((string)($dashboardSettings['promo_slider_json'] ?? '[]'), true) ?: [];
$dbFeatures = json_decode((string)($dashboardSettings['features_json'] ?? '[]'), true) ?: [];
$dbSteps = json_decode((string)($dashboardSettings['steps_json'] ?? '[]'), true) ?: [];

// Add Demo Slide if slider is empty
if (empty($dbSlider)) {
    $dbSlider = [['img' => 'https://images.unsplash.com/photo-1536440136628-849c177e76a1?auto=format&fit=crop&q=80', 'title' => 'Stream Limits', 'desc' => 'Tamil OTT', 'link' => '#']];
}

// Fetch Pre-booking movies
$prebookingMovies = $db->query("SELECT * FROM movies WHERE is_prebooking = 1 AND status != 'Inactive' LIMIT 10");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TSFlix – Stream. Watch. Enjoy.</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css" />
    <style>
        *, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }
        :root { --red: #e50914; --dark: #0a0a0f; --card: #141414; --gold: #f5c518; --text: #e5e5e5; --muted: #aaa; --grad: linear-gradient(135deg, #e50914, #b5179e, #7209b7); }
        body { font-family: 'Outfit', sans-serif; background: var(--dark); color: var(--text); overflow-x: hidden; }
        
        nav { position: fixed; top: 0; left: 0; right: 0; z-index: 100; backdrop-filter: blur(10px); background: rgba(0,0,0,0.5); padding: 18px 40px; display: flex; align-items: center; justify-content: space-between; }
        .nav-logo { display: flex; align-items: center; gap: 10px; text-decoration: none; font-size: 1.7rem; font-weight: 900; background: var(--grad); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        .nav-logout { background: rgba(229,9,20,.15); border: 1px solid rgba(229,9,20,.4); color: var(--red); padding: 7px 18px; border-radius: 20px; text-decoration: none; font-weight: 600; font-size: .85rem; transition: .25s; }
        .nav-logout:hover { background: var(--red); color: white; }

        /* ── HERO SWIPER ── */
        .hero-swiper { height: 100vh; width: 100%; }
        .swiper-slide { position: relative; overflow: hidden; display: flex; align-items: center; }
        .slide-img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; z-index: 0; }
        .slide-overlay { position: absolute; inset: 0; background: linear-gradient(to top, var(--dark) 10%, transparent 80%), linear-gradient(to right, rgba(10,10,15,0.9) 0%, transparent 60%); z-index: 1; }
        .slide-content { position: relative; z-index: 2; padding: 0 8%; max-width: 900px; }
        .slide-content h2 { font-size: clamp(2.5rem, 6vw, 5rem); font-weight: 900; margin-bottom: 20px; text-shadow: 0 4px 20px rgba(0,0,0,0.5); }
        .slide-content p { font-size: 1.2rem; color: #ccc; margin-bottom: 35px; line-height: 1.6; text-shadow: 0 2px 10px rgba(0,0,0,0.5); }
        .btn-primary-hero { background: var(--red); color: white; padding: 14px 34px; border-radius: 8px; text-decoration: none; font-weight: 700; display: inline-flex; align-items: center; gap: 10px; box-shadow: 0 8px 25px rgba(229,9,20,0.4); transition: .25s; }
        .btn-primary-hero:hover { transform: translateY(-3px); box-shadow: 0 12px 35px rgba(229,9,20,0.5); color: white; }

        /* ── SECTION COMMONS ── */
        .section-padding { padding: 80px 8%; }
        .section-tag { display: inline-block; background: rgba(229,9,20,.1); border: 1px solid rgba(229,9,20,.3); color: var(--red); font-size: .75rem; font-weight: 700; letter-spacing: 2px; text-transform: uppercase; padding: 6px 16px; border-radius: 20px; margin-bottom: 20px; }
        .section-title { font-size: clamp(1.8rem, 4vw, 3rem); font-weight: 800; margin-bottom: 40px; }

        /* ── PROMO SLIDER ── */
        .promo-card { border-radius: 12px; overflow: hidden; aspect-ratio: 2/3; position: relative; transition: .3s; box-shadow: 0 10px 30px rgba(0,0,0,0.5); }
        .promo-card:hover { transform: scale(1.05); cursor: pointer; border: 1px solid rgba(255,255,255,0.2); }
        .promo-card img { width: 100%; height: 100%; object-fit: cover; }
        .promo-badge { position: absolute; top: 12px; left: 12px; background: var(--red); color: white; padding: 4px 12px; border-radius: 4px; font-size: .65rem; font-weight: 800; z-index: 2; text-transform: uppercase; }

        /* ── STATS BAR ── */
        .stats-bar { background: #14141c; padding: 40px 8%; display: flex; justify-content: space-between; flex-wrap: wrap; border-top: 1px solid rgba(255,255,255,0.05); }
        .stat-item { text-align: center; flex: 1; min-width: 150px; padding: 20px; }
        .stat-num { font-size: 2.2rem; font-weight: 900; background: var(--grad); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        .stat-lbl { color: var(--muted); font-size: .85rem; margin-top: 5px; text-transform: uppercase; letter-spacing: 1px; }

        /* ── FEATURES ── */
        .features-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 30px; }
        .feature-card { background: #141414; padding: 40px; border-radius: 20px; border: 1px solid rgba(255,255,255,0.05); transition: .3s; }
        .feature-card:hover { transform: translateY(-10px); border-color: rgba(229,9,20,0.3); }
        .feature-icon { width: 60px; height: 60px; border-radius: 16px; background: var(--grad); display: flex; align-items: center; justify-content: center; font-size: 1.5rem; margin-bottom: 25px; }

        /* ── WALLET & ACCOUNT ── */
        .acc-stat { background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.08); padding: 40px 30px; border-radius: 24px; transition: .3s; }
        .acc-stat:hover { border-color: rgba(255,255,255,0.15); background: rgba(255,255,255,0.05); }
        .btn-withdraw { background: linear-gradient(135deg, #6f42c1, #4e22a3); color: white; padding: 14px 28px; border-radius: 12px; text-decoration: none; font-weight: 700; font-size: 0.9rem; transition: .25s; box-shadow: 0 10px 20px rgba(111, 66, 193, 0.2); border: none; }
        .btn-withdraw:hover { transform: translateY(-2px); box-shadow: 0 15px 30px rgba(111, 66, 193, 0.3); color: white; }
        .copy-btn { background: var(--red); color: white; padding: 15px 35px; border-radius: 12px; font-weight: 700; border: none; cursor: pointer; transition: .2s; }
        .copy-btn:hover { background: #f40612; transform: scale(1.02); }

        .modal-bg { display: none; position: fixed; inset: 0; z-index: 1000; background: rgba(0,0,0,0.85); align-items: flex-start; justify-content: center; backdrop-filter: blur(8px); overflow-y: auto; padding: 40px 10px; scroll-behavior: smooth; }
        .modal-bg.open { display: flex; }
        .modal-box { background: linear-gradient(145deg, #151515 0%, #0a0a0a 100%); padding: 40px; border-radius: 24px; width: 90%; max-width: 500px; text-align: center; border: 1px solid rgba(255,255,255,0.1); position: relative; box-shadow: 0 20px 60px rgba(0,0,0,0.8); margin: 20px auto; }
        .close-modal {
            position: absolute;
            top: 20px;
            right: 20px;
            width: 36px;
            height: 36px;
            background: rgba(255,255,255,0.1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #aaa;
            font-size: 1.1rem;
            cursor: pointer;
            transition: all 0.3s ease;
            z-index: 100;
            border: 1px solid rgba(255,255,255,0.1);
        }
        .close-modal:hover {
            color: #fff;
            background: var(--red);
            border-color: var(--red);
            transform: rotate(90deg);
        }
        
        @media (max-width: 992px) {
            .section-padding { padding: 60px 5%; }
            .slide-content h2 { font-size: 3rem; }
        }

        @media(max-width:768px){
            nav { padding: 12px 15px; }
            .nav-logo { font-size: 1.4rem; }
            .return-text { display: none; } /* Hide Return to Movies text */
            .nav-avatar-name { display: none; } /* Hide name on small mobile */
            
            .section-padding { padding: 40px 15px; }
            .slide-content { padding: 0 15px; text-align: center; }
            .slide-content h2 { font-size: 2.2rem; margin-bottom: 15px; }
            .slide-content p { font-size: 1rem; margin-bottom: 25px; }
            
            .stats-bar { padding: 25px 15px; display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
            .stat-item { min-width: unset; padding: 15px 10px; border: 1px solid rgba(255,255,255,0.05); border-radius: 12px; }
            .stat-num { font-size: 1.4rem; }
            
            .modal-box { padding: 30px 20px; border-radius: 15px; margin: 10px auto; }
            .close-modal { top: 15px; right: 15px; width: 32px; height: 32px; font-size: 1rem; }
            
            .features-grid { grid-template-columns: 1fr; gap: 20px; }
            .feature-card { padding: 30px 20px; }
        }

        @media(max-width: 576px) {
            .hero-buttons { flex-direction: column; width: 100%; }
            .hero-buttons .btn-primary-hero { width: 100%; justify-content: center; }
            
            .acc-stat { padding: 25px 20px; }
            .referral-box { padding: 25px 15px !important; }
            .referral-input-group { flex-direction: column; }
            .referral-input-group button { width: 100%; }
        }
    </style>
</head>
<body>

<nav>
    <div class="nav-left d-flex align-items-center gap-2 gap-md-4">
        <a href="dashboard.php" class="nav-logo"><i class="fas fa-film me-1 me-md-2"></i>TSFlix</a>
        <a href="dashboard.php" style="text-decoration: none; color: var(--muted); font-size: 0.85rem; font-weight: 600; padding: 8px 12px; border: 1px solid rgba(255,255,255,0.1); border-radius: 12px; display: flex; align-items: center; gap: 6px; transition: .2s; height: 38px;" 
           onmouseover="this.style.color='white'; this.style.borderColor='rgba(255,255,255,0.3)'" 
           onmouseout="this.style.color='var(--muted)'; this.style.borderColor='rgba(255,255,255,0.1)'">
            <i class="fas fa-chevron-left" style="font-size: 0.7rem;"></i> <span class="return-text">Return to Movies</span>
        </a>
    </div>
    <div class="nav-right d-flex align-items-center gap-2 gap-md-3">
        <span class="d-none d-lg-inline nav-avatar-name"><?php echo htmlspecialchars($user['full_name']); ?></span>
        <div class="nav-avatar" style="min-width: 34px; width: 34px; height: 34px; border-radius: 50%; background: var(--grad); display: flex; align-items: center; justify-content: center; font-weight: 900; font-size: .85rem; color: white;">
            <?php echo strtoupper(substr($user['full_name'], 0, 1)); ?>
        </div>
        <a href="logout.php" class="nav-logout" style="padding: 7px 12px;">Logout</a>
    </div>
</nav>

<!-- HERO -->
<div class="swiper hero-swiper">
    <div class="swiper-wrapper">
        <?php foreach ($dbSlider as $s): ?>
        <div class="swiper-slide">
            <img src="<?php echo htmlspecialchars($s['img']); ?>" class="slide-img">
            <div class="slide-overlay"></div>
            <div class="slide-content">
                <div class="section-tag" style="background:rgba(255,193,7,0.1); border-color:rgba(255,193,7,0.3); color:#ffc107;">
                    <i class="fas fa-star me-1"></i> Highly Recommended
                </div>
                <h2><?php echo htmlspecialchars($s['title']); ?></h2>
                <p><?php echo htmlspecialchars($s['desc']); ?></p>
                <div class="d-flex gap-3 hero-buttons">
                    <a href="<?php echo htmlspecialchars($s['link'] ?? '#'); ?>" class="btn-primary-hero"><i class="fas fa-info-circle"></i> More Info</a>
                    <a href="services/tsflix-ott.php" class="btn-primary-hero" style="background: rgba(255,255,255,0.1); box-shadow: none;"><i class="fas fa-play me-2"></i> Watch Movie</a>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <div class="swiper-pagination"></div>
</div>

<!-- STATS -->
<div class="stats-bar">
    <div class="stat-item">
        <div class="stat-num"><?php echo htmlspecialchars($dashboardSettings["stat_1_val"] ?? '5000+'); ?></div>
        <div class="stat-lbl"><?php echo htmlspecialchars($dashboardSettings["stat_1_lbl"] ?? 'Tamil Movies'); ?></div>
    </div>
    <div class="stat-item">
        <div class="stat-num"><?php echo htmlspecialchars($dashboardSettings["stat_2_val"] ?? 'HD'); ?></div>
        <div class="stat-lbl"><?php echo htmlspecialchars($dashboardSettings["stat_2_lbl"] ?? 'Crystal Clear'); ?></div>
    </div>
    <div class="stat-item">
        <div class="stat-num"><?php echo htmlspecialchars($dashboardSettings["stat_3_val"] ?? '24/7'); ?></div>
        <div class="stat-lbl"><?php echo htmlspecialchars($dashboardSettings["stat_3_lbl"] ?? 'Availability'); ?></div>
    </div>
    <div class="stat-item">
        <div class="stat-num"><?php echo htmlspecialchars($dashboardSettings["stat_4_val"] ?? 'LKR 0'); ?></div>
        <div class="stat-lbl"><?php echo htmlspecialchars($dashboardSettings["stat_4_lbl"] ?? 'Free Trial'); ?></div>
    </div>
</div>

<!-- PROMO SLIDER -->
<?php if (!empty($dbPromo)): ?>
<section class="section-padding" style="background: #06060c;">
    <div class="section-tag"><i class="fas fa-fire me-1"></i> <?php echo htmlspecialchars($dashboardSettings['promo_title'] ?? 'Featured Promotions'); ?></div>
    <h2 class="section-title"><?php echo htmlspecialchars($dashboardSettings['promo_subtitle'] ?? 'Upcoming & Trending Blockbusters'); ?></h2>
    
    <div class="swiper promo-swiper">
        <div class="swiper-wrapper">
            <?php foreach ($dbPromo as $p): ?>
            <div class="swiper-slide" style="width: auto;">
                <a href="<?php echo htmlspecialchars($p['link'] ?? '#'); ?>" class="promo-card" style="display: block; width: 230px;">
                    <div class="promo-badge">Exclusive</div>
                    <img src="<?php echo htmlspecialchars($p['img']); ?>" alt="Poster">
                </a>
            </div>
            <?php endforeach; ?>
        </div>
        <div class="swiper-pagination promo-pagination" style="bottom:-35px;"></div>
    </div>
</section>
<?php endif; ?>

<!-- PRE-BOOKING SECTION -->
<?php if (!empty($prebookingMovies)): ?>
<section class="section-padding" style="background: #0d0d15;">
    <div class="section-tag" style="background: rgba(142,45,226,0.1); border-color: rgba(142,45,226,0.3); color: #8e2de2;"><i class="fas fa-calendar-star me-1"></i> Pre-booking Offers</div>
    <div class="d-flex justify-content-between align-items-end mb-4">
        <h2 class="section-title mb-0"><?php echo htmlspecialchars($dashboardSettings['prebook_title'] ?? 'Pre-book Upcoming Movies'); ?></h2>
        <div style="font-size: 0.9rem; color: #8e2de2; font-weight: 700;"><i class="fas fa-percent me-1"></i> Exclusive Early Bird Discounts</div>
    </div>
    
    <div class="swiper prebook-swiper">
        <div class="swiper-wrapper">
            <?php foreach ($prebookingMovies as $m): 
                $originalPrice = ($currentCurrency === 'USD') ? ($m['usd_price'] ?? 0) : ($m['price'] ?? 0);
                $discount = $m['prebooking_discount'] ?? 0;
                $finalPrice = $originalPrice * (1 - $discount/100);
            ?>
            <div class="swiper-slide" style="width: auto;">
                <div class="feature-card" style="width: 280px; padding: 20px; position: relative; border-color: rgba(142,45,226,0.2);">
                    <div style="aspect-ratio: 2/3; border-radius: 12px; overflow: hidden; margin-bottom: 20px; position: relative;">
                        <img src="<?php echo htmlspecialchars($m['thumbnail_url']); ?>" alt="Poster" style="width: 100%; height: 100%; object-fit: cover;">
                        <div style="position: absolute; top: 12px; right: 12px; background: #8e2de2; color: white; padding: 4px 10px; border-radius: 6px; font-size: 0.7rem; font-weight: 800;">-<?php echo round($discount); ?>% OFF</div>
                    </div>
                    <h3 style="font-size: 1.1rem; margin-bottom: 10px; display: -webkit-box; -webkit-line-clamp: 1; -webkit-box-orient: vertical; overflow: hidden;"><?php echo htmlspecialchars($m['title']); ?></h3>
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <span style="font-size: 1.2rem; font-weight: 900; color: #8e2de2;"><?php echo $currencySymbol; ?> <?php echo number_format($finalPrice, 2); ?></span>
                        <span style="font-size: 0.85rem; color: var(--muted); text-decoration: line-through;"><?php echo $currencySymbol; ?> <?php echo number_format($originalPrice, 2); ?></span>
                    </div>
                    <a href="checkout.php?type=movie&id=<?php echo $m['id']; ?>" class="btn-primary-hero w-100 justify-content-center" style="background: linear-gradient(135deg, #8e2de2, #4e22a3); font-size: 0.85rem; padding: 10px; text-decoration: none;">
                        <i class="fas fa-ticket-alt me-2"></i> Pre-book Now
                    </a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <div class="swiper-pagination prebook-pagination" style="bottom:-35px;"></div>
    </div>
</section>
<?php endif; ?>

<!-- FEATURES -->
<section class="section-padding">
    <div class="section-tag"><i class="fas fa-rocket me-1"></i> Experience Reality</div>
    <h2 class="section-title"><?php echo htmlspecialchars($dashboardSettings['features_title'] ?? 'Everything You Love About Cinema'); ?></h2>
    <div class="features-grid">
        <?php foreach ($dbFeatures as $f): ?>
        <div class="feature-card">
            <div class="feature-icon"><i class="fas <?php echo htmlspecialchars($f['icon']); ?>"></i></div>
            <h3><?php echo htmlspecialchars($f['title']); ?></h3>
            <p><?php echo htmlspecialchars($f['desc']); ?></p>
        </div>
        <?php endforeach; ?>
    </div>
</section>





<footer class="section-padding text-center" style="border-top:1px solid rgba(255,255,255,0.05); background: #06060c;">
    <div class="nav-logo mb-3 justify-content-center" style="font-size: 1.8rem;">TSFlix</div>
    <p style="color: var(--muted);">&copy; 2024 TSFlix. All Rights Reserved. Sri Lankan Tamil Cinema OTT.</p>
</footer>

<script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
<script>
    // Sliders
    new Swiper('.hero-swiper', { loop: (document.querySelectorAll('.hero-swiper .swiper-slide').length > 1), autoplay: { delay: 6000 }, effect: 'fade', pagination: { el: '.hero-pagination', clickable: true } });
    new Swiper('.promo-swiper', { slidesPerView: 'auto', spaceBetween: 25, loop: (document.querySelectorAll('.promo-swiper .swiper-slide').length > 1), autoplay: { delay: 4000 }, pagination: { el: '.promo-pagination', clickable: true } });
    new Swiper('.prebook-swiper', { slidesPerView: 'auto', spaceBetween: 25, loop: false, pagination: { el: '.prebook-pagination', clickable: true } });


</script>
    <?php include 'includes/mobile_nav.php'; ?>
</body>
</html>
