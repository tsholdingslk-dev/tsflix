<?php
session_start();
require_once 'config.php';
require_once 'database.php';

$db = new Database();
$movieId = $_GET['id'] ?? 0;

if (!$movieId) {
    header('Location: movies.php');
    exit();
}

// Get movie details
$movie = $db->selectOne('movies', '*', 'id = :id', ['id' => $movieId]);

if (!$movie) {
    header('Location: movies.php');
    exit();
}

// Check if user has already rented this movie
$isRented = false;
if (isset($_SESSION['user_id'])) {
    $rental = $db->selectOne('movie_rentals', '*', 'user_id = :uid AND movie_id = :mid AND status = "active"', [
        'uid' => $_SESSION['user_id'],
        'mid' => $movieId
    ]);
    if ($rental) {
        $isRented = true;
    }
}

// QR Code Session Check
if (!$isRented) {
    if (isset($_SESSION['active_pin'])) {
        if (isset($_SESSION['content_id']) && $_SESSION['content_id'] == $movieId) {
            $isRented = true;
        } else if (isset($_SESSION['plan_id']) && !$_SESSION['content_id']) {
            // It's a full package scan
            $isRented = true;
        } else if (isset($_SESSION['content_id']) && $_SESSION['content_id'] == 2) {
            $isRented = true;
        }
    }
}

// Get related movies
$relatedMovies = $db->select('movies', '*', 'status = "Active" AND id != :id AND (genre = :genre OR category = :cat)', [
    'id' => $movieId,
    'genre' => $movie['genre'],
    'cat' => $movie['category']
], 'rating DESC', '5');

$pageTitle = $movie['title'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - <?php echo APP_NAME; ?></title>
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
        .hero-bg { 
            background: linear-gradient(to right, #000 30%, rgba(0,0,0,0.4) 100%), url('<?php echo $movie['thumbnail_url']; ?>'); 
            background-size: cover; 
            background-position: center; 
        }
        .btn-brand { background-color: #E50914; transition: all 0.3s; }
        .btn-brand:hover { background-color: #f40612; transform: scale(1.05); }
        .glass-card { background: rgba(255, 255, 255, 0.03); backdrop-filter: blur(20px); border: 1px solid rgba(255,255,255,0.05); }
        .movie-card { transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275); }
        .movie-card:hover { transform: scale(1.08); z-index: 20; }
        .section-title::before { content: ''; display: inline-block; width: 4px; height: 24px; background: #E50914; margin-right: 12px; vertical-align: middle; border-radius: 2px; }
        .price-badge { background: rgba(0, 0, 0, 0.6); backdrop-filter: blur(5px); border: 1px solid rgba(255,255,255,0.1); }
    </style>
</head>
<body class="overflow-x-hidden">

    <!-- Navbar -->
    <nav class="fixed top-0 left-0 right-0 z-[100] px-6 py-8 flex items-center justify-between">
        <a href="index.php" class="flex items-center gap-2">
            <i class="fas fa-film text-brand text-3xl"></i>
            <span class="text-2xl font-black uppercase tracking-tighter">
                TS<span class="text-brand">FLIX</span>
            </span>
        </a>
        <a href="movies.php" class="w-12 h-12 rounded-full glass-card flex items-center justify-center hover:bg-brand hover:text-white transition duration-500 shadow-2xl">
            <i class="fas fa-times"></i>
        </a>
    </nav>

    <div class="min-h-screen relative flex items-center">
        <!-- Backdrop -->
        <div class="absolute inset-0 hero-bg"></div>
        <div class="absolute inset-0 bg-gradient-to-t from-black via-transparent to-transparent"></div>
        <div class="absolute inset-0 bg-gradient-to-r from-black via-black/20 to-transparent"></div>

        <div class="container mx-auto px-6 md:px-20 relative z-10 pt-32 pb-20">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-20 items-center">
                
                <div class="space-y-10">
                    <div class="flex flex-wrap items-center gap-4">
                        <span class="px-4 py-1.5 rounded-full bg-brand/20 border border-brand/30 text-brand text-[10px] font-black uppercase tracking-[0.2em]">
                            <?php echo htmlspecialchars($movie['genre'] ?: $movie['category']); ?>
                        </span>
                        <div class="flex items-center gap-2 text-xs font-bold text-gray-400">
                            <span class="text-yellow-500"><i class="fas fa-star mr-1.5"></i> <?php echo $movie['rating']; ?></span>
                            <span class="w-1 h-1 rounded-full bg-gray-600"></span>
                            <span><?php echo $movie['release_year']; ?></span>
                            <span class="w-1 h-1 rounded-full bg-gray-600"></span>
                            <span>TAMIL</span>
                        </div>
                    </div>

                    <?php if (isset($_GET['error'])): ?>
                        <?php 
                        $err = $_GET['error'];
                        $errMsg = "";
                        if ($err === 'limit_reached') {
                            $errMsg = "அனுமதிக்கப்பட்ட பார்வைகளின் எண்ணிக்கை முடிந்தது (Watch limit reached).";
                        } elseif ($err === 'device_locked') {
                            $errMsg = "இந்தக் குறியீடு வேறு சாதனத்தில் பயன்படுத்தப்பட்டுள்ளது (Device locked to another device).";
                        } elseif ($err === 'unapproved_device') {
                            $errMsg = "பாதுகாப்பு எச்சரிக்கை: இது அங்கீகரிக்கப்படாத சாதனம். (Security Warning: This device is not approved).";
                        } elseif ($err === 'not_rented') {
                            $errMsg = "இந்த திரைப்படத்தை பார்க்க நீங்கள் வாடகைக்கு எடுக்க வேண்டும் (You must rent this movie to watch).";
                        } else {
                            $errMsg = htmlspecialchars($err);
                        }
                        ?>
                        <div class="bg-red-500/10 border border-red-500/20 text-red-500 p-5 rounded-2xl text-sm font-black tracking-wide flex items-center gap-4">
                            <i class="fas fa-exclamation-triangle text-xl"></i>
                            <div><?php echo $errMsg; ?></div>
                        </div>
                    <?php endif; ?>

                    <h1 class="text-4xl md:text-6xl font-black leading-[1] uppercase italic tracking-tighter drop-shadow-2xl">
                        <?php echo htmlspecialchars($movie['title']); ?>
                    </h1>

                    <p class="text-lg md:text-xl text-gray-300 max-w-2xl leading-relaxed font-light">
                        <?php echo nl2br(htmlspecialchars($movie['description'])); ?>
                    </p>

                    <div class="flex flex-wrap gap-8 py-4 border-y border-white/5 w-fit pr-12">
                        <div class="flex flex-col gap-1">
                            <span class="text-[10px] font-black text-gray-600 uppercase tracking-widest">Pricing</span>
                            <span class="text-xl font-bold">LKR <?php echo number_format($movie['price'], 0); ?></span>
                        </div>
                        <div class="flex flex-col gap-1">
                            <span class="text-[10px] font-black text-gray-600 uppercase tracking-widest">Quality</span>
                            <span class="text-xl font-bold">4K ULTRA HD</span>
                        </div>
                        <div class="flex flex-col gap-1">
                            <span class="text-[10px] font-black text-gray-600 uppercase tracking-widest">Audio</span>
                            <span class="text-xl font-bold">DOLBY 5.1</span>
                        </div>
                        <div class="flex flex-col gap-1">
                            <span class="text-[10px] font-black text-gray-600 uppercase tracking-widest">Total Views</span>
                            <span class="text-xl font-bold text-blue-400"><i class="fas fa-eye text-sm"></i> <?php echo number_format($movie['views'] ?? 0); ?></span>
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-6 pt-6">
                        <?php if ($isRented || ($movie['is_free_preview'] == 1)): ?>
                            <a href="watch.php?id=<?php echo $movieId; ?>" class="btn-brand px-12 py-5 rounded-2xl font-black text-lg flex items-center gap-4 shadow-2xl shadow-brand/40">
                                WATCH NOW <i class="fas fa-play text-xs"></i>
                            </a>
                        <?php else: ?>
                            <a href="checkout.php?type=movie&id=<?php echo $movieId; ?>" class="btn-brand px-12 py-5 rounded-2xl font-black text-lg flex items-center gap-4 shadow-2xl shadow-brand/40">
                                RENT MOVIE <i class="fas fa-shopping-cart text-xs"></i>
                            </a>
                        <?php endif; ?>
                        
                        <?php if (!empty($movie['trailer_url'])): ?>
                        <button onclick="openTrailer()" class="px-12 py-5 rounded-2xl bg-white/5 border border-white/10 font-black text-lg hover:bg-white/10 transition flex items-center gap-4 backdrop-blur-xl">
                            TRAILER <i class="fab fa-youtube text-xs"></i>
                        </button>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="hidden lg:block">
                    <div class="relative group">
                        <div class="absolute -inset-10 bg-brand/20 blur-[100px] rounded-full group-hover:bg-brand/30 transition duration-1000"></div>
                        <div class="relative bg-card p-4 rounded-[3.5rem] border border-white/10 shadow-2xl overflow-hidden">
                            <img src="<?php echo $movie['thumbnail_url']; ?>" class="rounded-[2.5rem] w-full h-auto max-h-[75vh] object-contain mx-auto">
                            <div class="absolute inset-0 bg-black/20 group-hover:bg-transparent transition duration-500"></div>
                        </div>
                        
                        <!-- Floating Badges -->
                        <div class="absolute -top-6 -right-6 glass-card px-6 py-4 rounded-3xl animate-bounce">
                            <div class="text-[10px] font-black text-brand uppercase tracking-widest mb-1">Trending</div>
                            <div class="text-lg font-bold">#1 in Cinema</div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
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
        function openTrailer() {
            const modal = document.getElementById('trailerModal');
            const player = document.getElementById('trailerPlayer');
            const url = "<?php echo $movie['trailer_url']; ?>";
            
            modal.classList.remove('hidden');
            document.body.style.overflow = 'hidden';

            if (url.includes('youtube.com') || url.includes('youtu.be')) {
                let videoId = '';
                if (url.includes('v=')) videoId = url.split('v=')[1].split('&')[0];
                else videoId = url.split('/').pop();
                player.innerHTML = `<iframe class="w-full h-full" src="https://www.youtube.com/embed/${videoId}?autoplay=1" frameborder="0" allow="autoplay; encrypted-media" allowfullscreen></iframe>`;
            } else if (url.includes('iframe.mediadelivery.net')) {
                // Bunny.net iframe
                player.innerHTML = `<iframe class="w-full h-full" src="${url}?autoplay=true" loading="lazy" style="border: none;" allow="accelerometer; gyroscope; autoplay; encrypted-media; picture-in-picture;" allowfullscreen="true"></iframe>`;
            } else {
                // Direct video link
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

    <!-- Related Movies -->
    <?php if(!empty($relatedMovies)): ?>
    <section class="py-24 px-6 md:px-20 bg-dark relative z-20">
        <div class="flex items-center justify-between mb-12">
            <h2 class="section-title text-3xl font-black uppercase tracking-tighter italic">More Like <span class="text-brand">This</span></h2>
            <a href="movies.php" class="text-[10px] font-black text-gray-500 hover:text-white tracking-[0.2em] transition">EXPLORE ALL</a>
        </div>
        <div class="grid grid-cols-2 md:grid-cols-5 gap-8">
            <?php foreach($relatedMovies as $rm): ?>
                <a href="movie-details.php?id=<?php echo $rm['id']; ?>" class="movie-card relative aspect-[2/3] rounded-[2rem] overflow-hidden bg-card border border-white/5 group">
                    <img src="<?php echo $rm['thumbnail_url']; ?>" class="w-full h-full object-cover transition duration-700 group-hover:scale-110">
                    <div class="absolute inset-0 bg-gradient-to-t from-black via-black/20 to-transparent p-6 flex flex-col justify-end opacity-0 group-hover:opacity-100 transition duration-500">
                        <h4 class="font-bold text-sm truncate"><?php echo htmlspecialchars($rm['title']); ?></h4>
                        <div class="text-[10px] text-gray-400 mt-2 font-bold"><?php echo $rm['release_year']; ?> • <span class="text-yellow-500">★ <?php echo $rm['rating']; ?></span></div>
                    </div>
                    <!-- Badge -->
                    <div class="absolute top-4 left-4 z-30">
                        <span class="price-badge px-2 py-1 rounded-lg text-[8px] font-black uppercase tracking-widest">
                            <?php 
                            if ($rm['is_free_preview']) echo '<span class="text-green-500">FREE</span>';
                            else echo 'LKR ' . number_format($rm['price'], 0);
                            ?>
                        </span>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

    <footer class="bg-black py-16 px-6 md:px-20 border-t border-white/5 text-center">
        <div class="flex items-center justify-center gap-2 mb-6">
            <i class="fas fa-film text-brand text-2xl"></i>
            <span class="text-xl font-black uppercase tracking-tighter">TS<span class="text-brand">FLIX</span></span>
        </div>
        <p class="text-gray-600 text-[10px] font-black tracking-[0.3em] uppercase italic">Premium Tamil Cinema Experience</p>
    </footer>

    <?php include 'includes/mobile_nav.php'; ?>

</body>
</html>
