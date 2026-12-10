<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\ChangeEventRepository;
use App\Repositories\DosePlanRepository;
use App\Support\Database;

/**
 * Dose and medication change timeline (F23), shared by İlacım and the doctor view.
 */
final class MedicationTimeline
{
    /**
     * Change events, newest first. Plans saved before the timeline existed (v0.2.0) get
     * a start entry built from the earliest plan.
     *
     * @return list<array<string, mixed>>
     */
    public static function events(int $userId, Database $db): array
    {
        $events = (new ChangeEventRepository($db))->all($userId);
        foreach ($events as $ev) {
            if ($ev['type'] === ChangeEventRepository::PLAN && $ev['old'] === null) {
                return $events;
            }
        }
        $plans = (new DosePlanRepository($db))->all($userId);
        if ($plans !== []) {
            $first = $plans[0];
            $events[] = ['type' => ChangeEventRepository::PLAN, 'event_date' => $first->effectiveFrom, 'old' => null, 'new' => $first->summary(), 'note' => $first->note];
        }

        return $events;
    }
}
