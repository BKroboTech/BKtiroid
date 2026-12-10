<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Support\Database;

/**
 * Medication prescription reports ("ilaç raporu", F26).
 */
final class PrescriptionRepository
{
    public function __construct(private Database $db)
    {
    }

    /** @return array<string, mixed>|null the report that ends last */
    public function current(int $userId): ?array
    {
        return $this->db->first(
            'SELECT * FROM prescriptions WHERE user_id = ? ORDER BY ends_on DESC, id DESC LIMIT 1',
            [$userId]
        );
    }

    /** @return array<string, mixed>|null */
    public function find(int $userId, int $id): ?array
    {
        return $this->db->first('SELECT * FROM prescriptions WHERE id = ? AND user_id = ?', [$id, $userId]);
    }

    public function save(int $userId, ?int $id, string $startsOn, string $endsOn, ?string $number, ?string $note): int
    {
        $now = Database::now();
        if ($id !== null) {
            $this->db->execute(
                'UPDATE prescriptions SET starts_on = ?, ends_on = ?, number = ?, note = ?, updated_at = ? WHERE id = ? AND user_id = ?',
                [$startsOn, $endsOn, $number, $note, $now, $id, $userId]
            );

            return $id;
        }
        $this->db->execute(
            'INSERT INTO prescriptions (user_id, starts_on, ends_on, number, note, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$userId, $startsOn, $endsOn, $number, $note, $now, $now]
        );

        return $this->db->lastInsertId();
    }
}
