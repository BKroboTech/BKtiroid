<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Support\Database;

/**
 * The user's lab tests: catalog tests (code) and custom tests (name) (F16).
 */
final class LabTestRepository
{
    public function __construct(private Database $db)
    {
    }

    /**
     * Adds catalog tests the user does not have yet (new catalog entries after an update).
     *
     * @param list<array{code: string, unit: string}> $catalog
     */
    public function ensureCatalog(int $userId, array $catalog): void
    {
        $have = array_flip(array_map(
            static fn (array $r): string => (string) $r['code'],
            $this->db->all('SELECT code FROM lab_tests WHERE user_id = ? AND code IS NOT NULL', [$userId])
        ));
        $now = Database::now();
        foreach ($catalog as $i => $t) {
            if (!isset($have[$t['code']])) {
                $this->db->execute(
                    'INSERT INTO lab_tests (user_id, code, unit, visible, sort_order, created_at, updated_at) VALUES (?, ?, ?, 1, ?, ?, ?)',
                    [$userId, $t['code'], $t['unit'], $i, $now, $now]
                );
            }
        }
    }

    /** @return list<array<string, mixed>> */
    public function all(int $userId): array
    {
        return $this->db->all('SELECT * FROM lab_tests WHERE user_id = ? ORDER BY sort_order, id', [$userId]);
    }

    /** @return array<string, mixed>|null */
    public function find(int $userId, int $id): ?array
    {
        return $this->db->first('SELECT * FROM lab_tests WHERE id = ? AND user_id = ?', [$id, $userId]);
    }

    public function addCustom(int $userId, string $name, string $unit, ?float $low, ?float $high): int
    {
        $now = Database::now();
        $order = (int) $this->db->scalar('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM lab_tests WHERE user_id = ?', [$userId]);
        $this->db->execute(
            'INSERT INTO lab_tests (user_id, name, unit, ref_low, ref_high, visible, sort_order, created_at, updated_at) VALUES (?, ?, ?, ?, ?, 1, ?, ?, ?)',
            [$userId, $name, $unit, $low, $high, max(100, $order), $now, $now]
        );

        return $this->db->lastInsertId();
    }

    public function setVisible(int $userId, int $id, bool $visible): void
    {
        $this->db->execute(
            'UPDATE lab_tests SET visible = ?, updated_at = ? WHERE id = ? AND user_id = ?',
            [$visible ? 1 : 0, Database::now(), $id, $userId]
        );
    }

    /** Remembers the last reference range entered (in the test's preferred unit) as the next suggestion. */
    public function rememberRange(int $userId, int $id, ?float $low, ?float $high): void
    {
        $this->db->execute(
            'UPDATE lab_tests SET ref_low = ?, ref_high = ?, updated_at = ? WHERE id = ? AND user_id = ?',
            [$low, $high, Database::now(), $id, $userId]
        );
    }

    public function delete(int $userId, int $id): bool
    {
        return $this->db->execute('DELETE FROM lab_tests WHERE id = ? AND user_id = ? AND code IS NULL', [$id, $userId]) > 0;
    }
}
