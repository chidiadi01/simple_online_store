<?php
// GET /api/products/{id}   -> one product plus its images (public)

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_error('Method not allowed', 405);
}

$productId = $params['id'] ?? null;
if ($productId === null) {
    json_error('Product not found', 404);
}

$stmt = db()->prepare('SELECT * FROM products WHERE id = ? LIMIT 1');
$stmt->execute([$productId]);
$product = $stmt->fetch();
if (!$product) {
    json_error('Product not found', 404);
}

$img = db()->prepare('SELECT * FROM product_images WHERE product_id = ? ORDER BY sort_order ASC, created_at ASC');
$img->execute([$productId]);

json_response([
    'product' => $product,
    'images'  => $img->fetchAll(),
]);
