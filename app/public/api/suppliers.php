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
            $v = $api->validator();
            $search = $v->string('search', false, 100);
            $v->throwIfFailed();
            return Database::rows('dbo.usp_Supplier_List', ['Search' => $search]);

        case 'save':
            $api->requirePost();
            Auth::requireApi('catalog.manage');
            $v = $api->validator();
            $params = [
                'SupplierId' => $v->int('supplierId', false, 1, label: 'Supplier'),
                'Name' => $v->string('name', true, 100, label: 'Supplier name'),
                'ContactPerson' => $v->string('contactPerson', false, 100),
                'Phone' => $v->string('phone', false, 30),
                'Email' => $v->string('email', false, 100),
                'Address' => $v->string('address', false, 255),
                'IsActive' => $v->bool('isActive', true),
            ];
            if ($params['Email'] !== null && filter_var($params['Email'], FILTER_VALIDATE_EMAIL) === false) {
                $v->addError('email', 'Enter a valid email address.');
            }
            if ($params['Phone'] !== null && !preg_match('/^[0-9+()\-\s.]{6,30}$/', $params['Phone'])) {
                $v->addError('phone', 'Use digits, spaces, +, - or parentheses.');
            }
            $v->throwIfFailed();
            return Database::row('dbo.usp_Supplier_Save', $params);

        case 'delete':
            $api->requirePost();
            Auth::requireApi('catalog.manage');
            $v = $api->validator();
            $id = $v->int('supplierId', true, 1, label: 'Supplier');
            $v->throwIfFailed();
            return Database::row('dbo.usp_Supplier_Delete', ['SupplierId' => $id]);

        default:
            $api->unknownAction();
    }
});
