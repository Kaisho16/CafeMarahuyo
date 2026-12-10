/* Categories: list with value share, add / edit, delete. */
(function () {
  'use strict';
  const { api, fmt, esc, icon, toast, forms } = window.CM;
  const tbody = document.getElementById('category-body');
  const dlg = document.getElementById('dlg-category');
  let rows = [];
  let editing = null;

  function render() {
    if (!rows.length) {
      tbody.innerHTML = CM.emptyRow(6, { iconName: 'tags', title: 'No categories yet', text: 'Create categories such as Coffee Beans or Packaging to group items.' });
      return;
    }
    const total = rows.reduce((s, r) => s + Number(r.StockValue), 0);
    tbody.innerHTML = rows.map((r) => {
      const share = total ? (Number(r.StockValue) / total) * 100 : 0;
      const actions = CM.can.manageCatalog
        ? `<button type="button" class="btn btn-ghost btn-icon btn-sm" data-row-menu="${r.CategoryId}" aria-label="Actions for ${esc(r.Name)}">${icon('ellipsis')}</button>`
        : '';
      return `<tr>
        <td class="cell-primary"><div class="cell-item">${CM.swatch(r.Color, CM.initials(r.Name))}
          <div><a class="cell-title" href="/items.php?categoryId=${r.CategoryId}">${esc(r.Name)}</a><div class="cell-sub">${esc(r.Description || '')}</div></div></div></td>
        <td class="num tabular" data-label="Items">${fmt.number(r.ItemCount)}</td>
        <td class="num tabular" data-label="Stock value">${fmt.money(r.StockValue)}</td>
        <td class="hide-sm" style="min-width:180px"><div class="bar-track"><div class="bar-fill" style="width:${share}%;background:${esc(r.Color)}"></div></div><div class="cell-sub" style="margin-top:4px">${share.toFixed(1)}%</div></td>
        <td class="num hide-sm" data-label="Needs reorder">${Number(r.AttentionCount) ? `<a class="pill pill-amber" href="/items.php?categoryId=${r.CategoryId}&status=low">${fmt.number(r.AttentionCount)}</a>` : '<span class="muted">0</span>'}</td>
        <td class="actions">${actions}</td>
      </tr>`;
    }).join('');
  }

  async function load() {
    try {
      rows = await api.get('categories.php', { action: 'list' });
      render();
    } catch (e) {
      tbody.innerHTML = CM.emptyRow(6, { iconName: 'circle-alert', title: 'Could not load categories', text: e.message });
    }
  }

  function setColor(form, color) {
    form.elements.color.value = color;
    form.querySelectorAll('.swatch-btn').forEach((b) => b.classList.toggle('is-active', b.dataset.color.toLowerCase() === color.toLowerCase()));
  }

  function open(category = null) {
    if (!dlg) return;
    editing = category;
    const form = dlg.querySelector('form');
    form.reset();
    forms.clearErrors(form);
    dlg.querySelector('#dlg-category-title').textContent = category ? 'Edit category' : 'Add category';
    forms.fill(form, { name: category?.Name ?? '', description: category?.Description ?? '' });
    setColor(form, category?.Color ?? '#7C4A2D');
    dlg.showModal();
    form.elements.name.focus();
  }

  if (dlg) {
    const form = dlg.querySelector('form');
    form.querySelector('[data-slot="swatches"]').addEventListener('click', (e) => {
      const b = e.target.closest('.swatch-btn');
      if (b) setColor(form, b.dataset.color);
    });
    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      const values = forms.values(form);
      if (editing) values.categoryId = editing.CategoryId;
      try {
        await forms.submit(form.querySelector('button[type="submit"]'), () => api.post('categories.php?action=save', values));
        dlg.close();
        toast(editing ? `Saved ${values.name}.` : `Added ${values.name}.`);
        CM.lookups(true);
        load();
      } catch (err) {
        forms.showError(form, err);
      }
    });
  }

  tbody.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-row-menu]');
    if (!btn) return;
    const c = rows.find((r) => String(r.CategoryId) === btn.dataset.rowMenu);
    CM.rowMenu(btn, [
      { label: 'Edit category', icon: 'pencil', onClick: () => open(c) },
      { label: 'View items', icon: 'package', onClick: () => { location.href = `/items.php?categoryId=${c.CategoryId}`; } },
      { divider: true },
      {
        label: 'Delete category', icon: 'trash-2', danger: true, onClick: async () => {
          const ok = await CM.confirm({ title: `Delete ${c.Name}?`, message: 'Only empty categories can be deleted. Move its items to another category first.', confirmLabel: 'Delete category' });
          if (!ok) return;
          try {
            await api.post('categories.php?action=delete', { categoryId: c.CategoryId });
            toast(`${c.Name} was deleted.`);
            CM.lookups(true);
            load();
          } catch (err) {
            toast(err.message, 'error');
          }
        },
      },
    ]);
  });

  document.getElementById('btn-add-category')?.addEventListener('click', () => open());
  load();
})();
