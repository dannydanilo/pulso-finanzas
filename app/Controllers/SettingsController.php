<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Response;
use App\Models\User;
use App\Services\DemoSeeder;
use App\Services\ExportService;

if (!defined('APP_ROOT')) {
    http_response_code(403);
    exit('Acceso denegado.');
}

final class SettingsController
{
    public const CURRENCIES = [
        'USD' => ['label' => 'Dólar estadounidense (USD)', 'symbol' => '$'],
        'EUR' => ['label' => 'Euro (EUR)', 'symbol' => '€'],
        'VES' => ['label' => 'Bolívar (VES)', 'symbol' => 'Bs.'],
        'MXN' => ['label' => 'Peso mexicano (MXN)', 'symbol' => '$'],
        'COP' => ['label' => 'Peso colombiano (COP)', 'symbol' => '$'],
        'ARS' => ['label' => 'Peso argentino (ARS)', 'symbol' => '$'],
        'CLP' => ['label' => 'Peso chileno (CLP)', 'symbol' => '$'],
        'PEN' => ['label' => 'Sol peruano (PEN)', 'symbol' => 'S/'],
        'DOP' => ['label' => 'Peso dominicano (DOP)', 'symbol' => 'RD$'],
    ];

    public function index(): void
    {
        $user = Auth::requireAuth();
        Response::view('settings/index', [
            'pageTitle' => 'Configuración y Respaldos',
            'activeNav' => 'settings',
            'user' => $user,
            'currencies' => self::CURRENCIES,
        ]);
    }

    public function updateProfile(): void
    {
        $user = Auth::requireAuth();
        Csrf::verifyRequest();
        $userId = (int) $user['id'];

        $name = trim((string) ($_POST['name'] ?? ''));
        $currencyCode = strtoupper(trim((string) ($_POST['currency_code'] ?? 'USD')));
        $currencySymbol = trim((string) ($_POST['currency_symbol'] ?? '$'));
        $secCode = strtoupper(trim((string) ($_POST['secondary_currency_code'] ?? '')));
        $secSymbol = trim((string) ($_POST['secondary_currency_symbol'] ?? ''));
        $secRate = (float) str_replace(',', '.', (string) ($_POST['secondary_exchange_rate'] ?? '0'));
        $theme = (string) ($_POST['theme'] ?? 'light');

        if ($name === '' || $currencyCode === '' || $currencySymbol === '') {
            flash('error', 'Nombre y moneda principal son obligatorios.');
            Response::redirect('/configuracion');
        }

        User::updatePreferences($userId, [
            'name' => mb_substr($name, 0, 100),
            'currency_code' => mb_substr($currencyCode, 0, 10),
            'currency_symbol' => mb_substr($currencySymbol, 0, 10),
            'secondary_currency_code' => $secCode !== '' && $secRate > 0 ? mb_substr($secCode, 0, 10) : null,
            'secondary_currency_symbol' => $secCode !== '' && $secRate > 0 ? ($secSymbol ?: $secCode) : null,
            'secondary_exchange_rate' => $secCode !== '' && $secRate > 0 ? round($secRate, 4) : null,
            'theme' => $theme,
        ]);

        Auth::refreshUser();
        flash('success', 'Preferencias actualizadas.');
        Response::redirect('/configuracion');
    }

    public function updatePassword(): void
    {
        $user = Auth::requireAuth();
        Csrf::verifyRequest();
        $userId = (int) $user['id'];

        $current = (string) ($_POST['current_password'] ?? '');
        $new = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');

        $row = Database::fetchOne('SELECT password_hash FROM users WHERE id = ?', [$userId]);
        if (!$row || !password_verify($current, $row['password_hash'])) {
            flash('error', 'La contraseña actual no es correcta.');
            Response::redirect('/configuracion');
        }
        if (strlen($new) < 8 || $new !== $confirm) {
            flash('error', 'La nueva contraseña debe tener al menos 8 caracteres y coincidir.');
            Response::redirect('/configuracion');
        }

        User::updatePassword($userId, $new);
        flash('success', 'Contraseña actualizada con éxito.');
        Response::redirect('/configuracion');
    }

    public function backupJson(): void
    {
        $user = Auth::requireAuth();
        ExportService::downloadJsonBackup((int) $user['id']);
    }

    public function loadDemo(): void
    {
        $user = Auth::requireAuth();
        Csrf::verifyRequest();
        DemoSeeder::seed((int) $user['id']);
        flash('success', 'Se cargaron datos de demostración realistas.');
        Response::redirect('/');
    }

    public function clearData(): void
    {
        $user = Auth::requireAuth();
        Csrf::verifyRequest();
        $userId = (int) $user['id'];

        if (($_POST['confirm_text'] ?? '') !== 'REINICIAR') {
            flash('error', 'Escribe REINICIAR exactamente para confirmar la limpieza.');
            Response::redirect('/configuracion');
        }

        Database::transaction(function () use ($userId): void {
            Database::execute('DELETE FROM transactions WHERE user_id = ?', [$userId]);
            Database::execute('DELETE FROM budgets WHERE user_id = ?', [$userId]);
            Database::execute('DELETE FROM recurring_rules WHERE user_id = ?', [$userId]);
            Database::execute('DELETE FROM savings_goals WHERE user_id = ?', [$userId]);
            Database::execute('UPDATE accounts SET initial_balance = 0 WHERE user_id = ?', [$userId]);
        });

        flash('success', 'Todos tus movimientos, metas y presupuestos fueron limpiados.');
        Response::redirect('/');
    }
}
