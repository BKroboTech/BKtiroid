<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\LocalTime;

/**
 * Pure business rules from SPEC §8 (no database access, fully unit-tested).
 * Dates are local "Y-m-d" strings; doses are micrograms.
 */
final class DoseRules
{
    /** Target dose taken (total = target). */
    public const FULL = 'full';
    /** Something taken, but total ≠ target. */
    public const DIFFERENT = 'different';
    /** Past tracked day with no log. */
    public const SKIPPED = 'skipped';
    /** Today, nothing logged yet (not "skipped" yet). */
    public const PENDING = 'pending';
    /** Future, or before tracking started. */
    public const NONE = 'none';

    /** Today's card states (F02). */
    public const CARD_NOT_TAKEN = 'not_taken';
    public const CARD_PARTIAL = 'partial';
    public const CARD_DONE = 'done';
    public const CARD_OVER = 'over';

    /**
     * Day status (SPEC §8.2).
     * A day with doses but no plan counts as DIFFERENT (there is no target to match).
     */
    public static function dayStatus(string $date, string $today, ?string $trackingStart, int $totalUg, ?int $targetUg): string
    {
        if ($date > $today || $trackingStart === null || $date < $trackingStart) {
            return self::NONE;
        }
        if ($totalUg <= 0) {
            return $date === $today ? self::PENDING : self::SKIPPED;
        }

        return $targetUg !== null && $totalUg === $targetUg ? self::FULL : self::DIFFERENT;
    }

    /** Today's card state (F02). */
    public static function cardState(int $totalUg, ?int $targetUg): string
    {
        if ($totalUg <= 0) {
            return self::CARD_NOT_TAKEN;
        }
        if ($targetUg === null || $totalUg === $targetUg) {
            return self::CARD_DONE;
        }

        return $totalUg < $targetUg ? self::CARD_PARTIAL : self::CARD_OVER;
    }

    /**
     * Streak (SPEC §8.3, F12): consecutive FULL or DIFFERENT days counted backwards
     * from today; a skipped day ends it. If today has no dose yet, counting starts yesterday.
     *
     * @param array<string, int> $totalsByDate local date => total µg
     */
    public static function streak(string $today, ?string $trackingStart, array $totalsByDate): int
    {
        if ($trackingStart === null || $trackingStart > $today) {
            return 0;
        }
        $day = ($totalsByDate[$today] ?? 0) > 0 ? $today : LocalTime::addDays($today, -1);
        $count = 0;
        while ($day >= $trackingStart && ($totalsByDate[$day] ?? 0) > 0) {
            $count++;
            $day = LocalTime::addDays($day, -1);
        }

        return $count;
    }

    /**
     * Status of every day in [$from, $to] (SPEC §8.1–8.2). The target of a day comes
     * from the plan in effect on that day, so a planned lower dose is not "different".
     *
     * @param list<DosePlan> $plans
     * @param array<string, int> $totalsByDate
     * @return array<string, array{status: string, total: int, target: ?int}>
     */
    public static function days(string $from, string $to, string $today, ?string $trackingStart, array $plans, array $totalsByDate): array
    {
        $out = [];
        for ($d = $from; $d <= $to; $d = LocalTime::addDays($d, 1)) {
            $plan = DosePlan::effectiveOn($plans, $d);
            $target = $plan?->targetFor($d);
            $total = $totalsByDate[$d] ?? 0;
            $out[$d] = ['status' => self::dayStatus($d, $today, $trackingStart, $total, $target), 'total' => $total, 'target' => $target];
        }

        return $out;
    }

    /**
     * Period summary (F11, SPEC §8.5–8.6): taken / skipped / tracked days, longest gap,
     * regularity % and average daily dose (over days with a dose). Today counts only
     * once something is logged; future and untracked days are ignored.
     *
     * @param array<string, array{status: string, total: int, target: ?int}> $days in date order
     * @return array{full: int, different: int, taken: int, skipped: int, tracked: int, longest_gap: int, regularity: ?int, average_ug: ?int}
     */
    public static function summarize(array $days): array
    {
        $full = $different = $skipped = $gap = $longest = $sum = 0;
        foreach ($days as $day) {
            switch ($day['status']) {
                case self::FULL:
                case self::DIFFERENT:
                    $day['status'] === self::FULL ? $full++ : $different++;
                    $sum += $day['total'];
                    $gap = 0;
                    break;
                case self::SKIPPED:
                    $skipped++;
                    $gap++;
                    $longest = max($longest, $gap);
                    break;
            }
        }
        $taken = $full + $different;
        $tracked = $taken + $skipped;

        return [
            'full' => $full,
            'different' => $different,
            'taken' => $taken,
            'skipped' => $skipped,
            'tracked' => $tracked,
            'longest_gap' => $longest,
            'regularity' => $tracked === 0 ? null : (int) round($taken * 100 / $tracked),
            'average_ug' => $taken === 0 ? null : (int) round($sum / $taken),
        ];
    }

    /**
     * Current gap (SPEC §8.4): consecutive skipped days counting back from yesterday,
     * plus today when nothing is logged and the final alert time has passed.
     *
     * @param array<string, int> $totalsByDate
     */
    public static function currentGap(string $today, ?string $trackingStart, array $totalsByDate, bool $finalAlertPassed): int
    {
        if ($trackingStart === null || $trackingStart > $today) {
            return 0;
        }
        $count = ($totalsByDate[$today] ?? 0) <= 0 && $finalAlertPassed ? 1 : 0;
        if (($totalsByDate[$today] ?? 0) > 0) {
            return 0;
        }
        for ($d = LocalTime::addDays($today, -1); $d >= $trackingStart && ($totalsByDate[$d] ?? 0) <= 0; $d = LocalTime::addDays($d, -1)) {
            $count++;
        }

        return $count;
    }

    /**
     * Double-dose guard (SPEC §8.7, F03). Returns the reasons a confirmation is needed:
     * - 'duplicate': this strength is already logged today beyond what the plan calls for
     *   (a plan of 2 × 100 does not ask on the second 100);
     * - 'over_target': the new total would exceed today's target.
     *
     * @return list<string>
     */
    public static function confirmReasons(int $loggedOfStrength, int $plannedOfStrength, int $totalUg, int $addUg, ?int $targetUg): array
    {
        $reasons = [];
        if ($loggedOfStrength > 0 && $loggedOfStrength >= $plannedOfStrength) {
            $reasons[] = 'duplicate';
        }
        if ($targetUg !== null && $totalUg + $addUg > $targetUg) {
            $reasons[] = 'over_target';
        }

        return $reasons;
    }

    /** Percentage of the target reached, clamped to 0–100 for the progress ring. */
    public static function progressPercent(int $totalUg, ?int $targetUg): int
    {
        if ($targetUg === null || $targetUg <= 0) {
            return $totalUg > 0 ? 100 : 0;
        }

        return max(0, min(100, (int) round($totalUg * 100 / $targetUg)));
    }
}
