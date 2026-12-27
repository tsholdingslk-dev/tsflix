<?php
session_start();
require_once '../config.php';
require_once '../database.php';

// Auth & Admin check
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

$db = new Database();

try {
    $user = $db->selectOne("SELECT * FROM users WHERE id = :id", ['id' => $_SESSION['user_id']]);

    if (!$user || $user['role'] !== 'admin') {
        header('Location: ../admin_dashboard.php');
        exit();
    }

    $message = $_SESSION['flash_message'] ?? '';
    $error = $_SESSION['flash_error'] ?? '';
    unset($_SESSION['flash_message'], $_SESSION['flash_error']);

    // Handle Card Generation
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'generate') {
        $movieId = intval($_POST['movie_id']);
        $count = intval($_POST['count']);
        
        if ($movieId > 0 && $count > 0 && $count <= 20000) {
            try {
                $movie = $db->selectOne("SELECT * FROM movies WHERE id = :id", ['id' => $movieId]);
                $defaultPlan = $db->selectOne("SELECT id, name FROM ott_plans WHERE is_active = 1 ORDER BY id ASC LIMIT 1");
                $planId = $defaultPlan ? $defaultPlan['id'] : 0;
                
                if ($movie) {
                    $maxViews = ($movie['rental_max_views'] > 0) ? intval($movie['rental_max_views']) : 3;
                    
                    // Use a transaction for extremely fast batch database insertion (speeds up 20,000 records to under 2 seconds)
                    $db->beginTransaction();
                    for ($i = 0; $i < $count; $i++) {
                        // Generate a random unique numeric PIN (10 digits)
                        $pinFormatted = mt_rand(100000, 999999) . mt_rand(1000, 9999);
                        
                        $db->insert('virtual_cards', [
                            'pin' => $pinFormatted,
                            'plan_id' => $planId,
                            'movie_id' => $movieId,
                            'max_views' => $maxViews,
                            'status' => 'available',
                            'created_at' => date('Y-m-d H:i:s')
                        ]);
                    }
                    $db->commit();
                    $_SESSION['flash_message'] = "Successfully generated $count cards for Movie: " . $movie['title'] . ".";
                } else {
                    $_SESSION['flash_error'] = "Invalid movie selected.";
                }
            } catch (Exception $e) {
                if (isset($db)) {
                    $db->rollback();
                }
                $_SESSION['flash_error'] = "Error: " . $e->getMessage();
            }
        } else {
            $_SESSION['flash_error'] = "Please select a movie and count (max 20000).";
        }
        header("Location: manage-virtual-cards.php?t=" . time());
        exit();
    }

    // Handle Card Deletion
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
        $deleteId = intval($_POST['card_id']);
        if ($deleteId > 0) {
            try {
                $affected = $db->execute("DELETE FROM virtual_cards WHERE id = :id", ['id' => $deleteId]);
                if ($affected > 0) {
                    $_SESSION['flash_message'] = "Virtual Card successfully deleted from the database.";
                } else {
                    $_SESSION['flash_error'] = "Could not find the card to delete. It may have already been removed.";
                }
            } catch (Exception $e) {
                $_SESSION['flash_error'] = "Error deleting card: " . $e->getMessage();
            }
        }
        header("Location: manage-virtual-cards.php?t=" . time());
        exit();
    }

    // Get OTT Plans
    $plans = $db->query("SELECT * FROM ott_plans WHERE is_active = 1");

    // Get Movies for individual selection
    $movies = $db->query("SELECT id, title FROM movies WHERE is_active = 1 ORDER BY title ASC");

    // Get Virtual Cards
    $cards = $db->query("SELECT vc.*, p.name as plan_name, m.title as movie_title, u.username 
                        FROM virtual_cards vc 
                        LEFT JOIN ott_plans p ON vc.plan_id = p.id 
                        LEFT JOIN movies m ON vc.movie_id = m.id
                        LEFT JOIN users u ON vc.used_by = u.id 
                        ORDER BY vc.created_at DESC LIMIT 50");


} catch (Exception $e) {
    die("<div style='padding: 50px; font-family: sans-serif; text-align: center;'>
            <h2 style='color: #ef4444;'>Database Error</h2>
            <p style='color: #6b7280;'>" . $e->getMessage() . "</p>
            <p>Please run the <a href='../fix_virtual_cards.php'>database fixer script</a> to resolve this.</p>
        </div>");
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Virtual Cards - Admin</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700;900&display=swap');
        body { font-family: 'Outfit', sans-serif; background: #f9fafb; color: #1f2937; }
        .btn-gradient { background: linear-gradient(135deg, #4f46e5, #7c3aed); color: white; }
        .card-shadow { box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.05), 0 8px 10px -6px rgba(0, 0, 0, 0.05); }
    </style>
</head>
<body class="p-8">

    <div class="max-w-6xl mx-auto">
        <div class="flex items-center justify-between mb-8">
            <div>
                <h1 class="text-3xl font-black text-gray-900">Virtual Card <span class="text-indigo-600">Manager</span></h1>
                <p class="text-gray-500 font-medium">Generate and track single-use subscription cards.</p>
            </div>
            <a href="../admin_dashboard.php" class="px-6 py-2 bg-gray-200 hover:bg-gray-300 rounded-xl font-bold text-gray-700 transition">
                <i class="fas fa-arrow-left mr-2"></i> Dashboard
            </a>
        </div>

        <?php if ($message): ?>
            <div class="bg-green-100 border border-green-200 text-green-700 px-6 py-4 rounded-2xl mb-8 flex items-center gap-3 font-bold">
                <i class="fas fa-check-circle"></i> <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="bg-red-100 border border-red-200 text-red-700 px-6 py-4 rounded-2xl mb-8 flex items-center gap-3 font-bold">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            
            <!-- Generator Sidebar -->
            <div class="lg:col-span-1">
                <div class="bg-white p-8 rounded-3xl card-shadow border border-gray-100">
                    <h2 class="text-xl font-bold mb-6 flex items-center gap-2">
                        <i class="fas fa-plus-circle text-indigo-600"></i> Generate Batch
                    </h2>
                    <form method="POST" class="space-y-6">
                        <input type="hidden" name="action" value="generate">
                        <div>
                            <label class="block text-sm font-bold text-gray-600 mb-2">Select Movie Package</label>
                            <select name="movie_id" class="w-full p-4 bg-gray-50 border border-gray-200 rounded-2xl focus:ring-2 focus:ring-indigo-500 outline-none transition" required>
                                <option value="">-- Select Movie --</option>
                                <?php foreach ($movies as $m): ?>
                                    <option value="<?php echo $m['id']; ?>"><?php echo $m['title']; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-bold text-gray-600 mb-2">Number of Cards (Max 20,000)</label>
                            <input type="number" name="count" min="1" max="20000" value="10" class="w-full p-4 bg-gray-50 border border-gray-200 rounded-2xl focus:ring-2 focus:ring-indigo-500 outline-none transition" required>
                        </div>
                        <button type="submit" class="w-full py-4 btn-gradient rounded-2xl font-bold text-lg shadow-lg hover:opacity-90 transition transform hover:-translate-y-1">
                            Generate Cards
                        </button>
                    </form>
                </div>
            </div>

            <!-- Cards List -->
            <div class="lg:col-span-2">
                <div class="bg-white rounded-3xl card-shadow border border-gray-100 overflow-hidden">
                    <div class="p-8 border-b border-gray-100 flex items-center justify-between">
                        <h2 class="text-xl font-bold flex items-center gap-2">
                            <i class="fas fa-list text-indigo-600"></i> Recent Cards
                        </h2>
                        <div class="flex items-center gap-4">
                            <a href="print-cards.php" target="_blank" class="px-4 py-2 bg-indigo-50 text-indigo-600 hover:bg-indigo-100 rounded-xl font-bold text-xs transition">
                                <i class="fas fa-print mr-2"></i> Print Batch (PDF)
                            </a>
                            <span class="text-xs font-bold text-gray-400 uppercase tracking-widest">Showing Last 50</span>
                        </div>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left">
                            <thead class="bg-gray-50 text-gray-400 text-[10px] font-black uppercase tracking-widest">
                                <tr>
                                    <th class="px-8 py-4">QR / PIN</th>
                                    <th class="px-8 py-4">Plan / Movie</th>
                                    <th class="px-8 py-4">Access Info</th>
                                    <th class="px-8 py-4">Status</th>
                                    <th class="px-8 py-4">Tracking</th>
                                    <th class="px-8 py-4">Action</th>

                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                <?php foreach ($cards as $c): ?>
                                    <tr class="hover:bg-gray-50 transition">
                                        <td class="px-8 py-5">
                                            <div class="flex flex-col gap-2">
                                                <div class="flex items-center gap-2">
                                                    <code class="bg-indigo-50 text-indigo-700 px-3 py-1 rounded-lg font-bold text-sm"><?php echo $c['pin']; ?></code>
                                                    <button onclick="navigator.clipboard.writeText('<?php echo $c['pin']; ?>')" class="text-gray-300 hover:text-indigo-600 transition">
                                                        <i class="fas fa-copy"></i>
                                                    </button>
                                                </div>
                                                <?php 
                                                    $qrUrl = "https://tsflix.net/scan.php?pin=" . $c['pin'];
                                                    $qrImg = "https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=" . urlencode($qrUrl) . "&ecc=H";
                                                ?>
                                                <a href="<?php echo $qrImg; ?>" target="_blank" class="w-16 h-16 border rounded-lg overflow-hidden hover:border-indigo-500 transition">
                                                    <img src="<?php echo $qrImg; ?>" alt="QR" class="w-full h-full object-cover">
                                                </a>
                                            </div>
                                        </td>
                                        <td class="px-8 py-5">
                                            <div class="flex flex-col">
                                                <span class="font-bold text-gray-700"><?php echo $c['plan_name'] ?: 'No Plan'; ?></span>
                                                <?php if ($c['movie_title']): ?>
                                                    <span class="text-xs text-indigo-500 font-bold uppercase"><?php echo $c['movie_title']; ?></span>
                                                <?php else: ?>
                                                    <span class="text-xs text-gray-400 font-bold uppercase">Full Access Package</span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td class="px-8 py-5">
                                            <div class="text-xs font-bold text-gray-600 space-y-1">
                                                <div>Views: <span class="text-indigo-600"><?php echo $c['view_count']; ?> / <?php echo $c['max_views']; ?></span></div>
                                                <?php if ($c['mobile_number']): ?>
                                                    <div class="text-green-600"><i class="fas fa-phone-alt mr-1"></i> <?php echo $c['mobile_number']; ?></div>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td class="px-8 py-5">
                                            <?php if ($c['status'] === 'available'): ?>
                                                <span class="px-3 py-1 bg-green-100 text-green-700 rounded-full text-[10px] font-black uppercase">Available</span>
                                            <?php elseif ($c['status'] === 'used'): ?>
                                                <span class="px-3 py-1 bg-blue-100 text-blue-700 rounded-full text-[10px] font-black uppercase">Used</span>
                                            <?php else: ?>
                                                <span class="px-3 py-1 bg-gray-100 text-gray-700 rounded-full text-[10px] font-black uppercase">Expired</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-8 py-5">
                                            <div class="flex flex-col">
                                                <span class="text-sm text-gray-500 font-medium"><?php echo $c['username'] ?: '-'; ?></span>
                                                <span class="text-[10px] text-gray-400 uppercase font-black"><?php echo date('d M, H:i', strtotime($c['created_at'])); ?></span>
                                                <?php if ($c['ip_address']): ?>
                                                    <span class="text-[9px] text-gray-300 font-mono"><?php echo $c['ip_address']; ?></span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td class="px-8 py-5">
                                            <form method="POST" onsubmit="return confirm('Are you sure you want to permanently delete this QR Code from the database? This action cannot be undone.');">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="card_id" value="<?php echo $c['id']; ?>">
                                                <button type="submit" class="w-8 h-8 rounded-lg bg-red-50 text-red-500 flex items-center justify-center hover:bg-red-500 hover:text-white transition shadow-sm" title="Delete Card">
                                                    <i class="fas fa-trash-alt"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php if (empty($cards)): ?>
                        <div class="p-20 text-center text-gray-400 font-bold italic">
                            No cards generated yet. Use the sidebar to create some.
                        </div>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </div>

</body>
</html>
