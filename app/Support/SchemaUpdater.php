<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Applies pending migrations after an update (SPEC §12.3). A marker file in
 * storage/cache remembers the newest applied migration, so a normal request only
 * lists the migration folder. Before an update's migrations run, each user gets a
 * safety backup in storage/backups (F32); a failed backup is logged and does not block.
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
            $migrator = new Migrator($database, $dir);
            if ($migrator->pending() !== [] && $migrator->applied() !== []) {
                self::backupBeforeUpdate($database);
            }
            $applied = $migrator->migrate();
            if ($applied !== []) {
                Logger::info('Database updated: ' . implode(', ', $applied));
            }
            file_put_contents($marker, $latest);
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    private static function backupBeforeUpdate(Database $db): void
    {
        try {
            $backups = new \App\Services\BackupService($db, new \App\Services\AttachmentStore());
            foreach ($db->all('SELECT * FROM users ORDER BY id') as $user) {
                if ($backups->safety($user, 'update') === null) {
                    Logger::warning('Pre-update backup failed', ['user' => (int) $user['id']]);
                }
            }
        } catch (\Throwable $e) {
            Logger::warning('Pre-update backup failed: ' . $e->getMessage());
        }
    }
}
