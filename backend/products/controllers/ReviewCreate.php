<?php
// POST /api/products/{id}/reviews   { "rating": 1..5, "title": "...", "body": "..." }   (permission: auth)

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('Method not allowed', 405);
}

$user = Auth::require();

$productId = $params['id'] ?? null;
if ($productId === null) {
    json_error('Product not found', 404);
}

$stmt = db()->prepare('SELECT id FROM products WHERE id = ? LIMIT 1');
$stmt->execute([$productId]);
if (!$stmt->fetch()) {
    json_error('Product not found', 404);
}

$input  = json_input();
$rating = (int) ($input['rating'] ?? 0);
$title  = trim($input['title'] ?? '');
$body   = trim($input['body'] ?? '');

if ($rating < 1 || $rating > 5) {
    json_error('Rating must be between 1 and 5', 422);
}
if (strlen($title) > 200 || strlen($body) > 2000) {
    json_error('Title or body is too long', 422);
}

try {
    db()->prepare(
        'INSERT INTO reviews (id, product_id, user_id, rating, title, body)
         VALUES (?, ?, ?, ?, ?, ?)'
    )->execute([uuid4(), $productId, $user['id'], $rating, $title ?: null, $body ?: null]);
} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        json_error('You have already reviewed this product', 409);
    }
    throw $e;
}

json_response(['ok' => true], 201);
