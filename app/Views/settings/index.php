<?php
declare(strict_types=1);

use App\Core\Csrf;

if (!defined('APP_ROOT')) {
    http_response_code(403);
    exit('Acceso denegado.');
}
?>

<div class="settings-grid">
    <article class="card">
        <h2>Perfil y Moneda</h2>
        <p class="muted">Configura tu moneda base y opcionalmente una tasa de referencia secundaria (ej. VES o EUR).</p>
        <form method="post" action="<?= e(url('/configuracion/perfil')) ?>" class="stack-form">
            <?= Csrf::field() ?>
            <div class="form-row-2">
                <div class="field">
                    <label for="s_name">Tu nombre</label>
                    <input id="s_name" type="text" name="name" required value="<?= e($user['name']) ?>">
                </div>
                <div class="field">
                    <label for="s_theme">Tema visual</label>
                    <select id="s_theme" name="theme">
                        <option value="light" <?= $user['theme'] === 'light' ? 'selected' : '' ?>>Claro editorial</option>
                        <option value="dark" <?= $user['theme'] === 'dark' ? 'selected' : '' ?>>Oscuro grafito</option>
                    </select>
                </div>
            </div>

            <div class="form-row-2">
                <div class="field">
                    <label for="s_cur">Moneda principal (Código)</label>
                    <select id="s_cur" name="currency_code" data-currencies='<?= e(json_encode_safe($currencies)) ?>'>
                        <?php foreach ($currencies as $code => $c): ?>
                            <option value="<?= e($code) ?>" <?= $user['currency_code'] === $code ? 'selected' : '' ?>><?= e($c['label']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="s_sym">Símbolo</label>
                    <input id="s_sym" type="text" name="currency_symbol" required value="<?= e($user['currency_symbol']) ?>">
                </div>
            </div>

            <div class="form-section-title">Moneda de referencia opcional (Conversión rápida)</div>
            <div class="form-row-3">
                <div class="field">
                    <label for="s_sec_code">Código (ej. VES)</label>
                    <input id="s_sec_code" type="text" name="secondary_currency_code" value="<?= e($user['secondary_currency_code'] ?? '') ?>" placeholder="Opcional">
                </div>
                <div class="field">
                    <label for="s_sec_sym">Símbolo (ej. Bs.)</label>
                    <input id="s_sec_sym" type="text" name="secondary_currency_symbol" value="<?= e($user['secondary_currency_symbol'] ?? '') ?>" placeholder="Bs.">
                </div>
                <div class="field">
                    <label for="s_sec_rate">Tasa (1 <?= e($user['currency_code']) ?> = )</label>
                    <input id="s_sec_rate" type="text" name="secondary_exchange_rate" value="<?= e($user['secondary_exchange_rate'] ?? '') ?>" placeholder="0.0000">
                </div>
            </div>

            <button type="submit" class="btn btn-primary">Guardar preferencias</button>
        </form>
    </article>

    <div class="stack-col">
        <article class="card">
            <h2>Seguridad</h2>
            <p class="muted">Actualiza tu contraseña de acceso.</p>
            <form method="post" action="<?= e(url('/configuracion/password')) ?>" class="stack-form">
                <?= Csrf::field() ?>
                <div class="field">
                    <label for="p_cur">Contraseña actual</label>
                    <input id="p_cur" type="password" name="current_password" required>
                </div>
                <div class="form-row-2">
                    <div class="field">
                        <label for="p_new">Nueva contraseña (mín. 8)</label>
                        <input id="p_new" type="password" name="new_password" minlength="8" required>
                    </div>
                    <div class="field">
                        <label for="p_conf">Confirmar contraseña</label>
                        <input id="p_conf" type="password" name="confirm_password" minlength="8" required>
                    </div>
                </div>
                <button type="submit" class="btn btn-ghost">Cambiar contraseña</button>
            </form>
        </article>

        <article class="card">
            <h2>Respaldos y Datos</h2>
            <p class="muted">Descarga todos tus datos en formato portátil o carga datos de ejemplo.</p>
            <div class="quick-actions-row" style="margin-bottom: 1rem;">
                <a href="<?= e(url('/configuracion/respaldo')) ?>" class="btn btn-primary btn-sm">Descargar respaldo JSON</a>
                <a href="<?= e(url('/movimientos?mes=all&export=csv')) ?>" class="btn btn-ghost btn-sm">Exportar todo en CSV</a>
                <form method="post" action="<?= e(url('/configuracion/demo')) ?>" class="inline-form">
                    <?= Csrf::field() ?>
                    <button type="submit" class="btn btn-ghost btn-sm">Cargar datos demo</button>
                </form>
            </div>

            <details class="danger-zone">
                <summary class="text-danger">Zona de reinicio de datos</summary>
                <form method="post" action="<?= e(url('/configuracion/reiniciar')) ?>" class="stack-form" style="margin-top: .75rem;">
                    <?= Csrf::field() ?>
                    <p class="muted">Elimina todos los movimientos, presupuestos, reglas y metas para empezar desde cero. Conserva tus cuentas y categorías.</p>
                    <div class="form-row-2">
                        <input type="text" name="confirm_text" placeholder="Escribe REINICIAR" required>
                        <button type="submit" class="btn btn-expense btn-sm">Limpiar todo</button>
                    </div>
                </form>
            </details>
        </article>
    </div>
</div>
