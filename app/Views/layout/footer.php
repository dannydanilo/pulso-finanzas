<?php
declare(strict_types=1);

use App\Core\Csrf;
use App\Models\Account;
use App\Models\Category;

if (!defined('APP_ROOT')) {
    http_response_code(403);
    exit('Acceso denegado.');
}

$modalAccounts = $accounts ?? Account::allWithBalance((int) $user['id'], false);
$modalCategories = $categories ?? Category::all((int) $user['id'], null, false);
$sym = (string) ($user['currency_symbol'] ?? '$');
$currentPath = current_route();
?>
        </main>
    </div>
</div>

<!-- Navegación móvil inferior -->
<nav class="mobile-bottom-nav" aria-label="Navegación móvil">
    <a href="<?= e(url('/')) ?>" class="<?= ($activeNav ?? '') === 'dashboard' ? 'is-active' : '' ?>">
        <span>Resumen</span>
    </a>
    <a href="<?= e(url('/movimientos')) ?>" class="<?= ($activeNav ?? '') === 'transactions' ? 'is-active' : '' ?>">
        <span>Movimientos</span>
    </a>
    <button type="button" class="mobile-fab js-open-tx-modal" data-tx-type="expense" aria-label="Registrar movimiento">+</button>
    <a href="<?= e(url('/presupuestos')) ?>" class="<?= ($activeNav ?? '') === 'budgets' ? 'is-active' : '' ?>">
        <span>Límites</span>
    </a>
    <a href="<?= e(url('/cuentas')) ?>" class="<?= ($activeNav ?? '') === 'accounts' ? 'is-active' : '' ?>">
        <span>Cuentas</span>
    </a>
</nav>

<!-- Modal Universal: Registrar / Editar Movimiento -->
<div class="modal-backdrop" id="txModal" hidden>
    <div class="modal-dialog" role="dialog" aria-modal="true" aria-labelledby="txModalTitle">
        <div class="modal-header">
            <h2 id="txModalTitle">Registrar movimiento</h2>
            <button type="button" class="btn-icon-only js-close-tx-modal" aria-label="Cerrar">&times;</button>
        </div>

        <form method="post" action="<?= e(url('/movimientos/crear')) ?>" id="txForm" data-create-action="<?= e(url('/movimientos/crear')) ?>" data-edit-action="<?= e(url('/movimientos/editar')) ?>">
            <?= Csrf::field() ?>
            <input type="hidden" name="id" id="txId" value="">
            <input type="hidden" name="redirect_to" value="<?= e($currentPath) ?>">
            <input type="hidden" name="type" id="txType" value="expense">

            <div class="segmented" id="txTypeTabs">
                <button type="button" class="seg-btn is-active" data-type="expense">Egreso</button>
                <button type="button" class="seg-btn" data-type="income">Ingreso</button>
                <button type="button" class="seg-btn" data-type="transfer">Transferencia</button>
            </div>

            <div class="amount-box">
                <span class="amount-currency"><?= e($sym) ?></span>
                <input
                    type="text"
                    name="amount"
                    id="txAmount"
                    class="amount-input"
                    inputmode="decimal"
                    autocomplete="off"
                    placeholder="0.00 (acepta 45+12.5)"
                    required
                >
                <span class="amount-preview" id="txAmountPreview"></span>
            </div>

            <div class="form-row-2">
                <div class="field">
                    <label for="txDescription">Descripción</label>
                    <input type="text" name="description" id="txDescription" maxlength="255" placeholder="Ej. Supermercado, Nómina, Café...">
                </div>
                <div class="field">
                    <label for="txDate">Fecha</label>
                    <input type="date" name="tx_date" id="txDate" value="<?= e(date('Y-m-d')) ?>" required>
                </div>
            </div>

            <div class="form-row-2">
                <div class="field">
                    <label for="txAccount" id="txAccountLabel">Cuenta / Billetera</label>
                    <select name="account_id" id="txAccount" required>
                        <?php foreach ($modalAccounts as $acc): ?>
                            <option value="<?= (int) $acc['id'] ?>"><?= e($acc['name']) ?> (<?= e(format_money($acc['current_balance'], $sym)) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field" id="txCategoryGroup">
                    <label for="txCategory">Categoría</label>
                    <select name="category_id" id="txCategory">
                        <option value="">Sin categoría</option>
                        <?php foreach ($modalCategories as $cat): ?>
                            <option value="<?= (int) $cat['id'] ?>" data-cat-type="<?= e($cat['type']) ?>">
                                <?= e($cat['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field" id="txTransferToGroup" hidden>
                    <label for="txTransferTo">Cuenta destino</label>
                    <select name="transfer_to_account_id" id="txTransferTo">
                        <option value="">Selecciona destino...</option>
                        <?php foreach ($modalAccounts as $acc): ?>
                            <option value="<?= (int) $acc['id'] ?>"><?= e($acc['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-row-2">
                <div class="field">
                    <label for="txTags">Etiquetas (opcional)</label>
                    <input type="text" name="tags" id="txTags" maxlength="255" placeholder="ej. trabajo, urgente, viaje">
                </div>
                <div class="field">
                    <label for="txNotes">Notas (opcional)</label>
                    <input type="text" name="notes" id="txNotes" placeholder="Detalle adicional...">
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-ghost js-close-tx-modal">Cancelar</button>
                <button type="submit" class="btn btn-primary" id="txSubmitBtn">Guardar movimiento</button>
            </div>
        </form>
    </div>
</div>

<script>
window.PULSO_CONFIG = {
    currencySymbol: <?= json_encode_safe($sym) ?>,
    toggleThemeUrl: <?= json_encode_safe(url('/preferencias/tema')) ?>,
    togglePrivacyUrl: <?= json_encode_safe(url('/preferencias/privacidad')) ?>
};
</script>
<script src="<?= e(asset('js/charts.js')) ?>"></script>
<script src="<?= e(asset('js/app.js')) ?>"></script>
</body>
</html>
