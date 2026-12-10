<?php /* Stock in / stock out dialogs, driven by CM.stock in app.js. */ ?>
<dialog class="modal" id="dlg-stock-in" aria-labelledby="dlg-stock-in-title">
    <form class="modal-form" method="dialog" novalidate>
        <div class="modal-head">
            <div>
                <h3 id="dlg-stock-in-title">Stock in</h3>
                <p data-slot="subtitle">Record a delivery. It is saved as a new batch with its own expiry date.</p>
            </div>
            <button type="button" class="modal-close" data-close aria-label="Close"><?= icon('x') ?></button>
        </div>
        <div class="modal-body">
            <div class="form-alert" data-slot="alert"></div>
            <div class="field" data-field="itemId" data-slot="picker">
                <label for="si-item">Item <span class="req">*</span></label>
                <select id="si-item" name="itemId" class="select" required></select>
                <div class="field-error"></div>
            </div>
            <div class="stock-preview" aria-live="polite">
                <div><div class="label">Current stock</div><div class="value" data-slot="current">—</div></div>
                <div class="arrow"><?= icon('arrow-right') ?></div>
                <div class="to up" data-slot="after-box"><div class="label">After saving</div><div class="value" data-slot="after">—</div></div>
            </div>
            <div class="form-row">
                <div class="field" data-field="quantity">
                    <label for="si-qty">Quantity received <span class="req">*</span></label>
                    <div class="input-group">
                        <input type="number" id="si-qty" name="quantity" class="input" inputmode="numeric" min="1" step="1" required>
                        <span class="addon" data-slot="unit"></span>
                    </div>
                    <div class="quick-qty" data-slot="quick"></div>
                    <div class="field-error"></div>
                </div>
                <div class="field" data-field="unitCost">
                    <label for="si-cost">Unit cost</label>
                    <div class="input-prefix">
                        <span class="prefix">₱</span>
                        <input type="text" id="si-cost" name="unitCost" class="input" inputmode="decimal" placeholder="0.00">
                    </div>
                    <div class="field-hint">Pre-filled with the last cost paid.</div>
                    <div class="field-error"></div>
                </div>
            </div>
            <div class="form-row">
                <div class="field" data-field="receivedDate">
                    <label for="si-date">Date received</label>
                    <input type="date" id="si-date" name="receivedDate" class="input">
                    <div class="field-error"></div>
                </div>
                <div class="field" data-field="expirationDate">
                    <label for="si-exp">Expiration date</label>
                    <input type="date" id="si-exp" name="expirationDate" class="input">
                    <div class="field-hint">Leave blank if it does not expire.</div>
                    <div class="field-error"></div>
                </div>
            </div>
            <div class="form-row">
                <div class="field" data-field="supplierId">
                    <label for="si-supplier">Supplier</label>
                    <select id="si-supplier" name="supplierId" class="select"></select>
                    <div class="field-error"></div>
                </div>
                <div class="field" data-field="referenceNo">
                    <label for="si-ref">Reference no.</label>
                    <input type="text" id="si-ref" name="referenceNo" class="input" maxlength="50" placeholder="Delivery receipt / invoice">
                    <div class="field-error"></div>
                </div>
            </div>
            <div class="field" data-field="reason">
                <span class="field-label">Type</span>
                <div class="segmented" data-slot="reason">
                    <button type="button" data-value="purchase" class="is-active">Delivery</button>
                    <button type="button" data-value="return">Returned to stock</button>
                    <button type="button" data-value="adjustment">Count correction</button>
                </div>
            </div>
            <div class="field" data-field="notes">
                <label for="si-notes">Notes</label>
                <textarea id="si-notes" name="notes" class="textarea" rows="2" maxlength="255" placeholder="Optional"></textarea>
                <div class="field-error"></div>
            </div>
        </div>
        <div class="modal-foot">
            <button type="button" class="btn btn-secondary" data-close>Cancel</button>
            <button type="submit" class="btn btn-primary"><?= icon('package-plus') ?> Save stock in</button>
        </div>
    </form>
</dialog>

<dialog class="modal" id="dlg-stock-out" aria-labelledby="dlg-stock-out-title">
    <form class="modal-form" method="dialog" novalidate>
        <div class="modal-head">
            <div>
                <h3 id="dlg-stock-out-title">Stock out</h3>
                <p data-slot="subtitle">Stock is taken from the batch that expires first.</p>
            </div>
            <button type="button" class="modal-close" data-close aria-label="Close"><?= icon('x') ?></button>
        </div>
        <div class="modal-body">
            <div class="form-alert" data-slot="alert"></div>
            <div class="field" data-field="itemId" data-slot="picker">
                <label for="so-item">Item <span class="req">*</span></label>
                <select id="so-item" name="itemId" class="select" required></select>
                <div class="field-error"></div>
            </div>
            <div class="stock-preview" aria-live="polite">
                <div><div class="label">Current stock</div><div class="value" data-slot="current">—</div></div>
                <div class="arrow"><?= icon('arrow-right') ?></div>
                <div class="to down" data-slot="after-box"><div class="label">After saving</div><div class="value" data-slot="after">—</div></div>
            </div>
            <div class="field" data-field="quantity">
                <label for="so-qty">Quantity <span class="req">*</span></label>
                <div class="input-group">
                    <input type="number" id="so-qty" name="quantity" class="input" inputmode="numeric" min="1" step="1" required>
                    <span class="addon" data-slot="unit"></span>
                </div>
                <div class="quick-qty" data-slot="quick"></div>
                <div class="field-error"></div>
            </div>
            <fieldset class="field fieldset-reset" data-field="reason">
                <legend class="field-label">Reason</legend>
                <div class="reason-grid">
                    <label><input type="radio" name="reason" value="used" checked> Used in preparation</label>
                    <label><input type="radio" name="reason" value="sold"> Sold as is</label>
                    <label><input type="radio" name="reason" value="spoiled"> Spoiled</label>
                    <label><input type="radio" name="reason" value="expired"> Expired</label>
                    <label><input type="radio" name="reason" value="damaged"> Damaged</label>
                    <label><input type="radio" name="reason" value="returned"> Returned to supplier</label>
                    <label><input type="radio" name="reason" value="adjustment"> Count correction</label>
                </div>
                <div class="field-error"></div>
            </fieldset>
            <div class="field" data-field="notes">
                <label for="so-notes">Notes</label>
                <textarea id="so-notes" name="notes" class="textarea" rows="2" maxlength="255" placeholder="Optional"></textarea>
                <div class="field-error"></div>
            </div>
        </div>
        <div class="modal-foot">
            <button type="button" class="btn btn-secondary" data-close>Cancel</button>
            <button type="submit" class="btn btn-primary"><?= icon('package-minus') ?> Save stock out</button>
        </div>
    </form>
</dialog>
