<?php
declare(strict_types=1);

use App\Core\Csrf;

if (!defined('APP_ROOT')) {
    http_response_code(403);
    exit('Acceso denegado.');
}

$sym = (string) ($user['currency_symbol'] ?? '$');
$cur = $dash['current'];
$deltas = $dash['deltas'];
?>

<div class="dash-toolbar">
    <div class="month-switcher">
        <a href="<?= e(url('/?mes=' . $dash['prev_ym'])) ?>" class="btn btn-ghost btn-sm" aria-label="Mes anterior">&lsaquo;</a>
        <span class="month-label"><?= e(month_label_es($dash['ym'])) ?></span>
        <a href="<?= e(url('/?mes=' . $dash['next_ym'])) ?>" class="btn btn-ghost btn-sm" aria-label="Mes siguiente">&rsaquo;</a>
        <?php if (!$dash['is_current_month']): ?>
            <a href="<?= e(url('/')) ?>" class="btn btn-ghost btn-sm">Hoy</a>
        <?php endif; ?>
    </div>

    <div class="quick-actions-row">
        <button type="button" class="btn btn-income btn-sm js-open-tx-modal" data-tx-type="income">+ Ingreso</button>
        <button type="button" class="btn btn-expense btn-sm js-open-tx-modal" data-tx-type="expense">− Egreso</button>
        <button type="button" class="btn btn-ghost btn-sm js-open-tx-modal" data-tx-type="transfer">⇄ Transferir</button>
    </div>
</div>

<?php if ($dash['presets'] !== []): ?>
<div class="presets-bar">
    <span class="presets-label">Atajos frecuentes:</span>
    <?php foreach ($dash['presets'] as $p): ?>
        <button type="button"
            class="preset-chip js-preset-fill"
            data-type="<?= e($p['type']) ?>"
            data-amount="<?= e($p['amount']) ?>"
            data-description="<?= e($p['description']) ?>"
            data-account-id="<?= (int) $p['account_id'] ?>"
            data-category-id="<?= (int) ($p['category_id'] ?? 0) ?>">
            <span class="dot" style="background: <?= e($p['category_color'] ?: '#0F766E') ?>"></span>
            <span><?= e($p['description']) ?></span>
            <strong class="money"><?= e(format_money($p['amount'], $sym)) ?></strong>
        </button>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<section class="kpi-grid">
    <article class="card kpi-card">
        <div class="kpi-head">
            <span class="kpi-label">Ingresos</span>
            <?php if ($deltas['income'] !== null): ?>
                <span class="kpi-delta <?= $deltas['income'] >= 0 ? 'is-up' : 'is-down' ?>">
                    <?= $deltas['income'] >= 0 ? '+' : '' ?><?= e($deltas['income']) ?>%
                </span>
            <?php endif; ?>
        </div>
        <div class="kpi-value money is-income"><?= e(format_money($cur['income'], $sym)) ?></div>
        <div class="kpi-foot muted">Mes anterior: <span class="money"><?= e(format_money($dash['previous']['income'], $sym)) ?></span></div>
    </article>

    <article class="card kpi-card">
        <div class="kpi-head">
            <span class="kpi-label">Egresos</span>
            <?php if ($deltas['expense'] !== null): ?>
                <span class="kpi-delta <?= $deltas['expense'] <= 0 ? 'is-up' : 'is-down' ?>">
                    <?= $deltas['expense'] >= 0 ? '+' : '' ?><?= e($deltas['expense']) ?>%
                </span>
            <?php endif; ?>
        </div>
        <div class="kpi-value money is-expense"><?= e(format_money($cur['expense'], $sym)) ?></div>
        <div class="kpi-foot muted">Ritmo: <span class="money"><?= e(format_money($dash['daily_burn'], $sym)) ?></span>/día</div>
    </article>

    <article class="card kpi-card">
        <div class="kpi-head">
            <span class="kpi-label">Flujo neto del mes</span>
            <span class="badge <?= $cur['savings_rate'] >= 15 ? 'badge-positive' : ($cur['net'] < 0 ? 'badge-danger' : 'badge-neutral') ?>">
                Ahorro <?= e($cur['savings_rate']) ?>%
            </span>
        </div>
        <div class="kpi-value money <?= $cur['net'] >= 0 ? 'is-income' : 'is-expense' ?>">
            <?= e(format_money($cur['net'], $sym, true)) ?>
        </div>
        <div class="kpi-foot muted">
            <?= $dash['is_current_month'] ? 'Proyección egreso: ' : 'Egreso mes previo: ' ?>
            <span class="money"><?= e(format_money($dash['is_current_month'] ? $dash['projected_expense'] : $dash['previous']['expense'], $sym)) ?></span>
        </div>
    </article>

    <article class="card kpi-card">
        <div class="kpi-head">
            <span class="kpi-label">Patrimonio disponible</span>
            <a href="<?= e(url('/cuentas')) ?>" class="link-subtle">Cuentas &rarr;</a>
        </div>
        <div class="kpi-value money"><?= e(format_money($dash['net_worth'], $sym)) ?></div>
        <div class="kpi-foot muted">
            <?php if (!empty($user['secondary_currency_code']) && !empty($user['secondary_exchange_rate'])): ?>
                Ref: <span class="money"><?= e(format_money($dash['net_worth'] * (float) $user['secondary_exchange_rate'], (string) ($user['secondary_currency_symbol'] ?: $user['secondary_currency_code']))) ?></span>
            <?php else: ?>
                <?= count($dash['accounts']) ?> cuenta(s) activa(s)
            <?php endif; ?>
        </div>
    </article>
</section>

<?php if ($dash['insights'] !== []): ?>
<section class="insights-strip">
    <?php foreach ($dash['insights'] as $ins): ?>
        <div class="insight-item tone-<?= e($ins['tone']) ?>">
            <strong><?= e($ins['title']) ?></strong>
            <span><?= e($ins['text']) ?></span>
        </div>
    <?php endforeach; ?>
</section>
<?php endif; ?>

<section class="dash-grid-main">
    <article class="card chart-card">
        <div class="card-header">
            <div>
                <h2>Pulso de Ingresos vs Egresos</h2>
                <p class="muted">Comparativa visual del flujo de dinero</p>
            </div>
            <div class="segmented segmented-sm" id="chartModeTabs">
                <button type="button" class="seg-btn is-active" data-chart="monthly">6 meses</button>
                <button type="button" class="seg-btn" data-chart="daily">Día a día</button>
            </div>
        </div>
        <div id="cashflowChartWrap" class="chart-container"
             data-monthly='<?= e(json_encode_safe($dash['monthly_series'])) ?>'
             data-daily='<?= e(json_encode_safe($dash['daily_series'])) ?>'
             data-currency="<?= e($sym) ?>">
        </div>
    </article>

    <article class="card chart-card">
        <div class="card-header">
            <div>
                <h2>En qué se va tu dinero</h2>
                <p class="muted"><?= e(month_label_es($dash['ym'])) ?></p>
            </div>
            <a href="<?= e(url('/presupuestos?mes=' . $dash['ym'])) ?>" class="link-subtle">Límites &rarr;</a>
        </div>

        <?php if ($dash['expense_breakdown'] === []): ?>
            <div class="empty-state">
                <p>No hay egresos registrados en <?= e(month_label_es($dash['ym'])) ?>.</p>
                <button type="button" class="btn btn-ghost btn-sm js-open-tx-modal" data-tx-type="expense">Registrar primer gasto</button>
            </div>
        <?php else: ?>
            <div class="donut-layout">
                <div id="categoryDonutWrap" class="donut-wrap"
                     data-items='<?= e(json_encode_safe($dash['expense_breakdown'])) ?>'
                     data-currency="<?= e($sym) ?>">
                </div>
                <div class="cat-list">
                    <?php
                    $totalExp = max(0.01, (float) $cur['expense']);
                    foreach (array_slice($dash['expense_breakdown'], 0, 6) as $cat):
                        $pct = round(((float) $cat['total'] / $totalExp) * 100, 1);
                    ?>
                        <div class="cat-row">
                            <div class="cat-row-top">
                                <span class="cat-name">
                                    <span class="dot" style="background: <?= e($cat['color']) ?>"></span>
                                    <?= e($cat['name']) ?>
                                </span>
                                <span class="cat-amount money"><?= e(format_money($cat['total'], $sym)) ?> <small class="muted">(<?= e($pct) ?>%)</small></span>
                            </div>
                            <div class="progress-track">
                                <div class="progress-fill" style="width: <?= min(100, $pct) ?>%; background: <?= e($cat['color']) ?>"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </article>
</section>

<section class="dash-grid-secondary">
    <article class="card">
        <div class="card-header">
            <div>
                <h2>Últimos movimientos</h2>
                <p class="muted">Registro cronológico reciente</p>
            </div>
            <a href="<?= e(url('/movimientos?mes=' . $dash['ym'])) ?>" class="link-subtle">Ver todos &rarr;</a>
        </div>

        <?php if ($dash['recent_tx'] === []): ?>
            <div class="empty-state">
                <p>Todavía no tienes movimientos registrados.</p>
                <button type="button" class="btn btn-primary btn-sm js-open-tx-modal" data-tx-type="income">Registrar ingreso inicial</button>
            </div>
        <?php else: ?>
            <div class="tx-list">
                <?php foreach ($dash['recent_tx'] as $tx): ?>
                    <div class="tx-item">
                        <div class="tx-item-left">
                            <span class="tx-badge-dot" style="background: <?= e($tx['type'] === 'transfer' ? '#2563EB' : ($tx['category_color'] ?: ($tx['type'] === 'income' ? '#0F766E' : '#D9483B'))) ?>"></span>
                            <div>
                                <div class="tx-title"><?= e($tx['description']) ?></div>
                                <div class="tx-meta">
                                    <span><?= e(format_date_es($tx['tx_date'])) ?></span>
                                    <span>·</span>
                                    <span><?= e($tx['type'] === 'transfer' ? ($tx['account_name'] . ' → ' . ($tx['transfer_to_account_name'] ?? '')) : ($tx['category_name'] ?? 'Sin categoría')) ?></span>
                                    <?php if ($tx['type'] !== 'transfer'): ?>
                                        <span>·</span>
                                        <span><?= e($tx['account_name']) ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <div class="tx-item-right">
                            <span class="tx-amount money <?= $tx['type'] === 'income' ? 'is-income' : ($tx['type'] === 'expense' ? 'is-expense' : 'is-transfer') ?>">
                                <?= $tx['type'] === 'income' ? '+' : ($tx['type'] === 'expense' ? '−' : '⇄ ') ?><?= e(format_money($tx['amount'], $sym)) ?>
                            </span>
                            <button type="button" class="btn-icon-only js-edit-tx" title="Editar"
                                data-tx='<?= e(json_encode_safe($tx)) ?>'>✎</button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </article>

    <div class="stack-col">
        <article class="card">
            <div class="card-header">
                <h2>Tus cuentas</h2>
                <a href="<?= e(url('/cuentas')) ?>" class="link-subtle">Gestionar &rarr;</a>
            </div>
            <div class="wallet-list">
                <?php foreach ($dash['accounts'] as $acc): ?>
                    <div class="wallet-row">
                        <div class="wallet-name">
                            <span class="dot" style="background: <?= e($acc['color']) ?>"></span>
                            <span><?= e($acc['name']) ?></span>
                        </div>
                        <strong class="money <?= (float) $acc['current_balance'] < 0 ? 'is-expense' : '' ?>">
                            <?= e(format_money($acc['current_balance'], $sym)) ?>
                        </strong>
                    </div>
                <?php endforeach; ?>
            </div>
        </article>

        <?php if ($dash['due_recurring'] !== []): ?>
        <article class="card">
            <div class="card-header">
                <h2>Próximos recurrentes</h2>
                <a href="<?= e(url('/recurrentes')) ?>" class="link-subtle">Ver todos &rarr;</a>
            </div>
            <div class="due-list">
                <?php foreach (array_slice($dash['due_recurring'], 0, 4) as $r): ?>
                    <div class="due-row">
                        <div>
                            <div class="tx-title"><?= e($r['description']) ?></div>
                            <div class="tx-meta"><?= e(format_date_es($r['next_due_date'])) ?> · <?= e($r['account_name']) ?></div>
                        </div>
                        <div class="due-actions">
                            <span class="money <?= $r['type'] === 'income' ? 'is-income' : 'is-expense' ?>">
                                <?= e(format_money($r['amount'], $sym)) ?>
                            </span>
                            <form method="post" action="<?= e(url('/recurrentes/ejecutar')) ?>" class="inline-form">
                                <?= Csrf::field() ?>
                                <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                                <input type="hidden" name="redirect_to" value="/">
                                <button type="submit" class="btn btn-ghost btn-xs">Aplicar</button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </article>
        <?php endif; ?>

        <?php if ($dash['active_budgets'] !== []): ?>
        <article class="card">
            <div class="card-header">
                <h2>Estado de presupuestos</h2>
                <a href="<?= e(url('/presupuestos?mes=' . $dash['ym'])) ?>" class="link-subtle">Ajustar &rarr;</a>
            </div>
            <div class="cat-list">
                <?php foreach (array_slice($dash['active_budgets'], 0, 4) as $b):
                    $statusClass = $b['pct'] >= 100 ? 'is-danger' : ($b['pct'] >= 75 ? 'is-warn' : 'is-ok');
                ?>
                    <div class="cat-row">
                        <div class="cat-row-top">
                            <span><?= e($b['category_name']) ?></span>
                            <span class="money"><small><?= e(format_money($b['spent'], $sym)) ?> / <?= e(format_money($b['amount_limit'], $sym)) ?></small></span>
                        </div>
                        <div class="progress-track">
                            <div class="progress-fill <?= $statusClass ?>" style="width: <?= min(100, (float) $b['pct']) ?>%"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </article>
        <?php endif; ?>
    </div>
</section>
