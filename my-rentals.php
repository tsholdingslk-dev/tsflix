<?php
session_start();
require_once 'config.php';
require_once 'database.php';

$db = new Database();

// Auth check
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$userId = $_SESSION['user_id'];

// Get active and expired rentals
$rentals = $db->select(
    'movie_rentals r JOIN movies m ON r.movie_id = m.id', 
    'm.*, r.expiry_date, r.status as rental_status, r.id as rental_id', 
    'r.user_id = :uid', 
    ['uid' => $userId], 
    'r.expiry_date DESC'
);

$pageTitle = "My Movie Rentals";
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
        .movie-card:hover { transform: translateY(-10px); }
        .badge-active { background: rgba(34, 197, 94, 0.1); color: #22c55e; border: 1px solid rgba(34, 197, 94, 0.2); }
        .badge-expired { background: rgba(239, 68, 68, 0.1); color: #ef4444; border: 1px solid rgba(239, 68, 68, 0.2); }
    </style>
</head>
<body class="overflow-x-hidden">

    <!-- Navbar -->
    <nav class="fixed top-0 left-0 right-0 z-50 px-6 py-8 flex items-center justify-between glass-card border-none bg-black/50 backdrop-blur-xl">
        <a href="index.php" class="flex items-center gap-2">
            <i class="fas fa-film text-netflix text-3xl"></i>
            <span class="text-2xl font-black uppercase tracking-tighter">
                <span class="ts">TS</span>FLIX
            </span>
        </a>
        <div class="flex items-center gap-6">
            <a href="dashboard.php" class="text-xs font-black uppercase tracking-widest hover:text-netflix transition">Dashboard</a>
            <a href="movies.php" class="text-xs font-black uppercase tracking-widest hover:text-netflix transition">Browse</a>
        </div>
    </nav>

    <main class="pt-32 pb-32 px-6 md:px-16">
        
        <header class="max-w-7xl mx-auto mb-16 flex flex-col md:flex-row md:items-end justify-between gap-6">
            <div>
                <h1 class="text-5xl font-black uppercase tracking-tighter">My <span class="ts">Rentals</span></h1>
                <p class="text-gray-500 font-bold uppercase tracking-widest text-xs mt-2">Manage and watch your rented cinematic masterpieces.</p>
            </div>
            <div class="flex gap-4">
                <div class="glass-card px-6 py-3 rounded-2xl flex items-center gap-3">
                    <span class="text-xs font-black uppercase tracking-widest text-gray-500">Total:</span>
                    <span class="text-xl font-black"><?php echo count($rentals); ?></span>
                </div>
            </div>
        </header>

        <div class="max-w-7xl mx-auto">
            <?php if (empty($rentals)): ?>
                <div class="glass-card p-20 rounded-[50px] text-center">
                    <div class="w-20 h-20 bg-white/5 rounded-3xl flex items-center justify-center mx-auto mb-8 text-gray-700">
                        <i class="fas fa-film text-4xl"></i>
                    </div>
                    <h3 class="text-2xl font-black uppercase tracking-tighter mb-4">No Rentals Yet</h3>
                    <p class="text-gray-500 max-w-md mx-auto mb-10 font-bold uppercase tracking-widest text-xs leading-relaxed">You haven't rented any movies yet. Explore our library and find something amazing to watch tonight!</p>
                    <a href="index.php#movies" class="inline-block bg-grad px-10 py-4 rounded-2xl font-black text-sm uppercase tracking-widest shadow-xl shadow-netflix/20 transition hover:scale-105">Browse Movies</a>
                </div>
            <?php else: ?>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-8">
                    <?php foreach($rentals as $movie): 
                        $isExpired = strtotime($movie['expiry_date']) < time();
                    ?>
                        <div class="movie-card group glass-card rounded-[40px] overflow-hidden transition duration-500">
                            <div class="relative aspect-[2/3]">
                                <img src="<?php echo $movie['thumbnail_url']; ?>" class="w-full h-full object-cover group-hover:scale-110 transition duration-700" alt="<?php echo htmlspecialchars($movie['title']); ?>">
                                <div class="absolute inset-0 bg-gradient-to-t from-black via-transparent to-transparent opacity-60"></div>
                                
                                <!-- Status Badge -->
                                <div class="absolute top-6 left-6">
                                    <span class="px-3 py-1.5 rounded-xl text-[10px] font-black uppercase tracking-widest <?php echo $isExpired ? 'badge-expired' : 'badge-active'; ?>">
                                        <?php echo $isExpired ? 'Expired' : 'Active'; ?>
                                    </span>
                                </div>
                            </div>
                            
                            <div class="p-8">
                                <div class="flex items-center gap-2 mb-3 text-[10px] font-black text-gray-500 uppercase tracking-widest">
                                    <span><?php echo $movie['release_year']; ?></span>
                                    <span>•</span>
                                    <span><i class="fas fa-star text-yellow-500 mr-1"></i> <?php echo $movie['rating']; ?></span>
                                </div>
                                <h3 class="text-xl font-black mb-6 truncate italic tracking-tighter"><?php echo htmlspecialchars($movie['title']); ?></h3>
                                
                                <div class="space-y-4">
                                    <div class="flex items-center justify-between text-[10px] font-black uppercase tracking-widest">
                                        <span class="text-gray-500">Valid Until:</span>
                                        <span class="<?php echo $isExpired ? 'text-red-500' : 'text-white'; ?>">
                                            <?php echo date('d M Y, H:i', strtotime($movie['expiry_date'])); ?>
                                        </span>
                                    </div>
                                    
                                    <?php if (!$isExpired): ?>
                                        <a href="watch.php?id=<?php echo $movie['id']; ?>" class="block w-full bg-grad py-4 rounded-2xl text-center font-black text-xs uppercase tracking-widest shadow-lg shadow-netflix/20">
                                            Watch Now
                                        </a>
                                    <?php else: ?>
                                        <a href="movie-details.php?id=<?php echo $movie['id']; ?>" class="block w-full bg-white/5 py-4 rounded-2xl text-center font-black text-xs uppercase tracking-widest hover:bg-white/10 transition">
                                            Rent Again
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

    </main>

    <footer class="py-20 text-center border-t border-white/5 mt-20">
        <p class="text-gray-600 text-[10px] font-black uppercase tracking-[0.3em]">© <?php echo date('Y'); ?> TSFLIX OTT • Your Cinema</p>
    </footer>

</body>
</html>
