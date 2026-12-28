<?php
declare(strict_types=1);

if (PHP_SAPI === 'cli-server') {
    $reqPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    if (preg_match('#^/(app|config|database|storage)(/|$)#i', $reqPath)) {
        http_response_code(403);
        exit('Acceso denegado.');
    }
    $fullPath = __DIR__ . $reqPath;
    if ($reqPath !== '/' && is_file($fullPath)) {
        return false;
    }
}

require_once __DIR__ . '/app/bootstrap.php';

use App\Controllers\AccountController;
use App\Controllers\AuthController;
use App\Controllers\BudgetController;
use App\Controllers\DashboardController;
use App\Controllers\GoalController;
use App\Controllers\RecurringController;
use App\Controllers\ReportController;
use App\Controllers\SettingsController;
use App\Controllers\TransactionController;
use App\Core\Response;

if (!APP_INSTALLED) {
    Response::redirect('/install.php');
}

$route = current_route();
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

$routes = [
    'GET' => [
        '/' => [DashboardController::class, 'index'],
        '/login' => [AuthController::class, 'showLogin'],
        '/movimientos' => [TransactionController::class, 'index'],
        '/cuentas' => [AccountController::class, 'index'],
        '/presupuestos' => [BudgetController::class, 'index'],
        '/recurrentes' => [RecurringController::class, 'index'],
        '/metas' => [GoalController::class, 'index'],
        '/reportes' => [ReportController::class, 'index'],
        '/configuracion' => [SettingsController::class, 'index'],
        '/configuracion/respaldo' => [SettingsController::class, 'backupJson'],
    ],
    'POST' => [
        '/login' => [AuthController::class, 'login'],
        '/logout' => [AuthController::class, 'logout'],
        '/preferencias/tema' => [AuthController::class, 'toggleTheme'],
        '/preferencias/privacidad' => [AuthController::class, 'togglePrivacy'],

        '/movimientos/crear' => [TransactionController::class, 'store'],
        '/movimientos/editar' => [TransactionController::class, 'update'],
        '/movimientos/eliminar' => [TransactionController::class, 'delete'],

        '/cuentas/crear' => [AccountController::class, 'store'],
        '/cuentas/editar' => [AccountController::class, 'update'],
        '/cuentas/eliminar' => [AccountController::class, 'delete'],

        '/presupuestos/guardar' => [BudgetController::class, 'saveBudget'],
        '/categorias/crear' => [BudgetController::class, 'storeCategory'],
        '/categorias/eliminar' => [BudgetController::class, 'deleteCategory'],

        '/recurrentes/crear' => [RecurringController::class, 'store'],
        '/recurrentes/ejecutar' => [RecurringController::class, 'runNow'],
        '/recurrentes/alternar' => [RecurringController::class, 'toggle'],
        '/recurrentes/eliminar' => [RecurringController::class, 'delete'],

        '/metas/crear' => [GoalController::class, 'store'],
        '/metas/abonar' => [GoalController::class, 'contribute'],
        '/metas/eliminar' => [GoalController::class, 'delete'],

        '/configuracion/perfil' => [SettingsController::class, 'updateProfile'],
        '/configuracion/password' => [SettingsController::class, 'updatePassword'],
        '/configuracion/demo' => [SettingsController::class, 'loadDemo'],
        '/configuracion/reiniciar' => [SettingsController::class, 'clearData'],
    ],
];

$handler = $routes[$method][$route] ?? null;

if ($handler === null) {
    http_response_code(404);
    if (Response::wantsJson()) {
        Response::json(['ok' => false, 'error' => 'Ruta no encontrada.'], 404);
    }
    echo '<!doctype html><html lang="es"><head><meta charset="utf-8"><title>404 — Pulso</title></head><body style="font-family:system-ui,sans-serif;padding:3rem;text-align:center;"><h1>404</h1><p>Página no encontrada.</p><a href="' . e(url('/')) . '">Volver al inicio</a></body></html>';
    exit;
}

[$controllerClass, $action] = $handler;
(new $controllerClass())->$action();
