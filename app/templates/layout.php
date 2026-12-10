<?php
/**
 * App shell: icon rail + main content.
 * @var string $title @var string $active @var array $user @var string $content
 * @var list<string> $scripts @var bool $charts @var list<string> $dialogs
 */
use App\Auth;
use App\Csrf;
use App\View;

$canManageItems = Auth::can('items.manage', $user);
$canManageCatalog = Auth::can('catalog.manage', $user);
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= e(Csrf::token()) ?>">
    <meta name="icon-sprite" content="<?= e(asset('icons/sprite.svg')) ?>">
    <title><?= e($title) ?> · Cafe Marahuyo Inventory</title>
    <link rel="icon" href="<?= e(asset('img/favicon.svg')) ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body data-page="<?= e($active) ?>"
      data-role="<?= e($user['Role'] ?? '') ?>"
      data-can-manage-items="<?= $canManageItems ? '1' : '0' ?>"
      data-can-manage-catalog="<?= $canManageCatalog ? '1' : '0' ?>">
<div class="app">
    <aside class="rail" aria-label="Main navigation">
        <a class="rail-logo" href="/dashboard.php" aria-label="Cafe Marahuyo Inventory — Dashboard"><?= icon('coffee') ?></a>
        <nav class="rail-nav">
            <?php foreach (View::NAV as $key => [$label, $iconName, $url, $permission]): ?>
                <?php if ($permission !== null && !Auth::can($permission, $user)) continue; ?>
                <a href="<?= e($url) ?>"
                   class="rail-link<?= $active === $key ? ' is-active' : '' ?>"
                   data-tip="<?= e($label) ?>" aria-label="<?= e($label) ?>"
                   <?= $active === $key ? 'aria-current="page"' : '' ?>
                   <?= $key === 'items' ? 'data-nav-badge="attention"' : '' ?>>
                    <?= icon($iconName) ?>
                </a>
            <?php endforeach; ?>
        </nav>
        <div class="rail-spacer"></div>
        <div class="rail-user">
            <button type="button" class="avatar" data-menu="user-menu" aria-haspopup="menu" aria-label="Account menu for <?= e($user['FullName']) ?>">
                <?= e(View::initials($user['FullName'])) ?>
            </button>
        </div>
    </aside>

    <main class="main" id="main">
        <div class="container">
            <?= $content ?>
        </div>
    </main>
</div>

<div class="menu" id="user-menu" role="menu" hidden>
    <div class="menu-head">
        <strong><?= e($user['FullName']) ?></strong>
        <span>@<?= e($user['Username']) ?> · <?= e(Auth::roleLabel($user['Role'])) ?></span>
    </div>
    <button type="button" role="menuitem" data-action="change-password"><?= icon('key-round') ?> Change password</button>
    <form method="post" action="/logout.php">
        <input type="hidden" name="csrf" value="<?= e(Csrf::token()) ?>">
        <button type="submit" role="menuitem" class="danger"><?= icon('log-out') ?> Sign out</button>
    </form>
</div>

<?= View::render('partials/common-dialogs') ?>
<?php if (in_array('stock', $dialogs, true)): ?>
    <?= View::render('partials/stock-dialogs') ?>
<?php endif; ?>

<div class="toasts" id="toasts" role="status" aria-live="polite"></div>

<?php if ($charts): ?>
    <script src="<?= e(asset('vendor/chart.umd.min.js')) ?>"></script>
<?php endif; ?>
<script src="<?= e(asset('js/app.js')) ?>"></script>
<?php foreach ($scripts as $script): ?>
    <script src="<?= e(asset('js/' . $script)) ?>"></script>
<?php endforeach; ?>
</body>
</html>
