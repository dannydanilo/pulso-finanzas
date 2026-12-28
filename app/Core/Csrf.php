<?php
declare(strict_types=1);

namespace App\Core;

if (!defined('APP_ROOT')) {
    http_response_code(403);
    exit('Acceso denegado.');
}

final class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }
        return (string) $_SESSION['_csrf_token'];
    }

    public static function field(): string
    {
        return '<input type="hidden" name="_csrf" value="' . e(self::token()) . '">';
    }

    public static function verify(?string $submitted): bool
    {
        $expected = $_SESSION['_csrf_token'] ?? '';
        if ($expected === '' || !is_string($submitted) || $submitted === '') {
            return false;
        }
        return hash_equals($expected, $submitted);
    }

    public static function verifyRequest(): void
    {
        $token = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
        if (!self::verify(is_string($token) ? $token : null)) {
            if (Response::wantsJson()) {
                Response::json(['ok' => false, 'error' => 'Sesión expirada o token de seguridad inválido. Recarga la página.'], 419);
            }
            http_response_code(419);
            exit('Token CSRF inválido. Por favor vuelve atrás y recarga la página.');
        }
    }
}
