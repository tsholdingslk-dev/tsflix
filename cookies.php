<?php
session_start();
require_once 'config.php';
require_once 'database.php';
$db = new Database();

$pageTitle = "Cookies Policy";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - TSFlix</title>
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
        .glass-card { background: rgba(20, 20, 20, 0.6); backdrop-filter: blur(40px); border: 1px solid rgba(255,255,255,0.05); }
        .ts { background: var(--grad); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
    </style>
</head>
<body class="overflow-x-hidden pb-28 md:pb-8">

    <!-- Navbar -->
    <nav class="fixed top-0 left-0 right-0 z-50 px-4 py-4 md:px-6 md:py-6 flex items-center justify-between bg-dark/80 backdrop-blur-xl border-b border-white/5">
        <a href="index.php" class="flex items-center gap-2">
            <i class="fas fa-film text-netflix text-2xl md:text-3xl"></i>
            <span class="text-xl md:text-2xl font-black uppercase tracking-tighter">
                <span class="ts">TS</span>FLIX
            </span>
        </a>
        <a href="index.php" class="font-bold text-sm text-gray-500 hover:text-white transition uppercase tracking-widest">
            <i class="fas fa-times text-xl"></i>
        </a>
    </nav>

    <div class="container max-w-4xl mx-auto px-4 py-24 md:py-32">
        <div class="text-center mb-10 md:mb-16">
            <h1 class="text-3xl md:text-7xl font-black mb-4 md:mb-6 italic">Cookies <span class="ts">Policy</span></h1>
            <p class="text-gray-500 text-[10px] md:text-sm font-bold uppercase tracking-wider md:tracking-[0.3em]">How we use cookies to improve your experience</p>
        </div>

        <div class="glass-card p-6 md:p-16 rounded-[24px] md:rounded-[50px] space-y-8 md:space-y-10 leading-relaxed text-gray-400">
            <section>
                <h3 class="text-lg md:text-2xl font-black text-white mb-4">1. What are cookies?</h3>
                <p>Cookies are small text files stored on your device that help us remember your preferences and improve your browsing experience.</p>
            </section>

            <section>
                <h3 class="text-lg md:text-2xl font-black text-white mb-4">2. How we use them</h3>
                <p>We use cookies to keep you logged in, remember your playback position in movies, and understand how users interact with our platform.</p>
            </section>

            <section>
                <h3 class="text-lg md:text-2xl font-black text-white mb-4">3. Your choices</h3>
                <p>You can manage or disable cookies in your browser settings, though some features of TSFlix may not function correctly without them.</p>
            </section>
        </div>
    </div>

    <footer class="py-12 text-center text-gray-600 text-[10px] font-black uppercase tracking-[0.3em]">
        © <?php echo date('Y'); ?> TSFLIX OTT. ALL RIGHTS RESERVED.
    </footer>

    <?php include 'includes/mobile_nav.php'; ?>
</body>
</html>
