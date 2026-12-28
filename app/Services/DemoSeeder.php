<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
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

final class DemoSeeder
{
    public static function seed(int $userId): void
    {
        Database::transaction(function () use ($userId): void {
            // Asegurar cuentas base
            $accounts = Account::allWithBalance($userId, true);
            if ($accounts === []) {
                Account::seedDefaults($userId);
                $accounts = Account::allWithBalance($userId, true);
            }

            $bankId = (int) $accounts[0]['id'];
            $cashId = (int) ($accounts[1]['id'] ?? $bankId);
            $digitalId = (int) ($accounts[2]['id'] ?? $bankId);

            // Actualizar saldos iniciales realistas si están en 0
            Database::execute('UPDATE accounts SET initial_balance = 1450.00 WHERE id = ? AND user_id = ? AND initial_balance = 0', [$bankId, $userId]);
            if ($cashId !== $bankId) {
                Database::execute('UPDATE accounts SET initial_balance = 180.00 WHERE id = ? AND user_id = ? AND initial_balance = 0', [$cashId, $userId]);
            }
            if ($digitalId !== $bankId) {
                Database::execute('UPDATE accounts SET initial_balance = 420.00 WHERE id = ? AND user_id = ? AND initial_balance = 0', [$digitalId, $userId]);
            }

            $categories = Category::all($userId, null, true);
            if ($categories === []) {
                Category::seedDefaults($userId);
                $categories = Category::all($userId, null, true);
            }

            $catMap = [];
            foreach ($categories as $c) {
                $catMap[$c['name']] = (int) $c['id'];
            }

            $pickCat = function (string $prefix, string $type) use ($categories): ?int {
                foreach ($categories as $c) {
                    if ($c['type'] === $type && str_starts_with(mb_strtolower($c['name']), mb_strtolower($prefix))) {
                        return (int) $c['id'];
                    }
                }
                foreach ($categories as $c) {
                    if ($c['type'] === $type) {
                        return (int) $c['id'];
                    }
                }
                return null;
            };

            $catSalary = $pickCat('Salario', 'income');
            $catFreelance = $pickCat('Freelance', 'income');
            $catFood = $pickCat('Alimentación', 'expense');
            $catHome = $pickCat('Vivienda', 'expense');
            $catUtils = $pickCat('Servicios', 'expense');
            $catTransport = $pickCat('Transporte', 'expense');
            $catDining = $pickCat('Restaurantes', 'expense');
            $catHealth = $pickCat('Salud', 'expense');
            $catSubs = $pickCat('Suscripciones', 'expense');

            // Generar movimientos para los últimos 3 meses + mes actual
            $today = new \DateTimeImmutable('today');
            for ($m = 3; $m >= 0; $m--) {
                $monthStart = $today->modify('first day of this month')->modify("-{$m} months");
                $ym = $monthStart->format('Y-m');
                $maxDay = ($m === 0) ? (int) $today->format('j') : (int) $monthStart->format('t');

                $addTx = function (int $day, string $type, float $amount, string $desc, int $accId, ?int $catId, ?int $toAcc = null) use ($userId, $ym, $maxDay): void {
                    $d = min($day, $maxDay);
                    $dateStr = $ym . '-' . str_pad((string) $d, 2, '0', STR_PAD_LEFT);
                    Transaction::create($userId, [
                        'account_id' => $accId,
                        'transfer_to_account_id' => $toAcc,
                        'category_id' => $catId,
                        'type' => $type,
                        'amount' => $amount,
                        'description' => $desc,
                        'tx_date' => $dateStr,
                    ]);
                };

                // Ingresos
                $addTx(1, 'income', 1850.00, 'Nómina mensual', $bankId, $catSalary);
                if ($m !== 1) {
                    $addTx(14, 'income', 420.00 + ($m * 45), 'Proyecto consultoría web', $digitalId, $catFreelance);
                }

                // Gastos fijos y variables
                $addTx(2, 'expense', 480.00, 'Alquiler apartamento', $bankId, $catHome);
                $addTx(4, 'transfer', 180.00, 'Retiro cajero efectivo', $bankId, null, $cashId);
                $addTx(5, 'expense', 54.00, 'Fibra óptica e internet', $bankId, $catUtils);
                $addTx(6, 'expense', 112.50 + ($m * 8), 'Compra supermercado semanal', $bankId, $catFood);
                $addTx(9, 'expense', 18.50, 'Café de especialidad y desayuno', $cashId, $catDining);
                $addTx(11, 'expense', 35.00, 'Recarga combustible', $cashId, $catTransport);
                if ($maxDay >= 15) {
                    $addTx(15, 'transfer', 150.00, 'Retiro / recarga billetera digital', $bankId, null, $digitalId);
                    $addTx(16, 'expense', 94.20, 'Mercado frutas y proteínas', $cashId, $catFood);
                    $addTx(18, 'expense', 24.99, 'Plan streaming + nube', $digitalId, $catSubs);
                }
                if ($maxDay >= 22) {
                    $addTx(21, 'expense', 46.00, 'Cena de fin de semana', $digitalId, $catDining);
                    $addTx(23, 'expense', 38.00, 'Farmacia y vitaminas', $bankId, $catHealth);
                    $addTx(25, 'expense', 86.40, 'Compra supermercado fin de mes', $bankId, $catFood);
                }
            }

            // Presupuestos mensuales base
            if ($catFood) {
                Budget::upsert($userId, $catFood, 350.00);
            }
            if ($catHome) {
                Budget::upsert($userId, $catHome, 500.00);
            }
            if ($catDining) {
                Budget::upsert($userId, $catDining, 120.00);
            }
            if ($catTransport) {
                Budget::upsert($userId, $catTransport, 90.00);
            }
            if ($catSubs) {
                Budget::upsert($userId, $catSubs, 45.00);
            }

            // Reglas recurrentes
            $nextMonth = $today->modify('first day of next month')->format('Y-m-d');
            $next5th = $today->modify('first day of next month')->modify('+4 days')->format('Y-m-d');
            RecurringRule::create($userId, [
                'account_id' => $bankId,
                'category_id' => $catSalary,
                'type' => 'income',
                'amount' => 1850.00,
                'description' => 'Nómina mensual',
                'frequency' => 'monthly',
                'next_due_date' => $nextMonth,
                'auto_post' => 0,
            ]);
            RecurringRule::create($userId, [
                'account_id' => $bankId,
                'category_id' => $catHome,
                'type' => 'expense',
                'amount' => 480.00,
                'description' => 'Alquiler apartamento',
                'frequency' => 'monthly',
                'next_due_date' => $nextMonth,
                'auto_post' => 0,
            ]);
            RecurringRule::create($userId, [
                'account_id' => $bankId,
                'category_id' => $catUtils,
                'type' => 'expense',
                'amount' => 54.00,
                'description' => 'Fibra óptica e internet',
                'frequency' => 'monthly',
                'next_due_date' => $next5th,
                'auto_post' => 0,
            ]);

            // Metas de ahorro
            SavingsGoal::create($userId, [
                'name' => 'Fondo de Emergencia (3 meses)',
                'target_amount' => 3000.00,
                'current_amount' => 1650.00,
                'target_date' => $today->modify('+6 months')->format('Y-m-d'),
                'color' => '#0F766E',
            ]);
            SavingsGoal::create($userId, [
                'name' => 'Renovación Laptop de Trabajo',
                'target_amount' => 1400.00,
                'current_amount' => 820.00,
                'target_date' => $today->modify('+4 months')->format('Y-m-d'),
                'color' => '#2563EB',
            ]);
        });
    }
}
