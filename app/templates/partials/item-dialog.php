<?php /* Add / edit item dialog, used by the inventory list and the item page. */ ?>
<dialog class="modal modal-lg" id="dlg-item" aria-labelledby="dlg-item-title">
    <form class="modal-form" method="dialog" novalidate>
        <div class="modal-head">
            <div>
                <h3 id="dlg-item-title">Add item</h3>
                <p data-slot="subtitle">Items are what you keep in stock. Quantities change only through stock in and stock out.</p>
            </div>
            <button type="button" class="modal-close" data-close aria-label="Close"><?= icon('x') ?></button>
        </div>
        <div class="modal-body">
            <div class="form-alert" data-slot="alert"></div>
            <div class="form-row">
                <div class="field" data-field="name">
                    <label for="it-name">Item name <span class="req">*</span></label>
                    <input type="text" id="it-name" name="name" class="input" maxlength="120" required placeholder="e.g. Arabica Beans (House Blend)">
                    <div class="field-error"></div>
                </div>
                <div class="field" data-field="sku">
                    <label for="it-sku">SKU</label>
                    <input type="text" id="it-sku" name="sku" class="input" maxlength="40" placeholder="Auto-generated if blank">
                    <div class="field-error"></div>
                </div>
            </div>
            <div class="form-row">
                <div class="field" data-field="categoryId">
                    <label for="it-category">Category <span class="req">*</span></label>
                    <select id="it-category" name="categoryId" class="select" required></select>
                    <div class="field-error"></div>
                </div>
                <div class="field" data-field="supplierId">
                    <label for="it-supplier">Main supplier</label>
                    <select id="it-supplier" name="supplierId" class="select"></select>
                    <div class="field-error"></div>
                </div>
            </div>
            <div class="form-row form-row-3">
                <div class="field" data-field="unit">
                    <label for="it-unit">Unit <span class="req">*</span></label>
                    <input type="text" id="it-unit" name="unit" class="input" maxlength="20" list="unit-options" required placeholder="kg, liters, pcs…">
                    <datalist id="unit-options">
                        <option value="kg"></option><option value="g"></option><option value="liters"></option><option value="ml"></option>
                        <option value="pcs"></option><option value="packs"></option><option value="bottles"></option><option value="boxes"></option>
                    </datalist>
                    <div class="field-error"></div>
                </div>
                <div class="field" data-field="unitCost">
                    <label for="it-cost">Unit cost <span class="req">*</span></label>
                    <div class="input-prefix"><span class="prefix">₱</span><input type="text" id="it-cost" name="unitCost" class="input" inputmode="decimal" required placeholder="0.00"></div>
                    <div class="field-error"></div>
                </div>
                <div class="field" data-field="reorderLevel">
                    <label for="it-reorder">Reorder level <span class="req">*</span></label>
                    <input type="number" id="it-reorder" name="reorderLevel" class="input" inputmode="numeric" min="0" step="1" required>
                    <div class="field-hint">Alert when stock is at or below this.</div>
                    <div class="field-error"></div>
                </div>
            </div>
            <div class="form-row" data-slot="opening">
                <div class="field" data-field="initialQuantity">
                    <label for="it-qty">Opening quantity</label>
                    <input type="number" id="it-qty" name="initialQuantity" class="input" inputmode="numeric" min="0" step="1" placeholder="0">
                    <div class="field-hint">Recorded as an "opening stock" movement.</div>
                    <div class="field-error"></div>
                </div>
                <div class="field" data-field="expirationDate">
                    <label for="it-exp">Expiration of opening stock</label>
                    <input type="date" id="it-exp" name="expirationDate" class="input">
                    <div class="field-error"></div>
                </div>
            </div>
            <div class="field" data-field="description">
                <label for="it-desc">Description</label>
                <textarea id="it-desc" name="description" class="textarea" rows="2" maxlength="500" placeholder="Optional details such as brand or pack size"></textarea>
                <div class="field-error"></div>
            </div>
        </div>
        <div class="modal-foot">
            <button type="button" class="btn btn-secondary" data-close>Cancel</button>
            <button type="submit" class="btn btn-primary" data-slot="submit">Save item</button>
        </div>
    </form>
</dialog>
