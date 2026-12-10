<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Support\Database;

/**
 * Change timeline (F23): type 'plan' (dose plan) or 'medication' (brand change).
 */
final class ChangeEventRepository
{
    public const PLAN = 'plan';
    public const MEDICATION = 'medication';

    public function __construct(private Database $db)
    {
    }

    /**
     * Records a change; an earlier event of the same type on the same date is replaced
     * (saving twice on one day keeps one entry).
     *
     * @param array<string, mixed>|null $old
     * @param array<string, mixed> $new
     */
    public function record(int $userId, string $type, string $date, ?array $old, array $new, ?string $note): void
    {
        $this->db->execute('DELETE FROM change_events WHERE user_id = ? AND type = ? AND event_date = ?', [$userId, $type, $date]);
        $now = Database::now();
        $this->db->execute(
            'INSERT INTO change_events (user_id, type, event_date, old_value, new_value, note, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $userId, $type, $date,
                $old === null ? null : json_encode($old, JSON_THROW_ON_ERROR),
                json_encode($new, JSON_THROW_ON_ERROR),
                $note, $now, $now,
            ]
        );
    }

    public function forget(int $userId, string $type, string $date): void
    {
        $this->db->execute('DELETE FROM change_events WHERE user_id = ? AND type = ? AND event_date = ?', [$userId, $type, $date]);
    }

    /** @return list<array<string, mixed>> newest first, with decoded "old" / "new" */
    public function all(int $userId): array
    {
        $rows = $this->db->all(
            'SELECT * FROM change_events WHERE user_id = ? ORDER BY event_date DESC, id DESC',
            [$userId]
        );
        foreach ($rows as &$row) {
            $row['old'] = $row['old_value'] === null ? null : json_decode((string) $row['old_value'], true);
            $row['new'] = json_decode((string) $row['new_value'], true);
        }

        return $rows;
    }
}
