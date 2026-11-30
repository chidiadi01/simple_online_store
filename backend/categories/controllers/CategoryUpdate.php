<?php
// PATCH /api/categories/{id}   { "name": "...", "slug": "...", "parentId": "..." }   (permission: categories.manage)

if ($_SERVER['REQUEST_METHOD'] !== 'PATCH') {
    json_error('Method not allowed', 405);
}

Auth::authorize('categories.manage');

$categoryId = $params['id'] ?? null;
if ($categoryId === null) {
    json_error('Category not found', 404);
}

$stmt = db()->prepare('SELECT * FROM categories WHERE id = ? LIMIT 1');
$stmt->execute([$categoryId]);
if (!$stmt->fetch()) {
    json_error('Category not found', 404);
}

$input  = json_input();
$updates = [];
$params = [];

if (isset($input['name'])) {
    $name = trim($input['name']);
    if ($name === '') {
        json_error('Name is required', 422);
    }
    $updates[] = 'name = ?';
    $params[] = $name;
}
if (isset($input['slug'])) {
    $slug = trim($input['slug']);
    if ($slug === '') {
        json_error('Slug is required', 422);
    }
    $updates[] = 'slug = ?';
    $params[] = $slug;
}
if (array_key_exists('parentId', $input)) {
    $parent = $input['parentId'] ?: null;
    if ($parent === $categoryId) {
        json_error('A category cannot be its own parent', 422);
    }
    $updates[] = 'parent_id = ?';
    $values[] = $parent;
}
if (isset($input['sortOrder'])) {
    $updates[] = 'sort_order = ?';
    $params[] = (int) $input['sortOrder'];
}

if (isset($input['gender'])) {
    if (!in_array($input['gender'], ['unisex', 'male', 'female'], true)) {
        json_error('Invalid gender', 422);
    }
    $updates[] = 'gender = ?';
    $params[] = $input['gender'];
}


if (!$updates) {
    json_error('Nothing to update', 422);
}

$updates[] = 'updated_at = datetime(\'now\')';
$params[] = $categoryId;

try {
    db()->prepare('UPDATE categories SET ' . implode(', ', $updates) . ' WHERE id = ?')->execute($params);
} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        json_error('A category with this slug already exists', 409);
    }
    throw $e;
}

$stmt = db()->prepare('SELECT * FROM categories WHERE id = ? LIMIT 1');
$stmt->execute([$categoryId]);
json_response(['category' => $stmt->fetch()]);
