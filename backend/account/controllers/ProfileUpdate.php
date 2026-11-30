<?php
// PATCH /api/account/profile   { "firstName", "lastName", "displayName", "avatarUrl" }   (permission: auth)

if ($_SERVER['REQUEST_METHOD'] !== 'PATCH') {
    json_error('Method not allowed', 405);
}

$user = Auth::require();

$input = json_input();
$updates = [];
$params = [];

$settable = [
    'firstName'  => 'first_name',
    'lastName'   => 'last_name',
    'displayName'=> 'display_name',
    'avatarUrl'  => 'avatar_url',
    'gender'     => 'gender',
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
    $updates[] = "$column = ?";
    $params[] = $value;
}

if (!$updates) {
    json_error('Nothing to update', 422);
}

$updates[] = 'updated_at = datetime(\'now\')';
$params[] = $user['id'];

db()->prepare('UPDATE users SET ' . implode(', ', $updates) . ' WHERE id = ?')->execute($params);

$stmt = db()->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
$stmt->execute([$user['id']]);
json_response(['user' => user_public($stmt->fetch())]);
