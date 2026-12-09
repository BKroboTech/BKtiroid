<?php

declare(strict_types=1);

namespace Installer;

use RuntimeException;

/**
 * Writes config/config.php atomically (temp file + rename).
 */
final class ConfigWriter
{
    /** @param array<string, mixed> $config */
    public static function render(array $config): string
    {
        return "<?php\n\n"
            . "// BKtiroid configuration — written by the installer on " . gmdate('Y-m-d H:i:s') . " UTC.\n"
            . "// Contains secrets: never commit, share or overwrite this file.\n\n"
            . "declare(strict_types=1);\n\n"
            . 'return ' . var_export($config, true) . ";\n";
    }

    /** @param array<string, mixed> $config */
    public static function write(string $file, array $config): void
    {
        $tmp = $file . '.' . bin2hex(random_bytes(4)) . '.tmp';
        if (@file_put_contents($tmp, self::render($config), LOCK_EX) === false) {
            throw new RuntimeException('Cannot write ' . basename($file));
        }
        @chmod($tmp, 0640);
        if (!@rename($tmp, $file)) {
            @unlink($tmp);
            throw new RuntimeException('Cannot move ' . basename($file) . ' into place');
        }
    }
}
