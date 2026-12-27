<?php
session_start();
require_once 'config.php';
require_once 'database.php';

// Auth check
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$db = new Database();
$userId = $_SESSION['user_id'];
$success = '';
$error = '';

// Get user details
$user = $db->selectOne('users', '*', 'id = :id', ['id' => $userId]);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');

    if (empty($fullName) || empty($phone)) {
        $error = "Full Name and Phone are required.";
    } else {
        try {
            $data = [
                'full_name' => $fullName,
                'phone' => $phone,
                'address' => $address
            ];
            
            $result = $db->update('users', $data, 'id = :id', ['id' => $userId]);
            if ($result) {
                $success = "Profile updated successfully!";
                // Refresh user data
                $user = $db->selectOne('users', '*', 'id = :id', ['id' => $userId]);
                $_SESSION['full_name'] = $user['full_name'];
            } else {
                $error = "No changes made or update failed.";
            }
        } catch (Exception $e) {
            $error = "Error: " . $e->getMessage();
        }
    }
}

$pageTitle = "My Profile";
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
    </style>
</head>
<body class="flex min-h-screen">

    <!-- Sidebar (Same as dashboard) -->
    <aside class="w-72 flex-shrink-0 hidden lg:flex flex-col p-8 fixed h-full z-40 bg-dark border-r border-white/5">
        <a href="index.php" class="flex items-center gap-2 mb-16">
            <i class="fas fa-film text-netflix text-3xl"></i>
            <span class="text-2xl font-black uppercase tracking-tighter">
                <span class="ts">TS</span>FLIX
            </span>
        </a>
        <nav class="space-y-4">
            <a href="dashboard.php" class="flex items-center gap-4 px-6 py-4 rounded-xl font-bold text-gray-500 hover:text-white transition">
                <i class="fas fa-th-large"></i> Overview
            </a>
            <a href="movies.php" class="flex items-center gap-4 px-6 py-4 rounded-xl font-bold text-gray-500 hover:text-white transition">
                <i class="fas fa-play"></i> Browse
            </a>
            <a href="profile.php" class="flex items-center gap-4 px-6 py-4 rounded-xl font-bold bg-white/5 text-netflix border-r-4 border-netflix transition">
                <i class="fas fa-user"></i> Profile
            </a>
        </nav>
        <a href="logout.php" class="mt-auto flex items-center gap-4 px-6 py-4 rounded-xl font-bold text-red-500 hover:bg-red-500/10 transition">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </aside>

    <main class="flex-grow lg:ml-72 p-6 md:p-12">
        <div class="max-w-2xl mx-auto">
            <header class="mb-12">
                <h1 class="text-4xl font-black uppercase tracking-tighter">Profile <span class="ts">Settings</span></h1>
                <p class="text-gray-500 text-sm font-bold uppercase tracking-widest mt-1">Manage your account information</p>
            </header>

            <div class="glass-card p-10 rounded-[40px]">
                <?php if ($success): ?>
                    <div class="bg-green-500/10 border border-green-500/20 text-green-500 px-6 py-4 rounded-2xl mb-8 font-bold flex items-center gap-3 text-sm">
                        <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                    </div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="bg-red-500/10 border border-red-500/20 text-red-500 px-6 py-4 rounded-2xl mb-8 font-bold flex items-center gap-3 text-sm">
                        <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                    </div>
                <?php endif; ?>

                <form method="POST" class="space-y-8">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                        <div class="col-span-2">
                            <label class="block text-xs font-black uppercase tracking-widest text-gray-500 mb-3 ml-1">Full Name</label>
                            <input type="text" name="full_name" class="input-field w-full py-4 px-6 rounded-2xl font-bold text-lg" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                        </div>

                        <div>
                            <label class="block text-xs font-black uppercase tracking-widest text-gray-500 mb-3 ml-1">Username</label>
                            <input type="text" class="input-field w-full py-4 px-6 rounded-2xl font-bold opacity-50 cursor-not-allowed" value="<?php echo htmlspecialchars($user['username']); ?>" disabled>
                        </div>

                        <div>
                            <label class="block text-xs font-black uppercase tracking-widest text-gray-500 mb-3 ml-1">Phone</label>
                            <input type="tel" name="phone" id="phone" class="input-field w-full py-4 px-6 rounded-2xl font-bold" value="<?php echo htmlspecialchars($user['phone']); ?>" required>
                        </div>

                        <div class="col-span-2">
                            <label class="block text-xs font-black uppercase tracking-widest text-gray-500 mb-3 ml-1">Email Address</label>
                            <input type="email" class="input-field w-full py-4 px-6 rounded-2xl font-bold opacity-50 cursor-not-allowed" value="<?php echo htmlspecialchars($user['email']); ?>" disabled>
                        </div>

                        <div class="col-span-2">
                            <label class="block text-xs font-black uppercase tracking-widest text-gray-500 mb-3 ml-1">Shipping/Billing Address</label>
                            <textarea name="address" rows="3" class="input-field w-full py-4 px-6 rounded-2xl font-semibold"><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                        </div>
                    </div>

                    <div class="pt-8 border-t border-white/5 flex items-center justify-between">
                        <div class="text-xs font-bold text-gray-500 uppercase tracking-widest">
                            Role: <span class="text-netflix"><?php echo strtoupper($user['role']); ?></span>
                        </div>
                        <button type="submit" class="btn-premium px-12 py-5 rounded-2xl font-black text-lg uppercase tracking-widest">
                            SAVE CHANGES
                        </button>
                    </div>
                </form>
            </div>

            <!-- Password Change Card -->
            <div class="glass-card p-10 rounded-[40px] mt-12 border-l-4 border-l-purple-600">
                <h3 class="text-xl font-black mb-4 uppercase tracking-tighter">Security & <span class="ts">Password</span></h3>
                <p class="text-xs text-gray-500 font-bold uppercase tracking-widest mb-8">Keep your account secure by using a strong password</p>
                <a href="forgot-password.php" class="inline-block border border-white/10 px-8 py-4 rounded-2xl text-xs font-black uppercase hover:bg-white/5 transition">
                    CHANGE PASSWORD
                </a>
            </div>
        </div>
    </main>

    <script>
        // Phone number formatting
        document.getElementById('phone').addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value.startsWith('94')) {
                value = '+' + value;
            } else if (value.startsWith('0')) {
                value = '+94' + value.substring(1);
            } else if (!value.startsWith('+')) {
                value = '+94' + value;
            }
            e.target.value = value;
        });
    </script>
</body>
</html>
