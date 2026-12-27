<?php
require_once 'config.php';
require_once 'database.php';
$db = new Database();
$p = $db->selectOne('pages', '*', 'slug = :slug', ['slug' => 'about']);
echo "DATABASE CONTENT STATUS:\n";
if (!$p) {
    echo "Row not found!";
} else {
    echo "Slug: " . $p['slug'] . "\n";
    echo "Content Length: " . strlen($p['content']) . " characters\n";
    echo "First 200 chars:\n" . substr($p['content'] ?? '', 0, 200) . "...\n";
}
