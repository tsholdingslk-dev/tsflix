<?php
session_start();
require_once 'config.php';
require_once 'database.php';

// Auth check
$isGuest = !isset($_SESSION['user_id']);
$db = new Database();
$movieId = $_GET['id'] ?? 0;

if (!$movieId) {
    header('Location: movies.php');
    exit();
}

$movie = $db->selectOne('movies', '*', 'id = :id', ['id' => $movieId]);

if (!$movie) {
    header('Location: movies.php');
    exit();
}

$isFree = (isset($movie['is_free_preview']) && $movie['is_free_preview'] == 1);

// QR Code Session Check
$hasQRAuth = false;
if (isset($_SESSION['active_pin'])) {
    if (isset($_SESSION['content_id']) && $_SESSION['content_id'] == $movieId) {
        $hasQRAuth = true;
    } else if (isset($_SESSION['plan_id']) && !$_SESSION['content_id']) {
        $hasQRAuth = true;
    } else if (isset($_SESSION['content_id']) && $_SESSION['content_id'] == 2) {
        $hasQRAuth = true;
    }
}

if ($isGuest && !$isFree && !$hasQRAuth) {
    header('Location: login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
    exit();
}

$userId = $_SESSION['user_id'] ?? null;

// Check access for paid content
if (!$isFree) {
    // Check if user has active rental
    $rental = $db->selectOne('movie_rentals', '*', 'user_id = :uid AND movie_id = :mid AND status = "active"', [
        'uid' => $userId,
        'mid' => $movieId
    ]);
    
    // Check if user has an active membership plan
    $subscription = $db->selectOne('ott_subscriptions', '*', 'user_id = :uid AND status = "active" AND end_date >= CURDATE()', [
        'uid' => $userId
    ]);

    // QR Code Session Check (Moved above)
    
    if (!$rental && !$subscription && !$hasQRAuth) {
        header('Location: movie-details.php?id=' . $movieId . '&error=not_rented');
        exit();
    }

    // Enforce watch limits and device fingerprint validation
    $currentFingerprint = md5($_SERVER['HTTP_USER_AGENT']);
    
    if ($hasQRAuth) {
        // Enforce QR device fingerprint locking and watch limit
        $card = $db->selectOne('virtual_cards', '*', 'pin = :pin', ['pin' => $_SESSION['active_pin']]);
        if (!$card) {
            header('Location: movie-details.php?id=' . $movieId . '&error=invalid_card');
            exit();
        }
        
        $maxViews = intval($card['max_views'] ?: 3);
        if ($card['view_count'] >= $maxViews) {
            header('Location: movie-details.php?id=' . $movieId . '&error=limit_reached');
            exit();
        }
        
        if ($card['device_fingerprint'] && $card['device_fingerprint'] !== $currentFingerprint) {
            require_once 'includes/whatsapp_helper.php';
            $mobile = $card['mobile_number'] ?: 'Unknown QR User';
            $devDetails = WhatsAppHelper::getDeviceDetails($_SERVER['HTTP_USER_AGENT']);
            $details = "PIN: {$card['pin']} tried to watch on secondary device: {$devDetails['device']} ({$devDetails['os']}) with IP: {$_SERVER['REMOTE_ADDR']}. Locked Fingerprint: {$card['device_fingerprint']}. Tried Fingerprint: {$currentFingerprint}";
            WhatsAppHelper::notifySuspiciousActivity($mobile, 'QR Unauthorized Watch Attempt', $details);
            
            header('Location: movie-details.php?id=' . $movieId . '&error=device_locked');
            exit();
        }
        
        // Increment card view count
        $db->execute("UPDATE virtual_cards SET view_count = view_count + 1 WHERE id = :id", ['id' => $card['id']]);
    } else {
        // Enforce standard registered user device validation and rental watch limits
        // 1. Verify user device fingerprint is approved
        if ($userId) {
            $approvedDevice = $db->selectOne('user_devices', '*', 'user_id = :uid AND device_fingerprint = :df AND is_approved = 1', [
                'uid' => $userId,
                'df' => $currentFingerprint
            ]);
            
            if (!$approvedDevice) {
                require_once 'includes/whatsapp_helper.php';
                $userObj = $db->selectOne('users', '*', 'id = :uid', ['uid' => $userId]);
                $username = $userObj ? $userObj['username'] : 'Unknown User';
                $mobile = $userObj ? $userObj['phone'] : '';
                
                $devDetails = WhatsAppHelper::getDeviceDetails($_SERVER['HTTP_USER_AGENT']);
                $details = "User tried to watch movie ID: {$movieId} on unapproved device: {$devDetails['device']} ({$devDetails['os']}) with IP: {$_SERVER['REMOTE_ADDR']}";
                WhatsAppHelper::notifySuspiciousActivity($username, 'Watch Blocked: Unapproved Device', $details);
                
                // Also warn the user via WhatsApp
                if (!empty($mobile)) {
                    $warnMsg = "வணக்கம்! 😍\n\n" .
                               "🚨 *பாதுகாப்பு எச்சரிக்கை!* 🚨\n\n" .
                               "உங்கள் கணக்கு புதிய/அங்கீகரிக்கப்படாத சாதனத்திலிருந்து அணுக முயற்சிக்கப்பட்டது.\n\n" .
                               "சாதனம்: " . $devDetails['device'] . " (" . $devDetails['os'] . ")\n" .
                               "இந்த வீடியோ பிளேபேக் தடுக்கப்பட்டுள்ளது. இது நீங்களாக இல்லாவிட்டால், உடனடியாக எங்களை தொடர்பு கொள்ளவும்.";
                    WhatsAppHelper::sendMessage($mobile, $warnMsg);
                }
                
                header('Location: movie-details.php?id=' . $movieId . '&error=unapproved_device');
                exit();
            }
        }
        
        // 2. If standard rental is active (and no active subscription overriding limits), check views count
        if ($rental && !$subscription) {
            $viewsLimit = intval($rental['views_limit'] ?: 3);
            if ($rental['views_count'] >= $viewsLimit) {
                header('Location: movie-details.php?id=' . $movieId . '&error=limit_reached');
                exit();
            }
            
            // Increment rental views count
            $db->execute("UPDATE movie_rentals SET views_count = views_count + 1 WHERE id = :id", ['id' => $rental['id']]);
        }
    }
}

// Increment movie total views
$db->execute("UPDATE movies SET views = views + 1 WHERE id = :id", ['id' => $movieId]);
$movie['views'] = ($movie['views'] ?? 0) + 1;

$pageTitle = "Watching: " . $movie['title'];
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
        body { background: #000; color: #e5e5e5; }
        .ts { background: var(--grad); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        .player-container { background: #000; box-shadow: 0 0 100px rgba(229, 9, 20, 0.1); }
        .glass-nav { background: rgba(0, 0, 0, 0.8); backdrop-filter: blur(20px); border-bottom: 1px solid rgba(255,255,255,0.05); }
    </style>
</head>
<body class="overflow-x-hidden">

    <!-- Player Navbar -->
    <nav class="glass-nav fixed top-0 left-0 right-0 z-50 px-6 py-4 flex items-center justify-between transition-opacity hover:opacity-100 opacity-0 duration-500">
        <div class="flex items-center gap-6">
            <a href="movie-details.php?id=<?php echo $movieId; ?>" class="w-10 h-10 rounded-full flex items-center justify-center hover:bg-white/10 transition">
                <i class="fas fa-arrow-left text-xl"></i>
            </a>
            <h1 class="text-xl font-black uppercase tracking-tighter"><?php echo htmlspecialchars($movie['title']); ?></h1>
        </div>
        <a href="index.php" class="flex items-center gap-2">
            <i class="fas fa-film text-netflix text-2xl"></i>
            <span class="text-xl font-black uppercase tracking-tighter">
                <span class="ts">TS</span>FLIX
            </span>
        </a>
    </nav>

    <main class="h-screen flex items-center justify-center">
        <div class="w-full max-w-7xl px-6">
            <div class="player-container aspect-video rounded-[30px] overflow-hidden border border-white/5 relative group">
                
                <?php if (!empty($movie['bunny_video_id'])): 
                    $bunnyInput = trim($movie['bunny_video_id']);
                    $libId = '662763';
                    $vidId = $bunnyInput;
                    if (preg_match('/(?:embed|play)\/(\d+)\/([a-zA-Z0-9\-]+)/i', $bunnyInput, $matches)) {
                        $libId = $matches[1];
                        $vidId = $matches[2];
                    } elseif (preg_match('/^(\d+)\/([a-zA-Z0-9\-]+)$/', $bunnyInput, $matches)) {
                        $libId = $matches[1];
                        $vidId = $matches[2];
                    }
                    $embedUrl = "https://iframe.mediadelivery.net/embed/{$libId}/{$vidId}?autoplay=true&preload=true";
                ?>
                    <iframe class="w-full h-full border-none" src="<?php echo htmlspecialchars($embedUrl); ?>" loading="lazy" allow="accelerometer; gyroscope; autoplay; encrypted-media; picture-in-picture;" allowfullscreen="true"></iframe>
                <?php elseif (!empty($movie['video_url'])): ?>
                    <!-- If we had a real player like Video.js or Plyr, we'd use it here. 
                         For now, a standard HTML5 player or iframe placeholder. -->
                    <video class="w-full h-full" controls autoplay controlsList="nodownload">
                        <source src="<?php echo $movie['video_url']; ?>" type="video/mp4">
                        Your browser does not support the video tag.
                    </video>
                <?php else: ?>
                    <div class="w-full h-full flex flex-col items-center justify-center bg-zinc-900">
                        <i class="fas fa-calendar-alt text-6xl text-brand mb-6" style="color: #e50914;"></i>
                        <h2 class="text-3xl font-black uppercase tracking-tighter mb-2 text-white">
                            <?php if (!empty($movie['release_date'])): ?>
                                RELEASING <?php echo strtoupper(date('F j, Y', strtotime($movie['release_date']))); ?>
                            <?php else: ?>
                                COMING SOON
                            <?php endif; ?>
                        </h2>
                        <p class="text-gray-400 font-bold uppercase tracking-widest text-sm">This content will be available soon.</p>
                    </div>
                <?php endif; ?>

                <!-- Watermark -->
                <div class="absolute top-8 right-8 opacity-20 pointer-events-none">
                    <span class="text-xl font-black tracking-tighter uppercase"><span class="ts">TS</span>FLIX</span>
                </div>
            </div>

            <div class="mt-12 flex flex-col md:flex-row justify-between items-start gap-8">
                <div>
                    <h3 class="text-2xl font-black mb-4 uppercase tracking-tighter"><?php echo htmlspecialchars($movie['title']); ?></h3>
                    <div class="flex items-center gap-6 text-xs font-bold uppercase tracking-widest text-gray-500">
                        <span><?php echo htmlspecialchars($movie['genre']); ?></span>
                        <span>•</span>
                        <span>2h 45m</span>
                        <span>•</span>
                        <span class="text-green-500">4K Ultra HD</span>
                        <span>•</span>
                        <span class="text-blue-400"><i class="fas fa-eye"></i> <?php echo number_format($movie['views'] ?? 0); ?> Views</span>
                    </div>
                </div>
                <div class="flex gap-4">
                    <button class="w-12 h-12 rounded-xl bg-white/5 flex items-center justify-center hover:bg-netflix transition"><i class="fas fa-thumbs-up"></i></button>
                    <button class="w-12 h-12 rounded-xl bg-white/5 flex items-center justify-center hover:bg-netflix transition"><i class="fas fa-share-alt"></i></button>
                    <button class="w-12 h-12 rounded-xl bg-white/5 flex items-center justify-center hover:bg-netflix transition"><i class="fas fa-info-circle"></i></button>
                </div>
            </div>
        </div>
    </main>

    <script>
        // Auto-hide navbar after 3 seconds of inactivity
        let timer;
        const nav = document.querySelector('nav');
        
        document.addEventListener('mousemove', () => {
            nav.style.opacity = '1';
            clearTimeout(timer);
            timer = setTimeout(() => {
                nav.style.opacity = '0';
            }, 3000);
        });

        // --- SECURITY MEASURES ---
        // 1. Disable Right Click
        document.addEventListener('contextmenu', (e) => e.preventDefault());

        // 2. Disable Common Shortcuts (Inspect, PrintScreen, etc.)
        document.addEventListener('keydown', (e) => {
            // F12, Ctrl+Shift+I, Ctrl+Shift+J, Ctrl+U
            if (e.keyCode == 123 || (e.ctrlKey && e.shiftKey && (e.keyCode == 73 || e.keyCode == 74)) || (e.ctrlKey && e.keyCode == 85)) {
                e.preventDefault();
            }
            // PrintScreen (limited success but helps)
            if (e.keyCode == 44) {
                navigator.clipboard.writeText("");
                alert('Screen capture is disabled on TSFlix.');
            }
        });

        // 3. Simple Anti-Screen Record (Blur on Focus Loss)
        window.onblur = function() {
            document.body.style.filter = "blur(20px)";
        };
        window.onfocus = function() {
            document.body.style.filter = "none";
        };
    </script>

</body>
</html>
