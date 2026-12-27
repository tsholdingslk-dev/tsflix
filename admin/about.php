<?php
session_start();
require_once 'config.php';
require_once 'database.php';
$db = new Database();

$pageTitle = "About Us";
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
        *, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }
        :root {
            --red: #e50914;
            --dark: #09090c;
            --card: #141414;
            --text: #e5e5e5;
            --muted: #aaa;
            --white-5: rgba(255,255,255,0.05);
            --grad: linear-gradient(135deg, #e50914, #b5179e, #7209b7);
        }
        body {
            font-family: 'Outfit', sans-serif;
            background: var(--dark);
            color: var(--text);
            line-height: 1.6;
            overflow-x: hidden;
        }

        /* Navbar */
        nav {
            position: fixed; top: 0; left: 0; right: 0; z-index: 100;
            background: rgba(9, 9, 12, 0.9);
            padding: 20px 5%;
            display: flex; align-items: center; justify-content: space-between;
            backdrop-filter: blur(20px);
            border-bottom: 1px solid rgba(255,255,255,0.05);
        }
        .logo { display: flex; align-items: center; gap: 10px; text-decoration: none; }
        .logo i { color: var(--red); font-size: 1.8rem; }
        .logo span { font-size: 2rem; font-weight: 900; background: var(--grad); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        .nav-actions { display: flex; gap: 15px; }
        .btn-login { color: white; text-decoration: none; font-weight: 600; padding: 10px 25px; border-radius: 5px; transition: .3s; }
        .btn-login:hover { color: var(--red); }

        .container { max-width: 1000px; margin: 120px auto 100px; padding: 0 20px; }
        .hero-mini { text-align: center; margin-bottom: 60px; }
        .hero-mini h1 { font-size: 3.5rem; font-weight: 900; margin-bottom: 20px; }
        .hero-mini h1 span { background: var(--grad); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        .hero-mini p { font-size: 1.2rem; color: var(--muted); max-width: 700px; margin: 0 auto; }

        .content-box { background: var(--card); padding: 50px; border-radius: 40px; border: 1px solid rgba(255,255,255,0.03); text-align: left; box-shadow: 0 30px 60px rgba(0,0,0,0.5); min-height: 200px; }
        
        /* CMS Inner Styling */
        .cms-inner .lang-section { margin-bottom: 80px; }
        .cms-inner .lang-badge { display: inline-block; padding: 4px 15px; border-radius: 100px; font-weight: 900; font-size: 0.7rem; letter-spacing: 2px; text-transform: uppercase; margin-bottom: 15px; }
        .cms-inner .lang-tamil .lang-badge { background: rgba(229, 9, 20, 0.1); color: var(--red); border: 1px solid rgba(229, 9, 20, 0.2); }
        .cms-inner .lang-english .lang-badge { background: rgba(59, 130, 246, 0.1); color: #3b82f6; border: 1px solid rgba(59, 130, 246, 0.2); }
        .cms-inner .lang-sinhala .lang-badge { background: rgba(245, 158, 11, 0.1); color: #f59e0b; border: 1px solid rgba(245, 158, 11, 0.2); }

        .cms-inner .section-title { font-size: 3rem; font-weight: 900; margin-bottom: 20px; letter-spacing: -1px; color: white; }
        .cms-inner .section-p { font-size: 1.1rem; color: #ccc; margin-bottom: 30px; line-height: 1.8; }
        .cms-inner .highlight-text { color: white; font-weight: 700; border-bottom: 2px solid var(--red); }

        .cms-inner .card-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin: 40px 0; }
        .cms-inner .feature-card { background: rgba(255,255,255,0.02); padding: 30px; border-radius: 25px; border: 1px solid rgba(255,255,255,0.05); }
        .cms-inner .feature-card i { font-size: 1.8rem; margin-bottom: 15px; display: block; }

        .cms-inner .contact-banner { background: var(--grad); padding: 40px; border-radius: 30px; color: white; margin-top: 60px; position: relative; overflow: hidden; }
        .cms-inner .contact-banner h2 { font-size: 2rem; font-weight: 900; margin-bottom: 15px; }
        .cms-inner .contact-info { display: flex; gap: 20px; flex-wrap: wrap; }
        .cms-inner .contact-item { background: rgba(255,255,255,0.1); padding: 10px 20px; border-radius: 15px; color: white; display: flex; align-items: center; gap: 10px; font-weight: 600; }

        footer { padding: 50px 5% 30px; background: #050508; text-align: center; border-top: 1px solid #111; margin-top: 100px; }
        .footer-logo { margin-bottom: 20px; display: block; }
        .footer-links { display: flex; justify-content: center; gap: 30px; margin-bottom: 30px; flex-wrap: wrap; }
        .footer-links a { color: var(--muted); text-decoration: none; transition: .3s; font-size: 0.9rem; }
        .footer-links a:hover { color: white; }

        @media (max-width: 768px) {
            .cms-inner .section-title { font-size: 2.2rem; }
            .hero-mini h1 { font-size: 2.5rem; }
            .container { margin-top: 100px; }
            .content-box { padding: 30px; }
            .cms-inner .card-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

<nav>
    <div style="display: flex; align-items: center; gap: 20px;">
        <a href="javascript:history.back()" class="btn-login" style="padding: 10px; border-radius: 50%; width: 40px; height: 40px; display: flex; align-items: center; justify-content: center; background: rgba(255,255,255,0.05);">
            <i class="fas fa-arrow-left"></i>
        </a>
        <a href="index.php" class="logo">
            <i class="fas fa-film"></i>
            <span>TSFlix</span>
        </a>
    </div>
    <div class="nav-actions">
        <a href="index.php" class="btn-login" style="padding: 10px; border-radius: 50%; width: 40px; height: 40px; display: flex; align-items: center; justify-content: center; background: rgba(255,255,255,0.05); color: var(--red);">
            <i class="fas fa-times"></i>
        </a>
    </div>
</nav>

<?php
try {
    $pageData = $db->selectOne('pages', '*', 'slug = :slug', ['slug' => 'about']);
} catch (Exception $e) { $pageData = null; }

$displayTitle = !empty($pageData['title']) ? $pageData['title'] : "About Us";
$displayContent = !empty($pageData['content']) ? $pageData['content'] : "Content Loading...";
?>

<div class="container">
    <div class="hero-mini">
        <h1><?php echo str_replace(['TSFlix', 'Us'], ['<span>TSFlix</span>', '<span>Us</span>'], htmlspecialchars($displayTitle)); ?></h1>
        <p>A legacy of art and cultural empowerment spanning 23 years.</p>
    </div>

    <div class="content-box shadow-2xl">
        <?php echo $displayContent; ?>
    </div>
</div>

<footer>
    <a href="index.php" class="logo footer-logo">
        <i class="fas fa-film"></i>
        <span>TSFlix</span>
    </a>
    <div class="footer-links">
        <a href="about.php">About Us</a>
        <a href="contact.php">Contact Us</a>
        <a href="terms.php">Terms of Service</a>
        <a href="refund.php">Refund Policy</a>
        <a href="submit-movie.php">Submit Movie</a>
    </div>
    <p>© <?php echo date('Y'); ?> TSFlix OTT. All rights reserved.</p>
</footer>

</body>
</html>
