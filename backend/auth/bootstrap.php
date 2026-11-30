<?php

// Auth bootstrap — builds on the central backend/bootstrap.php.
// Requires the central bootstrap first so config(), db(), json helpers,
// CORS and the error handler are available without coupling to auth.

require_once __DIR__ . '/../bootstrap.php';

/* ---------- Autoloader: auth class name = file name ---------- */

spl_autoload_register(function ($class) {
    foreach (['controllers', 'services', 'models', 'middleware'] as $dir) {
        $file = __DIR__ . "/$dir/$class.php";
        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }
});

/* ---------- Session cookie ---------- */

function set_session_cookie($token, $expiresAt)
{
    setcookie(config('session.cookie_name'), $token, [
        'expires'  => $expiresAt,
        'path'     => '/',
        'secure'   => config('session.secure'),
        'httponly' => true,
        'samesite' => config('session.samesite'),
    ]);
}

function clear_session_cookie()
{
    set_session_cookie('', time() - 3600);
}

function session_cookie_token()
{
    return $_COOKIE[config('session.cookie_name')] ?? null;
}