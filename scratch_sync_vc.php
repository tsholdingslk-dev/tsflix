<?php
try {
    $local = new PDO("mysql:host=localhost;dbname=tsflix;charset=utf8mb4", "root", "", [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
} catch (Exception $e) {
    echo "LOCAL_MYSQL_OFF: " . $e->getMessage() . "\n";
    exit(1);
}

$remote = new PDO(
    "mysql:host=metro.proxy.rlwy.net;port=53255;dbname=railway;charset=utf8mb4",
    "root",
    "bwZLSbgfqtUeVwVTUtXIFRTxhQSfeltX",
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

$cards = $local->query("SELECT * FROM virtual_cards")->fetchAll(PDO::FETCH_ASSOC);
echo "LOCAL_CARDS_FOUND: " . count($cards) . "\n";

if (count($cards) === 0) {
    exit(0);
}

// Get remote columns
$colsStmt = $remote->query("SHOW COLUMNS FROM virtual_cards");
$remoteCols = $colsStmt->fetchAll(PDO::FETCH_COLUMN);

$inserted = 0;
foreach ($cards as $card) {
    $filtered = array_intersect_key($card, array_flip($remoteCols));
    $cols = array_keys($filtered);
    $placeholders = array_map(fn($c) => ':' . $c, $cols);
    $sql = "INSERT IGNORE INTO virtual_cards (" . implode(',', $cols) . ") VALUES (" . implode(',', $placeholders) . ")";
    $stmt = $remote->prepare($sql);
    $stmt->execute($filtered);
    if ($stmt->rowCount() > 0) $inserted++;
}
echo "SYNCED_TO_RAILWAY: $inserted\n";
