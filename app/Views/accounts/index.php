<?php
declare(strict_types=1);

use App\Core\Csrf;

if (!defined('APP_ROOT')) {
    http_response_code(403);
    exit('Acceso denegado.');
}

$sym = (string) ($user['currency_symbol'] ?? '$');
?>

<section class="kpi-grid kpi-grid-3">
    <article class="card kpi-card">
        <span class="kpi-label">Activos disponibles</span>
        <div class="kpi-value money is-income"><?= e(format_money($totalPositive, $sym)) ?></div>
    </article>
    <article class="card kpi-card">
        <span class="kpi-label">Saldos negativos / deuda</span>
        <div class="kpi-value money is-expense"><?= e(format_money($totalDebt, $sym)) ?></div>
    </article>
    <article class="card kpi-card">
        <span class="kpi-label">Patrimonio neto</span>
        <div class="kpi-value money"><?= e(format_money($netWorth, $sym)) ?></div>
    </article>
</section>

<div class="split-layout">
    <div class="cards-grid">
        <?php foreach ($accounts as $acc): ?>
            <article class="card wallet-card <?= (int) $acc['is_archived'] === 1 ? 'is-archived' : '' ?>">
                <div class="wallet-card-top">
                    <div class="wallet-name">
                        <span class="dot dot-lg" style="background: <?= e($acc['color']) ?>"></span>
                        <div>
                            <h3><?= e($acc['name']) ?></h3>
                            <span class="muted"><?= e($accountTypes[$acc['type']] ?? $acc['type']) ?> · <?= (int) $acc['tx_count'] ?> mov.</span>
                        </div>
                    </div>
                    <?php if ((int) $acc['is_archived'] === 1): ?>
                        <span class="badge badge-neutral">Archivada</span>
                    <?php endif; ?>
                </div>

                <div class="wallet-balance money <?= (float) $acc['current_balance'] < 0 ? 'is-expense' : '' ?>">
                    <?= e(format_money($acc['current_balance'], $sym)) ?>
                </div>

                <details class="wallet-edit-details">
                    <summary class="link-subtle">Editar cuenta</summary>
                    <form method="post" action="<?= e(url('/cuentas/editar')) ?>" class="stack-form" style="margin-top: .75rem;">
                        <?= Csrf::field() ?>
                        <input type="hidden" name="id" value="<?= (int) $acc['id'] ?>">
                        <div class="field">
                            <label>Nombre</label>
                            <input type="text" name="name" required value="<?= e($acc['name']) ?>">
                        </div>
                        <div class="form-row-2">
                            <div class="field">
                                <label>Tipo</label>
                                <select name="type">
                                    <?php foreach ($accountTypes as $k => $label): ?>
                                        <option value="<?= e($k) ?>" <?= $acc['type'] === $k ? 'selected' : '' ?>><?= e($label) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="field">
                                <label>Saldo inicial</label>
                                <input type="text" name="initial_balance" value="<?= e($acc['initial_balance']) ?>">
                            </div>
                        </div>
                        <div class="form-row-2">
                            <div class="field">
                                <label>Color</label>
                                <input type="color" name="color" value="<?= e($acc['color']) ?>">
                            </div>
                            <div class="field" style="justify-content: flex-end;">
                                <label class="checkbox-inline">
                                    <input type="checkbox" name="include_in_net_worth" value="1" <?= (int) $acc['include_in_net_worth'] === 1 ? 'checked' : '' ?>>
                                    <span>Incluir en patrimonio</span>
                                </label>
                                <label class="checkbox-inline">
                                    <input type="checkbox" name="is_archived" value="1" <?= (int) $acc['is_archived'] === 1 ? 'checked' : '' ?>>
                                    <span>Archivada</span>
                                </label>
                            </div>
                        </div>
                        <div class="row-between">
                            <button type="submit" class="btn btn-primary btn-sm">Guardar</button>
                            <?php if ((int) $acc['tx_count'] === 0): ?>
                                <button type="submit" formaction="<?= e(url('/cuentas/eliminar')) ?>" class="btn btn-ghost btn-sm text-danger" onclick="return confirm('¿Eliminar esta cuenta?');">Eliminar</button>
                            <?php endif; ?>
                        </div>
                    </form>
                </details>
            </article>
        <?php endforeach; ?>
    </div>

    <aside class="card sticky-panel">
        <h2>Nueva cuenta o billetera</h2>
        <p class="muted">Organiza bancos, efectivo, tarjetas o billeteras digitales.</p>
        <form method="post" action="<?= e(url('/cuentas/crear')) ?>" class="stack-form">
            <?= Csrf::field() ?>
            <div class="field">
                <label for="acc_name">Nombre</label>
                <input id="acc_name" type="text" name="name" required placeholder="Ej. Banco Mercantil, Efectivo USD...">
            </div>
            <div class="form-row-2">
                <div class="field">
                    <label for="acc_type">Tipo</label>
                    <select id="acc_type" name="type">
                        <?php foreach ($accountTypes as $k => $label): ?>
                            <option value="<?= e($k) ?>"><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="acc_init">Saldo inicial (<?= e($sym) ?>)</label>
                    <input id="acc_init" type="text" name="initial_balance" value="0.00">
                </div>
            </div>
            <div class="form-row-2">
                <div class="field">
                    <label for="acc_color">Color</label>
                    <input id="acc_color" type="color" name="color" value="#0F766E">
                </div>
                <div class="field" style="justify-content: center;">
                    <label class="checkbox-inline">
                        <input type="checkbox" name="include_in_net_worth" value="1" checked>
                        <span>Sumar al patrimonio</span>
                    </label>
                </div>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Crear cuenta</button>
        </form>
    </aside>
</div>
