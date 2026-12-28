<?php
declare(strict_types=1);

namespace App\Services;

use App\Models\Account;
use App\Models\Budget;
use App\Models\RecurringRule;
use App\Models\SavingsGoal;
use App\Models\Transaction;

if (!defined('APP_ROOT')) {
    http_response_code(403);
    exit('Acceso denegado.');
}

final class DashboardService
{
    public static function build(int $userId, string $ym, string $currencySymbol): array
    {
        $current = Transaction::monthTotals($userId, $ym);
        $prevYm = (new \DateTimeImmutable($ym . '-01'))->modify('-1 month')->format('Y-m');
        $previous = Transaction::monthTotals($userId, $prevYm);

        $accounts = Account::allWithBalance($userId, false);
        $netWorth = 0.0;
        foreach ($accounts as $acc) {
            if ((int) $acc['include_in_net_worth'] === 1) {
                $netWorth += (float) $acc['current_balance'];
            }
        }

        // Cálculo de ritmo diario y proyección del mes
        $isCurrentMonth = ($ym === date('Y-m'));
        $daysInMonth = (int) date('t', strtotime($ym . '-01'));
        $elapsedDays = $isCurrentMonth ? max(1, (int) date('j')) : $daysInMonth;
        $dailyBurn = $current['expense'] > 0 ? round($current['expense'] / $elapsedDays, 2) : 0.0;
        $projectedExpense = $isCurrentMonth ? round($dailyBurn * $daysInMonth, 2) : $current['expense'];

        $budgets = Budget::forMonth($userId, $ym);
        $activeBudgets = array_values(array_filter($budgets, fn($b) => (float) $b['amount_limit'] > 0));
        $budgetAlerts = array_values(array_filter($activeBudgets, fn($b) => (float) $b['pct'] >= 75.0));

        $expenseBreakdown = Transaction::breakdownByCategory($userId, $ym, 'expense');
        $incomeBreakdown = Transaction::breakdownByCategory($userId, $ym, 'income');
        $dailySeries = Transaction::dailySeriesForMonth($userId, $ym);
        $monthlySeries = Transaction::monthlySeries($userId, 6, $ym);
        $recentTx = Transaction::filter($userId, ['month' => $ym], 8, 0);
        if ($recentTx === []) {
            $recentTx = Transaction::filter($userId, [], 8, 0);
        }

        $dueRecurring = RecurringRule::dueSoon($userId, 10);
        $goals = SavingsGoal::all($userId);
        $presets = Transaction::topPresets($userId, 5);

        $insights = self::generateInsights(
            $current,
            $previous,
            $dailyBurn,
            $projectedExpense,
            $expenseBreakdown,
            $budgetAlerts,
            $currencySymbol,
            $isCurrentMonth
        );

        return [
            'ym' => $ym,
            'prev_ym' => $prevYm,
            'next_ym' => (new \DateTimeImmutable($ym . '-01'))->modify('+1 month')->format('Y-m'),
            'is_current_month' => $isCurrentMonth,
            'net_worth' => round($netWorth, 2),
            'current' => $current,
            'previous' => $previous,
            'deltas' => [
                'income' => self::pctDelta($current['income'], $previous['income']),
                'expense' => self::pctDelta($current['expense'], $previous['expense']),
                'net' => self::pctDelta($current['net'], $previous['net']),
            ],
            'daily_burn' => $dailyBurn,
            'projected_expense' => $projectedExpense,
            'days_in_month' => $daysInMonth,
            'elapsed_days' => $elapsedDays,
            'accounts' => $accounts,
            'active_budgets' => $activeBudgets,
            'budget_alerts' => $budgetAlerts,
            'expense_breakdown' => $expenseBreakdown,
            'income_breakdown' => $incomeBreakdown,
            'daily_series' => $dailySeries,
            'monthly_series' => $monthlySeries,
            'recent_tx' => $recentTx,
            'due_recurring' => $dueRecurring,
            'goals' => $goals,
            'presets' => $presets,
            'insights' => $insights,
        ];
    }

    private static function pctDelta(float $curr, float $prev): ?float
    {
        if (abs($prev) < 0.01) {
            return null;
        }
        return round((($curr - $prev) / abs($prev)) * 100, 1);
    }

    private static function generateInsights(
        array $current,
        array $previous,
        float $dailyBurn,
        float $projectedExpense,
        array $expenseBreakdown,
        array $budgetAlerts,
        string $sym,
        bool $isCurrentMonth
    ): array {
        $insights = [];

        if ($current['income'] > 0) {
            $rate = $current['savings_rate'];
            if ($rate >= 20) {
                $insights[] = [
                    'tone' => 'positive',
                    'title' => "Tasa de ahorro saludable ({$rate}%)",
                    'text' => 'Estás reteniendo más del 20% de tus ingresos este mes. Buen margen para metas o reservas.',
                ];
            } elseif ($rate < 0) {
                $insights[] = [
                    'tone' => 'danger',
                    'title' => 'Egresos superan tus ingresos',
                    'text' => 'Tu flujo neto del mes es negativo en ' . format_money(abs($current['net']), $sym) . '. Revisa las categorías principales.',
                ];
            }
        }

        if ($isCurrentMonth && $dailyBurn > 0 && $current['income'] > 0 && $projectedExpense > $current['income']) {
            $insights[] = [
                'tone' => 'warning',
                'title' => 'Proyección por encima del ingreso',
                'text' => 'A un ritmo de ' . format_money($dailyBurn, $sym) . '/día, cerrarías el mes gastando ' . format_money($projectedExpense, $sym) . '.',
            ];
        }

        if ($expenseBreakdown !== []) {
            $top = $expenseBreakdown[0];
            $share = $current['expense'] > 0 ? round(((float) $top['total'] / $current['expense']) * 100) : 0;
            $insights[] = [
                'tone' => 'neutral',
                'title' => "Mayor peso: {$top['name']} ({$share}%)",
                'text' => 'Concentra ' . format_money($top['total'], $sym) . " en {$top['tx_count']} movimiento(s) del período.",
            ];
        }

        if ($budgetAlerts !== []) {
            $over = array_filter($budgetAlerts, fn($b) => (float) $b['pct'] >= 100);
            if ($over !== []) {
                $first = array_values($over)[0];
                $insights[] = [
                    'tone' => 'danger',
                    'title' => "Presupuesto excedido: {$first['category_name']}",
                    'text' => 'Llevas ' . format_money($first['spent'], $sym) . ' de ' . format_money($first['amount_limit'], $sym) . ' asignados.',
                ];
            }
        }

        if ($previous['expense'] > 0 && $current['expense'] > 0 && !$isCurrentMonth) {
            $diff = self::pctDelta($current['expense'], $previous['expense']);
            if ($diff !== null && abs($diff) >= 10) {
                $dir = $diff > 0 ? 'subieron' : 'bajaron';
                $insights[] = [
                    'tone' => $diff > 0 ? 'warning' : 'positive',
                    'title' => 'Comparativa intermensual',
                    'text' => "Tus egresos {$dir} un " . abs($diff) . '% respecto al mes anterior.',
                ];
            }
        }

        return array_slice($insights, 0, 3);
    }
}
