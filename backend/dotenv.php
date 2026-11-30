<?php

// ============================================================================
// Minimal dotenv loader (no dependencies).
// Reads backend/.env and optional backend/.env.local and sets environment
// variables via putenv() / $_ENV / $_SERVER so getenv() works.
// Call load_env() once at the very start of the request (before config()).
// ============================================================================

if (!function_exists('load_env')) {
    function load_env($paths = null)
    {
        if ($paths === null) {
            $paths = [
                __DIR__ . '/.env.local',   // overrides (never commit)
                __DIR__ . '/.env',         // defaults
            ];
        }

        foreach ($paths as $path) {
            if (!is_file($path)) {
                continue;
            }

            $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            foreach ($lines as $raw) {
                $line = trim($raw);

                // Skip comments and blank lines
                if ($line === '' || str_starts_with($line, '#')) {
                    continue;
                }

                // Must contain an equals sign
                if (strpos($line, '=') === false) {
                    continue;
                }

                // Split on the first '=' only (values may contain '=')
                list($key, $value) = explode('=', $line, 2);

                $key = trim($key);
                $value = trim($value);

                // Skip empty keys
                if ($key === '') {
                    continue;
                }

                // Remove surrounding quotes (single or double)
                if (strlen($value) >= 2) {
                    $first = $value[0];
                    $last  = $value[strlen($value) - 1];
                    if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                        $value = substr($value, 1, -1);
                    }
                }

                // Expand ${VAR} and $VAR references from already-loaded env
                $value = expand_env_vars($value);

                putenv("$key=$value");
                $_ENV[$key]  = $value;
                $_SERVER[$key] = $value;
            }
        }
    }

    function expand_env_vars($value)
    {
        return preg_replace_callback('/\$\{?([a-zA-Z_][a-zA-Z0-9_]*)\}?/', function ($m) {
            return getenv($m[1]) !== false ? getenv($m[1]) : $m[0];
        }, $value);
    }
}
