<?php
declare(strict_types=1);

namespace App\Core;

if (!defined('APP_ROOT')) {
    http_response_code(403);
    exit('Acceso denegado.');
}

final class Config
{
    private static array $data = [];

    public static function load(array $config): void
    {
        self::$data = $config;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $segments = explode('.', $key);
        $current = self::$data;
        foreach ($segments as $segment) {
            if (!is_array($current) || !array_key_exists($segment, $current)) {
                return $default;
            }
            $current = $current[$segment];
        }
        return $current;
    }

    public static function writeConfigFile(array $config): bool
    {
        $path = APP_ROOT . '/config/config.php';
        $exported = var_export($config, true);
        $content = "<?php\n"
            . "declare(strict_types=1);\n\n"
            . "if (!defined('APP_ROOT')) {\n"
            . "    http_response_code(403);\n"
            . "    exit('Acceso denegado.');\n"
            . "}\n\n"
            . "return {$exported};\n";

        $written = @file_put_contents($path, $content, LOCK_EX);
        if ($written === false) {
            return false;
        }
        @chmod($path, 0640);
        self::$data = $config;
        return true;
    }
}
