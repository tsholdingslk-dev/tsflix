<?php
$pdo = new PDO(
    "mysql:host=metro.proxy.rlwy.net;port=53255;dbname=railway;charset=utf8mb4",
    "root",
    "bwZLSbgfqtUeVwVTUtXIFRTxhQSfeltX",
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);
$pdo->exec("ALTER TABLE virtual_cards ADD COLUMN movie_id INT NULL DEFAULT NULL");
echo "VIRTUAL_CARDS_FIXED\n";
