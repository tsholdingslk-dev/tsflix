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
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700;900&family=Arima+Madurai:wght@100;200;300;400;500;700;800;900&family=Noto+Sans+Tamil:wght@100;200;300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { 
                        sans: ['Outfit', 'sans-serif'],
                        tamil: ['Noto Sans Tamil', 'Arima Madurai', 'sans-serif']
                    },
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
            font-family: 'Outfit', 'Noto Sans Tamil', 'Arima Madurai', sans-serif;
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

        .content-box { background: var(--card); padding: 50px; border-radius: 40px; border: 1px solid rgba(255,255,255,0.03); text-align: left; box-shadow: 0 30px 60px rgba(0,0,0,0.5); }
        
        /* Language Block Styling (Internal) */
        .cms-inner .lang-section { margin-bottom: 100px; }
        .cms-inner .lang-badge { display: inline-block; padding: 4px 15px; border-radius: 100px; font-weight: 900; font-size: 0.7rem; letter-spacing: 2px; text-transform: uppercase; margin-bottom: 15px; }
        .cms-inner .lang-tamil .lang-badge { background: rgba(229, 9, 20, 0.1); color: var(--red); border: 1px solid rgba(229, 9, 20, 0.2); }
        .cms-inner .lang-english .lang-badge { background: rgba(59, 130, 246, 0.1); color: #3b82f6; border: 1px solid rgba(59, 130, 246, 0.2); }

        .cms-inner .section-title { font-size: 3.5rem; font-weight: 900; margin-bottom: 30px; letter-spacing: -2px; line-height: 1.1; color: white; }
        .cms-inner .section-p { font-size: 1.25rem; color: #ccc; margin-bottom: 40px; line-height: 1.7; }
        .cms-inner .highlight-text { color: white; font-weight: 700; border-bottom: 2px solid var(--red); }

        .cms-inner .card-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin: 50px 0; }
        .cms-inner .feature-card { background: rgba(255,255,255,0.02); padding: 40px; border-radius: 30px; border: 1px solid rgba(255,255,255,0.05); transition: 0.4s ease; }
        .cms-inner .feature-card:hover { background: rgba(255,255,255,0.04); border-color: rgba(255,255,255,0.1); transform: translateY(-10px); }
        .cms-inner .feature-card i { font-size: 2rem; margin-bottom: 20px; display: block; }

        .cms-inner .contact-banner { background: var(--grad); padding: 50px; border-radius: 35px; color: white; margin-top: 80px; position: relative; overflow: hidden; }
        .cms-inner .contact-banner h2 { font-size: 2.5rem; font-weight: 900; margin-bottom: 10px; }
        .cms-inner .contact-info { display: flex; gap: 20px; flex-wrap: wrap; margin-top: 30px; }
        .cms-inner .contact-item { background: rgba(255,255,255,0.1); padding: 15px 25px; border-radius: 20px; color: white; text-decoration: none; font-weight: 600; display: flex; align-items: center; gap: 10px; }

        footer { padding: 50px 5% 30px; background: #050508; text-align: center; border-top: 1px solid #111; margin-top: 100px; }
        .footer-logo { margin-bottom: 20px; display: block; }
        .footer-links { display: flex; justify-content: center; gap: 30px; margin-bottom: 30px; flex-wrap: wrap; }
        .footer-links a { color: var(--muted); text-decoration: none; transition: .3s; font-size: 0.9rem; }
        .footer-links a:hover { color: white; }

        @media (max-width: 768px) {
            .cms-inner .section-title { font-size: 1.8rem !important; word-break: break-word !important; overflow-wrap: break-word !important; letter-spacing: -1px; }
            .hero-mini h1 { font-size: 2rem !important; line-height: 1.2 !important; word-break: break-word !important; }
            .hero-mini p { font-size: 0.95rem !important; }
            .container { margin-top: 90px; padding: 0 12px; }
            .content-box { padding: 24px 16px !important; border-radius: 24px !important; }
            .cms-inner .card-grid { grid-template-columns: 1fr; gap: 20px; }
            .cms-inner .feature-card { padding: 24px; border-radius: 20px; }
            .cms-inner .contact-banner { padding: 24px; border-radius: 24px; }
            .cms-inner .contact-banner h2 { font-size: 1.8rem; }
            .cms-inner .contact-item { padding: 12px 20px; width: 100%; justify-content: center; }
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
$displayContent = !empty($pageData['content']) ? $pageData['content'] : '
<div class="cms-inner">
    <div class="lang-section lang-tamil">
        <div class="lang-badge">Legacy & Vision</div>
        <h2 class="section-title">&#2965;&#2979;&#3021;&#2979;&#2965;&#3007; <span style="background: linear-gradient(135deg, #e50914, #f59e0b); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">&#2965;&#2994;&#3006;&#2994;&#2991;&#2990;&#3021;</span></h2>
        <div class="section-p">
            &#2965;&#2979;&#3021;&#2979;&#2965;&#3007; &#2965;&#2994;&#3006;&#2994;&#2991;&#2990;&#3021;, &#2965;&#2975;&#2984;&#3021;&#2980; <span class="highlight-text">23 &#2949;&#2979;&#3021;&#2975;&#3009;&#2965;&#2995;&#3006;&#2965;</span> &#2951;&#2994;&#2969;&#3021;&#2965;&#3016;&#2991;&#3007;&#2985;&#3021; &#2965;&#2994;&#3016;&#2980;&#3021;&#2980;&#3009;&#2993;&#3016;&#2991;&#3007;&#2994;&#3021; &#2951;&#2992;&#3009; &#2980;&#3010;&#2979;&#3006;&#2965; &#2997;&#3007;&#2994;&#2969;&#3021;&#2965;&#3007; &#2997;&#2992;&#3009;&#2965;&#3007;&#2985;&#3021;&#2993;&#3019;&#2990;&#3021;. &#2997;&#3008;&#2980;&#3007;&#2984;&#3006;&#2975;&#2965;&#2990;&#3021;, &#2990;&#3015;&#2975;&#3016; &#2984;&#3006;&#2975;&#2965;&#2990;&#3021;, &#2980;&#3007;&#2992;&#3016;&#2986;&#3021;&#2986;&#2975;&#2969;&#3021;&#2965;&#2995;&#3021; &#2990;&#2993;&#3021;&#2993;&#3009;&#2990;&#3021; &#2965;&#3009;&#2993;&#3009;&#2984;&#3021;&#2980;&#3007;&#2992;&#3016;&#2986;&#3021;&#2986;&#2975;&#2969;&#3021;&#2965;&#2995;&#3021; &#2951;&#2985; &#2949;&#2985;&#3016;&#2980;&#3021;&#2980;&#3009; &#2980;&#2995;&#2969;&#3021;&#2965;&#2995;&#3007;&#2994;&#3009;&#2990;&#3021; &#2951;&#2991;&#2969;&#3021;&#2965;&#3009;&#2990;&#3021; &#2965;&#2994;&#3016;&#2974;&#2984;&#3021;&#2965;&#2995;&#3016; &#2951;&#2985;&#2969;&#3021;&#2965;&#2984;&#3021;&#2975;&#3009;, &#2949;&#2997;&#2992;&#3009;&#2965;&#3021;&#2965;&#3009; &#2990;&#3009;&#2993;&#3016;&#2991;&#3006;&#2985; &#2986;&#2991;&#3007;&#2993;&#3021;&#2970;&#3007;&#2965;&#2995;&#3016; &#2997;&#2996;&#2969;&#3021;&#2965;&#3007; &#2997;&#2992;&#3009;&#2965;&#3007;&#2985;&#3021;&#2993;&#3019;&#2990;&#3021;.
        </div>
        <div class="card-grid">
            <div class="feature-card" style="grid-column: span 2;">
                <i class="fas fa-lightbulb" style="color: #f59e0b;"></i>
                <h3 style="color: white; margin-bottom: 15px;">Why TSFlix?</h3>
                <p style="color: #aaa; line-height: 1.8;">
                    &#2951;&#2994;&#2969;&#3021;&#2965;&#3016;&#2991;&#3007;&#2994;&#3021; &#2953;&#2995;&#3021;&#2994; &#2986;&#2994; &#2980;&#2990;&#3007;&#2996;&#3021; &#2965;&#2994;&#3016;&#2974;&#2984;&#3021;&#2965;&#2995;&#3021; &#2949;&#2986;&#3006;&#2992;&#2990;&#3006;&#2985; &#2980;&#3007;&#2993;&#2990;&#3016;&#2965;&#2995;&#3016; &#2965;&#3018;&#2979;&#3021;&#2975;&#3009;&#2990;&#3009;&#2995;&#3021;&#2995;&#2990;&#3009;&#2990;&#3021;, &#2970;&#2992;&#3007;&#2991;&#3006;&#2985; &#2997;&#3006;&#2991;&#3021;&#2986;&#3021;&#2986;&#3009;&#2965;&#2995;&#3021; &#2951;&#2994;&#3021;&#2994;&#3006;&#2990;&#2994;&#3009;&#2990;&#3021; &#2980;&#2997;&#3007;&#2965;&#3021;&#2965;&#3009;&#2990;&#3021; &#2970;&#3010;&#2996;&#2994;&#3016; &#2990;&#3006;&#2993;&#3021;&#2993;&#2997;&#3015; &#2951;&#2984;&#3021;&#2980; TSFlix &#2951;&#2984;&#3016;&#2991;&#2980;&#2995;&#2980;&#3021;&#2980;&#3016; &#2984;&#3006;&#2990;&#3021; &#2949;&#2992;&#2990;&#3021;&#2866;&#3007;&#2980;&#3021;&#2980;&#3009;&#2995;&#3021;&#2994;&#3019;&#2990;&#3021;.
                </p>
            </div>
        </div>
        <div style="margin-top: 60px; background: rgba(229, 9, 20, 0.05); border: 1px solid rgba(229, 9, 20, 0.2); padding: 40px; border-radius: 30px; border-left: 5px solid #e50914;">
            <h3 style="color: white; font-size: 1.8rem; margin-bottom: 20px;">&#2965;&#2994;&#3016;&#2974;&#2984;&#3021;&#2965;&#2995;&#3009;&#2965;&#3021;&#2965;&#3009; &#2997;&#3015;&#2985;&#3021;&#2975;&#3009;&#2965;&#3019;&#2995;&#3021;:</h3>
            <p style="color: #ccc; line-height: 1.8;">
                &#2866;&#2975;&#3016;&#2986;&#3021;&#2866;&#3006;&#2993;&#3021;&#2993;&#2994;&#3021; &#2990;&#3007;&#2965;&#3021;&#2965; &#2965;&#2994;&#3016;&#2974;&#2984;&#3021;&#2965;&#2995;&#3015;! &#2953;&#2969;&#3021;&#2965;&#2995;&#3021; &#2965;&#3016;&#2965;&#2995;&#3007;&#2994;&#3021; &#2953;&#2995;&#3021;&#2994; &#2970;&#3007;&#2992;&#2866;&#3021;&#2866; &#2965;&#2980;&#3016;&#2965;&#2995;&#3021;, &#2965;&#3009;&#2993;&#3009;&#2984;&#3021;&#2980;&#3007;&#2992;&#3016;&#2986;&#3021;&#2986;&#2975;&#2969;&#3021;&#2965;&#2995;&#3021;, &#2949;&#2997;&#2979;&#2986;&#3021;&#2986;&#2975;&#2969;&#3021;&#2965;&#2995;&#3021; &#2990;&#2993;&#3021;&#2993;&#3009;&#2990;&#3021; &#2965;&#2994;&#3016;&#2866;&#3021;&#2866;&#2975;&#3016;&#2866;&#3021;&#2866;&#3009;&#2965;&#2995;&#3016; &#2953;&#2992;&#3007;&#2991; &#2866;&#2992;&#2980;&#3021;&#2866;&#3009;&#2975;&#2985;&#3021; &#2951;&#2990;&#3021;&#2990;&#3007;&#2975;&#2990;&#3021; &#2953;&#2866;&#2986;&#3021;&#2866;&#3016;&#2991;&#3009;&#2969;&#3021;&#2965;&#2995;&#3021;. &#2953;&#2969;&#3021;&#2965;&#2995;&#3021; &#2949;&#2965;&#3021;&#2965;&#2969;&#3021;&#2965;&#2995;&#3016; &#2951;&#2990;&#2980;&#3009; TSFlix &#2866;&#2995;&#2980;&#3021;&#2866;&#3007;&#2994;&#3021; &#2866;&#2980;&#3007;&#2997;&#3015;&#2973;&#3021;&#2993;&#2990;&#3021; &#2970;&#3015;&#2991;&#3021;&#2866;&#3009;, &#2499;&#2980;&#2985;&#3021; &#2990;&#3010;&#2994;&#2990;&#3021; &#2866;&#2900;&#3021;&#2965;&#2995;&#3021; &#2866;&#3007;&#2991;&#3006;&#2991;&#2990;&#3006;&#2985; &#2997;&#2992;&#3009;&#2990;&#3006;&#2985;&#2866;&#3021;&#2866;&#3016;&#2866;&#3021; &#2866;&#3014;&#2993;&#3021;&#2993;&#3009;&#2965;&#3021;&#2964;&#3014;&#2995;&#3021;&#2995; &#2866;&#3006;&#2969;&#3021;&#2965;&#2994;&#3021; &#2990;&#3009;&#2993;&#3009;&#2990;&#3016;&#2991;&#3006;&#2985; &#2953;&#2866;&#3021;&#2866;&#3019;&#2996;&#3021;&#2866;&#3009;&#2986;&#3021;&#2866;&#3016;&#2991;&#3009;&#2990;&#3021; &#2997;&#2996;&#2969;&#3021;&#2965;&#3009;&#2997;&#3019;&#2990;&#3021;.
        </div>
    </div>
    <div class="lang-section lang-english" style="margin-top: 100px; padding-top: 80px; border-top: 1px solid rgba(255,255,255,0.05);">
        <div class="lang-badge">International Excellence</div>
        <h2 class="section-title">Kannagi <span style="background: linear-gradient(135deg, #3b82f6, #8b5cf6); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">Kalalayam</span></h2>
        <div class="section-p">
            For more than 23 years, we have been the heartbeat of Sri Lankan Tamil arts. In proud collaboration with TSFlix, we are building the first dedicated global stage for local cinematic excellence.
        </div>
    </div>
    <div class="contact-banner">
        <div style="position: relative; z-index: 2;">
            <h2>Let\'s Build the Future of Art.</h2>
            <p style="opacity: 0.9; margin-bottom: 20px;">Kannagi Kalalayam, Colombo 14 & Colombo 09, Sri Lanka.</p>
            <div class="contact-info">
                <div class="contact-item"><i class="fas fa-phone-alt"></i> 071 5180852</div>
                <div class="contact-item"><i class="fas fa-globe"></i> kannagikalalayam.art</div>
            </div>
        </div>
    </div>
</div>
';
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

    <?php include 'includes/mobile_nav.php'; ?>
</body>
</html>
