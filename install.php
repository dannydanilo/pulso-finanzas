<?php
declare(strict_types=1);

require_once __DIR__ . '/app/bootstrap.php';

use App\Core\Auth;
use App\Core\Config;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Response;
use App\Models\Account;
use App\Models\Category;
use App\Services\DemoSeeder;

if (APP_INSTALLED) {
    Response::redirect('/');
}

$checks = [
    'php' => version_compare(PHP_VERSION, '8.1.0', '>='),
    'pdo_mysql' => extension_loaded('pdo_mysql'),
    'mbstring' => extension_loaded('mbstring'),
    'json' => extension_loaded('json'),
    'config_writable' => is_writable(APP_ROOT . '/config'),
    'storage_writable' => is_writable(APP_ROOT . '/storage'),
];
$allChecksOk = !in_array(false, $checks, true);

$currencies = [
    'USD' => ['label' => 'Dólar (USD $)', 'symbol' => '$'],
    'EUR' => ['label' => 'Euro (EUR €)', 'symbol' => '€'],
    'VES' => ['label' => 'Bolívar (VES Bs.)', 'symbol' => 'Bs.'],
    'MXN' => ['label' => 'Peso mexicano (MXN $)', 'symbol' => '$'],
    'COP' => ['label' => 'Peso colombiano (COP $)', 'symbol' => '$'],
    'ARS' => ['label' => 'Peso argentino (ARS $)', 'symbol' => '$'],
    'CLP' => ['label' => 'Peso chileno (CLP $)', 'symbol' => '$'],
    'PEN' => ['label' => 'Sol peruano (PEN S/)', 'symbol' => 'S/'],
];

$error = null;
$form = [
    'db_host' => (string) ($_POST['db_host'] ?? '127.0.0.1'),
    'db_port' => (string) ($_POST['db_port'] ?? '3306'),
    'db_name' => (string) ($_POST['db_name'] ?? 'pulso_finanzas'),
    'db_user' => (string) ($_POST['db_user'] ?? ''),
    'db_pass' => (string) ($_POST['db_pass'] ?? ''),
    'admin_name' => (string) ($_POST['admin_name'] ?? ''),
    'admin_email' => (string) ($_POST['admin_email'] ?? ''),
    'currency_code' => (string) ($_POST['currency_code'] ?? 'USD'),
    'timezone' => (string) ($_POST['timezone'] ?? 'America/Caracas'),
    'load_demo' => isset($_POST['load_demo']) ? '1' : '0',
];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    Csrf::verifyRequest();

    $host = trim($form['db_host']);
    $port = max(1, (int) $form['db_port']);
    $dbName = trim($form['db_name']);
    $dbUser = trim($form['db_user']);
    $dbPass = $form['db_pass'];

    $adminName = trim($form['admin_name']);
    $adminEmail = mb_strtolower(trim($form['admin_email']));
    $adminPass = (string) ($_POST['admin_password'] ?? '');
    $currencyCode = array_key_exists($form['currency_code'], $currencies) ? $form['currency_code'] : 'USD';
    $currencySymbol = $currencies[$currencyCode]['symbol'];
    $timezone = in_array($form['timezone'], timezone_identifiers_list(), true) ? $form['timezone'] : 'America/Caracas';

    if (!$allChecksOk) {
        $error = 'Tu servidor no cumple todos los requisitos mínimos marcados en rojo.';
    } elseif ($host === '' || $dbName === '' || $dbUser === '') {
        $error = 'Completa los datos de conexión a MySQL.';
    } elseif ($adminName === '' || !filter_var($adminEmail, FILTER_VALIDATE_EMAIL) || strlen($adminPass) < 8) {
        $error = 'Ingresa un nombre, correo válido y una contraseña de al menos 8 caracteres.';
    } else {
        try {
            // Intentar conectar directamente a la BD; si no existe, intentar crearla si el usuario tiene permisos
            try {
                $pdo = Database::testConnection($host, $port, $dbName, $dbUser, $dbPass);
            } catch (\PDOException $e) {
                $pdoRoot = new \PDO(
                    "mysql:host={$host};port={$port};charset=utf8mb4",
                    $dbUser,
                    $dbPass,
                    [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION]
                );
                $safeDb = str_replace('`', '', $dbName);
                $pdoRoot->exec("CREATE DATABASE IF NOT EXISTS `{$safeDb}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                $pdo = Database::testConnection($host, $port, $dbName, $dbUser, $dbPass);
            }

            // Ejecutar schema.sql
            $schemaSql = file_get_contents(APP_ROOT . '/database/schema.sql');
            if ($schemaSql === false) {
                throw new \RuntimeException('No se pudo leer database/schema.sql');
            }
            // Dividir sentencias SQL limpiamente
            $statements = array_filter(array_map('trim', preg_split('/;\s*[\r\n]+/', $schemaSql) ?: []));
            foreach ($statements as $stmtSql) {
                if ($stmtSql !== '' && !str_starts_with($stmtSql, '--')) {
                    $pdo->exec($stmtSql);
                }
            }

            // Guardar configuración
            $cfg = [
                'app' => [
                    'name' => 'Pulso',
                    'env' => 'production',
                    'timezone' => $timezone,
                    'installed_at' => date('Y-m-d H:i:s'),
                    'app_key' => bin2hex(random_bytes(32)),
                ],
                'db' => [
                    'host' => $host,
                    'port' => $port,
                    'database' => $dbName,
                    'username' => $dbUser,
                    'password' => $dbPass,
                    'charset' => 'utf8mb4',
                ],
            ];

            if (!Config::writeConfigFile($cfg)) {
                throw new \RuntimeException('No se pudo escribir config/config.php. Verifica permisos de escritura en /config.');
            }

            // Crear usuario administrador si no existe todavía
            $existing = $pdo->prepare('SELECT id FROM users WHERE email = ?');
            $existing->execute([$adminEmail]);
            $row = $existing->fetch(\PDO::FETCH_ASSOC);

            if (!$row) {
                $ins = $pdo->prepare(
                    'INSERT INTO users (name, email, password_hash, currency_code, currency_symbol) VALUES (?, ?, ?, ?, ?)'
                );
                $ins->execute([
                    $adminName,
                    $adminEmail,
                    password_hash($adminPass, PASSWORD_DEFAULT),
                    $currencyCode,
                    $currencySymbol,
                ]);
                $userId = (int) $pdo->lastInsertId();

                Account::seedDefaults($userId);
                Category::seedDefaults($userId);

                if ($form['load_demo'] === '1') {
                    DemoSeeder::seed($userId);
                }
            } else {
                $userId = (int) $row['id'];
            }

            Auth::loginById($userId);
            flash('success', '¡Pulso instalado correctamente en tu dominio! Bienvenido.');
            Response::redirect('/');
        } catch (\Throwable $e) {
            $error = 'Error durante la instalación: ' . $e->getMessage();
        }
    }
}
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Instalador — Pulso Finanzas</title>
    <link rel="icon" href="<?= e(asset('img/favicon.svg')) ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body class="auth-body">
<div class="install-shell">
    <div class="install-header">
        <div class="brand-lockup">
            <img src="<?= e(asset('img/favicon.svg')) ?>" alt="Pulso" class="brand-mark">
            <div>
                <div class="brand-name">Pulso</div>
                <div class="brand-tag">Control de Ingresos y Egresos · Self-Hosted</div>
            </div>
        </div>
        <span class="badge badge-neutral">Instalación guiada</span>
    </div>

    <div class="install-grid">
        <div class="card install-checks">
            <h2>1. Verificación del servidor</h2>
            <p class="muted">Comprobamos que tu hosting o VPS esté listo para ejecutar Pulso.</p>
            <ul class="check-list">
                <li class="<?= $checks['php'] ? 'ok' : 'fail' ?>">
                    <span>PHP 8.1+ (actual: <?= e(PHP_VERSION) ?>)</span>
                    <strong><?= $checks['php'] ? 'OK' : 'Falta' ?></strong>
                </li>
                <li class="<?= $checks['pdo_mysql'] ? 'ok' : 'fail' ?>">
                    <span>Extensión PDO MySQL</span>
                    <strong><?= $checks['pdo_mysql'] ? 'OK' : 'Falta' ?></strong>
                </li>
                <li class="<?= $checks['mbstring'] ? 'ok' : 'fail' ?>">
                    <span>Extensión mbstring</span>
                    <strong><?= $checks['mbstring'] ? 'OK' : 'Falta' ?></strong>
                </li>
                <li class="<?= $checks['config_writable'] ? 'ok' : 'fail' ?>">
                    <span>Carpeta <code>/config</code> escribible</span>
                    <strong><?= $checks['config_writable'] ? 'OK' : 'Sin permisos' ?></strong>
                </li>
                <li class="<?= $checks['storage_writable'] ? 'ok' : 'fail' ?>">
                    <span>Carpeta <code>/storage</code> escribible</span>
                    <strong><?= $checks['storage_writable'] ? 'OK' : 'Sin permisos' ?></strong>
                </li>
            </ul>
            <div class="install-tip">
                <strong>Tip de dominio propio:</strong> Crea primero tu base de datos y usuario MySQL en cPanel / Plesk / phpMyAdmin, o usa un usuario con permisos de creación.
            </div>
        </div>

        <form method="post" action="<?= e(url('/install.php')) ?>" class="card install-form">
            <?= Csrf::field() ?>
            <h2>2. Base de datos MySQL y tu cuenta</h2>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?= e($error) ?></div>
            <?php endif; ?>

            <div class="form-section-title">Conexión MySQL</div>
            <div class="form-row-2">
                <div class="field">
                    <label for="db_host">Servidor MySQL</label>
                    <input id="db_host" name="db_host" type="text" required value="<?= e($form['db_host']) ?>" placeholder="localhost o 127.0.0.1">
                </div>
                <div class="field">
                    <label for="db_port">Puerto</label>
                    <input id="db_port" name="db_port" type="number" required value="<?= e($form['db_port']) ?>">
                </div>
            </div>
            <div class="form-row-3">
                <div class="field">
                    <label for="db_name">Nombre de Base de Datos</label>
                    <input id="db_name" name="db_name" type="text" required value="<?= e($form['db_name']) ?>">
                </div>
                <div class="field">
                    <label for="db_user">Usuario MySQL</label>
                    <input id="db_user" name="db_user" type="text" required value="<?= e($form['db_user']) ?>">
                </div>
                <div class="field">
                    <label for="db_pass">Contraseña MySQL</label>
                    <input id="db_pass" name="db_pass" type="password" value="<?= e($form['db_pass']) ?>">
                </div>
            </div>

            <div class="form-section-title">Tu usuario administrador</div>
            <div class="form-row-2">
                <div class="field">
                    <label for="admin_name">Tu nombre</label>
                    <input id="admin_name" name="admin_name" type="text" required value="<?= e($form['admin_name']) ?>" placeholder="Ej. Daniel">
                </div>
                <div class="field">
                    <label for="admin_email">Correo de acceso</label>
                    <input id="admin_email" name="admin_email" type="email" required value="<?= e($form['admin_email']) ?>" placeholder="tu@dominio.com">
                </div>
            </div>
            <div class="form-row-3">
                <div class="field">
                    <label for="admin_password">Contraseña (mín. 8)</label>
                    <input id="admin_password" name="admin_password" type="password" minlength="8" required>
                </div>
                <div class="field">
                    <label for="currency_code">Moneda principal</label>
                    <select id="currency_code" name="currency_code">
                        <?php foreach ($currencies as $code => $c): ?>
                            <option value="<?= e($code) ?>" <?= $form['currency_code'] === $code ? 'selected' : '' ?>><?= e($c['label']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="timezone">Zona horaria</label>
                    <select id="timezone" name="timezone">
                        <?php
                        $tzOptions = ['America/Caracas', 'America/Mexico_City', 'America/Bogota', 'America/Argentina/Buenos_Aires', 'America/Santiago', 'America/Lima', 'Europe/Madrid', 'America/New_York', 'UTC'];
                        foreach ($tzOptions as $tz): ?>
                            <option value="<?= e($tz) ?>" <?= $form['timezone'] === $tz ? 'selected' : '' ?>><?= e($tz) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <label class="checkbox-inline">
                <input type="checkbox" name="load_demo" value="1" <?= $form['load_demo'] === '1' ? 'checked' : '' ?>>
                <span>Cargar datos de demostración (4 meses de movimientos, metas y presupuestos para explorar)</span>
            </label>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary btn-lg" <?= !$allChecksOk ? 'disabled' : '' ?>>
                    Instalar Pulso ahora
                </button>
            </div>
        </form>
    </div>
</div>
</body>
</html>
