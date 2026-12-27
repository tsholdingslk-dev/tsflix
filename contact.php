<?php
session_start();
require_once 'config.php';
require_once 'database.php';

$db = new Database();
$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if (empty($name) || empty($email) || empty($message)) {
        $error = "Please fill in all required fields.";
    } else {
        // In a real app, we'd send an email or save to DB. 
        // For this demo, we'll just show success.
        $success = "Thank you! Your message has been sent. We'll get back to you soon.";
    }
}

$pageTitle = "Contact Us";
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
        .glass-card { background: rgba(20, 20, 20, 0.6); backdrop-filter: blur(40px); border: 1px solid rgba(255,255,255,0.05); }
        .ts { background: var(--grad); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        .input-field { background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); transition: 0.3s; }
        .input-field:focus { border-color: var(--red); background: rgba(255,255,255,0.1); outline: none; }
        .btn-premium { background: var(--grad); transition: 0.3s; }
        .btn-premium:hover { transform: translateY(-2px); box-shadow: 0 10px 20px rgba(229, 9, 20, 0.3); }
        .contact-icon { background: rgba(229, 9, 20, 0.1); color: var(--red); }
    </style>
</head>
<body class="overflow-x-hidden pb-28 md:pb-8">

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
 
    <div class="container max-w-6xl mx-auto px-4 py-24 md:py-32">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-20">
            
            <!-- Left: Info -->
            <div class="space-y-12">
                <div>
                    <h1 class="text-3xl md:text-7xl font-black leading-tight mb-6">Get in <span class="ts">Touch</span></h1>
                    <p class="text-lg md:text-xl text-gray-500 leading-relaxed max-w-md">
                        Have questions about our plans or need technical help? We're here for you 24/7.
                    </p>
                </div>

                <div class="space-y-8">
                    <div class="flex items-center gap-6">
                        <div class="w-16 h-16 rounded-2xl contact-icon flex items-center justify-center text-2xl">
                            <i class="fas fa-envelope"></i>
                        </div>
                        <div>
                            <div class="text-xs font-black text-gray-500 uppercase tracking-widest mb-1">Email Us</div>
                            <div class="text-xl font-bold">support@tsflix.net</div>
                        </div>
                    </div>
                    <div class="flex items-center gap-6">
                        <div class="w-16 h-16 rounded-2xl contact-icon flex items-center justify-center text-2xl">
                            <i class="fas fa-phone-alt"></i>
                        </div>
                        <div>
                            <div class="text-xs font-black text-gray-500 uppercase tracking-widest mb-1">Call Support</div>
                            <div class="text-xl font-bold">071 5180852</div>
                        </div>
                    </div>
                    <div class="flex items-center gap-6">
                        <div class="w-16 h-16 rounded-2xl contact-icon flex items-center justify-center text-2xl">
                            <i class="fas fa-map-marker-alt"></i>
                        </div>
                        <div>
                            <div class="text-xs font-black text-gray-500 uppercase tracking-widest mb-1">Our Office</div>
                            <div class="text-xl font-bold">Colombo 14, Sri Lanka</div>
                        </div>
                    </div>
                </div>

                <div class="pt-8 flex gap-4">
                    <a href="#" class="w-12 h-12 rounded-2xl bg-white/5 flex items-center justify-center text-xl hover:bg-netflix transition"><i class="fab fa-facebook-f"></i></a>
                    <a href="#" class="w-12 h-12 rounded-2xl bg-white/5 flex items-center justify-center text-xl hover:bg-netflix transition"><i class="fab fa-instagram"></i></a>
                    <a href="#" class="w-12 h-12 rounded-2xl bg-white/5 flex items-center justify-center text-xl hover:bg-netflix transition"><i class="fab fa-whatsapp"></i></a>
                </div>
            </div>

            <!-- Right: Form -->
            <div class="glass-card p-6 md:p-16 rounded-[24px] md:rounded-[50px] shadow-2xl relative">
                <div class="absolute -top-10 -right-10 w-40 h-40 bg-netflix/20 rounded-full blur-3xl"></div>
                
                <?php if ($success): ?>
                    <div class="bg-green-500/10 border border-green-500/20 text-green-500 px-6 py-4 rounded-2xl mb-8 font-bold flex items-center gap-3">
                        <i class="fas fa-check-circle text-xl"></i> <?php echo $success; ?>
                    </div>
                <?php endif; ?>

                <form method="POST" class="space-y-6">
                    <div>
                        <label class="block text-xs font-black uppercase tracking-widest text-gray-500 mb-3 ml-1">Your Name</label>
                        <input type="text" name="name" class="input-field w-full py-4 px-6 rounded-2xl font-bold" placeholder="Alex John" required>
                    </div>
                    <div>
                        <label class="block text-xs font-black uppercase tracking-widest text-gray-500 mb-3 ml-1">Email Address</label>
                        <input type="email" name="email" class="input-field w-full py-4 px-6 rounded-2xl font-bold" placeholder="alex@example.com" required>
                    </div>
                    <div>
                        <label class="block text-xs font-black uppercase tracking-widest text-gray-500 mb-3 ml-1">Subject</label>
                        <input type="text" name="subject" class="input-field w-full py-4 px-6 rounded-2xl font-bold" placeholder="Technical Support">
                    </div>
                    <div>
                        <label class="block text-xs font-black uppercase tracking-widest text-gray-500 mb-3 ml-1">Your Message</label>
                        <textarea name="message" rows="5" class="input-field w-full py-4 px-6 rounded-2xl font-semibold" placeholder="How can we help you?" required></textarea>
                    </div>
                    <button type="submit" class="w-full btn-premium py-5 rounded-2xl font-black text-lg uppercase tracking-widest mt-4">
                        SEND MESSAGE <i class="fas fa-paper-plane ml-2 text-sm"></i>
                    </button>
                </form>
            </div>

        </div>
    </div>

    <!-- Footer -->
    <footer class="py-12 text-center text-gray-600 text-[10px] font-black uppercase tracking-[0.3em]">
        © <?php echo date('Y'); ?> TSFLIX OTT. CINEMATIC EXCELLENCE.
    </footer>

    <?php include 'includes/mobile_nav.php'; ?>
</body>
</html>
