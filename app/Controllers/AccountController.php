<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Response;
use App\Core\Validator;
use App\Models\Account;

if (!defined('APP_ROOT')) {
    http_response_code(403);
    exit('Acceso denegado.');
}

final class AccountController
{
    public function index(): void
    {
        $user = Auth::requireAuth();
        $userId = (int) $user['id'];
        $accounts = Account::allWithBalance($userId, true);

        $totalPositive = 0.0;
        $totalDebt = 0.0;
        foreach ($accounts as $acc) {
            if ((int) $acc['is_archived'] === 1 || (int) $acc['include_in_net_worth'] === 0) {
                continue;
            }
            $bal = (float) $acc['current_balance'];
            if ($bal >= 0) {
                $totalPositive += $bal;
            } else {
                $totalDebt += abs($bal);
            }
        }

        Response::view('accounts/index', [
            'pageTitle' => 'Cuentas y Billeteras',
            'activeNav' => 'accounts',
            'user' => $user,
            'accounts' => $accounts,
            'accountTypes' => Account::TYPES,
            'totalPositive' => $totalPositive,
            'totalDebt' => $totalDebt,
            'netWorth' => $totalPositive - $totalDebt,
        ]);
    }

    public function store(): void
    {
        $user = Auth::requireAuth();
        Csrf::verifyRequest();
        $userId = (int) $user['id'];

        $name = trim((string) ($_POST['name'] ?? ''));
        $type = (string) ($_POST['type'] ?? 'bank');
        $initial = Validator::parseAmount((string) ($_POST['initial_balance'] ?? '0')) ?? 0.0;
        $color = Validator::validHexColor((string) ($_POST['color'] ?? '#0F766E'));
        $include = !empty($_POST['include_in_net_worth']);

        if ($name === '' || !array_key_exists($type, Account::TYPES)) {
            flash('error', 'Completa el nombre y el tipo de cuenta.');
            Response::redirect('/cuentas');
        }

        Account::create($userId, [
            'name' => mb_substr($name, 0, 80),
            'type' => $type,
            'initial_balance' => $initial,
            'color' => $color,
            'include_in_net_worth' => $include,
        ]);

        flash('success', "Cuenta «{$name}» creada.");
        Response::redirect('/cuentas');
    }

    public function update(): void
    {
        $user = Auth::requireAuth();
        Csrf::verifyRequest();
        $userId = (int) $user['id'];

        $id = (int) ($_POST['id'] ?? 0);
        if (!Account::find($userId, $id)) {
            flash('error', 'Cuenta no encontrada.');
            Response::redirect('/cuentas');
        }

        $name = trim((string) ($_POST['name'] ?? ''));
        $type = (string) ($_POST['type'] ?? 'bank');
        $initial = Validator::parseAmount((string) ($_POST['initial_balance'] ?? '0')) ?? 0.0;
        $color = Validator::validHexColor((string) ($_POST['color'] ?? '#0F766E'));
        $include = !empty($_POST['include_in_net_worth']);
        $archived = !empty($_POST['is_archived']);

        if ($name === '' || !array_key_exists($type, Account::TYPES)) {
            flash('error', 'Datos inválidos para la cuenta.');
            Response::redirect('/cuentas');
        }

        Account::update($userId, $id, [
            'name' => mb_substr($name, 0, 80),
            'type' => $type,
            'initial_balance' => $initial,
            'color' => $color,
            'include_in_net_worth' => $include,
            'is_archived' => $archived,
        ]);

        flash('success', 'Cuenta actualizada.');
        Response::redirect('/cuentas');
    }

    public function delete(): void
    {
        $user = Auth::requireAuth();
        Csrf::verifyRequest();
        $userId = (int) $user['id'];

        $id = (int) ($_POST['id'] ?? 0);
        if (!Account::delete($userId, $id)) {
            flash('error', 'No se puede eliminar porque tiene movimientos asociados. Puedes archivarla en su lugar.');
            Response::redirect('/cuentas');
        }

        flash('success', 'Cuenta eliminada.');
        Response::redirect('/cuentas');
    }
}
