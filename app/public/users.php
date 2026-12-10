<?php

declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

App\Auth::requirePage('users.manage');
App\View::page('users', [
    'title' => 'User accounts',
    'active' => 'users',
    'scripts' => ['users.js'],
]);
