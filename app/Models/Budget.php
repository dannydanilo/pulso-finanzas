<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

if (!defined('APP_ROOT')) {
    http_response_code(403);
    exit('Acceso denegado.');
}

final class Budget
{
    public static function forMonth(int $userId, string $ym): array
    {
        // Obtiene categorías de egreso junto con su presupuesto (específico del mes o 'default') y gasto actual
        $sql = "
            SELECT
                c.id AS category_id,
                c.name AS category_name,
                c.color AS category_color,
                COALESCE(bm.id, bd.id) AS budget_id,
                COALESCE(bm.amount_limit, bd.amount_limit, 0) AS amount_limit,
                CASE WHEN bm.id IS NOT NULL THEN ? ELSE 'default' END AS budget_scope,
                COALESCE((
                    SELECT SUM(t.amount)
                    FROM transactions t
                    WHERE t.user_id = c.user_id
                      AND t.category_id = c.id
                      AND t.type = 'expense'
                      AND DATE_FORMAT(t.tx_date, '%Y-%m') = ?
                ), 0) AS spent
            FROM categories c
            LEFT JOIN budgets bm ON bm.user_id = c.user_id AND bm.category_id = c.id AND bm.month_ym = ?
            LEFT JOIN budgets bd ON bd.user_id = c.user_id AND bd.category_id = c.id AND bd.month_ym = 'default'
            WHERE c.user_id = ? AND c.type = 'expense' AND c.is_archived = 0
            ORDER BY (COALESCE(bm.amount_limit, bd.amount_limit, 0) > 0) DESC, spent DESC, c.name ASC
        ";

        $rows = Database::fetchAll($sql, [$ym, $ym, $ym, $userId]);
        foreach ($rows as &$r) {
            $limit = (float) $r['amount_limit'];
            $spent = (float) $r['spent'];
            $r['pct'] = $limit > 0 ? round(($spent / $limit) * 100, 1) : 0.0;
            $r['remaining'] = $limit - $spent;
        }
        return $rows;
    }

    public static function upsert(int $userId, int $categoryId, float $amountLimit, string $monthYm = 'default'): void
    {
        if ($amountLimit <= 0) {
            Database::execute(
                'DELETE FROM budgets WHERE user_id = ? AND category_id = ? AND month_ym = ?',
                [$userId, $categoryId, $monthYm]
            );
            return;
        }

        Database::execute(
            'INSERT INTO budgets (user_id, category_id, month_ym, amount_limit)
             VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE amount_limit = VALUES(amount_limit)',
            [$userId, $categoryId, $monthYm, $amountLimit]
        );
    }
}
