<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\AppointmentRepository;
use App\Repositories\DoseLogRepository;
use App\Repositories\DosePlanRepository;
use App\Repositories\InventoryRepository;
use App\Repositories\MedicationRepository;
use App\Repositories\NotificationRepository;
use App\Repositories\PrescriptionRepository;
use App\Repositories\PushSubscriptionRepository;
use App\Repositories\SettingsRepository;
use App\Repositories\ShortcutTokenRepository;
use App\Repositories\SupplyRepository;
use App\Support\App;
use App\Support\Database;

/**
 * Wires NotificationService for controllers and cron.
 */
final class NotificationFactory
{
    public static function make(?Database $db = null, ?PushGateway $gateway = null, ?string $utcNow = null): NotificationService
    {
        $db ??= App::db();
        if ($gateway === null) {
            $config = App::config();
            $gateway = new WebPushGateway(
                (string) $config->get('push.vapid_public', ''),
                (string) $config->get('push.vapid_private', ''),
                (string) $config->get('push.vapid_subject', ''),
            );
        }
        $medications = new MedicationRepository($db);
        $plans = new DosePlanRepository($db);
        $settings = new SettingsRepository($db);
        $inventory = new InventoryRepository($db);

        return new NotificationService(
            new DoseService($medications, $plans, new DoseLogRepository($db), $settings, $utcNow, $inventory),
            new SupplyService($medications, $plans, $inventory, new SupplyRepository($db), new PrescriptionRepository($db), $settings, $utcNow),
            $settings,
            new NotificationRepository($db),
            new PushSubscriptionRepository($db),
            new AppointmentRepository($db),
            new ShortcutTokenRepository($db),
            $gateway,
            $utcNow,
        );
    }
}
