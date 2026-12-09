<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Applies pending migrations after an update (SPEC §12.3). A marker file in
 * storage/cache remembers the newest applied migration, so a normal request only
 * lists the migration folder. The automatic pre-update backup arrives with F32 (v0.8.0).
 */
final class SchemaUpdater
{
    public static function ensureCurrent(Database|callable $db): void
    {
        $dir = Paths::root('database/migrations');
        $files = glob($dir . '/*.sql') ?: [];
        if ($files === []) {
            return;
        }
        sort($files, SORT_STRING);
        $latest = basename((string) end($files), '.sql');
        $marker = Paths::storage('cache/schema.version');
        if (is_file($marker) && trim((string) file_get_contents($marker)) === $latest) {
            return;
        }

        $lock = fopen(Paths::storage('cache/schema.lock'), 'c');
        if ($lock === false || !flock($lock, LOCK_EX)) {
            return;
        }
        try {
            $database = $db instanceof Database ? $db : $db();
            $applied = (new Migrator($database, $dir))->migrate();
            if ($applied !== []) {
                Logger::info('Database updated: ' . implode(', ', $applied));
            }
            file_put_contents($marker, $latest);
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }
}
