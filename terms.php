<?php
session_start();
require_once 'config.php';
require_once 'database.php';
$db = new Database();

$pageTitle = "Terms & Conditions";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - TSFlix</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700;900&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }
        :root {
            --red: #e50914;
            --dark: #0a0a0f;
            --card: #141414;
            --text: #e5e5e5;
            --muted: #aaa;
            --grad: linear-gradient(135deg, #e50914, #b5179e, #7209b7);
        }
        body {
            font-family: 'Outfit', sans-serif;
            background: var(--dark);
            color: var(--text);
            line-height: 1.6;
            overflow-x: hidden;
        }

        /* Navbar (Same as index) */
        nav {
            position: fixed; top: 0; left: 0; right: 0; z-index: 100;
            background: rgba(10, 10, 15, 0.9);
            padding: 20px 5%;
            display: flex; align-items: center; justify-content: space-between;
            backdrop-filter: blur(10px);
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
        .hero-mini p { font-size: 1.2rem; color: var(--muted); max-width: 700px; margin: 0 auto; }

        .content-box { background: var(--card); padding: 40px; border-radius: 20px; border: 1px solid rgba(255,255,255,0.05); }
        .content-box h2 { font-size: 1.8rem; margin: 30px 0 15px; color: var(--red); border-bottom: 1px solid rgba(255,255,255,0.05); padding-bottom: 10px; }
        .content-box p { margin-bottom: 15px; font-size: 1rem; color: var(--muted); }
        .content-box li { margin-left: 20px; margin-bottom: 10px; color: var(--muted); }

        footer { padding: 50px 5% 30px; background: #050508; text-align: center; border-top: 1px solid #111; margin-top: 100px; }
        .footer-logo { margin-bottom: 20px; display: block; }
        .footer-links { display: flex; justify-content: center; gap: 30px; margin-bottom: 30px; flex-wrap: wrap; }
        .footer-links a { color: var(--muted); text-decoration: none; transition: .3s; font-size: 0.9rem; }
        .footer-links a:hover { color: white; }

        @media (max-width: 768px) {
            nav { padding: 12px 16px !important; }
            .logo i { font-size: 1.4rem !important; }
            .logo span { font-size: 1.5rem !important; }
            .hero-mini h1 { font-size: 2rem !important; line-height: 1.2 !important; word-break: break-word !important; }
            .hero-mini p { font-size: 0.95rem !important; }
            .container { margin-top: 90px; padding: 0 12px; }
            .content-box { padding: 24px 16px !important; border-radius: 20px !important; }
            .content-box h2 { font-size: 1.4rem !important; }
            .content-box p, .content-box li { font-size: 0.95rem !important; }
            body { padding-bottom: 96px !important; }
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

<div class="container">
    <?php 
    $pageData = $db->selectOne('pages', '*', 'slug = :slug', ['slug' => 'terms']); 
    $displayTitle = !empty($pageData['title']) ? $pageData['title'] : "Terms & Conditions";
    $displayContent = !empty($pageData['content']) ? $pageData['content'] : '
        <h2>1. Agreement to Terms</h2>
        <p>By accessing or using TSFlix, you agree to be bound by these Terms and Conditions. If you do not agree, you may not use our services.</p>
        
        <h2>2. Use of the Site</h2>
        <p>You must be at least 18 years old or under parental supervision to use this site. You are responsible for maintaining the confidentiality of your account credentials.</p>

        <h2>3. Content & Intellectual Property</h2>
        <p>All content provided on TSFlix, including movies, trailers, and images, is the property of TSFlix or its content providers and is protected by copyright laws.</p>

        <h2>4. Subscriptions & Payments</h2>
        <p>Subscription fees are billed in advance. Prices are listed in USD and may be updated with a 30‑day notice.</p>

        <h2>5. Limitation of Liability</h2>
        <p>TSFlix shall not be liable for any indirect, incidental, or consequential damages arising out of your use or inability to use the platform.</p>

        <h2>6. Changes to Terms</h2>
        <p>We may update these terms from time to time. Your continued use of the platform constitutes an acceptance of the new terms.</p>
    ';
    ?>
    <div class="hero-mini">
        <h1><?php echo str_replace('Conditions', '<span>Conditions</span>', htmlspecialchars($displayTitle)); ?></h1>
        <p>Please read these terms carefully before using the TSFlix platform.</p>
    </div>

    <div class="content-box">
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
        <a href="privacy.php">Privacy Policy</a>
        <a href="submit-movie.php">Submit Movie</a>
    </div>
    <p>© <?php echo date('Y'); ?> TSFlix OTT. All rights reserved.</p>
</footer>

    <?php include 'includes/mobile_nav.php'; ?>
</body>
</html>
