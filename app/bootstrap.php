<?php
declare(strict_types=1);

if (!defined('APP_ROOT')) {
    define('APP_ROOT', dirname(__DIR__));
}

// Autoloader PSR-4 simple para el namespace App\
spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $relative = substr($class, strlen($prefix));
    $file = APP_ROOT . '/app/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

require_once APP_ROOT . '/app/Core/Helpers.php';

// Cargar configuración si existe
$configFile = APP_ROOT . '/config/config.php';
$isInstalled = is_file($configFile);

if ($isInstalled) {
    $config = require $configFile;
    \App\Core\Config::load($config);
    $tz = \App\Core\Config::get('app.timezone', 'America/Caracas');
    @date_default_timezone_set((string) $tz);
} else {
    @date_default_timezone_set('America/Caracas');
}

// Cabeceras de seguridad básicas
if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}

// Configuración segura de sesiones
if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
        || ((int) ($_SERVER['SERVER_PORT'] ?? 80) === 443);

    $savePath = APP_ROOT . '/storage/sessions';
    if (!is_dir($savePath)) {
        @mkdir($savePath, 0750, true);
    }
    if (is_dir($savePath) && is_writable($savePath)) {
        session_save_path($savePath);
    }

    session_name('pulso_sid');
    session_set_cookie_params([
        'lifetime' => 60 * 60 * 24 * 14, // 14 días
        'path' => base_path() ?: '/',
        'domain' => '',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

define('APP_INSTALLED', $isInstalled);
