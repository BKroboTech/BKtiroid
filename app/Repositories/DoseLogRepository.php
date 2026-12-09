<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Support\Database;

/**
 * Dose log entries (F01, F04). One row = quantity × one tablet strength.
 */
final class DoseLogRepository
{
    public function __construct(private Database $db)
    {
    }

    public function add(int $userId, ?int $medicationId, ?int $strengthId, int $doseUg, int $quantity, string $localDate, string $takenAtUtc, string $source): int
    {
        $now = Database::now();
        $this->db->execute(
            'INSERT INTO dose_logs (user_id, medication_id, strength_id, dose_ug, quantity, local_date, taken_at, source, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$userId, $medicationId, $strengthId, $doseUg, $quantity, $localDate, $takenAtUtc, $source, $now, $now]
        );

        return $this->db->lastInsertId();
    }

    /** @return list<array<string, mixed>> entries of one day, in the order they were taken */
    public function forDate(int $userId, string $localDate): array
    {
        return $this->db->all(
            'SELECT * FROM dose_logs WHERE user_id = ? AND local_date = ? ORDER BY taken_at, id',
            [$userId, $localDate]
        );
    }

    /** @return array<string, mixed>|null */
    public function find(int $userId, int $id): ?array
    {
        return $this->db->first('SELECT * FROM dose_logs WHERE id = ? AND user_id = ?', [$id, $userId]);
    }

    /** @return array<string, mixed>|null the most recently added entry of the day */
    public function lastAdded(int $userId, string $localDate): ?array
    {
        return $this->db->first(
            'SELECT * FROM dose_logs WHERE user_id = ? AND local_date = ? ORDER BY created_at DESC, id DESC LIMIT 1',
            [$userId, $localDate]
        );
    }

    public function delete(int $userId, int $id): bool
    {
        return $this->db->execute('DELETE FROM dose_logs WHERE id = ? AND user_id = ?', [$id, $userId]) > 0;
    }

    public function updateTakenAt(int $userId, int $id, string $takenAtUtc): void
    {
        $this->db->execute(
            'UPDATE dose_logs SET taken_at = ?, source = \'edit\', updated_at = ? WHERE id = ? AND user_id = ?',
            [$takenAtUtc, Database::now(), $id, $userId]
        );
    }

    /** @return array<string, int> local date => total µg, for dates in [$from, $to] */
    public function totalsByDate(int $userId, string $from, string $to): array
    {
        $rows = $this->db->all(
            'SELECT local_date, SUM(dose_ug * quantity) AS total FROM dose_logs
             WHERE user_id = ? AND local_date BETWEEN ? AND ? GROUP BY local_date',
            [$userId, $from, $to]
        );
        $out = [];
        foreach ($rows as $row) {
            $out[(string) $row['local_date']] = (int) $row['total'];
        }

        return $out;
    }
}
