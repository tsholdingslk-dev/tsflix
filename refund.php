<?php
session_start();
require_once 'config.php';
require_once 'database.php';
$db = new Database();

$pageTitle = "Refund Policy";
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
        .hero-mini h1 span { background: var(--grad); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        .hero-mini p { font-size: 1.2rem; color: var(--muted); max-width: 700px; margin: 0 auto; }
        .content-box { background: var(--card); padding: 40px; border-radius: 20px; border: 1px solid rgba(255,255,255,0.05); }
        .content-box h2 { font-size: 1.8rem; margin: 30px 0 15px; color: var(--red); border-bottom: 1px solid rgba(255,255,255,0.05); padding-bottom: 10px; }
        .content-box p, .content-box li { margin-bottom: 15px; font-size: 1rem; color: var(--muted); }
        .content-box li { margin-left: 20px; }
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
        try {
            $pageData = $db->selectOne('pages', '*', 'slug = :slug', ['slug' => 'refund']); 
        } catch (Exception $e) { $pageData = null; }
        
        $displayTitle = !empty($pageData['title']) ? $pageData['title'] : "Refund Policy";
        $displayContent = !empty($pageData['content']) ? $pageData['content'] : '
            <h2>1. Rental Purchases</h2>
            <p>Rental purchases for individual movies on TSFlix are non-refundable once playback has started or if the 24-hour rental window has expired. If you experience technical difficulties that prevent playback, please contact support within 2 hours of purchase.</p>
            
            <h2>2. Subscriptions</h2>
            <p>Subscription memberships are billed recurringly or as a flat rate based on your selected plan. Subscriptions are non-refundable once the billing cycle begins. You can cancel your subscription at any time to prevent future billing, and you will continue to have access until the end of your billing cycle.</p>
            
            <h2>3. Wallet Deposits</h2>
            <p>Funds deposited into the TSFlix Wallet are non-refundable and cannot be withdrawn as cash once deposited, except in cases where technical billing duplicate deposits occurred. Please review your deposit amounts before confirming transaction.</p>
            
            <h2>4. Technical Issues</h2>
            <p>If a stream fails due to an outage on our servers or permanent billing delivery issue, a credit will be issued to your TSFlix Wallet or a refund will be processed to your original payment method upon review by our support team.</p>
            
            <h2>5. Contact Support</h2>
            <p>For all refund queries, please submit a request to <span style="color:var(--red);">support@tsflix.net</span> with your transaction receipt, registered email, and a description of the issue.</p>
        ';
        ?>
        <div class="hero-mini">
            <h1><span>Refund</span> Policy</h1>
            <p>Our clear commitments on payments, rentals, and subscription plans.</p>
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
        </div>
        <p>© <?php echo date('Y'); ?> TSFlix OTT. All rights reserved.</p>
    </footer>
    <?php include 'includes/mobile_nav.php'; ?>
</body>
</html>
