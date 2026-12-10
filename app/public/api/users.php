<?php

declare(strict_types=1);

require __DIR__ . '/../../src/bootstrap.php';

use App\Api;
use App\Auth;
use App\Database;
use App\Passwords;
use App\Session;

/* User administration — administrators only. */
Api::run(static function (Api $api): mixed {
    $admin = Auth::requireApi('users.manage');
    Session::release();

    switch ($api->action()) {
        case 'list':
            return Database::rows('dbo.usp_User_List');

        case 'create':
            $api->requirePost();
            $v = $api->validator();
            $username = $v->string('username', true, 50, 3);
            $fullName = $v->string('fullName', true, 100);
            $role = $v->oneOf('role', array_keys(Auth::ROLES), true);
            if ($username !== null && !preg_match('/^[a-z0-9._]+$/i', $username)) {
                $v->addError('username', 'Use letters, numbers, dots and underscores only.');
            }
            $hash = Passwords::validateAndHash($v, 'password', 'confirmPassword');
            $v->throwIfFailed();
            return Database::row('dbo.usp_User_Create', [
                'Username' => mb_strtolower($username),
                'FullName' => $fullName,
                'Role' => $role,
                'PasswordHash' => $hash,
            ]);

        case 'update':
            $api->requirePost();
            $v = $api->validator();
            $params = [
                'UserId' => $v->int('userId', true, 1, label: 'User'),
                'FullName' => $v->string('fullName', true, 100),
                'Role' => $v->oneOf('role', array_keys(Auth::ROLES), true),
                'IsActive' => $v->bool('isActive', true),
                'ActorUserId' => (int) $admin['UserId'],
            ];
            $v->throwIfFailed();
            return Database::row('dbo.usp_User_Update', $params);

        case 'password':
            $api->requirePost();
            $v = $api->validator();
            $userId = $v->int('userId', true, 1, label: 'User');
            $hash = Passwords::validateAndHash($v, 'password', 'confirmPassword');
            $v->throwIfFailed();
            return Database::row('dbo.usp_User_SetPassword', ['UserId' => $userId, 'PasswordHash' => $hash]);

        default:
            $api->unknownAction();
    }
});
