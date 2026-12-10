<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Support\Database;

/**
 * Web push subscriptions, one per browser/device (SPEC §9.1).
 */
final class PushSubscriptionRepository
{
    public function __construct(private Database $db)
    {
    }

    /** Adds or refreshes a subscription; an endpoint belongs to one user only. */
    public function save(int $userId, string $endpoint, string $p256dh, string $auth, string $device): int
    {
        $hash = hash('sha256', $endpoint);
        $now = Database::now();
        $this->db->execute(
            'INSERT INTO push_subscriptions (user_id, endpoint, endpoint_hash, p256dh, auth, device, failures, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, 0, ?, ?)
             ON DUPLICATE KEY UPDATE user_id = VALUES(user_id), p256dh = VALUES(p256dh), auth = VALUES(auth),
               device = VALUES(device), failures = 0, updated_at = VALUES(updated_at)',
            [$userId, $endpoint, $hash, $p256dh, $auth, $device, $now, $now]
        );

        return (int) $this->db->scalar('SELECT id FROM push_subscriptions WHERE endpoint_hash = ?', [$hash]);
    }

    /** @return list<array<string, mixed>> */
    public function forUser(int $userId): array
    {
        return $this->db->all('SELECT * FROM push_subscriptions WHERE user_id = ? ORDER BY created_at, id', [$userId]);
    }

    public function delete(int $userId, int $id): bool
    {
        return $this->db->execute('DELETE FROM push_subscriptions WHERE id = ? AND user_id = ?', [$id, $userId]) > 0;
    }

    public function deleteByEndpoint(int $userId, string $endpoint): bool
    {
        return $this->db->execute(
            'DELETE FROM push_subscriptions WHERE endpoint_hash = ? AND user_id = ?',
            [hash('sha256', $endpoint), $userId]
        ) > 0;
    }

    public function markSuccess(int $id): void
    {
        $now = Database::now();
        $this->db->execute('UPDATE push_subscriptions SET last_success_at = ?, failures = 0, updated_at = ? WHERE id = ?', [$now, $now, $id]);
    }

    public function markFailure(int $id): void
    {
        $this->db->execute('UPDATE push_subscriptions SET failures = failures + 1, updated_at = ? WHERE id = ?', [Database::now(), $id]);
    }
}
