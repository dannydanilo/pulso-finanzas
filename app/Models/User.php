<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

if (!defined('APP_ROOT')) {
    http_response_code(403);
    exit('Acceso denegado.');
}

final class User
{
    public static function find(int $id): ?array
    {
        return Database::fetchOne(
            'SELECT id, name, email, currency_code, currency_symbol, secondary_currency_code, secondary_currency_symbol, secondary_exchange_rate, theme, privacy_mode, created_at FROM users WHERE id = ?',
            [$id]
        );
    }

    public static function updatePreferences(int $userId, array $data): void
    {
        Database::execute(
            'UPDATE users
             SET name = ?,
                 currency_code = ?,
                 currency_symbol = ?,
                 secondary_currency_code = ?,
                 secondary_currency_symbol = ?,
                 secondary_exchange_rate = ?,
                 theme = ?
             WHERE id = ?',
            [
                $data['name'],
                $data['currency_code'],
                $data['currency_symbol'],
                $data['secondary_currency_code'] ?: null,
                $data['secondary_currency_symbol'] ?: null,
                $data['secondary_exchange_rate'] ?: null,
                in_array($data['theme'] ?? 'light', ['light', 'dark'], true) ? $data['theme'] : 'light',
                $userId,
            ]
        );
    }

    public static function toggleTheme(int $userId, string $theme): void
    {
        $clean = $theme === 'dark' ? 'dark' : 'light';
        Database::execute('UPDATE users SET theme = ? WHERE id = ?', [$clean, $userId]);
    }

    public static function togglePrivacy(int $userId, bool $enabled): void
    {
        Database::execute('UPDATE users SET privacy_mode = ? WHERE id = ?', [$enabled ? 1 : 0, $userId]);
    }

    public static function updatePassword(int $userId, string $newPassword): void
    {
        $hash = password_hash($newPassword, PASSWORD_DEFAULT);
        Database::execute('UPDATE users SET password_hash = ? WHERE id = ?', [$hash, $userId]);
    }
}
