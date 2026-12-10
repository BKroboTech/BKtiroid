<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\UserRepository;
use App\Support\App;
use App\Support\Logger;
use App\Support\Paths;
use Throwable;

/**
 * Single entry for scheduled jobs, run every 15 minutes (SPEC §9.2).
 * v0.6.0: reminders, snoozes, breakfast timer, stock/prescription and appointment
 * notices. v0.7.0: old share links are purged (expired links stop working at once).
 * v0.8.0: monthly e-mail backup (F31). A lock file prevents overlapping runs.
 */
final class CronRunner
{
    public function __construct(private ?NotificationService $notifications = null)
    {
    }

    public function run(): string
    {
        $lockFile = Paths::storage('cache/cron.lock');
        $handle = @fopen($lockFile, 'c');
        if ($handle === false || !flock($handle, LOCK_EX | LOCK_NB)) {
            return 'busy';
        }
        try {
            $users = new UserRepository(App::db());
            $service = $this->notifications ?? NotificationFactory::make();
            $sent = 0;
            $delivered = 0;
            $backups = 0;
            $monthly = MonthlyBackup::make();
            foreach ($users->ids() as $id) {
                $user = $users->find($id);
                if ($user === null) {
                    continue;
                }
                try {
                    $r = $service->run($user);
                    $sent += $r['sent'];
                    $delivered += $r['delivered'];
                } catch (Throwable $e) {
                    Logger::error('Cron user run failed', ['user' => $id, 'error' => $e->getMessage()]);
                }
                try {
                    $backups += $monthly->run($user) === 'sent' ? 1 : 0;
                } catch (Throwable $e) {
                    Logger::error('Cron monthly backup failed', ['user' => $id, 'error' => $e->getMessage()]);
                }
            }

            // Share links that ended more than 90 days ago are removed (SPEC §9.2).
            $purged = (new \App\Repositories\ShareLinkRepository(App::db()))->purgeOlderThan(gmdate('Y-m-d H:i:s', time() - 90 * 86400));

            return 'ok sent=' . $sent . ' delivered=' . $delivered . ' links_purged=' . $purged . ' backups=' . $backups;
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }
}
