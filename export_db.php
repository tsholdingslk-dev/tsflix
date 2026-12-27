<?php
/**
 * Simple database export script.
 * Generates a full SQL dump (schema + data) for the current database.
 * Usage: php export_db.php
 */
require_once 'config.php';

try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";port=" . DB_PORT;
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
} catch (PDOException $e) {
    die('Connection failed: ' . $e->getMessage());
}

$backupFile = __DIR__ . '/tsflix_backup.sql';
$handle = fopen($backupFile, 'w');
if (!$handle) {
    die('Cannot open backup file for writing');
}

// Write header
fwrite($handle, "-- TSFlix database backup generated on " . date('Y-m-d H:i:s') . "\n");

// Get list of tables
$tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
foreach ($tables as $table) {
    // Dump table structure
    $createStmt = $pdo->query("SHOW CREATE TABLE `$table`")->fetch(PDO::FETCH_ASSOC);
    $createSql = $createStmt['Create Table'] . ";\n\n";
    fwrite($handle, "-- Structure for table `$table`\n");
    fwrite($handle, "DROP TABLE IF EXISTS `$table`;\n");
    fwrite($handle, $createSql);

    // Dump table data
    $rows = $pdo->query("SELECT * FROM `$table`")->fetchAll(PDO::FETCH_ASSOC);
    if (count($rows) > 0) {
        fwrite($handle, "-- Data for table `$table`\n");
        foreach ($rows as $row) {
            $cols = array_map(function($col) { return "`$col`"; }, array_keys($row));
            $values = array_map(function($val) use ($pdo) {
                if (is_null($val)) return 'NULL';
                return $pdo->quote($val);
            }, array_values($row));
            $insert = "INSERT INTO `$table` (" . implode(', ', $cols) . ") VALUES (" . implode(', ', $values) . ");\n";
            fwrite($handle, $insert);
        }
        fwrite($handle, "\n");
    }
}

fclose($handle);
echo "Database backup written to $backupFile\n";
?>
