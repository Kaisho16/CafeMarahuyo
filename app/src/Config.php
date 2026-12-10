<?php

declare(strict_types=1);

namespace App;

/** Reads settings from environment variables (set by docker-compose / .env). */
final class Config
{
    public static function env(string $key, ?string $default = null): ?string
    {
        $value = getenv($key);
        return ($value === false || $value === '') ? $default : $value;
    }

    public static function debug(): bool
    {
        return filter_var(self::env('APP_DEBUG', 'false'), FILTER_VALIDATE_BOOL);
    }

    public static function appName(): string
    {
        return self::env('APP_NAME', 'Cafe Marahuyo Inventory');
    }

    /** Minutes of inactivity before a session expires. */
    public static function sessionIdleMinutes(): int
    {
        return max(5, (int) self::env('SESSION_IDLE_MINUTES', '120'));
    }

    /** @return array{host:string,port:int,name:string,user:string,password:string,encrypt:bool,trustCert:bool} */
    public static function database(): array
    {
        return [
            'host' => self::env('DB_HOST', 'db'),
            'port' => (int) self::env('DB_PORT', '1433'),
            'name' => self::env('DB_NAME', 'CafeMarahuyoInventory'),
            'user' => self::env('DB_USER', 'cafe_app'),
            'password' => self::env('DB_PASSWORD', ''),
            'encrypt' => filter_var(self::env('DB_ENCRYPT', 'true'), FILTER_VALIDATE_BOOL),
            'trustCert' => filter_var(self::env('DB_TRUST_SERVER_CERTIFICATE', 'true'), FILTER_VALIDATE_BOOL),
        ];
    }
}
