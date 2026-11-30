<?php
// POST /api/products/{id}/images   { "url": "...", "altText": "...", "sortOrder": 0 }   (permission: products.update)

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('Method not allowed', 405);
}

Auth::authorize('products.update');

$productId = $params['id'] ?? null;
if ($productId === null) {
    json_error('Product not found', 404);
}

$stmt = db()->prepare('SELECT id FROM products WHERE id = ? LIMIT 1');
$stmt->execute([$productId]);
if (!$stmt->fetch()) {
    json_error('Product not found', 404);
}

$input = json_input();
$url   = trim($input['url'] ?? '');
if ($url === '') {
    json_error('Image url is required', 422);
}

db()->prepare(
    'INSERT INTO product_images (id, product_id, url, alt_text, sort_order)
     VALUES (?, ?, ?, ?, ?)'
)->execute([
    uuid4(),
    $productId,
    $url,
    $input['altText'] ?? null,
    (int) ($input['sortOrder'] ?? 0),
]);

json_response(['ok' => true], 201);
