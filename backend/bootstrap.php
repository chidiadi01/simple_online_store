<?php

// Central bootstrap for the whole store.
// Provides config(), db(), JSON helpers, CORS and the JSON error handler.
// No dependency on the auth module — any module can require this file
// and get database connectivity immediately (plug and play).

// Load environment variables from .env / .env.local before anything else.
require_once __DIR__ . '/dotenv.php';
load_env();

$config = require __DIR__ . '/config.php';

/* ---------- Autoloader: class name = file name (services across all modules) ---------- */

spl_autoload_register(function ($class) {
    foreach (glob(__DIR__ . '/*/services', GLOB_ONLYDIR) as $serviceDir) {
        $file = $serviceDir . '/' . $class . '.php';
        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }
});

/* ---------- Config: config('db.host') ---------- */

function config($key, $default = null)
{
    global $config;
    $value = $config;
    foreach (explode('.', $key) as $part) {
        if (!is_array($value) || !isset($value[$part])) {
            return $default;
        }
        $value = $value[$part];
    }
    return $value;
}

/* ---------- Database (SQLite): db()->prepare(...) ---------- */

function db()
{
    static $pdo = null;
    if ($pdo === null) {
        $path  = config('db.path');
        $isNew = !file_exists($path);

        if ($isNew && !is_dir(dirname($path))) {
            mkdir(dirname($path), 0775, true);
        }

        $pdo = new PDO('sqlite:' . $path, null, null, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);

        $pdo->exec('PRAGMA foreign_keys = ON');    // SQLite ignores foreign keys unless told
        $pdo->exec('PRAGMA journal_mode = WAL');   // readers don't block the writer
        $pdo->exec('PRAGMA busy_timeout = 5000');  // wait instead of failing on a locked file

        if ($isNew) {
            // The database is central (backend/app.sqlite), so load every
            // module's schema so the whole store is ready on first use.
            foreach (glob(__DIR__ . '/*/tables.sql') as $schema) {
                $pdo->exec(file_get_contents($schema));
            }
        }

        // Optional: promote the account named in ADMIN_EMAIL to admin.
        // Remove the variable once the account has the role.
        $adminEmail = getenv('ADMIN_EMAIL');
        if ($adminEmail) {
            try {
                $pdo->prepare("UPDATE users SET role = 'admin' WHERE email = ? AND role <> 'admin'")
                    ->execute([trim($adminEmail)]);
            } catch (Throwable $e) {
                // users table missing or locked; never block the request
            }
        }

        // Seed demo products when the catalogue is empty (prices in kobo).
        try {
            if ((int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn() === 0) {
                $cats = [
                    ['Men',   'men',   'Menswear',   'male'],
                    ['Women', 'women', 'Womenswear', 'female'],
                ];
                $insCat = $pdo->prepare('INSERT OR IGNORE INTO categories (id, name, slug, description, gender) VALUES (?, ?, ?, ?, ?)');
                foreach ($cats as [$n, $slug, $desc, $gender]) {
                    $insCat->execute([uuid4(), $n, $slug, $desc, $gender]);
                }
                $demo = [
                    // [category slug, name, slug, description, price, stock]
                    ['men',   'Classic White T-Shirt', 'mens-classic-white-t-shirt', 'Soft cotton crew-neck tee.',          850000, 40],
                    ['men',   'Denim Jacket',          'mens-denim-jacket',          'Mid-weight denim jacket.',           2500000, 15],
                    ['men',   'Leather Belt',          'mens-leather-belt',          'Genuine leather belt, brass buckle.', 600000, 50],
                    ['women', 'Floral Summer Dress',   'womens-floral-summer-dress', 'Light floral dress, knee length.',   1900000, 20],
                    ['women', 'Canvas Sneakers',       'womens-canvas-sneakers',     'Lightweight everyday sneakers.',     1800000, 25],
                    ['women', 'Ankara Print Tote Bag', 'womens-ankara-tote-bag',     'Handmade tote in Ankara fabric.',    1200000, 30],
                ];
                $catId = $pdo->prepare('SELECT id FROM categories WHERE slug = ?');
                $ins   = $pdo->prepare('INSERT OR IGNORE INTO products (id, category_id, name, slug, description, price, stock) VALUES (?, ?, ?, ?, ?, ?, ?)');
                foreach ($demo as [$cat, $n, $slug, $desc, $price, $stock]) {
                    $catId->execute([$cat]);
                    $ins->execute([uuid4(), $catId->fetchColumn(), $n, $slug, $desc, $price, $stock]);
                }
            }
        } catch (Throwable $e) {
            error_log('seed failed: ' . $e->getMessage());
        }

    }
    return $pdo;
}

/* ---------- JSON in / out ---------- */

function json_response($data, $status = 200)
{
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function json_error($message, $status = 400)
{
    json_response(['error' => $message], $status);
}

function json_input()
{
    $data = json_decode(file_get_contents('php://input'), true);
    return is_array($data) ? $data : [];
}

/* ---------- Small helpers ---------- */

function uuid4()
{
    $b = random_bytes(16);
    $b[6] = chr((ord($b[6]) & 0x0f) | 0x40);
    $b[8] = chr((ord($b[8]) & 0x3f) | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($b), 4));
}

function now_utc($modify = 'now')
{
    return (new DateTime($modify, new DateTimeZone('UTC')))->format('Y-m-d H:i:s');
}

/** The fields of a users row that are safe to send to a client. */
function user_public($u)
{
    return [
        'id'            => $u['id'],
        'email'         => $u['email'],
        'emailVerified' => (bool) $u['email_verified'],
        'firstName'     => $u['first_name'],
        'lastName'      => $u['last_name'],
        'displayName'   => $u['display_name'],
        'avatarUrl'     => $u['avatar_url'],
        'gender'        => $u['gender'] ?? null,
        'role'          => $u['role'],
        'status'        => $u['status'],
        'createdAt'     => $u['created_at'],
        'lastLoginAt'   => $u['last_login_at'],
    ];
}

/* ---------- CORS: only matters if the frontend is on another origin ---------- */

$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if (in_array($origin, config('cors.allowed_origins', []), true)) {
    header("Access-Control-Allow-Origin: $origin");
    header('Access-Control-Allow-Credentials: true');
    header('Access-Control-Allow-Headers: Content-Type');
    header('Access-Control-Allow-Methods: GET, POST, PATCH, DELETE, OPTIONS');
}
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

/* ---------- Errors: always answer with JSON ---------- */

set_exception_handler(function ($e) {
    error_log($e);
    $body = ['error' => 'Internal server error'];
    if (config('env') !== 'production') {
        $body['debug'] = $e->getMessage();
    }
    json_response($body, 500);
});
