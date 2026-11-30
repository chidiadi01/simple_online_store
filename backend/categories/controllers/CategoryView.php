<?php
// POST /api/categories/{id}/view   -> record that the logged-in user viewed a category   (permission: auth)

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('Method not allowed', 405);
}

$user = Auth::require();

$categoryId = $params['id'] ?? null;
if ($categoryId === null) {
    json_error('Category not found', 404);
}

$stmt = db()->prepare('SELECT id FROM categories WHERE id = ? LIMIT 1');
$stmt->execute([$categoryId]);
if (!$stmt->fetch()) {
    json_error('Category not found', 404);
}

CategoryRankingService::recordView($user['id'], $categoryId);

json_response(['ok' => true]);
