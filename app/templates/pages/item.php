<?php
/** @var array $user @var int $itemId */
use App\Auth;

$canManage = Auth::can('items.manage', $user);
?>
<div id="item-page" data-item-id="<?= (int) $itemId ?>">
    <a class="back-link" href="/items.php"><?= icon('chevron-left', 'icon-sm') ?> Back to inventory</a>
    <header class="page-head">
        <div>
            <h1><span id="item-name">Loading…</span> <span id="item-status"></span></h1>
            <p class="page-sub" id="item-meta">&nbsp;</p>
        </div>
        <div class="page-actions">
            <button type="button" class="btn btn-secondary" data-stock="out" data-item-scope><?= icon('package-minus') ?> Stock out</button>
            <button type="button" class="btn btn-primary" data-stock="in" data-item-scope><?= icon('package-plus') ?> Stock in</button>
            <?php if ($canManage): ?>
                <button type="button" class="btn btn-secondary btn-icon" id="item-more" aria-label="More actions" data-menu="item-menu"><?= icon('ellipsis') ?></button>
            <?php endif; ?>
        </div>
    </header>

    <?php if ($canManage): ?>
    <div class="menu" id="item-menu" role="menu" hidden>
        <button type="button" role="menuitem" data-action="edit"><?= icon('pencil') ?> Edit details</button>
        <button type="button" role="menuitem" data-action="archive" class="danger"><?= icon('archive') ?> Archive item</button>
        <button type="button" role="menuitem" data-action="restore" hidden><?= icon('archive-restore') ?> Restore item</button>
    </div>
    <?php endif; ?>

    <div class="notice amber" id="item-archived-note" hidden style="margin-bottom:20px">
        <?= icon('archive') ?> <span>This item is archived. It is hidden from the inventory list and totals. Restore it to record stock again.</span>
    </div>

    <section class="kpis kpis-4" id="item-kpis"></section>

    <div class="grid grid-side">
        <div class="stack">
            <section class="card">
                <div class="card-head"><h2>Item details</h2></div>
                <div class="card-body"><dl class="dl" id="item-details"></dl></div>
            </section>
            <section class="card">
                <div class="card-head"><h2>Reorder insight</h2></div>
                <div class="card-body" id="item-insight"></div>
            </section>
        </div>
        <div class="stack">
            <section class="card">
                <div class="card-head">
                    <h2>Last 30 days</h2>
                    <div class="chart-legend"><span><i class="green"></i> Stock in</span><span><i></i> Stock out</span></div>
                </div>
                <div class="card-body"><div class="chart-box sm"><canvas id="item-chart" role="img" aria-label="Stock in and out over the last 30 days"></canvas></div></div>
            </section>
            <section class="card">
                <div class="card-head">
                    <h2>Batches on hand <span class="count-chip" id="batch-count">0</span></h2>
                    <span class="hint">Used in order of expiry (first expired, first out)</span>
                </div>
                <div class="table-wrap" style="margin-top:12px">
                    <table class="table table-flush table-compact">
                        <thead><tr><th>Received</th><th class="hide-sm">Supplier / ref.</th><th class="num">Remaining</th><th class="num hide-sm">Unit cost</th><th>Expires</th></tr></thead>
                        <tbody id="batch-body"></tbody>
                    </table>
                </div>
            </section>
            <section class="card">
                <div class="card-head">
                    <h2>History</h2>
                    <a class="card-link" id="history-link" href="/movements.php">All movements <?= icon('chevron-right', 'icon-sm') ?></a>
                </div>
                <div class="card-body" style="padding:8px 0 4px"><ul class="log" id="history-list"></ul></div>
            </section>
        </div>
    </div>
</div>

<?php if ($canManage): ?>
    <?= App\View::render('partials/item-dialog') ?>
<?php endif; ?>
