<?php
declare(strict_types=1);

namespace App\Core;

if (!defined('APP_ROOT')) {
    http_response_code(403);
    exit('Acceso denegado.');
}

final class Auth
{
    private static ?array $cachedUser = null;

    public static function check(): bool
    {
        return !empty($_SESSION['user_id']) && self::user() !== null;
    }

    public static function id(): ?int
    {
        $user = self::user();
        return $user ? (int) $user['id'] : null;
    }

    public static function user(): ?array
    {
        if (self::$cachedUser !== null) {
            return self::$cachedUser;
        }
        $uid = (int) ($_SESSION['user_id'] ?? 0);
        if ($uid <= 0 || !APP_INSTALLED) {
            return null;
        }
        $user = Database::fetchOne(
            'SELECT id, name, email, currency_code, currency_symbol, secondary_currency_code, secondary_currency_symbol, secondary_exchange_rate, theme, privacy_mode, created_at FROM users WHERE id = ?',
            [$uid]
        );
        if (!$user) {
            unset($_SESSION['user_id']);
            return null;
        }
        self::$cachedUser = $user;
        return $user;
    }

    public static function refreshUser(): void
    {
        self::$cachedUser = null;
    }

    public static function requireAuth(): array
    {
        $user = self::user();
        if ($user !== null) {
            return $user;
        }
        if (Response::wantsJson()) {
            Response::json(['ok' => false, 'error' => 'No autenticado.'], 401);
        }
        Response::redirect('/login');
    }

    public static function attempt(string $email, string $password): array
    {
        $ip = self::clientIp();
        $lockCheck = self::checkRateLimit($ip);
        if ($lockCheck !== null) {
            return ['ok' => false, 'error' => $lockCheck];
        }

        $user = Database::fetchOne('SELECT * FROM users WHERE email = ?', [mb_strtolower(trim($email))]);
        if (!$user || !password_verify($password, $user['password_hash'])) {
            self::recordFailedAttempt($ip);
            return ['ok' => false, 'error' => 'Correo o contraseña incorrectos.'];
        }

        // Rehash si el algoritmo por defecto de PHP cambió
        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            $newHash = password_hash($password, PASSWORD_DEFAULT);
            Database::execute('UPDATE users SET password_hash = ? WHERE id = ?', [$newHash, $user['id']]);
        }

        self::clearAttempts($ip);
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        self::$cachedUser = null;
        return ['ok' => true];
    }

    public static function loginById(int $userId): void
    {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $userId;
        self::$cachedUser = null;
    }

    public static function logout(): void
    {
        self::$cachedUser = null;
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                (bool) $params['secure'],
                (bool) $params['httponly']
            );
        }
        session_destroy();
    }

    private static function clientIp(): string
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        return substr((string) $ip, 0, 45);
    }

    private static function checkRateLimit(string $ip): ?string
    {
        $row = Database::fetchOne('SELECT attempts, locked_until FROM login_attempts WHERE ip_address = ?', [$ip]);
        if (!$row || empty($row['locked_until'])) {
            return null;
        }
        $lockedUntil = strtotime((string) $row['locked_until']);
        if ($lockedUntil !== false && $lockedUntil > time()) {
            $mins = max(1, (int) ceil(($lockedUntil - time()) / 60));
            return "Demasiados intentos fallidos. Intenta de nuevo en {$mins} min.";
        }
        return null;
    }

    private static function recordFailedAttempt(string $ip): void
    {
        $row = Database::fetchOne('SELECT attempts FROM login_attempts WHERE ip_address = ?', [$ip]);
        $attempts = $row ? ((int) $row['attempts'] + 1) : 1;
        $lockedUntil = $attempts >= 5 ? date('Y-m-d H:i:s', time() + 300) : null;

        Database::execute(
            'INSERT INTO login_attempts (ip_address, attempts, locked_until) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE attempts = VALUES(attempts), locked_until = VALUES(locked_until)',
            [$ip, $attempts, $lockedUntil]
        );
    }

    private static function clearAttempts(string $ip): void
    {
        Database::execute('DELETE FROM login_attempts WHERE ip_address = ?', [$ip]);
    }
}
