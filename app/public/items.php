<?php

declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

App\Auth::requirePage();
App\View::page('items', [
    'title' => 'Inventory',
    'active' => 'items',
    'dialogs' => ['stock'],
    'scripts' => ['item-form.js', 'items.js'],
]);
