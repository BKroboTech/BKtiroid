<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Support\Database;

/**
 * Notification log (SPEC §8.13) and snoozes (F07).
 */
final class NotificationRepository
{
    public function __construct(private Database $db)
    {
    }

    /** @return list<string> "type|ref" keys already sent for $date */
    public function sentKeys(int $userId, string $date): array
    {
        $rows = $this->db->all('SELECT type, ref FROM notifications_log WHERE user_id = ? AND target_date = ?', [$userId, $date]);

        return array_map(static fn (array $r): string => $r['type'] . '|' . $r['ref'], $rows);
    }

    /** Records a notification; false if it was already recorded (another run won the race). */
    public function record(int $userId, string $type, string $date, string $ref, string $sentAtUtc, int $delivered): bool
    {
        return $this->db->execute(
            'INSERT IGNORE INTO notifications_log (user_id, type, target_date, ref, sent_at, delivered) VALUES (?, ?, ?, ?, ?, ?)',
            [$userId, $type, $date, $ref, $sentAtUtc, $delivered]
        ) > 0;
    }

    public function setDelivered(int $userId, string $type, string $date, string $ref, int $delivered): void
    {
        $this->db->execute(
            'UPDATE notifications_log SET delivered = ? WHERE user_id = ? AND type = ? AND target_date = ? AND ref = ?',
            [$delivered, $userId, $type, $date, $ref]
        );
    }

    public function snooze(int $userId, string $localDate, string $untilUtc): void
    {
        // A new snooze replaces any pending one of the day.
        $this->db->execute('DELETE FROM snoozes WHERE user_id = ? AND sent_at IS NULL', [$userId]);
        $this->db->execute(
            'INSERT INTO snoozes (user_id, local_date, until_at, created_at) VALUES (?, ?, ?, ?)',
            [$userId, $localDate, $untilUtc, Database::now()]
        );
    }

    /** @return array<string, mixed>|null the pending (not yet sent) snooze */
    public function pendingSnooze(int $userId): ?array
    {
        return $this->db->first('SELECT * FROM snoozes WHERE user_id = ? AND sent_at IS NULL ORDER BY until_at DESC LIMIT 1', [$userId]);
    }

    public function markSnoozeSent(int $id, string $sentAtUtc): void
    {
        $this->db->execute('UPDATE snoozes SET sent_at = ? WHERE id = ?', [$sentAtUtc, $id]);
    }

    public function cancelSnoozes(int $userId): void
    {
        $this->db->execute('DELETE FROM snoozes WHERE user_id = ? AND sent_at IS NULL', [$userId]);
    }
}
