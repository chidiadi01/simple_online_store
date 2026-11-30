<?php
// PATCH /api/addresses/{id}   (permission: auth)

if ($_SERVER['REQUEST_METHOD'] !== 'PATCH') {
    json_error('Method not allowed', 405);
}

$user = Auth::require();

$addressId = $params['id'] ?? null;
if ($addressId === null) {
    json_error('Address not found', 404);
}

$stmt = db()->prepare('SELECT id FROM addresses WHERE id = ? AND user_id = ? LIMIT 1');
$stmt->execute([$addressId, $user['id']]);
if (!$stmt->fetch()) {
    json_error('Address not found', 404);
}

$input = json_input();
$updates = [];
$params = [];

$settable = [
    'label'       => 'label',
    'name'        => 'name',
    'line1'       => 'line1',
    'line2'       => 'line2',
    'city'        => 'city',
    'state'       => 'state',
    'postalCode'  => 'postal_code',
    'country'     => 'country',
    'isDefault'   => 'is_default',
];
foreach ($settable as $camel => $column) {
    if (!isset($input[$camel])) {
        continue;
    }
    $value = $input[$camel];
    if (is_string($value)) {
        $value = trim($value);
        if ($value === '') {
            $value = null;
        }
    }
    if ($column === 'is_default') {
        $value = (int) $value;
        if ($value) {
            db()->prepare('UPDATE addresses SET is_default = 0 WHERE user_id = ?')
                ->execute([$user['id']]);
        }
    }
    $updates[] = "$column = ?";
    $params[] = $value;
}

if (!$updates) {
    json_error('Nothing to update', 422);
}

$updates[] = 'updated_at = datetime(\'now\')';
$params[] = $addressId;

db()->prepare('UPDATE addresses SET ' . implode(', ', $updates) . ' WHERE id = ?')->execute($params);

$stmt = db()->prepare('SELECT * FROM addresses WHERE id = ? LIMIT 1');
$stmt->execute([$addressId]);
json_response(['address' => $stmt->fetch()]);
