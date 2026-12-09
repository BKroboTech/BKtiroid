<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\LocalTime;
use PHPUnit\Framework\TestCase;

final class LocalTimeTest extends TestCase
{
    public function testTodayUsesTheUsersTimeZone(): void
    {
        // 22:30 UTC is already the next day in Istanbul (UTC+3).
        self::assertSame('2026-12-10', LocalTime::today('Europe/Istanbul', '2026-12-09 22:30:00'));
        self::assertSame('2026-12-09', LocalTime::today('UTC', '2026-12-09 22:30:00'));
        self::assertSame('2026-12-09', LocalTime::today('America/New_York', '2026-12-10 03:00:00'));
    }

    public function testInvalidZoneFallsBackToDefault(): void
    {
        self::assertSame(LocalTime::DEFAULT_TZ, LocalTime::zone('Mars/Base')->getName());
    }

    public function testLocalToUtcRoundTrip(): void
    {
        self::assertSame('2026-12-09 04:34:00', LocalTime::localToUtc('2026-12-09', '07:34', 'Europe/Istanbul'));
        self::assertSame('07:34', LocalTime::fromUtc('2026-12-09 04:34:00', 'Europe/Istanbul')->format('H:i'));
        // Daylight saving time is handled by the zone (Berlin is UTC+2 in summer).
        self::assertSame('2026-07-01 05:00:00', LocalTime::localToUtc('2026-07-01', '07:00', 'Europe/Berlin'));
    }

    public function testLocalToUtcRejectsInvalidInput(): void
    {
        self::assertNull(LocalTime::localToUtc('2026-12-09', '24:00', 'UTC'));
        self::assertNull(LocalTime::localToUtc('2026-12-09', '7:3', 'UTC'));
        self::assertNull(LocalTime::localToUtc('2026-02-30', '07:00', 'UTC'));
    }

    public function testDateHelpers(): void
    {
        self::assertTrue(LocalTime::isDate('2028-02-29'));
        self::assertFalse(LocalTime::isDate('2026-02-29'));
        self::assertFalse(LocalTime::isDate('09.12.2026'));
        self::assertSame(25, LocalTime::daysBetween('2026-11-14', '2026-12-09'));
        self::assertSame(-1, LocalTime::daysBetween('2026-12-09', '2026-12-08'));
        self::assertSame('2027-01-01', LocalTime::addDays('2026-12-31', 1));
        self::assertSame('2026-02-28', LocalTime::addDays('2026-03-01', -1));
    }
}
