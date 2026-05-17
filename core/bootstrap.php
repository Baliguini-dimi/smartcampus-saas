<?php
/**
 * SmartCampus — Bootstrap
 * Point d'entrée de l'initialisation de l'application
 */

// ─── Constante racine ─────────────────────────────────────────────────────────
define('ROOT', dirname(__DIR__));
define('START_TIME', microtime(true));

// ─── Chargement .env ──────────────────────────────────────────────────────────
require ROOT . '/core/Env.php';
\Env::load(ROOT);

// ─── Configuration PHP ────────────────────────────────────────────────────────
$isDebug = env('APP_DEBUG', 'false') === 'true';

ini_set('display_errors', $isDebug ? '1' : '0');
ini_set('display_startup_errors', $isDebug ? '1' : '0');
error_reporting($isDebug ? E_ALL : 0);

if (!$isDebug) {
    ini_set('log_errors', '1');
    ini_set('error_log', ROOT . '/storage/logs/errors.log');
}

date_default_timezone_set(env('APP_TIMEZONE', 'Africa/Abidjan'));

// ─── Session sécurisée ────────────────────────────────────────────────────────
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => (int) env('SESSION_LIFETIME', 120) * 60,
        'path'     => '/',
        'secure'   => env('SESSION_SECURE', 'false') === 'true',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// ─── Autoloader PSR-4 simple ──────────────────────────────────────────────────
spl_autoload_register(function (string $class): void {
    // Mapper les namespaces vers les dossiers
    $namespaces = [
        'App\\Controllers\\' => ROOT . '/app/Controllers/',
        'App\\Models\\'      => ROOT . '/app/Models/',
        'App\\Middleware\\'  => ROOT . '/app/Middleware/',
        'App\\Services\\AI\\'      => ROOT . '/app/Services/AI/',
        'App\\Services\\Email\\'   => ROOT . '/app/Services/Email/',
        'App\\Services\\PDF\\'     => ROOT . '/app/Services/PDF/',
        'App\\Services\\Payment\\' => ROOT . '/app/Services/Payment/',
        'App\\Services\\'          => ROOT . '/app/Services/',
    ];

    foreach ($namespaces as $namespace => $dir) {
        if (str_starts_with($class, $namespace)) {
            $relative = substr($class, strlen($namespace));
            $file     = $dir . str_replace('\\', '/', $relative) . '.php';
            if (file_exists($file)) {
                require $file;
                return;
            }
        }
    }

    // Classes core sans namespace
    $coreFile = ROOT . '/core/' . $class . '.php';
    if (file_exists($coreFile)) {
        require $coreFile;
    }
});

// ─── Helpers globaux ──────────────────────────────────────────────────────────
require ROOT . '/core/helpers.php';

// ─── Headers de sécurité ──────────────────────────────────────────────────────
if (!headers_sent()) {
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('X-XSS-Protection: 1; mode=block');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}

// ─── Gestion des erreurs non catchées ─────────────────────────────────────────
set_exception_handler(function (\Throwable $e) use ($isDebug): void {
    http_response_code(500);
    error_log($e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());

    if ($isDebug) {
        echo '<pre style="background:#1a1a2e;color:#e94560;padding:20px;border-radius:8px">';
        echo '<strong>💥 ' . get_class($e) . '</strong>' . "\n";
        echo escape($e->getMessage()) . "\n\n";
        echo escape($e->getTraceAsString());
        echo '</pre>';
    } else {
        require ROOT . '/resources/views/errors/500.php';
    }
});
