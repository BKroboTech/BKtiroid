<?php

declare(strict_types=1);

namespace Installer;

use App\Support\Paths;
use App\Support\Request;

/**
 * Step 1 — environment check (SPEC §12.1).
 * "fail" blocks the installation; "warn" means a later feature will be unavailable.
 */
final class Requirements
{
    public const OK = 'ok';
    public const WARN = 'warn';
    public const FAIL = 'fail';

    /** @return list<array{key: string, status: string, detail: string}> */
    public static function check(Request $request): array
    {
        $checks = [];
        $checks[] = [
            'key' => 'php',
            'status' => version_compare(PHP_VERSION, '8.2.0', '>=') ? self::OK : self::FAIL,
            'detail' => PHP_VERSION,
        ];
        foreach (['pdo_mysql', 'openssl', 'mbstring', 'json', 'session'] as $ext) {
            $checks[] = ['key' => 'ext_' . $ext, 'status' => extension_loaded($ext) ? self::OK : self::FAIL, 'detail' => $ext];
        }
        foreach (['curl', 'gmp', 'zip'] as $ext) {
            $checks[] = ['key' => 'ext_' . $ext, 'status' => extension_loaded($ext) ? self::OK : self::WARN, 'detail' => $ext];
        }
        $image = extension_loaded('gd') || extension_loaded('imagick');
        $checks[] = ['key' => 'ext_image', 'status' => $image ? self::OK : self::WARN, 'detail' => 'gd / imagick'];
        $checks[] = [
            'key' => 'argon2id',
            'status' => defined('PASSWORD_ARGON2ID') ? self::OK : self::WARN,
            'detail' => defined('PASSWORD_ARGON2ID') ? 'Argon2id' : 'bcrypt',
        ];
        $checks[] = ['key' => 'storage_writable', 'status' => self::writableTree(Paths::storage()) ? self::OK : self::FAIL, 'detail' => 'storage/'];
        $checks[] = ['key' => 'config_writable', 'status' => is_writable(Paths::config()) ? self::OK : self::FAIL, 'detail' => 'config/'];
        $checks[] = ['key' => 'https', 'status' => $request->isHttps() ? self::OK : self::WARN, 'detail' => $request->isHttps() ? 'HTTPS' : 'HTTP'];

        return $checks;
    }

    /** @param list<array{key: string, status: string, detail: string}> $checks */
    public static function passes(array $checks): bool
    {
        foreach ($checks as $check) {
            if ($check['status'] === self::FAIL) {
                return false;
            }
        }

        return true;
    }

    private static function writableTree(string $dir): bool
    {
        if (!is_dir($dir) || !is_writable($dir)) {
            return false;
        }
        foreach (['uploads', 'backups', 'logs', 'cache'] as $sub) {
            $path = $dir . '/' . $sub;
            if (!is_dir($path) && !@mkdir($path, 0750, true)) {
                return false;
            }
            if (!is_writable($path)) {
                return false;
            }
        }

        return true;
    }
}
