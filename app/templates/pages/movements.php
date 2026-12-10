<?php /** @var array $user */ ?>
<header class="page-head">
    <div>
        <h1>Stock movements</h1>
        <p class="page-sub">Every stock in and stock out, with who recorded it and why.</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-secondary" id="btn-export" href="/api/export.php?type=movements"><?= icon('download') ?> Export CSV</a>
        <button type="button" class="btn btn-secondary" data-stock="out"><?= icon('package-minus') ?> Stock out</button>
        <button type="button" class="btn btn-primary" data-stock="in"><?= icon('package-plus') ?> Stock in</button>
    </div>
</header>

<section class="kpis kpis-4" id="mv-kpis" aria-label="Totals for the selected filters"></section>

<section class="card">
    <div class="toolbar">
        <div class="segmented" id="type-tabs" role="tablist" aria-label="Movement type">
            <button type="button" data-value="" class="is-active">All</button>
            <button type="button" data-value="IN">Stock in</button>
            <button type="button" data-value="OUT">Stock out</button>
        </div>
        <select class="select select-auto" id="filter-range" aria-label="Date range">
            <option value="today">Today</option>
            <option value="7">Last 7 days</option>
            <option value="30" selected>Last 30 days</option>
            <option value="month">This month</option>
            <option value="90">Last 90 days</option>
            <option value="custom">Custom range…</option>
        </select>
        <div class="toolbar-group" id="custom-range" hidden>
            <input type="date" class="input" id="filter-from" aria-label="From date">
            <span class="muted">to</span>
            <input type="date" class="input" id="filter-to" aria-label="To date">
        </div>
        <select class="select select-auto" id="filter-reason" aria-label="Reason">
            <option value="">Any reason</option>
            <option value="usage">All usage (used + sold)</option>
            <option value="waste">All waste (spoiled, expired, damaged)</option>
            <optgroup label="Stock in">
                <option value="purchase">Delivery</option>
                <option value="opening">Opening stock</option>
                <option value="return">Returned to stock</option>
            </optgroup>
            <optgroup label="Stock out">
                <option value="used">Used in preparation</option>
                <option value="sold">Sold as is</option>
                <option value="spoiled">Spoiled</option>
                <option value="expired">Expired</option>
                <option value="damaged">Damaged</option>
                <option value="returned">Returned to supplier</option>
            </optgroup>
            <option value="adjustment">Count correction</option>
        </select>
        <select class="select select-auto hide-sm" id="filter-category" aria-label="Category"><option value="">All categories</option></select>
        <div class="spacer"></div>
        <form class="search" id="search-form" role="search">
            <div class="search-wrap">
                <span class="search-icon"><?= icon('search', 'icon-sm') ?></span>
                <input type="search" class="input" id="search-input" placeholder="Item, SKU, reference or note" aria-label="Search movements">
            </div>
            <button type="submit" class="btn btn-primary" aria-label="Search"><?= icon('search', 'icon-sm') ?></button>
        </form>
    </div>
    <div class="toolbar" id="item-filter-bar" hidden>
        <span class="filter-chip"><span id="item-filter-label"></span><button type="button" id="clear-item-filter" aria-label="Clear item filter"><?= icon('x', 'icon-sm') ?></button></span>
    </div>

    <div class="table-wrap">
        <table class="table table-flush stack-sm">
            <thead>
            <tr>
                <th>Date</th>
                <th>Item</th>
                <th>Type</th>
                <th class="num">Quantity</th>
                <th class="num hide-md">Stock after</th>
                <th class="num hide-sm">Value</th>
                <th class="hide-lg">Reference / notes</th>
                <th class="hide-sm">Recorded by</th>
            </tr>
            </thead>
            <tbody id="mv-body"><tr><td colspan="8"><div class="loading"><div class="spinner"></div></div></td></tr></tbody>
        </table>
    </div>
    <div class="table-foot" id="mv-foot"></div>
</section>
