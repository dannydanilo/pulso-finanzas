<?php
declare(strict_types=1);

use App\Core\Csrf;

if (!defined('APP_ROOT')) {
    http_response_code(403);
    exit('Acceso denegado.');
}

$sym = (string) ($user['currency_symbol'] ?? '$');
$prevYm = (new \DateTimeImmutable($ym . '-01'))->modify('-1 month')->format('Y-m');
$nextYm = (new \DateTimeImmutable($ym . '-01'))->modify('+1 month')->format('Y-m');
?>

<div class="dash-toolbar">
    <div class="month-switcher">
        <a href="<?= e(url('/presupuestos?mes=' . $prevYm)) ?>" class="btn btn-ghost btn-sm">&lsaquo;</a>
        <span class="month-label"><?= e(month_label_es($ym)) ?></span>
        <a href="<?= e(url('/presupuestos?mes=' . $nextYm)) ?>" class="btn btn-ghost btn-sm">&rsaquo;</a>
    </div>
    <div class="summary-pills">
        <span class="summary-pill">Presupuestado: <strong class="money"><?= e(format_money($totalLimit, $sym)) ?></strong></span>
        <span class="summary-pill">Ejecutado: <strong class="money <?= $totalSpentOnBudgeted > $totalLimit && $totalLimit > 0 ? 'is-expense' : '' ?>"><?= e(format_money($totalSpentOnBudgeted, $sym)) ?></strong></span>
    </div>
</div>

<div class="split-layout">
    <div class="card">
        <div class="card-header">
            <div>
                <h2>Límites mensuales por categoría</h2>
                <p class="muted">Define un tope de gasto por categoría; Pulso te alertará al superar el 75% y el 100%.</p>
            </div>
        </div>

        <div class="budget-list">
            <?php foreach ($budgets as $b):
                $limit = (float) $b['amount_limit'];
                $pct = (float) $b['pct'];
                $tone = $limit <= 0 ? 'is-muted' : ($pct >= 100 ? 'is-danger' : ($pct >= 75 ? 'is-warn' : 'is-ok'));
            ?>
                <div class="budget-row">
                    <div class="budget-info">
                        <div class="budget-title">
                            <span class="dot" style="background: <?= e($b['category_color']) ?>"></span>
                            <strong><?= e($b['category_name']) ?></strong>
                            <?php if ($limit > 0): ?>
                                <span class="badge <?= $pct >= 100 ? 'badge-danger' : ($pct >= 75 ? 'badge-warn' : 'badge-positive') ?>"><?= e($pct) ?>%</span>
                            <?php endif; ?>
                        </div>
                        <div class="budget-sub money">
                            Gastado: <strong><?= e(format_money($b['spent'], $sym)) ?></strong>
                            <?php if ($limit > 0): ?>
                                de <?= e(format_money($limit, $sym)) ?>
                                · <?= $b['remaining'] >= 0 ? 'Disponible: ' . e(format_money($b['remaining'], $sym)) : 'Excedido: ' . e(format_money(abs($b['remaining']), $sym)) ?>
                            <?php else: ?>
                                · Sin límite asignado
                            <?php endif; ?>
                        </div>
                        <?php if ($limit > 0): ?>
                            <div class="progress-track">
                                <div class="progress-fill <?= $tone ?>" style="width: <?= min(100, $pct) ?>%"></div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <form method="post" action="<?= e(url('/presupuestos/guardar')) ?>" class="budget-form">
                        <?= Csrf::field() ?>
                        <input type="hidden" name="category_id" value="<?= (int) $b['category_id'] ?>">
                        <input type="hidden" name="current_mes" value="<?= e($ym) ?>">
                        <input type="hidden" name="scope" value="default">
                        <input type="text" name="amount_limit" class="input-sm money" value="<?= $limit > 0 ? e(number_format($limit, 2, '.', '')) : '' ?>" placeholder="0.00">
                        <button type="submit" class="btn btn-ghost btn-sm">Fijar</button>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <aside class="stack-col">
        <div class="card">
            <h2>Nueva categoría</h2>
            <p class="muted">Personaliza tus etiquetas de ingresos y egresos.</p>
            <form method="post" action="<?= e(url('/categorias/crear')) ?>" class="stack-form">
                <?= Csrf::field() ?>
                <div class="field">
                    <label for="cat_name">Nombre</label>
                    <input id="cat_name" type="text" name="name" required placeholder="Ej. Mascotas, Gimnasio, Bonos...">
                </div>
                <div class="form-row-2">
                    <div class="field">
                        <label for="cat_type">Tipo</label>
                        <select id="cat_type" name="type">
                            <option value="expense">Egreso</option>
                            <option value="income">Ingreso</option>
                        </select>
                    </div>
                    <div class="field">
                        <label for="cat_color">Color</label>
                        <input id="cat_color" type="color" name="color" value="#0F766E">
                    </div>
                </div>
                <button type="submit" class="btn btn-primary btn-block">Agregar categoría</button>
            </form>
        </div>

        <div class="card">
            <h3>Tus categorías activas</h3>
            <div class="cat-chips-wrap">
                <?php foreach ($categories as $c): ?>
                    <div class="cat-manage-pill">
                        <span class="dot" style="background: <?= e($c['color']) ?>"></span>
                        <span><?= e($c['name']) ?></span>
                        <small class="muted"><?= $c['type'] === 'income' ? 'Ing.' : 'Egr.' ?></small>
                        <form method="post" action="<?= e(url('/categorias/eliminar')) ?>" class="inline-form" onsubmit="return confirm('¿Eliminar esta categoría?');">
                            <?= Csrf::field() ?>
                            <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                            <button type="submit" class="btn-icon-only text-danger" title="Eliminar">&times;</button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </aside>
</div>
