<?php
require_once __DIR__ . '/bootstrap.php';

$pdo = db();

// Drop every table in dependency order (children before parents)
$drops = [
    'payments', 'order_items', 'orders',
    'cart_items', 'reviews', 'product_images', 'wishlist',
    'category_views', 'products', 'categories',
    'addresses', 'sessions', 'auth_identities', 'users',
];
foreach ($drops as $t) {
    try { $pdo->exec("DROP TABLE IF EXISTS $t"); echo "Dropped $t\n"; }
    catch (Exception $e) { echo "Skip $t: {$e->getMessage()}\n"; }
}

// Also drop triggers
$triggers = $pdo->query("SELECT name FROM sqlite_master WHERE type='trigger'")->fetchAll(PDO::FETCH_COLUMN);
foreach ($triggers as $tr) {
    $pdo->exec("DROP TRIGGER IF EXISTS $tr");
    echo "Dropped trigger $tr\n";
}

// Now run every tables.sql in order
$schemas = glob(__DIR__ . '/*/tables.sql');
sort($schemas); // auth first (users table must exist before FKs)
foreach ($schemas as $f) {
    $sql = file_get_contents($f);
    $pdo->exec($sql);
    echo "Applied: " . basename(dirname($f)) . "/tables.sql\n";
}

echo "\nAll tables recreated. Verifying...\n";
$tables = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' ORDER BY name")->fetchAll(PDO::FETCH_COLUMN);
echo implode(', ', $tables) . "\n";
