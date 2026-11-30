<?php
// POST /api/categories   { "name": "...", "slug": "...", "parentId": "..." }   (permission: categories.manage)

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('Method not allowed', 405);
}

Auth::authorize('categories.manage');

$input = json_input();
$name  = trim($input['name'] ?? '');
$slug  = trim($input['slug'] ?? '');
$parentId = $input['parentId'] ?? null;

if ($name === '' || $slug === '') {
    json_error('Name and slug are required', 422);
}

$allowedGenders = ['unisex', 'male', 'female'];
$gender = $input['gender'] ?? 'unisex';
if (!in_array($gender, $allowedGenders, true)) {
    json_error('Invalid gender', 422);
}

$id = uuid4();
try {
    db()->prepare(
        'INSERT INTO categories (id, name, slug, parent_id, sort_order, gender)
         VALUES (?, ?, ?, ?, ?, ?)'
    )->execute([
        $id,
        $name,
        $slug,
        $parentId ?: null,
        (int) ($input['sortOrder'] ?? 0),
        $gender
    ]);
} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        json_error('A category with this slug already exists', 409);
    }
    throw $e;
}

$stmt = db()->prepare('SELECT * FROM categories WHERE id = ? LIMIT 1');
$stmt->execute([$id]);

json_response(['category' => $stmt->fetch()], 201);
