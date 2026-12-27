<?php
session_start();
require_once 'config.php';
require_once 'database.php';

$db = new Database();

// Get genre filter
$selectedGenre = $_GET['genre'] ?? '';
$searchQuery = $_GET['search'] ?? '';

// Build query
$where = "status = 'Active'";
$params = [];

if (!empty($selectedGenre)) {
    $where .= " AND (genre = :genre OR category = :genre)";
    $params['genre'] = $selectedGenre;
}

if (!empty($searchQuery)) {
    $where .= " AND (title LIKE :search OR description LIKE :search)";
    $params['search'] = "%$searchQuery%";
}

// Get movies
$movies = $db->select('movies', '*', $where, $params, 'id DESC');

// Get all genres for filter (static list based on index for consistency)
$genres = [
    ['name' => 'Originals', 'slug' => 'TSFlix Originals'],
    ['name' => 'Independent', 'slug' => 'Independent Cinema'],
    ['name' => 'Short Films', 'slug' => 'Short Films'],
    ['name' => 'Action', 'slug' => 'Action & Thriller'],
    ['name' => 'Comedy', 'slug' => 'Comedy'],
    ['name' => 'Drama', 'slug' => 'Social Drama']
];

$pageTitle = "Movie Library";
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
        .glass-nav { background: rgba(0, 0, 0, 0.7); backdrop-filter: blur(20px); border-bottom: 1px solid rgba(255,255,255,0.05); }
        .btn-brand { background-color: #E50914; transition: all 0.3s; }
        .btn-brand:hover { background-color: #f40612; transform: scale(1.05); }
        .movie-card { transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275); }
        .movie-card:hover { transform: scale(1.08); z-index: 20; box-shadow: 0 20px 40px rgba(0,0,0,0.5); }
        .filter-pill { background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); transition: 0.3s; }
        .filter-pill.active { background: #E50914; border-color: transparent; color: white; }
        .price-badge { background: rgba(0, 0, 0, 0.6); backdrop-filter: blur(5px); border: 1px solid rgba(255,255,255,0.1); }
        .section-title::before { content: ''; display: inline-block; width: 4px; height: 24px; background: #E50914; margin-right: 12px; vertical-align: middle; border-radius: 2px; }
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
                <a href="index.php" class="hover:text-brand transition">Home</a>
                <a href="movies.php" class="text-white hover:text-brand transition">Watch</a>
                <a href="about.php" class="hover:text-brand transition">About</a>
                <a href="contact.php" class="hover:text-brand transition">Contact</a>
            </div>
        </div>
        
        <div class="flex items-center gap-4 md:gap-6">
            <?php if(isset($_SESSION['user_id'])): ?>
                <a href="dashboard.php" class="hidden md:block font-bold text-xs hover:text-brand transition uppercase tracking-widest">Account</a>
                <a href="logout.php" class="hidden md:block btn-brand px-6 py-2 rounded-full font-black text-xs uppercase tracking-widest shadow-lg shadow-brand/20">Logout</a>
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

    <main class="pt-28 md:pt-32 pb-20 px-4 md:px-20 min-h-screen">
        
        <div class="max-w-7xl mx-auto">
            <header class="mb-10 md:mb-16">
                <h1 class="section-title text-3xl md:text-6xl font-black uppercase tracking-tighter italic mb-4">Movie <span class="text-brand">Library</span></h1>
                <p class="text-gray-500 text-[10px] md:text-xs font-bold uppercase tracking-wider md:tracking-[0.3em]">Explore the collection of premium Tamil content</p>
            </header>

            <!-- Search & Filters -->
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-6 mb-10 md:mb-16">
                <div class="flex flex-wrap items-center gap-2 md:gap-3">
                    <a href="movies.php" class="filter-pill px-4 py-2 md:px-6 md:py-2.5 rounded-full text-[9px] md:text-[10px] font-black uppercase tracking-widest <?php echo empty($selectedGenre) ? 'active' : ''; ?>">All Movies</a>
                    <?php foreach($genres as $g): ?>
                        <a href="movies.php?genre=<?php echo urlencode($g['slug']); ?>" 
                           class="filter-pill px-4 py-2 md:px-6 md:py-2.5 rounded-full text-[9px] md:text-[10px] font-black uppercase tracking-widest <?php echo $selectedGenre === $g['slug'] ? 'active' : ''; ?>">
                           <?php echo htmlspecialchars($g['name']); ?>
                        </a>
                    <?php endforeach; ?>
                </div>

                <form action="movies.php" method="GET" class="relative group">
                    <i class="fas fa-search absolute left-5 top-1/2 -translate-y-1/2 text-gray-500 group-focus-within:text-brand transition"></i>
                    <input type="text" name="search" placeholder="Search by title or cast..." value="<?php echo htmlspecialchars($searchQuery); ?>" 
                           class="bg-card border border-white/10 rounded-full py-3 pl-12 pr-6 text-xs font-bold focus:outline-none focus:border-brand w-full lg:w-80 transition-all focus:lg:w-96 shadow-xl">
                </form>
            </div>

            <?php if(empty($movies)): ?>
                <div class="py-20 md:py-32 text-center bg-surface rounded-[2rem] md:rounded-[3rem] border border-white/5 px-4">
                    <div class="w-16 h-16 md:w-24 md:h-24 rounded-full bg-white/5 flex items-center justify-center mx-auto mb-6 md:mb-8">
                        <i class="fas fa-search text-xl md:text-3xl text-gray-700"></i>
                    </div>
                    <h2 class="text-xl md:text-2xl font-black mb-4 uppercase tracking-tighter italic">No films found</h2>
                    <p class="text-gray-500 text-xs md:text-sm max-w-md mx-auto mb-8 md:mb-10">We couldn't find any movies matching your current filters or search terms.</p>
                    <a href="movies.php" class="btn-brand px-8 py-3.5 md:px-10 md:py-4 rounded-full font-black text-xs uppercase tracking-widest inline-block">Reset Library</a>
                </div>
            <?php else: ?>
                <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-4 md:gap-8">
                    <?php foreach($movies as $m): ?>
                        <div class="movie-card relative aspect-[2/3] rounded-[2rem] overflow-hidden bg-card group shadow-2xl">
                            <img src="<?php echo !empty($m['thumbnail_url']) ? $m['thumbnail_url'] : 'https://via.placeholder.com/400x600?text=' . urlencode($m['title']); ?>" 
                                 class="w-full h-full object-cover transition-transform duration-700 group-hover:scale-110">
                            
                            <!-- Badge -->
                            <div class="absolute top-4 left-4 z-30">
                                <span class="price-badge px-3 py-1.5 rounded-xl text-[10px] font-black uppercase tracking-widest">
                                    <?php 
                                    if ($m['is_free_preview']) echo '<span class="text-green-500">FREE</span>';
                                    else echo 'LKR ' . number_format($m['price'], 0);
                                    ?>
                                </span>
                            </div>

                            <div class="absolute inset-0 bg-gradient-to-t from-black via-black/20 to-transparent p-6 flex flex-col justify-end opacity-0 group-hover:opacity-100 transition-all duration-500 transform translate-y-10 group-hover:translate-y-0">
                                <div class="flex items-center gap-2 mb-2 text-[10px] font-bold text-gray-400">
                                    <span><?php echo $m['release_year']; ?></span>
                                    <span class="w-1 h-1 rounded-full bg-brand"></span>
                                    <span class="text-yellow-500"><i class="fas fa-star text-[8px]"></i> <?php echo $m['rating']; ?></span>
                                </div>
                                <h3 class="text-lg font-black mb-4 line-clamp-2 italic tracking-tighter"><?php echo htmlspecialchars($m['title']); ?></h3>
                                <a href="movie-details.php?id=<?php echo $m['id']; ?>" class="w-full btn-brand py-3.5 rounded-2xl text-center font-black text-[10px] uppercase tracking-widest">
                                    View Details
                                </a>
                            </div>

                            <?php if($m['is_prebooking']): ?>
                                <div class="absolute top-4 right-4 px-3 py-1 bg-yellow-500 text-black text-[9px] font-black rounded-lg uppercase shadow-lg">Pre-Book</div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

    </main>

    <footer class="bg-black py-12 px-6 md:px-20 border-t border-white/5 text-center">
        <p class="text-gray-600 text-[10px] font-black tracking-[0.3em] uppercase italic">© <?php echo date('Y'); ?> TSFLIX OTT. Designed for cinematic excellence.</p>
    </footer>

    <?php include 'includes/mobile_nav.php'; ?>
</body>
</html>
