<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Pure lab value rules: parsing, unit normalisation (F18), range check (§8.14).
 */
final class LabRules
{
    public const MAX_VALUE = 9999999999.0;

    /** "4,8", "4.8", "0,27", "120" → float. No thousands separators, no sign. */
    public static function parseNumber(string $raw): ?float
    {
        $v = trim(str_replace(["\u{00A0}", ' '], '', $raw));
        if (preg_match('/^\d{1,10}([.,]\d{1,4})?$/', $v) !== 1) {
            return null;
        }

        return (float) str_replace(',', '.', $v);
    }

    /**
     * A result as typed: "4,8", "< 0,2", ">1000".
     *
     * @return array{0: string, 1: float}|null [comparator '=' | '<' | '>', value]
     */
    public static function parseValue(string $raw): ?array
    {
        $v = trim($raw);
        $comparator = '=';
        if ($v !== '' && ($v[0] === '<' || $v[0] === '>')) {
            $comparator = $v[0];
            $v = ltrim(substr($v, 1));
        }
        $number = self::parseNumber($v);

        return $number === null ? null : [$comparator, $number];
    }

    /**
     * Value in the preferred unit: value_in_unit = value_preferred × factor.
     *
     * @param array<string, float> $units unit => factor
     */
    public static function normalize(float $value, string $unit, array $units): ?float
    {
        $factor = $units[$unit] ?? null;
        if ($factor === null || $factor <= 0) {
            return null;
        }

        return round($value / $factor, 4);
    }

    /**
     * Outside the user's reference range? Only the range the user entered counts (§8.14).
     * "<x" is out only when x ≤ low, ">x" only when x ≥ high.
     */
    public static function isOutOfRange(string $comparator, float $value, ?float $low, ?float $high): bool
    {
        return match ($comparator) {
            '<' => $low !== null && $value <= $low,
            '>' => $high !== null && $value >= $high,
            default => ($low !== null && $value < $low) || ($high !== null && $value > $high),
        };
    }

    /** "4.80" → "4,8" with the language's decimal separator; at most $decimals digits. */
    public static function format(float $value, int $decimals, string $decimalSeparator): string
    {
        $s = number_format($value, $decimals, '.', '');
        if (str_contains($s, '.')) {
            $s = rtrim(rtrim($s, '0'), '.');
        }

        return str_replace('.', $decimalSeparator, $s);
    }
}
