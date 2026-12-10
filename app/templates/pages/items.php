<?php
/** @var array $user */
use App\Auth;

$canManage = Auth::can('items.manage', $user);
?>
<header class="page-head">
    <div>
        <h1>Inventory</h1>
        <p class="page-sub" id="items-subtitle">All items, stock levels and expiry dates.</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-secondary" href="/api/export.php?type=inventory"><?= icon('download') ?> Export CSV</a>
        <button type="button" class="btn btn-secondary" data-stock="in"><?= icon('package-plus') ?> Stock in</button>
        <?php if ($canManage): ?>
            <button type="button" class="btn btn-primary" id="btn-add-item"><?= icon('plus') ?> Add item</button>
        <?php endif; ?>
    </div>
</header>

<section class="card">
    <div class="toolbar">
        <div class="segmented" id="status-tabs" role="tablist" aria-label="Stock status">
            <button type="button" data-value="all" class="is-active">All <span class="seg-count" data-count="AllCount"></span></button>
            <button type="button" data-value="ok">In stock <span class="seg-count" data-count="OkCount"></span></button>
            <button type="button" data-value="low">Low stock <span class="seg-count" data-count="LowCount"></span></button>
            <button type="button" data-value="out">Out of stock <span class="seg-count" data-count="OutCount"></span></button>
            <button type="button" data-value="expiring">Expiring <span class="seg-count" data-count="ExpiringCount"></span></button>
            <button type="button" data-value="archived">Archived <span class="seg-count" data-count="ArchivedCount"></span></button>
        </div>
        <div class="spacer"></div>
        <select class="select select-auto" id="filter-category" aria-label="Category"><option value="">All categories</option></select>
        <select class="select select-auto hide-sm" id="filter-supplier" aria-label="Supplier"><option value="">All suppliers</option></select>
        <form class="search" id="search-form" role="search">
            <div class="search-wrap">
                <span class="search-icon"><?= icon('search', 'icon-sm') ?></span>
                <input type="search" class="input" id="search-input" placeholder="Search name or SKU" aria-label="Search items">
            </div>
            <button type="submit" class="btn btn-primary" aria-label="Search"><?= icon('search', 'icon-sm') ?></button>
        </form>
    </div>

    <div class="table-wrap">
        <table class="table table-flush stack-sm" id="items-table">
            <thead>
            <tr>
                <th><button type="button" class="th-sort" data-sort="name">Item <?= icon('chevrons-up-down') ?></button></th>
                <th class="hide-md"><button type="button" class="th-sort" data-sort="category">Category <?= icon('chevrons-up-down') ?></button></th>
                <th><button type="button" class="th-sort" data-sort="quantity">On hand <?= icon('chevrons-up-down') ?></button></th>
                <th class="num hide-xl">Reorder at</th>
                <th class="num hide-lg">Unit cost</th>
                <th class="num"><button type="button" class="th-sort" data-sort="value">Value <?= icon('chevrons-up-down') ?></button></th>
                <th class="hide-sm"><button type="button" class="th-sort" data-sort="expiry">Next expiry <?= icon('chevrons-up-down') ?></button></th>
                <th>Status</th>
                <th class="actions"><span class="sr-only">Actions</span></th>
            </tr>
            </thead>
            <tbody id="items-body">
            <tr><td colspan="9"><div class="loading"><div class="spinner"></div></div></td></tr>
            </tbody>
        </table>
    </div>
    <div class="table-foot" id="items-foot"></div>
</section>

<?php if ($canManage): ?>
    <?= App\View::render('partials/item-dialog') ?>
<?php endif; ?>
