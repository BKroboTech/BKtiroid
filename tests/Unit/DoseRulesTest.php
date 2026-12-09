<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\DosePlan;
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

    /** @return list<DosePlan> */
    private static function plans(): array
    {
        $t = static fn (int $ug): array => [['strength_id' => 1, 'ug' => $ug, 'qty' => 1]];

        return [
            new DosePlan(DosePlan::DAILY, '2026-12-01', ['all' => $t(200)]),
            // From 12-07: Mon–Fri 200, Sat–Sun 150 (planned lower dose).
            new DosePlan(DosePlan::WEEKLY, '2026-12-07', [
                '1' => $t(200), '2' => $t(200), '3' => $t(200), '4' => $t(200), '5' => $t(200), '6' => $t(150), '7' => $t(150),
            ]),
        ];
    }

    public function testDaysUseThePlanOfEachDay(): void
    {
        $totals = ['2026-12-01' => 200, '2026-12-02' => 150, '2026-12-05' => 150, '2026-12-08' => 200];
        $days = DoseRules::days('2026-12-01', '2026-12-10', self::TODAY, self::START, self::plans(), $totals);
        self::assertSame(DoseRules::FULL, $days['2026-12-01']['status']);
        self::assertSame(DoseRules::DIFFERENT, $days['2026-12-02']['status']);
        self::assertSame(DoseRules::SKIPPED, $days['2026-12-03']['status']);
        self::assertSame(200, $days['2026-12-05']['target'], 'Saturday before the weekly plan: daily 200.');
        self::assertSame(DoseRules::DIFFERENT, $days['2026-12-05']['status']);
        self::assertSame(DoseRules::FULL, $days['2026-12-08']['status']);
        self::assertSame(DoseRules::PENDING, $days['2026-12-09']['status']);
        self::assertSame(DoseRules::NONE, $days['2026-12-10']['status']);
        // Sunday 12-13 under the weekly plan: planned 150 is a full dose, not "different".
        $sunday = DoseRules::days('2026-12-13', '2026-12-13', '2026-12-14', self::START, self::plans(), ['2026-12-13' => 150]);
        self::assertSame(DoseRules::FULL, $sunday['2026-12-13']['status']);
        self::assertSame(150, $sunday['2026-12-13']['target']);
    }

    public function testSummarize(): void
    {
        // 12-01 full, 12-02 different, 12-03..05 skipped, 12-06 different (Sunday, still daily 200),
        // 12-07 skipped, 12-08 full, 12-09 pending, 12-10 future.
        $totals = ['2026-12-01' => 200, '2026-12-02' => 150, '2026-12-06' => 150, '2026-12-08' => 200];
        $days = DoseRules::days('2026-12-01', '2026-12-10', self::TODAY, self::START, self::plans(), $totals);
        $sum = DoseRules::summarize($days);
        self::assertSame(2, $sum['full']);
        self::assertSame(2, $sum['different']);
        self::assertSame(4, $sum['taken']);
        self::assertSame(4, $sum['skipped']);
        self::assertSame(8, $sum['tracked'], 'Today (pending) and the future are not counted.');
        self::assertSame(3, $sum['longest_gap']);
        self::assertSame(50, $sum['regularity']);
        self::assertSame(175, $sum['average_ug']);
    }

    public function testSummarizeEmptyPeriod(): void
    {
        $days = DoseRules::days('2026-11-01', '2026-11-30', self::TODAY, self::START, self::plans(), []);
        $sum = DoseRules::summarize($days);
        self::assertSame(0, $sum['tracked']);
        self::assertNull($sum['regularity']);
        self::assertNull($sum['average_ug']);
        self::assertSame(0, $sum['longest_gap']);
    }

    public function testCurrentGap(): void
    {
        $totals = ['2026-12-05' => 200];
        // 12-06, 07, 08 skipped; today not taken, final alert not passed yet.
        self::assertSame(3, DoseRules::currentGap(self::TODAY, self::START, $totals, false));
        // After the final alert time, today counts too.
        self::assertSame(4, DoseRules::currentGap(self::TODAY, self::START, $totals, true));
        // Taken today: no gap.
        self::assertSame(0, DoseRules::currentGap(self::TODAY, self::START, $totals + [self::TODAY => 200], true));
        // Taken yesterday, today missed after the final alert.
        self::assertSame(1, DoseRules::currentGap(self::TODAY, self::START, ['2026-12-08' => 200], true));
        // Never counts before tracking started.
        self::assertSame(2, DoseRules::currentGap(self::TODAY, '2026-12-07', [], false));
        self::assertSame(0, DoseRules::currentGap(self::TODAY, null, [], true));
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
