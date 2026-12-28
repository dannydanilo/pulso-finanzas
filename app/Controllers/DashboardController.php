<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Response;
use App\Models\Account;
use App\Models\Category;
use App\Models\RecurringRule;
use App\Services\DashboardService;

if (!defined('APP_ROOT')) {
    http_response_code(403);
    exit('Acceso denegado.');
}

final class DashboardController
{
    public function index(): void
    {
        $user = Auth::requireAuth();
        $userId = (int) $user['id'];

        // Procesar reglas recurrentes automáticas al entrar
        $autoPosted = RecurringRule::processAutoDue($userId);
        if ($autoPosted > 0) {
            flash('success', "Se registraron {$autoPosted} movimiento(s) recurrente(s) vencido(s).");
        }

        $ym = (string) ($_GET['mes'] ?? date('Y-m'));
        if (!preg_match('/^\d{4}-\d{2}$/', $ym)) {
            $ym = date('Y-m');
        }

        $data = DashboardService::build($userId, $ym, (string) $user['currency_symbol']);
        $categories = Category::all($userId, null, false);
        $accounts = $data['accounts'];

        Response::view('dashboard/index', [
            'pageTitle' => 'Resumen — ' . month_label_es($ym),
            'activeNav' => 'dashboard',
            'user' => $user,
            'dash' => $data,
            'categories' => $categories,
            'accounts' => $accounts,
        ]);
    }
}
