<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

if (!defined('APP_ROOT')) {
    http_response_code(403);
    exit('Acceso denegado.');
}

final class SavingsGoal
{
    public static function all(int $userId): array
    {
        $rows = Database::fetchAll(
            'SELECT * FROM savings_goals WHERE user_id = ? ORDER BY is_completed ASC, target_date IS NULL ASC, target_date ASC, id DESC',
            [$userId]
        );
        foreach ($rows as &$g) {
            $target = (float) $g['target_amount'];
            $current = (float) $g['current_amount'];
            $g['pct'] = $target > 0 ? min(100.0, round(($current / $target) * 100, 1)) : 0.0;
            $g['remaining'] = max(0.0, $target - $current);
        }
        return $rows;
    }

    public static function find(int $userId, int $id): ?array
    {
        return Database::fetchOne('SELECT * FROM savings_goals WHERE id = ? AND user_id = ?', [$id, $userId]);
    }

    public static function create(int $userId, array $data): int
    {
        $isCompleted = $data['current_amount'] >= $data['target_amount'] ? 1 : 0;
        return Database::insert(
            'INSERT INTO savings_goals (user_id, name, target_amount, current_amount, target_date, color, is_completed)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            [
                $userId,
                $data['name'],
                $data['target_amount'],
                $data['current_amount'],
                $data['target_date'] ?: null,
                $data['color'],
                $isCompleted,
            ]
        );
    }

    public static function contribute(int $userId, int $id, float $delta): bool
    {
        $goal = self::find($userId, $id);
        if (!$goal) {
            return false;
        }
        $newAmount = max(0.0, (float) $goal['current_amount'] + $delta);
        $isCompleted = $newAmount >= (float) $goal['target_amount'] ? 1 : 0;
        Database::execute(
            'UPDATE savings_goals SET current_amount = ?, is_completed = ? WHERE id = ? AND user_id = ?',
            [$newAmount, $isCompleted, $id, $userId]
        );
        return true;
    }

    public static function delete(int $userId, int $id): void
    {
        Database::execute('DELETE FROM savings_goals WHERE id = ? AND user_id = ?', [$id, $userId]);
    }
}
