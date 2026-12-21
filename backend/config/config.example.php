<?php
declare(strict_types=1);

// Copy to config.php and set your local XAMPP database settings there.
// Environment variables override these defaults. Never commit config.php.
class Config
{
    public static function DB_HOST(): string { return self::env('DB_HOST', '127.0.0.1'); }
    public static function DB_PORT(): string { return self::env('DB_PORT', '3306'); }
    public static function DB_NAME(): string { return self::env('DB_NAME', 'pitstop_os'); }
    public static function DB_USER(): string { return self::env('DB_USER', 'root'); }
    public static function DB_PASSWORD(): string { return self::env('DB_PASSWORD', ''); }
    // Set a random secret of at least 32 bytes in your ignored config.php or environment.
    public static function JWT_SECRET(): string { return self::env('JWT_SECRET', ''); }
    public static function JWT_EXPIRATION(): int { return (int) self::env('JWT_EXPIRATION', '3600'); }

    private static function env(string $name, string $default): string
    {
        $value = getenv($name);
        return $value === false ? $default : $value;
    }
}
