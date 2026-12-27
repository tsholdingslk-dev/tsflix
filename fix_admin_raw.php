<?php
session_start();
require_once 'config.php';
require_once 'database.php';

$title = "TSFlix Admin Account Recovery Console";
$dbStatus = "";
$dbConnected = false;
$diagnostics = [];
$adminUsernames = [];
$actionStatus = "";
$actionSuccess = false;

try {
    $db = new Database();
    $conn = $db->getConnection();
    if ($conn) {
        $dbConnected = true;
        $dbStatus = "Connected successfully to database: " . DB_NAME;
        
        // 1. Check if users table exists
        $stmt = $conn->query("SHOW TABLES LIKE 'users'");
        $tableExists = $stmt->fetch();
        
        if (!$tableExists) {
            $diagnostics[] = ["status" => "error", "message" => "The 'users' table does not exist in your database. Please import the database SQL file first."];
        } else {
            $diagnostics[] = ["status" => "success", "message" => "Found 'users' table in database."];
            
            // 2. Hash of the new default password
            $newPassword = password_hash('admin123', PASSWORD_DEFAULT);
            
            // 3. Find any existing admin users
            $stmt = $conn->prepare("SELECT id, username, email, is_active, role FROM users WHERE role = 'admin' OR username = 'admin' OR email = 'admin@tsflix.com'");
            $stmt->execute();
            $admins = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            if (count($admins) > 0) {
                // We have matches! Let's update all found matching admin rows to ensure they can login
                $actionStatus = "Found " . count($admins) . " matching admin account(s). Updating credentials...";
                foreach ($admins as $adm) {
                    $updateStmt = $conn->prepare("UPDATE users SET password = ?, role = 'admin', is_active = 1 WHERE id = ?");
                    $updateStmt->execute([$newPassword, $adm['id']]);
                    $adminUsernames[] = $adm['username'] . " (" . $adm['email'] . ")";
                }
                $actionSuccess = true;
                $diagnostics[] = ["status" => "success", "message" => "Updated existing administrator accounts to password: 'admin123'"];
            } else {
                // No admin account exists at all. Let's create one.
                $actionStatus = "No administrator accounts found. Creating new default admin user...";
                
                $insertStmt = $conn->prepare("INSERT INTO users (username, email, password, role, full_name, is_active, balance) VALUES (?, ?, ?, 'admin', 'System Administrator', 1, 0.00)");
                $insertResult = $insertStmt->execute(['admin', 'admin@tsflix.com', $newPassword]);
                
                if ($insertResult) {
                    $adminUsernames[] = "admin (admin@tsflix.com)";
                    $actionSuccess = true;
                    $diagnostics[] = ["status" => "success", "message" => "Created new default administrator account: username 'admin', email 'admin@tsflix.com'"];
                } else {
                    $diagnostics[] = ["status" => "error", "message" => "Failed to create new admin account."];
                }
            }
        }
    }
} catch (Exception $e) {
    $dbConnected = false;
    $dbStatus = "Connection Failed: " . $e->getMessage();
    $diagnostics[] = ["status" => "error", "message" => $e->getMessage()];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $title; ?></title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700;900&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        netflix: '#e50914',
                    },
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
        .glass-box { background: rgba(20, 20, 20, 0.6); backdrop-filter: blur(40px); border: 1px solid rgba(255,255,255,0.05); }
        .ts { background: var(--grad); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        .btn-premium { background: var(--grad); transition: 0.3s ease; }
        .btn-premium:hover { transform: translateY(-2px); box-shadow: 0 10px 20px rgba(229, 9, 20, 0.3); }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-6 relative">
    
    <!-- Background Decor -->
    <div class="absolute -top-20 -left-20 w-96 h-96 bg-netflix/10 rounded-full blur-[100px]"></div>
    <div class="absolute -bottom-20 -right-20 w-96 h-96 bg-purple-600/10 rounded-full blur-[100px]"></div>

    <div class="max-w-xl w-full relative z-10">
        <div class="text-center mb-6">
            <div class="inline-flex items-center gap-2 mb-4">
                <i class="fas fa-shield-alt text-netflix text-4xl"></i>
                <span class="text-3xl font-black uppercase tracking-tighter">
                    <span class="ts">TS</span>FLIX <span class="text-xs bg-netflix/20 border border-netflix/30 px-2 py-1 rounded ml-1 text-netflix">RECOVERY</span>
                </span>
            </div>
            <h1 class="text-2xl font-black uppercase tracking-wider">Admin Login Recovery</h1>
            <p class="text-gray-500 text-sm mt-1">Diagnostic & Password Reset Utility</p>
        </div>

        <div class="glass-box p-8 rounded-[30px] shadow-2xl border border-white/5">
            <!-- Connection Status -->
            <div class="mb-6 p-4 rounded-2xl <?php echo $dbConnected ? 'bg-green-500/10 border border-green-500/20 text-green-400' : 'bg-red-500/10 border border-red-500/20 text-red-400'; ?> flex items-center gap-3 text-sm font-semibold">
                <i class="fas <?php echo $dbConnected ? 'fa-check-circle' : 'fa-times-circle'; ?> text-lg"></i>
                <div>
                    <div class="font-bold uppercase text-[10px] tracking-widest opacity-70">Database Status</div>
                    <div><?php echo htmlspecialchars($dbStatus); ?></div>
                </div>
            </div>

            <!-- Diagnostics Check list -->
            <div class="space-y-4 mb-6">
                <h3 class="text-xs font-black uppercase tracking-widest text-gray-400 ml-1">System Diagnostics</h3>
                <?php foreach ($diagnostics as $diag): ?>
                    <div class="p-4 rounded-xl bg-white/5 border border-white/5 flex items-center gap-3 text-sm">
                        <?php if ($diag['status'] === 'success'): ?>
                            <i class="fas fa-check text-green-500"></i>
                        <?php else: ?>
                            <i class="fas fa-exclamation-triangle text-red-500"></i>
                        <?php endif; ?>
                        <span class="<?php echo $diag['status'] === 'success' ? 'text-gray-300' : 'text-red-400 font-bold'; ?>">
                            <?php echo htmlspecialchars($diag['message']); ?>
                        </span>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php if ($actionSuccess): ?>
                <!-- Success Details Card -->
                <div class="p-6 bg-green-500/5 border border-green-500/20 rounded-2xl mb-8">
                    <h2 class="text-lg font-bold text-green-400 mb-4 flex items-center gap-2">
                        <i class="fas fa-lock-open"></i> Login Ready / உள்நுழைய தயார்!
                    </h2>
                    
                    <div class="space-y-3 font-semibold text-sm">
                        <div class="flex justify-between border-b border-white/5 pb-2">
                            <span class="text-gray-500">Admin Username(s):</span>
                            <span class="text-white"><?php echo htmlspecialchars(implode(', ', $adminUsernames)); ?></span>
                        </div>
                        <div class="flex justify-between border-b border-white/5 pb-2">
                            <span class="text-gray-500">New Password:</span>
                            <span class="text-green-400 font-mono tracking-wider bg-green-500/10 px-2 py-0.5 rounded">admin123</span>
                        </div>
                    </div>
                    
                    <div class="mt-4 text-xs text-yellow-500 font-bold bg-yellow-500/10 p-3 rounded-xl">
                        ⚠️ Please change your password from the admin panel settings immediately after logging in.
                    </div>
                </div>

                <!-- Action Button -->
                <div class="text-center">
                    <a href="login.php" class="inline-flex items-center gap-2 btn-premium text-white px-8 py-4 rounded-xl font-bold uppercase tracking-wider text-sm w-full justify-center">
                        <i class="fas fa-sign-in-alt"></i> Go to Admin Login / உள்நுழையவும்
                    </a>
                </div>
            <?php else: ?>
                <div class="text-center p-6 bg-red-500/10 border border-red-500/20 rounded-2xl mb-6 text-red-400 text-sm font-bold">
                    Recovery was unsuccessful. Please fix database configuration or schema issue above.
                </div>
            <?php endif; ?>
        </div>

        <div class="text-center mt-6 text-xs text-gray-600 font-semibold">
            TSFlix OTT Platform &bull; Secure Recovery System
        </div>
    </div>

</body>
</html>
