<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Support\Database;

/**
 * Dose plans with an effective date (SPEC §7). v0.2.0 writes "daily" plans only;
 * weekly and alternate plans arrive with F22.
 */
final class DosePlanRepository
{
    public function __construct(private Database $db)
    {
    }

    /** @return array<string, mixed>|null the plan in effect on $date, with "data" decoded */
    public function effectiveOn(int $userId, string $date): ?array
    {
        $row = $this->db->first(
            'SELECT * FROM dose_plans WHERE user_id = ? AND effective_from <= ? ORDER BY effective_from DESC LIMIT 1',
            [$userId, $date]
        );

        return $row === null ? null : self::decode($row);
    }

    /** @return list<array{effective_from: string, target_ug: int}> all plans, oldest first */
    public function targets(int $userId): array
    {
        $out = [];
        foreach ($this->db->all('SELECT * FROM dose_plans WHERE user_id = ? ORDER BY effective_from', [$userId]) as $row) {
            $out[] = ['effective_from' => (string) $row['effective_from'], 'target_ug' => (int) self::decode($row)['data']['target_ug']];
        }

        return $out;
    }

    /**
     * Saves a daily plan from $date on (replaces a plan that starts the same day).
     *
     * @param list<array{strength_id: int, ug: int, qty: int}> $tablets
     */
    public function saveDaily(int $userId, int $medicationId, string $effectiveFrom, array $tablets): void
    {
        $target = 0;
        foreach ($tablets as $t) {
            $target += $t['ug'] * $t['qty'];
        }
        $json = json_encode(['target_ug' => $target, 'tablets' => $tablets], JSON_THROW_ON_ERROR);
        $now = Database::now();
        $this->db->execute(
            'INSERT INTO dose_plans (user_id, medication_id, effective_from, plan_type, plan, created_at, updated_at)
             VALUES (?, ?, ?, \'daily\', ?, ?, ?)
             ON DUPLICATE KEY UPDATE medication_id = VALUES(medication_id), plan_type = VALUES(plan_type),
               plan = VALUES(plan), updated_at = VALUES(updated_at)',
            [$userId, $medicationId, $effectiveFrom, $json, $now, $now]
        );
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private static function decode(array $row): array
    {
        $data = json_decode((string) $row['plan'], true);
        $tablets = [];
        foreach ((array) ($data['tablets'] ?? []) as $t) {
            $tablets[] = ['strength_id' => (int) ($t['strength_id'] ?? 0), 'ug' => (int) ($t['ug'] ?? 0), 'qty' => (int) ($t['qty'] ?? 0)];
        }
        $row['data'] = ['target_ug' => (int) ($data['target_ug'] ?? 0), 'tablets' => $tablets];

        return $row;
    }
}
