<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Support\Database;

/**
 * Tokens for the iPhone Shortcuts status URL (SPEC §9.3). Only the SHA-256 hash is stored.
 */
final class ShortcutTokenRepository
{
    public function __construct(private Database $db)
    {
    }

    /** Revokes the old token and stores a new one; returns the plain token (shown once). */
    public function regenerate(int $userId): string
    {
        $token = bin2hex(random_bytes(24));
        $now = Database::now();
        $this->db->execute('UPDATE shortcut_tokens SET revoked_at = ? WHERE user_id = ? AND revoked_at IS NULL', [$now, $userId]);
        $this->db->execute(
            'INSERT INTO shortcut_tokens (user_id, token_hash, created_at) VALUES (?, ?, ?)',
            [$userId, hash('sha256', $token), $now]
        );

        return $token;
    }

    /** @return array<string, mixed>|null the active token row */
    public function active(int $userId): ?array
    {
        return $this->db->first('SELECT * FROM shortcut_tokens WHERE user_id = ? AND revoked_at IS NULL ORDER BY id DESC LIMIT 1', [$userId]);
    }

    /** User id for a valid token, or null. Updates the last use time. */
    public function userFor(string $token): ?int
    {
        if (!preg_match('/^[a-f0-9]{48}$/', $token)) {
            return null;
        }
        $row = $this->db->first('SELECT id, user_id FROM shortcut_tokens WHERE token_hash = ? AND revoked_at IS NULL', [hash('sha256', $token)]);
        if ($row === null) {
            return null;
        }
        $this->db->execute('UPDATE shortcut_tokens SET last_used_at = ? WHERE id = ?', [Database::now(), $row['id']]);

        return (int) $row['user_id'];
    }

    public function revoke(int $userId): void
    {
        $this->db->execute('UPDATE shortcut_tokens SET revoked_at = ? WHERE user_id = ? AND revoked_at IS NULL', [Database::now(), $userId]);
    }
}
