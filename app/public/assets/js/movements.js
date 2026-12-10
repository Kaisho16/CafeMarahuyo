/* Stock movements log: filters, totals, paging and CSV export. */
(function () {
  'use strict';
  const { api, fmt, esc, icon, toast } = window.CM;

  const DEFAULTS = { type: '', range: '30', dateFrom: '', dateTo: '', reason: '', categoryId: '', itemId: '', search: '', page: 1, pageSize: 20 };
  const initial = CM.urlState.read();
  const state = { ...DEFAULTS };
  Object.keys(DEFAULTS).forEach((k) => { if (initial[k] !== undefined) state[k] = initial[k]; });
  state.page = Number(state.page) || 1;
  state.pageSize = [20, 50, 100].includes(Number(state.pageSize)) ? Number(state.pageSize) : 20;

  const tbody = document.getElementById('mv-body');
  const foot = document.getElementById('mv-foot');
  const rangeSelect = document.getElementById('filter-range');
  const fromInput = document.getElementById('filter-from');
  const toInput = document.getElementById('filter-to');
  const reasonSelect = document.getElementById('filter-reason');
  const categorySelect = document.getElementById('filter-category');
  const searchInput = document.getElementById('search-input');
  let requestNo = 0;

  const typeTabs = CM.segmented(document.getElementById('type-tabs'), (v) => { state.type = v; state.page = 1; load(); });
  typeTabs.set(state.type);
  rangeSelect.value = state.range;
  reasonSelect.value = state.reason;
  searchInput.value = state.search;

  function dateRange() {
    const today = new Date();
    const iso = CM.isoDate;
    const daysAgo = (n) => { const d = new Date(today); d.setDate(d.getDate() - n); return iso(d); };
    switch (state.range) {
      case 'today': return { dateFrom: iso(today), dateTo: iso(today) };
      case '7': return { dateFrom: daysAgo(6), dateTo: iso(today) };
      case '90': return { dateFrom: daysAgo(89), dateTo: iso(today) };
      case 'month': return { dateFrom: iso(new Date(today.getFullYear(), today.getMonth(), 1)), dateTo: iso(today) };
      case 'custom': return { dateFrom: state.dateFrom, dateTo: state.dateTo };
      default: return { dateFrom: daysAgo(29), dateTo: iso(today) };
    }
  }

  function syncCustom() {
    const custom = state.range === 'custom';
    document.getElementById('custom-range').hidden = !custom;
    if (custom) {
      if (!state.dateFrom || !state.dateTo) {
        const r = { dateFrom: CM.isoDate(new Date(Date.now() - 29 * 86400000)), dateTo: CM.isoDate(new Date()) };
        state.dateFrom ||= r.dateFrom;
        state.dateTo ||= r.dateTo;
      }
      fromInput.value = state.dateFrom;
      toInput.value = state.dateTo;
      fromInput.max = toInput.max = CM.isoDate(new Date());
    }
  }

  rangeSelect.addEventListener('change', () => { state.range = rangeSelect.value; state.page = 1; syncCustom(); load(); });
  [fromInput, toInput].forEach((el) => el.addEventListener('change', () => {
    state.dateFrom = fromInput.value;
    state.dateTo = toInput.value;
    state.page = 1;
    load();
  }));
  reasonSelect.addEventListener('change', () => { state.reason = reasonSelect.value; state.page = 1; load(); });
  categorySelect.addEventListener('change', () => { state.categoryId = categorySelect.value; state.page = 1; load(); });
  document.getElementById('search-form').addEventListener('submit', (e) => { e.preventDefault(); applySearch(); });
  searchInput.addEventListener('input', CM.debounce(applySearch, 350));
  function applySearch() {
    if (state.search === searchInput.value.trim()) return;
    state.search = searchInput.value.trim();
    state.page = 1;
    load();
  }
  document.getElementById('clear-item-filter').addEventListener('click', () => { state.itemId = ''; state.page = 1; showItemFilter(); load(); });

  async function showItemFilter() {
    const bar = document.getElementById('item-filter-bar');
    bar.hidden = !state.itemId;
    if (!state.itemId) return;
    const label = document.getElementById('item-filter-label');
    label.textContent = `Item #${state.itemId}`;
    try {
      const detail = await api.get('items.php', { action: 'get', id: state.itemId });
      label.textContent = `Item: ${detail.item.Name}`;
    } catch (e) { /* keep the fallback label */ }
  }

  function query() {
    const { dateFrom, dateTo } = dateRange();
    return {
      dateFrom, dateTo, type: state.type, reason: state.reason, categoryId: state.categoryId,
      itemId: state.itemId, search: state.search,
    };
  }

  function updateExportLink(q) {
    const params = new URLSearchParams({ type: 'movements' });
    Object.entries({ ...q, movementType: q.type, type: undefined }).forEach(([k, v]) => { if (v) params.set(k, v); });
    params.set('type', 'movements');
    document.getElementById('btn-export').href = `/api/export.php?${params}`;
  }

  function renderKpis(t, q) {
    const period = q.dateFrom === q.dateTo ? fmt.date(q.dateFrom) : `${fmt.shortDate(q.dateFrom)} – ${fmt.date(q.dateTo)}`;
    const cards = [
      { label: 'Movements', iconName: 'arrow-left-right', value: fmt.number(t.TotalRows), foot: esc(period) },
      { label: 'Stock in', iconName: 'package-plus', value: fmt.money(t.InValue), foot: `${fmt.number(t.InQty)} units received` },
      { label: 'Stock out', iconName: 'package-minus', value: fmt.money(t.OutValue), foot: `${fmt.number(t.OutQty)} units removed` },
      { label: 'Waste', iconName: 'trash-2', value: fmt.money(t.WasteValue), foot: Number(t.OutValue) > 0 ? `${((Number(t.WasteValue) / Number(t.OutValue)) * 100).toFixed(1)}% of stock out` : 'Spoiled, expired or damaged' },
    ];
    document.getElementById('mv-kpis').innerHTML = cards.map((k) => `
      <div class="kpi"><div class="kpi-label">${icon(k.iconName, 'icon-sm')} ${esc(k.label)}</div>
      <div class="kpi-value">${k.value}</div><div class="kpi-foot">${k.foot}</div></div>`).join('');
  }

  function row(m) {
    const isIn = m.MovementType === 'IN';
    const waste = CM.WASTE.includes(m.Reason);
    const pill = isIn ? '<span class="pill pill-green">Stock in</span>' : `<span class="pill ${waste ? 'pill-red' : ''}">Stock out</span>`;
    const notes = [m.ReferenceNo ? `<span class="tag">${esc(m.ReferenceNo)}</span>` : '', m.Notes ? `<span class="muted">${esc(m.Notes)}</span>` : ''].filter(Boolean).join(' ');
    return `<tr>
      <td class="nowrap"><div class="cell-title">${esc(fmt.date(m.MovementDate))}</div><div class="cell-sub">${esc(fmt.time(m.MovementDate))}</div></td>
      <td class="cell-primary"><div class="cell-item" style="min-width:180px">${CM.swatch(m.CategoryColor, CM.initials(m.ItemName))}
        <div><a class="cell-title" href="/item.php?id=${m.ItemId}">${esc(m.ItemName)}</a><div class="cell-sub">${esc(m.Sku)} · ${esc(m.CategoryName)}</div></div></div></td>
      <td>${pill}<div class="cell-sub" style="margin-top:4px">${esc(CM.REASONS[m.Reason] || m.Reason)}</div></td>
      <td class="num tabular" data-label="Quantity"><strong class="${isIn ? 'text-green' : ''}">${isIn ? '+' : '−'}${fmt.number(m.Quantity)}</strong> <span class="muted">${esc(m.Unit)}</span></td>
      <td class="num hide-md tabular" data-label="Stock"><span class="muted">${fmt.number(m.QuantityBefore)}</span>${icon('arrow-right', 'arrow-inline')}${fmt.number(m.QuantityAfter)}</td>
      <td class="num hide-sm tabular" data-label="Value">${fmt.money(m.TotalCost)}</td>
      <td class="hide-lg" style="max-width:260px">${notes || '<span class="muted">—</span>'}${m.ExpirationDate ? `<div class="cell-sub">Expires ${esc(fmt.date(m.ExpirationDate))}</div>` : ''}</td>
      <td class="hide-sm nowrap" data-label="Recorded by">${esc(m.UserName)}</td>
    </tr>`;
  }

  async function load() {
    CM.urlState.write(state, DEFAULTS);
    const q = query();
    updateExportLink(q);
    const ticket = ++requestNo;
    tbody.style.opacity = '0.55';
    try {
      const data = await api.get('movements.php', { action: 'list', ...q, page: state.page, pageSize: state.pageSize });
      if (ticket !== requestNo) return;
      renderKpis(data.totals, q);
      tbody.innerHTML = data.rows.length
        ? data.rows.map(row).join('')
        : CM.emptyRow(8, { iconName: 'history', title: 'No movements found', text: 'Try a longer date range or clear the filters.' });
      CM.pagination(foot, { page: data.page, pageSize: data.pageSize, total: data.total }, (p) => {
        state.page = p.page;
        state.pageSize = p.pageSize;
        load();
      }, { sizes: [20, 50, 100], noun: 'movements' });
    } catch (e) {
      if (ticket === requestNo) {
        tbody.innerHTML = CM.emptyRow(8, { iconName: 'circle-alert', title: 'Could not load movements', text: e.message });
        if (e.fields && Object.keys(e.fields).length) toast(Object.values(e.fields)[0], 'error');
      }
    } finally {
      if (ticket === requestNo) tbody.style.opacity = '';
    }
  }

  CM.lookups().then(({ categories }) => {
    categorySelect.insertAdjacentHTML('beforeend', categories.map((c) => `<option value="${c.CategoryId}">${esc(c.Name)}</option>`).join(''));
    categorySelect.value = state.categoryId;
  }).catch(() => {});

  document.addEventListener('stock:changed', load);
  syncCustom();
  showItemFilter();
  load();
})();
