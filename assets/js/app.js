/* Pulso — Interacciones, atajos de teclado y evaluador rápido */
(function () {
  'use strict';

  const modal = document.getElementById('txModal');
  const form = document.getElementById('txForm');
  const typeInput = document.getElementById('txType');
  const idInput = document.getElementById('txId');
  const amountInput = document.getElementById('txAmount');
  const amountPreview = document.getElementById('txAmountPreview');
  const descInput = document.getElementById('txDescription');
  const dateInput = document.getElementById('txDate');
  const accSelect = document.getElementById('txAccount');
  const catGroup = document.getElementById('txCategoryGroup');
  const catSelect = document.getElementById('txCategory');
  const transferGroup = document.getElementById('txTransferToGroup');
  const transferSelect = document.getElementById('txTransferTo');
  const tagsInput = document.getElementById('txTags');
  const notesInput = document.getElementById('txNotes');
  const modalTitle = document.getElementById('txModalTitle');
  const submitBtn = document.getElementById('txSubmitBtn');
  const typeTabs = document.getElementById('txTypeTabs');
  const accountLabel = document.getElementById('txAccountLabel');
  const sym = (window.PULSO_CONFIG && window.PULSO_CONFIG.currencySymbol) || '$';

  function evalMathPreview(raw) {
    if (!raw || !/[+\-*/]/.test(raw.slice(1))) return null;
    const clean = raw.replace(/,/g, '.').replace(/[^0-9.+\-*/()]/g, '');
    if (!clean) return null;
    try {
      // Parser aritmético simple sin eval()
      const tokens = clean.match(/(\d+(?:\.\d+)?|[+\-*/()])/g);
      if (!tokens) return null;
      let idx = 0;
      function parseExpr() {
        let left = parseTerm();
        while (tokens[idx] === '+' || tokens[idx] === '-') {
          const op = tokens[idx++];
          const right = parseTerm();
          left = op === '+' ? left + right : left - right;
        }
        return left;
      }
      function parseTerm() {
        let left = parseFactor();
        while (tokens[idx] === '*' || tokens[idx] === '/') {
          const op = tokens[idx++];
          const right = parseFactor();
          left = op === '*' ? left * right : (right === 0 ? NaN : left / right);
        }
        return left;
      }
      function parseFactor() {
        if (tokens[idx] === '(') {
          idx++;
          const val = parseExpr();
          idx++;
          return val;
        }
        if (tokens[idx] === '-') {
          idx++;
          return -parseFactor();
        }
        return parseFloat(tokens[idx++]);
      }
      const res = parseExpr();
      return Number.isFinite(res) && res > 0 ? res : null;
    } catch (_) {
      return null;
    }
  }

  function setTxType(type) {
    if (!typeInput) return;
    typeInput.value = type;
    if (typeTabs) {
      typeTabs.querySelectorAll('.seg-btn').forEach(btn => {
        btn.classList.toggle('is-active', btn.dataset.type === type);
      });
    }
    const isTransfer = type === 'transfer';
    if (catGroup) catGroup.hidden = isTransfer;
    if (transferGroup) transferGroup.hidden = !isTransfer;
    if (accountLabel) accountLabel.textContent = isTransfer ? 'Cuenta origen' : 'Cuenta / Billetera';
    if (transferSelect) transferSelect.required = isTransfer;

    if (catSelect && !isTransfer) {
      let firstMatch = '';
      Array.from(catSelect.options).forEach(opt => {
        if (!opt.value) return;
        const match = opt.dataset.catType === type;
        opt.hidden = !match;
        if (match && !firstMatch) firstMatch = opt.value;
      });
      const selectedOpt = catSelect.options[catSelect.selectedIndex];
      if (selectedOpt && selectedOpt.hidden) {
        catSelect.value = '';
      }
    }
  }

  function openModalForCreate(type, preset) {
    if (!modal || !form) return;
    form.action = form.dataset.createAction;
    idInput.value = '';
    modalTitle.textContent = 'Registrar movimiento';
    submitBtn.textContent = 'Guardar movimiento';
    amountInput.value = preset ? preset.amount : '';
    descInput.value = preset ? preset.description : '';
    dateInput.value = new Date().toISOString().slice(0, 10);
    tagsInput.value = '';
    notesInput.value = '';
    if (preset && preset.accountId) accSelect.value = String(preset.accountId);
    setTxType(type || 'expense');
    if (preset && preset.categoryId) catSelect.value = String(preset.categoryId);
    if (amountPreview) amountPreview.textContent = '';
    modal.hidden = false;
    setTimeout(() => amountInput.focus(), 40);
  }

  function openModalForEdit(tx) {
    if (!modal || !form) return;
    form.action = form.dataset.editAction;
    idInput.value = tx.id;
    modalTitle.textContent = 'Editar movimiento';
    submitBtn.textContent = 'Actualizar movimiento';
    setTxType(tx.type || 'expense');
    amountInput.value = tx.amount;
    descInput.value = tx.description || '';
    dateInput.value = tx.tx_date || new Date().toISOString().slice(0, 10);
    accSelect.value = String(tx.account_id);
    if (tx.category_id) catSelect.value = String(tx.category_id);
    if (tx.transfer_to_account_id) transferSelect.value = String(tx.transfer_to_account_id);
    tagsInput.value = tx.tags || '';
    notesInput.value = tx.notes || '';
    if (amountPreview) amountPreview.textContent = '';
    modal.hidden = false;
    setTimeout(() => amountInput.focus(), 40);
  }

  function closeModal() {
    if (modal) modal.hidden = true;
  }

  document.querySelectorAll('.js-open-tx-modal').forEach(btn => {
    btn.addEventListener('click', () => openModalForCreate(btn.dataset.txType || 'expense'));
  });

  document.querySelectorAll('.js-preset-fill').forEach(btn => {
    btn.addEventListener('click', () => {
      openModalForCreate(btn.dataset.type || 'expense', {
        amount: btn.dataset.amount,
        description: btn.dataset.description,
        accountId: btn.dataset.accountId,
        categoryId: btn.dataset.categoryId,
      });
    });
  });

  document.querySelectorAll('.js-edit-tx').forEach(btn => {
    btn.addEventListener('click', () => {
      try {
        const tx = JSON.parse(btn.dataset.tx || '{}');
        openModalForEdit(tx);
      } catch (_) {}
    });
  });

  document.querySelectorAll('.js-close-tx-modal').forEach(btn => {
    btn.addEventListener('click', closeModal);
  });

  if (modal) {
    modal.addEventListener('click', e => {
      if (e.target === modal) closeModal();
    });
  }

  if (typeTabs) {
    typeTabs.querySelectorAll('.seg-btn').forEach(btn => {
      btn.addEventListener('click', () => setTxType(btn.dataset.type));
    });
  }

  if (amountInput && amountPreview) {
    amountInput.addEventListener('input', () => {
      const val = evalMathPreview(amountInput.value);
      amountPreview.textContent = val !== null ? `= ${sym}${val.toFixed(2)}` : '';
    });
  }

  // Atajo de teclado 'N' para abrir rápido el registro
  document.addEventListener('keydown', e => {
    if (e.key === 'Escape' && modal && !modal.hidden) {
      closeModal();
      return;
    }
    if ((e.key === 'n' || e.key === 'N') && !e.ctrlKey && !e.metaKey && !e.altKey) {
      const tag = (document.activeElement && document.activeElement.tagName) || '';
      if (['INPUT', 'TEXTAREA', 'SELECT'].includes(tag)) return;
      if (modal && modal.hidden) {
        e.preventDefault();
        openModalForCreate('expense');
      }
    }
  });

  // Sincronizar símbolo de moneda en Settings
  const curSelect = document.getElementById('s_cur');
  const symInput = document.getElementById('s_sym');
  if (curSelect && symInput) {
    try {
      const map = JSON.parse(curSelect.dataset.currencies || '{}');
      curSelect.addEventListener('change', () => {
        if (map[curSelect.value]) symInput.value = map[curSelect.value].symbol;
      });
    } catch (_) {}
  }

  // Auto-ocultar notificaciones flash
  document.querySelectorAll('.js-auto-dismiss').forEach(el => {
    setTimeout(() => {
      el.style.transition = 'opacity .35s ease';
      el.style.opacity = '0';
      setTimeout(() => el.remove(), 350);
    }, 4500);
  });

  // Inicializar gráficos si existen
  const cashflowWrap = document.getElementById('cashflowChartWrap');
  if (cashflowWrap && window.PulsoCharts) {
    const monthly = JSON.parse(cashflowWrap.dataset.monthly || '[]');
    const daily = JSON.parse(cashflowWrap.dataset.daily || '[]');
    const cSym = cashflowWrap.dataset.currency || '$';
    let mode = 'monthly';

    const draw = () => window.PulsoCharts.renderBarChart(cashflowWrap, mode === 'monthly' ? monthly : daily, cSym);
    draw();

    const tabs = document.getElementById('chartModeTabs');
    if (tabs) {
      tabs.querySelectorAll('.seg-btn').forEach(btn => {
        btn.addEventListener('click', () => {
          mode = btn.dataset.chart || 'monthly';
          tabs.querySelectorAll('.seg-btn').forEach(b => b.classList.toggle('is-active', b === btn));
          draw();
        });
      });
    }
    window.addEventListener('resize', draw);
  }

  const donutWrap = document.getElementById('categoryDonutWrap');
  if (donutWrap && window.PulsoCharts) {
    const items = JSON.parse(donutWrap.dataset.items || '[]');
    const dSym = donutWrap.dataset.currency || '$';
    window.PulsoCharts.renderDonut(donutWrap, items, dSym);
  }

  const annualWrap = document.getElementById('annualChartWrap');
  if (annualWrap && window.PulsoCharts) {
    const m12 = JSON.parse(annualWrap.dataset.monthly || '[]');
    const aSym = annualWrap.dataset.currency || '$';
    const drawAnnual = () => window.PulsoCharts.renderBarChart(annualWrap, m12, aSym);
    drawAnnual();
    window.addEventListener('resize', drawAnnual);
  }
})();
