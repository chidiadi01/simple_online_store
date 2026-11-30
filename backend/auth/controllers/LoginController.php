<?php

// POST /api/auth/login   { "email": "...", "password": "..." }

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('Method not allowed', 405);
}

$input    = json_input();
$email    = strtolower(trim($input['email'] ?? ''));
$password = $input['password'] ?? '';

if ($email === '' || $password === '') {
    json_error('Email and password are required', 400);
}

$stmt = db()->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
$stmt->execute([$email]);
$user = $stmt->fetch();

// Same error for every failure, so attackers can't tell which emails exist
$invalid = 'Invalid email or password';

// No such user (or Google-only account with no password): burn the same time, then fail
if (!$user || $user['password_hash'] === null) {
    password_verify($password, password_hash('dummy', PASSWORD_DEFAULT));
    json_error($invalid, 401);
}

if ($user['status'] !== 'active') {
    json_error('This account is not active', 403);
}

if ($user['locked_until'] !== null && $user['locked_until'] > now_utc()) {
    json_error('Too many failed attempts. Try again later.', 429);
}

if (!password_verify($password, $user['password_hash'])) {
    $attempts = $user['failed_login_attempts'] + 1;
    $lockedUntil = null;

    if ($attempts >= config('password.max_attempts')) {
        $lockedUntil = now_utc('+' . config('password.lock_minutes') . ' minutes');
        $attempts = 0;
    }

    db()->prepare('UPDATE users SET failed_login_attempts = ?, locked_until = ? WHERE id = ?')
        ->execute([$attempts, $lockedUntil, $user['id']]);

    json_error($invalid, 401);
}

// Success: reset counters, upgrade the hash if PHP's default got stronger
$newHash = password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)
    ? password_hash($password, PASSWORD_DEFAULT)
    : $user['password_hash'];

db()->prepare(
    'UPDATE users SET failed_login_attempts = 0, locked_until = NULL,
     last_login_at = ?, password_hash = ? WHERE id = ?'
)->execute([now_utc(), $newHash, $user['id']]);

SessionService::create($user['id'], 'password');

json_response([
    'user' => [
        'id'            => $user['id'],
        'email'         => $user['email'],
        'emailVerified' => (bool) $user['email_verified'],
        'firstName'     => $user['first_name'],
        'lastName'      => $user['last_name'],
        'displayName'   => $user['display_name'],
        'avatarUrl'     => $user['avatar_url'],
        'role'          => $user['role'],
    ],
]);