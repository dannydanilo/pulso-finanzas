<?php
declare(strict_types=1);

use App\Core\Csrf;

if (!defined('APP_ROOT')) {
    http_response_code(403);
    exit('Acceso denegado.');
}

$sym = (string) ($user['currency_symbol'] ?? '$');
$globalPct = $totalTarget > 0 ? min(100, round(($totalSaved / $totalTarget) * 100, 1)) : 0;
?>

<section class="kpi-grid kpi-grid-3">
    <article class="card kpi-card">
        <span class="kpi-label">Total acumulado en metas</span>
        <div class="kpi-value money is-income"><?= e(format_money($totalSaved, $sym)) ?></div>
    </article>
    <article class="card kpi-card">
        <span class="kpi-label">Objetivo combinado</span>
        <div class="kpi-value money"><?= e(format_money($totalTarget, $sym)) ?></div>
    </article>
    <article class="card kpi-card">
        <span class="kpi-label">Progreso global</span>
        <div class="kpi-value money"><?= e($globalPct) ?>%</div>
    </article>
</section>

<div class="split-layout">
    <div class="cards-grid">
        <?php if ($goals === []): ?>
            <article class="card empty-state">
                <p>Aún no has creado metas de ahorro. Define un fondo de emergencia, un viaje o una compra importante.</p>
            </article>
        <?php endif; ?>

        <?php foreach ($goals as $g): ?>
            <article class="card goal-card">
                <div class="row-between">
                    <div class="wallet-name">
                        <span class="dot dot-lg" style="background: <?= e($g['color']) ?>"></span>
                        <div>
                            <h3><?= e($g['name']) ?></h3>
                            <span class="muted">
                                <?= !empty($g['target_date']) ? 'Meta: ' . e(format_date_es($g['target_date'])) : 'Sin fecha límite' ?>
                            </span>
                        </div>
                    </div>
                    <?php if ((int) $g['is_completed'] === 1): ?>
                        <span class="badge badge-positive">Completada</span>
                    <?php else: ?>
                        <span class="badge badge-neutral"><?= e($g['pct']) ?>%</span>
                    <?php endif; ?>
                </div>

                <div class="goal-amounts">
                    <strong class="money"><?= e(format_money($g['current_amount'], $sym)) ?></strong>
                    <span class="muted money">de <?= e(format_money($g['target_amount'], $sym)) ?></span>
                </div>

                <div class="progress-track">
                    <div class="progress-fill" style="width: <?= min(100, (float) $g['pct']) ?>%; background: <?= e($g['color']) ?>"></div>
                </div>

                <div class="goal-footer">
                    <form method="post" action="<?= e(url('/metas/abonar')) ?>" class="goal-abono-form">
                        <?= Csrf::field() ?>
                        <input type="hidden" name="id" value="<?= (int) $g['id'] ?>">
                        <input type="hidden" name="mode" value="add">
                        <input type="text" name="amount" class="input-sm" placeholder="Monto" required>
                        <button type="submit" class="btn btn-primary btn-sm">Abonar</button>
                    </form>
                    <form method="post" action="<?= e(url('/metas/eliminar')) ?>" class="inline-form" onsubmit="return confirm('¿Eliminar esta meta?');">
                        <?= Csrf::field() ?>
                        <input type="hidden" name="id" value="<?= (int) $g['id'] ?>">
                        <button type="submit" class="btn-icon-only text-danger" title="Eliminar">&times;</button>
                    </form>
                </div>
            </article>
        <?php endforeach; ?>
    </div>

    <aside class="card sticky-panel">
        <h2>Nueva meta de ahorro</h2>
        <p class="muted">Convierte tu ahorro mensual en objetivos concretos.</p>
        <form method="post" action="<?= e(url('/metas/crear')) ?>" class="stack-form">
            <?= Csrf::field() ?>
            <div class="field">
                <label for="goal_name">Nombre de la meta</label>
                <input id="goal_name" type="text" name="name" required placeholder="Ej. Fondo de emergencia, Viaje...">
            </div>
            <div class="form-row-2">
                <div class="field">
                    <label for="goal_target">Objetivo (<?= e($sym) ?>)</label>
                    <input id="goal_target" type="text" name="target_amount" required placeholder="1000.00">
                </div>
                <div class="field">
                    <label for="goal_init">Ahorro inicial</label>
                    <input id="goal_init" type="text" name="current_amount" value="0.00">
                </div>
            </div>
            <div class="form-row-2">
                <div class="field">
                    <label for="goal_date">Fecha objetivo (opcional)</label>
                    <input id="goal_date" type="date" name="target_date">
                </div>
                <div class="field">
                    <label for="goal_color">Color</label>
                    <input id="goal_color" type="color" name="color" value="#0F766E">
                </div>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Crear meta</button>
        </form>
    </aside>
</div>
