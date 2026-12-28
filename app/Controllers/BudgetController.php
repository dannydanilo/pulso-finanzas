<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Response;
use App\Core\Validator;
use App\Models\Budget;
use App\Models\Category;

if (!defined('APP_ROOT')) {
    http_response_code(403);
    exit('Acceso denegado.');
}

final class BudgetController
{
    public function index(): void
    {
        $user = Auth::requireAuth();
        $userId = (int) $user['id'];

        $ym = (string) ($_GET['mes'] ?? date('Y-m'));
        if (!preg_match('/^\d{4}-\d{2}$/', $ym)) {
            $ym = date('Y-m');
        }

        $budgets = Budget::forMonth($userId, $ym);
        $categories = Category::all($userId, null, false);

        $totalLimit = 0.0;
        $totalSpentOnBudgeted = 0.0;
        foreach ($budgets as $b) {
            if ((float) $b['amount_limit'] > 0) {
                $totalLimit += (float) $b['amount_limit'];
                $totalSpentOnBudgeted += (float) $b['spent'];
            }
        }

        Response::view('budgets/index', [
            'pageTitle' => 'Presupuestos y Categorías',
            'activeNav' => 'budgets',
            'user' => $user,
            'ym' => $ym,
            'budgets' => $budgets,
            'categories' => $categories,
            'totalLimit' => $totalLimit,
            'totalSpentOnBudgeted' => $totalSpentOnBudgeted,
        ]);
    }

    public function saveBudget(): void
    {
        $user = Auth::requireAuth();
        Csrf::verifyRequest();
        $userId = (int) $user['id'];

        $categoryId = (int) ($_POST['category_id'] ?? 0);
        $cat = Category::find($userId, $categoryId);
        if (!$cat || $cat['type'] !== 'expense') {
            flash('error', 'Categoría de egreso no válida.');
            Response::redirect('/presupuestos');
        }

        $amount = Validator::parseAmount((string) ($_POST['amount_limit'] ?? '0')) ?? 0.0;
        $scope = (string) ($_POST['scope'] ?? 'default');
        $monthYm = ($scope !== 'default' && preg_match('/^\d{4}-\d{2}$/', $scope)) ? $scope : 'default';

        Budget::upsert($userId, $categoryId, max(0.0, $amount), $monthYm);
        flash('success', $amount > 0 ? "Límite actualizado para «{$cat['name']}»." : "Presupuesto eliminado para «{$cat['name']}».");
        Response::redirect('/presupuestos?mes=' . urlencode((string) ($_POST['current_mes'] ?? date('Y-m'))));
    }

    public function storeCategory(): void
    {
        $user = Auth::requireAuth();
        Csrf::verifyRequest();
        $userId = (int) $user['id'];

        $name = trim((string) ($_POST['name'] ?? ''));
        $type = (string) ($_POST['type'] ?? 'expense');
        $color = Validator::validHexColor((string) ($_POST['color'] ?? '#0F766E'));

        if ($name === '' || !in_array($type, ['income', 'expense'], true)) {
            flash('error', 'Nombre y tipo de categoría son obligatorios.');
            Response::redirect('/presupuestos');
        }

        Category::create($userId, [
            'name' => mb_substr($name, 0, 80),
            'type' => $type,
            'color' => $color,
        ]);

        flash('success', "Categoría «{$name}» creada.");
        Response::redirect('/presupuestos');
    }

    public function deleteCategory(): void
    {
        $user = Auth::requireAuth();
        Csrf::verifyRequest();
        $userId = (int) $user['id'];

        $id = (int) ($_POST['id'] ?? 0);
        Category::delete($userId, $id);
        flash('success', 'Categoría eliminada (los movimientos previos quedan conservados sin categoría).');
        Response::redirect('/presupuestos');
    }
}
