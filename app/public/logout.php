<?php

declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

// Sign-out is a POST with the CSRF token so other sites cannot log users out.
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && App\Csrf::isValid($_POST['csrf'] ?? null)) {
    App\Auth::logout();
    App\Session::start();
    App\Session::flash('You have been signed out.');
}
App\Http::redirect('/login.php');
