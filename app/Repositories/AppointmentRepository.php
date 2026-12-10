<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Support\Database;

/**
 * Next lab test and doctor appointments (F09). Dates and times are local.
 */
final class AppointmentRepository
{
    public function __construct(private Database $db)
    {
    }

    public function add(int $userId, string $kind, string $localDate, ?string $localTime, ?string $note): int
    {
        $now = Database::now();
        $this->db->execute(
            'INSERT INTO appointments (user_id, kind, local_date, local_time, note, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$userId, $kind, $localDate, $localTime, $note, $now, $now]
        );

        return $this->db->lastInsertId();
    }

    /** @return list<array<string, mixed>> from $fromDate on, soonest first */
    public function upcoming(int $userId, string $fromDate): array
    {
        return $this->db->all(
            'SELECT * FROM appointments WHERE user_id = ? AND local_date >= ? ORDER BY local_date, local_time IS NOT NULL, local_time, id',
            [$userId, $fromDate]
        );
    }

    /** @return list<array<string, mixed>> before $beforeDate, latest first */
    public function past(int $userId, string $beforeDate, int $limit = 10): array
    {
        return $this->db->all(
            'SELECT * FROM appointments WHERE user_id = ? AND local_date < ? ORDER BY local_date DESC, local_time DESC, id DESC LIMIT ' . max(1, $limit),
            [$userId, $beforeDate]
        );
    }

    /** @return list<array<string, mixed>> on any of the given dates */
    public function onDates(int $userId, array $dates): array
    {
        if ($dates === []) {
            return [];
        }
        $in = implode(',', array_fill(0, count($dates), '?'));

        return $this->db->all("SELECT * FROM appointments WHERE user_id = ? AND local_date IN ($in) ORDER BY local_date, local_time, id", [$userId, ...$dates]);
    }

    public function delete(int $userId, int $id): bool
    {
        return $this->db->execute('DELETE FROM appointments WHERE id = ? AND user_id = ?', [$id, $userId]) > 0;
    }
}
