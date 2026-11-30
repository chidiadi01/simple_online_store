<?php

// POST /api/auth/register
// { "email": "...", "password": "...", "firstName": "...", "lastName": "..." }

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('Method not allowed', 405);
}

$input     = json_input();
$email     = strtolower(trim($input['email'] ?? ''));
$password  = $input['password'] ?? '';
$firstName = trim($input['firstName'] ?? '');
$lastName  = trim($input['lastName'] ?? '');
$gender    = $input['gender'] ?? null;

if ($gender !== null && !in_array($gender, ['male', 'female', 'other'], true)) {
    json_error('Gender must be "male", "female" or "other"', 422);
}

/* ---------- Validate ---------- */

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255) {
    json_error('Enter a valid email address', 422);
}

$minLength = config('password.min_length');
if (!is_string($password) || strlen($password) < $minLength) {
    json_error("Password must be at least $minLength characters", 422);
}

// bcrypt silently ignores everything after 72 bytes
if (strlen($password) > 72) {
    json_error('Password must be 72 characters or fewer', 422);
}

if (strlen($firstName) > 100 || strlen($lastName) > 100) {
    json_error('Name is too long', 422);
}

/* ---------- Email must be new ---------- */

$stmt = db()->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
$stmt->execute([$email]);
if ($stmt->fetch()) {
    json_error('An account with this email already exists', 409);
}

/* ---------- Create the user ---------- */

$id          = uuid4();
$displayName = trim("$firstName $lastName") ?: null;

try {
    db()->prepare(
        'INSERT INTO users (id, email, password_hash, first_name, last_name, display_name, gender, password_changed_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    )->execute([
        $id,
        $email,
        password_hash($password, PASSWORD_DEFAULT),
        $firstName ?: null,
        $lastName ?: null,
        $displayName,
        $gender,
        now_utc(),
    ]);
} catch (PDOException $e) {
    // Two requests with the same email at once: the unique index catches the loser
    if ($e->getCode() === '23000') {
        json_error('An account with this email already exists', 409);
    }
    throw $e;
}

/* ---------- Log them in straight away ---------- */

SessionService::create($id, 'password');

json_response([
    'user' => [
        'id'            => $id,
        'email'         => $email,
        'emailVerified' => false,
        'firstName'     => $firstName ?: null,
        'lastName'      => $lastName ?: null,
        'displayName'   => $displayName,
        'avatarUrl'     => null,
        'gender'        => $gender,
        'role'          => 'user',
    ],
], 201);