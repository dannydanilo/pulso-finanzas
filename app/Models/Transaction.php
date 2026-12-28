<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

if (!defined('APP_ROOT')) {
    http_response_code(403);
    exit('Acceso denegado.');
}

final class Transaction
{
    public static function filter(int $userId, array $filters = [], int $limit = 100, int $offset = 0): array
    {
        [$where, $params] = self::buildWhere($userId, $filters);

        $sql = "
            SELECT
                t.*,
                a.name AS account_name,
                a.color AS account_color,
                a2.name AS transfer_to_account_name,
                c.name AS category_name,
                c.color AS category_color,
                c.icon AS category_icon
            FROM transactions t
            INNER JOIN accounts a ON a.id = t.account_id
            LEFT JOIN accounts a2 ON a2.id = t.transfer_to_account_id
            LEFT JOIN categories c ON c.id = t.category_id
            WHERE {$where}
            ORDER BY t.tx_date DESC, t.id DESC
            LIMIT ? OFFSET ?
        ";

        $params[] = $limit;
        $params[] = $offset;
        return Database::fetchAll($sql, $params);
    }

    public static function countFiltered(int $userId, array $filters = []): int
    {
        [$where, $params] = self::buildWhere($userId, $filters);
        $row = Database::fetchOne("SELECT COUNT(*) AS cnt FROM transactions t WHERE {$where}", $params);
        return (int) ($row['cnt'] ?? 0);
    }

    public static function summaryFiltered(int $userId, array $filters = []): array
    {
        [$where, $params] = self::buildWhere($userId, $filters);
        $row = Database::fetchOne(
            "SELECT
                COALESCE(SUM(CASE WHEN t.type = 'income' THEN t.amount ELSE 0 END), 0) AS total_income,
                COALESCE(SUM(CASE WHEN t.type = 'expense' THEN t.amount ELSE 0 END), 0) AS total_expense,
                COUNT(*) AS total_count
             FROM transactions t
             WHERE {$where}",
            $params
        );
        $inc = (float) ($row['total_income'] ?? 0);
        $exp = (float) ($row['total_expense'] ?? 0);
        return [
            'income' => $inc,
            'expense' => $exp,
            'net' => $inc - $exp,
            'count' => (int) ($row['total_count'] ?? 0),
        ];
    }

    public static function find(int $userId, int $id): ?array
    {
        return Database::fetchOne(
            'SELECT * FROM transactions WHERE id = ? AND user_id = ?',
            [$id, $userId]
        );
    }

    public static function create(int $userId, array $data): int
    {
        return Database::insert(
            'INSERT INTO transactions (user_id, account_id, transfer_to_account_id, category_id, type, amount, description, notes, tags, tx_date, status, recurring_rule_id)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $userId,
                (int) $data['account_id'],
                !empty($data['transfer_to_account_id']) ? (int) $data['transfer_to_account_id'] : null,
                !empty($data['category_id']) ? (int) $data['category_id'] : null,
                $data['type'],
                $data['amount'],
                $data['description'],
                $data['notes'] ?? null,
                $data['tags'] ?? null,
                $data['tx_date'],
                $data['status'] ?? 'cleared',
                $data['recurring_rule_id'] ?? null,
            ]
        );
    }

    public static function update(int $userId, int $id, array $data): void
    {
        Database::execute(
            'UPDATE transactions
             SET account_id = ?,
                 transfer_to_account_id = ?,
                 category_id = ?,
                 type = ?,
                 amount = ?,
                 description = ?,
                 notes = ?,
                 tags = ?,
                 tx_date = ?,
                 status = ?
             WHERE id = ? AND user_id = ?',
            [
                (int) $data['account_id'],
                !empty($data['transfer_to_account_id']) ? (int) $data['transfer_to_account_id'] : null,
                !empty($data['category_id']) ? (int) $data['category_id'] : null,
                $data['type'],
                $data['amount'],
                $data['description'],
                $data['notes'] ?? null,
                $data['tags'] ?? null,
                $data['tx_date'],
                $data['status'] ?? 'cleared',
                $id,
                $userId,
            ]
        );
    }

    public static function delete(int $userId, int $id): void
    {
        Database::execute('DELETE FROM transactions WHERE id = ? AND user_id = ?', [$id, $userId]);
    }

    public static function monthTotals(int $userId, string $ym): array
    {
        $row = Database::fetchOne(
            "SELECT
                COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END), 0) AS income,
                COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) AS expense
             FROM transactions
             WHERE user_id = ? AND DATE_FORMAT(tx_date, '%Y-%m') = ?",
            [$userId, $ym]
        );
        $inc = (float) ($row['income'] ?? 0);
        $exp = (float) ($row['expense'] ?? 0);
        return [
            'income' => $inc,
            'expense' => $exp,
            'net' => $inc - $exp,
            'savings_rate' => $inc > 0 ? round((($inc - $exp) / $inc) * 100, 1) : 0.0,
        ];
    }

    public static function dailySeriesForMonth(int $userId, string $ym): array
    {
        $rows = Database::fetchAll(
            "SELECT
                DAY(tx_date) AS day_num,
                COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END), 0) AS income,
                COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) AS expense
             FROM transactions
             WHERE user_id = ? AND DATE_FORMAT(tx_date, '%Y-%m') = ? AND type IN ('income', 'expense')
             GROUP BY DAY(tx_date)
             ORDER BY day_num ASC",
            [$userId, $ym]
        );

        $map = [];
        foreach ($rows as $r) {
            $map[(int) $r['day_num']] = [
                'income' => (float) $r['income'],
                'expense' => (float) $r['expense'],
            ];
        }

        $daysInMonth = (int) date('t', strtotime($ym . '-01'));
        $series = [];
        for ($d = 1; $d <= $daysInMonth; $d++) {
            $series[] = [
                'label' => str_pad((string) $d, 2, '0', STR_PAD_LEFT),
                'income' => $map[$d]['income'] ?? 0.0,
                'expense' => $map[$d]['expense'] ?? 0.0,
            ];
        }
        return $series;
    }

    public static function monthlySeries(int $userId, int $months = 6, ?string $endYm = null): array
    {
        $endYm = $endYm ?: date('Y-m');
        $endDate = new \DateTimeImmutable($endYm . '-01');
        $startDate = $endDate->modify('-' . ($months - 1) . ' months');

        $rows = Database::fetchAll(
            "SELECT
                DATE_FORMAT(tx_date, '%Y-%m') AS ym,
                COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END), 0) AS income,
                COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) AS expense
             FROM transactions
             WHERE user_id = ?
               AND tx_date >= ?
               AND tx_date <= LAST_DAY(?)
               AND type IN ('income', 'expense')
             GROUP BY DATE_FORMAT(tx_date, '%Y-%m')
             ORDER BY ym ASC",
            [$userId, $startDate->format('Y-m-01'), $endDate->format('Y-m-01')]
        );

        $map = [];
        foreach ($rows as $r) {
            $map[$r['ym']] = [
                'income' => (float) $r['income'],
                'expense' => (float) $r['expense'],
            ];
        }

        $series = [];
        for ($i = 0; $i < $months; $i++) {
            $cur = $startDate->modify("+{$i} months");
            $ym = $cur->format('Y-m');
            $series[] = [
                'ym' => $ym,
                'label' => mb_substr(month_label_es($ym), 0, 3) . ' ' . $cur->format('y'),
                'income' => $map[$ym]['income'] ?? 0.0,
                'expense' => $map[$ym]['expense'] ?? 0.0,
            ];
        }
        return $series;
    }

    public static function breakdownByCategory(int $userId, string $ym, string $type = 'expense'): array
    {
        return Database::fetchAll(
            "SELECT
                COALESCE(c.id, 0) AS category_id,
                COALESCE(c.name, 'Sin categoría') AS name,
                COALESCE(c.color, '#64748B') AS color,
                SUM(t.amount) AS total,
                COUNT(t.id) AS tx_count
             FROM transactions t
             LEFT JOIN categories c ON c.id = t.category_id
             WHERE t.user_id = ?
               AND DATE_FORMAT(t.tx_date, '%Y-%m') = ?
               AND t.type = ?
             GROUP BY c.id, c.name, c.color
             ORDER BY total DESC",
            [$userId, $ym, $type]
        );
    }

    public static function topPresets(int $userId, int $limit = 6): array
    {
        return Database::fetchAll(
            "SELECT
                t.description,
                t.type,
                t.amount,
                t.account_id,
                t.category_id,
                c.name AS category_name,
                c.color AS category_color,
                COUNT(*) AS freq
             FROM transactions t
             LEFT JOIN categories c ON c.id = t.category_id
             WHERE t.user_id = ? AND t.type IN ('income', 'expense')
             GROUP BY t.description, t.type, t.amount, t.account_id, t.category_id, c.name, c.color
             ORDER BY freq DESC, MAX(t.id) DESC
             LIMIT ?",
            [$userId, $limit]
        );
    }

    private static function buildWhere(int $userId, array $filters): array
    {
        $clauses = ['t.user_id = ?'];
        $params = [$userId];

        if (!empty($filters['month'])) {
            $clauses[] = "DATE_FORMAT(t.tx_date, '%Y-%m') = ?";
            $params[] = $filters['month'];
        }
        if (!empty($filters['from'])) {
            $clauses[] = 't.tx_date >= ?';
            $params[] = $filters['from'];
        }
        if (!empty($filters['to'])) {
            $clauses[] = 't.tx_date <= ?';
            $params[] = $filters['to'];
        }
        if (!empty($filters['type']) && in_array($filters['type'], ['income', 'expense', 'transfer'], true)) {
            $clauses[] = 't.type = ?';
            $params[] = $filters['type'];
        }
        if (!empty($filters['account_id'])) {
            $aid = (int) $filters['account_id'];
            $clauses[] = '(t.account_id = ? OR t.transfer_to_account_id = ?)';
            $params[] = $aid;
            $params[] = $aid;
        }
        if (!empty($filters['category_id'])) {
            $clauses[] = 't.category_id = ?';
            $params[] = (int) $filters['category_id'];
        }
        if (!empty($filters['q'])) {
            $q = '%' . trim((string) $filters['q']) . '%';
            $clauses[] = '(t.description LIKE ? OR t.notes LIKE ? OR t.tags LIKE ?)';
            $params[] = $q;
            $params[] = $q;
            $params[] = $q;
        }

        return [implode(' AND ', $clauses), $params];
    }
}
