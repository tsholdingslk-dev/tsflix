<?php
require_once 'db.php';

$id = filter_input(INPUT_GET, 'id', FILTER_SANITIZE_SPECIAL_CHARS);

if (!$id) {
    die("<div style='font-family:sans-serif; text-align:center; padding:50px;'><h2>Invalid Link</h2><p>This link is missing an identifier.</p></div>");
}

$stmt = $pdo->prepare("SELECT * FROM cards WHERE short_id = ?");
$stmt->execute([$id]);
$card = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$card) {
    die("<div style='font-family:sans-serif; text-align:center; padding:50px;'><h2>Card Not Found</h2><p>The link might have expired or doesn't exist.</p></div>");
}

$redirect_url = htmlspecialchars($card['redirect_url']);
$image_path = htmlspecialchars($card['image_path']);
$title = htmlspecialchars($card['title']);

// Calculate base url properly for assets
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
$host = $_SERVER['HTTP_HOST'];
$uri_parts = explode('/', $_SERVER['REQUEST_URI']);
// Remove the last parts carefully whether it's accessed via /v/id or /view.php?id=...
$base_dir = rtrim(dirname($_SERVER['PHP_SELF']), '/');
$base_url = $protocol . "://" . $host . $base_dir;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title><?= $title ?> - TSFlix</title>
    <!-- We use absolute base URL for css and images so rewrite rules don't break them -->
    <link rel="stylesheet" href="<?= $base_url ?>/style-view.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Meta tag for a fallback automatic redirect after 3.5 seconds -->
    <noscript>
        <meta http-equiv="refresh" content="3;url=<?= $redirect_url ?>">
    </noscript>
</head>
<body>
    <div class="view-container">
        <!-- The uploaded movie card is displayed here as a premium poster -->
        <div class="card-display">
            <img src="<?= $base_url . '/' . $image_path ?>" alt="<?= $title ?> Poster" class="main-poster">
            
            <div class="overlay">
                <div class="redirect-info">
                    <div class="spinner"></div>
                    <p>Preparing your movie...</p>
                </div>
                
                <a href="<?= $redirect_url ?>" class="btn-watch" id="watchBtn">
                    Watch on TSFlix 
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
                </a>
            </div>
        </div>
    </div>

    <script>
        // Smooth JS redirect after 3.5 seconds
        setTimeout(function() {
            window.location.href = "<?= $redirect_url ?>";
        }, 3500);

        // Or if they click manually
        document.getElementById('watchBtn').addEventListener('click', function(e) {
            e.preventDefault();
            window.location.href = this.href;
        });
    </script>
</body>
</html>
