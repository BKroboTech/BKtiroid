<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Support\Database;

/**
 * Result documents attached to lab sessions (F15).
 */
final class AttachmentRepository
{
    public function __construct(private Database $db)
    {
    }

    /** @param array{stored_name: string, original_name: string, mime: string, size: int, sha256: string} $f */
    public function add(int $userId, int $sessionId, array $f): int
    {
        $now = Database::now();
        $this->db->execute(
            'INSERT INTO attachments (user_id, session_id, stored_name, original_name, mime, size, sha256, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$userId, $sessionId, $f['stored_name'], $f['original_name'], $f['mime'], $f['size'], $f['sha256'], $now, $now]
        );

        return $this->db->lastInsertId();
    }

    /** @return list<array<string, mixed>> */
    public function forSession(int $userId, int $sessionId): array
    {
        return $this->db->all('SELECT * FROM attachments WHERE user_id = ? AND session_id = ? ORDER BY id', [$userId, $sessionId]);
    }

    /** @return array<string, mixed>|null */
    public function find(int $userId, int $id): ?array
    {
        return $this->db->first('SELECT * FROM attachments WHERE id = ? AND user_id = ?', [$id, $userId]);
    }

    public function delete(int $userId, int $id): bool
    {
        return $this->db->execute('DELETE FROM attachments WHERE id = ? AND user_id = ?', [$id, $userId]) > 0;
    }

    /** @return list<array<string, mixed>> newest first, with the session date */
    public function recent(int $userId, int $limit = 10): array
    {
        return $this->db->all(
            'SELECT a.*, s.local_date, s.taken_at, (SELECT COUNT(*) FROM lab_results r WHERE r.session_id = s.id) AS result_count
             FROM attachments a JOIN lab_sessions s ON s.id = a.session_id
             WHERE a.user_id = ? ORDER BY s.taken_at DESC, a.id DESC LIMIT ' . max(1, $limit),
            [$userId]
        );
    }
}
