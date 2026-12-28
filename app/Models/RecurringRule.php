<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

if (!defined('APP_ROOT')) {
    http_response_code(403);
    exit('Acceso denegado.');
}

final class RecurringRule
{
    public const FREQUENCIES = [
        'weekly' => 'Semanal',
        'biweekly' => 'Quincenal',
        'monthly' => 'Mensual',
        'yearly' => 'Anual',
    ];

    public static function all(int $userId): array
    {
        return Database::fetchAll(
            'SELECT r.*, a.name AS account_name, c.name AS category_name, c.color AS category_color
             FROM recurring_rules r
             INNER JOIN accounts a ON a.id = r.account_id
             LEFT JOIN categories c ON c.id = r.category_id
             WHERE r.user_id = ?
             ORDER BY r.is_active DESC, r.next_due_date ASC',
            [$userId]
        );
    }

    public static function dueSoon(int $userId, int $daysAhead = 14): array
    {
        $limitDate = date('Y-m-d', strtotime("+{$daysAhead} days"));
        return Database::fetchAll(
            'SELECT r.*, a.name AS account_name, c.name AS category_name, c.color AS category_color
             FROM recurring_rules r
             INNER JOIN accounts a ON a.id = r.account_id
             LEFT JOIN categories c ON c.id = r.category_id
             WHERE r.user_id = ? AND r.is_active = 1 AND r.next_due_date <= ?
             ORDER BY r.next_due_date ASC',
            [$userId, $limitDate]
        );
    }

    public static function find(int $userId, int $id): ?array
    {
        return Database::fetchOne('SELECT * FROM recurring_rules WHERE id = ? AND user_id = ?', [$id, $userId]);
    }

    public static function create(int $userId, array $data): int
    {
        return Database::insert(
            'INSERT INTO recurring_rules (user_id, account_id, category_id, type, amount, description, frequency, next_due_date, auto_post, is_active)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1)',
            [
                $userId,
                (int) $data['account_id'],
                !empty($data['category_id']) ? (int) $data['category_id'] : null,
                $data['type'],
                $data['amount'],
                $data['description'],
                $data['frequency'],
                $data['next_due_date'],
                !empty($data['auto_post']) ? 1 : 0,
            ]
        );
    }

    public static function toggle(int $userId, int $id): void
    {
        Database::execute(
            'UPDATE recurring_rules SET is_active = IF(is_active = 1, 0, 1) WHERE id = ? AND user_id = ?',
            [$id, $userId]
        );
    }

    public static function delete(int $userId, int $id): void
    {
        Database::execute('DELETE FROM recurring_rules WHERE id = ? AND user_id = ?', [$id, $userId]);
    }

    /**
     * Registra una ocurrencia de la regla y avanza next_due_date.
     */
    public static function postOccurrence(int $userId, int $ruleId): bool
    {
        $rule = self::find($userId, $ruleId);
        if (!$rule || (int) $rule['is_active'] !== 1) {
            return false;
        }

        return (bool) Database::transaction(function () use ($userId, $rule) {
            Transaction::create($userId, [
                'account_id' => $rule['account_id'],
                'category_id' => $rule['category_id'],
                'type' => $rule['type'],
                'amount' => $rule['amount'],
                'description' => $rule['description'],
                'notes' => 'Generado desde regla recurrente',
                'tags' => 'recurrente',
                'tx_date' => $rule['next_due_date'],
                'recurring_rule_id' => $rule['id'],
            ]);

            $nextDate = self::advanceDate((string) $rule['next_due_date'], (string) $rule['frequency']);
            Database::execute(
                'UPDATE recurring_rules SET next_due_date = ? WHERE id = ? AND user_id = ?',
                [$nextDate, $rule['id'], $userId]
            );
            return true;
        });
    }

    /**
     * Procesa automáticamente reglas vencidas marcadas con auto_post = 1 (máx 12 ocurrencias por regla por seguridad).
     */
    public static function processAutoDue(int $userId): int
    {
        $today = date('Y-m-d');
        $rules = Database::fetchAll(
            'SELECT * FROM recurring_rules WHERE user_id = ? AND is_active = 1 AND auto_post = 1 AND next_due_date <= ?',
            [$userId, $today]
        );

        $posted = 0;
        foreach ($rules as $rule) {
            $guard = 0;
            $due = (string) $rule['next_due_date'];
            while ($due <= $today && $guard < 12) {
                self::postOccurrence($userId, (int) $rule['id']);
                $due = self::advanceDate($due, (string) $rule['frequency']);
                $posted++;
                $guard++;
            }
        }
        return $posted;
    }

    public static function advanceDate(string $date, string $frequency): string
    {
        $dt = new \DateTimeImmutable($date);
        return match ($frequency) {
            'weekly' => $dt->modify('+7 days')->format('Y-m-d'),
            'biweekly' => $dt->modify('+14 days')->format('Y-m-d'),
            'yearly' => $dt->modify('+1 year')->format('Y-m-d'),
            default => $dt->modify('+1 month')->format('Y-m-d'),
        };
    }
}
