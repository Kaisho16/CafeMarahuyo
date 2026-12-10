<?php

declare(strict_types=1);

require __DIR__ . '/../../src/bootstrap.php';

use App\Api;
use App\Auth;
use App\Database;
use App\HttpError;
use App\Session;
use App\Validator;

Api::run(static function (Api $api): mixed {
    $user = Auth::requireApi();
    Session::release();

    return match ($api->action()) {
        'list' => listItems($api),
        'get' => getItem($api),
        'options' => Database::rows('dbo.usp_Item_Options'),
        'create' => saveItem($api, $user, null),
        'update' => saveItem($api, $user, $api->validator()->int('itemId', true, 1)),
        'archive' => setArchived($api, $user, true),
        'restore' => setArchived($api, $user, false),
        default => $api->unknownAction(),
    };
});

function listItems(Api $api): array
{
    $v = $api->validator();
    $status = $v->oneOf('status', ['all', 'ok', 'low', 'out', 'expiring', 'archived'], false, 'all');
    $params = [
        'Search' => $v->string('search', false, 100),
        'CategoryId' => $v->int('categoryId', false, 1),
        'SupplierId' => $v->int('supplierId', false, 1),
        'Status' => $status,
        'SortBy' => $v->oneOf('sort', ['name', 'sku', 'category', 'quantity', 'value', 'expiry', 'updated'], false, 'name'),
        'SortDir' => $v->oneOf('dir', ['asc', 'desc'], false, 'asc'),
        'Page' => $v->int('page', false, 1, 100000) ?? 1,
        'PageSize' => $v->int('pageSize', false, 1, 100) ?? 12,
    ];
    $v->throwIfFailed();

    $sets = Database::call('dbo.usp_Item_List', $params);
    $counts = $sets[1][0] ?? [];
    $countKey = [
        'all' => 'AllCount', 'ok' => 'OkCount', 'low' => 'LowCount',
        'out' => 'OutCount', 'expiring' => 'ExpiringCount', 'archived' => 'ArchivedCount',
    ][$status ?? 'all'];

    return [
        'rows' => $sets[0] ?? [],
        'counts' => $counts,
        'total' => (int) ($counts[$countKey] ?? 0),
        'page' => $params['Page'],
        'pageSize' => $params['PageSize'],
    ];
}

function getItem(Api $api): array
{
    $v = $api->validator();
    $id = $v->int('id', true, 1, label: 'Item');
    $v->throwIfFailed();

    $sets = Database::call('dbo.usp_Item_Get', ['ItemId' => $id]);
    $item = $sets[0][0] ?? null;
    if ($item === null) {
        throw new HttpError(404, 'Item not found.');
    }
    return [
        'item' => $item,
        'batches' => $sets[1] ?? [],
        'history' => $sets[2] ?? [],
        'daily' => $sets[3] ?? [],
    ];
}

function saveItem(Api $api, array $user, ?int $itemId): array
{
    $api->requirePost();
    Auth::requireApi('items.manage');
    $isNew = $api->action() === 'create';

    $v = $api->validator();
    if (!$isNew && $itemId === null) {
        $v->throwIfFailed();
    }
    $data = [
        'Sku' => $v->string('sku', !$isNew, 40, label: 'SKU'),
        'Name' => $v->string('name', true, 120, label: 'Item name'),
        'CategoryId' => $v->int('categoryId', true, 1, label: 'Category'),
        'SupplierId' => $v->int('supplierId', false, 1, label: 'Supplier'),
        'Unit' => $v->string('unit', true, 20),
        'UnitCost' => $v->decimal('unitCost', true, label: 'Unit cost'),
        'ReorderLevel' => $v->int('reorderLevel', true, 0, 1000000, 'Reorder level'),
        'Description' => $v->string('description', false, 500),
    ];
    if ($data['Sku'] !== null && !preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]*$/', $data['Sku'])) {
        $v->addError('sku', 'Use letters, numbers, dots, dashes or underscores only.');
    }
    if ($isNew) {
        $data['InitialQuantity'] = $v->int('initialQuantity', false, 0, 1000000, 'Opening quantity') ?? 0;
        $data['ExpirationDate'] = $v->date('expirationDate', false, 'Expiration date');
    }
    $v->throwIfFailed();

    $data['UserId'] = (int) $user['UserId'];
    if ($isNew) {
        return Database::row('dbo.usp_Item_Create', $data) ?? [];
    }
    return Database::row('dbo.usp_Item_Update', ['ItemId' => $itemId] + $data) ?? [];
}

function setArchived(Api $api, array $user, bool $archived): array
{
    $api->requirePost();
    Auth::requireApi('items.manage');
    $v = $api->validator();
    $id = $v->int('itemId', true, 1, label: 'Item');
    $v->throwIfFailed();

    return Database::row('dbo.usp_Item_SetArchived', [
        'ItemId' => $id,
        'Archived' => $archived,
        'UserId' => (int) $user['UserId'],
    ]) ?? [];
}
