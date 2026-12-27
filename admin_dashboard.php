<?php

session_start();
require_once 'config.php';
require_once 'database.php';
$db = new Database();

// Auth & Admin check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

// Get admin details
$user = $db->selectOne('users', '*', 'id = :id', ['id' => $_SESSION['user_id']]);

if (!$user || $user['role'] !== 'admin') {
    session_destroy();
    header('Location: login.php?error=access_denied');
    exit();
}

// Pseudo-Cron: Daily Auto Backup
$backupFile = __DIR__ . '/includes/BackupManager.php';
if (file_exists($backupFile)) {
    try {
        require_once $backupFile;
        $backupManager = new BackupManager();
        $backups = $backupManager->listBackups();
        $todayDate = date('Y-m-d');
        $hasBackedUpToday = false;
        foreach ($backups as $b) {
            if (strpos($b['filename'], 'backup_' . $todayDate) === 0) {
                $hasBackedUpToday = true;
                break;
            }
        }
        if (!$hasBackedUpToday) {
            $backupManager->createBackup();
        }
    } catch (\Throwable $e) {
        error_log("Admin Dashboard - Backup error: " . $e->getMessage());
    }
}

// Get counts (with safe fallbacks)
try {
    $userCount = $db->selectOne('SELECT COUNT(*) as total FROM users');
} catch (\Throwable $e) {
    $userCount = ['total' => 0];
    error_log("Admin Dashboard - userCount error: " . $e->getMessage());
}

try {
    $movieCount = $db->selectOne('SELECT COUNT(*) as total FROM movies');
} catch (\Throwable $e) {
    $movieCount = ['total' => 0];
    error_log("Admin Dashboard - movieCount error: " . $e->getMessage());
}

try {
    $rentalCount = $db->selectOne('SELECT COUNT(*) as total FROM movie_rentals');
} catch (\Throwable $e) {
    $rentalCount = ['total' => 0];
    error_log("Admin Dashboard - rentalCount error: " . $e->getMessage());
}

try {
    $totalRevenue = $db->selectOne("SELECT SUM(amount) as total FROM transactions WHERE status = 'success' AND type = 'debit' AND service_type IN ('Movie Rental', 'OTT Subscription', 'Rental', 'ott', 'Pre-booking')");
} catch (\Throwable $e) {
    $totalRevenue = ['total' => 0];
    error_log("Admin Dashboard - totalRevenue error: " . $e->getMessage());
}

// Recent Users
try {
    $recentUsers = $db->select('users', '*', '1=1', [], 'created_at DESC', '5');
} catch (\Throwable $e) {
    $recentUsers = [];
    error_log("Admin Dashboard - recentUsers error: " . $e->getMessage());
}

// Recent Transactions
try {
    $recentTransactions = $db->select('transactions t JOIN users u ON t.user_id = u.id', 't.*, u.username', '1=1', [], 't.created_at DESC', '5');
} catch (\Throwable $e) {
    $recentTransactions = [];
    error_log("Admin Dashboard - recentTransactions error: " . $e->getMessage());
}

$pageTitle = "Admin Dashboard";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - <?php echo APP_NAME; ?> Admin</title>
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
        .glass-card { background: rgba(255, 255, 255, 0.02); backdrop-filter: blur(20px); border: 1px solid rgba(255,255,255,0.05); }
        .ts { background: var(--grad); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        .sidebar { background: #08080a; border-right: 1px solid rgba(255,255,255,0.05); }
        .stat-icon { background: rgba(255,255,255,0.05); }
        .btn-premium { background: var(--grad); }
    </style>
</head>
<body class="flex min-h-screen">

    <!-- Mobile Admin Header -->
    <div class="lg:hidden fixed top-0 left-0 right-0 h-16 glass-card z-50 flex items-center justify-between px-6 border-b border-white/5 bg-black/80 backdrop-blur-xl">
        <a href="index.php" class="flex items-center gap-2">
            <i class="fas fa-film text-netflix text-2xl"></i>
            <span class="text-xl font-black uppercase tracking-tighter"><span class="ts">TS</span>FLIX</span>
        </a>
        <button onclick="toggleSidebar()" class="w-10 h-10 flex items-center justify-center rounded-xl bg-white/5">
            <i class="fas fa-bars"></i>
        </button>
    </div>

    <!-- Admin Sidebar -->
    <aside id="sidebar" class="sidebar w-72 flex-shrink-0 hidden lg:flex flex-col p-8 fixed h-full z-40 transition-all duration-300 transform lg:translate-x-0 -translate-x-full">
        <a href="index.php" class="flex items-center gap-2 mb-16">
            <i class="fas fa-film text-netflix text-3xl"></i>
            <span class="text-2xl font-black uppercase tracking-tighter">
                <span class="ts">TS</span>FLIX <span class="text-[10px] bg-netflix px-2 py-1 rounded ml-1 text-white">ADMIN</span>
            </span>
        </a>

        <nav class="space-y-4 flex-grow">
            <a href="admin_dashboard.php" class="flex items-center gap-4 px-6 py-4 rounded-xl font-bold bg-white/5 text-netflix border-r-4 border-netflix transition">
                <i class="fas fa-chart-line"></i> Dashboard
            </a>
            <a href="admin/users-list.php" class="flex items-center gap-4 px-6 py-4 rounded-xl font-bold text-gray-500 hover:text-white transition">
                <i class="fas fa-users"></i> User Manager
            </a>
            <a href="admin/manage-tsflix-ott.php" class="flex items-center gap-4 px-6 py-4 rounded-xl font-bold text-gray-500 hover:text-white transition">
                <i class="fas fa-film"></i> Movie Manager
            </a>
            <a href="admin/transactions.php" class="flex items-center gap-4 px-6 py-4 rounded-xl font-bold text-gray-500 hover:text-white transition">
                <i class="fas fa-exchange-alt"></i> Transactions
            </a>
            <a href="admin/subscriptions.php" class="flex items-center gap-4 px-6 py-4 rounded-xl font-bold text-gray-500 hover:text-white transition">
                <i class="fas fa-crown"></i> Subscriptions
            </a>
            <a href="admin/manage-virtual-cards.php" class="flex items-center gap-4 px-6 py-4 rounded-xl font-bold text-gray-500 hover:text-white transition">
                <i class="fas fa-ticket-alt"></i> Virtual Cards
            </a>
            <a href="admin/withdrawals.php" class="flex items-center gap-4 px-6 py-4 rounded-xl font-bold text-gray-500 hover:text-white transition">
                <i class="fas fa-university"></i> Withdrawals
            </a>
            <a href="admin/manage-backups.php" class="flex items-center gap-4 px-6 py-4 rounded-xl font-bold text-gray-500 hover:text-white transition">
                <i class="fas fa-database"></i> System Backups
            </a>
            <a href="admin/settings.php" class="flex items-center gap-4 px-6 py-4 rounded-xl font-bold text-gray-500 hover:text-white transition">
                <i class="fas fa-cog"></i> Settings
            </a>
        </nav>

        <a href="logout.php" class="mt-auto flex items-center gap-4 px-6 py-4 rounded-xl font-bold text-red-500 hover:bg-red-500/10 transition">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </aside>

    <!-- Admin Main Content -->
    <main class="flex-grow lg:ml-72 p-6 md:p-12 pt-24 lg:pt-12">
        
        <!-- Header -->
        <header class="flex items-center justify-between mb-12">
            <div>
                <h1 class="text-4xl font-black uppercase tracking-tighter">Admin <span class="ts">Console</span></h1>
                <p class="text-gray-500 text-sm font-bold uppercase tracking-widest mt-1">Platform Control & Analytics</p>
            </div>
            <div class="flex items-center gap-4">
                <a href="index.php" class="p-3 bg-white/5 rounded-xl hover:text-netflix transition"><i class="fas fa-external-link-alt"></i></a>
                <div class="w-12 h-12 rounded-2xl bg-grad p-[2px]">
                    <div class="w-full h-full rounded-[14px] bg-dark flex items-center justify-center">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                </div>
            </div>
        </header>

        <!-- Stats Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-12">
            <div class="glass-card p-8 rounded-[30px]">
                <div class="stat-icon w-12 h-12 rounded-2xl flex items-center justify-center text-blue-500 mb-6">
                    <i class="fas fa-users text-xl"></i>
                </div>
                <div class="text-4xl font-black mb-1"><?php echo number_format($userCount['total'] ?? 0); ?></div>
                <div class="text-xs text-gray-500 font-bold uppercase tracking-widest">Total Users</div>
            </div>
            <div class="glass-card p-8 rounded-[30px]">
                <div class="stat-icon w-12 h-12 rounded-2xl flex items-center justify-center text-netflix mb-6">
                    <i class="fas fa-film text-xl"></i>
                </div>
                <div class="text-4xl font-black mb-1"><?php echo number_format($movieCount['total'] ?? 0); ?></div>
                <div class="text-xs text-gray-500 font-bold uppercase tracking-widest">Movies Listed</div>
            </div>
            <div class="glass-card p-8 rounded-[30px]">
                <div class="stat-icon w-12 h-12 rounded-2xl flex items-center justify-center text-yellow-500 mb-6">
                    <i class="fas fa-ticket-alt text-xl"></i>
                </div>
                <div class="text-4xl font-black mb-1"><?php echo number_format($rentalCount['total'] ?? 0); ?></div>
                <div class="text-xs text-gray-500 font-bold uppercase tracking-widest">Total Rentals</div>
            </div>
            <div class="glass-card p-8 rounded-[30px]">
                <div class="stat-icon w-12 h-12 rounded-2xl flex items-center justify-center text-green-500 mb-6">
                    <i class="fas fa-dollar-sign text-xl"></i>
                </div>
                <div class="text-4xl font-black mb-1"><?php echo number_format($totalRevenue['total'] ?? 0, 0); ?></div>
                <div class="text-xs text-gray-500 font-bold uppercase tracking-widest">Total Revenue (LKR)</div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-12">
            
            <!-- Recent Transactions Table -->
            <div class="glass-card p-8 rounded-[40px]">
                <div class="flex items-center justify-between mb-8">
                    <h3 class="text-xl font-black uppercase tracking-tighter">Recent <span class="ts">Payments</span></h3>
                    <a href="admin/transactions.php" class="text-xs font-black text-netflix hover:underline">VIEW ALL</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="text-xs text-gray-500 font-black uppercase tracking-widest">
                            <tr>
                                <th class="pb-4">User</th>
                                <th class="pb-4">Amount</th>
                                <th class="pb-4">Status</th>
                                <th class="pb-4">Date</th>
                            </tr>
                        </thead>
                        <tbody class="font-semibold">
                            <?php foreach($recentTransactions as $tx): ?>
                                <tr class="border-t border-white/5">
                                    <td class="py-4"><?php echo htmlspecialchars($tx['username']); ?></td>
                                    <td class="py-4">LKR <?php echo number_format($tx['amount'], 2); ?></td>
                                    <td class="py-4">
                                        <span class="px-2 py-1 rounded text-[10px] font-black uppercase bg-green-500/10 text-green-500">
                                            <?php echo htmlspecialchars($tx['status']); ?>
                                        </span>
                                    </td>
                                    <td class="py-4 text-gray-500"><?php echo date('d M', strtotime($tx['created_at'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Newest Members -->
            <div class="glass-card p-8 rounded-[40px]">
                <div class="flex items-center justify-between mb-8">
                    <h3 class="text-xl font-black uppercase tracking-tighter">Newest <span class="ts">Members</span></h3>
                    <a href="admin/users-list.php" class="text-xs font-black text-netflix hover:underline">MANAGE USERS</a>
                </div>
                <div class="space-y-6">
                    <?php foreach($recentUsers as $u): ?>
                        <div class="flex items-center justify-between p-4 bg-white/5 rounded-2xl border border-white/5">
                            <div class="flex items-center gap-4">
                                <div class="w-10 h-10 rounded-xl bg-grad p-[1px]">
                                    <div class="w-full h-full rounded-[9px] bg-dark flex items-center justify-center text-xs">
                                        <?php echo strtoupper(substr($u['username'], 0, 1)); ?>
                                    </div>
                                </div>
                                <div>
                                    <div class="font-black text-sm"><?php echo htmlspecialchars($u['username']); ?></div>
                                    <div class="text-[10px] text-gray-500 uppercase tracking-widest"><?php echo htmlspecialchars($u['email']); ?></div>
                                </div>
                            </div>
                            <div class="text-[10px] font-black text-gray-500 uppercase">
                                <?php echo date('d M Y', strtotime($u['created_at'])); ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

        </div>

    </main>

    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            if (sidebar.classList.contains('hidden')) {
                sidebar.classList.remove('hidden');
                setTimeout(() => sidebar.classList.remove('-translate-x-full'), 10);
            } else {
                sidebar.classList.add('-translate-x-full');
                setTimeout(() => sidebar.classList.add('hidden'), 300);
            }
        }
    </script>
</body>
</html>
