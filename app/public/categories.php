<?php

declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

App\Auth::requirePage();
App\View::page('categories', [
    'title' => 'Categories',
    'active' => 'categories',
    'scripts' => ['categories.js'],
]);
