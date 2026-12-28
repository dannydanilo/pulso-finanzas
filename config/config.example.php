<?php
declare(strict_types=1);

if (!defined('APP_ROOT')) {
    http_response_code(403);
    exit('Acceso denegado.');
}

return [
    'app' => [
        'name' => 'Pulso',
        'env' => 'production', // 'production' | 'local'
        'timezone' => 'America/Caracas',
        'installed_at' => '2026-01-01 00:00:00',
        'app_key' => 'cambia-esta-clave-por-una-aleatoria-de-64-caracteres',
    ],
    'db' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'database' => 'pulso_finanzas',
        'username' => 'root',
        'password' => '',
        'charset' => 'utf8mb4',
    ],
];
