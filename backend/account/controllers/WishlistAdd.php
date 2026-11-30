<?php
// POST /api/wishlist   { "productId": "..." }   (permission: auth)

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('Method not allowed', 405);
}

$user = Auth::require();

$input = json_input();
$productId = $input['productId'] ?? null;
if ($productId === null) {
    json_error('productId is required', 422);
}

$stmt = db()->prepare('SELECT id FROM products WHERE id = ? AND active = 1 LIMIT 1');
$stmt->execute([$productId]);
if (!$stmt->fetch()) {
    json_error('Product not found or inactive', 404);
}

try {
    db()->prepare(
        'INSERT INTO wishlist (id, user_id, product_id)
         VALUES (?, ?, ?)'
    )->execute([uuid4(), $user['id'], $productId]);
} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        json_response(['ok' => true, 'already' => true]);
    }
    throw $e;
}

json_response(['ok' => true], 201);
