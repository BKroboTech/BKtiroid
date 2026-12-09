<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Support\Database;

/**
 * Tablets left per strength and the warning limit (F24, SPEC §8.8–8.9).
 */
final class InventoryRepository
{
    public const DEFAULT_WARN_LIMIT = 10;

    public function __construct(private Database $db)
    {
    }

    /** @return array<int, array<string, mixed>> strength id => row */
    public function forUser(int $userId): array
    {
        $out = [];
        foreach ($this->db->all('SELECT * FROM inventory WHERE user_id = ?', [$userId]) as $row) {
            $out[(int) $row['strength_id']] = $row;
        }

        return $out;
    }

    /** @return array<string, mixed>|null */
    public function find(int $userId, int $strengthId): ?array
    {
        return $this->db->first('SELECT * FROM inventory WHERE user_id = ? AND strength_id = ?', [$userId, $strengthId]);
    }

    /** Adds $delta tablets (negative to take out); creates the row when missing. */
    public function adjust(int $userId, int $strengthId, int $delta): void
    {
        if ($delta === 0) {
            return;
        }
        $now = Database::now();
        $this->db->execute(
            'INSERT INTO inventory (user_id, strength_id, `count`, warn_limit, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE `count` = `count` + VALUES(`count`), updated_at = VALUES(updated_at)',
            [$userId, $strengthId, $delta, self::DEFAULT_WARN_LIMIT, $now, $now]
        );
    }

    /** Sets the counted stock and the warning limit ("Stoğu düzelt"). */
    public function set(int $userId, int $strengthId, int $count, int $warnLimit): void
    {
        $now = Database::now();
        $this->db->execute(
            'INSERT INTO inventory (user_id, strength_id, `count`, warn_limit, counted_at, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE `count` = VALUES(`count`), warn_limit = VALUES(warn_limit), counted_at = VALUES(counted_at), updated_at = VALUES(updated_at)',
            [$userId, $strengthId, $count, $warnLimit, $now, $now, $now]
        );
    }
}
