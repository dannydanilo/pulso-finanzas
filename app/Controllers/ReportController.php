<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Response;
use App\Models\Transaction;

if (!defined('APP_ROOT')) {
    http_response_code(403);
    exit('Acceso denegado.');
}

final class ReportController
{
    public function index(): void
    {
        $user = Auth::requireAuth();
        $userId = (int) $user['id'];

        $ym = (string) ($_GET['mes'] ?? date('Y-m'));
        if (!preg_match('/^\d{4}-\d{2}$/', $ym)) {
            $ym = date('Y-m');
        }

        $monthly12 = Transaction::monthlySeries($userId, 12, $ym);
        $expenseByCategory = Transaction::breakdownByCategory($userId, $ym, 'expense');
        $incomeByCategory = Transaction::breakdownByCategory($userId, $ym, 'income');
        $monthTotals = Transaction::monthTotals($userId, $ym);

        $annualIn = array_sum(array_column($monthly12, 'income'));
        $annualOut = array_sum(array_column($monthly12, 'expense'));

        Response::view('reports/index', [
            'pageTitle' => 'Reportes y Tendencias',
            'activeNav' => 'reports',
            'user' => $user,
            'ym' => $ym,
            'monthly12' => $monthly12,
            'expenseByCategory' => $expenseByCategory,
            'incomeByCategory' => $incomeByCategory,
            'monthTotals' => $monthTotals,
            'annualIn' => $annualIn,
            'annualOut' => $annualOut,
        ]);
    }
}
