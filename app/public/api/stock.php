<?php

declare(strict_types=1);

require __DIR__ . '/../../src/bootstrap.php';

use App\Api;
use App\Auth;
use App\Database;
use App\Session;

/*
 * Stock in / stock out. Both roles that can sign in may record stock;
 * the stored procedures enforce quantities, batches (FEFO) and the audit log.
 */
Api::run(static function (Api $api): mixed {
    $user = Auth::requireApi('stock.record');
    Session::release();
    $api->requirePost();

    return match ($api->action()) {
        'in' => stockIn($api, $user),
        'out' => stockOut($api, $user),
        default => $api->unknownAction(),
    };
});

function stockIn(Api $api, array $user): array
{
    $v = $api->validator();
    $params = [
        'ItemId' => $v->int('itemId', true, 1, label: 'Item'),
        'Quantity' => $v->int('quantity', true, 1, 1000000, 'Quantity'),
        'UnitCost' => $v->decimal('unitCost', false, label: 'Unit cost'),
        'ExpirationDate' => $v->date('expirationDate', false, 'Expiration date'),
        'SupplierId' => $v->int('supplierId', false, 1, label: 'Supplier'),
        'ReferenceNo' => $v->string('referenceNo', false, 50, label: 'Reference no.'),
        'Notes' => $v->string('notes', false, 255),
        'Reason' => $v->oneOf('reason', ['purchase', 'return', 'adjustment'], false, 'purchase', 'type'),
    ];
    $received = $v->date('receivedDate', false, 'Date received');
    $today = date('Y-m-d');
    if ($received !== null && $received > $today) {
        $v->addError('receivedDate', 'The date received cannot be in the future.');
    }
    if ($received !== null && $params['ExpirationDate'] !== null && $params['ExpirationDate'] < $received) {
        $v->addError('expirationDate', 'Expiration must be on or after the date received.');
    }
    $v->throwIfFailed();

    // Past deliveries are recorded at noon of that day; today uses the current time.
    $params['MovementDate'] = ($received === null || $received === $today) ? null : $received . ' 12:00:00';
    $params['UserId'] = (int) $user['UserId'];

    return Database::row('dbo.usp_Stock_In', $params) ?? [];
}

function stockOut(Api $api, array $user): array
{
    $v = $api->validator();
    $params = [
        'ItemId' => $v->int('itemId', true, 1, label: 'Item'),
        'Quantity' => $v->int('quantity', true, 1, 1000000, 'Quantity'),
        'Reason' => $v->oneOf('reason', ['used', 'sold', 'spoiled', 'expired', 'damaged', 'adjustment', 'returned'], true, null, 'reason'),
        'Notes' => $v->string('notes', false, 255),
    ];
    $v->throwIfFailed();
    $params['UserId'] = (int) $user['UserId'];

    return Database::row('dbo.usp_Stock_Out', $params) ?? [];
}
