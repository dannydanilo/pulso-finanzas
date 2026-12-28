<?php
declare(strict_types=1);

if (!defined('APP_ROOT')) {
    http_response_code(403);
    exit('Acceso denegado.');
}

function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function base_path(): string
{
    static $basePath = null;
    if ($basePath !== null) {
        return $basePath;
    }
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
    $dir = dirname($scriptName);
    if ($dir === '/' || $dir === '\\' || $dir === '.') {
        $basePath = '';
    } else {
        $basePath = rtrim($dir, '/');
    }
    return $basePath;
}

function url(string $path = '/'): string
{
    $base = base_path();
    $path = '/' . ltrim($path, '/');
    if ($path === '/') {
        return ($base === '' ? '/' : $base . '/');
    }
    return $base . $path;
}

function asset(string $path): string
{
    $clean = ltrim($path, '/');
    $full = APP_ROOT . '/assets/' . $clean;
    $v = is_file($full) ? (string) filemtime($full) : '1';
    return base_path() . '/assets/' . $clean . '?v=' . $v;
}

function current_route(): string
{
    if (isset($_GET['route']) && is_string($_GET['route'])) {
        $route = '/' . ltrim($_GET['route'], '/');
        return $route === '' ? '/' : (rtrim($route, '/') ?: '/');
    }
    $uri = $_SERVER['REQUEST_URI'] ?? '/';
    $path = parse_url($uri, PHP_URL_PATH) ?: '/';
    $base = base_path();
    if ($base !== '' && str_starts_with($path, $base)) {
        $path = substr($path, strlen($base));
    }
    if ($path === '/index.php') {
        $path = '/';
    }
    $path = '/' . ltrim($path, '/');
    return $path === '/' ? '/' : (rtrim($path, '/') ?: '/');
}

function format_money(float|string|int $amount, string $symbol = '$', bool $showPlus = false): string
{
    $num = (float) $amount;
    $abs = number_format(abs($num), 2, ',', '.');
    if ($num < 0) {
        return '-' . $symbol . $abs;
    }
    if ($showPlus && $num > 0) {
        return '+' . $symbol . $abs;
    }
    return $symbol . $abs;
}

function format_date_es(string $date): string
{
    static $months = [
        1 => 'ene', 2 => 'feb', 3 => 'mar', 4 => 'abr',
        5 => 'may', 6 => 'jun', 7 => 'jul', 8 => 'ago',
        9 => 'sep', 10 => 'oct', 11 => 'nov', 12 => 'dic',
    ];
    $ts = strtotime($date);
    if ($ts === false) {
        return $date;
    }
    $d = (int) date('j', $ts);
    $m = $months[(int) date('n', $ts)] ?? date('M', $ts);
    $y = date('Y', $ts);
    $currentYear = date('Y');
    return $y === $currentYear ? "{$d} {$m}" : "{$d} {$m} {$y}";
}

function month_label_es(string $ym): string
{
    static $months = [
        '01' => 'Enero', '02' => 'Febrero', '03' => 'Marzo', '04' => 'Abril',
        '05' => 'Mayo', '06' => 'Junio', '07' => 'Julio', '08' => 'Agosto',
        '09' => 'Septiembre', '10' => 'Octubre', '11' => 'Noviembre', '12' => 'Diciembre',
    ];
    if (!preg_match('/^(\d{4})-(\d{2})$/', $ym, $m)) {
        return $ym;
    }
    return ($months[$m[2]] ?? $m[2]) . ' ' . $m[1];
}

function flash(string $key, ?string $message = null): ?string
{
    if ($message !== null) {
        $_SESSION['_flash'][$key] = $message;
        return null;
    }
    if (isset($_SESSION['_flash'][$key])) {
        $val = (string) $_SESSION['_flash'][$key];
        unset($_SESSION['_flash'][$key]);
        return $val;
    }
    return null;
}

function json_encode_safe(mixed $data): string
{
    return json_encode($data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?: '{}';
}
