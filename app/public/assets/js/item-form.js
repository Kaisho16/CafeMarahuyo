/* Add / edit item dialog (inventory list and item page). */
window.ItemForm = (function () {
  'use strict';
  const { api, esc, forms, toast } = window.CM;
  const dlg = document.getElementById('dlg-item');
  if (!dlg) return { open() {} };

  const form = dlg.querySelector('form');
  let editing = null;
  let onSaved = null;

  async function fillOptions() {
    const { categories, suppliers } = await CM.lookups();
    form.elements.categoryId.innerHTML = '<option value="">Choose a category…</option>' +
      categories.map((c) => `<option value="${c.CategoryId}">${esc(c.Name)}</option>`).join('');
    form.elements.supplierId.innerHTML = '<option value="">No main supplier</option>' +
      suppliers.map((s) => `<option value="${s.SupplierId}">${esc(s.Name)}</option>`).join('');
  }

  async function open({ item = null, saved = null } = {}) {
    editing = item;
    onSaved = saved;
    form.reset();
    forms.clearErrors(form);
    dlg.querySelector('#dlg-item-title').textContent = item ? 'Edit item' : 'Add item';
    dlg.querySelector('[data-slot="subtitle"]').textContent = item
      ? `${item.Sku} · To change the quantity, use stock in or stock out.`
      : 'Items are what you keep in stock. Quantities change only through stock in and stock out.';
    dlg.querySelector('[data-slot="opening"]').hidden = !!item;
    form.elements.sku.required = !!item;
    form.elements.sku.placeholder = item ? '' : 'Auto-generated if blank';
    dlg.querySelector('[data-slot="submit"]').textContent = item ? 'Save changes' : 'Add item';
    dlg.showModal();
    try {
      await fillOptions();
    } catch (e) {
      forms.showError(form, e);
      return;
    }
    if (item) {
      forms.fill(form, {
        name: item.Name, sku: item.Sku, categoryId: item.CategoryId, supplierId: item.SupplierId ?? '',
        unit: item.Unit, unitCost: Number(item.UnitCost).toFixed(2), reorderLevel: item.ReorderLevel,
        description: item.Description ?? '',
      });
      // A supplier that was deactivated is still shown so the value is not lost silently.
      if (item.SupplierId && form.elements.supplierId.value !== String(item.SupplierId)) {
        form.elements.supplierId.insertAdjacentHTML('beforeend', `<option value="${item.SupplierId}">${esc(item.SupplierName)} (inactive)</option>`);
        form.elements.supplierId.value = String(item.SupplierId);
      }
    } else {
      form.elements.unit.value = 'pcs';
      form.elements.reorderLevel.value = '5';
      const today = CM.isoDate(new Date());
      form.elements.expirationDate.min = today;
    }
    form.elements.name.focus();
  }

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    const values = forms.values(form);
    const action = editing ? 'update' : 'create';
    if (editing) values.itemId = editing.ItemId;
    try {
      const result = await forms.submit(form.querySelector('[data-slot="submit"]'), () => api.post(`items.php?action=${action}`, values));
      dlg.close();
      toast(editing ? `Saved changes to ${values.name}.` : `Added ${values.name} (${result.Sku}).`);
      CM.stock.refresh();
      onSaved?.(result);
    } catch (err) {
      forms.showError(form, err);
    }
  });

  return { open };
})();
