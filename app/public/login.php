<?php

declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

use App\Auth;
use App\Config;
use App\Csrf;
use App\DbException;
use App\Http;
use App\Session;
use App\View;

$next = Http::safeLocalPath($_POST['next'] ?? $_GET['next'] ?? null);
$error = null;
$notice = Session::flash();
$username = '';

try {
    if (Auth::user() !== null) {
        Http::redirect($next);
    }

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if (!Csrf::isValid($_POST['csrf'] ?? null)) {
            $error = 'The sign-in form expired. Please try again.';
        } elseif ($username === '' || $password === '') {
            $error = 'Enter your username and password.';
        } elseif (mb_strlen($username) > 50 || strlen($password) > 200) {
            $error = 'Incorrect username or password.';
        } else {
            $error = Auth::attempt($username, $password);
            if ($error === null) {
                Http::redirect($next);
            }
        }
    }
} catch (DbException $e) {
    $error = $e->getMessage();
}

if ($error !== null) {
    http_response_code(($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' ? 422 : 503);
}

echo View::render('login', [
    'error' => $error,
    'notice' => $notice,
    'username' => $username,
    'next' => $next,
    'showDemoAccounts' => filter_var(Config::env('APP_DEMO_HINTS', 'false'), FILTER_VALIDATE_BOOL),
]);
