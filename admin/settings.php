<?php
session_start();
require_once '../config.php';
require_once '../database.php';

// Auth & Admin check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$db = new Database();
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Handle Password Change
    if (isset($_POST['change_password'])) {
        $currentPass = $_POST['current_password'] ?? '';
        $newPass = $_POST['new_password'] ?? '';
        $confirmPass = $_POST['confirm_password'] ?? '';

        $admin = $db->selectOne('users', '*', 'id = :id', ['id' => $_SESSION['user_id']]);

        if (!password_verify($currentPass, $admin['password'])) {
            $error = "Current password is incorrect.";
        } elseif ($newPass !== $confirmPass) {
            $error = "New passwords do not match.";
        } elseif (strlen($newPass) < 6) {
            $error = "New password must be at least 6 characters.";
        } else {
            $hashed = password_hash($newPass, PASSWORD_DEFAULT);
            $db->update('users', ['password' => $hashed], 'id = :id', ['id' => $_SESSION['user_id']]);
            $success = "Admin password updated successfully!";
        }
    }
    
    // Handle WhatsApp Settings
    if (isset($_POST['update_whatsapp'])) {
        $settings = [
            'whatsapp_api_url' => $_POST['whatsapp_api_url'] ?? '',
            'whatsapp_api_key' => $_POST['whatsapp_api_key'] ?? '',
            'admin_whatsapp_number' => $_POST['admin_whatsapp_number'] ?? ''
        ];
        
        foreach ($settings as $key => $value) {
            $db->update('system_settings', ['setting_value' => $value], 'setting_key = :key', ['key' => $key]);
        }
        $success = "WhatsApp Gateway settings updated successfully!";
    }

    // Handle Test Message
    if (isset($_POST['test_whatsapp'])) {
        if (class_exists('WhatsAppHelper')) {
            $testMsg = "🧪 *TSFlix Test Message*\n\nYour WhatsApp Gateway is connected successfully! 🚀";
            $res = WhatsAppHelper::sendAdminAlert($testMsg);
            if ($res) {
                $success = "Test message sent successfully! Check your phone.";
            } else {
                $error = "Failed to send test message. Check your API details and logs.";
            }
        } else {
            $error = "WhatsApp Helper not found.";
        }
    }
}

// Fetch Current Settings
$sysSettings = $db->select('system_settings', '*');
$config = [];
foreach ($sysSettings as $s) {
    $config[$s['setting_key']] = $s['setting_value'];
}

$pageTitle = "Admin Settings";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - TSFlix Admin</title>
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
        .glass-card { background: rgba(255, 255, 255, 0.03); backdrop-filter: blur(20px); border: 1px solid rgba(255,255,255,0.05); }
        .ts { background: var(--grad); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        .btn-premium { background: var(--grad); transition: 0.3s ease; }
        .btn-premium:hover { transform: translateY(-2px); box-shadow: 0 10px 20px rgba(229, 9, 20, 0.3); }
        .input-field { background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); transition: 0.3s; }
        .input-field:focus { border-color: var(--red); background: rgba(255,255,255,0.1); outline: none; }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-6">
    
    <div class="max-w-2xl w-full">
        <div class="text-center mb-10">
            <a href="../admin_dashboard.php" class="inline-flex items-center gap-2 mb-6 text-gray-500 hover:text-white transition">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>
            <h1 class="text-3xl font-black uppercase tracking-tighter">System <span class="ts">Configuration</span></h1>
            <p class="text-gray-500 mt-2 font-bold uppercase tracking-widest text-xs">Manage platform settings & integrations</p>
        </div>

        <!-- Tabs -->
        <div class="flex items-center gap-2 mb-8 bg-white/5 p-2 rounded-2xl">
            <button onclick="switchTab('account')" id="tab-account" class="tab-btn flex-grow py-3 rounded-xl font-bold text-xs uppercase tracking-widest transition bg-white/10 text-white">
                <i class="fas fa-user-shield mr-2"></i> Account
            </button>
            <button onclick="switchTab('whatsapp')" id="tab-whatsapp" class="tab-btn flex-grow py-3 rounded-xl font-bold text-xs uppercase tracking-widest transition text-gray-500 hover:text-white">
                <i class="fab fa-whatsapp mr-2 text-lg"></i> WhatsApp Gateway
            </button>
        </div>

        <div class="glass-card p-10 rounded-[40px] shadow-2xl">
            <?php if ($error): ?>
                <div class="bg-red-500/10 border border-red-500/20 text-red-500 p-4 rounded-2xl mb-6 text-xs font-bold flex items-center gap-3">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="bg-green-500/10 border border-green-500/20 text-green-500 p-4 rounded-2xl mb-6 text-xs font-bold flex items-center gap-3">
                    <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                </div>
            <?php endif; ?>

            <div id="section-account" class="tab-section">
                <form method="POST" class="space-y-6">
                    <input type="hidden" name="change_password" value="1">
                    
                    <div>
                        <label class="block text-[10px] font-black uppercase tracking-widest text-gray-500 mb-2 ml-1">Current Password</label>
                        <input type="password" name="current_password" required class="input-field w-full py-4 px-6 rounded-xl font-semibold" placeholder="••••••••">
                    </div>

                    <div class="pt-4 border-t border-white/5">
                        <label class="block text-[10px] font-black uppercase tracking-widest text-gray-500 mb-2 ml-1">New Password</label>
                        <input type="password" name="new_password" required class="input-field w-full py-4 px-6 rounded-xl font-semibold mb-4" placeholder="••••••••">
                        
                        <label class="block text-[10px] font-black uppercase tracking-widest text-gray-500 mb-2 ml-1">Confirm New Password</label>
                        <input type="password" name="confirm_password" required class="input-field w-full py-4 px-6 rounded-xl font-semibold" placeholder="••••••••">
                    </div>

                    <button type="submit" class="w-full btn-premium py-4 rounded-xl font-black text-lg uppercase tracking-widest mt-4">
                        Update Password
                    </button>
                </form>
            </div>

            <div id="section-whatsapp" class="tab-section hidden">
                <form method="POST" class="space-y-6">
                    <input type="hidden" name="update_whatsapp" value="1">
                    
                    <div class="p-4 bg-green-500/10 border border-green-500/20 rounded-2xl flex gap-4 mb-6">
                        <i class="fab fa-whatsapp text-2xl text-green-500"></i>
                        <p class="text-[10px] font-bold text-green-500/80 uppercase leading-relaxed">Connect your WhatsApp API Gateway to receive real-time alerts for new users, payments, and system events.</p>
                    </div>

                    <div>
                        <label class="block text-[10px] font-black uppercase tracking-widest text-gray-500 mb-2 ml-1">API Endpoint URL</label>
                        <input type="url" name="whatsapp_api_url" value="<?php echo htmlspecialchars($config['whatsapp_api_url'] ?? ''); ?>" required class="input-field w-full py-4 px-6 rounded-xl font-semibold" placeholder="https://api.provider.com/send">
                    </div>

                    <div>
                        <label class="block text-[10px] font-black uppercase tracking-widest text-gray-500 mb-2 ml-1">API Key / Token</label>
                        <input type="text" name="whatsapp_api_key" value="<?php echo htmlspecialchars($config['whatsapp_api_key'] ?? ''); ?>" required class="input-field w-full py-4 px-6 rounded-xl font-semibold" placeholder="Your secret API key">
                    </div>

                    <div>
                        <label class="block text-[10px] font-black uppercase tracking-widest text-gray-500 mb-2 ml-1">Admin Phone Number</label>
                        <input type="text" name="admin_whatsapp_number" value="<?php echo htmlspecialchars($config['admin_whatsapp_number'] ?? ''); ?>" required class="input-field w-full py-4 px-6 rounded-xl font-semibold" placeholder="94700000000">
                        <p class="text-[9px] text-gray-600 mt-2 ml-1 italic font-bold">* Include country code without + or spaces</p>
                    </div>

                    <div class="flex gap-4 mt-4">
                        <button type="submit" name="update_whatsapp" class="flex-grow btn-premium py-4 rounded-xl font-black text-sm uppercase tracking-widest">
                            Save Gateway Settings
                        </button>
                        <button type="submit" name="test_whatsapp" class="px-6 bg-white/5 border border-white/10 rounded-xl hover:bg-white/10 transition">
                            <i class="fas fa-paper-plane"></i>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <p class="text-center text-gray-600 text-[10px] font-black tracking-[0.3em] uppercase italic mt-10">Advanced Security Protocol Enabled</p>
    </div>

    <script>
        function switchTab(tabId) {
            // Hide all sections
            document.querySelectorAll('.tab-section').forEach(s => s.classList.add('hidden'));
            // Remove active style from all buttons
            document.querySelectorAll('.tab-btn').forEach(b => {
                b.classList.remove('bg-white/10', 'text-white');
                b.classList.add('text-gray-500');
            });
            
            // Show selected section
            document.getElementById('section-' + tabId).classList.remove('hidden');
            // Add active style to selected button
            const activeBtn = document.getElementById('tab-' + tabId);
            activeBtn.classList.remove('text-gray-500');
            activeBtn.classList.add('bg-white/10', 'text-white');
        }
    </script>
</body>
</html>
