<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Support\Database;

/**
 * Lab sessions and their results (F14).
 */
final class LabRepository
{
    public function __construct(private Database $db)
    {
    }

    public function createSession(int $userId, string $takenAtUtc, string $localDate, ?string $laboratory, ?string $note): int
    {
        $now = Database::now();
        $this->db->execute(
            'INSERT INTO lab_sessions (user_id, taken_at, local_date, laboratory, note, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$userId, $takenAtUtc, $localDate, $laboratory, $note, $now, $now]
        );

        return $this->db->lastInsertId();
    }

    public function updateSession(int $userId, int $id, string $takenAtUtc, string $localDate, ?string $laboratory, ?string $note): void
    {
        $this->db->execute(
            'UPDATE lab_sessions SET taken_at = ?, local_date = ?, laboratory = ?, note = ?, updated_at = ? WHERE id = ? AND user_id = ?',
            [$takenAtUtc, $localDate, $laboratory, $note, Database::now(), $id, $userId]
        );
    }

    /** @return array<string, mixed>|null */
    public function findSession(int $userId, int $id): ?array
    {
        return $this->db->first('SELECT * FROM lab_sessions WHERE id = ? AND user_id = ?', [$id, $userId]);
    }

    public function deleteSession(int $userId, int $id): bool
    {
        return $this->db->execute('DELETE FROM lab_sessions WHERE id = ? AND user_id = ?', [$id, $userId]) > 0;
    }

    /** @return list<array<string, mixed>> newest first, with result and attachment counts */
    public function sessions(int $userId, int $limit = 50): array
    {
        return $this->db->all(
            'SELECT s.*,
                    (SELECT COUNT(*) FROM lab_results r WHERE r.session_id = s.id) AS result_count,
                    (SELECT COUNT(*) FROM attachments a WHERE a.session_id = s.id) AS attachment_count
             FROM lab_sessions s WHERE s.user_id = ? ORDER BY s.taken_at DESC, s.id DESC LIMIT ' . max(1, $limit),
            [$userId]
        );
    }

    public function addResult(int $userId, int $sessionId, int $testId, string $comparator, float $value, string $unit, ?float $normalized, ?float $low, ?float $high): int
    {
        $now = Database::now();
        $this->db->execute(
            'INSERT INTO lab_results (user_id, session_id, test_id, comparator, value, unit, value_normalized, ref_low, ref_high, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$userId, $sessionId, $testId, $comparator, $value, $unit, $normalized, $low, $high, $now, $now]
        );

        return $this->db->lastInsertId();
    }

    /** @return array<string, mixed>|null */
    public function findResult(int $userId, int $id): ?array
    {
        return $this->db->first('SELECT * FROM lab_results WHERE id = ? AND user_id = ?', [$id, $userId]);
    }

    public function deleteResult(int $userId, int $id): bool
    {
        return $this->db->execute('DELETE FROM lab_results WHERE id = ? AND user_id = ?', [$id, $userId]) > 0;
    }

    /** @return list<array<string, mixed>> results of one session with their test */
    public function resultsForSession(int $userId, int $sessionId): array
    {
        return $this->db->all(
            'SELECT r.*, t.code, t.name, t.unit AS test_unit FROM lab_results r JOIN lab_tests t ON t.id = r.test_id
             WHERE r.user_id = ? AND r.session_id = ? ORDER BY t.sort_order, t.id, r.id',
            [$userId, $sessionId]
        );
    }

    /** @return list<array<string, mixed>> all results of a test, oldest first, with the session time */
    public function resultsForTest(int $userId, int $testId): array
    {
        return $this->db->all(
            'SELECT r.*, s.taken_at, s.local_date, s.laboratory FROM lab_results r JOIN lab_sessions s ON s.id = r.session_id
             WHERE r.user_id = ? AND r.test_id = ? ORDER BY s.taken_at, r.id',
            [$userId, $testId]
        );
    }

    /** @return list<array<string, mixed>> the latest result of each test, with test and session time */
    public function latestPerTest(int $userId): array
    {
        return $this->db->all(
            'SELECT r.*, s.taken_at, s.local_date, t.code, t.name, t.sort_order FROM lab_results r
             JOIN lab_sessions s ON s.id = r.session_id
             JOIN lab_tests t ON t.id = r.test_id
             WHERE r.user_id = ? AND r.id = (
                SELECT r2.id FROM lab_results r2 JOIN lab_sessions s2 ON s2.id = r2.session_id
                WHERE r2.test_id = r.test_id ORDER BY s2.taken_at DESC, r2.id DESC LIMIT 1
             )
             ORDER BY t.sort_order, t.id',
            [$userId]
        );
    }

    /** @return list<int> test ids that have at least one result */
    public function testIdsWithResults(int $userId): array
    {
        return array_map(
            static fn (array $r): int => (int) $r['test_id'],
            $this->db->all('SELECT DISTINCT test_id FROM lab_results WHERE user_id = ?', [$userId])
        );
    }
}
