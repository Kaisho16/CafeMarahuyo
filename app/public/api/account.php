<?php

declare(strict_types=1);

require __DIR__ . '/../../src/bootstrap.php';

use App\Api;
use App\Auth;
use App\Database;
use App\Passwords;
use App\Session;

/* The signed-in user's own account. */
Api::run(static function (Api $api): mixed {
    $user = Auth::requireApi();
    Session::release();

    if ($api->action() !== 'password') {
        $api->unknownAction();
    }
    $api->requirePost();

    $v = $api->validator();
    $current = (string) ($api->body()['currentPassword'] ?? '');
    if ($current === '') {
        $v->addError('currentPassword', 'Enter your current password.');
    }
    $hash = Passwords::validateAndHash($v, 'newPassword', 'confirmPassword');
    $v->throwIfFailed();

    $row = Database::row('dbo.usp_User_GetPasswordHash', ['UserId' => (int) $user['UserId']]);
    if ($row === null || !password_verify($current, (string) $row['PasswordHash'])) {
        throw new App\HttpError(422, 'Please check the highlighted fields.', ['currentPassword' => 'Your current password is incorrect.']);
    }

    Database::call('dbo.usp_User_SetPassword', ['UserId' => (int) $user['UserId'], 'PasswordHash' => $hash]);
    return ['changed' => true];
});
