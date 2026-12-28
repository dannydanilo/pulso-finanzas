<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Response;
use App\Core\Validator;
use App\Models\SavingsGoal;

if (!defined('APP_ROOT')) {
    http_response_code(403);
    exit('Acceso denegado.');
}

final class GoalController
{
    public function index(): void
    {
        $user = Auth::requireAuth();
        $goals = SavingsGoal::all((int) $user['id']);

        $totalSaved = 0.0;
        $totalTarget = 0.0;
        foreach ($goals as $g) {
            $totalSaved += (float) $g['current_amount'];
            $totalTarget += (float) $g['target_amount'];
        }

        Response::view('goals/index', [
            'pageTitle' => 'Metas de Ahorro',
            'activeNav' => 'goals',
            'user' => $user,
            'goals' => $goals,
            'totalSaved' => $totalSaved,
            'totalTarget' => $totalTarget,
        ]);
    }

    public function store(): void
    {
        $user = Auth::requireAuth();
        Csrf::verifyRequest();
        $userId = (int) $user['id'];

        $name = trim((string) ($_POST['name'] ?? ''));
        $target = Validator::parseAmount((string) ($_POST['target_amount'] ?? ''));
        $current = Validator::parseAmount((string) ($_POST['current_amount'] ?? '0')) ?? 0.0;
        $targetDate = trim((string) ($_POST['target_date'] ?? ''));
        $color = Validator::validHexColor((string) ($_POST['color'] ?? '#0F766E'));

        if ($name === '' || $target === null || $target <= 0) {
            flash('error', 'Indica el nombre y un monto objetivo mayor a 0.');
            Response::redirect('/metas');
        }
        if ($targetDate !== '' && !Validator::validDate($targetDate)) {
            flash('error', 'Fecha objetivo inválida.');
            Response::redirect('/metas');
        }

        SavingsGoal::create($userId, [
            'name' => mb_substr($name, 0, 120),
            'target_amount' => $target,
            'current_amount' => max(0.0, $current),
            'target_date' => $targetDate ?: null,
            'color' => $color,
        ]);

        flash('success', "Meta «{$name}» creada.");
        Response::redirect('/metas');
    }

    public function contribute(): void
    {
        $user = Auth::requireAuth();
        Csrf::verifyRequest();
        $userId = (int) $user['id'];

        $id = (int) ($_POST['id'] ?? 0);
        $amount = Validator::parseAmount((string) ($_POST['amount'] ?? ''));
        $mode = (string) ($_POST['mode'] ?? 'add');

        if ($amount === null || $amount <= 0) {
            flash('error', 'Ingresa un monto válido.');
            Response::redirect('/metas');
        }

        $delta = $mode === 'withdraw' ? -$amount : $amount;
        if (SavingsGoal::contribute($userId, $id, $delta)) {
            flash('success', $mode === 'withdraw' ? 'Retiro aplicado a la meta.' : '¡Abono registrado en tu meta!');
        } else {
            flash('error', 'Meta no encontrada.');
        }
        Response::redirect('/metas');
    }

    public function delete(): void
    {
        $user = Auth::requireAuth();
        Csrf::verifyRequest();
        SavingsGoal::delete((int) $user['id'], (int) ($_POST['id'] ?? 0));
        flash('success', 'Meta eliminada.');
        Response::redirect('/metas');
    }
}
