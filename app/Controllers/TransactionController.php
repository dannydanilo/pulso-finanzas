<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Response;
use App\Core\Validator;
use App\Models\Account;
use App\Models\Category;
use App\Models\Transaction;
use App\Services\ExportService;

if (!defined('APP_ROOT')) {
    http_response_code(403);
    exit('Acceso denegado.');
}

final class TransactionController
{
    public function index(): void
    {
        $user = Auth::requireAuth();
        $userId = (int) $user['id'];

        $filters = [
            'month' => (string) ($_GET['mes'] ?? ''),
            'type' => (string) ($_GET['tipo'] ?? ''),
            'account_id' => (string) ($_GET['cuenta'] ?? ''),
            'category_id' => (string) ($_GET['categoria'] ?? ''),
            'from' => (string) ($_GET['desde'] ?? ''),
            'to' => (string) ($_GET['hasta'] ?? ''),
            'q' => (string) ($_GET['q'] ?? ''),
        ];

        // Si no hay ningún filtro de fecha, mostrar el mes actual por defecto (salvo que explícitamente pida todos con mes=all)
        if (!isset($_GET['mes']) && $filters['from'] === '' && $filters['to'] === '' && $filters['q'] === '') {
            $filters['month'] = date('Y-m');
        }
        if ($filters['month'] === 'all') {
            $filters['month'] = '';
        }

        if (isset($_GET['export']) && $_GET['export'] === 'csv') {
            ExportService::streamCsv($userId, $filters, (string) $user['currency_symbol']);
        }

        $page = max(1, (int) ($_GET['p'] ?? 1));
        $perPage = 40;
        $offset = ($page - 1) * $perPage;

        $transactions = Transaction::filter($userId, $filters, $perPage, $offset);
        $totalCount = Transaction::countFiltered($userId, $filters);
        $summary = Transaction::summaryFiltered($userId, $filters);
        $accounts = Account::allWithBalance($userId, false);
        $categories = Category::all($userId, null, false);

        Response::view('transactions/index', [
            'pageTitle' => 'Movimientos',
            'activeNav' => 'transactions',
            'user' => $user,
            'filters' => $filters,
            'transactions' => $transactions,
            'totalCount' => $totalCount,
            'summary' => $summary,
            'page' => $page,
            'totalPages' => max(1, (int) ceil($totalCount / $perPage)),
            'accounts' => $accounts,
            'categories' => $categories,
        ]);
    }

    public function store(): void
    {
        $user = Auth::requireAuth();
        Csrf::verifyRequest();
        $userId = (int) $user['id'];

        $validated = $this->validateInput($userId, $_POST);
        if (!$validated['ok']) {
            if (Response::wantsJson()) {
                Response::json(['ok' => false, 'error' => $validated['error']], 422);
            }
            flash('error', $validated['error']);
            Response::redirect($_POST['redirect_to'] ?? '/movimientos');
        }

        $txId = Database::transaction(function () use ($userId, $validated): int {
            return Transaction::create($userId, $validated['data']);
        });

        if (Response::wantsJson()) {
            Response::json(['ok' => true, 'id' => $txId, 'message' => 'Movimiento registrado.']);
        }

        flash('success', 'Movimiento guardado correctamente.');
        Response::redirect($_POST['redirect_to'] ?? '/');
    }

    public function update(): void
    {
        $user = Auth::requireAuth();
        Csrf::verifyRequest();
        $userId = (int) $user['id'];

        $id = (int) ($_POST['id'] ?? 0);
        $existing = Transaction::find($userId, $id);
        if (!$existing) {
            if (Response::wantsJson()) {
                Response::json(['ok' => false, 'error' => 'Movimiento no encontrado.'], 404);
            }
            flash('error', 'Movimiento no encontrado.');
            Response::redirect('/movimientos');
        }

        $validated = $this->validateInput($userId, $_POST);
        if (!$validated['ok']) {
            if (Response::wantsJson()) {
                Response::json(['ok' => false, 'error' => $validated['error']], 422);
            }
            flash('error', $validated['error']);
            Response::redirect($_POST['redirect_to'] ?? '/movimientos');
        }

        Transaction::update($userId, $id, $validated['data']);

        if (Response::wantsJson()) {
            Response::json(['ok' => true, 'message' => 'Movimiento actualizado.']);
        }
        flash('success', 'Movimiento actualizado.');
        Response::redirect($_POST['redirect_to'] ?? '/movimientos');
    }

    public function delete(): void
    {
        $user = Auth::requireAuth();
        Csrf::verifyRequest();
        $userId = (int) $user['id'];

        $id = (int) ($_POST['id'] ?? 0);
        $existing = Transaction::find($userId, $id);
        if (!$existing) {
            if (Response::wantsJson()) {
                Response::json(['ok' => false, 'error' => 'Movimiento no encontrado.'], 404);
            }
            flash('error', 'Movimiento no encontrado.');
            Response::redirect('/movimientos');
        }

        Transaction::delete($userId, $id);

        if (Response::wantsJson()) {
            Response::json(['ok' => true, 'message' => 'Movimiento eliminado.']);
        }
        flash('success', 'Movimiento eliminado.');
        Response::redirect($_POST['redirect_to'] ?? '/movimientos');
    }

    private function validateInput(int $userId, array $input): array
    {
        $type = (string) ($input['type'] ?? 'expense');
        if (!in_array($type, ['income', 'expense', 'transfer'], true)) {
            return ['ok' => false, 'error' => 'Tipo de movimiento inválido.'];
        }

        $amount = Validator::parseAmount((string) ($input['amount'] ?? ''));
        if ($amount === null || $amount <= 0) {
            return ['ok' => false, 'error' => 'Ingresa un monto válido mayor a 0.'];
        }

        $accountId = (int) ($input['account_id'] ?? 0);
        $account = Account::find($userId, $accountId);
        if (!$account) {
            return ['ok' => false, 'error' => 'Selecciona una cuenta válida.'];
        }

        $transferToId = null;
        $categoryId = null;

        if ($type === 'transfer') {
            $transferToId = (int) ($input['transfer_to_account_id'] ?? 0);
            $dest = Account::find($userId, $transferToId);
            if (!$dest || $transferToId === $accountId) {
                return ['ok' => false, 'error' => 'Selecciona una cuenta destino diferente a la de origen.'];
            }
        } else {
            $catId = (int) ($input['category_id'] ?? 0);
            if ($catId > 0) {
                $cat = Category::find($userId, $catId);
                if (!$cat || $cat['type'] !== $type) {
                    return ['ok' => false, 'error' => 'La categoría seleccionada no corresponde al tipo de movimiento.'];
                }
                $categoryId = $catId;
            }
        }

        $description = trim((string) ($input['description'] ?? ''));
        if ($description === '') {
            $description = $type === 'transfer' ? 'Transferencia entre cuentas' : ($type === 'income' ? 'Ingreso' : 'Egreso');
        }
        if (mb_strlen($description) > 255) {
            $description = mb_substr($description, 0, 255);
        }

        $txDate = trim((string) ($input['tx_date'] ?? date('Y-m-d')));
        if (!Validator::validDate($txDate)) {
            return ['ok' => false, 'error' => 'La fecha ingresada no es válida.'];
        }

        $tags = trim((string) ($input['tags'] ?? ''));
        $notes = trim((string) ($input['notes'] ?? ''));

        return [
            'ok' => true,
            'data' => [
                'account_id' => $accountId,
                'transfer_to_account_id' => $transferToId,
                'category_id' => $categoryId,
                'type' => $type,
                'amount' => $amount,
                'description' => $description,
                'notes' => $notes !== '' ? $notes : null,
                'tags' => $tags !== '' ? mb_substr($tags, 0, 255) : null,
                'tx_date' => $txDate,
                'status' => 'cleared',
            ],
        ];
    }
}
