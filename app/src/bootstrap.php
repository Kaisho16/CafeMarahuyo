<?php

declare(strict_types=1);

/*
 * Front-loaded by every page and API endpoint.
 * Classes live in src/ under the App\ namespace (one class per file).
 */

spl_autoload_register(static function (string $class): void {
    if (!str_starts_with($class, 'App\\')) {
        return;
    }
    $file = __DIR__ . '/' . str_replace('\\', '/', substr($class, 4)) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

require __DIR__ . '/helpers.php';

date_default_timezone_set('Asia/Manila');
error_reporting(E_ALL);
ini_set('display_errors', App\Config::debug() ? '1' : '0');
ini_set('log_errors', '1');

App\Http::sendSecurityHeaders();
App\Session::start();
