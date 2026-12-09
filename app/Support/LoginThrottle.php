<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Brute-force protection rules (SPEC §10.2).
 *
 * PIN: from the 5th consecutive failure on, an increasing wait
 * (30 s, 60 s, 120 s … capped at 15 min); at 10 failures the PIN is
 * disabled and the account password is required.
 * Password: same increasing wait from the 5th failure, never disabled.
 */
final class LoginThrottle
{
    public const FREE_ATTEMPTS = 4;
    public const PIN_MAX_FAILURES = 10;
    public const BASE_DELAY = 30;
    public const MAX_DELAY = 900;

    /** Seconds to wait after the given number of consecutive failures. */
    public static function delayAfter(int $failures): int
    {
        if ($failures <= self::FREE_ATTEMPTS) {
            return 0;
        }
        $exponent = min($failures - self::FREE_ATTEMPTS - 1, 10);

        return min(self::BASE_DELAY * (2 ** $exponent), self::MAX_DELAY);
    }

    public static function pinRequiresPassword(int $failures): bool
    {
        return $failures >= self::PIN_MAX_FAILURES;
    }

    /** Remaining lock seconds, or 0 when not locked. */
    public static function secondsLeft(?string $lockedUntilUtc, ?int $now = null): int
    {
        if ($lockedUntilUtc === null || $lockedUntilUtc === '') {
            return 0;
        }
        $until = strtotime($lockedUntilUtc . ' UTC');
        if ($until === false) {
            return 0;
        }

        return max(0, $until - ($now ?? time()));
    }

    public static function lockUntil(int $failures, ?int $now = null): ?string
    {
        $delay = self::delayAfter($failures);

        return $delay === 0 ? null : gmdate('Y-m-d H:i:s', ($now ?? time()) + $delay);
    }
}
