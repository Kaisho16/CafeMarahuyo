<?php /** @var array $user */ ?>
<header class="page-head">
    <div>
        <h1>User accounts</h1>
        <p class="page-sub">Who can sign in and what each role is allowed to do.</p>
    </div>
    <div class="page-actions">
        <button type="button" class="btn btn-primary" id="btn-add-user"><?= icon('user-plus') ?> Add user</button>
    </div>
</header>

<section class="grid grid-3" aria-label="Roles">
    <div class="card"><div class="card-body">
        <span class="tag">Administrator</span>
        <p class="text-2" style="margin-top:10px;font-size:13px">Everything, including user accounts.</p>
    </div></div>
    <div class="card"><div class="card-body">
        <span class="tag">Inventory manager</span>
        <p class="text-2" style="margin-top:10px;font-size:13px">Items, categories, suppliers, stock in/out and exports.</p>
    </div></div>
    <div class="card"><div class="card-body">
        <span class="tag">Staff</span>
        <p class="text-2" style="margin-top:10px;font-size:13px">View inventory and record stock in / stock out.</p>
    </div></div>
</section>

<section class="card">
    <div class="table-wrap">
        <table class="table table-flush stack-sm">
            <thead>
            <tr>
                <th>Name</th>
                <th>Role</th>
                <th>Status</th>
                <th class="hide-sm">Last sign-in</th>
                <th class="num hide-sm">Movements recorded</th>
                <th class="actions"><span class="sr-only">Actions</span></th>
            </tr>
            </thead>
            <tbody id="user-body"><tr><td colspan="6"><div class="loading"><div class="spinner"></div></div></td></tr></tbody>
        </table>
    </div>
</section>

<dialog class="modal" id="dlg-user" aria-labelledby="dlg-user-title">
    <form class="modal-form" method="dialog" novalidate>
        <div class="modal-head">
            <div><h3 id="dlg-user-title">Add user</h3><p data-slot="subtitle">The user signs in with this username and password.</p></div>
            <button type="button" class="modal-close" data-close aria-label="Close"><?= icon('x') ?></button>
        </div>
        <div class="modal-body">
            <div class="form-alert" data-slot="alert"></div>
            <div class="form-row">
                <div class="field" data-field="fullName">
                    <label for="us-name">Full name <span class="req">*</span></label>
                    <input type="text" id="us-name" name="fullName" class="input" maxlength="100" required>
                    <div class="field-error"></div>
                </div>
                <div class="field" data-field="username">
                    <label for="us-username">Username <span class="req">*</span></label>
                    <input type="text" id="us-username" name="username" class="input" maxlength="50" autocomplete="off" required>
                    <div class="field-hint">Letters, numbers, dots and underscores.</div>
                    <div class="field-error"></div>
                </div>
            </div>
            <div class="field" data-field="role">
                <label for="us-role">Role <span class="req">*</span></label>
                <select id="us-role" name="role" class="select">
                    <option value="staff">Staff</option>
                    <option value="manager">Inventory manager</option>
                    <option value="admin">Administrator</option>
                </select>
                <div class="field-error"></div>
            </div>
            <div class="form-row" data-slot="password-fields">
                <div class="field" data-field="password">
                    <label for="us-password">Password <span class="req">*</span></label>
                    <input type="password" id="us-password" name="password" class="input" autocomplete="new-password" minlength="8">
                    <div class="field-error"></div>
                </div>
                <div class="field" data-field="confirmPassword">
                    <label for="us-confirm">Confirm password <span class="req">*</span></label>
                    <input type="password" id="us-confirm" name="confirmPassword" class="input" autocomplete="new-password">
                    <div class="field-error"></div>
                </div>
            </div>
            <div class="field" data-field="isActive" data-slot="active-field" hidden>
                <span class="field-label">Account status</span>
                <div class="segmented" data-slot="active">
                    <button type="button" data-value="1" class="is-active">Enabled</button>
                    <button type="button" data-value="0">Disabled</button>
                </div>
            </div>
        </div>
        <div class="modal-foot">
            <button type="button" class="btn btn-secondary" data-close>Cancel</button>
            <button type="submit" class="btn btn-primary">Save user</button>
        </div>
    </form>
</dialog>

<dialog class="modal modal-sm" id="dlg-reset" aria-labelledby="dlg-reset-title">
    <form class="modal-form" method="dialog" novalidate>
        <div class="modal-head">
            <div><h3 id="dlg-reset-title">Reset password</h3><p data-slot="subtitle"></p></div>
            <button type="button" class="modal-close" data-close aria-label="Close"><?= icon('x') ?></button>
        </div>
        <div class="modal-body">
            <div class="form-alert" data-slot="alert"></div>
            <div class="field" data-field="password">
                <label for="rs-password">New password</label>
                <input type="password" id="rs-password" name="password" class="input" autocomplete="new-password" minlength="8" required>
                <div class="field-error"></div>
            </div>
            <div class="field" data-field="confirmPassword">
                <label for="rs-confirm">Confirm new password</label>
                <input type="password" id="rs-confirm" name="confirmPassword" class="input" autocomplete="new-password" required>
                <div class="field-error"></div>
            </div>
            <p class="field-hint">This also unlocks the account if it was locked after failed sign-ins.</p>
        </div>
        <div class="modal-foot">
            <button type="button" class="btn btn-secondary" data-close>Cancel</button>
            <button type="submit" class="btn btn-primary">Set password</button>
        </div>
    </form>
</dialog>
