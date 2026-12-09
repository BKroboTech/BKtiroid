<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Support\Database;

final class SettingsRepository
{
    /**
     * Defaults from the SPEC (§3, §8). Times are local "HH:MM" in the user's time zone.
     */
    public const DEFAULTS = [
        'reminder_time' => '07:30',
        'final_alert_time' => '09:30',
        'snooze_minutes' => '10',
        'breakfast_wait_minutes' => '30',
        'breakfast_timer_enabled' => '1',
        'edit_window_days' => '7',
        'prescription_warn_days' => '30',
        'monthly_email_backup' => '0',
        'lock_after_minutes' => '15',
    ];

    public function __construct(private Database $db)
    {
    }

    public function get(int $userId, string $key): ?string
    {
        $value = $this->db->scalar('SELECT `value` FROM settings WHERE user_id = ? AND `key` = ?', [$userId, $key]);
        if ($value !== null) {
            return (string) $value;
        }

        return self::DEFAULTS[$key] ?? null;
    }

    public function set(int $userId, string $key, ?string $value): void
    {
        $now = Database::now();
        $this->db->execute(
            'INSERT INTO settings (user_id, `key`, `value`, created_at, updated_at) VALUES (?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE `value` = VALUES(`value`), updated_at = VALUES(updated_at)',
            [$userId, $key, $value, $now, $now]
        );
    }

    public function seedDefaults(int $userId): void
    {
        foreach (self::DEFAULTS as $key => $value) {
            $this->set($userId, $key, $value);
        }
    }
}
