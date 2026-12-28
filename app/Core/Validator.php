<?php
declare(strict_types=1);

namespace App\Core;

if (!defined('APP_ROOT')) {
    http_response_code(403);
    exit('Acceso denegado.');
}

final class Validator
{
    /**
     * Evalúa expresiones aritméticas simples como "120+35.50" o "200*1.16"
     * de forma segura sin eval(). Acepta comas o puntos decimales.
     */
    public static function parseAmount(string|int|float $raw): ?float
    {
        if (is_int($raw) || is_float($raw)) {
            $val = round((float) $raw, 2);
            return is_finite($val) ? $val : null;
        }

        $str = trim($raw);
        if ($str === '') {
            return null;
        }

        // Eliminar símbolos de moneda y espacios
        $str = preg_replace('/[^\d\.,\+\-\*\/\(\)]/', '', $str) ?? '';
        if ($str === '') {
            return null;
        }

        // Si no tiene operadores aritméticos (excepto signo inicial), normalizar separador decimal
        if (!preg_match('/[\+\*\/]/', $str) && !preg_match('/(?<=\d)-/', $str)) {
            // Manejar formatos como 1.250,50 o 1,250.50 o 45,50
            if (preg_match('/^\-?\d{1,3}(\.\d{3})+,\d{1,2}$/', $str)) {
                $str = str_replace('.', '', $str);
                $str = str_replace(',', '.', $str);
            } elseif (preg_match('/^\-?\d{1,3}(,\d{3})+\.\d{1,2}$/', $str)) {
                $str = str_replace(',', '', $str);
            } elseif (substr_count($str, ',') === 1 && !str_contains($str, '.')) {
                $str = str_replace(',', '.', $str);
            }
            if (is_numeric($str)) {
                return round((float) $str, 2);
            }
            return null;
        }

        // Evaluador seguro Shunting-Yard para expresiones aritméticas básicas
        $str = str_replace(',', '.', $str);
        $result = self::evaluateExpression($str);
        if ($result === null || !is_finite($result)) {
            return null;
        }
        return round($result, 2);
    }

    private static function evaluateExpression(string $expr): ?float
    {
        $len = strlen($expr);
        $tokens = [];
        $i = 0;

        while ($i < $len) {
            $ch = $expr[$i];
            if ($ch === ' ') {
                $i++;
                continue;
            }
            if (ctype_digit($ch) || $ch === '.') {
                $num = '';
                $dots = 0;
                while ($i < $len && (ctype_digit($expr[$i]) || $expr[$i] === '.')) {
                    if ($expr[$i] === '.') {
                        $dots++;
                        if ($dots > 1) {
                            return null;
                        }
                    }
                    $num .= $expr[$i];
                    $i++;
                }
                if (!is_numeric($num)) {
                    return null;
                }
                $tokens[] = (float) $num;
                continue;
            }
            if (in_array($ch, ['+', '-', '*', '/', '(', ')'], true)) {
                // Soporte para signo negativo unario
                if ($ch === '-' && ($tokens === [] || in_array(end($tokens), ['+', '-', '*', '/', '('], true))) {
                    $tokens[] = 0.0;
                }
                $tokens[] = $ch;
                $i++;
                continue;
            }
            return null;
        }

        $output = [];
        $ops = [];
        $prec = ['+' => 1, '-' => 1, '*' => 2, '/' => 2];

        foreach ($tokens as $tok) {
            if (is_float($tok)) {
                $output[] = $tok;
            } elseif ($tok === '(') {
                $ops[] = $tok;
            } elseif ($tok === ')') {
                while ($ops !== [] && end($ops) !== '(') {
                    $output[] = array_pop($ops);
                }
                if ($ops === [] || array_pop($ops) !== '(') {
                    return null;
                }
            } else {
                while ($ops !== [] && end($ops) !== '(' && ($prec[end($ops)] ?? 0) >= ($prec[$tok] ?? 0)) {
                    $output[] = array_pop($ops);
                }
                $ops[] = $tok;
            }
        }

        while ($ops !== []) {
            $op = array_pop($ops);
            if ($op === '(') {
                return null;
            }
            $output[] = $op;
        }

        $stack = [];
        foreach ($output as $item) {
            if (is_float($item)) {
                $stack[] = $item;
                continue;
            }
            if (count($stack) < 2) {
                return null;
            }
            $b = array_pop($stack);
            $a = array_pop($stack);
            $stack[] = match ($item) {
                '+' => $a + $b,
                '-' => $a - $b,
                '*' => $a * $b,
                '/' => $b == 0.0 ? null : $a / $b,
                default => null,
            };
            if (end($stack) === null) {
                return null;
            }
        }

        return count($stack) === 1 ? (float) $stack[0] : null;
    }

    public static function validDate(string $date): bool
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return false;
        }
        [$y, $m, $d] = array_map('intval', explode('-', $date));
        return checkdate($m, $d, $y);
    }

    public static function validHexColor(string $color, string $fallback = '#0F766E'): string
    {
        return preg_match('/^#[0-9A-Fa-f]{6}$/', $color) ? strtoupper($color) : $fallback;
    }
}
