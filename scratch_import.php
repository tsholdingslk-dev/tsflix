<?php
$pdo = new PDO(
    "mysql:host=metro.proxy.rlwy.net;port=53255;dbname=railway;charset=utf8mb4",
    "root",
    "bwZLSbgfqEUeVwWTULXIFRTxhQSfeLLX",
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);
$sql = file_get_contents(__DIR__ . '/tsflix_production_ready.sql');
$pdo->exec($sql);
echo "IMPORT_SUCCESS\n";
