<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\DosePlan;
use App\Services\SupplyRules;
use PHPUnit\Framework\TestCase;

final class SupplyRulesTest extends TestCase
{
    public function testKnownAndLow(): void
    {
        self::assertFalse(SupplyRules::isKnown(null));
        self::assertFalse(SupplyRules::isKnown(-3), 'Negative stock means doses were logged before a count was entered.');
        self::assertTrue(SupplyRules::isKnown(0));
        self::assertTrue(SupplyRules::isLow(10, 10));
        self::assertTrue(SupplyRules::isLow(0, 10));
        self::assertFalse(SupplyRules::isLow(11, 10));
        self::assertFalse(SupplyRules::isLow(-1, 10));
        self::assertFalse(SupplyRules::isLow(null, 10));
    }

    public function testDaysLeft(): void
    {
        self::assertSame(8, SupplyRules::daysLeft(8, 1.0));
        self::assertSame(4, SupplyRules::daysLeft(8, 2.0));
        // Weekly plan: 5 of 7 days → 0.714/day → 8 tablets last 11 days.
        self::assertSame(11, SupplyRules::daysLeft(8, 5 / 7));
        self::assertSame(0, SupplyRules::daysLeft(0, 1.0));
        self::assertNull(SupplyRules::daysLeft(8, 0.0), 'Not used by the plan.');
        self::assertNull(SupplyRules::daysLeft(null, 1.0));
        self::assertNull(SupplyRules::daysLeft(-2, 1.0));
    }

    public function testAverageDailyQuantity(): void
    {
        $t = static fn (int $sid, int $qty): array => ['strength_id' => $sid, 'ug' => 50, 'qty' => $qty];
        $daily = new DosePlan(DosePlan::DAILY, '2026-12-01', ['all' => [$t(1, 2), $t(2, 1)]]);
        self::assertSame(2.0, $daily->averageDailyQuantity(1));
        self::assertSame(0.0, $daily->averageDailyQuantity(9));
        $sets = [];
        foreach (range(1, 7) as $d) {
            $sets[(string) $d] = $d <= 5 ? [$t(1, 1), $t(2, 1)] : [$t(1, 1)];
        }
        $weekly = new DosePlan(DosePlan::WEEKLY, '2026-12-01', $sets);
        self::assertSame(1.0, $weekly->averageDailyQuantity(1));
        self::assertEqualsWithDelta(5 / 7, $weekly->averageDailyQuantity(2), 1e-9);
        $alt = new DosePlan(DosePlan::ALTERNATE, '2026-12-01', ['a' => [$t(1, 2)], 'b' => [$t(1, 1)]]);
        self::assertSame(1.5, $alt->averageDailyQuantity(1));
    }

    public function testPrescription(): void
    {
        self::assertSame(82, SupplyRules::prescriptionDaysLeft('2026-12-09', '2027-03-01'));
        self::assertSame(0, SupplyRules::prescriptionDaysLeft('2026-12-09', '2026-12-09'));
        self::assertSame(-1, SupplyRules::prescriptionDaysLeft('2026-12-10', '2026-12-09'));
        self::assertFalse(SupplyRules::prescriptionWarning(31, 30));
        self::assertTrue(SupplyRules::prescriptionWarning(30, 30));
        self::assertTrue(SupplyRules::prescriptionWarning(0, 30));
        self::assertTrue(SupplyRules::prescriptionWarning(-5, 30));
        self::assertTrue(SupplyRules::prescriptionWarning(0, 0), 'Warn on the last day even with 0 days.');
    }

    public function testParsePrice(): void
    {
        self::assertSame('84.90', SupplyRules::parsePrice('84,90'));
        self::assertSame('84.90', SupplyRules::parsePrice('84.90'));
        self::assertSame('62.50', SupplyRules::parsePrice('62,5'));
        self::assertSame('1234.50', SupplyRules::parsePrice('1.234,50'));
        self::assertSame('1234.50', SupplyRules::parsePrice('1,234.50'));
        self::assertSame('1234.00', SupplyRules::parsePrice('1.234'));
        self::assertSame('100.00', SupplyRules::parsePrice('₺100'));
        self::assertSame('0.00', SupplyRules::parsePrice('0'));
        self::assertNull(SupplyRules::parsePrice('abc'));
        self::assertNull(SupplyRules::parsePrice('-5'));
        self::assertNull(SupplyRules::parsePrice('1,2,3'));
        self::assertNull(SupplyRules::parsePrice('123456789'));
    }
}
