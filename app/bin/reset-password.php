<?php

declare(strict_types=1);

/*
 * Reset a user's password from the command line, for example when the only
 * administrator forgot theirs. Also clears a sign-in lockout.
 *
 *   docker compose exec app php bin/reset-password.php admin
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

spl_autoload_register(static function (string $class): void {
    if (str_starts_with($class, 'App\\')) {
        require __DIR__ . '/../src/' . str_replace('\\', '/', substr($class, 4)) . '.php';
    }
});

use App\Database;
use App\DbException;
use App\Passwords;
use App\Validator;

$username = $argv[1] ?? '';
if ($username === '') {
    fwrite(STDERR, "Usage: php bin/reset-password.php <username>\n");
    exit(2);
}

function ask(string $prompt): string
{
    fwrite(STDOUT, $prompt);
    $tty = stream_isatty(STDIN);
    if ($tty) {
        shell_exec('stty -echo');
    }
    $value = rtrim((string) fgets(STDIN), "\r\n");
    if ($tty) {
        shell_exec('stty echo');
        fwrite(STDOUT, PHP_EOL);
    }
    return $value;
}

try {
    $user = Database::row('dbo.usp_User_GetForLogin', ['Username' => mb_strtolower(trim($username))]);
    if ($user === null) {
        fwrite(STDERR, "No user named '{$username}'.\n");
        exit(1);
    }

    $password = ask('New password: ');
    $confirm = ask('Repeat new password: ');
    $v = new Validator(['password' => $password, 'confirm' => $confirm]);
    $hash = Passwords::validateAndHash($v, 'password', 'confirm');
    if ($hash === null) {
        fwrite(STDERR, "Password not changed: use 8+ characters with a letter and a number, typed the same twice.\n");
        exit(1);
    }

    Database::call('dbo.usp_User_SetPassword', ['UserId' => (int) $user['UserId'], 'PasswordHash' => $hash]);
    fwrite(STDOUT, "Password updated for {$user['Username']} ({$user['FullName']}). The account is unlocked.\n");
    if (!(bool) $user['IsActive']) {
        fwrite(STDOUT, "Note: this account is disabled. An administrator can enable it on the User accounts page.\n");
    }
} catch (DbException $e) {
    fwrite(STDERR, $e->getMessage() . PHP_EOL);
    exit(1);
}
