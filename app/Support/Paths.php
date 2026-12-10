<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Well-known filesystem locations, relative to the project root.
 */
final class Paths
{
    private static string $root = '';

    public static function setRoot(string $root): void
    {
        self::$root = rtrim($root, '/\\');
    }

    public static function root(string $path = ''): string
    {
        return self::$root . ($path === '' ? '' : '/' . ltrim($path, '/'));
    }

    public static function config(string $path = ''): string
    {
        return self::root('config' . ($path === '' ? '' : '/' . $path));
    }

    public static function storage(string $path = ''): string
    {
        return self::root('storage' . ($path === '' ? '' : '/' . $path));
    }

    public static function configFile(): string
    {
        return self::config('config.php');
    }

    public static function installLock(): string
    {
        return self::config('install.lock');
    }

    public static function isInstalled(): bool
    {
        return is_file(self::installLock()) && is_file(self::configFile());
    }
}
