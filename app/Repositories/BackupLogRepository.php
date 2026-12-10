<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Support\Database;

final class BackupLogRepository
{
    public const OK = 'ok';
    public const FAILED = 'failed';

    public function __construct(private Database $db)
    {
    }

    public function add(int $userId, string $kind, string $status, ?string $ref = null, ?string $detail = null, ?int $size = null, ?string $nowUtc = null): void
    {
        $this->db->execute(
            'INSERT INTO backup_log (user_id, kind, ref, status, detail, size, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$userId, $kind, $ref, $status, $detail === null ? null : mb_substr($detail, 0, 255), $size, $nowUtc ?? Database::now()]
        );
    }

    /** @return array<string, mixed>|null */
    public function last(int $userId, string $kind, ?string $status = null): ?array
    {
        $sql = 'SELECT * FROM backup_log WHERE user_id = ? AND kind = ?';
        $params = [$userId, $kind];
        if ($status !== null) {
            $sql .= ' AND status = ?';
            $params[] = $status;
        }

        return $this->db->first($sql . ' ORDER BY created_at DESC, id DESC LIMIT 1', $params);
    }

    public function hasSuccess(int $userId, string $kind, string $ref): bool
    {
        return $this->db->scalar(
            'SELECT 1 FROM backup_log WHERE user_id = ? AND kind = ? AND ref = ? AND status = ? LIMIT 1',
            [$userId, $kind, $ref, self::OK]
        ) !== null;
    }

    public function lastFailureSince(int $userId, string $kind, string $ref, string $sinceUtc): bool
    {
        return $this->db->scalar(
            'SELECT 1 FROM backup_log WHERE user_id = ? AND kind = ? AND ref = ? AND status = ? AND created_at >= ? LIMIT 1',
            [$userId, $kind, $ref, self::FAILED, $sinceUtc]
        ) !== null;
    }
}
