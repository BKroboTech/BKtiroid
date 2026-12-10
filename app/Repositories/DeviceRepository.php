<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Support\Database;

final class DeviceRepository
{
    public function __construct(private Database $db)
    {
    }

    public function create(int $userId, string $selector, string $tokenHash, string $name): int
    {
        $now = Database::now();
        $this->db->execute(
            'INSERT INTO devices (user_id, selector, token_hash, name, last_seen_at, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$userId, $selector, $tokenHash, $name, $now, $now, $now]
        );

        return $this->db->lastInsertId();
    }

    /** @return array<string, mixed>|null active (not revoked) device */
    public function findActiveBySelector(string $selector): ?array
    {
        return $this->db->first(
            'SELECT * FROM devices WHERE selector = ? AND revoked_at IS NULL',
            [$selector]
        );
    }

    public function touch(int $id): void
    {
        $now = Database::now();
        $this->db->execute('UPDATE devices SET last_seen_at = ?, updated_at = ? WHERE id = ?', [$now, $now, $id]);
    }

    public function revoke(int $id): void
    {
        $now = Database::now();
        $this->db->execute('UPDATE devices SET revoked_at = ?, updated_at = ? WHERE id = ?', [$now, $now, $id]);
    }

    /** @return list<array<string, mixed>> */
    public function activeForUser(int $userId): array
    {
        return $this->db->all(
            'SELECT id, name, last_seen_at, created_at FROM devices
             WHERE user_id = ? AND revoked_at IS NULL ORDER BY last_seen_at DESC',
            [$userId]
        );
    }

    /** Forgets one of the user's devices. */
    public function revokeForUser(int $userId, int $id): bool
    {
        $now = Database::now();

        return $this->db->execute(
            'UPDATE devices SET revoked_at = ?, updated_at = ? WHERE id = ? AND user_id = ? AND revoked_at IS NULL',
            [$now, $now, $id, $userId]
        ) > 0;
    }

    /** Forgets every device of the user except one (e.g. after a password change). */
    public function revokeOthers(int $userId, ?int $exceptId): int
    {
        $now = Database::now();

        return $this->db->execute(
            'UPDATE devices SET revoked_at = ?, updated_at = ? WHERE user_id = ? AND revoked_at IS NULL AND id <> ?',
            [$now, $now, $userId, $exceptId ?? 0]
        );
    }
}
