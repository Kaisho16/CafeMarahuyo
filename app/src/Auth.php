<?php

declare(strict_types=1);

namespace App;

/**
 * Sign-in, current user and role-based permissions.
 *
 * Roles:
 *   admin   — everything, including user accounts
 *   manager — items, categories, suppliers, stock movements, exports
 *   staff   — view inventory and record stock in / stock out
 */
final class Auth
{
    public const ROLES = [
        'admin' => 'Administrator',
        'manager' => 'Inventory manager',
        'staff' => 'Staff',
    ];

    private const PERMISSIONS = [
        'stock.record' => ['admin', 'manager', 'staff'],
        'reports.export' => ['admin', 'manager', 'staff'],
        'items.manage' => ['admin', 'manager'],
        'catalog.manage' => ['admin', 'manager'],
        'users.manage' => ['admin'],
    ];

    /** Used to keep response time similar when the username does not exist. */
    private const DUMMY_HASH = '$2y$11$oaEAutKXO4W5lL5AC/cAcO.wY4PtrzEHc6WkqCENdf89LVXYTdcs6';

    private static ?array $user = null;
    private static bool $loaded = false;

    /** @return string|null error message, or null on success */
    public static function attempt(string $username, string $password): ?string
    {
        $generic = 'Incorrect username or password.';
        $row = Database::row('dbo.usp_User_GetForLogin', ['Username' => mb_strtolower(trim($username))]);

        if ($row === null) {
            password_verify($password, self::DUMMY_HASH);
            return $generic;
        }
        if ((bool) $row['IsLocked']) {
            $minutes = max(1, (int) $row['LockoutMinutes']);
            return "Too many failed attempts. Try again in {$minutes} minute" . ($minutes === 1 ? '' : 's') . '.';
        }
        if (!password_verify($password, (string) $row['PasswordHash'])) {
            Database::call('dbo.usp_User_RecordLogin', ['UserId' => (int) $row['UserId'], 'Success' => false]);
            return $generic;
        }
        if (!(bool) $row['IsActive']) {
            return 'This account is disabled. Ask an administrator to enable it.';
        }

        Database::call('dbo.usp_User_RecordLogin', ['UserId' => (int) $row['UserId'], 'Success' => true]);
        if (password_needs_rehash((string) $row['PasswordHash'], PASSWORD_DEFAULT)) {
            Database::call('dbo.usp_User_SetPassword', [
                'UserId' => (int) $row['UserId'],
                'PasswordHash' => password_hash($password, PASSWORD_DEFAULT),
            ]);
        }

        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $row['UserId'];
        Csrf::rotate();
        self::$loaded = false;
        return null;
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $p['path'],
                'secure' => $p['secure'],
                'httponly' => $p['httponly'],
                'samesite' => $p['samesite'] ?: 'Lax',
            ]);
        }
        session_destroy();
    }

    /** Current user, re-validated against the database once per request. */
    public static function user(): ?array
    {
        if (!self::$loaded) {
            self::$loaded = true;
            self::$user = null;
            $id = $_SESSION['user_id'] ?? null;
            if (is_int($id)) {
                $row = Database::row('dbo.usp_User_GetById', ['UserId' => $id]);
                if ($row !== null && (bool) $row['IsActive']) {
                    self::$user = $row;
                } else {
                    unset($_SESSION['user_id']);
                }
            }
        }
        return self::$user;
    }

    public static function can(string $permission, ?array $user = null): bool
    {
        $user ??= self::user();
        return $user !== null && in_array($user['Role'], self::PERMISSIONS[$permission] ?? [], true);
    }

    /** For pages: redirect to sign-in, or show 403 when the role is not allowed. */
    public static function requirePage(?string $permission = null): array
    {
        $user = self::user();
        if ($user === null) {
            $next = $_SERVER['REQUEST_URI'] ?? '/dashboard.php';
            Http::redirect('/login.php?next=' . rawurlencode(Http::safeLocalPath($next)));
        }
        if ($permission !== null && !self::can($permission, $user)) {
            http_response_code(403);
            View::page('forbidden', ['title' => 'Access denied', 'active' => '']);
            exit;
        }
        return $user;
    }

    /** For API endpoints: 401 / 403 JSON errors. */
    public static function requireApi(?string $permission = null): array
    {
        $user = self::user();
        if ($user === null) {
            throw new HttpError(401, 'Your session has ended. Please sign in again.');
        }
        if ($permission !== null && !self::can($permission, $user)) {
            throw new HttpError(403, 'Your role is not allowed to do this.');
        }
        return $user;
    }

    public static function roleLabel(string $role): string
    {
        return self::ROLES[$role] ?? ucfirst($role);
    }
}
