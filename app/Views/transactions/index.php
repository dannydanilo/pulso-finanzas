<?php
declare(strict_types=1);

use App\Core\Csrf;

if (!defined('APP_ROOT')) {
    http_response_code(403);
    exit('Acceso denegado.');
}

$sym = (string) ($user['currency_symbol'] ?? '$');
$exportQuery = http_build_query(array_filter([
    'mes' => $filters['month'] ?: 'all',
    'tipo' => $filters['type'],
    'cuenta' => $filters['account_id'],
    'categoria' => $filters['category_id'],
    'desde' => $filters['from'],
    'hasta' => $filters['to'],
    'q' => $filters['q'],
    'export' => 'csv',
]));
?>

<div class="page-actions-bar">
    <div class="summary-pills">
        <span class="summary-pill">Ingresos: <strong class="money is-income"><?= e(format_money($summary['income'], $sym)) ?></strong></span>
        <span class="summary-pill">Egresos: <strong class="money is-expense"><?= e(format_money($summary['expense'], $sym)) ?></strong></span>
        <span class="summary-pill">Neto: <strong class="money <?= $summary['net'] >= 0 ? 'is-income' : 'is-expense' ?>"><?= e(format_money($summary['net'], $sym, true)) ?></strong></span>
        <span class="summary-pill muted"><?= (int) $summary['count'] ?> registro(s)</span>
    </div>
    <div class="quick-actions-row">
        <a href="<?= e(url('/movimientos?' . $exportQuery)) ?>" class="btn btn-ghost btn-sm">Exportar CSV</a>
        <button type="button" class="btn btn-primary btn-sm js-open-tx-modal" data-tx-type="expense">+ Registrar</button>
    </div>
</div>

<form method="get" action="<?= e(url('/movimientos')) ?>" class="card filter-card">
    <div class="filter-grid">
        <div class="field">
            <label for="f_q">Buscar</label>
            <input id="f_q" type="text" name="q" value="<?= e($filters['q']) ?>" placeholder="Descripción, nota o etiqueta...">
        </div>
        <div class="field">
            <label for="f_mes">Mes</label>
            <input id="f_mes" type="month" name="mes" value="<?= e($filters['month']) ?>">
        </div>
        <div class="field">
            <label for="f_tipo">Tipo</label>
            <select id="f_tipo" name="tipo">
                <option value="">Todos</option>
                <option value="income" <?= $filters['type'] === 'income' ? 'selected' : '' ?>>Ingresos</option>
                <option value="expense" <?= $filters['type'] === 'expense' ? 'selected' : '' ?>>Egresos</option>
                <option value="transfer" <?= $filters['type'] === 'transfer' ? 'selected' : '' ?>>Transferencias</option>
            </select>
        </div>
        <div class="field">
            <label for="f_cuenta">Cuenta</label>
            <select id="f_cuenta" name="cuenta">
                <option value="">Todas</option>
                <?php foreach ($accounts as $acc): ?>
                    <option value="<?= (int) $acc['id'] ?>" <?= (string) $filters['account_id'] === (string) $acc['id'] ? 'selected' : '' ?>><?= e($acc['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="f_cat">Categoría</label>
            <select id="f_cat" name="categoria">
                <option value="">Todas</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= (int) $cat['id'] ?>" <?= (string) $filters['category_id'] === (string) $cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filter-btns">
            <button type="submit" class="btn btn-primary btn-sm">Filtrar</button>
            <a href="<?= e(url('/movimientos?mes=all')) ?>" class="btn btn-ghost btn-sm">Ver todos</a>
        </div>
    </div>
</form>

<div class="card table-card">
    <?php if ($transactions === []): ?>
        <div class="empty-state">
            <p>No se encontraron movimientos con los filtros actuales.</p>
            <button type="button" class="btn btn-primary btn-sm js-open-tx-modal" data-tx-type="expense">Agregar movimiento</button>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Descripción</th>
                        <th>Categoría</th>
                        <th>Cuenta</th>
                        <th class="text-right">Monto</th>
                        <th class="text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($transactions as $tx): ?>
                        <tr>
                            <td class="nowrap muted"><?= e(format_date_es($tx['tx_date'])) ?></td>
                            <td>
                                <div class="tx-title"><?= e($tx['description']) ?></div>
                                <?php if (!empty($tx['tags']) || !empty($tx['notes'])): ?>
                                    <div class="tx-meta">
                                        <?php if (!empty($tx['tags'])): ?>
                                            <span class="tag-chip">#<?= e($tx['tags']) ?></span>
                                        <?php endif; ?>
                                        <?php if (!empty($tx['notes'])): ?>
                                            <span><?= e($tx['notes']) ?></span>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($tx['type'] === 'transfer'): ?>
                                    <span class="badge badge-transfer">Transferencia</span>
                                <?php else: ?>
                                    <span class="cat-pill">
                                        <span class="dot" style="background: <?= e($tx['category_color'] ?: '#64748B') ?>"></span>
                                        <?= e($tx['category_name'] ?? 'Sin categoría') ?>
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="nowrap">
                                <?php if ($tx['type'] === 'transfer'): ?>
                                    <?= e($tx['account_name']) ?> &rarr; <?= e($tx['transfer_to_account_name'] ?? '') ?>
                                <?php else: ?>
                                    <?= e($tx['account_name']) ?>
                                <?php endif; ?>
                            </td>
                            <td class="text-right nowrap money <?= $tx['type'] === 'income' ? 'is-income' : ($tx['type'] === 'expense' ? 'is-expense' : 'is-transfer') ?>">
                                <?= $tx['type'] === 'income' ? '+' : ($tx['type'] === 'expense' ? '−' : '⇄ ') ?><?= e(format_money($tx['amount'], $sym)) ?>
                            </td>
                            <td class="text-right nowrap">
                                <button type="button" class="btn-icon-only js-edit-tx" title="Editar" data-tx='<?= e(json_encode_safe($tx)) ?>'>✎</button>
                                <form method="post" action="<?= e(url('/movimientos/eliminar')) ?>" class="inline-form" onsubmit="return confirm('¿Eliminar este movimiento?');">
                                    <?= Csrf::field() ?>
                                    <input type="hidden" name="id" value="<?= (int) $tx['id'] ?>">
                                    <input type="hidden" name="redirect_to" value="/movimientos">
                                    <button type="submit" class="btn-icon-only text-danger" title="Eliminar">&times;</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($totalPages > 1): ?>
            <div class="pagination">
                <?php for ($p = 1; $p <= $totalPages; $p++):
                    $qParams = $_GET;
                    $qParams['p'] = $p;
                ?>
                    <a href="<?= e(url('/movimientos?' . http_build_query($qParams))) ?>" class="page-link <?= $p === $page ? 'is-active' : '' ?>"><?= $p ?></a>
                <?php endfor; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>
