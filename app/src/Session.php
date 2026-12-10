<?php

declare(strict_types=1);

namespace App;

/** PHP session with hardened cookie settings and an idle timeout. */
final class Session
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_name('cm_session');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => Http::isHttps(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();

        $now = time();
        $idleLimit = Config::sessionIdleMinutes() * 60;
        if (isset($_SESSION['last_seen'], $_SESSION['user_id']) && $now - (int) $_SESSION['last_seen'] > $idleLimit) {
            $_SESSION = [];
            session_regenerate_id(true);
            $_SESSION['flash'] = 'Your session expired. Please sign in again.';
        }
        $_SESSION['last_seen'] = $now;
    }

    /**
     * Ends write access for this request so parallel API calls from the
     * same browser are not serialized by PHP's session lock.
     */
    public static function release(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
    }

    public static function flash(?string $message = null): ?string
    {
        if ($message !== null) {
            $_SESSION['flash'] = $message;
            return null;
        }
        $value = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        return $value;
    }
}
