<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\LocalTime;

/**
 * Pure stock and prescription rules (SPEC §8.8–8.11).
 */
final class SupplyRules
{
    /** Stock is unknown when it was never entered or went below zero. */
    public static function isKnown(?int $count): bool
    {
        return $count !== null && $count >= 0;
    }

    /** §8.9: count ≤ warn limit. Unknown stock is not "low". */
    public static function isLow(?int $count, int $warnLimit): bool
    {
        return self::isKnown($count) && $count <= $warnLimit;
    }

    /**
     * §8.10: ≈ days the stock lasts = stock / average daily use of that strength.
     * Null when the stock is unknown or the strength is not used by the plan.
     */
    public static function daysLeft(?int $count, float $dailyUse): ?int
    {
        if (!self::isKnown($count) || $dailyUse <= 0) {
            return null;
        }

        return (int) floor($count / $dailyUse + 1e-9);
    }

    /** Days until the prescription ends (0 on the last day, negative once expired). */
    public static function prescriptionDaysLeft(string $today, string $endsOn): int
    {
        return LocalTime::daysBetween($today, $endsOn);
    }

    /** §8.11: warn N days before the end, on the last day and after it. */
    public static function prescriptionWarning(int $daysLeft, int $warnDays): bool
    {
        return $daysLeft <= $warnDays;
    }

    /**
     * Parses a price typed as "84,90", "84.90", "1.234,50" or "1,234.50".
     * Returns a "1234.50" decimal string, or null for an invalid value.
     */
    public static function parsePrice(string $raw): ?string
    {
        $v = str_replace([' ', "\u{00A0}", '₺', '€', '$', '£'], '', trim($raw));
        if ($v === '' || preg_match('/^\d{1,3}([.,]\d{3})*([.,]\d{1,2})?$|^\d+([.,]\d{1,2})?$/', $v) !== 1) {
            return null;
        }
        $lastSep = max((int) strrpos($v, ','), (int) strrpos($v, '.'));
        $hasDecimals = $lastSep > 0 && strlen($v) - $lastSep - 1 <= 2 && (strpos($v, ',') !== false || strpos($v, '.') !== false)
            && !preg_match('/^\d{1,3}([.,]\d{3})+$/', $v);
        if ($hasDecimals) {
            $int = preg_replace('/[.,]/', '', substr($v, 0, $lastSep));
            $dec = str_pad(substr($v, $lastSep + 1), 2, '0');
        } else {
            $int = preg_replace('/[.,]/', '', $v);
            $dec = '00';
        }
        $int = ltrim((string) $int, '0');
        $int = $int === '' ? '0' : $int;
        if (strlen($int) > 8) {
            return null;
        }

        return $int . '.' . $dec;
    }
}
