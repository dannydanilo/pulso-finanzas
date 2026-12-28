<?php
declare(strict_types=1);

namespace App\Services;

use App\Models\Account;
use App\Models\Budget;
use App\Models\Category;
use App\Models\RecurringRule;
use App\Models\SavingsGoal;
use App\Models\Transaction;

if (!defined('APP_ROOT')) {
    http_response_code(403);
    exit('Acceso denegado.');
}

final class ExportService
{
    public static function streamCsv(int $userId, array $filters, string $currencySymbol): never
    {
        $rows = Transaction::filter($userId, $filters, 10000, 0);
        $filename = 'pulso_movimientos_' . date('Ymd_His') . '.csv';

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: no-store, no-cache');

        $out = fopen('php://output', 'wb');
        // BOM UTF-8 para compatibilidad directa con Excel
        fwrite($out, "\xEF\xBB\xBF");

        fputcsv($out, [
            'Fecha',
            'Tipo',
            'Descripción',
            'Categoría',
            'Cuenta',
            'Cuenta Destino',
            'Monto (' . $currencySymbol . ')',
            'Etiquetas',
            'Notas',
        ]);

        $typeLabels = [
            'income' => 'Ingreso',
            'expense' => 'Egreso',
            'transfer' => 'Transferencia',
        ];

        foreach ($rows as $r) {
            $signed = $r['type'] === 'expense'
                ? '-' . number_format((float) $r['amount'], 2, '.', '')
                : number_format((float) $r['amount'], 2, '.', '');

            fputcsv($out, [
                $r['tx_date'],
                $typeLabels[$r['type']] ?? $r['type'],
                $r['description'],
                $r['category_name'] ?? ($r['type'] === 'transfer' ? 'Transferencia interna' : 'Sin categoría'),
                $r['account_name'],
                $r['transfer_to_account_name'] ?? '',
                $signed,
                $r['tags'] ?? '',
                $r['notes'] ?? '',
            ]);
        }
        fclose($out);
        exit;
    }

    public static function downloadJsonBackup(int $userId): never
    {
        $payload = [
            'app' => 'Pulso',
            'version' => '1.0',
            'exported_at' => date('c'),
            'accounts' => Account::allWithBalance($userId, true),
            'categories' => Category::all($userId, null, true),
            'transactions' => Transaction::filter($userId, [], 50000, 0),
            'budgets' => Budget::forMonth($userId, date('Y-m')),
            'recurring_rules' => RecurringRule::all($userId),
            'savings_goals' => SavingsGoal::all($userId),
        ];

        $filename = 'pulso_respaldo_' . date('Ymd_His') . '.json';
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: no-store, no-cache');
        echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        exit;
    }
}
