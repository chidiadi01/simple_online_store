<?php

require_once __DIR__ . '/bootstrap.php';

// Take whatever comes after "/api/auth" in the URL (works in any subfolder)
$path  = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$pos   = strpos($path, '/api/auth');
$route = $pos === false ? '' : substr($path, $pos + strlen('/api/auth'));
$route = rtrim($route, '/');   // "/login/" -> "/login"

switch ($route) {

    case '/login':
        require_once __DIR__ . '/controllers/LoginController.php';
        break;

    case '/register':
        require_once __DIR__ . '/controllers/RegisterController.php';
        break;

    case '/logout':
        require_once __DIR__ . '/controllers/LogoutController.php';
        break;

    case '/me':
        require_once __DIR__ . '/controllers/MeController.php';
        break;

    case '/google':
    case '/google/callback':
        require_once __DIR__ . '/controllers/GoogleController.php';
        break;

    default:
        // /users and /users/{id}
        if (preg_match('#^/users(?:/([0-9a-f-]{36}))?$#', $route, $m)) {
            $userId = $m[1] ?? null;
            require_once __DIR__ . '/controllers/UsersController.php';
            break;
        }
        json_error('Authentication route not found', 404);
}