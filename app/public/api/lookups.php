<?php

declare(strict_types=1);

require __DIR__ . '/../../src/bootstrap.php';

use App\Api;
use App\Auth;
use App\Database;
use App\Session;

/* Categories and active suppliers for drop-down lists. */
Api::run(static function (Api $api): mixed {
    Auth::requireApi();
    Session::release();

    $sets = Database::call('dbo.usp_Lookup_Options');
    return [
        'categories' => $sets[0] ?? [],
        'suppliers' => $sets[1] ?? [],
    ];
});
