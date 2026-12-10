<?php /* Dialogs available on every page: confirmation and change password. */ ?>
<dialog class="modal modal-sm" id="dlg-confirm" aria-labelledby="dlg-confirm-title">
    <form class="modal-form" method="dialog">
        <div class="modal-head">
            <div>
                <h3 id="dlg-confirm-title" data-slot="title">Are you sure?</h3>
                <p data-slot="message"></p>
            </div>
            <button type="button" class="modal-close" data-close aria-label="Close"><?= icon('x') ?></button>
        </div>
        <div class="modal-foot">
            <button type="button" class="btn btn-secondary" data-close>Cancel</button>
            <button type="submit" class="btn btn-danger" data-slot="confirm">Confirm</button>
        </div>
    </form>
</dialog>

<dialog class="modal modal-sm" id="dlg-password" aria-labelledby="dlg-password-title">
    <form class="modal-form" method="dialog" novalidate>
        <div class="modal-head">
            <div>
                <h3 id="dlg-password-title">Change password</h3>
                <p>Use at least 8 characters with a mix of letters and numbers.</p>
            </div>
            <button type="button" class="modal-close" data-close aria-label="Close"><?= icon('x') ?></button>
        </div>
        <div class="modal-body">
            <div class="form-alert" data-slot="alert"></div>
            <div class="field" data-field="currentPassword">
                <label for="pw-current">Current password</label>
                <input type="password" id="pw-current" name="currentPassword" class="input" autocomplete="current-password" required>
                <div class="field-error"></div>
            </div>
            <div class="field" data-field="newPassword">
                <label for="pw-new">New password</label>
                <input type="password" id="pw-new" name="newPassword" class="input" autocomplete="new-password" minlength="8" required>
                <div class="field-error"></div>
            </div>
            <div class="field" data-field="confirmPassword">
                <label for="pw-confirm">Confirm new password</label>
                <input type="password" id="pw-confirm" name="confirmPassword" class="input" autocomplete="new-password" required>
                <div class="field-error"></div>
            </div>
        </div>
        <div class="modal-foot">
            <button type="button" class="btn btn-secondary" data-close>Cancel</button>
            <button type="submit" class="btn btn-primary">Update password</button>
        </div>
    </form>
</dialog>
