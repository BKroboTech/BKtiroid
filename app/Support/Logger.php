<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Minimal file logger. Writes to storage/logs/app-YYYY-MM-DD.log.
 * Never pass personal health data to it (SPEC §10.1).
 */
final class Logger
{
    public static function error(string $message, array $context = []): void
    {
        self::write('ERROR', $message, $context);
    }

    public static function warning(string $message, array $context = []): void
    {
        self::write('WARNING', $message, $context);
    }

    public static function info(string $message, array $context = []): void
    {
        self::write('INFO', $message, $context);
    }

    /**
     * Removes values that may be personal from error texts: e-mail addresses and the
     * values MySQL quotes in constraint errors ("Duplicate entry '…'").
     */
    public static function redact(string $text): string
    {
        $text = (string) preg_replace('/[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}/', '[email]', $text);

        return (string) preg_replace("/(Duplicate entry|Incorrect \w+ value:?) '[^']*'/i", "$1 '[value]'", $text);
    }

    private static function write(string $level, string $message, array $context): void
    {
        $message = self::redact($message);
        $context = json_decode(self::redact((string) json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)), true) ?? [];
        $dir = Paths::storage('logs');
        if (!is_dir($dir) || !is_writable($dir)) {
            error_log("[BKtiroid] {$level}: {$message}");

            return;
        }
        $line = sprintf(
            "[%s] %s: %s%s\n",
            gmdate('Y-m-d\TH:i:s\Z'),
            $level,
            str_replace(["\r", "\n"], ' ', $message),
            $context === [] ? '' : ' ' . json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        );
        @file_put_contents($dir . '/app-' . gmdate('Y-m-d') . '.log', $line, FILE_APPEND | LOCK_EX);
    }
}
