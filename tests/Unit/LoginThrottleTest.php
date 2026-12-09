<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\LoginThrottle;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class LoginThrottleTest extends TestCase
{
    /** @return iterable<string, array{int, int}> */
    public static function delays(): iterable
    {
        yield 'no failures' => [0, 0];
        yield '4 failures are free' => [4, 0];
        yield '5th failure waits 30 s' => [5, 30];
        yield '6th failure waits 60 s' => [6, 60];
        yield '7th failure waits 120 s' => [7, 120];
        yield '9th failure waits 480 s' => [9, 480];
        yield 'capped at 15 min' => [10, 900];
        yield 'stays capped' => [40, 900];
    }

    #[DataProvider('delays')]
    public function testDelayAfter(int $failures, int $expected): void
    {
        self::assertSame($expected, LoginThrottle::delayAfter($failures));
    }

    public function testPinRequiresPasswordFromTenFailures(): void
    {
        self::assertFalse(LoginThrottle::pinRequiresPassword(9));
        self::assertTrue(LoginThrottle::pinRequiresPassword(10));
        self::assertTrue(LoginThrottle::pinRequiresPassword(11));
    }

    public function testLockUntilAndSecondsLeft(): void
    {
        $now = 1_800_000_000;
        self::assertNull(LoginThrottle::lockUntil(3, $now));

        $until = LoginThrottle::lockUntil(5, $now);
        self::assertSame(gmdate('Y-m-d H:i:s', $now + 30), $until);
        self::assertSame(30, LoginThrottle::secondsLeft($until, $now));
        self::assertSame(10, LoginThrottle::secondsLeft($until, $now + 20));
        self::assertSame(0, LoginThrottle::secondsLeft($until, $now + 31));
        self::assertSame(0, LoginThrottle::secondsLeft(null, $now));
    }
}
