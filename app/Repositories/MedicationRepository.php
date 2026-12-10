<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Support\Database;

/**
 * The user's medication and its tablet strengths (F20, F21).
 */
final class MedicationRepository
{
    public function __construct(private Database $db)
    {
    }

    /** @return array<string, mixed>|null the medication currently in use */
    public function active(int $userId): ?array
    {
        return $this->db->first(
            'SELECT * FROM medications WHERE user_id = ? AND ended_on IS NULL ORDER BY id DESC LIMIT 1',
            [$userId]
        );
    }

    /** @return array<string, mixed>|null */
    public function find(int $userId, int $id): ?array
    {
        return $this->db->first('SELECT * FROM medications WHERE id = ? AND user_id = ?', [$id, $userId]);
    }

    /** @return list<array<string, mixed>> oldest first */
    public function history(int $userId): array
    {
        return $this->db->all('SELECT * FROM medications WHERE user_id = ? ORDER BY started_on, id', [$userId]);
    }

    /**
     * Starts a new medication and ends the previous one (brand change keeps history).
     *
     * @param list<int> $strengths
     */
    public function start(int $userId, ?string $catalogId, string $name, ?string $ingredient, string $startedOn, array $strengths): int
    {
        $now = Database::now();
        $pdo = $this->db->pdo();
        $pdo->beginTransaction();
        try {
            $this->db->execute(
                'UPDATE medications SET ended_on = ?, updated_at = ? WHERE user_id = ? AND ended_on IS NULL',
                [$startedOn, $now, $userId]
            );
            $this->db->execute(
                'INSERT INTO medications (user_id, catalog_id, name, ingredient, started_on, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?)',
                [$userId, $catalogId, $name, $ingredient, $startedOn, $now, $now]
            );
            $id = $this->db->lastInsertId();
            foreach ($strengths as $ug) {
                $this->addStrength($id, $ug, $catalogId === null);
            }
            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }

        return $id;
    }

    /** Adds a strength (ignored when it already exists); returns its id. */
    public function addStrength(int $medicationId, int $ug, bool $custom, bool $enabled = false): int
    {
        $existing = $this->db->scalar(
            'SELECT id FROM medication_strengths WHERE medication_id = ? AND strength_ug = ?',
            [$medicationId, $ug]
        );
        if ($existing !== null) {
            return (int) $existing;
        }
        $now = Database::now();
        $this->db->execute(
            'INSERT INTO medication_strengths (medication_id, strength_ug, enabled, is_custom, sort_order, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$medicationId, $ug, $enabled ? 1 : 0, $custom ? 1 : 0, $ug, $now, $now]
        );

        return $this->db->lastInsertId();
    }

    /** @return list<array<string, mixed>> ordered by strength */
    public function strengths(int $medicationId, bool $enabledOnly = false): array
    {
        return $this->db->all(
            'SELECT * FROM medication_strengths WHERE medication_id = ?' . ($enabledOnly ? ' AND enabled = 1' : '')
            . ' ORDER BY sort_order, strength_ug',
            [$medicationId]
        );
    }

    /** @return array<string, mixed>|null a strength that belongs to the user's medications */
    public function findStrength(int $userId, int $strengthId): ?array
    {
        return $this->db->first(
            'SELECT s.*, m.user_id, m.name AS medication_name FROM medication_strengths s
             JOIN medications m ON m.id = s.medication_id
             WHERE s.id = ? AND m.user_id = ?',
            [$strengthId, $userId]
        );
    }

    public function setEnabled(int $strengthId, bool $enabled): void
    {
        $this->db->execute(
            'UPDATE medication_strengths SET enabled = ?, updated_at = ? WHERE id = ?',
            [$enabled ? 1 : 0, Database::now(), $strengthId]
        );
    }
}
