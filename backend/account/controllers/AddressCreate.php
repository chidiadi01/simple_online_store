<?php
// POST /api/addresses   { "label", "name", "line1", "line2", "city", "state", "postalCode", "country", "isDefault" }   (permission: auth)

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('Method not allowed', 405);
}

$user = Auth::require();

$input = json_input();
$line1 = trim($input['line1'] ?? '');
$city  = trim($input['city'] ?? '');
$country = trim($input['country'] ?? '');

if ($line1 === '' || $city === '' || $country === '') {
    json_error('line1, city and country are required', 422);
}

$id = uuid4();

// If this is the default, clear any existing default for this user.
if (!empty($input['isDefault'])) {
    db()->prepare('UPDATE addresses SET is_default = 0 WHERE user_id = ?')
        ->execute([$user['id']]);
}

db()->prepare(
    'INSERT INTO addresses (id, user_id, label, name, line1, line2, city, state, postal_code, country, is_default)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
)->execute([
    $id,
    $user['id'],
    $input['label'] ?? null,
    $input['name'] ?? null,
    $line1,
    $input['line2'] ?? null,
    $city,
    $input['state'] ?? null,
    $input['postalCode'] ?? null,
    $country,
    !empty($input['isDefault']) ? 1 : 0,
]);

$stmt = db()->prepare('SELECT * FROM addresses WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
json_response(['address' => $stmt->fetch()], 201);
