<?php

declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

App\Auth::requirePage();
App\View::page('movements', [
    'title' => 'Stock movements',
    'active' => 'movements',
    'dialogs' => ['stock'],
    'scripts' => ['movements.js'],
]);
