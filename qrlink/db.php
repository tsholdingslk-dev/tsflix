<?php
// db.php
$db_file = __DIR__ . '/database.sqlite';

try {
    $pdo = new PDO("sqlite:" . $db_file);
    // Set errormode to exceptions
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Create cards table if it doesn't exist
    $query = "CREATE TABLE IF NOT EXISTS cards (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        short_id TEXT UNIQUE NOT NULL,
        title TEXT,
        image_path TEXT NOT NULL,
        redirect_url TEXT NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )";
    $pdo->exec($query);

} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}
?>
