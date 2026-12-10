<?php

declare(strict_types=1);

require __DIR__ . '/../../src/bootstrap.php';

use App\Api;
use App\Auth;
use App\Database;
use App\Filters;
use App\Session;

Api::run(static function (Api $api): mixed {
    Auth::requireApi();
    Session::release();

    if ($api->action() !== 'list') {
        $api->unknownAction();
    }

    $v = $api->validator();
    $params = Filters::movements($v);
    $params['Page'] = $v->int('page', false, 1, 100000) ?? 1;
    $params['PageSize'] = $v->int('pageSize', false, 1, 100) ?? 20;
    $v->throwIfFailed();

    $sets = Database::call('dbo.usp_Movement_List', $params);
    $totals = $sets[1][0] ?? ['TotalRows' => 0];

    return [
        'rows' => $sets[0] ?? [],
        'totals' => $totals,
        'total' => (int) ($totals['TotalRows'] ?? 0),
        'page' => $params['Page'],
        'pageSize' => $params['PageSize'],
    ];
});
