<!-- Global Mobile App Meta -->
<meta name="theme-color" content="#000000">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">

<div class="mobile-nav lg:hidden fixed bottom-0 left-0 right-0 h-20 bg-black/80 backdrop-blur-2xl border-t border-white/5 z-[1000] flex items-center justify-around px-4 pb-2">
    <a href="<?php echo APP_URL; ?>/index.php" class="flex flex-col items-center gap-1 <?php echo basename($_SERVER['PHP_SELF']) == 'index.php' && !isset($_GET['scan']) ? 'text-brand' : 'text-gray-400'; ?>">
        <i class="fas fa-home text-lg"></i>
        <span class="text-[10px] font-bold uppercase tracking-widest">Home</span>
    </a>
    <a href="<?php echo APP_URL; ?>/movies.php" class="flex flex-col items-center gap-1 <?php echo basename($_SERVER['PHP_SELF']) == 'movies.php' ? 'text-brand' : 'text-gray-400'; ?>">
        <i class="fas fa-search text-lg"></i>
        <span class="text-[10px] font-bold uppercase tracking-widest">Search</span>
    </a>
    <?php
    $currentPage = basename($_SERVER['PHP_SELF']);
    $scanAction = ($currentPage == 'index.php') ? "javascript:openInAppScanner();" : APP_URL . "/index.php?scan=true";
    ?>
    <a href="<?php echo $scanAction; ?>" class="flex flex-col items-center gap-1 <?php echo isset($_GET['scan']) ? 'text-brand' : 'text-gray-400'; ?>">
        <div class="w-12 h-12 bg-gradient-to-r from-purple-600 to-indigo-600 rounded-full flex items-center justify-center -mt-8 shadow-lg shadow-purple-500/40 border-4 border-black">
            <i class="fas fa-qrcode text-white text-lg"></i>
        </div>
        <span class="text-[10px] font-bold uppercase tracking-widest mt-1">Scan</span>
    </a>
    <a href="<?php echo APP_URL; ?>/dashboard.php" class="flex flex-col items-center gap-1 <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'text-brand' : 'text-gray-400'; ?>">
        <i class="fas fa-user-circle text-lg"></i>
        <span class="text-[10px] font-bold uppercase tracking-widest">Profile</span>
    </a>
    <a href="<?php echo APP_URL; ?>/about.php" class="flex flex-col items-center gap-1 <?php echo basename($_SERVER['PHP_SELF']) == 'about.php' ? 'text-brand' : 'text-gray-400'; ?>">
        <i class="fas fa-info-circle text-lg"></i>
        <span class="text-[10px] font-bold uppercase tracking-widest">About</span>
    </a>
</div>

<style>
    /* Global App-like Behavior */
    @media (max-width: 1024px) {
        html, body {
            overflow-x: hidden !important;
            width: 100% !important;
            position: relative;
        }
        body { 
            padding-bottom: 96px !important; 
            -webkit-tap-highlight-color: transparent;
            user-select: none;
        }
        /* App-like cards */
        .movie-card {
            border-radius: 1.5rem !important;
        }
        /* Hide scrollbars but keep functionality */
        ::-webkit-scrollbar {
            display: none;
        }
        /* Mobile-friendly buttons */
        .btn-brand, .btn-premium {
            padding: 1rem !important;
            border-radius: 1rem !important;
        }
    }
    
    /* Fallback Brand Colors for Consistency */
    .text-brand {
        color: #E50914 !important;
    }
    .bg-brand {
        background-color: #E50914 !important;
    }
    
    /* Animation for active nav */
    .mobile-nav a {
        transition: transform 0.2s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    }
    .mobile-nav a:active {
        transform: scale(0.9);
    }
</style>
