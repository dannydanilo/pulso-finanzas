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
        <span class="kpi-label">Ingresos fijos estimados / mes</span>
        <div class="kpi-value money is-income"><?= e(format_money($monthlyIn, $sym)) ?></div>
    </article>
    <article class="card kpi-card">
        <span class="kpi-label">Compromisos fijos / mes</span>
        <div class="kpi-value money is-expense"><?= e(format_money($monthlyOut, $sym)) ?></div>
    </article>
    <article class="card kpi-card">
        <span class="kpi-label">Base mensual recurrente neta</span>
        <div class="kpi-value money <?= ($monthlyIn - $monthlyOut) >= 0 ? 'is-income' : 'is-expense' ?>">
            <?= e(format_money($monthlyIn - $monthlyOut, $sym, true)) ?>
        </div>
    </article>
</section>

<div class="split-layout">
    <div class="card">
        <div class="card-header">
            <div>
                <h2>Reglas programadas</h2>
                <p class="muted">Suscripciones, nómina, alquileres y pagos periódicos.</p>
            </div>
        </div>

        <?php if ($rules === []): ?>
            <div class="empty-state">
                <p>No tienes pagos o ingresos recurrentes configurados.</p>
            </div>
        <?php else: ?>
            <div class="tx-list">
                <?php foreach ($rules as $r):
                    $isDue = (int) $r['is_active'] === 1 && $r['next_due_date'] <= date('Y-m-d');
                ?>
                    <div class="tx-item <?= (int) $r['is_active'] === 0 ? 'is-archived' : '' ?>">
                        <div class="tx-item-left">
                            <span class="tx-badge-dot" style="background: <?= e($r['category_color'] ?: ($r['type'] === 'income' ? '#0F766E' : '#D9483B')) ?>"></span>
                            <div>
                                <div class="tx-title">
                                    <?= e($r['description']) ?>
                                    <?php if ($isDue): ?>
                                        <span class="badge badge-warn">Vencido / Hoy</span>
                                    <?php endif; ?>
                                    <?php if ((int) $r['auto_post'] === 1): ?>
                                        <span class="badge badge-neutral">Auto</span>
                                    <?php endif; ?>
                                </div>
                                <div class="tx-meta">
                                    <span><?= e($frequencies[$r['frequency']] ?? $r['frequency']) ?></span>
                                    <span>·</span>
                                    <span>Próximo: <strong><?= e(format_date_es($r['next_due_date'])) ?></strong></span>
                                    <span>·</span>
                                    <span><?= e($r['account_name']) ?></span>
                                </div>
                            </div>
                        </div>

                        <div class="tx-item-right">
                            <strong class="money <?= $r['type'] === 'income' ? 'is-income' : 'is-expense' ?>">
                                <?= $r['type'] === 'income' ? '+' : '−' ?><?= e(format_money($r['amount'], $sym)) ?>
                            </strong>
                            <?php if ((int) $r['is_active'] === 1): ?>
                                <form method="post" action="<?= e(url('/recurrentes/ejecutar')) ?>" class="inline-form">
                                    <?= Csrf::field() ?>
                                    <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                                    <button type="submit" class="btn btn-primary btn-xs">Registrar ahora</button>
                                </form>
                            <?php endif; ?>
                            <form method="post" action="<?= e(url('/recurrentes/alternar')) ?>" class="inline-form">
                                <?= Csrf::field() ?>
                                <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                                <button type="submit" class="btn btn-ghost btn-xs"><?= (int) $r['is_active'] === 1 ? 'Pausar' : 'Activar' ?></button>
                            </form>
                            <form method="post" action="<?= e(url('/recurrentes/eliminar')) ?>" class="inline-form" onsubmit="return confirm('¿Eliminar esta regla?');">
                                <?= Csrf::field() ?>
                                <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                                <button type="submit" class="btn-icon-only text-danger">&times;</button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <aside class="card sticky-panel">
        <h2>Nueva regla recurrente</h2>
        <p class="muted">Automatiza o recuerda tus movimientos periódicos.</p>
        <form method="post" action="<?= e(url('/recurrentes/crear')) ?>" class="stack-form">
            <?= Csrf::field() ?>
            <div class="form-row-2">
                <div class="field">
                    <label for="rec_type">Tipo</label>
                    <select id="rec_type" name="type">
                        <option value="expense">Egreso</option>
                        <option value="income">Ingreso</option>
                    </select>
                </div>
                <div class="field">
                    <label for="rec_amount">Monto (<?= e($sym) ?>)</label>
                    <input id="rec_amount" type="text" name="amount" required placeholder="0.00">
                </div>
            </div>
            <div class="field">
                <label for="rec_desc">Descripción</label>
                <input id="rec_desc" type="text" name="description" required placeholder="Ej. Alquiler, Internet, Salario...">
            </div>
            <div class="form-row-2">
                <div class="field">
                    <label for="rec_acc">Cuenta</label>
                    <select id="rec_acc" name="account_id" required>
                        <?php foreach ($accounts as $acc): ?>
                            <option value="<?= (int) $acc['id'] ?>"><?= e($acc['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="rec_cat">Categoría</label>
                    <select id="rec_cat" name="category_id">
                        <option value="">Sin categoría</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= (int) $cat['id'] ?>"><?= e($cat['name']) ?> (<?= $cat['type'] === 'income' ? 'Ing.' : 'Egr.' ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="form-row-2">
                <div class="field">
                    <label for="rec_freq">Frecuencia</label>
                    <select id="rec_freq" name="frequency">
                        <?php foreach ($frequencies as $k => $label): ?>
                            <option value="<?= e($k) ?>" <?= $k === 'monthly' ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="rec_date">Próxima fecha</label>
                    <input id="rec_date" type="date" name="next_due_date" value="<?= e(date('Y-m-d')) ?>" required>
                </div>
            </div>
            <label class="checkbox-inline">
                <input type="checkbox" name="auto_post" value="1">
                <span>Registrar automáticamente al vencer cuando abra la app</span>
            </label>
            <button type="submit" class="btn btn-primary btn-block">Guardar regla</button>
        </form>
    </aside>
</div>
