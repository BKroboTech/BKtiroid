<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\CalendarService;
use PHPUnit\Framework\TestCase;

final class CalendarPeriodTest extends TestCase
{
    public function testPeriods(): void
    {
        self::assertSame(['2026-12-07', '2026-12-13', '2026-11-30', '2026-12-14'], CalendarService::period('week', '2026-12-09'));
        self::assertSame(['2026-12-01', '2026-12-31', '2026-11-01', '2027-01-01'], CalendarService::period('month', '2026-12-09'));
        self::assertSame(['2026-01-01', '2026-12-31', '2025-01-01', '2027-01-01'], CalendarService::period('year', '2026-12-09'));
        // Month navigation from the 31st must not skip a month.
        self::assertSame(['2027-01-01', '2027-01-31', '2026-12-01', '2027-02-01'], CalendarService::period('month', '2027-01-31'));
    }

    public function testMondayFirstMonthGrid(): void
    {
        $grid = CalendarService::monthWeeks('month', '2026-12-01', '2026-12-31')['2026-12'];
        // 1 December 2026 is a Tuesday: one padding cell before it.
        self::assertNull($grid[0][0]);
        self::assertSame('2026-12-01', $grid[0][1]);
        self::assertSame('2026-12-31', $grid[4][3]);
        self::assertCount(5, $grid);
        self::assertCount(12, CalendarService::monthWeeks('year', '2026-01-01', '2026-12-31'));
        self::assertSame([], CalendarService::monthWeeks('week', '2026-12-07', '2026-12-13'));
        self::assertSame('2026-12-07', CalendarService::monday('2026-12-13'));
    }
}
