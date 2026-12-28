<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

if (!defined('APP_ROOT')) {
    http_response_code(403);
    exit('Acceso denegado.');
}

final class Category
{
    public static function all(int $userId, ?string $type = null, bool $includeArchived = false): array
    {
        $sql = 'SELECT * FROM categories WHERE user_id = ?';
        $params = [$userId];
        if ($type !== null && in_array($type, ['income', 'expense'], true)) {
            $sql .= ' AND type = ?';
            $params[] = $type;
        }
        if (!$includeArchived) {
            $sql .= ' AND is_archived = 0';
        }
        $sql .= ' ORDER BY type ASC, sort_order ASC, name ASC';
        return Database::fetchAll($sql, $params);
    }

    public static function find(int $userId, int $id): ?array
    {
        return Database::fetchOne('SELECT * FROM categories WHERE id = ? AND user_id = ?', [$id, $userId]);
    }

    public static function create(int $userId, array $data): int
    {
        return Database::insert(
            'INSERT INTO categories (user_id, name, type, color, icon) VALUES (?, ?, ?, ?, ?)',
            [
                $userId,
                $data['name'],
                $data['type'],
                $data['color'],
                $data['icon'] ?? 'tag',
            ]
        );
    }

    public static function update(int $userId, int $id, array $data): void
    {
        Database::execute(
            'UPDATE categories SET name = ?, color = ?, icon = ?, is_archived = ? WHERE id = ? AND user_id = ?',
            [
                $data['name'],
                $data['color'],
                $data['icon'] ?? 'tag',
                !empty($data['is_archived']) ? 1 : 0,
                $id,
                $userId,
            ]
        );
    }

    public static function delete(int $userId, int $id): void
    {
        Database::execute('DELETE FROM categories WHERE id = ? AND user_id = ?', [$id, $userId]);
    }

    public static function seedDefaults(int $userId): void
    {
        $defaults = [
            // Ingresos
            ['Salario / Nómina', 'income', '#0F766E', 'briefcase'],
            ['Freelance / Proyectos', 'income', '#059669', 'laptop'],
            ['Ventas / Negocio', 'income', '#0D9488', 'store'],
            ['Inversiones / Dividendos', 'income', '#0284C7', 'trending-up'],
            ['Otros Ingresos', 'income', '#65A30D', 'plus-circle'],
            // Egresos
            ['Alimentación y Mercado', 'expense', '#E05A47', 'shopping-cart'],
            ['Vivienda y Alquiler', 'expense', '#DC2626', 'home'],
            ['Servicios e Internet', 'expense', '#EA580C', 'zap'],
            ['Transporte y Combustible', 'expense', '#D97706', 'car'],
            ['Salud y Farmacia', 'expense', '#E11D48', 'heart-pulse'],
            ['Restaurantes y Café', 'expense', '#C2410C', 'utensils'],
            ['Suscripciones y Ocio', 'expense', '#B45309', 'tv'],
            ['Educación y Libros', 'expense', '#2563EB', 'book-open'],
            ['Compras y Vestimenta', 'expense', '#9333EA', 'shopping-bag'],
            ['Impuestos y Comisiones', 'expense', '#64748B', 'receipt'],
        ];

        foreach ($defaults as $i => $d) {
            Database::insert(
                'INSERT INTO categories (user_id, name, type, color, icon, sort_order) VALUES (?, ?, ?, ?, ?, ?)',
                [$userId, $d[0], $d[1], $d[2], $d[3], $i]
            );
        }
    }
}
