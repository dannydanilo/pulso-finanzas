<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Response;
use App\Models\User;

if (!defined('APP_ROOT')) {
    http_response_code(403);
    exit('Acceso denegado.');
}

final class AuthController
{
    public function showLogin(): void
    {
        if (Auth::check()) {
            Response::redirect('/');
        }
        Response::view('auth/login', [
            'pageTitle' => 'Iniciar sesión',
            'error' => flash('error'),
            'success' => flash('success'),
        ], 'none');
    }

    public function login(): void
    {
        Csrf::verifyRequest();
        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if ($email === '' || $password === '') {
            flash('error', 'Ingresa tu correo y contraseña.');
            Response::redirect('/login');
        }

        $res = Auth::attempt($email, $password);
        if (!$res['ok']) {
            flash('error', (string) $res['error']);
            Response::redirect('/login');
        }

        Response::redirect('/');
    }

    public function logout(): void
    {
        Csrf::verifyRequest();
        Auth::logout();
        Response::redirect('/login');
    }

    public function toggleTheme(): void
    {
        $user = Auth::requireAuth();
        Csrf::verifyRequest();
        $newTheme = ($user['theme'] === 'dark') ? 'light' : 'dark';
        User::toggleTheme((int) $user['id'], $newTheme);
        Auth::refreshUser();

        if (Response::wantsJson()) {
            Response::json(['ok' => true, 'theme' => $newTheme]);
        }
        Response::redirect($_SERVER['HTTP_REFERER'] ?? '/');
    }

    public function togglePrivacy(): void
    {
        $user = Auth::requireAuth();
        Csrf::verifyRequest();
        $newState = ((int) $user['privacy_mode'] === 1) ? false : true;
        User::togglePrivacy((int) $user['id'], $newState);
        Auth::refreshUser();

        if (Response::wantsJson()) {
            Response::json(['ok' => true, 'privacy_mode' => $newState]);
        }
        Response::redirect($_SERVER['HTTP_REFERER'] ?? '/');
    }
}
