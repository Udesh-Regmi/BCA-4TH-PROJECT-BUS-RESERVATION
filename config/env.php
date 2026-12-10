<?php
/**
 * Shared configuration loader.
 *
 * Resolution order for a key:
 *   1. Real environment variable (Docker / hosting environment)
 *   2. config/config.local.php (InfinityFree / shared hosting)
 *   3. .env file in the project root (local development)
 *   4. The supplied default value
 *
 * This keeps the same PHP codebase usable on Docker and traditional shared
 * hosting without duplicating business logic.
 */

if (!defined('APP_ROOT')) {
    define('APP_ROOT', dirname(__DIR__));
}

if (!function_exists('app_config_local')) {
    function app_config_local(): array
    {
        static $loaded = null;
        if ($loaded !== null) {
            return $loaded;
        }

        $loaded = [];
        $localFile = __DIR__ . '/config.local.php';
        if (is_file($localFile)) {
            $config = require $localFile;
            if (is_array($config)) {
                $loaded = $config;
            }
        }

        return $loaded;
    }
}

if (!function_exists('app_dotenv')) {
    function app_dotenv(): array
    {
        static $loaded = null;
        if ($loaded !== null) {
            return $loaded;
        }

        $loaded = [];
        $envFile = APP_ROOT . '/.env';
        if (!is_readable($envFile)) {
            return $loaded;
        }

        $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            return $loaded;
        }

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || strpos($line, '#') === 0 || strpos($line, '=') === false) {
                continue;
            }

            [$key, $value] = explode('=', $line, 2);
            $key = trim($key);
            if (stripos($key, 'export ') === 0) {
                $key = trim(substr($key, 7));
            }
            if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $key)) {
                continue;
            }

            $value = trim($value);
            $length = strlen($value);
            if ($length >= 2) {
                $first = $value[0];
                $last = $value[$length - 1];
                if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                    $value = substr($value, 1, -1);
                }
            }

            $loaded[$key] = $value;
        }

        return $loaded;
    }
}

if (!function_exists('app_env')) {
    /**
     * Read a configuration value without ever exposing it to the browser.
     *
     * @param string $key
     * @param mixed  $default
     * @return mixed
     */
    function app_env(string $key, $default = null)
    {
        $value = getenv($key);
        if ($value !== false && $value !== '') {
            return $value;
        }

        $local = app_config_local();
        if (array_key_exists($key, $local) && $local[$key] !== '' && $local[$key] !== null) {
            if (is_bool($local[$key])) {
                return $local[$key] ? '1' : '0';
            }
            return (string) $local[$key];
        }

        $dotenv = app_dotenv();
        if (array_key_exists($key, $dotenv) && $dotenv[$key] !== '') {
            return $dotenv[$key];
        }

        return $default;
    }
}

if (!function_exists('app_base_url')) {
    function app_base_url(): string
    {
        $configured = app_env('APP_BASE_URL');
        if (is_string($configured) && trim($configured) !== '') {
            return rtrim(trim($configured), '/');
        }

        return rtrim(app_detect_base_url(), '/');
    }
}

if (!function_exists('app_detect_base_url')) {
    /**
     * Detect scheme, host, and the application subdirectory.
     * Works when the app is served from a folder such as
     * /BCA-4TH-PROJECT-BUS-RESERVATION on InfinityFree.
     */
    function app_detect_base_url(): string
    {
        if (PHP_SAPI === 'cli' && empty($_SERVER['HTTP_HOST'])) {
            return 'http://localhost';
        }

        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443)
            || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https');

        $scheme = $isHttps ? 'https' : 'http';

        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $host = preg_replace('/[^A-Za-z0-9\.\-:\[\]]/', '', (string) $host);
        if ($host === '') {
            $host = 'localhost';
        }

        $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
        $basePath = '';

        if (preg_match('#^(.*?)/(?:pages|controllers|api|middleware|algorithm|UI)(?:/|$)#i', $script, $matches)) {
            $basePath = $matches[1];
        } elseif (preg_match('#^(.*)/[^/]+\.php$#', $script, $matches)) {
            $basePath = $matches[1];
        }

        $basePath = rtrim($basePath, '/');
        if ($basePath === '/' || $basePath === '.') {
            $basePath = '';
        }

        return $scheme . '://' . $host . $basePath;
    }
}

if (!function_exists('app_log_dir')) {
    function app_log_dir(): string
    {
        $directory = app_env('LOG_DIR');
        if (!is_string($directory) || trim($directory) === '') {
            $directory = APP_ROOT . '/logs';
        } elseif (!preg_match('#^(/|[A-Za-z]:[\\\\/]|\\\\\\\\)#', $directory)) {
            $directory = APP_ROOT . '/' . ltrim($directory, '/\\');
        }

        $directory = rtrim($directory, '/\\');
        if (!is_dir($directory)) {
            @mkdir($directory, 0775, true);
        }

        if (is_dir($directory) && is_writable($directory)) {
            return $directory;
        }

        return rtrim(sys_get_temp_dir(), '/\\');
    }
}

if (!function_exists('app_log_path')) {
    function app_log_path(string $filename): string
    {
        return app_log_dir() . '/' . basename($filename);
    }
}

if (!function_exists('app_bootstrap')) {
    function app_bootstrap(): void
    {
        static $bootstrapped = false;
        if ($bootstrapped) {
            return;
        }
        $bootstrapped = true;

        $environment = strtolower((string) app_env('APP_ENV', 'production'));
        if ($environment === '') {
            $environment = 'production';
        }
        if (!defined('APP_ENV')) {
            define('APP_ENV', $environment);
        }

        $debug = filter_var(app_env('APP_DEBUG', '0'), FILTER_VALIDATE_BOOLEAN);
        $showErrors = ($environment !== 'production') || $debug;

        error_reporting(E_ALL);
        @ini_set('display_errors', $showErrors ? '1' : '0');
        @ini_set('display_startup_errors', $showErrors ? '1' : '0');
        @ini_set('log_errors', '1');

        $logDir = app_log_dir();
        if (is_dir($logDir) && is_writable($logDir)) {
            @ini_set('error_log', $logDir . '/php_errors.log');
        }
    }
}

app_bootstrap();
