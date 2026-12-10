<?php

declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

App\Http::redirect(App\Auth::user() !== null ? '/dashboard.php' : '/login.php');
