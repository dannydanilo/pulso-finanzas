<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

if (!defined('APP_ROOT')) {
    http_response_code(403);
    exit('Acceso denegado.');
}

final class Account
{
    public const TYPES = [
        'bank' => 'Cuenta Bancaria',
        'cash' => 'Efectivo',
        'digital' => 'Billetera Digital',
        'savings' => 'Ahorros',
        'credit' => 'Tarjeta de Crédito',
    ];

    public static function allWithBalance(int $userId, bool $includeArchived = false): array
    {
        $archiveClause = $includeArchived ? '' : 'AND a.is_archived = 0';
        $sql = "
            SELECT
                a.*,
                (
                    a.initial_balance
                    + COALESCE((SELECT SUM(t.amount) FROM transactions t WHERE t.user_id = a.user_id AND t.account_id = a.id AND t.type = 'income'), 0)
                    - COALESCE((SELECT SUM(t.amount) FROM transactions t WHERE t.user_id = a.user_id AND t.account_id = a.id AND t.type = 'expense'), 0)
                    - COALESCE((SELECT SUM(t.amount) FROM transactions t WHERE t.user_id = a.user_id AND t.account_id = a.id AND t.type = 'transfer'), 0)
                    + COALESCE((SELECT SUM(t.amount) FROM transactions t WHERE t.user_id = a.user_id AND t.transfer_to_account_id = a.id AND t.type = 'transfer'), 0)
                ) AS current_balance,
                (
                    SELECT COUNT(*) FROM transactions t
                    WHERE t.user_id = a.user_id AND (t.account_id = a.id OR t.transfer_to_account_id = a.id)
                ) AS tx_count
            FROM accounts a
            WHERE a.user_id = ? {$archiveClause}
            ORDER BY a.is_archived ASC, a.sort_order ASC, a.id ASC
        ";
        return Database::fetchAll($sql, [$userId]);
    }

    public static function find(int $userId, int $id): ?array
    {
        return Database::fetchOne('SELECT * FROM accounts WHERE id = ? AND user_id = ?', [$id, $userId]);
    }

    public static function create(int $userId, array $data): int
    {
        return Database::insert(
            'INSERT INTO accounts (user_id, name, type, initial_balance, color, icon, include_in_net_worth)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            [
                $userId,
                $data['name'],
                $data['type'],
                $data['initial_balance'],
                $data['color'],
                $data['icon'] ?? 'wallet',
                $data['include_in_net_worth'] ? 1 : 0,
            ]
        );
    }

    public static function update(int $userId, int $id, array $data): void
    {
        Database::execute(
            'UPDATE accounts
             SET name = ?, type = ?, initial_balance = ?, color = ?, include_in_net_worth = ?, is_archived = ?
             WHERE id = ? AND user_id = ?',
            [
                $data['name'],
                $data['type'],
                $data['initial_balance'],
                $data['color'],
                $data['include_in_net_worth'] ? 1 : 0,
                !empty($data['is_archived']) ? 1 : 0,
                $id,
                $userId,
            ]
        );
    }

    public static function delete(int $userId, int $id): bool
    {
        $used = Database::fetchOne(
            'SELECT COUNT(*) AS cnt FROM transactions WHERE user_id = ? AND (account_id = ? OR transfer_to_account_id = ?)',
            [$userId, $id, $id]
        );
        if ((int) ($used['cnt'] ?? 0) > 0) {
            return false;
        }
        Database::execute('DELETE FROM accounts WHERE id = ? AND user_id = ?', [$id, $userId]);
        return true;
    }

    public static function netWorth(int $userId): float
    {
        $accounts = self::allWithBalance($userId, false);
        $total = 0.0;
        foreach ($accounts as $acc) {
            if ((int) $acc['include_in_net_worth'] === 1) {
                $total += (float) $acc['current_balance'];
            }
        }
        return round($total, 2);
    }

    public static function seedDefaults(int $userId): void
    {
        $defaults = [
            ['Cuenta Principal', 'bank', 0.00, '#0F766E', 'landmark', 1],
            ['Efectivo', 'cash', 0.00, '#D97706', 'banknote', 1],
            ['Billetera Digital', 'digital', 0.00, '#2563EB', 'smartphone', 1],
        ];
        foreach ($defaults as $i => $d) {
            Database::insert(
                'INSERT INTO accounts (user_id, name, type, initial_balance, color, icon, include_in_net_worth, sort_order)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                [$userId, $d[0], $d[1], $d[2], $d[3], $d[4], $d[5], $i]
            );
        }
    }
}
