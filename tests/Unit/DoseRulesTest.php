<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\DoseRules;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class DoseRulesTest extends TestCase
{
    private const TODAY = '2026-12-09';
    private const START = '2026-12-01';

    /** @return array<string, array{string, int, ?int, string}> */
    public static function dayStatusCases(): array
    {
        return [
            'full dose' => ['2026-12-08', 200, 200, DoseRules::FULL],
            'different dose (less)' => ['2026-12-08', 150, 200, DoseRules::DIFFERENT],
            'different dose (more)' => ['2026-12-08', 250, 200, DoseRules::DIFFERENT],
            'past day without log is skipped' => ['2026-12-08', 0, 200, DoseRules::SKIPPED],
            'today without log is pending, not skipped' => [self::TODAY, 0, 200, DoseRules::PENDING],
            'today full' => [self::TODAY, 200, 200, DoseRules::FULL],
            'tracking start day counts' => [self::START, 0, 200, DoseRules::SKIPPED],
            'before tracking start' => ['2026-11-30', 0, 200, DoseRules::NONE],
            'future' => ['2026-12-10', 0, 200, DoseRules::NONE],
            'dose without plan' => ['2026-12-08', 100, null, DoseRules::DIFFERENT],
        ];
    }

    #[DataProvider('dayStatusCases')]
    public function testDayStatus(string $date, int $total, ?int $target, string $expected): void
    {
        self::assertSame($expected, DoseRules::dayStatus($date, self::TODAY, self::START, $total, $target));
    }

    public function testDayStatusWithoutTrackingStart(): void
    {
        self::assertSame(DoseRules::NONE, DoseRules::dayStatus('2026-12-08', self::TODAY, null, 0, 200));
    }

    public function testCardState(): void
    {
        self::assertSame(DoseRules::CARD_NOT_TAKEN, DoseRules::cardState(0, 200));
        self::assertSame(DoseRules::CARD_PARTIAL, DoseRules::cardState(150, 200));
        self::assertSame(DoseRules::CARD_DONE, DoseRules::cardState(200, 200));
        self::assertSame(DoseRules::CARD_OVER, DoseRules::cardState(250, 200));
        self::assertSame(DoseRules::CARD_DONE, DoseRules::cardState(50, null));
    }

    public function testStreakCountsTodayWhenTaken(): void
    {
        $totals = ['2026-12-07' => 200, '2026-12-08' => 200, '2026-12-09' => 200];
        self::assertSame(3, DoseRules::streak(self::TODAY, self::START, $totals));
    }

    public function testStreakStartsYesterdayWhenTodayNotTakenYet(): void
    {
        $totals = ['2026-12-07' => 200, '2026-12-08' => 200];
        self::assertSame(2, DoseRules::streak(self::TODAY, self::START, $totals));
    }

    public function testDifferentDoseKeepsStreakButSkippedDayEndsIt(): void
    {
        // 12-05 skipped; 12-06 different dose (150); 12-07, 12-08 full.
        $totals = ['2026-12-04' => 200, '2026-12-06' => 150, '2026-12-07' => 200, '2026-12-08' => 200];
        self::assertSame(3, DoseRules::streak(self::TODAY, self::START, $totals));
    }

    public function testStreakStopsAtTrackingStart(): void
    {
        $totals = ['2026-12-07' => 200, '2026-12-08' => 200, '2026-12-09' => 200, '2026-12-06' => 200];
        self::assertSame(2, DoseRules::streak(self::TODAY, '2026-12-08', $totals));
        self::assertSame(0, DoseRules::streak(self::TODAY, null, $totals));
        self::assertSame(0, DoseRules::streak(self::TODAY, '2026-12-10', $totals));
    }

    public function testStreakAcrossMonthAndYearBoundary(): void
    {
        $totals = ['2026-12-31' => 200, '2027-01-01' => 200];
        self::assertSame(2, DoseRules::streak('2027-01-01', '2026-12-01', $totals));
    }

    public function testTargetForPicksLatestEffectivePlan(): void
    {
        $plans = [
            ['effective_from' => '2026-11-14', 'target_ug' => 200],
            ['effective_from' => '2025-03-03', 'target_ug' => 150],
        ];
        self::assertNull(DoseRules::targetFor('2025-03-02', $plans));
        self::assertSame(150, DoseRules::targetFor('2025-03-03', $plans));
        self::assertSame(150, DoseRules::targetFor('2026-11-13', $plans));
        self::assertSame(200, DoseRules::targetFor('2026-11-14', $plans));
        self::assertSame(200, DoseRules::targetFor(self::TODAY, $plans));
    }

    public function testConfirmReasons(): void
    {
        // First 150 of a 150 + 50 plan: no question.
        self::assertSame([], DoseRules::confirmReasons(0, 1, 0, 150, 200));
        // Second 150 the same day: duplicate and over target.
        self::assertSame(['duplicate', 'over_target'], DoseRules::confirmReasons(1, 1, 200, 150, 200));
        // Plan of 2 × 100: the second 100 is expected.
        self::assertSame([], DoseRules::confirmReasons(1, 2, 100, 100, 200));
        // A strength outside the plan that pushes the total over target.
        self::assertSame(['over_target'], DoseRules::confirmReasons(0, 0, 200, 25, 200));
        // No plan: only duplicates ask.
        self::assertSame(['duplicate'], DoseRules::confirmReasons(1, 0, 100, 100, null));
    }

    public function testProgressPercent(): void
    {
        self::assertSame(0, DoseRules::progressPercent(0, 200));
        self::assertSame(75, DoseRules::progressPercent(150, 200));
        self::assertSame(100, DoseRules::progressPercent(250, 200));
        self::assertSame(100, DoseRules::progressPercent(50, null));
    }
}
