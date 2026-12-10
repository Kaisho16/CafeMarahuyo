<?php

declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

App\Auth::requirePage();
$itemId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$itemId) {
    App\Http::redirect('/items.php');
}
App\View::page('item', [
    'title' => 'Item',
    'active' => 'items',
    'charts' => true,
    'dialogs' => ['stock'],
    'scripts' => ['item-form.js', 'item.js'],
    'itemId' => $itemId,
]);
