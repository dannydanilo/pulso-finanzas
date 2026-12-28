<?php
declare(strict_types=1);

if (!defined('APP_ROOT')) {
    http_response_code(403);
    exit('Acceso denegado.');
}

$sym = (string) ($user['currency_symbol'] ?? '$');
$prevYm = (new \DateTimeImmutable($ym . '-01'))->modify('-1 month')->format('Y-m');
$nextYm = (new \DateTimeImmutable($ym . '-01'))->modify('+1 month')->format('Y-m');
?>

<div class="dash-toolbar no-print">
    <div class="month-switcher">
        <a href="<?= e(url('/reportes?mes=' . $prevYm)) ?>" class="btn btn-ghost btn-sm">&lsaquo;</a>
        <span class="month-label"><?= e(month_label_es($ym)) ?></span>
        <a href="<?= e(url('/reportes?mes=' . $nextYm)) ?>" class="btn btn-ghost btn-sm">&rsaquo;</a>
    </div>
    <div class="quick-actions-row">
        <a href="<?= e(url('/movimientos?mes=' . $ym . '&export=csv')) ?>" class="btn btn-ghost btn-sm">CSV del mes</a>
        <button type="button" class="btn btn-primary btn-sm" onclick="window.print()">Imprimir / Guardar PDF</button>
    </div>
</div>

<section class="kpi-grid kpi-grid-3">
    <article class="card kpi-card">
        <span class="kpi-label">Ingresos últimos 12 meses</span>
        <div class="kpi-value money is-income"><?= e(format_money($annualIn, $sym)) ?></div>
    </article>
    <article class="card kpi-card">
        <span class="kpi-label">Egresos últimos 12 meses</span>
        <div class="kpi-value money is-expense"><?= e(format_money($annualOut, $sym)) ?></div>
    </article>
    <article class="card kpi-card">
        <span class="kpi-label">Balance acumulado 12 meses</span>
        <div class="kpi-value money <?= ($annualIn - $annualOut) >= 0 ? 'is-income' : 'is-expense' ?>">
            <?= e(format_money($annualIn - $annualOut, $sym, true)) ?>
        </div>
    </article>
</section>

<article class="card chart-card" style="margin-bottom: 1.25rem;">
    <div class="card-header">
        <div>
            <h2>Tendencia de 12 meses</h2>
            <p class="muted">Evolución mensual hasta <?= e(month_label_es($ym)) ?></p>
        </div>
    </div>
    <div id="annualChartWrap" class="chart-container"
         data-monthly='<?= e(json_encode_safe($monthly12)) ?>'
         data-currency="<?= e($sym) ?>">
    </div>
</article>

<section class="dash-grid-main">
    <article class="card">
        <div class="card-header">
            <h2>Desglose de Egresos · <?= e(month_label_es($ym)) ?></h2>
            <strong class="money is-expense"><?= e(format_money($monthTotals['expense'], $sym)) ?></strong>
        </div>
        <?php if ($expenseByCategory === []): ?>
            <p class="muted">Sin egresos en este período.</p>
        <?php else: ?>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Categoría</th>
                        <th class="text-right">Movs.</th>
                        <th class="text-right">%</th>
                        <th class="text-right">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($expenseByCategory as $row):
                        $pct = $monthTotals['expense'] > 0 ? round(((float) $row['total'] / $monthTotals['expense']) * 100, 1) : 0;
                    ?>
                        <tr>
                            <td><span class="dot" style="background: <?= e($row['color']) ?>"></span> <?= e($row['name']) ?></td>
                            <td class="text-right muted"><?= (int) $row['tx_count'] ?></td>
                            <td class="text-right muted"><?= e($pct) ?>%</td>
                            <td class="text-right money is-expense"><?= e(format_money($row['total'], $sym)) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </article>

    <article class="card">
        <div class="card-header">
            <h2>Desglose de Ingresos · <?= e(month_label_es($ym)) ?></h2>
            <strong class="money is-income"><?= e(format_money($monthTotals['income'], $sym)) ?></strong>
        </div>
        <?php if ($incomeByCategory === []): ?>
            <p class="muted">Sin ingresos en este período.</p>
        <?php else: ?>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Categoría</th>
                        <th class="text-right">Movs.</th>
                        <th class="text-right">%</th>
                        <th class="text-right">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($incomeByCategory as $row):
                        $pct = $monthTotals['income'] > 0 ? round(((float) $row['total'] / $monthTotals['income']) * 100, 1) : 0;
                    ?>
                        <tr>
                            <td><span class="dot" style="background: <?= e($row['color']) ?>"></span> <?= e($row['name']) ?></td>
                            <td class="text-right muted"><?= (int) $row['tx_count'] ?></td>
                            <td class="text-right muted"><?= e($pct) ?>%</td>
                            <td class="text-right money is-income"><?= e(format_money($row['total'], $sym)) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </article>
</section>
