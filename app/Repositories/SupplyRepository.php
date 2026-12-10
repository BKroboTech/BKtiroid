<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Support\Database;

/**
 * Supplies (F25) and the pharmacy names used for suggestions.
 */
final class SupplyRepository
{
    public function __construct(private Database $db)
    {
    }

    /** @param array{strength_id: int|null, medication_name: string, dose_ug: int, quantity: int, supplied_at: string, pharmacy: string|null, price: string|null, currency: string, note: string|null} $s */
    public function add(int $userId, array $s): int
    {
        $now = Database::now();
        $this->db->execute(
            'INSERT INTO supplies (user_id, strength_id, medication_name, dose_ug, quantity, supplied_at, pharmacy, price, currency, note, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $userId, $s['strength_id'], $s['medication_name'], $s['dose_ug'], $s['quantity'], $s['supplied_at'],
                $s['pharmacy'], $s['price'], $s['currency'], $s['note'], $now, $now,
            ]
        );
        $id = $this->db->lastInsertId();
        if ($s['pharmacy'] !== null) {
            $this->db->execute(
                'INSERT INTO pharmacies (user_id, name, last_used_at, created_at, updated_at) VALUES (?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE last_used_at = VALUES(last_used_at), updated_at = VALUES(updated_at)',
                [$userId, $s['pharmacy'], $now, $now, $now]
            );
        }

        return $id;
    }

    /** @return list<array<string, mixed>> newest first */
    public function recent(int $userId, int $limit = 20): array
    {
        return $this->db->all(
            'SELECT * FROM supplies WHERE user_id = ? ORDER BY supplied_at DESC, id DESC LIMIT ' . max(1, $limit),
            [$userId]
        );
    }

    /** @return array<string, mixed>|null */
    public function find(int $userId, int $id): ?array
    {
        return $this->db->first('SELECT * FROM supplies WHERE id = ? AND user_id = ?', [$id, $userId]);
    }

    public function delete(int $userId, int $id): bool
    {
        return $this->db->execute('DELETE FROM supplies WHERE id = ? AND user_id = ?', [$id, $userId]) > 0;
    }

    /** @return list<int> strength ids that have at least one supply */
    public function suppliedStrengthIds(int $userId): array
    {
        $rows = $this->db->all('SELECT DISTINCT strength_id FROM supplies WHERE user_id = ? AND strength_id IS NOT NULL', [$userId]);

        return array_map(static fn (array $r): int => (int) $r['strength_id'], $rows);
    }

    /** @return list<string> pharmacy names, most recently used first */
    public function pharmacies(int $userId, int $limit = 30): array
    {
        $rows = $this->db->all(
            'SELECT name FROM pharmacies WHERE user_id = ? ORDER BY last_used_at DESC, id DESC LIMIT ' . max(1, $limit),
            [$userId]
        );

        return array_map(static fn (array $r): string => (string) $r['name'], $rows);
    }
}
