<?php
declare(strict_types=1);

namespace App\Core;

if (!defined('APP_ROOT')) {
    http_response_code(403);
    exit('Acceso denegado.');
}

final class Response
{
    public static function wantsJson(): bool
    {
        $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
        $xhr = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '';
        return str_contains($accept, 'application/json')
            || strtolower($xhr) === 'xmlhttprequest'
            || str_starts_with(current_route(), '/api/');
    }

    public static function json(array $payload, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode_safe($payload);
        exit;
    }

    public static function redirect(string $path): never
    {
        $target = str_starts_with($path, 'http') ? $path : url($path);
        header('Location: ' . $target);
        exit;
    }

    public static function view(string $view, array $data = [], string $layout = 'app'): void
    {
        extract($data, EXTR_SKIP);
        $viewFile = APP_ROOT . '/app/Views/' . $view . '.php';
        if (!is_file($viewFile)) {
            http_response_code(500);
            exit('Vista no encontrada.');
        }

        if ($layout === 'app') {
            require APP_ROOT . '/app/Views/layout/header.php';
            require $viewFile;
            require APP_ROOT . '/app/Views/layout/footer.php';
            return;
        }

        require $viewFile;
    }
}
