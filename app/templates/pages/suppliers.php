<?php
/** @var array $user */
use App\Auth;

$canManage = Auth::can('catalog.manage', $user);
?>
<header class="page-head">
    <div>
        <h1>Suppliers</h1>
        <p class="page-sub">Who you buy from, how to reach them and what was delivered recently.</p>
    </div>
    <div class="page-actions">
        <?php if ($canManage): ?>
            <button type="button" class="btn btn-primary" id="btn-add-supplier"><?= icon('plus') ?> Add supplier</button>
        <?php endif; ?>
    </div>
</header>

<section class="card">
    <div class="toolbar">
        <div class="segmented" id="supplier-tabs" aria-label="Status">
            <button type="button" data-value="all" class="is-active">All</button>
            <button type="button" data-value="active">Active</button>
            <button type="button" data-value="inactive">Inactive</button>
        </div>
        <div class="spacer"></div>
        <form class="search" id="search-form" role="search">
            <div class="search-wrap">
                <span class="search-icon"><?= icon('search', 'icon-sm') ?></span>
                <input type="search" class="input" id="search-input" placeholder="Name, contact, email or phone" aria-label="Search suppliers">
            </div>
            <button type="submit" class="btn btn-primary" aria-label="Search"><?= icon('search', 'icon-sm') ?></button>
        </form>
    </div>
    <div class="table-wrap">
        <table class="table table-flush stack-sm">
            <thead>
            <tr>
                <th>Supplier</th>
                <th class="hide-sm">Contact</th>
                <th class="num">Items</th>
                <th class="hide-md">Last delivery</th>
                <th class="num hide-md">Purchases (30 days)</th>
                <th>Status</th>
                <th class="actions"><span class="sr-only">Actions</span></th>
            </tr>
            </thead>
            <tbody id="supplier-body"><tr><td colspan="7"><div class="loading"><div class="spinner"></div></div></td></tr></tbody>
        </table>
    </div>
    <div class="table-foot" id="supplier-foot"></div>
</section>

<?php if ($canManage): ?>
<dialog class="modal" id="dlg-supplier" aria-labelledby="dlg-supplier-title">
    <form class="modal-form" method="dialog" novalidate>
        <div class="modal-head">
            <div><h3 id="dlg-supplier-title">Add supplier</h3><p>Contact details appear on the item and stock-in screens.</p></div>
            <button type="button" class="modal-close" data-close aria-label="Close"><?= icon('x') ?></button>
        </div>
        <div class="modal-body">
            <div class="form-alert" data-slot="alert"></div>
            <div class="field" data-field="name">
                <label for="sp-name">Supplier name <span class="req">*</span></label>
                <input type="text" id="sp-name" name="name" class="input" maxlength="100" required>
                <div class="field-error"></div>
            </div>
            <div class="form-row">
                <div class="field" data-field="contactPerson">
                    <label for="sp-contact">Contact person</label>
                    <input type="text" id="sp-contact" name="contactPerson" class="input" maxlength="100">
                    <div class="field-error"></div>
                </div>
                <div class="field" data-field="phone">
                    <label for="sp-phone">Phone</label>
                    <input type="tel" id="sp-phone" name="phone" class="input" maxlength="30" placeholder="0917 000 0000">
                    <div class="field-error"></div>
                </div>
            </div>
            <div class="field" data-field="email">
                <label for="sp-email">Email</label>
                <input type="email" id="sp-email" name="email" class="input" maxlength="100">
                <div class="field-error"></div>
            </div>
            <div class="field" data-field="address">
                <label for="sp-address">Address</label>
                <textarea id="sp-address" name="address" class="textarea" rows="2" maxlength="255"></textarea>
                <div class="field-error"></div>
            </div>
            <div class="field" data-field="isActive">
                <span class="field-label">Status</span>
                <div class="segmented" data-slot="active">
                    <button type="button" data-value="1" class="is-active">Active</button>
                    <button type="button" data-value="0">Inactive</button>
                </div>
                <div class="field-hint">Inactive suppliers are hidden from stock-in and item forms.</div>
            </div>
        </div>
        <div class="modal-foot">
            <button type="button" class="btn btn-secondary" data-close>Cancel</button>
            <button type="submit" class="btn btn-primary">Save supplier</button>
        </div>
    </form>
</dialog>
<?php endif; ?>
