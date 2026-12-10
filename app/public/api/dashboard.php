<?php

declare(strict_types=1);

require __DIR__ . '/../../src/bootstrap.php';

use App\Api;
use App\Auth;
use App\Database;
use App\Session;

Api::run(static function (Api $api): mixed {
    Auth::requireApi();
    Session::release();

    switch ($api->action()) {
        case 'overview':
            $attention = Database::call('dbo.usp_Dashboard_Attention', ['Top' => 6]);
            $breakdown = Database::call('dbo.usp_Dashboard_Breakdown', ['Days' => 30, 'Top' => 6]);
            $recent = Database::call('dbo.usp_Movement_List', ['Page' => 1, 'PageSize' => 7]);
            return [
                'summary' => Database::row('dbo.usp_Dashboard_Summary'),
                'lowStock' => $attention[0] ?? [],
                'expiring' => $attention[1] ?? [],
                'categories' => $breakdown[0] ?? [],
                'topUsed' => $breakdown[1] ?? [],
                'recent' => $recent[0] ?? [],
            ];

        case 'trend':
            $v = $api->validator();
            $days = $v->int('days', false, 7, 90) ?? 30;
            $v->throwIfFailed();
            return Database::rows('dbo.usp_Dashboard_Trend', ['Days' => $days]);

        case 'badge':
            $sets = Database::call('dbo.usp_Item_List', ['Page' => 1, 'PageSize' => 1]);
            $counts = $sets[1][0] ?? [];
            return ['attention' => (int) ($counts['LowCount'] ?? 0) + (int) ($counts['OutCount'] ?? 0)];

        default:
            $api->unknownAction();
    }
});
