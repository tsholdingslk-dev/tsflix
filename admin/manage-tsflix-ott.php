<?php
session_start();
require_once '../config.php';
require_once '../database.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

$db = new Database();
$user = $db->selectOne("SELECT * FROM users WHERE id = :id", ['id' => $_SESSION['user_id']]);

if (!$user || $user['role'] !== 'admin') {
    header('Location: ../admin_dashboard.php');
    exit();
}

$message = '';
$error = '';

try {
    $db->query("ALTER TABLE ott_plans ADD COLUMN IF NOT EXISTS features TEXT NULL AFTER duration_days");
    $db->query("ALTER TABLE ott_plans ADD COLUMN IF NOT EXISTS is_active TINYINT(1) DEFAULT 1 AFTER features");
    $db->query("ALTER TABLE ott_plans ADD COLUMN IF NOT EXISTS usd_price DECIMAL(10,2) DEFAULT 0.00 AFTER price");
} catch (Exception $e) { }

try {
    $db->query("ALTER TABLE transactions ADD COLUMN IF NOT EXISTS merchant_ref VARCHAR(255) NULL AFTER reference_id");
} catch (Exception $e) { }

try {
    $db->query("ALTER TABLE ott_subscriptions ADD COLUMN IF NOT EXISTS transaction_id VARCHAR(255) NULL AFTER plan_id");
    $db->query("ALTER TABLE ott_subscriptions ADD COLUMN IF NOT EXISTS payment_status VARCHAR(50) DEFAULT 'pending' AFTER transaction_id");
    $db->query("ALTER TABLE ott_subscriptions ADD COLUMN IF NOT EXISTS payment_method VARCHAR(50) NULL AFTER payment_status");
} catch (Exception $e) { }

try {
    $db->query("ALTER TABLE movies ADD COLUMN IF NOT EXISTS thumbnail_url VARCHAR(255) NULL AFTER description");
    $db->query("ALTER TABLE movies ADD COLUMN IF NOT EXISTS genre VARCHAR(100) NULL AFTER thumbnail_url");
    $db->query("ALTER TABLE movies ADD COLUMN IF NOT EXISTS category VARCHAR(100) DEFAULT 'TSFlix Originals' AFTER genre");
    $db->query("ALTER TABLE movies ADD COLUMN IF NOT EXISTS sub_genre VARCHAR(100) NULL AFTER category");
    $db->query("ALTER TABLE movies ADD COLUMN IF NOT EXISTS language VARCHAR(100) DEFAULT 'Tamil' AFTER sub_genre");
    $db->query("ALTER TABLE movies ADD COLUMN IF NOT EXISTS status VARCHAR(50) DEFAULT 'Active' AFTER rating");
    $db->query("ALTER TABLE movies ADD COLUMN IF NOT EXISTS price DECIMAL(10,2) DEFAULT 0.00 AFTER rating");
    $db->query("ALTER TABLE movies ADD COLUMN IF NOT EXISTS usd_price DECIMAL(10,2) DEFAULT 0.00 AFTER price");
    $db->query("ALTER TABLE movies ADD COLUMN IF NOT EXISTS bunny_video_id VARCHAR(100) NULL COMMENT 'Bunny.net Stream GUID'");
    $db->query("ALTER TABLE movies ADD COLUMN IF NOT EXISTS is_free_preview TINYINT(1) DEFAULT 0 COMMENT 'If 1, visible to all users without subscription'");
    $db->query("ALTER TABLE movies ADD COLUMN IF NOT EXISTS is_prebooking TINYINT(1) DEFAULT 0 AFTER is_free_preview");
    $db->query("ALTER TABLE movies ADD COLUMN IF NOT EXISTS prebooking_discount DECIMAL(5,2) DEFAULT 0.00 AFTER is_prebooking");
    $db->query("ALTER TABLE movies ADD COLUMN IF NOT EXISTS prebooking_release_date DATE NULL AFTER prebooking_discount");
    $db->query("ALTER TABLE movies ADD COLUMN IF NOT EXISTS rental_duration_type VARCHAR(20) NULL AFTER prebooking_release_date");
    $db->query("ALTER TABLE movies ADD COLUMN IF NOT EXISTS rental_duration_days INT(11) NULL AFTER rental_duration_type");
    $db->query("ALTER TABLE movies ADD COLUMN IF NOT EXISTS rental_max_views INT(11) NULL AFTER rental_duration_days");
    $db->query("ALTER TABLE movies ADD COLUMN IF NOT EXISTS release_date DATE NULL AFTER release_year");
    $db->query("ALTER TABLE movies ADD COLUMN IF NOT EXISTS plan_id INT(11) NULL AFTER release_date");
} catch (Exception $e) { }

// Handle Form Submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // MOVIE ACTIONS
    if ($action === 'add_movie' || $action === 'edit_movie') {
        $title = trim($_POST['title']);
        $description = trim($_POST['description']);
        $thumbnail_url = trim($_POST['thumbnail_url']);
        $release_year = intval($_POST['release_year']);
        $rating = floatval($_POST['rating']);
        $status = $_POST['status'] ?? 'Active';
        $trailer_url = trim($_POST['trailer_url'] ?? '');

        $movieData = [
            'title' => $title,
            'description' => $description,
            'thumbnail_url' => $thumbnail_url,
            'hero_banner_url' => trim($_POST['hero_banner_url'] ?? ''),
            'trailer_url' => $trailer_url,
            'release_year' => $release_year,
            'release_date' => !empty($_POST['release_date']) ? $_POST['release_date'] : null,
            'rating' => $rating,
            'status' => $status,
            'price' => floatval($_POST['price'] ?? 0),
            'usd_price' => floatval($_POST['usd_price'] ?? 0),
            'bunny_video_id' => trim($_POST['bunny_video_id'] ?? ''),
            'is_free_preview' => isset($_POST['is_free_preview']) ? 1 : 0,
            'is_prebooking' => isset($_POST['is_prebooking']) ? 1 : 0,
            'prebooking_discount' => floatval($_POST['prebooking_discount'] ?? 0),
            'prebooking_release_date' => !empty($_POST['prebooking_release_date']) ? $_POST['prebooking_release_date'] : null,
            'category' => $_POST['category'] ?? 'TSFlix Originals',
            'sub_genre' => $_POST['sub_genre'] ?? null,
            'language' => $_POST['language'] ?? 'Tamil',
            'genre' => $_POST['genre'] ?? null,
            'rental_duration_type' => ($_POST['rental_duration_type'] ?? null) ?: null,
            'rental_duration_days' => isset($_POST['rental_duration_days']) && $_POST['rental_duration_days'] !== '' ? intval($_POST['rental_duration_days']) : null,
            'rental_max_views' => isset($_POST['rental_max_views']) && $_POST['rental_max_views'] !== '' ? intval($_POST['rental_max_views']) : null,
            'plan_id' => isset($_POST['plan_id']) && $_POST['plan_id'] !== '' ? intval($_POST['plan_id']) : null,
        ];

        try {
            if ($action === 'add_movie') {
                $movieData['created_at'] = date('Y-m-d H:i:s');
                $db->insert('movies', $movieData);
                $message = 'Movie added successfully!';
            } else {
                $id = intval($_POST['id']);
                $db->update('movies', $movieData, 'id = :id', ['id' => $id]);
                $message = 'Movie updated successfully!';
            }
        } catch (Exception $e) {
            $error = 'Error saving movie: ' . $e->getMessage();
        }
    } elseif ($action === 'delete_movie') {
        try {
            $id = intval($_POST['id']);
            $db->delete('movies', 'id = :id', ['id' => $id]);
            $message = 'Movie deleted successfully!';
        } catch (Exception $e) {
            $error = 'Error deleting movie: ' . $e->getMessage();
        }
    }

    // PACKAGE ACTIONS
    if ($action === 'add_package' || $action === 'edit_package') {
        $name = trim($_POST['name']);
        $price = floatval($_POST['price']);
        $duration_days = intval($_POST['duration_days']);
        $features = trim($_POST['features']);
        $is_active = isset($_POST['is_active']) ? 1 : 0;

        $packageData = [
            'name' => $name,
            'price' => $price,
            'usd_price' => floatval($_POST['usd_price'] ?? 0),
            'duration_days' => $duration_days,
            'features' => $features,
            'is_active' => $is_active
        ];

        try {
            if ($action === 'add_package') {
                $db->insert('ott_plans', $packageData);
                $message = 'Package added successfully!';
            } else {
                $id = intval($_POST['id']);
                $db->update('ott_plans', $packageData, 'id = :id', ['id' => $id]);
                $message = 'Package updated successfully!';
            }
        } catch (Exception $e) {
            $error = 'Error saving package: ' . $e->getMessage();
        }
    } elseif ($action === 'delete_package') {
        try {
            $id = intval($_POST['id']);
            $db->delete('ott_plans', 'id = :id', ['id' => $id]);
            $message = 'Package deleted successfully!';
        } catch (Exception $e) {
            $error = 'Error deleting package: ' . $e->getMessage();
        }
    } elseif ($action === 'approve_movie') {
        try {
            $id = intval($_POST['id']);
            $db->update('movies', ['status' => 'Active', 'is_active' => 1], 'id = :id', ['id' => $id]);
            $message = 'Movie approved successfully!';
        } catch (Exception $e) {
            $error = 'Error approving movie: ' . $e->getMessage();
        }
    } elseif ($action === 'reject_movie') {
        try {
            $id = intval($_POST['id']);
            $db->update('movies', ['status' => 'Rejected', 'is_active' => 0], 'id = :id', ['id' => $id]);
            $message = 'Movie rejected.';
        } catch (Exception $e) {
            $error = 'Error rejecting movie: ' . $e->getMessage();
        }
    }
}

// Fetch lists
$moviesList = $db->query("SELECT * FROM movies WHERE status != 'Pending' ORDER BY created_at DESC");
$pendingMovies = $db->query("SELECT * FROM movies WHERE status = 'Pending' ORDER BY created_at DESC");
$packagesList = $db->query("SELECT * FROM ott_plans ORDER BY price ASC");

$pendingCount = count($pendingMovies);
$pageTitle = 'TSFlix OTT Settings';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - Admin</title>
    <!-- Fonts & Icons -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['Outfit', 'sans-serif'] },
                    colors: { primary: '#e50914', 'primary-hover': '#f40612', accent: '#8e2de2' }
                }
            }
        }
    </script>
    <style>
        body { background-color: #f3f4f6; }
        .glass-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            box-shadow: 0 10px 30px rgba(0,0,0,0.05);
            border-radius: 16px;
        }
        .gradient-header {
            background: linear-gradient(135deg, #e50914 0%, #8e2de2 100%);
            color: white;
        }
        .nav-tabs .tab.active {
            border-bottom: 3px solid #e50914;
            color: #e50914;
            font-weight: 600;
        }
    </style>
</head>
<body>

    <div class="min-h-screen p-4 md:p-8">
        
        <!-- Header -->
        <div class="max-w-7xl mx-auto mb-8">
            <div class="glass-card gradient-header p-6 flex flex-wrap items-center justify-between gap-4">
                <div class="flex items-center gap-4">
                    <a href="../admin_dashboard.php" class="bg-white/20 hover:bg-white/30 transition px-4 py-2 rounded-full !text-white font-medium">
                        <i class="fas fa-arrow-left mr-2"></i> Dashboard
                    </a>
                    <div>
                        <h1 class="text-3xl font-bold tracking-wide"><i class="fas fa-video mr-2"></i> TSFlix OTT Settings</h1>
                        <p class="text-white/80 mt-1">Manage movies and subscription packages for the TSFlix OTT page.</p>
                    </div>
                </div>
            </div>
        </div>

        <?php if ($message): ?>
            <div class="max-w-7xl mx-auto mb-6 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative" role="alert">
                <span class="block sm:inline"><i class="fas fa-check-circle mr-2"></i><?php echo $message; ?></span>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="max-w-7xl mx-auto mb-6 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative" role="alert">
                <span class="block sm:inline"><i class="fas fa-exclamation-triangle mr-2"></i><?php echo $error; ?></span>
            </div>
        <?php endif; ?>

        <div class="max-w-7xl mx-auto">
            <div class="glass-card overflow-hidden">
                <!-- Tabs -->
                <div class="flex border-b border-gray-200 nav-tabs overflow-x-auto">
                    <button class="tab active flex-1 py-4 px-6 text-center hover:bg-gray-50 focus:outline-none transition whitespace-nowrap" onclick="switchTab('movies')">
                        <i class="fas fa-film mr-2"></i> Manage Movies
                    </button>
                    <button class="tab flex-1 py-4 px-6 text-center text-gray-500 hover:bg-gray-50 focus:outline-none transition whitespace-nowrap" onclick="switchTab('pending')">
                        <i class="fas fa-clock mr-2 text-yellow-500"></i> Pending Approvals <?php if($pendingCount > 0): ?><span class="bg-red-500 text-white text-[10px] px-1.5 py-0.5 rounded-full ml-1"><?php echo $pendingCount; ?></span><?php endif; ?>
                    </button>
                    <button class="tab flex-1 py-4 px-6 text-center text-gray-500 hover:bg-gray-50 focus:outline-none transition whitespace-nowrap" onclick="switchTab('bunny')">
                        <i class="fas fa-cloud-upload-alt mr-2"></i> Bunny.net Sync
                    </button>
                    <button class="tab flex-1 py-4 px-6 text-center text-gray-500 hover:bg-gray-50 focus:outline-none transition whitespace-nowrap" onclick="switchTab('packages')">
                        <i class="fas fa-box-open mr-2"></i> Subscription Packages
                    </button>
                    <button class="tab flex-1 py-4 px-6 text-center text-gray-500 hover:bg-gray-50 focus:outline-none transition whitespace-nowrap" onclick="switchTab('preview')">
                        <i class="fas fa-eye mr-2"></i> Live Preview
                    </button>
                </div>

                <div class="p-6 md:p-8">
                    
                    <!-- PENDING APPROVALS SECTION -->
                    <div id="pending" class="tab-content hidden">
                        <h2 class="text-2xl font-bold text-gray-800 mb-6">Review Publisher Submissions</h2>
                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-collapse">
                                <thead>
                                    <tr class="bg-gray-50 text-gray-600 border-b border-gray-200">
                                        <th class="p-4 font-semibold">Thumbnail</th>
                                        <th class="p-4 font-semibold">Title</th>
                                        <th class="p-4 font-semibold">Publisher ID</th>
                                        <th class="p-4 font-semibold">Details</th>
                                        <th class="p-4 font-semibold text-right">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if(empty($pendingMovies)): ?>
                                        <tr><td colspan="5" class="p-8 text-center text-gray-500">No pending submissions for review.</td></tr>
                                    <?php else: ?>
                                        <?php foreach($pendingMovies as $p): ?>
                                            <tr class="border-b border-gray-100 hover:bg-yellow-50/30 transition">
                                                <td class="p-4">
                                                    <img src="<?php echo htmlspecialchars($p['thumbnail_url']); ?>" alt="Thumbnail" class="w-16 h-20 object-cover rounded-md shadow bg-gray-200" onerror="this.src='https://via.placeholder.com/64x80?text=No+Img'">
                                                </td>
                                                <td class="p-4 font-medium text-gray-800">
                                                    <?php echo htmlspecialchars($p['title']); ?>
                                                </td>
                                                <td class="p-4 text-gray-600">
                                                    ID: <?php echo $p['publisher_id']; ?>
                                                </td>
                                                <td class="p-4 text-sm text-gray-500 max-w-xs">
                                                    <div class="truncate"><?php echo htmlspecialchars($p['description']); ?></div>
                                                    <div class="mt-1 font-mono text-xs text-orange-600"><?php echo htmlspecialchars($p['bunny_video_id'] ?? $p['video_url']); ?></div>
                                                </td>
                                                <td class="p-4 text-right">
                                                    <form method="POST" class="inline">
                                                        <input type="hidden" name="action" value="approve_movie">
                                                        <input type="hidden" name="id" value="<?php echo $p['id']; ?>">
                                                        <button type="submit" class="bg-green-500 hover:bg-green-600 text-white px-4 py-2 rounded-lg text-sm font-bold transition mr-2">
                                                            Approve
                                                        </button>
                                                    </form>
                                                    <form method="POST" class="inline">
                                                        <input type="hidden" name="action" value="reject_movie">
                                                        <input type="hidden" name="id" value="<?php echo $p['id']; ?>">
                                                        <button type="submit" class="bg-red-500 hover:bg-red-600 text-white px-4 py-2 rounded-lg text-sm font-bold transition">
                                                            Reject
                                                        </button>
                                                    </form>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <!-- MOVIES SECTION -->
                    <div id="movies" class="tab-content">
                        <div class="flex justify-between items-center mb-6">
                            <h2 class="text-2xl font-bold text-gray-800">Available Movies</h2>
                            <button onclick="openMovieModal()" class="bg-primary hover:bg-primary-hover text-white px-5 py-2.5 rounded-lg shadow-lg shadow-red-500/30 transition-all font-semibold flex items-center gap-2">
                                <i class="fas fa-plus"></i> Add Movie
                            </button>
                        </div>
                        
                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-collapse">
                                <thead>
                                    <tr class="bg-gray-50 text-gray-600 border-b border-gray-200">
                                        <th class="p-4 font-semibold">Thumbnail</th>
                                        <th class="p-4 font-semibold">Title</th>
                                        <th class="p-4 font-semibold hidden lg:table-cell">Year / Rating</th>
                                        <th class="p-4 font-semibold">Pricing (LKR / USD)</th>
                                        <th class="p-4 font-semibold">
                                            <i class="fas fa-play-circle text-orange-500 mr-1"></i>
                                            Bunny Video ID
                                            <div class="text-xs font-normal text-gray-400">Library: 622673</div>
                                        </th>
                                        <th class="p-4 font-semibold">Status / Type</th>
                                        <th class="p-4 font-semibold text-right">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if(empty($moviesList)): ?>
                                        <tr><td colspan="6" class="p-8 text-center text-gray-500">No movies found. Add one to get started.</td></tr>
                                    <?php else: ?>
                                        <?php foreach($moviesList as $m): ?>
                                            <tr class="border-b border-gray-100 hover:bg-orange-50/30 transition">
                                                <td class="p-4">
                                                    <img src="<?php echo htmlspecialchars($m['thumbnail_url']); ?>" alt="Thumbnail" class="w-16 h-20 object-cover rounded-md shadow bg-gray-200" onerror="this.src='https://via.placeholder.com/64x80?text=No+Img'">
                                                </td>
                                                <td class="p-4 font-medium text-gray-800">
                                                    <?php echo htmlspecialchars($m['title']); ?>
                                                </td>
                                                <td class="p-4 text-gray-600 hidden lg:table-cell">
                                                    <div><?php echo $m['release_year']; ?></div>
                                                    <div class="font-bold text-yellow-500 mt-1"><i class="fas fa-star text-xs"></i> <?php echo $m['rating']; ?></div>
                                                </td>
                                                <td class="p-4">
                                                    <div class="text-sm font-semibold text-gray-800">LKR <?php echo number_format($m['price'] ?? 0, 2); ?></div>
                                                    <div class="text-xs text-blue-600">USD <?php echo number_format($m['usd_price'] ?? 0, 2); ?></div>
                                                </td>
                                                <td class="p-4">
                                                    <!-- Inline Bunny Video ID quick-update form -->
                                                    <form method="POST" class="flex items-center gap-2">
                                                        <input type="hidden" name="action" value="edit_movie">
                                                        <input type="hidden" name="id" value="<?php echo $m['id']; ?>">
                                                        <input type="hidden" name="title" value="<?php echo htmlspecialchars($m['title']); ?>">
                                                        <input type="hidden" name="description" value="<?php echo htmlspecialchars($m['description']); ?>">
                                                        <input type="hidden" name="thumbnail_url" value="<?php echo htmlspecialchars($m['thumbnail_url']); ?>">
                                                        <input type="hidden" name="release_year" value="<?php echo $m['release_year']; ?>">
                                                        <input type="hidden" name="rating" value="<?php echo $m['rating']; ?>">
                                                        <input type="hidden" name="status" value="<?php echo htmlspecialchars($m['status']); ?>">
                                                        <input type="hidden" name="price" value="<?php echo $m['price'] ?? 0; ?>">
                                                        <input type="hidden" name="usd_price" value="<?php echo $m['usd_price'] ?? 0; ?>">
                                                        <input type="hidden" name="category" value="<?php echo htmlspecialchars($m['category'] ?? ''); ?>">
                                                        <input type="hidden" name="sub_genre" value="<?php echo htmlspecialchars($m['sub_genre'] ?? ''); ?>">
                                                        <input type="hidden" name="language" value="<?php echo htmlspecialchars($m['language'] ?? ''); ?>">
                                                        <input type="hidden" name="genre" value="<?php echo htmlspecialchars($m['genre'] ?? ''); ?>">
                                                        <input type="hidden" name="release_date" value="<?php echo htmlspecialchars($m['release_date'] ?? ''); ?>">
                                                        <input type="hidden" name="rental_duration_type" value="<?php echo htmlspecialchars($m['rental_duration_type'] ?? ''); ?>">
                                                        <input type="hidden" name="rental_duration_days" value="<?php echo htmlspecialchars($m['rental_duration_days'] ?? ''); ?>">
                                                        <input type="hidden" name="rental_max_views" value="<?php echo htmlspecialchars($m['rental_max_views'] ?? ''); ?>">
                                                        <input type="hidden" name="plan_id" value="<?php echo htmlspecialchars($m['plan_id'] ?? ''); ?>">
                                                        <?php if(!empty($m['is_free_preview'])): ?>
                                                            <input type="hidden" name="is_free_preview" value="1">
                                                        <?php endif; ?>
                                                        <?php if(!empty($m['is_prebooking'])): ?>
                                                            <input type="hidden" name="is_prebooking" value="1">
                                                            <input type="hidden" name="prebooking_discount" value="<?php echo $m['prebooking_discount'] ?? 0; ?>">
                                                            <input type="hidden" name="prebooking_release_date" value="<?php echo $m['prebooking_release_date'] ?? ''; ?>">
                                                        <?php endif; ?>
                                                        <input type="text" name="bunny_video_id"
                                                               value="<?php echo htmlspecialchars($m['bunny_video_id'] ?? ''); ?>"
                                                               placeholder="Paste Bunny Video GUID..."
                                                               class="flex-1 text-xs font-mono border border-orange-200 rounded-lg p-2 focus:border-orange-400 focus:ring-1 outline-none transition bg-orange-50 min-w-0"
                                                               style="min-width:200px;">
                                                        <button type="submit" title="Save Video ID" class="bg-orange-500 hover:bg-orange-600 text-white px-3 py-2 rounded-lg text-xs font-bold transition whitespace-nowrap">
                                                            <i class="fas fa-save"></i>
                                                        </button>
                                                    </form>
                                                    <?php if(!empty($m['bunny_video_id'])): ?>
                                                        <?php 
                                                            $bunnyInput = trim($m['bunny_video_id']);
                                                            $libId = '662763'; // Default to 662763 based on user's actual library
                                                            $vidId = $bunnyInput;
                                                            
                                                            if (preg_match('/(?:embed|play)\/(\d+)\/([a-zA-Z0-9\-]+)/i', $bunnyInput, $matches)) {
                                                                $libId = $matches[1];
                                                                $vidId = $matches[2];
                                                            } elseif (preg_match('/^(\d+)\/([a-zA-Z0-9\-]+)$/', $bunnyInput, $matches)) {
                                                                $libId = $matches[1];
                                                                $vidId = $matches[2];
                                                            }
                                                            
                                                            $embedUrl = "https://iframe.mediadelivery.net/embed/{$libId}/{$vidId}";
                                                        ?>
                                                        <a href="<?php echo htmlspecialchars($embedUrl); ?>" target="_blank" class="text-xs text-blue-500 hover:underline mt-1 inline-block"><i class="fas fa-external-link-alt mr-1"></i>Preview video</a>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="p-4">
                                                     <?php 
                                                        $statusVal = $m['status'] ?? 'Inactive';
                                                        if(strtolower((string)$statusVal) == 'active'): 
                                                     ?>
                                                         <span class="bg-green-100 text-green-800 text-xs px-3 py-1 rounded-full font-semibold border border-green-200 block w-fit mb-1">Active</span>
                                                     <?php else: ?>
                                                         <span class="bg-red-100 text-red-800 text-xs px-3 py-1 rounded-full font-semibold border border-red-200 block w-fit mb-1"><?php echo htmlspecialchars((string)$statusVal); ?></span>
                                                     <?php endif; ?>
                                                    <?php if(!empty($m['is_free_preview'])): ?>
                                                         <span class="bg-emerald-100 text-emerald-700 text-xs px-3 py-1 rounded-full font-semibold border border-emerald-200 block w-fit mb-1"><i class="fas fa-gift mr-1"></i>FREE</span>
                                                     <?php endif; ?>
                                                     <?php if(!empty($m['is_prebooking'])): ?>
                                                         <span class="bg-purple-100 text-purple-700 text-xs px-3 py-1 rounded-full font-semibold border border-purple-200 block w-fit"><i class="fas fa-calendar-star mr-1"></i>PRE-BOOK</span>
                                                     <?php endif; ?>
                                                </td>
                                                <td class="p-4 text-right">
                                                    <button onclick='editMovie(<?php echo json_encode($m); ?>)' class="text-blue-500 hover:text-blue-700 bg-blue-50 hover:bg-blue-100 w-8 h-8 rounded-full inline-flex items-center justify-center transition mr-2" title="Full Edit">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <form method="POST" class="inline" onsubmit="return confirm('Are you sure you want to delete this movie?');">
                                                        <input type="hidden" name="action" value="delete_movie">
                                                        <input type="hidden" name="id" value="<?php echo $m['id']; ?>">
                                                        <button type="submit" class="text-red-500 hover:text-red-700 bg-red-50 hover:bg-red-100 w-8 h-8 rounded-full inline-flex items-center justify-center transition">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </form>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>


                    <!-- BUNNY.NET SYNC SECTION -->
                    <div id="bunny" class="tab-content hidden">
                        <div class="flex justify-between items-center mb-6 flex-wrap gap-3">
                            <div>
                                <h2 class="text-2xl font-bold text-gray-800"><i class="fas fa-cloud-upload-alt text-orange-500 mr-2"></i>Bunny.net Stream Library</h2>
                                <p class="text-gray-500 text-sm mt-1">Library ID: <code class="bg-orange-50 text-orange-700 px-2 py-0.5 rounded">622673</code> &bull; Click "Import" to add a video as a TSFlix movie.</p>
                            </div>
                            <button onclick="loadBunnyVideos()" id="bunnyRefreshBtn" class="bg-orange-500 hover:bg-orange-600 text-white px-5 py-2.5 rounded-lg font-semibold flex items-center gap-2 transition">
                                <i class="fas fa-sync-alt"></i> Load / Refresh Library
                            </button>
                        </div>
                        <div id="bunnyStatus" class="text-center text-gray-400 py-12 hidden">
                            <i class="fas fa-spinner fa-spin text-4xl mb-3"></i>
                            <p>Fetching your Bunny.net library...</p>
                        </div>
                        <div id="bunnyGrid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                            <!-- Bunny videos will be loaded here -->
                        </div>
                    </div>

                    <!-- PACKAGES SECTION -->
                    <div id="packages" class="tab-content hidden">
                        <div class="flex justify-between items-center mb-6">
                            <h2 class="text-2xl font-bold text-gray-800">Subscription Packages</h2>
                            <button onclick="openPackageModal()" class="bg-accent hover:bg-purple-700 text-white px-5 py-2.5 rounded-lg shadow-lg shadow-purple-500/30 transition-all font-semibold flex items-center gap-2">
                                <i class="fas fa-plus"></i> Add Package
                            </button>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                            <?php if(empty($packagesList)): ?>
                                <div class="col-span-full p-8 text-center text-gray-500 bg-gray-50 rounded-xl border border-dashed border-gray-300">
                                    <i class="fas fa-box-open text-4xl mb-3 text-gray-400"></i>
                                    <p>No subscription packages found. Add your first plan.</p>
                                </div>
                            <?php else: ?>
                                <?php foreach($packagesList as $p): ?>
                                    <div class="bg-white border rounded-2xl overflow-hidden hover:shadow-xl transition flex flex-col <?php echo $p['is_active'] ? 'border-gray-200' : 'border-red-200 opacity-75'; ?>">
                                        <div class="p-6 border-b border-gray-100 bg-gradient-to-br from-gray-50 to-white">
                                            <div class="flex justify-between items-start mb-2">
                                                <h3 class="text-xl font-bold text-gray-800"><?php echo htmlspecialchars($p['name']); ?></h3>
                                                <?php if($p['is_active']): ?>
                                                    <span class="text-xs bg-green-100 text-green-700 px-2 py-1 rounded font-bold">ACTIVE</span>
                                                <?php else: ?>
                                                    <span class="text-xs bg-red-100 text-red-700 px-2 py-1 rounded font-bold">DISABLED</span>
                                                <?php endif; ?>
                                            </div>
                                            <div class="text-3xl font-black text-primary my-1">LKR <?php echo number_format($p['price'], 0); ?></div>
                                            <div class="text-lg font-bold text-blue-600 mb-3">USD <?php echo number_format($p['usd_price'] ?? 0, 2); ?></div>
                                            <div class="text-sm font-semibold text-gray-500"><i class="far fa-clock mr-1"></i> <?php echo $p['duration_days']; ?> Days Access</div>
                                        </div>
                                        <div class="p-6 flex-1 bg-white">
                                            <h4 class="text-sm font-bold text-gray-400 uppercase tracking-wider mb-3">Features Included:</h4>
                                            <ul class="space-y-2 mb-6 text-sm text-gray-600">
                                                <?php 
                                                    $features = explode(',', $p['features'] ?? '');
                                                    foreach($features as $f): 
                                                    if(trim($f) !== ''):
                                                ?>
                                                    <li class="flex items-start"><i class="fas fa-check text-green-500 mt-1 mr-2"></i> <?php echo htmlspecialchars(trim($f)); ?></li>
                                                <?php endif; endforeach; ?>
                                            </ul>
                                        </div>
                                        <div class="p-4 bg-gray-50 border-t border-gray-100 flex gap-2">
                                            <button onclick='editPackage(<?php echo json_encode($p); ?>)' class="flex-1 bg-white border border-gray-300 hover:border-blue-500 hover:text-blue-600 text-gray-700 py-2 rounded-lg font-medium transition">
                                                <i class="fas fa-edit mr-1"></i> Edit
                                            </button>
                                            <form method="POST" class="flex-1" onsubmit="return confirm('Delete this package?');">
                                                <input type="hidden" name="action" value="delete_package">
                                                <input type="hidden" name="id" value="<?php echo $p['id']; ?>">
                                                <button type="submit" class="w-full bg-white border border-gray-300 hover:border-red-500 hover:bg-red-50 hover:text-red-600 text-gray-700 py-2 rounded-lg font-medium transition">
                                                    <i class="fas fa-trash mr-1"></i> Delete
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- PREVIEW SECTION -->
                    <div id="preview" class="tab-content hidden h-full min-h-[600px]">
                        <div class="flex justify-between items-center mb-4">
                            <h2 class="text-2xl font-bold text-gray-800">Live Preview</h2>
                            <a href="../services/tsflix-ott.php" target="_blank" class="text-primary hover:text-primary-hover font-semibold flex items-center gap-1">
                                Open in New Tab <i class="fas fa-external-link-alt ml-1"></i>
                            </a>
                        </div>
                        <div class="border-4 border-gray-800 rounded-xl overflow-hidden shadow-2xl h-[600px] relative">
                            <!-- Safari-like browser bar -->
                            <div class="bg-gray-800 text-gray-400 p-2 flex items-center gap-2 text-xs">
                                <div class="flex gap-1.5 ml-2">
                                    <div class="w-3 h-3 rounded-full bg-red-500"></div>
                                    <div class="w-3 h-3 rounded-full bg-yellow-500"></div>
                                    <div class="w-3 h-3 rounded-full bg-green-500"></div>
                                </div>
                                <div class="bg-gray-700 ml-4 px-3 py-1 rounded text-gray-300 mx-auto w-1/2 text-center text-[10px] overflow-hidden truncate">
                                    /tsf/services/tsflix-ott.php
                                </div>
                            </div>
                            <iframe src="../services/tsflix-ott.php" class="w-full h-full bg-white border-none"></iframe>
                        </div>
                    </div>

                </div>
            </div>
        </div>

    </div>

    <!-- MOVIE MODAL -->
    <div id="movieModal" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-50 hidden flex items-start justify-center p-4 overflow-y-auto opacity-0 transition-opacity duration-300">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-2xl transform scale-95 transition-transform duration-300 my-8" id="movieModalContent">
            <div class="flex justify-between items-center p-6 border-b border-gray-100">
                <h3 class="text-xl font-bold text-gray-800" id="movieModalTitle">Add New Movie</h3>
                <button onclick="closeModal('movieModal')" class="text-gray-400 hover:text-gray-700 bg-gray-100 hover:bg-gray-200 w-8 h-8 rounded-full transition">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form method="POST" class="p-6">
                <input type="hidden" name="action" id="movieAction" value="add_movie">
                <input type="hidden" name="id" id="movieId">
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5 mb-5">
                    <div class="col-span-full">
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Movie Title <span class="text-red-500">*</span></label>
                        <input type="text" name="title" id="movieTitle" required class="w-full rounded-lg border-gray-300 border p-2.5 focus:border-primary focus:ring-1 focus:ring-primary outline-none transition">
                    </div>
                    
                    <div class="col-span-full">
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Description <span class="text-red-500">*</span></label>
                        <textarea name="description" id="movieDescription" required rows="2" class="w-full rounded-lg border-gray-300 border p-2.5 focus:border-primary focus:ring-1 focus:ring-primary outline-none transition"></textarea>
                    </div>

                    <div class="col-span-full">
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Thumbnail URL (Portrait Poster)</label>
                        <input type="url" name="thumbnail_url" id="movieThumbnail" class="w-full rounded-lg border-gray-300 border p-2.5 focus:border-primary focus:ring-1 focus:ring-primary outline-none transition" placeholder="https://example.com/poster.jpg">
                    </div>

                    <div class="col-span-full">
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Homepage Slider Banner URL <span class="text-xs font-normal text-purple-600">(Recommended: 1920×1080 / 16:9 Wide)</span></label>
                        <input type="url" name="hero_banner_url" id="movieHeroBannerUrl" class="w-full rounded-lg border-gray-300 border p-2.5 focus:border-purple-500 focus:ring-1 focus:ring-purple-500 outline-none transition" placeholder="https://example.com/wide-banner.jpg">
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Release Year <span class="text-red-500">*</span></label>
                        <input type="number" name="release_year" id="movieYear" required min="1900" max="2099" class="w-full rounded-lg border-gray-300 border p-2.5 focus:border-primary focus:ring-1 focus:ring-primary outline-none transition">
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Release Date (Exact) <span class="text-xs text-gray-400">(Optional)</span></label>
                        <input type="date" name="release_date" id="movieReleaseDate" class="w-full rounded-lg border-gray-300 border p-2.5 focus:border-primary focus:ring-1 focus:ring-primary outline-none transition">
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Rating (Out of 10) <span class="text-red-500">*</span></label>
                        <input type="number" name="rating" id="movieRating" required step="0.1" min="0" max="10" class="w-full rounded-lg border-gray-300 border p-2.5 focus:border-primary focus:ring-1 focus:ring-primary outline-none transition">
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Price (LKR)</label>
                        <input type="number" name="price" id="moviePrice" step="0.01" min="0" class="w-full rounded-lg border-gray-300 border p-2.5 focus:border-primary focus:ring-1 focus:ring-primary outline-none transition" placeholder="0.00">
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Price (USD)</label>
                        <input type="number" name="usd_price" id="movieUsdPrice" step="0.01" min="0" class="w-full rounded-lg border-gray-300 border p-2.5 focus:border-primary focus:ring-1 focus:ring-primary outline-none transition" placeholder="0.00">
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Status</label>
                        <select name="status" id="movieStatus" class="w-full rounded-lg border-gray-300 border p-2.5 focus:border-primary focus:ring-1 focus:ring-primary outline-none transition bg-white">
                            <option value="Active">Active (Visible)</option>
                            <option value="Inactive">Inactive</option>
                            <option value="Coming Soon">Coming Soon</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Main Category <span class="text-red-500">*</span></label>
                        <select name="category" id="movieCategory" required class="w-full rounded-lg border-gray-300 border p-2.5 focus:border-primary focus:ring-1 focus:ring-primary outline-none transition bg-white">
                            <option value="TSFlix Originals">TSFlix Originals</option>
                            <option value="Independent Cinema">Independent Cinema</option>
                            <option value="Short Films">Short Films</option>
                            <option value="Documentaries & Real-Life Stories">Documentaries & Real-Life Stories</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Genre <span class="text-red-500">*</span></label>
                        <select name="genre" id="movieGenre" required class="w-full rounded-lg border-gray-300 border p-2.5 focus:border-primary focus:ring-1 focus:ring-primary outline-none transition bg-white">
                            <option value="ஈழத்துத் தடம்">ஈழத்துத் தடம்</option>
                            <option value="Action & Thriller">Action & Thriller</option>
                            <option value="Romance / காதல்">Romance / காதல்</option>
                            <option value="Social Drama">Social Drama</option>
                            <option value="Horror / Mystery">Horror / Mystery</option>
                            <option value="Comedy">Comedy</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Sub-Genre / Filter</label>
                        <select name="sub_genre" id="movieSubGenre" class="w-full rounded-lg border-gray-300 border p-2.5 focus:border-primary focus:ring-1 focus:ring-primary outline-none transition bg-white">
                            <optgroup label="Movies">
                                <option value="Full Length">Full Length</option>
                                <option value="Indie Films">Indie Films</option>
                                <option value="Classics">Classics</option>
                            </optgroup>
                            <optgroup label="Series">
                                <option value="Mini-series">Mini-series</option>
                                <option value="Anthology">Anthology</option>
                                <option value="Seasonal">Seasonal</option>
                            </optgroup>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Language <span class="text-red-500">*</span></label>
                        <select name="language" id="movieLanguage" required class="w-full rounded-lg border-gray-300 border p-2.5 focus:border-primary focus:ring-1 focus:ring-primary outline-none transition bg-white">
                            <option value="Tamil">Tamil</option>
                            <option value="Sinhala">Sinhala</option>
                            <option value="English (Subtitled)">English (Subtitled)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Package Selection</label>
                        <select name="plan_id" id="moviePlanId" class="w-full rounded-lg border-gray-300 border p-2.5 focus:border-primary focus:ring-1 focus:ring-primary outline-none transition bg-white">
                            <option value="">No Package (Standalone)</option>
                            <?php foreach($packagesList as $pkg): ?>
                                <option value="<?php echo $pkg['id']; ?>"><?php echo htmlspecialchars($pkg['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-span-full">
                        <label class="block text-sm font-semibold text-gray-700 mb-1"><i class="fas fa-play-circle text-orange-500 mr-1"></i>Bunny.net Video GUID <span class="text-xs font-normal text-gray-400">(Paste the Bunny video ID here for streaming)</span></label>
                        <input type="text" name="bunny_video_id" id="movieBunnyId" class="w-full rounded-lg border-orange-300 border p-2.5 focus:border-orange-400 focus:ring-1 outline-none transition font-mono text-sm" placeholder="e.g. d6a81687-760c-43bc-bde4-af0c3ab0d2b8">
                    </div>

                    <div class="col-span-full">
                        <label class="block text-sm font-semibold text-gray-700 mb-1"><i class="fab fa-youtube text-red-600 mr-1"></i>Trailer URL <span class="text-xs font-normal text-gray-400">(YouTube or Bunny.net iframe link)</span></label>
                        <input type="url" name="trailer_url" id="movieTrailer" class="w-full rounded-lg border-gray-300 border p-2.5 focus:border-primary focus:ring-1 focus:ring-primary outline-none transition" placeholder="https://www.youtube.com/watch?v=... or https://iframe.mediadelivery.net/embed/...">
                    </div>

                    <div class="col-span-full grid grid-cols-1 md:grid-cols-2 gap-4">
                        <label class="flex items-center gap-3 cursor-pointer select-none p-4 rounded-xl bg-green-50 border border-green-200 hover:bg-green-100 transition">
                            <input type="checkbox" name="is_free_preview" id="movieFreePreview" class="w-5 h-5 accent-green-500">
                            <div>
                                <p class="font-semibold text-green-800"><i class="fas fa-gift mr-1"></i> Free Preview Movie</p>
                                <p class="text-xs text-green-600">Visible to all users for free.</p>
                            </div>
                        </label>
                        <label class="flex items-center gap-3 cursor-pointer select-none p-4 rounded-xl bg-purple-50 border border-purple-200 hover:bg-purple-100 transition">
                            <input type="checkbox" name="is_prebooking" id="moviePrebooking" class="w-5 h-5 accent-purple-500">
                            <div>
                                <p class="font-semibold text-purple-800"><i class="fas fa-calendar-star mr-1"></i> Enable Pre-booking</p>
                                <p class="text-xs text-purple-600">Users can pre-order early.</p>
                            </div>
                        </label>
                    </div>

                    <div id="prebookFields" class="col-span-full grid grid-cols-1 md:grid-cols-2 gap-4 bg-gray-50 p-4 rounded-xl border border-gray-200 hidden">
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Pre-booking Discount (%)</label>
                            <input type="number" name="prebooking_discount" id="moviePrebookDiscount" step="0.01" min="0" max="100" class="w-full rounded-lg border-gray-300 border p-2.5 focus:border-purple-500 outline-none transition" placeholder="e.g. 20">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Release Date</label>
                            <input type="date" name="prebooking_release_date" id="moviePrebookDate" class="w-full rounded-lg border-gray-300 border p-2.5 focus:border-purple-500 outline-none transition">
                        </div>
                    </div>

                    <div class="col-span-full border-t border-gray-100 pt-5 mt-2">
                        <label class="block text-sm font-bold text-gray-800 mb-3"><i class="fas fa-history text-blue-500 mr-2"></i>Custom Rental Restrictions (Overrides Global)</label>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 bg-blue-50/50 p-4 rounded-xl border border-blue-100">
                            <div>
                                <label class="block text-xs font-semibold text-gray-600 mb-1">Restriction Type</label>
                                <select name="rental_duration_type" id="movieRentalType" class="w-full rounded-lg border-gray-300 border p-2 text-sm focus:border-blue-500 outline-none transition bg-white">
                                    <option value="">Use Global Settings</option>
                                    <option value="days">Days Only</option>
                                    <option value="views">Times (Views) Only</option>
                                    <option value="both">Whichever comes first (Both)</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-600 mb-1">Custom Days</label>
                                <input type="number" name="rental_duration_days" id="movieRentalDays" min="1" class="w-full rounded-lg border-gray-300 border p-2 text-sm focus:border-blue-500 outline-none transition" placeholder="e.g. 7">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-600 mb-1">Custom Max Views</label>
                                <input type="number" name="rental_max_views" id="movieRentalViews" min="1" class="w-full rounded-lg border-gray-300 border p-2 text-sm focus:border-blue-500 outline-none transition" placeholder="e.g. 3">
                            </div>
                        </div>
                        <p class="text-[10px] text-gray-500 mt-2 px-1">If set to "Use Global Settings", the default values from Dashboard Settings will be used.</p>
                    </div>
                </div>

                <div class="flex justify-end gap-3 mt-8 pt-4 border-t border-gray-100">
                    <button type="button" onclick="closeModal('movieModal')" class="px-5 py-2.5 rounded-lg border border-gray-300 text-gray-700 hover:bg-gray-50 font-medium transition">Cancel</button>
                    <button type="submit" class="px-5 py-2.5 rounded-lg bg-primary hover:bg-primary-hover text-white font-medium transition shadow-lg shadow-red-500/20">Save Movie</button>
                </div>
            </form>
        </div>
    </div>


    <!-- PACKAGE MODAL -->
    <div id="packageModal" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-50 hidden flex items-start justify-center p-4 overflow-y-auto opacity-0 transition-opacity duration-300">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-2xl transform scale-95 transition-transform duration-300 my-8" id="packageModalContent">
            <div class="flex justify-between items-center p-6 border-b border-gray-100 bg-gradient-to-r from-purple-50 to-white rounded-t-2xl">
                <h3 class="text-xl font-bold text-gray-800" id="packageModalTitle">Add Subscription Package</h3>
                <button onclick="closeModal('packageModal')" class="text-gray-400 hover:text-gray-700 bg-white hover:bg-gray-100 border border-gray-200 w-8 h-8 rounded-full transition">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form method="POST" class="p-6">
                <input type="hidden" name="action" id="packageAction" value="add_package">
                <input type="hidden" name="id" id="packageId">
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5 mb-5">
                    <div class="col-span-full md:col-span-1">
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Package Name <span class="text-red-500">*</span></label>
                        <input type="text" name="name" id="packageName" required placeholder="e.g. Premium Plan" class="w-full rounded-lg border-gray-300 border p-2.5 focus:border-accent focus:ring-1 focus:ring-accent outline-none transition">
                    </div>
                    
                    <div class="col-span-full md:col-span-1">
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Price (LKR) <span class="text-red-500">*</span></label>
                        <input type="number" name="price" id="packagePrice" required step="0.01" min="0" class="w-full rounded-lg border-gray-300 border p-2.5 focus:border-accent focus:ring-1 focus:ring-accent outline-none transition">
                    </div>

                    <div class="col-span-full md:col-span-1">
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Price (USD)</label>
                        <input type="number" name="usd_price" id="packageUsdPrice" step="0.01" min="0" class="w-full rounded-lg border-gray-300 border p-2.5 focus:border-accent focus:ring-1 focus:ring-accent outline-none transition">
                    </div>

                    <div class="col-span-full md:col-span-1">
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Duration (Days) <span class="text-red-500">*</span></label>
                        <input type="number" name="duration_days" id="packageDuration" required min="1" class="w-full rounded-lg border-gray-300 border p-2.5 focus:border-accent focus:ring-1 focus:ring-accent outline-none transition">
                    </div>

                    <div class="col-span-full md:col-span-1 flex items-center pt-6">
                        <label class="flex items-center cursor-pointer">
                            <input type="checkbox" name="is_active" id="packageActive" checked class="w-5 h-5 text-accent rounded border-gray-300 focus:ring-accent">
                            <span class="ml-2 font-semibold text-gray-700">Active (Visible to users)</span>
                        </label>
                    </div>

                    <div class="col-span-full">
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Features Included (Comma separated)</label>
                        <textarea name="features" id="packageFeatures" rows="3" placeholder="4K Quality, Multi-device support, No ads..." class="w-full rounded-lg border-gray-300 border p-2.5 focus:border-accent focus:ring-1 focus:ring-accent outline-none transition"></textarea>
                        <p class="text-xs text-gray-500 mt-1">Separate each feature with a comma (,)</p>
                    </div>
                </div>

                <div class="flex justify-end gap-3 mt-8 pt-4 border-t border-gray-100">
                    <button type="button" onclick="closeModal('packageModal')" class="px-5 py-2.5 rounded-lg border border-gray-300 text-gray-700 hover:bg-gray-50 font-medium transition">Cancel</button>
                    <button type="submit" class="px-5 py-2.5 rounded-lg bg-accent hover:bg-purple-700 text-white font-medium transition shadow-lg shadow-purple-500/20">Save Package</button>
                </div>
            </form>
        </div>
    </div>


    <script>
        // Tab functionality
        function switchTab(tabId) {
            // Hide all contents
            document.querySelectorAll('.tab-content').forEach(el => el.classList.add('hidden'));
            // Remove active state from all tabs
            document.querySelectorAll('.tab').forEach(el => {
                el.classList.remove('active', 'text-gray-900', 'font-semibold');
                el.classList.add('text-gray-500');
            });
            
            // Show target content
            document.getElementById(tabId).classList.remove('hidden');
            
            // Add active state to target tab
            const activeTab = document.querySelector(`.tab[onclick="switchTab('${tabId}')"]`);
            if (activeTab) {
                activeTab.classList.remove('text-gray-500');
                activeTab.classList.add('active', 'text-gray-900', 'font-semibold');
            }
        }

        // Modal Functionality
        function openModal(modalId) {
            const modal = document.getElementById(modalId);
            const content = document.getElementById(modalId + 'Content');
            modal.classList.remove('hidden');
            // Trigger reflow
            void modal.offsetWidth;
            modal.classList.remove('opacity-0');
            content.classList.remove('scale-95');
            content.classList.add('scale-100');
        }

        function closeModal(modalId) {
            const modal = document.getElementById(modalId);
            const content = document.getElementById(modalId + 'Content');
            modal.classList.add('opacity-0');
            content.classList.remove('scale-100');
            content.classList.add('scale-95');
            setTimeout(() => {
                modal.classList.add('hidden');
            }, 300);
        }

        // Movie Handlers
        function openMovieModal() {
            document.getElementById('movieAction').value = 'add_movie';
            document.getElementById('movieId').value = '';
            document.getElementById('movieTitle').value = '';
            document.getElementById('movieDescription').value = '';
            document.getElementById('movieThumbnail').value = '';
            document.getElementById('movieHeroBannerUrl').value = '';
            document.getElementById('movieYear').value = new Date().getFullYear();
            document.getElementById('movieReleaseDate').value = '';
            document.getElementById('movieRating').value = '';
            document.getElementById('moviePrice').value = '';
            document.getElementById('movieUsdPrice').value = '';
            document.getElementById('movieStatus').value = 'Active';
            document.getElementById('movieBunnyId').value = '';
            document.getElementById('movieTrailer').value = '';
            document.getElementById('movieFreePreview').checked = false;
            document.getElementById('moviePrebooking').checked = false;
            document.getElementById('moviePrebookDiscount').value = '';
            document.getElementById('moviePrebookDate').value = '';
            document.getElementById('prebookFields').classList.add('hidden');
            
            document.getElementById('movieRentalType').value = '';
            document.getElementById('movieRentalDays').value = '';
            document.getElementById('movieRentalViews').value = '';
            document.getElementById('moviePlanId').value = '';

            document.getElementById('movieModalTitle').innerText = 'Add New Movie';
            openModal('movieModal');
        }

        function editMovie(movie) {
            document.getElementById('movieAction').value = 'edit_movie';
            document.getElementById('movieId').value = movie.id;
            document.getElementById('movieTitle').value = movie.title;
            document.getElementById('movieDescription').value = movie.description;
            document.getElementById('movieThumbnail').value = movie.thumbnail_url || '';
            document.getElementById('movieHeroBannerUrl').value = movie.hero_banner_url || '';
            document.getElementById('movieYear').value = movie.release_year;
            document.getElementById('movieReleaseDate').value = movie.release_date || '';
            document.getElementById('movieRating').value = movie.rating;
            document.getElementById('moviePrice').value = movie.price || '';
            document.getElementById('movieUsdPrice').value = movie.usd_price || '';
            document.getElementById('movieStatus').value = movie.status;
            document.getElementById('movieBunnyId').value = movie.bunny_video_id || '';
            document.getElementById('movieTrailer').value = movie.trailer_url || '';
            document.getElementById('movieFreePreview').checked = movie.is_free_preview == 1;
            document.getElementById('moviePrebooking').checked = movie.is_prebooking == 1;
            document.getElementById('moviePrebookDiscount').value = movie.prebooking_discount || '';
            document.getElementById('moviePrebookDate').value = movie.prebooking_release_date || '';
            
            if(movie.is_prebooking == 1) document.getElementById('prebookFields').classList.remove('hidden');
            else document.getElementById('prebookFields').classList.add('hidden');

            document.getElementById('movieCategory').value = movie.category || 'TSFlix Originals';
            document.getElementById('movieGenre').value = movie.genre || 'Social Drama';
            document.getElementById('movieSubGenre').value = movie.sub_genre || '';
            document.getElementById('movieLanguage').value = movie.language || 'Tamil';

            document.getElementById('movieRentalType').value = movie.rental_duration_type || '';
            document.getElementById('movieRentalDays').value = movie.rental_duration_days || '';
            document.getElementById('movieRentalViews').value = movie.rental_max_views || '';
            document.getElementById('moviePlanId').value = movie.plan_id || '';

            document.getElementById('movieModalTitle').innerText = 'Edit Movie';
            openModal('movieModal');
        }

        // Package Handlers
        function openPackageModal() {
            document.getElementById('packageAction').value = 'add_package';
            document.getElementById('packageId').value = '';
            document.getElementById('packageName').value = '';
            document.getElementById('packagePrice').value = '';
            document.getElementById('packageUsdPrice').value = '';
            document.getElementById('packageDuration').value = '';
            document.getElementById('packageFeatures').value = '';
            document.getElementById('packageActive').checked = true;
            document.getElementById('packageModalTitle').innerText = 'Add Subscription Package';
            openModal('packageModal');
        }

        function editPackage(pkg) {
            document.getElementById('packageAction').value = 'edit_package';
            document.getElementById('packageId').value = pkg.id;
            document.getElementById('packageName').value = pkg.name;
            document.getElementById('packagePrice').value = pkg.price;
            document.getElementById('packageUsdPrice').value = pkg.usd_price || '';
            document.getElementById('packageDuration').value = pkg.duration_days;
            document.getElementById('packageFeatures').value = pkg.features;
            document.getElementById('packageActive').checked = pkg.is_active == 1;
            document.getElementById('packageModalTitle').innerText = 'Edit Package';
            openModal('packageModal');
        }

        // Toggle Pre-booking fields visibility
        document.getElementById('moviePrebooking').addEventListener('change', function() {
            const fields = document.getElementById('prebookFields');
            if(this.checked) fields.classList.remove('hidden');
            else fields.classList.add('hidden');
        });

        // Close modal on outside click
        window.onclick = function(event) {
            if (event.target.id === 'movieModal') closeModal('movieModal');
            if (event.target.id === 'packageModal') closeModal('packageModal');
        }

        // ============ BUNNY.NET SYNC ============
        function loadBunnyVideos() {
            const btn  = document.getElementById('bunnyRefreshBtn');
            const grid = document.getElementById('bunnyGrid');
            const status = document.getElementById('bunnyStatus');

            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Loading...';
            btn.disabled = true;
            status.classList.remove('hidden');
            grid.innerHTML = '';

            fetch('fetch_bunny_videos.php?action=list')
                .then(r => r.json())
                .then(data => {
                    status.classList.add('hidden');
                    btn.innerHTML = '<i class="fas fa-sync-alt"></i> Refresh';
                    btn.disabled = false;

                    if (!data.success) {
                        grid.innerHTML = `<div class="col-span-full text-center text-red-500 py-8"><i class="fas fa-exclamation-circle text-3xl mb-2"></i><p>${data.message}</p></div>`;
                        return;
                    }

                    if (data.videos.length === 0) {
                        grid.innerHTML = '<div class="col-span-full text-center text-gray-400 py-12"><i class="fas fa-film text-5xl mb-3"></i><p>No videos found in your Bunny library.</p></div>';
                        return;
                    }

                    data.videos.forEach(v => {
                        const mins = Math.floor(v.duration / 60);
                        const secs = v.duration % 60;
                        const dur  = `${mins}:${String(secs).padStart(2,'0')}`;
                        let card = document.createElement('div');
                        card.className = 'bg-white border border-gray-200 rounded-2xl overflow-hidden hover:shadow-xl transition group';
                        card.innerHTML = `
                            <div class="relative h-40 bg-gray-900 overflow-hidden">
                                <img src="${v.thumb_url}" alt="${v.title}" class="w-full h-full object-cover opacity-90 group-hover:opacity-100 group-hover:scale-105 transition duration-300" onerror="this.src='https://via.placeholder.com/320x180?text=No+Thumbnail'">
                                <div class="absolute bottom-2 right-2 bg-black/70 text-white text-xs px-2 py-0.5 rounded">${dur}</div>
                            </div>
                            <div class="p-4">
                                <p class="font-bold text-gray-800 truncate" title="${v.title}">${v.title}</p>
                                <p class="text-xs text-gray-400 mt-1 font-mono truncate">${v.guid}</p>
                                <button onclick="importBunnyVideo('${v.guid}', ${JSON.stringify(v.title)}, '${v.thumb_url}')" 
                                        class="mt-3 w-full bg-orange-500 hover:bg-orange-600 text-white text-sm py-2 rounded-lg font-semibold transition">
                                    <i class="fas fa-file-import mr-1"></i> Import to TSFlix
                                </button>
                            </div>`;
                        grid.appendChild(card);
                    });
                })
                .catch(err => {
                    status.classList.add('hidden');
                    btn.innerHTML = '<i class="fas fa-sync-alt"></i> Retry';
                    btn.disabled = false;
                    grid.innerHTML = `<div class="col-span-full text-center text-red-500 py-8"><p>Network error: ${err}</p></div>`;
                });
        }

        function importBunnyVideo(guid, title, thumbUrl) {
            // Pre-fill the Add Movie modal with the Bunny video details
            document.getElementById('movieAction').value    = 'add_movie';
            document.getElementById('movieId').value        = '';
            document.getElementById('movieTitle').value     = title;
            document.getElementById('movieDescription').value = '';
            document.getElementById('movieThumbnail').value = thumbUrl;
            document.getElementById('movieYear').value      = new Date().getFullYear();
            document.getElementById('movieRating').value    = '';
            document.getElementById('movieStatus').value    = 'Active';
            document.getElementById('movieBunnyId').value   = guid;
            document.getElementById('movieFreePreview').checked = false;
            document.getElementById('movieModalTitle').innerText = '🎬 Importing from Bunny.net';

            // Switch to movies tab and open modal
            switchTab('movies');
            openModal('movieModal');
        }
    </script>
</body>
</html>
