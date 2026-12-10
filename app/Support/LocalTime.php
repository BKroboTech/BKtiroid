<?php

declare(strict_types=1);

namespace App\Support;

use DateTimeImmutable;
use DateTimeZone;
use Throwable;

/**
 * Converts between UTC storage and the user's local calendar (SPEC §6.4).
 * "Days" are always local dates in the user's time zone.
 */
final class LocalTime
{
    public const DEFAULT_TZ = 'Europe/Istanbul';

    public static function zone(?string $tz): DateTimeZone
    {
        try {
            return new DateTimeZone($tz !== null && $tz !== '' ? $tz : self::DEFAULT_TZ);
        } catch (Throwable) {
            return new DateTimeZone(self::DEFAULT_TZ);
        }
    }

    /** Current moment in the user's zone. Tests may pass a fixed UTC "Y-m-d H:i:s". */
    public static function now(?string $tz, ?string $utcNow = null): DateTimeImmutable
    {
        $utc = new DateTimeImmutable($utcNow ?? 'now', new DateTimeZone('UTC'));

        return $utc->setTimezone(self::zone($tz));
    }

    /** Today's local date "Y-m-d". */
    public static function today(?string $tz, ?string $utcNow = null): string
    {
        return self::now($tz, $utcNow)->format('Y-m-d');
    }

    /** UTC "Y-m-d H:i:s" → local DateTimeImmutable. */
    public static function fromUtc(string $utc, ?string $tz): DateTimeImmutable
    {
        return (new DateTimeImmutable($utc, new DateTimeZone('UTC')))->setTimezone(self::zone($tz));
    }

    /** Local date + "HH:MM" → UTC "Y-m-d H:i:s", or null when the time is invalid. */
    public static function localToUtc(string $localDate, string $hhmm, ?string $tz): ?string
    {
        if (preg_match('/^([01]\d|2[0-3]):([0-5]\d)$/', $hhmm) !== 1 || !self::isDate($localDate)) {
            return null;
        }
        $local = DateTimeImmutable::createFromFormat('!Y-m-d H:i', $localDate . ' ' . $hhmm, self::zone($tz));
        if ($local === false) {
            return null;
        }

        return $local->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }

    public static function isDate(string $value): bool
    {
        $d = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $d !== false && $d->format('Y-m-d') === $value;
    }

    /** Whole days from $from to $to (both "Y-m-d"); negative when $to is earlier. */
    public static function daysBetween(string $from, string $to): int
    {
        $a = new DateTimeImmutable($from, new DateTimeZone('UTC'));
        $b = new DateTimeImmutable($to, new DateTimeZone('UTC'));

        return (int) $a->diff($b)->format('%r%a');
    }

    public static function addDays(string $date, int $days): string
    {
        return (new DateTimeImmutable($date, new DateTimeZone('UTC')))->modify(($days >= 0 ? '+' : '') . $days . ' days')->format('Y-m-d');
    }
}
