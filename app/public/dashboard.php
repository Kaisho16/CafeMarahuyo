<?php

declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

App\Auth::requirePage();
App\View::page('dashboard', [
    'title' => 'Dashboard',
    'active' => 'dashboard',
    'charts' => true,
    'dialogs' => ['stock'],
    'scripts' => ['dashboard.js'],
]);
