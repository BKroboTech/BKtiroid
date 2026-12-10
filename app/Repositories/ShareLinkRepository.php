<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Support\Database;

/**
 * Time-limited share links for the read-only doctor view (F29, SPEC §10.4).
 * Only the SHA-256 hash of a token is stored.
 */
final class ShareLinkRepository
{
    public function __construct(private Database $db)
    {
    }

    /** Creates a link; returns the plain token (shown once, in the URL). */
    public function create(int $userId, int $days, string $expiresAtUtc, string $nowUtc): string
    {
        $token = rtrim(strtr(base64_encode(random_bytes(24)), '+/', '-_'), '=');
        $this->db->execute(
            'INSERT INTO share_links (user_id, token_hash, days, expires_at, created_at) VALUES (?, ?, ?, ?, ?)',
            [$userId, hash('sha256', $token), $days, $expiresAtUtc, $nowUtc]
        );

        return $token;
    }

    /** @return array<string, mixed>|null */
    public function findByToken(string $token): ?array
    {
        return $this->db->first('SELECT * FROM share_links WHERE token_hash = ?', [hash('sha256', $token)]);
    }

    /** @return list<array<string, mixed>> links not revoked and not expired, newest first */
    public function active(int $userId, string $nowUtc): array
    {
        return $this->db->all(
            'SELECT * FROM share_links WHERE user_id = ? AND revoked_at IS NULL AND expires_at > ? ORDER BY created_at DESC, id DESC',
            [$userId, $nowUtc]
        );
    }

    public function recordOpen(int $id, string $nowUtc): void
    {
        $this->db->execute('UPDATE share_links SET open_count = open_count + 1, last_opened_at = ? WHERE id = ?', [$nowUtc, $id]);
    }

    public function revoke(int $userId, int $id, string $nowUtc): bool
    {
        return $this->db->execute(
            'UPDATE share_links SET revoked_at = ? WHERE id = ? AND user_id = ? AND revoked_at IS NULL',
            [$nowUtc, $id, $userId]
        ) > 0;
    }

    /** Removes links that ended more than $days ago (cron housekeeping). */
    public function purgeOlderThan(string $beforeUtc): int
    {
        return $this->db->execute(
            'DELETE FROM share_links WHERE (revoked_at IS NOT NULL AND revoked_at < ?) OR expires_at < ?',
            [$beforeUtc, $beforeUtc]
        );
    }
}
