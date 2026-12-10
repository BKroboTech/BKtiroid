<?php

declare(strict_types=1);

namespace App\Services;

use DateTimeImmutable;

/**
 * Which notifications are due (F05–F07, F09; SPEC §8.13, §9.2). Pure functions on
 * local times, so they can be tested without a clock or a database.
 */
final class NotificationRules
{
    /** The morning reminder is sent at most this long after the reminder time. */
    public const REMINDER_WINDOW_MINUTES = 180;
    /** A breakfast notice is dropped if the cron run comes this much later than the timer end. */
    public const BREAKFAST_GRACE_MINUTES = 60;
    /** Appointment reminders: this many days before, and on the day. */
    public const APPOINTMENT_DAYS_BEFORE = 3;

    public static function minutes(string $hhmm): int
    {
        [$h, $m] = array_map('intval', explode(':', $hhmm) + [0, 0]);

        return $h * 60 + $m;
    }

    public static function isTime(string $value): bool
    {
        return (bool) preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $value);
    }

    /**
     * Dose-related notifications due now.
     *
     * @param array{
     *   now: DateTimeImmutable,
     *   reminder_time: string,
     *   has_target: bool,
     *   taken: bool,
     *   sent: list<string>,
     *   snooze: array{id: int, until: DateTimeImmutable}|null,
     *   breakfast: array{end: DateTimeImmutable, logged: DateTimeImmutable}|null
     * } $c times are local
     * @return list<array{type: string, ref: string}>
     */
    public static function doseDue(array $c): array
    {
        $due = [];
        $now = $c['now'];
        $nowMin = self::minutes($now->format('H:i'));
        $sent = array_flip($c['sent']);

        if ($c['has_target'] && !$c['taken']) {
            if ($c['snooze'] !== null) {
                if ($now >= $c['snooze']['until']) {
                    $due[] = ['type' => 'snooze', 'ref' => (string) $c['snooze']['id']];
                }
            } else {
                $since = $nowMin - self::minutes($c['reminder_time']);
                if ($since >= 0 && $since < self::REMINDER_WINDOW_MINUTES && !isset($sent['reminder|'])) {
                    $due[] = ['type' => 'reminder', 'ref' => ''];
                }
            }
        }

        $b = $c['breakfast'];
        if ($b !== null && $now >= $b['end'] && $b['logged'] <= $b['end'] && !isset($sent['breakfast|'])) {
            $late = ($now->getTimestamp() - $b['end']->getTimestamp()) / 60;
            if ($late <= self::BREAKFAST_GRACE_MINUTES) {
                $due[] = ['type' => 'breakfast', 'ref' => ''];
            }
        }

        return $due;
    }

    /**
     * Once-a-day notices (stock, prescription, appointments), sent from the reminder time on.
     *
     * @param list<array<string, mixed>> $warnings SupplyService::warnings()
     * @param list<array<string, mixed>> $appointments rows on today or in APPOINTMENT_DAYS_BEFORE days
     * @param list<string> $sent
     * @return list<array{type: string, ref: string, item: array<string, mixed>}>
     */
    public static function dailyDue(DateTimeImmutable $now, string $reminderTime, array $warnings, array $appointments, array $sent): array
    {
        if (self::minutes($now->format('H:i')) < self::minutes($reminderTime)) {
            return [];
        }
        $today = $now->format('Y-m-d');
        $soon = $now->modify('+' . self::APPOINTMENT_DAYS_BEFORE . ' days')->format('Y-m-d');
        $sent = array_flip($sent);
        $due = [];
        foreach ($warnings as $w) {
            $ref = $w['type'] === 'stock' ? 'ug' . (int) $w['ug'] : '';
            $due[] = ['type' => (string) $w['type'], 'ref' => $ref, 'item' => $w];
        }
        foreach ($appointments as $a) {
            $date = (string) $a['local_date'];
            if ($date === $today || $date === $soon) {
                $due[] = ['type' => 'appointment', 'ref' => $a['id'] . ':' . ($date === $today ? 0 : self::APPOINTMENT_DAYS_BEFORE), 'item' => $a];
            }
        }

        return array_values(array_filter($due, static fn (array $d): bool => !isset($sent[$d['type'] . '|' . $d['ref']])));
    }

    /** Short device label from a user agent: "iPhone · Safari". */
    public static function deviceName(string $ua): string
    {
        $os = match (true) {
            str_contains($ua, 'iPhone') => 'iPhone',
            str_contains($ua, 'iPad') => 'iPad',
            str_contains($ua, 'Android') => 'Android',
            str_contains($ua, 'Mac OS X') || str_contains($ua, 'Macintosh') => 'Mac',
            str_contains($ua, 'Windows') => 'Windows',
            str_contains($ua, 'Linux') => 'Linux',
            default => '',
        };
        $browser = match (true) {
            str_contains($ua, 'Edg/') => 'Edge',
            str_contains($ua, 'Firefox/') || str_contains($ua, 'FxiOS') => 'Firefox',
            str_contains($ua, 'Chrome/') || str_contains($ua, 'CriOS') => 'Chrome',
            str_contains($ua, 'Safari/') => 'Safari',
            default => '',
        };
        $name = implode(' · ', array_filter([$os, $browser]));

        return $name === '' ? '?' : $name;
    }
}
