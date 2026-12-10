/* User accounts (administrators only). */
(function () {
  'use strict';
  const { api, fmt, esc, icon, toast, forms } = window.CM;
  const tbody = document.getElementById('user-body');
  const dlg = document.getElementById('dlg-user');
  const resetDlg = document.getElementById('dlg-reset');
  const ROLE_LABELS = { admin: 'Administrator', manager: 'Inventory manager', staff: 'Staff' };
  let rows = [];
  let editing = null;
  let resetting = null;
  const activeSeg = CM.segmented(dlg.querySelector('[data-slot="active"]'));

  function statusPill(u) {
    if (Number(u.IsActive) !== 1) return '<span class="pill">Disabled</span>';
    if (Number(u.IsLocked) === 1) return '<span class="pill pill-red" title="Locked for 15 minutes after 5 failed sign-ins">Locked</span>';
    return '<span class="pill pill-green">Active</span>';
  }

  function render() {
    tbody.innerHTML = rows.map((u) => `
      <tr>
        <td class="cell-primary"><div class="cell-item"><span class="avatar avatar-sm">${esc(CM.initials(u.FullName))}</span>
          <div><div class="cell-title">${esc(u.FullName)}</div><div class="cell-sub">@${esc(u.Username)}</div></div></div></td>
        <td><span class="tag">${esc(ROLE_LABELS[u.Role] || u.Role)}</span></td>
        <td>${statusPill(u)}</td>
        <td class="hide-sm" data-label="Last sign-in">${u.LastLoginAt ? esc(fmt.relative(u.LastLoginAt)) : '<span class="muted">Never</span>'}</td>
        <td class="num hide-sm tabular" data-label="Movements recorded">${fmt.number(u.MovementCount)}</td>
        <td class="actions"><button type="button" class="btn btn-ghost btn-icon btn-sm" data-row-menu="${u.UserId}" aria-label="Actions for ${esc(u.FullName)}">${icon('ellipsis')}</button></td>
      </tr>`).join('');
  }

  async function load() {
    try {
      rows = await api.get('users.php', { action: 'list' });
      render();
    } catch (e) {
      tbody.innerHTML = CM.emptyRow(6, { iconName: 'circle-alert', title: 'Could not load users', text: e.message });
    }
  }

  function open(user = null) {
    editing = user;
    const form = dlg.querySelector('form');
    form.reset();
    forms.clearErrors(form);
    dlg.querySelector('#dlg-user-title').textContent = user ? 'Edit user' : 'Add user';
    dlg.querySelector('[data-slot="subtitle"]').textContent = user ? `@${user.Username}` : 'The user signs in with this username and password.';
    dlg.querySelector('[data-slot="password-fields"]').hidden = !!user;
    dlg.querySelector('[data-slot="active-field"]').hidden = !user;
    form.elements.username.disabled = !!user;
    if (user) {
      forms.fill(form, { fullName: user.FullName, username: user.Username, role: user.Role });
      activeSeg.set(String(Number(user.IsActive)));
    } else {
      form.elements.role.value = 'staff';
      activeSeg.set('1');
    }
    dlg.showModal();
    form.elements.fullName.focus();
  }

  dlg.querySelector('form').addEventListener('submit', async (e) => {
    e.preventDefault();
    const form = e.currentTarget;
    const values = forms.values(form);
    let action = 'create';
    if (editing) {
      action = 'update';
      Object.assign(values, { userId: editing.UserId, isActive: activeSeg.value === '1' });
    }
    try {
      await forms.submit(form.querySelector('button[type="submit"]'), () => api.post(`users.php?action=${action}`, values));
      dlg.close();
      toast(editing ? `Saved ${values.fullName}.` : `Added ${values.fullName}. They can sign in now.`);
      load();
    } catch (err) {
      forms.showError(form, err);
    }
  });

  resetDlg.querySelector('form').addEventListener('submit', async (e) => {
    e.preventDefault();
    const form = e.currentTarget;
    try {
      await forms.submit(form.querySelector('button[type="submit"]'), () => api.post('users.php?action=password', { ...forms.values(form), userId: resetting.UserId }));
      resetDlg.close();
      toast(`Password updated for ${resetting.FullName}.`);
      load();
    } catch (err) {
      forms.showError(form, err);
    }
  });

  tbody.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-row-menu]');
    if (!btn) return;
    const u = rows.find((r) => String(r.UserId) === btn.dataset.rowMenu);
    CM.rowMenu(btn, [
      { label: 'Edit user', icon: 'pencil', onClick: () => open(u) },
      {
        label: 'Reset password', icon: 'key-round', onClick: () => {
          resetting = u;
          const form = resetDlg.querySelector('form');
          form.reset();
          forms.clearErrors(form);
          resetDlg.querySelector('[data-slot="subtitle"]').textContent = `${u.FullName} (@${u.Username})`;
          resetDlg.showModal();
          form.elements.password.focus();
        },
      },
    ]);
  });

  document.getElementById('btn-add-user').addEventListener('click', () => open());
  load();
})();
