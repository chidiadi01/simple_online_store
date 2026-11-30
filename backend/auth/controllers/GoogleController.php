<?php

// GET /api/auth/google            -> sends the browser to Google
// GET /api/auth/google/callback   -> Google sends the browser back here

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_error('Method not allowed', 405);
}

if (config('google.client_id') === '' || config('google.client_secret') === '') {
    json_error('Google login is not configured', 503);
}

$stateCookie = 'google_oauth_state';

function google_state_cookie($name, $value, $expires)
{
    setcookie($name, $value, [
        'expires'  => $expires,
        'path'     => '/',
        'secure'   => config('session.secure'),
        'httponly' => true,
        'samesite' => 'Lax',   // must be Lax so it survives the redirect back from Google
    ]);
}

function redirect_to($url)
{
    header('Location: ' . $url);
    exit;
}

function google_fail($reason)
{
    redirect_to(config('frontend_url') . '/login?error=' . $reason);
}

$path       = rtrim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');
$isCallback = substr($path, -9) === '/callback';

/* ================= Step 1: send them to Google ================= */

if (!$isCallback) {
    $state = bin2hex(random_bytes(16));
    google_state_cookie($stateCookie, $state, time() + 600);
    redirect_to(GoogleOAuthService::authUrl($state));
}

/* ================= Step 2: Google sent them back ================= */

if (isset($_GET['error'])) {
    google_fail('google_cancelled');      // e.g. they pressed "Cancel"
}

$state    = $_GET['state'] ?? '';
$expected = $_COOKIE[$stateCookie] ?? '';
google_state_cookie($stateCookie, '', time() - 3600);   // single use

if ($state === '' || $expected === '' || !hash_equals($expected, $state)) {
    google_fail('google_failed');          // forged or expired request
}

$code = $_GET['code'] ?? '';
if ($code === '') {
    google_fail('google_failed');
}

$profile = GoogleOAuthService::profileFromCode($code);
if ($profile === null) {
    google_fail('google_failed');
}

$sub   = $profile['sub'];
$email = strtolower($profile['email']);

/* ---------- Find or create the user ---------- */

// 1. Returning Google user: match on Google's stable id, never on email
$stmt = db()->prepare(
    "SELECT u.* FROM auth_identities i JOIN users u ON u.id = i.user_id
     WHERE i.provider = 'google' AND i.provider_user_id = ? LIMIT 1"
);
$stmt->execute([$sub]);
$user = $stmt->fetch();

if ($user) {
    db()->prepare("UPDATE auth_identities SET last_used_at = ? WHERE provider = 'google' AND provider_user_id = ?")
        ->execute([now_utc(), $sub]);
}

// 2. Not seen before: does an account with this email exist?
if (!$user) {
    $stmt = db()->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user) {
        // Google proved they own this email (verified in the service), so linking is safe.
        // If the local email was never verified, someone else may have registered it
        // with a password they know. Wipe that password and sign out its sessions.
        if (!$user['email_verified']) {
            db()->prepare(
                'UPDATE users SET password_hash = NULL, email_verified = 1, email_verified_at = ? WHERE id = ?'
            )->execute([now_utc(), $user['id']]);
            db()->prepare('UPDATE sessions SET revoked_at = ? WHERE user_id = ? AND revoked_at IS NULL')
                ->execute([now_utc(), $user['id']]);
        }
    }
}

// 3. Brand new person: create the account
if (!$user) {
    $user = [
        'id'     => uuid4(),
        'status' => 'active',
    ];

    try {
        db()->prepare(
            'INSERT INTO users (id, email, email_verified, email_verified_at, first_name, last_name, display_name, avatar_url)
             VALUES (?, ?, 1, ?, ?, ?, ?, ?)'
        )->execute([
            $user['id'],
            $email,
            now_utc(),
            $profile['given_name'] ?? null,
            $profile['family_name'] ?? null,
            $profile['name'] ?? null,
            $profile['picture'] ?? null,
        ]);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            google_fail('google_failed');  // lost a race with another request
        }
        throw $e;
    }
}

// Link Google to the account if it isn't linked yet
$stmt = db()->prepare("SELECT id FROM auth_identities WHERE user_id = ? AND provider = 'google' LIMIT 1");
$stmt->execute([$user['id']]);
if (!$stmt->fetch()) {
    db()->prepare(
        "INSERT INTO auth_identities (id, user_id, provider, provider_user_id, provider_email, last_used_at)
         VALUES (?, ?, 'google', ?, ?, ?)"
    )->execute([uuid4(), $user['id'], $sub, $email, now_utc()]);
}

/* ---------- Sign them in ---------- */

if ($user['status'] !== 'active') {
    google_fail('account_inactive');
}

db()->prepare('UPDATE users SET last_login_at = ?, failed_login_attempts = 0, locked_until = NULL WHERE id = ?')
    ->execute([now_utc(), $user['id']]);

SessionService::create($user['id'], 'google');

redirect_to(config('frontend_url') . '/');