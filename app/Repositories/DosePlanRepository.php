<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Services\DosePlan;
use App\Support\Database;

/**
 * Dose plans with an effective date (SPEC §7, F22).
 */
final class DosePlanRepository
{
    public function __construct(private Database $db)
    {
    }

    public function effectiveOn(int $userId, string $date): ?DosePlan
    {
        $row = $this->db->first(
            'SELECT * FROM dose_plans WHERE user_id = ? AND effective_from <= ? ORDER BY effective_from DESC LIMIT 1',
            [$userId, $date]
        );

        return $row === null ? null : DosePlan::fromRow($row);
    }

    /** @return list<DosePlan> oldest first */
    public function all(int $userId): array
    {
        return array_map(
            static fn (array $row): DosePlan => DosePlan::fromRow($row),
            $this->db->all('SELECT * FROM dose_plans WHERE user_id = ? ORDER BY effective_from', [$userId])
        );
    }

    /** Saves a plan; a plan that starts the same day is replaced. */
    public function save(int $userId, DosePlan $plan): void
    {
        $now = Database::now();
        $this->db->execute(
            'INSERT INTO dose_plans (user_id, medication_id, effective_from, plan_type, plan, note, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE medication_id = VALUES(medication_id), plan_type = VALUES(plan_type),
               plan = VALUES(plan), note = VALUES(note), updated_at = VALUES(updated_at)',
            [$userId, $plan->medicationId, $plan->effectiveFrom, $plan->type, $plan->toJson(), $plan->note, $now, $now]
        );
    }
}
