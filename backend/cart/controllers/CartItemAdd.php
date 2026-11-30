<?php
// POST /api/cart/items   { "productId": "...", "quantity": 1 }   (permission: auth)

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('Method not allowed', 405);
}

$user = Auth::require();

$input    = json_input();
$productId = $input['productId'] ?? null;
$quantity  = (int) ($input['quantity'] ?? 1);

if ($productId === null) {
    json_error('productId is required', 422);
}
if ($quantity < 1) {
    json_error('Quantity must be at least 1', 422);
}

$stmt = db()->prepare('SELECT id, stock FROM products WHERE id = ? AND active = 1 LIMIT 1');
$stmt->execute([$productId]);
$product = $stmt->fetch();
if (!$product) {
    json_error('Product not found or inactive', 404);
}
if ((int) $product['stock'] < $quantity) {
    json_error('Not enough stock available', 409);
}

// Upsert: if the item already exists, increase its quantity.
$stmt = db()->prepare('SELECT id, quantity FROM cart_items WHERE user_id = ? AND product_id = ? LIMIT 1');
$stmt->execute([$user['id'], $productId]);
$existing = $stmt->fetch();

if ($existing) {
    $newQty = (int) $existing['quantity'] + $quantity;
    if ((int) $product['stock'] < $newQty) {
        json_error('Not enough stock available', 409);
    }
    db()->prepare('UPDATE cart_items SET quantity = ?, updated_at = datetime(\'now\') WHERE id = ?')
        ->execute([$newQty, $existing['id']]);
    json_response(['ok' => true, 'updated' => true]);
}

db()->prepare(
    'INSERT INTO cart_items (id, user_id, product_id, quantity)
     VALUES (?, ?, ?, ?)'
)->execute([uuid4(), $user['id'], $productId, $quantity]);

json_response(['ok' => true, 'created' => true], 201);
