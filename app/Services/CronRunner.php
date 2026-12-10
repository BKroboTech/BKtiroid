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
 * notices. A lock file prevents overlapping runs.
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
            }

            return 'ok sent=' . $sent . ' delivered=' . $delivered;
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }
}
