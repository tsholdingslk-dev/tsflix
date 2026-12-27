<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

echo "<h2>Debug Admin Dashboard</h2>";
echo "<p>PHP Version: " . phpversion() . "</p>";

echo "<p>Step 1: Loading config.php...</p>";
try {
    require_once 'config.php';
    echo "<p style='color:green'>✓ config.php loaded OK</p>";
} catch (Throwable $e) {
    echo "<p style='color:red'>✗ config.php FAILED: " . $e->getMessage() . "</p>";
    die();
}

echo "<p>Step 2: Loading database.php...</p>";
try {
    require_once 'database.php';
    echo "<p style='color:green'>✓ database.php loaded OK</p>";
} catch (Throwable $e) {
    echo "<p style='color:red'>✗ database.php FAILED: " . $e->getMessage() . "</p>";
    die();
}

echo "<p>Step 3: Creating Database instance...</p>";
try {
    $db = new Database();
    echo "<p style='color:green'>✓ Database instance created OK</p>";
} catch (Throwable $e) {
    echo "<p style='color:red'>✗ Database FAILED: " . $e->getMessage() . "</p>";
    die();
}

echo "<p>Step 4: Testing DB connection...</p>";
try {
    $db->getConnection();
    echo "<p style='color:green'>✓ DB connection OK</p>";
} catch (Throwable $e) {
    echo "<p style='color:red'>✗ DB connection FAILED: " . $e->getMessage() . "</p>";
    die();
}

echo "<p>Step 5: Testing users query...</p>";
try {
    $userCount = $db->selectOne('SELECT COUNT(*) as total FROM users');
    echo "<p style='color:green'>✓ Users count: " . ($userCount['total'] ?? 'NULL') . "</p>";
} catch (Throwable $e) {
    echo "<p style='color:red'>✗ Users query FAILED: " . $e->getMessage() . "</p>";
}

echo "<p>Step 6: Testing movies query...</p>";
try {
    $movieCount = $db->selectOne('SELECT COUNT(*) as total FROM movies');
    echo "<p style='color:green'>✓ Movies count: " . ($movieCount['total'] ?? 'NULL') . "</p>";
} catch (Throwable $e) {
    echo "<p style='color:red'>✗ Movies query FAILED: " . $e->getMessage() . "</p>";
}

echo "<p>Step 7: Testing movie_rentals query...</p>";
try {
    $rentalCount = $db->selectOne('SELECT COUNT(*) as total FROM movie_rentals');
    echo "<p style='color:green'>✓ Rentals count: " . ($rentalCount['total'] ?? 'NULL') . "</p>";
} catch (Throwable $e) {
    echo "<p style='color:red'>✗ movie_rentals query FAILED: " . $e->getMessage() . "</p>";
}

echo "<p>Step 8: Testing transactions query...</p>";
try {
    $totalRevenue = $db->selectOne("SELECT SUM(amount) as total FROM transactions WHERE status = 'success' AND type = 'debit'");
    echo "<p style='color:green'>✓ Revenue: " . ($totalRevenue['total'] ?? 'NULL') . "</p>";
} catch (Throwable $e) {
    echo "<p style='color:red'>✗ Transactions query FAILED: " . $e->getMessage() . "</p>";
}

echo "<p>Step 9: Testing BackupManager...</p>";
try {
    require_once 'includes/BackupManager.php';
    $bm = new BackupManager();
    echo "<p style='color:green'>✓ BackupManager created OK</p>";
    $backups = $bm->listBackups();
    echo "<p style='color:green'>✓ Backups listed: " . count($backups) . " found</p>";
} catch (Throwable $e) {
    echo "<p style='color:red'>✗ BackupManager FAILED: " . $e->getMessage() . "</p>";
}

echo "<p>Step 10: Testing transactions JOIN query...</p>";
try {
    $recentTx = $db->select('transactions t JOIN users u ON t.user_id = u.id', 't.*, u.username', '1=1', [], 't.created_at DESC', '5');
    echo "<p style='color:green'>✓ Recent transactions: " . count($recentTx) . " rows</p>";
} catch (Throwable $e) {
    echo "<p style='color:red'>✗ Transactions JOIN FAILED: " . $e->getMessage() . "</p>";
}

echo "<h3>All steps complete. Check for red ✗ marks above.</h3>";
echo "<p><strong>DELETE THIS FILE AFTER DEBUGGING!</strong></p>";
?>
