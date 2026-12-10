<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Support\Database;

/**
 * Weight entries (F19).
 */
final class WeightRepository
{
    public function __construct(private Database $db)
    {
    }

    public function add(int $userId, string $measuredAtUtc, string $localDate, float $kg, ?string $note): int
    {
        $now = Database::now();
        $this->db->execute(
            'INSERT INTO weights (user_id, measured_at, local_date, kg, note, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$userId, $measuredAtUtc, $localDate, $kg, $note, $now, $now]
        );

        return $this->db->lastInsertId();
    }

    /** @return list<array<string, mixed>> oldest first */
    public function all(int $userId): array
    {
        return $this->db->all('SELECT * FROM weights WHERE user_id = ? ORDER BY measured_at, id', [$userId]);
    }

    public function delete(int $userId, int $id): bool
    {
        return $this->db->execute('DELETE FROM weights WHERE id = ? AND user_id = ?', [$id, $userId]) > 0;
    }
}
