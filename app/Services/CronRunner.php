<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Paths;

/**
 * Single entry for scheduled jobs, run every 15 minutes (SPEC §9.2).
 * Jobs (reminders, snoozes, stock/prescription alerts, share-link expiry,
 * monthly backup) are added from v0.6.0 on. A lock file prevents overlapping runs.
 */
final class CronRunner
{
    public function run(): string
    {
        $lockFile = Paths::storage('cache/cron.lock');
        $handle = @fopen($lockFile, 'c');
        if ($handle === false || !flock($handle, LOCK_EX | LOCK_NB)) {
            return 'busy';
        }
        try {
            // No scheduled jobs yet (v0.1.0).
            return 'ok';
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }
}
