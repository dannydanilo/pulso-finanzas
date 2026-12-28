<?php
declare(strict_types=1);

use App\Core\Csrf;
use App\Models\Account;
use App\Models\Category;

if (!defined('APP_ROOT')) {
    http_response_code(403);
    exit('Acceso denegado.');
}

$theme = $user['theme'] ?? 'light';
$privacy = !empty($user['privacy_mode']);
$sym = (string) ($user['currency_symbol'] ?? '$');
$flashSuccess = flash('success');
$flashError = flash('error');

$navAccounts = $accounts ?? Account::allWithBalance((int) $user['id'], false);
$navCategories = $categories ?? Category::all((int) $user['id'], null, false);
$headerNetWorth = 0.0;
foreach ($navAccounts as $a) {
    if ((int) ($a['is_archived'] ?? 0) === 0 && (int) ($a['include_in_net_worth'] ?? 1) === 1) {
        $headerNetWorth += (float) ($a['current_balance'] ?? 0);
    }
}
?>
<!doctype html>
<html lang="es" data-theme="<?= e($theme) ?>" data-privacy="<?= $privacy ? '1' : '0' ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= e(Csrf::token()) ?>">
    <title><?= e($pageTitle ?? 'Pulso') ?> · Pulso</title>
    <link rel="icon" href="<?= e(asset('img/favicon.svg')) ?>" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body>
<div class="app-shell">
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-top">
            <a href="<?= e(url('/')) ?>" class="brand-lockup">
                <img src="<?= e(asset('img/favicon.svg')) ?>" alt="Pulso" class="brand-mark">
                <div>
                    <div class="brand-name">Pulso</div>
                    <div class="brand-tag">Finanzas Personales</div>
                </div>
            </a>

            <div class="networth-pill">
                <span class="networth-label">Patrimonio neto</span>
                <strong class="money networth-value"><?= e(format_money($headerNetWorth, $sym)) ?></strong>
                <?php if (!empty($user['secondary_currency_code']) && !empty($user['secondary_exchange_rate'])): ?>
                    <span class="networth-secondary money">
                        ≈ <?= e(format_money($headerNetWorth * (float) $user['secondary_exchange_rate'], (string) ($user['secondary_currency_symbol'] ?: $user['secondary_currency_code']))) ?>
                    </span>
                <?php endif; ?>
            </div>

            <button type="button" class="btn btn-primary btn-block js-open-tx-modal" data-tx-type="expense">
                <span class="btn-icon">+</span> Registrar movimiento <kbd class="kbd">N</kbd>
            </button>
        </div>

        <nav class="sidebar-nav" aria-label="Menú principal">
            <a href="<?= e(url('/')) ?>" class="nav-item <?= ($activeNav ?? '') === 'dashboard' ? 'is-active' : '' ?>">
                <svg viewBox="0 0 24 24" class="nav-svg" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="9" rx="2"/><rect x="14" y="3" width="7" height="5" rx="2"/><rect x="14" y="12" width="7" height="9" rx="2"/><rect x="3" y="16" width="7" height="5" rx="2"/></svg>
                <span>Resumen</span>
            </a>
            <a href="<?= e(url('/movimientos')) ?>" class="nav-item <?= ($activeNav ?? '') === 'transactions' ? 'is-active' : '' ?>">
                <svg viewBox="0 0 24 24" class="nav-svg" fill="none" stroke="currentColor" stroke-width="2"><path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/></svg>
                <span>Movimientos</span>
            </a>
            <a href="<?= e(url('/cuentas')) ?>" class="nav-item <?= ($activeNav ?? '') === 'accounts' ? 'is-active' : '' ?>">
                <svg viewBox="0 0 24 24" class="nav-svg" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/></svg>
                <span>Cuentas</span>
            </a>
            <a href="<?= e(url('/presupuestos')) ?>" class="nav-item <?= ($activeNav ?? '') === 'budgets' ? 'is-active' : '' ?>">
                <svg viewBox="0 0 24 24" class="nav-svg" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                <span>Presupuestos</span>
            </a>
            <a href="<?= e(url('/recurrentes')) ?>" class="nav-item <?= ($activeNav ?? '') === 'recurring' ? 'is-active' : '' ?>">
                <svg viewBox="0 0 24 24" class="nav-svg" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 2l4 4-4 4"/><path d="M3 11v-1a4 4 0 0 1 4-4h14"/><path d="M7 22l-4-4 4-4"/><path d="M21 13v1a4 4 0 0 1-4 4H3"/></svg>
                <span>Recurrentes</span>
            </a>
            <a href="<?= e(url('/metas')) ?>" class="nav-item <?= ($activeNav ?? '') === 'goals' ? 'is-active' : '' ?>">
                <svg viewBox="0 0 24 24" class="nav-svg" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="5"/><circle cx="12" cy="12" r="1"/></svg>
                <span>Metas</span>
            </a>
            <a href="<?= e(url('/reportes')) ?>" class="nav-item <?= ($activeNav ?? '') === 'reports' ? 'is-active' : '' ?>">
                <svg viewBox="0 0 24 24" class="nav-svg" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 3v18h18"/><path d="M18 17V9M13 17V5M8 17v-3"/></svg>
                <span>Reportes</span>
            </a>
            <a href="<?= e(url('/configuracion')) ?>" class="nav-item <?= ($activeNav ?? '') === 'settings' ? 'is-active' : '' ?>">
                <svg viewBox="0 0 24 24" class="nav-svg" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9c.26.6.85 1 1.51 1H21a2 2 0 0 1 0 4h-.09c-.66 0-1.25.4-1.51 1z"/></svg>
                <span>Configuración</span>
            </a>
        </nav>

        <div class="sidebar-footer">
            <div class="user-chip">
                <div class="user-avatar"><?= e(mb_strtoupper(mb_substr((string) ($user['name'] ?? 'U'), 0, 1))) ?></div>
                <div class="user-meta">
                    <div class="user-name"><?= e($user['name']) ?></div>
                    <div class="user-currency"><?= e($user['currency_code']) ?> (<?= e($sym) ?>)</div>
                </div>
            </div>
            <form method="post" action="<?= e(url('/logout')) ?>">
                <?= Csrf::field() ?>
                <button type="submit" class="btn-icon-only" title="Cerrar sesión" aria-label="Cerrar sesión">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                </button>
            </form>
        </div>
    </aside>

    <div class="main-wrap">
        <header class="topbar">
            <div class="topbar-left">
                <a href="<?= e(url('/')) ?>" class="mobile-brand">
                    <img src="<?= e(asset('img/favicon.svg')) ?>" alt="Pulso" class="brand-mark-sm">
                    <span>Pulso</span>
                </a>
                <h1 class="page-title"><?= e($pageTitle ?? 'Resumen') ?></h1>
            </div>
            <div class="topbar-actions">
                <form method="post" action="<?= e(url('/preferencias/privacidad')) ?>" class="inline-form">
                    <?= Csrf::field() ?>
                    <button type="submit" class="btn btn-ghost btn-sm js-toggle-privacy" title="Ocultar o mostrar montos" aria-label="Modo privacidad">
                        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        <span class="hide-sm"><?= $privacy ? 'Mostrar montos' : 'Privacidad' ?></span>
                    </button>
                </form>
                <form method="post" action="<?= e(url('/preferencias/tema')) ?>" class="inline-form">
                    <?= Csrf::field() ?>
                    <button type="submit" class="btn btn-ghost btn-sm js-toggle-theme" title="Cambiar tema claro/oscuro" aria-label="Cambiar tema">
                        <?php if ($theme === 'dark'): ?>
                            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/></svg>
                        <?php else: ?>
                            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
                        <?php endif; ?>
                    </button>
                </form>
                <button type="button" class="btn btn-primary btn-sm js-open-tx-modal hide-desktop-cta" data-tx-type="expense">
                    + Nuevo
                </button>
            </div>
        </header>

        <main class="main-content">
            <?php if ($flashSuccess): ?>
                <div class="alert alert-success js-auto-dismiss"><?= e($flashSuccess) ?></div>
            <?php endif; ?>
            <?php if ($flashError): ?>
                <div class="alert alert-danger"><?= e($flashError) ?></div>
            <?php endif; ?>
