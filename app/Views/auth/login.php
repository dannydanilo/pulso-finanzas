<?php
declare(strict_types=1);

use App\Core\Csrf;

if (!defined('APP_ROOT')) {
    http_response_code(403);
    exit('Acceso denegado.');
}
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Iniciar sesión · Pulso</title>
    <link rel="icon" href="<?= e(asset('img/favicon.svg')) ?>" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body class="auth-body">
<div class="auth-card card">
    <div class="brand-lockup" style="margin-bottom: 1.5rem;">
        <img src="<?= e(asset('img/favicon.svg')) ?>" alt="Pulso" class="brand-mark">
        <div>
            <div class="brand-name">Pulso</div>
            <div class="brand-tag">Control de Ingresos y Egresos</div>
        </div>
    </div>

    <h1 class="auth-title">Bienvenido de vuelta</h1>
    <p class="muted" style="margin-bottom: 1.25rem;">Accede a tu panel financiero personal.</p>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?= e($error) ?></div>
    <?php endif; ?>
    <?php if (!empty($success)): ?>
        <div class="alert alert-success"><?= e($success) ?></div>
    <?php endif; ?>

    <form method="post" action="<?= e(url('/login')) ?>">
        <?= Csrf::field() ?>
        <div class="field">
            <label for="email">Correo electrónico</label>
            <input id="email" name="email" type="email" required autofocus autocomplete="email" placeholder="tu@dominio.com">
        </div>
        <div class="field">
            <label for="password">Contraseña</label>
            <input id="password" name="password" type="password" required autocomplete="current-password" placeholder="••••••••">
        </div>
        <button type="submit" class="btn btn-primary btn-block btn-lg" style="margin-top: .5rem;">Entrar a Pulso</button>
    </form>
</div>
</body>
</html>
