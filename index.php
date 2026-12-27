<?php
session_start();
require_once 'config.php';
require_once 'database.php';

$db = new Database();

// Get settings
$settings = $db->selectOne('user_dashboard_settings', '*', 'id = 1');
if (!$settings) {
    $settings = [
        'hero_title' => '<h1><span class="text-red-600">TS</span>FLIX — <span class="text-red-600">Stream</span><br>Unlimited Tamil Cinema</h1>',
        'hero_subtitle' => "Experience high-quality Tamil movies, series and originals from around the world.",
        'hero_badge_text' => 'OFFICIAL STREAMING PARTNER',
        'hero_slider_json' => '[]'
    ];
}

$heroSlides = json_decode((string)($settings['hero_slider_json'] ?? '[]'), true) ?: [];

// Get featured movies (for the slider if hero_slider_json is empty)
$featuredMovies = $db->select('movies', '*', 'status = "Active" AND featured = 1', [], 'id DESC', '5');
if (empty($featuredMovies)) {
    $featuredMovies = $db->select('movies', '*', 'status = "Active"', [], 'id DESC', '5');
}

// Get Trending/Latest
$trendingMovies = $db->select('movies', '*', 'status = "Active"', [], 'rating DESC, created_at DESC', '10');

// Get categories
$genres = [
    ['name' => 'Originals', 'icon' => '💎', 'slug' => 'originals'],
    ['name' => 'Action', 'icon' => '🔥', 'slug' => 'action'],
    ['name' => 'Comedy', 'icon' => '😂', 'slug' => 'comedy'],
    ['name' => 'Drama', 'icon' => '🎭', 'slug' => 'drama'],
    ['name' => 'Thriller', 'icon' => '🎬', 'slug' => 'thriller']
];

$pageTitle = "Premium Tamil OTT";
?>
<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo APP_NAME; ?> - <?php echo $pageTitle; ?></title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700;900&family=Arima+Madurai:wght@100;200;300;400;500;700;800;900&family=Noto+Sans+Tamil:wght@100;200;300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="assets/css/tamil-fonts.css" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['Outfit', 'Arima Madurai', 'Noto Sans Tamil', 'sans-serif'] },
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
        body { background-color: #000; color: #fff; }
        .glass-nav { background: rgba(0, 0, 0, 0.7); backdrop-filter: blur(20px); border-bottom: 1px solid rgba(255,255,255,0.05); }
        .hero-gradient { background: linear-gradient(to top, #000 0%, transparent 50%, rgba(0,0,0,0.5) 100%); }
        .hero-side-gradient { background: linear-gradient(to right, #000 0%, transparent 100%); }
        .btn-brand { background-color: #E50914; transition: all 0.3s; }
        .btn-brand:hover { background-color: #f40612; transform: scale(1.05); }
        .movie-card { transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275); scroll-snap-align: start; }
        .movie-card:hover { transform: scale(1.06) translateY(-4px); z-index: 20; box-shadow: 0 20px 40px rgba(229, 9, 20, 0.25); }
        .glass-card { background: rgba(18, 18, 18, 0.75); backdrop-filter: blur(12px); border: 1px solid rgba(255,255,255,0.08); }
        .section-title::before { content: ''; display: inline-block; width: 4px; height: 24px; background: #E50914; margin-right: 12px; vertical-align: middle; border-radius: 2px; }
        .price-badge { background: rgba(0, 0, 0, 0.6); backdrop-filter: blur(5px); border: 1px solid rgba(255,255,255,0.1); }
        .scrollbar-hide::-webkit-scrollbar { display: none; }
        .scrollbar-hide { -ms-overflow-style: none; scrollbar-width: none; }
    </style>
</head>
<body class="overflow-x-hidden">

    <!-- Navbar -->
    <nav class="glass-nav fixed top-0 left-0 right-0 z-[100] px-4 py-3 md:px-6 md:py-4 flex items-center justify-between transition-all duration-300" id="navbar">
        <div class="flex items-center gap-10">
            <a href="index.php" class="flex items-center gap-2">
                <i class="fas fa-film text-brand text-2xl md:text-3xl"></i>
                <span class="text-xl md:text-2xl font-black uppercase tracking-tighter">
                    TS<span class="text-brand">FLIX</span>
                </span>
            </a>
            <div class="hidden lg:flex items-center gap-8 font-bold text-xs uppercase tracking-[0.2em] text-gray-400">
                <a href="index.php" class="text-white hover:text-brand transition">Home</a>
                <a href="movies.php" class="hover:text-brand transition">Watch</a>
                <a href="about.php" class="hover:text-brand transition">About</a>
                <a href="contact.php" class="hover:text-brand transition">Contact</a>
            </div>
        </div>
        
        <div class="flex items-center gap-4 md:gap-6">
            <form action="movies.php" method="GET" class="hidden sm:flex items-center bg-white/5 border border-white/10 rounded-full px-4 py-1.5 gap-2 group focus-within:border-brand transition">
                <i class="fas fa-search text-gray-500 text-xs group-focus-within:text-brand"></i>
                <input type="text" name="search" placeholder="Search films..." class="bg-transparent border-none outline-none text-xs w-40 placeholder:text-gray-600 text-white">
            </form>
            <!-- Premium QR Scanner Button (Hidden on Mobile, handled by sticky bottom nav) -->
            <button onclick="openInAppScanner()" class="hidden md:flex items-center gap-2 bg-gradient-to-r from-purple-600 to-indigo-600 hover:from-purple-500 hover:to-indigo-500 text-white px-5 py-2.5 rounded-full font-black text-xs uppercase tracking-widest shadow-lg shadow-purple-500/25 transition-all duration-300 hover:scale-105 active:scale-95">
                <i class="fas fa-qrcode text-sm"></i>
                <span>Scan QR</span>
            </button>
            <?php if(isset($_SESSION['user_id'])): ?>
                <a href="dashboard.php" class="hidden md:block font-bold text-xs hover:text-brand transition">ACCOUNT</a>
                <a href="logout.php" class="hidden md:block btn-brand px-6 py-2 rounded-full font-black text-xs uppercase tracking-widest shadow-lg shadow-brand/20">LOGOUT</a>
                <a href="dashboard.php" class="md:hidden w-8 h-8 rounded-full bg-brand/20 border border-brand/40 flex items-center justify-center text-brand" title="Account">
                    <i class="fas fa-user text-xs"></i>
                </a>
            <?php else: ?>
                <a href="login.php" class="hidden md:block font-bold text-xs hover:text-brand transition uppercase tracking-widest">Sign In</a>
                <a href="register.php" class="hidden md:block btn-brand px-6 py-2 rounded-full font-black text-xs uppercase tracking-widest shadow-lg shadow-brand/20">Join Free</a>
                <a href="login.php" class="md:hidden btn-brand px-4 py-1.5 rounded-full font-black text-[10px] uppercase tracking-wider">Sign In</a>
            <?php endif; ?>
        </div>
    </nav>

    <!-- Hero Slider -->
    <header class="relative w-full h-[55vh] md:h-[95vh] overflow-hidden">
        <div id="hero-container" class="relative w-full h-full">
            <?php 
            $slides = !empty($heroSlides) ? $heroSlides : $featuredMovies;
            foreach($slides as $index => $slide): 
                $img = isset($slide['img']) ? $slide['img'] : $slide['thumbnail_url'];
                $title = isset($slide['title']) ? $slide['title'] : $slide['title'];
                $desc = isset($slide['desc']) ? $slide['desc'] : $slide['description'];
                $link = isset($slide['link']) ? $slide['link'] : 'movie-details.php?id=' . $slide['id'];
                $isMovie = isset($slide['id']);
            ?>
            <div class="hero-slide absolute inset-0 transition-opacity duration-1000 <?php echo $index === 0 ? 'opacity-100 z-10' : 'opacity-0 z-0'; ?>" data-index="<?php echo $index; ?>">
                <!-- Background Image -->
                <div class="absolute inset-0">
                    <img src="<?php echo $img; ?>" class="w-full h-full object-cover" alt="<?php echo htmlspecialchars($title); ?>">
                    <div class="absolute inset-0 hero-gradient"></div>
                    <div class="absolute inset-0 hero-side-gradient"></div>
                </div>
                
                <!-- Content -->
                <div class="relative z-20 h-full flex flex-col justify-center px-4 md:px-20 max-w-4xl pt-10 md:pt-0">
                    <div class="flex items-center gap-2 md:gap-3 mb-3 md:mb-6">
                        <span class="bg-brand text-white text-[8px] md:text-[10px] font-black px-2 py-0.5 md:py-1 rounded flex items-center gap-1 uppercase tracking-widest">
                            <i class="fas fa-star text-[6px] md:text-[8px]"></i> FEATURED
                        </span>
                        <?php if($isMovie): ?>
                            <span class="text-[10px] md:text-xs font-bold text-gray-300"><?php echo $slide['release_year']; ?></span>
                            <span class="text-[10px] md:text-xs font-bold text-gray-300 px-1.5 py-0.5 border border-white/20 rounded"><?php echo $slide['rating']; ?></span>
                        <?php endif; ?>
                    </div>
                    <h1 class="text-2xl md:text-6xl font-black mb-3 md:mb-6 leading-[1.1] tracking-tighter drop-shadow-2xl">
                        <?php echo $title; ?>
                    </h1>
                    <p class="text-xs md:text-lg text-gray-300 mb-6 md:mb-10 max-w-2xl line-clamp-2 md:line-clamp-3 leading-relaxed font-light">
                        <?php echo htmlspecialchars($desc); ?>
                    </p>
                    <div class="flex flex-wrap gap-2 md:gap-4">
                        <a href="<?php echo $link; ?>" class="btn-brand px-6 py-2.5 md:px-10 md:py-4 rounded-full font-black text-xs md:text-sm uppercase tracking-[0.2em] flex items-center gap-2 md:gap-3 shadow-2xl shadow-brand/30">
                            <i class="fas fa-play text-[10px] md:text-xs"></i> Watch Now
                        </a>
                        
                        <?php if($isMovie && !empty($slide['trailer_url'])): ?>
                            <button onclick="openTrailer('<?php echo $slide['trailer_url']; ?>')" class="bg-white/10 hover:bg-white/20 backdrop-blur-md px-6 py-2.5 md:px-10 md:py-4 rounded-full font-black text-xs md:text-sm uppercase tracking-[0.2em] transition">
                                <i class="fas fa-film text-[10px] md:text-xs mr-1 md:mr-2"></i> Trailer
                            </button>
                        <?php endif; ?>

                        <a href="<?php echo $link; ?>" class="hidden md:inline-block bg-white/10 hover:bg-white/20 backdrop-blur-md px-10 py-4 rounded-full font-black text-sm uppercase tracking-[0.2em] transition">
                            More Info
                        </a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Trailer Modal -->
        <div id="trailerModal" class="fixed inset-0 z-[200] hidden flex items-center justify-center p-6">
            <div class="absolute inset-0 bg-black/95 backdrop-blur-xl" onclick="closeTrailer()"></div>
            <div class="relative w-full max-w-5xl aspect-video bg-black rounded-3xl overflow-hidden border border-white/10 shadow-2xl">
                <button onclick="closeTrailer()" class="absolute top-6 right-6 z-10 w-12 h-12 rounded-full bg-white/10 flex items-center justify-center hover:bg-brand transition">
                    <i class="fas fa-times"></i>
                </button>
                <div id="trailerPlayer" class="w-full h-full"></div>
            </div>
        </div>

        <script>
            function openTrailer(url) {
                const modal = document.getElementById('trailerModal');
                const player = document.getElementById('trailerPlayer');
                
                modal.classList.remove('hidden');
                document.body.style.overflow = 'hidden';

                if (url.includes('youtube.com') || url.includes('youtu.be')) {
                    let videoId = '';
                    if (url.includes('v=')) videoId = url.split('v=')[1].split('&')[0];
                    else videoId = url.split('/').pop();
                    player.innerHTML = `<iframe class="w-full h-full" src="https://www.youtube.com/embed/${videoId}?autoplay=1" frameborder="0" allow="autoplay; encrypted-media" allowfullscreen></iframe>`;
                } else if (url.includes('iframe.mediadelivery.net')) {
                    player.innerHTML = `<iframe class="w-full h-full" src="${url}?autoplay=true" loading="lazy" style="border: none;" allow="accelerometer; gyroscope; autoplay; encrypted-media; picture-in-picture;" allowfullscreen="true"></iframe>`;
                } else {
                    player.innerHTML = `<video class="w-full h-full" controls autoplay><source src="${url}" type="video/mp4"></video>`;
                }
            }

            function closeTrailer() {
                const modal = document.getElementById('trailerModal');
                const player = document.getElementById('trailerPlayer');
                modal.classList.add('hidden');
                player.innerHTML = '';
                document.body.style.overflow = 'auto';
            }
        </script>
        
        <!-- Slider Navigation -->
        <div class="absolute bottom-10 left-1/2 -translate-x-1/2 z-30 flex gap-3">
            <?php foreach($slides as $index => $slide): ?>
                <button onclick="goToSlide(<?php echo $index; ?>)" class="slide-dot w-2 h-2 rounded-full bg-white/30 transition-all duration-300 <?php echo $index === 0 ? 'bg-brand !w-8' : ''; ?>" id="dot-<?php echo $index; ?>"></button>
            <?php endforeach; ?>
        </div>
    </header>

    <!-- Categories -->
    <section class="py-8 md:py-12 px-2 md:px-20 -mt-8 md:-mt-20 relative z-40 overflow-hidden">
        <div class="flex overflow-x-auto md:flex-wrap md:justify-center gap-3 md:gap-4 scrollbar-hide px-4 md:px-0 py-2">
            <?php foreach($genres as $g): ?>
            <a href="movies.php?genre=<?php echo $g['slug']; ?>" class="group bg-card/80 backdrop-blur-xl border border-white/5 hover:border-brand/50 px-4 py-3 md:px-8 md:py-5 rounded-xl md:rounded-3xl flex items-center gap-2 md:gap-4 transition duration-500 hover:-translate-y-2 flex-none">
                <span class="text-lg md:text-2xl group-hover:scale-125 transition duration-500"><?php echo $g['icon']; ?></span>
                <span class="font-bold text-[10px] md:text-sm tracking-widest uppercase text-gray-400 group-hover:text-white"><?php echo $g['name']; ?></span>
            </a>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- Trending Row -->
    <section class="py-20 px-6 md:px-20 overflow-hidden">
        <div class="flex items-center justify-between mb-10">
            <h2 class="section-title text-2xl font-black uppercase tracking-tighter italic">Trending <span class="text-brand">Now</span></h2>
            <a href="movies.php" class="text-[10px] font-black uppercase tracking-[0.3em] text-gray-500 hover:text-white transition flex items-center gap-2">View All <i class="fas fa-arrow-right"></i></a>
        </div>
        
        <div class="flex gap-4 md:gap-6 overflow-x-auto pb-10 scrollbar-hide snap-x px-4 md:px-0">
            <?php foreach($trendingMovies as $m): ?>
            <div class="flex-none snap-start flex flex-col">
                <div class="movie-card w-36 md:w-80 aspect-[2/3] relative rounded-2xl md:rounded-[2rem] overflow-hidden bg-card group">
                    <a href="movie-details.php?id=<?php echo $m['id']; ?>" class="block w-full h-full relative">
                        <img src="<?php echo $m['thumbnail_url']; ?>" class="w-full h-full object-cover transition-transform duration-700 group-hover:scale-110" alt="<?php echo htmlspecialchars($m['title']); ?>">
                        
                        <!-- Badge -->
                        <div class="absolute top-2 left-2 md:top-4 md:left-4 z-30">
                            <span class="price-badge px-2 py-1 md:px-3 md:py-1.5 rounded-lg md:rounded-xl text-[8px] md:text-[10px] font-black uppercase tracking-widest">
                                <?php 
                                if ($m['is_free_preview']) echo '<span class="text-green-500 font-black">FREE</span>';
                                else echo 'LKR ' . number_format($m['price'], 0);
                                ?>
                            </span>
                        </div>

                        <!-- Info Overlay (Desktop Only) -->
                        <div class="hidden md:flex absolute inset-0 bg-gradient-to-t from-black via-black/20 to-transparent p-6 flex flex-col justify-end opacity-0 group-hover:opacity-100 transition-all duration-500 transform translate-y-10 group-hover:translate-y-0">
                            <div class="flex items-center gap-2 mb-2 text-xs font-bold text-gray-400">
                                <span><?php echo $m['release_year']; ?></span>
                                <span class="w-1 h-1 rounded-full bg-brand"></span>
                                <span class="text-yellow-500"><i class="fas fa-star text-[10px]"></i> <?php echo $m['rating']; ?></span>
                            </div>
                            <h3 class="text-xl font-black mb-4 truncate italic tracking-tighter"><?php echo htmlspecialchars($m['title']); ?></h3>
                            <div class="flex gap-2">
                                <span class="flex-1 btn-brand py-3 rounded-2xl text-center font-black text-[10px] uppercase tracking-widest">Watch Now</span>
                                <span class="w-12 h-12 rounded-2xl bg-white/10 flex items-center justify-center hover:bg-white/20 transition"><i class="fas fa-plus text-xs"></i></span>
                            </div>
                        </div>
                    </a>
                </div>
                <!-- Mobile Movie Info -->
                <div class="mt-2 block md:hidden w-36 px-1">
                    <a href="movie-details.php?id=<?php echo $m['id']; ?>">
                        <h4 class="text-xs font-black truncate text-white leading-tight uppercase tracking-wider"><?php echo htmlspecialchars($m['title']); ?></h4>
                    </a>
                    <div class="flex items-center justify-between text-[9px] text-gray-500 mt-1 font-bold">
                        <span><?php echo $m['release_year']; ?></span>
                        <span class="text-yellow-500 flex items-center gap-0.5"><i class="fas fa-star text-[8px]"></i> <?php echo $m['rating']; ?></span>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- How It Works -->
    <section class="py-24 px-6 md:px-20 bg-surface">
        <div class="max-w-7xl mx-auto grid grid-cols-1 lg:grid-cols-2 gap-20 items-center">
            <div>
                <h2 class="section-title text-4xl md:text-5xl font-black mb-8 leading-tight italic tracking-tighter">Start Your <span class="text-brand">Cinematic Journey</span> in Seconds</h2>
                <p class="text-lg text-gray-400 mb-12 font-light leading-relaxed">Join Sri Lanka's fastest growing OTT platform and enjoy exclusive Tamil originals, blockbuster movies, and award-winning short films anywhere, anytime.</p>
                
                <div class="space-y-8">
                    <div class="flex gap-6 group">
                        <div class="w-14 h-14 rounded-2xl bg-brand/10 border border-brand/20 flex items-center justify-center text-brand text-2xl font-black group-hover:bg-brand group-hover:text-white transition duration-500">1</div>
                        <div>
                            <h4 class="text-xl font-bold mb-2">Create Account</h4>
                            <p class="text-gray-500 text-sm">Join the TSFlix family for free and explore our massive library.</p>
                        </div>
                    </div>
                    <div class="flex gap-6 group">
                        <div class="w-14 h-14 rounded-2xl bg-brand/10 border border-brand/20 flex items-center justify-center text-brand text-2xl font-black group-hover:bg-brand group-hover:text-white transition duration-500">2</div>
                        <div>
                            <h4 class="text-xl font-bold mb-2">Pick Your Experience</h4>
                            <p class="text-gray-500 text-sm">Choose between subscriptions or pay-per-movie options.</p>
                        </div>
                    </div>
                    <div class="flex gap-6 group">
                        <div class="w-14 h-14 rounded-2xl bg-brand/10 border border-brand/20 flex items-center justify-center text-brand text-2xl font-black group-hover:bg-brand group-hover:text-white transition duration-500">3</div>
                        <div>
                            <h4 class="text-xl font-bold mb-2">Enjoy Anywhere</h4>
                            <p class="text-gray-500 text-sm">Stream on your TV, laptop, or mobile with crystal clear 4K quality.</p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="relative">
                <div class="absolute -inset-4 bg-brand/20 blur-[100px] rounded-full"></div>
                <div class="relative bg-card p-4 rounded-[3rem] border border-white/5 shadow-2xl">
                    <img src="assets/images/tsflix_experience_banner.png" class="rounded-[2rem] w-full" alt="Experience">
                    <div class="absolute -bottom-8 -left-8 bg-brand p-8 rounded-3xl shadow-2xl animate-bounce">
                        <i class="fas fa-play text-3xl"></i>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-black pt-24 pb-12 px-6 md:px-20 border-t border-white/5">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-16 mb-20">
            <div class="lg:col-span-1">
                <a href="index.php" class="flex items-center gap-2 mb-8">
                    <i class="fas fa-film text-brand text-3xl"></i>
                    <span class="text-2xl font-black uppercase tracking-tighter">TS<span class="text-brand">FLIX</span></span>
                </a>
                <p class="text-gray-500 text-sm leading-relaxed mb-8">Premium Tamil cinema streaming platform. Experience the magic of movies in high definition from the comfort of your home.</p>
                <div class="flex gap-4">
                    <a href="#" class="w-10 h-10 rounded-xl bg-white/5 flex items-center justify-center hover:bg-brand transition duration-500"><i class="fab fa-facebook-f"></i></a>
                    <a href="#" class="w-10 h-10 rounded-xl bg-white/5 flex items-center justify-center hover:bg-brand transition duration-500"><i class="fab fa-instagram"></i></a>
                    <a href="#" class="w-10 h-10 rounded-xl bg-white/5 flex items-center justify-center hover:bg-brand transition duration-500"><i class="fab fa-x-twitter"></i></a>
                </div>
            </div>
            <div>
                <h4 class="text-white font-black uppercase tracking-widest text-xs mb-8">Navigation</h4>
                <ul class="space-y-4 text-gray-500 text-xs font-bold uppercase tracking-widest">
                    <li><a href="index.php" class="hover:text-brand transition">Home</a></li>
                    <li><a href="movies.php" class="hover:text-brand transition">Movies</a></li>
                    <li><a href="series.php" class="hover:text-brand transition">Web Series</a></li>
                    <li><a href="originals.php" class="hover:text-brand transition">Originals</a></li>
                </ul>
            </div>
            <div>
                <h4 class="text-white font-black uppercase tracking-widest text-xs mb-8">Support</h4>
                <ul class="space-y-4 text-gray-500 text-xs font-bold uppercase tracking-widest">
                    <li><a href="about.php" class="hover:text-brand transition">About Us</a></li>
                    <li><a href="contact.php" class="hover:text-brand transition">Contact</a></li>
                    <li><a href="faq.php" class="hover:text-brand transition">FAQ</a></li>
                    <li><a href="terms.php" class="hover:text-brand transition">Terms</a></li>
                </ul>
            </div>
            <div>
                <h4 class="text-white font-black uppercase tracking-widest text-xs mb-8">Subscription</h4>
                <p class="text-gray-500 text-xs mb-6 font-bold leading-loose">Get unlimited access to premium content starting from LKR 299/month.</p>
                <a href="register.php" class="btn-brand w-full py-4 rounded-xl font-black text-xs uppercase tracking-widest block text-center">Subscribe Now</a>
            </div>
        </div>
        <div class="pt-12 border-t border-white/5 flex flex-col md:flex-row justify-between items-center gap-6">
            <p class="text-gray-600 text-[10px] font-black tracking-[0.3em] uppercase">© <?php echo date('Y'); ?> TSFLIX OTT. All rights reserved.</p>
            <div class="flex gap-8 text-gray-600 text-[10px] font-black tracking-[0.3em] uppercase">
                <a href="privacy.php" class="hover:text-white transition">Privacy</a>
                <a href="cookies.php" class="hover:text-white transition">Cookies</a>
            </div>
        </div>
    </footer>

    <script>
        // Hero Slider Logic
        let currentSlide = 0;
        const slides = document.querySelectorAll('.hero-slide');
        const dots = document.querySelectorAll('.slide-dot');
        const totalSlides = slides.length;

        function showSlide(n) {
            slides[currentSlide].classList.remove('opacity-100', 'z-10');
            slides[currentSlide].classList.add('opacity-0', 'z-0');
            dots[currentSlide].classList.remove('bg-brand', '!w-8');
            dots[currentSlide].classList.add('bg-white/30');

            currentSlide = (n + totalSlides) % totalSlides;

            slides[currentSlide].classList.remove('opacity-0', 'z-0');
            slides[currentSlide].classList.add('opacity-100', 'z-10');
            dots[currentSlide].classList.remove('bg-white/30');
            dots[currentSlide].classList.add('bg-brand', '!w-8');
        }

        function goToSlide(n) {
            showSlide(n);
            resetInterval();
        }

        function nextSlide() {
            showSlide(currentSlide + 1);
        }

        let slideInterval = setInterval(nextSlide, 7000);

        function resetInterval() {
            clearInterval(slideInterval);
            slideInterval = setInterval(nextSlide, 7000);
        }

        // Navbar scroll effect
        window.addEventListener('scroll', () => {
            const nav = document.getElementById('navbar');
            if (window.scrollY > 50) {
                nav.classList.add('py-3', 'bg-black/90');
                nav.classList.remove('py-4', 'bg-black/70');
            } else {
                nav.classList.add('py-4', 'bg-black/70');
                nav.classList.remove('py-3', 'bg-black/90');
            }
        });
    </script>

    <!-- In-App Camera Scanner Modal with glassmorphic style -->
    <div id="scannerModal" class="fixed inset-0 z-[200] hidden flex items-center justify-center p-6">
        <!-- Blur Backdrop -->
        <div class="absolute inset-0 bg-black/90 backdrop-blur-xl" onclick="closeInAppScanner()"></div>
        <!-- Modal Card -->
        <div class="relative w-full max-w-md bg-zinc-950/80 border border-white/10 rounded-[32px] overflow-hidden shadow-2xl flex flex-col backdrop-blur-2xl">
            <!-- Header -->
            <div class="p-6 border-b border-white/5 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-xl bg-purple-600/20 flex items-center justify-center text-purple-400">
                        <i class="fas fa-camera text-sm"></i>
                    </div>
                    <h3 class="font-black text-sm uppercase tracking-wider text-white">In-App Ticket Scanner</h3>
                </div>
                <button onclick="closeInAppScanner()" class="w-10 h-10 rounded-full bg-white/5 flex items-center justify-center hover:bg-red-600 hover:text-white transition duration-300 text-gray-400">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>
            
            <!-- Video Reader Container -->
            <div class="p-6 flex flex-col items-center justify-center relative">
                <div id="reader" class="w-full rounded-2xl overflow-hidden bg-black/40 border border-white/5" style="min-height: 250px;"></div>
                
                <!-- Overlay loading indicator -->
                <div id="scanner-loading" class="absolute inset-0 bg-black/80 backdrop-blur-md flex flex-col items-center justify-center text-xs font-bold text-gray-400 gap-4 rounded-[32px] m-6">
                    <div class="w-8 h-8 border-2 border-purple-500 border-t-transparent rounded-full animate-spin"></div>
                    <span class="tracking-widest font-black text-[10px]">INITIALIZING CAMERA...</span>
                </div>
                
                <p class="text-[9px] text-gray-500 text-center font-black uppercase tracking-[0.2em] mt-6 leading-relaxed">
                    Align your movie ticket QR code inside the frame to scan and start streaming instantly
                </p>
            </div>
        </div>
    </div>

    <!-- html5-qrcode JS library CDN -->
    <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
    <script>
        let html5QrcodeScanner = null;

        function openInAppScanner() {
            const modal = document.getElementById('scannerModal');
            const loading = document.getElementById('scanner-loading');
            
            modal.classList.remove('hidden');
            document.body.style.overflow = 'hidden';
            loading.classList.remove('hidden');

            try {
                if (html5QrcodeScanner) {
                    try {
                        html5QrcodeScanner.clear();
                    } catch(e) {}
                }
                html5QrcodeScanner = new Html5Qrcode("reader");
                const config = { fps: 15, qrbox: { width: 220, height: 220 } };

                // Get list of cameras to find the main back/rear lens
                Html5Qrcode.getCameras().then(devices => {
                    let cameraId = null;
                    if (devices && devices.length > 0) {
                        // Search for rear/back camera specifically
                        for (let device of devices) {
                            const label = device.label.toLowerCase();
                            if (label.includes("back") || label.includes("rear") || label.includes("environment")) {
                                cameraId = device.id;
                                break;
                            }
                        }
                        // If specific rear camera label not found, use the last one in the list (typically the primary rear lens)
                        if (!cameraId) {
                            cameraId = devices[devices.length - 1].id;
                        }
                    }

                    const targetCamera = cameraId ? cameraId : { facingMode: "environment" };

                    html5QrcodeScanner.start(
                        targetCamera,
                        config,
                        onQrScanSuccess,
                        onQrScanError
                    ).then(() => {
                        loading.classList.add('hidden');
                    }).catch(err => {
                        console.warn("Camera start error with selected camera, retrying default environment:", err);
                        // Fallback to default facingMode environment
                        html5QrcodeScanner.start(
                            { facingMode: "environment" },
                            config,
                            onQrScanSuccess,
                            onQrScanError
                        ).then(() => {
                            loading.classList.add('hidden');
                        }).catch(e => {
                            showScannerError("Camera access denied or unsupported on this device. Please grant camera permissions in your settings and try again.");
                        });
                    });
                }).catch(err => {
                    console.warn("Error getting cameras, falling back to facingMode:", err);
                    html5QrcodeScanner.start(
                        { facingMode: "environment" },
                        config,
                        onQrScanSuccess,
                        onQrScanError
                    ).then(() => {
                        loading.classList.add('hidden');
                    }).catch(e => {
                        showScannerError("Camera access denied or unsupported on this device. Please grant camera permissions in your settings and try again.");
                    });
                });
            } catch (e) {
                console.error("Scanner setup failed:", e);
                showScannerError("Unable to open scanner: " + e.message);
            }
        }

        function showScannerError(msg) {
            document.getElementById('scanner-loading').classList.add('hidden');
            alert(msg);
            closeInAppScanner();
        }

        function closeInAppScanner() {
            const modal = document.getElementById('scannerModal');
            modal.classList.add('hidden');
            document.body.style.overflow = 'auto';

            if (html5QrcodeScanner) {
                try {
                    html5QrcodeScanner.stop().then(() => {
                        html5QrcodeScanner = null;
                    }).catch(err => {
                        console.error("Error stopping scanner:", err);
                        html5QrcodeScanner = null;
                    });
                } catch (e) {
                    console.error("Error stopping scanner synchronously:", e);
                    html5QrcodeScanner = null;
                }
            }
        }

        function onQrScanSuccess(decodedText, decodedResult) {
            console.log("QR Decoded Successfully:", decodedText);
            
            if (html5QrcodeScanner) {
                html5QrcodeScanner.stop().then(() => {
                    html5QrcodeScanner = null;
                    processScannedData(decodedText);
                }).catch(() => {
                    html5QrcodeScanner = null;
                    processScannedData(decodedText);
                });
            } else {
                processScannedData(decodedText);
            }
        }

        function onQrScanError(error) {
            // Silently ignore frame scanner matching errors to prevent UI spamming
        }

        function processScannedData(text) {
            let pin = "";
            try {
                if (text.includes("scan.php") && text.includes("pin=")) {
                    const urlObj = new URL(text);
                    pin = urlObj.searchParams.get("pin");
                } else if (text.startsWith("http://") || text.startsWith("https://")) {
                    const urlObj = new URL(text);
                    pin = urlObj.searchParams.get("pin") || text.split('/').pop();
                } else {
                    pin = text.trim();
                }
            } catch (e) {
                pin = text.trim();
            }

            if (pin) {
                window.location.href = `scan.php?pin=${encodeURIComponent(pin)}`;
            } else {
                alert("Invalid QR ticket scanned. Please scan a valid TSFlix movie QR ticket.");
                openInAppScanner(); // Re-open scanner
            }
        }

        // Auto-open scanner if 'scan' URL parameter is present (for mobile nav/deep-linking)
        window.addEventListener('load', () => {
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.has('scan')) {
                openInAppScanner();
            }
        });
    </script>

    <?php include 'includes/mobile_nav.php'; ?>

</body>
</html>
