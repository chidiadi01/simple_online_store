<?php

// Tiny router shared by every module. Load auth/bootstrap.php first (it provides json_error and Auth).

/** The URL path after "/api", e.g. "/products/5". Works in any subfolder. Null if not under /api. */
function api_path()
{
    $path = rtrim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/') . '/';
    $pos  = strpos($path, '/api/');
    if ($pos === false) {
        return null;
    }
    $route = rtrim(substr($path, $pos + 4), '/');
    return $route === '' ? '/' : $route;
}

/**
 * Matches the request against a module's route table and runs the controller file.
 *
 *   'GET /products/{id}'  => 'ProductShow'                     public
 *   'GET /cart'           => ['CartShow', 'auth']              must be logged in
 *   'POST /products'      => ['ProductCreate', 'products.create']   role must allow this permission
 *
 * Controller files live in $dir and receive the URL parts as $params (e.g. $params['id']).
 * Permissions are defined in config.php under 'permissions'.
 */
function route_dispatch($dir, array $routes)
{
    $method  = $_SERVER['REQUEST_METHOD'];
    $path    = api_path() ?? '/';
    $allowed = [];

    foreach ($routes as $pattern => $handler) {
        list($routeMethod, $routePath) = explode(' ', $pattern, 2);

        $regex = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', $routePath) . '$#';
        if (!preg_match($regex, $path, $matches)) {
            continue;
        }
        if ($routeMethod !== $method) {
            $allowed[] = $routeMethod;   // right URL, wrong method
            continue;
        }

        $params     = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
        $handler    = (array) $handler;
        $permission = $handler[1] ?? null;

        if ($permission === 'auth') {
            Auth::require();
        } elseif ($permission !== null) {
            Auth::authorize($permission);
        }

        $file = $dir . '/' . $handler[0] . '.php';
        if (!is_file($file)) {
            json_error('Not implemented yet', 501);
        }

        route_run($file, $params);
        exit;
    }

    if ($allowed) {
        header('Allow: ' . implode(', ', array_unique($allowed)));
        json_error('Method not allowed', 405);
    }

    json_error('Not found', 404);
}

/** Runs a controller file in its own scope, so it only sees $params. */
function route_run($file, $params)
{
    require $file;
}