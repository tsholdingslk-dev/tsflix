<?php
session_start();
require_once 'config.php';
require_once 'database.php';

// Auth check
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$db = new Database();
$userId = $_SESSION['user_id'];

// Get user details
$user = $db->selectOne('users', '*', 'id = :id', ['id' => $userId]);

if (!$user) {
    session_destroy();
    header('Location: login.php?error=session_expired');
    exit();
}

// Get active subscriptions
$subscription = $db->selectOne('ott_subscriptions s JOIN ott_plans p ON s.plan_id = p.id', 'p.name as plan_name, s.end_date, s.status', 's.user_id = :uid AND s.status = "active"', ['uid' => $userId]);

// Get rented movies
$rentals = $db->select('movie_rentals r JOIN movies m ON r.movie_id = m.id', 'm.title, m.thumbnail_url, r.expiry_date, m.id as movie_id', 'r.user_id = :uid AND r.status = "active"', ['uid' => $userId], 'r.expiry_date DESC');

// Get Featured Movies for Slider
$featuredMovies = $db->select('movies', '*', 'status = "Active" AND featured = 1', [], 'id DESC LIMIT 5');

// Get Latest Movies for Grid
$latestMovies = $db->select('movies', '*', 'status = "Active"', [], 'id DESC LIMIT 12');

$pageTitle = "My Dashboard";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - <?php echo APP_NAME; ?></title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@10/swiper-bundle.min.css" />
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
        .glass-card { background: rgba(20, 20, 20, 0.4); backdrop-filter: blur(20px); border: 1px solid rgba(255,255,255,0.05); }
        .sidebar { background: rgba(5, 5, 8, 0.9); border-right: 1px solid rgba(255,255,255,0.05); }
        .ts { background: var(--grad); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        .btn-premium { background: var(--grad); transition: 0.3s; }
        .btn-premium:hover { transform: translateY(-2px); box-shadow: 0 10px 20px rgba(229, 9, 20, 0.3); }
        .nav-link.active { background: rgba(229, 9, 20, 0.1); color: var(--red); border-right: 3px solid var(--red); }
        
        /* Swiper Custom */
        .swiper { width: 100%; border-radius: 30px; margin-bottom: 2rem; }
        .swiper-pagination-bullet { background: #fff !important; opacity: 0.5; }
        .swiper-pagination-bullet-active { background: var(--red) !important; opacity: 1; width: 25px !important; border-radius: 5px !important; }
        
        .movie-card:hover .play-btn { opacity: 1; transform: scale(1); }
    </style>
</head>
<body class="flex min-h-screen">

    <!-- Sidebar -->
    <aside class="sidebar w-72 flex-shrink-0 hidden lg:flex flex-col p-8 fixed h-full z-40">
        <a href="index.php" class="flex items-center gap-2 mb-16">
            <i class="fas fa-film text-netflix text-3xl"></i>
            <span class="text-2xl font-black uppercase tracking-tighter">
                <span class="ts">TS</span>FLIX
            </span>
        </a>

        <nav class="space-y-4 flex-grow">
            <a href="dashboard.php" class="nav-link active flex items-center gap-4 px-6 py-4 rounded-xl font-bold transition">
                <i class="fas fa-th-large"></i> Overview
            </a>
            <a href="movies.php" class="nav-link flex items-center gap-4 px-6 py-4 rounded-xl font-bold text-gray-500 hover:text-white transition">
                <i class="fas fa-play"></i> Browse
            </a>
            <a href="my-rentals.php" class="nav-link flex items-center gap-4 px-6 py-4 rounded-xl font-bold text-gray-500 hover:text-white transition">
                <i class="fas fa-ticket-alt"></i> My Rentals
            </a>
            <a href="subscriptions.php" class="nav-link flex items-center gap-4 px-6 py-4 rounded-xl font-bold text-gray-500 hover:text-white transition">
                <i class="fas fa-crown"></i> Membership
            </a>
            <a href="profile.php" class="nav-link flex items-center gap-4 px-6 py-4 rounded-xl font-bold text-gray-500 hover:text-white transition">
                <i class="fas fa-user"></i> Profile
            </a>
        </nav>

        <a href="logout.php" class="mt-auto flex items-center gap-4 px-6 py-4 rounded-xl font-bold text-red-500 hover:bg-red-500/10 transition">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </aside>

    <!-- Main Content -->
    <main class="flex-grow lg:ml-72 p-6 md:p-12">
        
        <!-- Top Bar -->
        <header class="flex items-center justify-between mb-12">
            <div>
                <h1 class="text-3xl font-black uppercase tracking-tighter">Hello, <span class="ts"><?php echo htmlspecialchars($user['full_name']); ?></span></h1>
                <p class="text-gray-500 text-sm font-bold uppercase tracking-widest mt-1">Welcome to your premium dashboard</p>
            </div>
            <div class="flex items-center gap-4">
                <div class="text-right hidden md:block">
                    <div class="text-sm font-black"><?php echo htmlspecialchars($user['username']); ?></div>
                    <div class="text-xs text-netflix font-bold uppercase"><?php echo strtoupper($user['role']); ?> ACCOUNT</div>
                </div>
                <div class="w-12 h-12 rounded-2xl bg-grad p-[2px]">
                    <div class="w-full h-full rounded-[14px] bg-dark flex items-center justify-center">
                        <i class="fas fa-user text-lg"></i>
                    </div>
                </div>
            </div>
        </header>

            
            <!-- Left Column: Slider, Stats & Movies -->
            <div class="lg:col-span-2 space-y-8">
                
                <!-- Hero Slider -->
                <?php if (!empty($featuredMovies)): ?>
                <div class="swiper heroSlider">
                    <div class="swiper-wrapper">
                        <?php foreach($featuredMovies as $fMovie): ?>
                        <div class="swiper-slide relative aspect-[16/7] md:aspect-[16/6] rounded-[30px] overflow-hidden group">
                            <img src="<?php echo $fMovie['thumbnail_url']; ?>" class="w-full h-full object-cover">
                            <div class="absolute inset-0 bg-gradient-to-t from-black via-black/20 to-transparent"></div>
                            <div class="absolute bottom-0 left-0 p-8 md:p-12 w-full">
                                <span class="px-3 py-1 bg-netflix rounded-full text-[10px] font-bold uppercase tracking-widest mb-4 inline-block">Featured</span>
                                <h2 class="text-2xl md:text-4xl font-black uppercase tracking-tighter mb-4"><?php echo htmlspecialchars($fMovie['title']); ?></h2>
                                <div class="flex items-center gap-4">
                                    <a href="movie-details.php?id=<?php echo $fMovie['id']; ?>" class="btn-premium px-8 py-3 rounded-xl font-black text-xs uppercase flex items-center gap-2">
                                        <i class="fas fa-play text-[10px]"></i> Watch Now
                                    </a>
                                    <span class="text-xs font-bold text-gray-400"><i class="fas fa-star text-yellow-500 mr-1"></i> <?php echo $fMovie['rating']; ?> Rating</span>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="swiper-pagination"></div>
                </div>
                <?php endif; ?>

                <!-- Quick Stats -->
                <div class="grid grid-cols-1 gap-6">
                    <div class="glass-card p-8 rounded-[30px] border-l-4 border-l-netflix">
                        <div class="flex items-center justify-between mb-4">
                            <i class="fas fa-crown text-2xl text-yellow-500"></i>
                            <span class="text-[10px] font-black uppercase tracking-widest px-3 py-1 bg-white/5 rounded-full">Membership Status</span>
                        </div>
                        <h3 class="text-2xl font-black mb-1"><?php echo $subscription ? htmlspecialchars($subscription['plan_name']) : 'FREE ACCESS'; ?></h3>
                        <p class="text-xs text-gray-500 font-bold uppercase tracking-wider">
                            <?php echo $subscription ? 'Expires on ' . date('d M Y', strtotime($subscription['end_date'])) : 'Upgrade for Premium Features'; ?>
                        </p>
                    </div>
                </div>
                <!-- My Rented Movies -->
                <div>
                    <div class="flex items-center justify-between mb-8">
                        <h2 class="text-2xl font-black uppercase tracking-tighter">My <span class="ts">Rentals</span></h2>
                        <a href="my-rentals.php" class="text-xs font-black text-gray-500 hover:text-white transition">SEE ALL</a>
                    </div>

                    <?php if (empty($rentals)): ?>
                        <div class="glass-card p-12 rounded-[30px] text-center">
                            <i class="fas fa-film text-4xl text-gray-800 mb-4 opacity-20"></i>
                            <p class="text-gray-500 font-bold">You haven't rented any movies yet.</p>
                            <a href="movies.php" class="btn-premium inline-block mt-6 px-8 py-3 rounded-xl font-black text-sm">BROWSE LIBRARY</a>
                        </div>
                    <?php else: ?>
                        <div class="grid grid-cols-2 md:grid-cols-4 gap-6">
                            <?php foreach($rentals as $movie): ?>
                                <a href="movie-details.php?id=<?php echo $movie['movie_id']; ?>" class="group block">
                                    <div class="aspect-[2/3] rounded-2xl overflow-hidden mb-3 relative">
                                        <img src="<?php echo !empty($movie['thumbnail_url']) ? $movie['thumbnail_url'] : 'https://via.placeholder.com/400x600?text=' . urlencode($movie['title']); ?>" 
                                             class="w-full h-full object-cover group-hover:scale-110 transition duration-500">
                                        <div class="absolute bottom-3 left-3 right-3 px-3 py-1 bg-black/60 backdrop-blur-md rounded-lg text-[8px] font-black uppercase text-center border border-white/10">
                                            Expires: <?php echo date('d M', strtotime($movie['expiry_date'])); ?>
                                        </div>
                                    </div>
                                    <h4 class="text-sm font-black truncate"><?php echo htmlspecialchars($movie['title']); ?></h4>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Featured Grid -->
                <div>
                    <div class="flex items-center justify-between mb-8">
                        <h2 class="text-2xl font-black uppercase tracking-tighter">Trending <span class="ts">Now</span></h2>
                        <a href="movies.php" class="text-xs font-black text-gray-500 hover:text-white transition">BROWSE LIBRARY</a>
                    </div>
                    
                    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6">
                        <?php foreach($latestMovies as $lMovie): ?>
                        <div class="movie-card group cursor-pointer" onclick="location.href='movie-details.php?id=<?php echo $lMovie['id']; ?>'">
                            <div class="relative aspect-[2/3] rounded-2xl overflow-hidden mb-3">
                                <img src="<?php echo $lMovie['thumbnail_url']; ?>" class="w-full h-full object-cover group-hover:scale-110 transition duration-500">
                                <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition flex items-center justify-center">
                                    <div class="play-btn w-12 h-12 rounded-full bg-white text-black flex items-center justify-center opacity-0 scale-50 transition duration-300">
                                        <i class="fas fa-play text-sm"></i>
                                    </div>
                                </div>
                                <div class="absolute top-3 left-3 px-2 py-1 bg-black/60 backdrop-blur-md rounded-lg text-[8px] font-black uppercase border border-white/10">
                                    <i class="fas fa-star text-yellow-500 mr-1"></i> <?php echo $lMovie['rating']; ?>
                                </div>
                            </div>
                            <h4 class="text-sm font-black truncate group-hover:text-netflix transition"><?php echo htmlspecialchars($lMovie['title']); ?></h4>
                            <p class="text-[10px] font-bold text-gray-500 mt-1"><?php echo $lMovie['genre']; ?> • <?php echo $lMovie['release_year']; ?></p>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

            </div>

            <!-- Right Column: Settings & Support -->
            <div class="space-y-8">
                
                <div class="glass-card p-8 rounded-[40px]">
                    <h3 class="text-xl font-black mb-8 uppercase tracking-tighter">Account <span class="ts">Security</span></h3>
                    <div class="space-y-6">
                        <div class="flex items-center justify-between p-4 bg-white/5 rounded-2xl">
                            <div class="flex items-center gap-4">
                                <div class="w-10 h-10 rounded-xl bg-green-500/20 flex items-center justify-center text-green-500">
                                    <i class="fas fa-shield-alt"></i>
                                </div>
                                <div class="text-xs font-black">2FA Status</div>
                            </div>
                            <span class="text-[10px] font-black text-green-500 uppercase">ACTIVE</span>
                        </div>
                        <div class="flex items-center justify-between p-4 bg-white/5 rounded-2xl">
                            <div class="flex items-center gap-4">
                                <div class="w-10 h-10 rounded-xl bg-blue-500/20 flex items-center justify-center text-blue-500">
                                    <i class="fas fa-mobile-alt"></i>
                                </div>
                                <div class="text-xs font-black">Linked Devices</div>
                            </div>
                            <span class="text-[10px] font-black text-white uppercase">2/5</span>
                        </div>
                    </div>
                    <a href="profile.php" class="block w-full mt-8 border border-white/10 py-4 rounded-2xl text-center text-xs font-black uppercase hover:bg-white/5 transition">
                        Manage Security
                    </a>
                </div>

                <div class="bg-grad p-1 rounded-[40px]">
                    <div class="bg-dark p-8 rounded-[38px]">
                        <h3 class="text-xl font-black mb-4 uppercase tracking-tighter">Need <span class="ts">Help?</span></h3>
                        <p class="text-xs text-gray-500 leading-relaxed mb-8">Having trouble with a movie or payment? Our 24/7 support team is here to assist you.</p>
                        <a href="contact.php" class="btn-premium block w-full py-4 rounded-2xl text-center text-xs font-black uppercase">
                            Open Support Ticket
                        </a>
                    </div>
                </div>

            </div>

        </div>
    </main>

</body>
</html>
