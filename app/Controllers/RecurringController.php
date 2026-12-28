<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Response;
use App\Core\Validator;
use App\Models\Account;
use App\Models\Category;
use App\Models\RecurringRule;

if (!defined('APP_ROOT')) {
    http_response_code(403);
    exit('Acceso denegado.');
}

final class RecurringController
{
    public function index(): void
    {
        $user = Auth::requireAuth();
        $userId = (int) $user['id'];

        $rules = RecurringRule::all($userId);
        $accounts = Account::allWithBalance($userId, false);
        $categories = Category::all($userId, null, false);

        $monthlyIn = 0.0;
        $monthlyOut = 0.0;
        foreach ($rules as $r) {
            if ((int) $r['is_active'] !== 1) {
                continue;
            }
            $factor = match ($r['frequency']) {
                'weekly' => 4.33,
                'biweekly' => 2.16,
                'yearly' => 1 / 12,
                default => 1.0,
            };
            if ($r['type'] === 'income') {
                $monthlyIn += (float) $r['amount'] * $factor;
            } else {
                $monthlyOut += (float) $r['amount'] * $factor;
            }
        }

        Response::view('recurring/index', [
            'pageTitle' => 'Pagos e Ingresos Recurrentes',
            'activeNav' => 'recurring',
            'user' => $user,
            'rules' => $rules,
            'frequencies' => RecurringRule::FREQUENCIES,
            'accounts' => $accounts,
            'categories' => $categories,
            'monthlyIn' => round($monthlyIn, 2),
            'monthlyOut' => round($monthlyOut, 2),
        ]);
    }

    public function store(): void
    {
        $user = Auth::requireAuth();
        Csrf::verifyRequest();
        $userId = (int) $user['id'];

        $type = (string) ($_POST['type'] ?? 'expense');
        $amount = Validator::parseAmount((string) ($_POST['amount'] ?? ''));
        $accountId = (int) ($_POST['account_id'] ?? 0);
        $categoryId = (int) ($_POST['category_id'] ?? 0);
        $description = trim((string) ($_POST['description'] ?? ''));
        $frequency = (string) ($_POST['frequency'] ?? 'monthly');
        $nextDue = trim((string) ($_POST['next_due_date'] ?? date('Y-m-d')));
        $autoPost = !empty($_POST['auto_post']);

        if (!in_array($type, ['income', 'expense'], true)
            || $amount === null || $amount <= 0
            || !Account::find($userId, $accountId)
            || $description === ''
            || !array_key_exists($frequency, RecurringRule::FREQUENCIES)
            || !Validator::validDate($nextDue)
        ) {
            flash('error', 'Verifica todos los campos de la regla recurrente.');
            Response::redirect('/recurrentes');
        }

        if ($categoryId > 0) {
            $cat = Category::find($userId, $categoryId);
            if (!$cat || $cat['type'] !== $type) {
                $categoryId = 0;
            }
        }

        RecurringRule::create($userId, [
            'account_id' => $accountId,
            'category_id' => $categoryId ?: null,
            'type' => $type,
            'amount' => $amount,
            'description' => mb_substr($description, 0, 255),
            'frequency' => $frequency,
            'next_due_date' => $nextDue,
            'auto_post' => $autoPost,
        ]);

        flash('success', 'Regla recurrente creada.');
        Response::redirect('/recurrentes');
    }

    public function runNow(): void
    {
        $user = Auth::requireAuth();
        Csrf::verifyRequest();
        $userId = (int) $user['id'];

        $id = (int) ($_POST['id'] ?? 0);
        if (RecurringRule::postOccurrence($userId, $id)) {
            flash('success', 'Movimiento registrado y próxima fecha actualizada.');
        } else {
            flash('error', 'No se pudo procesar la regla recurrente.');
        }
        Response::redirect($_POST['redirect_to'] ?? '/recurrentes');
    }

    public function toggle(): void
    {
        $user = Auth::requireAuth();
        Csrf::verifyRequest();
        RecurringRule::toggle((int) $user['id'], (int) ($_POST['id'] ?? 0));
        flash('success', 'Estado de regla actualizado.');
        Response::redirect('/recurrentes');
    }

    public function delete(): void
    {
        $user = Auth::requireAuth();
        Csrf::verifyRequest();
        RecurringRule::delete((int) $user['id'], (int) ($_POST['id'] ?? 0));
        flash('success', 'Regla recurrente eliminada.');
        Response::redirect('/recurrentes');
    }
}
