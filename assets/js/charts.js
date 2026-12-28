/* Pulso — Gráficos SVG interactivos sin dependencias externas */
(function () {
  'use strict';

  function formatMoney(val, sym) {
    const n = Number(val) || 0;
    const parts = Math.abs(n).toFixed(2).split('.');
    const intPart = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    return (n < 0 ? '-' : '') + sym + intPart + ',' + parts[1];
  }

  function renderBarChart(container, data, sym) {
    if (!container) return;
    container.innerHTML = '';

    if (!Array.isArray(data) || data.length === 0) {
      container.innerHTML = '<div class="empty-state"><p>Sin datos suficientes para graficar.</p></div>';
      return;
    }

    const width = Math.max(container.clientWidth || 620, 320);
    const height = 235;
    const pad = { top: 18, right: 16, bottom: 32, left: 56 };
    const innerW = width - pad.left - pad.right;
    const innerH = height - pad.top - pad.bottom;

    let maxVal = 0;
    data.forEach(d => {
      maxVal = Math.max(maxVal, Number(d.income) || 0, Number(d.expense) || 0);
    });
    if (maxVal <= 0) maxVal = 100;
    maxVal = maxVal * 1.12;

    const svgNS = 'http://www.w3.org/2000/svg';
    const svg = document.createElementNS(svgNS, 'svg');
    svg.setAttribute('viewBox', `0 0 ${width} ${height}`);
    svg.style.width = '100%';
    svg.style.height = height + 'px';

    // Grid horizontal lines
    for (let i = 0; i <= 4; i++) {
      const y = pad.top + (innerH / 4) * i;
      const line = document.createElementNS(svgNS, 'line');
      line.setAttribute('x1', pad.left);
      line.setAttribute('x2', width - pad.right);
      line.setAttribute('y1', y);
      line.setAttribute('y2', y);
      line.setAttribute('stroke', 'var(--border)');
      line.setAttribute('stroke-dasharray', i === 4 ? '' : '3 3');
      svg.appendChild(line);

      const labelVal = maxVal * (1 - i / 4);
      const txt = document.createElementNS(svgNS, 'text');
      txt.setAttribute('x', pad.left - 8);
      txt.setAttribute('y', y + 4);
      txt.setAttribute('text-anchor', 'end');
      txt.setAttribute('fill', 'var(--text-muted)');
      txt.setAttribute('font-size', '11');
      txt.setAttribute('font-family', 'var(--font-mono)');
      txt.textContent = labelVal >= 1000 ? sym + (labelVal / 1000).toFixed(1) + 'k' : sym + Math.round(labelVal);
      svg.appendChild(txt);
    }

    const tooltip = document.createElement('div');
    tooltip.className = 'chart-tooltip';
    tooltip.style.display = 'none';
    container.appendChild(tooltip);

    const groupW = innerW / data.length;
    const barW = Math.max(3, Math.min(18, groupW * 0.32));
    const gap = Math.max(1, barW * 0.25);

    data.forEach((d, idx) => {
      const inc = Number(d.income) || 0;
      const exp = Number(d.expense) || 0;
      const cx = pad.left + groupW * idx + groupW / 2;

      const incH = (inc / maxVal) * innerH;
      const expH = (exp / maxVal) * innerH;

      const rectInc = document.createElementNS(svgNS, 'rect');
      rectInc.setAttribute('x', cx - barW - gap / 2);
      rectInc.setAttribute('y', pad.top + innerH - incH);
      rectInc.setAttribute('width', barW);
      rectInc.setAttribute('height', Math.max(inc > 0 ? 2 : 0, incH));
      rectInc.setAttribute('rx', Math.min(4, barW / 2));
      rectInc.setAttribute('fill', 'var(--income)');
      svg.appendChild(rectInc);

      const rectExp = document.createElementNS(svgNS, 'rect');
      rectExp.setAttribute('x', cx + gap / 2);
      rectExp.setAttribute('y', pad.top + innerH - expH);
      rectExp.setAttribute('width', barW);
      rectExp.setAttribute('height', Math.max(exp > 0 ? 2 : 0, expH));
      rectExp.setAttribute('rx', Math.min(4, barW / 2));
      rectExp.setAttribute('fill', 'var(--expense)');
      svg.appendChild(rectExp);

      // X axis label (skip some if daily)
      const showLabel = data.length <= 12 || idx % 3 === 0 || idx === data.length - 1;
      if (showLabel) {
        const lbl = document.createElementNS(svgNS, 'text');
        lbl.setAttribute('x', cx);
        lbl.setAttribute('y', height - 8);
        lbl.setAttribute('text-anchor', 'middle');
        lbl.setAttribute('fill', 'var(--text-muted)');
        lbl.setAttribute('font-size', '11');
        lbl.textContent = d.label;
        svg.appendChild(lbl);
      }

      // Hover hit target
      const hit = document.createElementNS(svgNS, 'rect');
      hit.setAttribute('x', pad.left + groupW * idx);
      hit.setAttribute('y', pad.top);
      hit.setAttribute('width', groupW);
      hit.setAttribute('height', innerH);
      hit.setAttribute('fill', 'transparent');
      hit.style.cursor = 'pointer';
      hit.addEventListener('mouseenter', () => {
        tooltip.innerHTML = `<strong>${d.label}</strong><br>Ingresos: ${formatMoney(inc, sym)}<br>Egresos: ${formatMoney(exp, sym)}`;
        tooltip.style.display = 'block';
        const left = Math.min(width - 150, Math.max(8, cx - 60));
        tooltip.style.left = left + 'px';
        tooltip.style.top = '8px';
      });
      hit.addEventListener('mouseleave', () => {
        tooltip.style.display = 'none';
      });
      svg.appendChild(hit);
    });

    container.appendChild(svg);
  }

  function renderDonut(container, items, sym) {
    if (!container || !Array.isArray(items) || items.length === 0) return;
    container.innerHTML = '';

    const total = items.reduce((acc, it) => acc + (Number(it.total) || 0), 0);
    if (total <= 0) return;

    const size = 150;
    const r = 56;
    const cx = size / 2;
    const cy = size / 2;
    const circumference = 2 * Math.PI * r;

    const svgNS = 'http://www.w3.org/2000/svg';
    const svg = document.createElementNS(svgNS, 'svg');
    svg.setAttribute('viewBox', `0 0 ${size} ${size}`);

    let offset = 0;
    items.forEach(it => {
      const val = Number(it.total) || 0;
      const frac = val / total;
      const dash = frac * circumference;

      const circle = document.createElementNS(svgNS, 'circle');
      circle.setAttribute('cx', cx);
      circle.setAttribute('cy', cy);
      circle.setAttribute('r', r);
      circle.setAttribute('fill', 'none');
      circle.setAttribute('stroke', it.color || '#64748B');
      circle.setAttribute('stroke-width', '20');
      circle.setAttribute('stroke-dasharray', `${dash} ${circumference - dash}`);
      circle.setAttribute('stroke-dashoffset', -offset);
      circle.setAttribute('transform', `rotate(-90 ${cx} ${cy})`);
      svg.appendChild(circle);
      offset += dash;
    });

    const centerText = document.createElementNS(svgNS, 'text');
    centerText.setAttribute('x', cx);
    centerText.setAttribute('y', cy - 2);
    centerText.setAttribute('text-anchor', 'middle');
    centerText.setAttribute('fill', 'var(--text-muted)');
    centerText.setAttribute('font-size', '10');
    centerText.textContent = 'TOTAL';
    svg.appendChild(centerText);

    const centerVal = document.createElementNS(svgNS, 'text');
    centerVal.setAttribute('x', cx);
    centerVal.setAttribute('y', cy + 14);
    centerVal.setAttribute('text-anchor', 'middle');
    centerVal.setAttribute('fill', 'var(--text)');
    centerVal.setAttribute('font-size', '12');
    centerVal.setAttribute('font-weight', '700');
    centerVal.setAttribute('font-family', 'var(--font-mono)');
    centerVal.textContent = total >= 1000 ? sym + (total / 1000).toFixed(1) + 'k' : sym + Math.round(total);
    svg.appendChild(centerVal);

    container.appendChild(svg);
  }

  window.PulsoCharts = { renderBarChart, renderDonut };
})();
