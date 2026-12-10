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
        case 'list':
            return Database::rows('dbo.usp_Category_List');

        case 'save':
            $api->requirePost();
            Auth::requireApi('catalog.manage');
            $v = $api->validator();
            $params = [
                'CategoryId' => $v->int('categoryId', false, 1, label: 'Category'),
                'Name' => $v->string('name', true, 60),
                'Description' => $v->string('description', false, 255),
                'Color' => $v->string('color', true, 7),
            ];
            if ($params['Color'] !== null && !preg_match('/^#[0-9A-Fa-f]{6}$/', $params['Color'])) {
                $v->addError('color', 'Pick one of the colors.');
            }
            $v->throwIfFailed();
            return Database::row('dbo.usp_Category_Save', $params);

        case 'delete':
            $api->requirePost();
            Auth::requireApi('catalog.manage');
            $v = $api->validator();
            $id = $v->int('categoryId', true, 1, label: 'Category');
            $v->throwIfFailed();
            return Database::row('dbo.usp_Category_Delete', ['CategoryId' => $id]);

        default:
            $api->unknownAction();
    }
});
