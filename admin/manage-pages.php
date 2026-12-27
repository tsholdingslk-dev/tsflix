<?php
session_start();
require_once '../config.php';
require_once '../database.php';

$db = new Database();
$error = '';
$message = '';
$pagesList = [];

try {
    // 1. Ensure table exists & Seed data
    $db->execute("CREATE TABLE IF NOT EXISTS `pages` (
      `id` int(11) NOT NULL AUTO_INCREMENT,
      `slug` varchar(100) NOT NULL UNIQUE,
      `title` varchar(255) NOT NULL,
      `content` longtext DEFAULT NULL,
      `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

    $defaultSlugs = ['about', 'privacy', 'terms', 'refund', 'contact', 'submit-movie'];
    foreach ($defaultSlugs as $slug) {
        $exists = $db->selectOne('pages', 'id', 'slug = :slug', ['slug' => $slug]);
        if (!$exists) {
            $title = ucwords(str_replace('-', ' ', $slug));
            if ($slug == 'privacy') $title = "Privacy Policy";
            if ($slug == 'terms') $title = "Terms of Service";
            if ($slug == 'refund') $title = "Refund Policy";
            $db->insert('pages', ['slug' => $slug, 'title' => $title]);
        }
    }

    // 2. Authentication Check
    if (!isset($_SESSION['user_id'])) {
        header('Location: ../login.php');
        exit();
    }

    $user = $db->selectOne("SELECT * FROM users WHERE id = :id", ['id' => $_SESSION['user_id']]);
    if (!$user || $user['role'] !== 'admin') {
        header('Location: ../admin_dashboard.php');
        exit();
    }

    // 3. Handle Form Submissions
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = $_POST['action'] ?? '';
        
        if ($action === 'edit_page') {
            $id = intval($_POST['id']);
            $title = trim($_POST['title']);
            $content = $_POST['content'];
            
            $db->update('pages', [
                'title' => $title,
                'content' => $content
            ], 'id = :id', ['id' => $id]);
            $message = "Page '{$title}' updated successfully!";
        } elseif ($action === 'reset_page') {
            $id = intval($_POST['id']);
            $db->update('pages', ['content' => null], 'id = :id', ['id' => $id]);
            $message = "Page content reset to default.";
        }
    }

    // 4. Fetch all pages
    $pagesList = $db->query("SELECT * FROM pages ORDER BY title ASC");

} catch (Exception $e) {
    // Show a helpful error instead of a 500 page
    $error = "System Error: " . $e->getMessage();
    // If not even the users check passed, we might need a simpler display
}

$pageTitle = 'Manage Website Pages';

$getIcon = function($slug) {
    $icons = [
        'about' => 'fa-info-circle',
        'privacy' => 'fa-shield-halved',
        'terms' => 'fa-file-contract',
        'refund' => 'fa-hand-holding-dollar',
        'contact' => 'fa-envelope',
        'submit-movie' => 'fa-paper-plane'
    ];
    return $icons[$slug] ?? 'fa-file-lines';
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;900&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['Outfit', 'sans-serif'] },
                    colors: { primary: '#3b82f6', dark: '#0f172a' }
                }
            }
        }
    </script>
    <style>
        body { background-color: #f1f5f9; }
        .glass-card { background: rgba(255, 255, 255, 0.9); backdrop-filter: blur(10px); border: 1px solid rgba(255, 255, 255, 0.3); border-radius: 1rem; }
        .gradient-header { background: linear-gradient(135deg, #1e293b 0%, #334155 100%); color: white; }
    </style>
</head>
<body class="min-h-screen text-slate-800">

    <div class="max-w-6xl mx-auto p-4 md:p-8">
        
        <div class="mb-8">
            <div class="glass-card gradient-header p-6 flex flex-wrap items-center justify-between gap-4">
                <div class="flex items-center gap-4">
                    <a href="../admin_dashboard.php" class="bg-white/10 hover:bg-white/20 transition p-3 rounded-xl text-white">
                        <i class="fas fa-arrow-left"></i>
                    </a>
                    <div>
                        <h1 class="text-2xl md:text-3xl font-black"><i class="fas fa-file-lines mr-2 opacity-50"></i> Page Management</h1>
                        <p class="text-white/60 text-sm mt-1">Configure your dynamic website pages.</p>
                    </div>
                </div>
            </div>
        </div>

        <?php if ($error): ?>
            <div class="bg-rose-50 border border-rose-200 text-rose-700 px-6 py-4 rounded-2xl mb-6 flex items-start gap-4 shadow-sm">
                <i class="fas fa-exclamation-triangle text-xl mt-1"></i>
                <div>
                    <h4 class="font-bold">Configuration Issue Detected</h4>
                    <p class="text-sm opacity-90"><?php echo $error; ?></p>
                    <p class="text-xs mt-2 font-mono bg-white/50 p-2 rounded">Check your Database connection in config.php</p>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($message): ?>
            <div class="bg-emerald-50 border border-emerald-200 text-emerald-700 px-4 py-3 rounded-xl mb-6 flex items-center gap-3">
                <i class="fas fa-check-circle"></i> <span><?php echo $message; ?></span>
            </div>
        <?php endif; ?>

        <?php if (!empty($pagesList)): ?>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php foreach ($pagesList as $p): ?>
                <div class="glass-card p-6 flex flex-col h-full hover:shadow-xl transition-shadow">
                    <div class="flex items-start justify-between mb-4">
                        <div class="bg-primary/10 text-primary w-12 h-12 rounded-xl flex items-center justify-center text-xl">
                            <i class="fas <?php echo $getIcon($p['slug']); ?>"></i>
                        </div>
                        <span class="text-[10px] font-bold uppercase tracking-widest text-slate-400 bg-slate-100 px-2 py-1 rounded">
                            /<?php echo htmlspecialchars($p['slug']); ?>.php
                        </span>
                    </div>
                    
                    <h3 class="text-xl font-bold mb-2"><?php echo htmlspecialchars($p['title']); ?></h3>
                    <p class="text-slate-500 text-sm mb-6 flex-grow">
                        Manage the content of the <?php echo htmlspecialchars($p['title']); ?> page.
                        <?php if(empty($p['content'])): ?>
                            <span class="block mt-2 text-amber-600 font-medium italic"><i class="fas fa-magic mr-1"></i> Using code fallback</span>
                        <?php else: ?>
                            <span class="block mt-2 text-emerald-600 font-medium"><i class="fas fa-database mr-1"></i> Using DB content</span>
                        <?php endif; ?>
                    </p>

                    <div class="flex gap-2">
                        <button onclick='openEditModal(<?php echo json_encode($p); ?>)' class="flex-1 bg-slate-800 hover:bg-slate-900 text-white font-bold py-3 rounded-xl transition shadow-lg shadow-slate-900/10">
                            <i class="fas fa-edit mr-2"></i> Edit
                        </button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- Modals and Scripts remain the same but with better styling -->
    <div id="editModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl shadow-2xl w-full max-w-4xl max-h-[90vh] overflow-hidden flex flex-col transition-all duration-300" id="modalContent">
            <div class="p-6 border-b border-slate-100 flex items-center justify-between bg-slate-50">
                <h2 id="modalTitle" class="text-2xl font-black italic">Edit Page</h2>
                <button onclick="closeModal()" class="w-10 h-10 rounded-full border border-slate-200 flex items-center justify-center text-slate-400 hover:text-slate-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form method="POST" class="flex-1 flex flex-col overflow-hidden">
                <input type="hidden" name="action" value="edit_page">
                <input type="hidden" name="id" id="pageId">
                <div class="p-6 flex-1 overflow-y-auto space-y-6">
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">Display Title</label>
                        <input type="text" name="title" id="pageTitleInput" required class="w-full bg-slate-50 border border-slate-200 rounded-2xl px-4 py-3">
                    </div>
                    <div class="flex-1 flex flex-col">
                        <label class="block text-sm font-bold text-slate-700 mb-2">Page Content (HTML)</label>
                        <textarea name="content" id="pageContentInput" class="w-full flex-1 min-h-[400px] bg-slate-50 border border-slate-200 rounded-2xl p-4 font-mono text-xs" placeholder="HTML content here..."></textarea>
                    </div>
                </div>
                <div class="p-6 bg-slate-50 border-t border-slate-100 flex items-center justify-between">
                    <button type="button" onclick="confirmReset()" class="text-rose-500 hover:text-rose-600 font-bold">
                        <i class="fas fa-undo mr-2"></i> Reset
                    </button>
                    <div class="flex gap-3">
                        <button type="button" onclick="closeModal()" class="px-6 py-3 rounded-2xl border border-slate-200 font-bold">Cancel</button>
                        <button type="submit" class="px-8 py-3 rounded-2xl bg-primary hover:bg-primary-hover text-white font-bold shadow-lg shadow-primary/20">Save</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <form id="resetForm" method="POST" class="hidden">
        <input type="hidden" name="action" value="reset_page">
        <input type="hidden" name="id" id="resetId">
    </form>

    <script>
        function openEditModal(page) {
            document.getElementById('pageId').value = page.id;
            document.getElementById('resetId').value = page.id;
            document.getElementById('modalTitle').innerText = 'Edit ' + page.title;
            document.getElementById('pageTitleInput').value = page.title;
            document.getElementById('pageContentInput').value = page.content || '';
            document.getElementById('editModal').classList.remove('hidden');
        }
        function closeModal() { document.getElementById('editModal').classList.add('hidden'); }
        function confirmReset() { if (confirm('Are you sure you want to reset this page?')) document.getElementById('resetForm').submit(); }
    </script>
</body>
</html>
