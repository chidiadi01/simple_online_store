<?php
// DELETE /api/categories/{id}   (permission: categories.manage)

if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
    json_error('Method not allowed', 405);
}

Auth::authorize('categories.manage');

$categoryId = $params['id'] ?? null;
if ($categoryId === null) {
    json_error('Category not found', 404);
}

$stmt = db()->prepare('SELECT id FROM categories WHERE id = ? LIMIT 1');
$stmt->execute([$categoryId]);
if (!$stmt->fetch()) {
    json_error('Category not found', 404);
}

// Refuse to delete a category that still has products, so nothing is orphaned.
$stmt = db()->prepare('SELECT id FROM products WHERE category_id = ? LIMIT 1');
$stmt->execute([$categoryId]);
if ($stmt->fetch()) {
    json_error('Cannot delete a category that still contains products', 409);
}

db()->prepare('DELETE FROM categories WHERE id = ?')->execute([$categoryId]);

json_response(['ok' => true]);
