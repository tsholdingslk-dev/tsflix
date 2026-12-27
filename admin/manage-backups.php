<?php
session_start();
require_once '../config.php';
require_once '../database.php';
require_once '../includes/BackupManager.php';

// Auth check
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

$backupManager = new BackupManager();
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'create':
                if ($backupManager->createBackup()) {
                    $message = "Backup created successfully.";
                } else {
                    $error = "Failed to create backup.";
                }
                break;
            case 'restore':
                $filename = $_POST['filename'] ?? '';
                if ($filename && $backupManager->restoreBackup($filename)) {
                    $message = "Database restored successfully from $filename.";
                } else {
                    $error = "Failed to restore database from $filename.";
                }
                break;
            case 'delete':
                $filename = $_POST['filename'] ?? '';
                if ($filename && $backupManager->deleteBackup($filename)) {
                    $message = "Backup $filename deleted successfully.";
                } else {
                    $error = "Failed to delete backup $filename.";
                }
                break;
            case 'download':
                $filename = $_POST['filename'] ?? '';
                $filepath = '../backups/' . basename($filename);
                if (file_exists($filepath)) {
                    header('Content-Description: File Transfer');
                    header('Content-Type: application/octet-stream');
                    header('Content-Disposition: attachment; filename="'.basename($filepath).'"');
                    header('Expires: 0');
                    header('Cache-Control: must-revalidate');
                    header('Pragma: public');
                    header('Content-Length: ' . filesize($filepath));
                    readfile($filepath);
                    exit;
                } else {
                    $error = "File not found.";
                }
                break;
        }
    }
}

$backups = $backupManager->listBackups();

// Format bytes
function formatBytes($bytes, $precision = 2) { 
    $units = array('B', 'KB', 'MB', 'GB', 'TB'); 

    $bytes = max($bytes, 0); 
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024)); 
    $pow = min($pow, count($units) - 1); 

    $bytes /= pow(1024, $pow); 

    return round($bytes, $precision) . ' ' . $units[$pow]; 
} 
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Backups - TSFlix Admin</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700;900&display=swap');
        body { font-family: 'Outfit', sans-serif; background: #f9fafb; color: #1f2937; }
        .card-shadow { box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.05), 0 8px 10px -6px rgba(0, 0, 0, 0.05); }
    </style>
</head>
<body class="p-8">

    <div class="max-w-6xl mx-auto">
        <div class="flex items-center justify-between mb-8">
            <div>
                <h1 class="text-3xl font-black text-gray-900">System <span class="text-indigo-600">Backups</span></h1>
                <p class="text-gray-500 font-medium">Manage and restore database snapshots.</p>
            </div>
            <a href="../admin_dashboard.php" class="px-6 py-2 bg-gray-200 hover:bg-gray-300 rounded-xl font-bold text-gray-700 transition">
                <i class="fas fa-arrow-left mr-2"></i> Dashboard
            </a>
        </div>

        <?php if ($message): ?>
            <div class="bg-green-100 border border-green-200 text-green-700 px-6 py-4 rounded-2xl mb-8 flex items-center gap-3 font-bold">
                <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="bg-red-100 border border-red-200 text-red-700 px-6 py-4 rounded-2xl mb-8 flex items-center gap-3 font-bold">
                <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <div class="bg-white p-8 rounded-3xl card-shadow border border-gray-100 mb-8 flex justify-between items-center">
            <div>
                <h2 class="text-xl font-bold mb-2">Automated Backups</h2>
                <p class="text-gray-500 text-sm">The system automatically creates a daily backup snapshot upon the first admin login of the day.</p>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="create">
                <button type="submit" class="px-6 py-3 bg-indigo-600 text-white rounded-xl font-bold hover:bg-indigo-700 transition shadow-lg flex items-center gap-2">
                    <i class="fas fa-plus-circle"></i> Create Manual Backup
                </button>
            </form>
        </div>

        <div class="bg-white rounded-3xl card-shadow border border-gray-100 overflow-hidden">
            <div class="p-8 border-b border-gray-100">
                <h2 class="text-xl font-bold flex items-center gap-2">
                    <i class="fas fa-database text-indigo-600"></i> Available Backups
                </h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead class="bg-gray-50 text-gray-400 text-xs font-black uppercase tracking-widest">
                        <tr>
                            <th class="px-8 py-4">Filename</th>
                            <th class="px-8 py-4">Date & Time</th>
                            <th class="px-8 py-4">Size</th>
                            <th class="px-8 py-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <?php if (empty($backups)): ?>
                            <tr>
                                <td colspan="4" class="px-8 py-10 text-center text-gray-400 font-bold italic">
                                    No backups found. Create one to get started.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($backups as $b): ?>
                                <tr class="hover:bg-gray-50 transition">
                                    <td class="px-8 py-5">
                                        <div class="font-bold text-gray-700 font-mono text-sm">
                                            <i class="fas fa-file-code text-indigo-400 mr-2"></i><?php echo htmlspecialchars($b['filename']); ?>
                                        </div>
                                    </td>
                                    <td class="px-8 py-5">
                                        <span class="text-sm font-medium text-gray-600"><?php echo date('M d, Y h:i A', $b['created_at']); ?></span>
                                    </td>
                                    <td class="px-8 py-5">
                                        <span class="px-3 py-1 bg-gray-100 text-gray-600 rounded-lg text-xs font-bold"><?php echo formatBytes($b['size']); ?></span>
                                    </td>
                                    <td class="px-8 py-5 text-right space-x-2">
                                        <form method="POST" class="inline-block">
                                            <input type="hidden" name="action" value="download">
                                            <input type="hidden" name="filename" value="<?php echo htmlspecialchars($b['filename']); ?>">
                                            <button type="submit" class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center hover:bg-blue-600 hover:text-white transition shadow-sm" title="Download">
                                                <i class="fas fa-download"></i>
                                            </button>
                                        </form>

                                        <form method="POST" class="inline-block" onsubmit="return confirm('Are you sure you want to restore this backup? This will overwrite your current database.');">
                                            <input type="hidden" name="action" value="restore">
                                            <input type="hidden" name="filename" value="<?php echo htmlspecialchars($b['filename']); ?>">
                                            <button type="submit" class="w-8 h-8 rounded-lg bg-yellow-50 text-yellow-600 flex items-center justify-center hover:bg-yellow-600 hover:text-white transition shadow-sm" title="Restore">
                                                <i class="fas fa-history"></i>
                                            </button>
                                        </form>

                                        <form method="POST" class="inline-block" onsubmit="return confirm('Are you sure you want to permanently delete this backup?');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="filename" value="<?php echo htmlspecialchars($b['filename']); ?>">
                                            <button type="submit" class="w-8 h-8 rounded-lg bg-red-50 text-red-500 flex items-center justify-center hover:bg-red-500 hover:text-white transition shadow-sm" title="Delete">
                                                <i class="fas fa-trash-alt"></i>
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
    </div>

</body>
</html>
