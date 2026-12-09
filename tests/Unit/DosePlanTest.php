<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\DosePlan;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class DosePlanTest extends TestCase
{
    /** @return list<array{strength_id: int, ug: int, qty: int}> */
    private static function t(int ...$ugs): array
    {
        return array_map(static fn (int $ug): array => ['strength_id' => $ug, 'ug' => $ug, 'qty' => 1], $ugs);
    }

    public function testDaily(): void
    {
        $plan = new DosePlan(DosePlan::DAILY, '2026-12-01', ['all' => self::t(150, 50)]);
        self::assertSame(200, $plan->targetFor('2026-12-09'));
        self::assertSame(['type' => 'daily', 'targets' => ['all' => 200]], $plan->summary());
        self::assertEqualsCanonicalizing([150, 50], $plan->strengthIds());
    }

    public function testWeeklyUsesIsoWeekday(): void
    {
        $sets = [];
        foreach (range(1, 7) as $d) {
            $sets[(string) $d] = $d >= 6 ? self::t(150) : self::t(150, 50);
        }
        $plan = new DosePlan(DosePlan::WEEKLY, '2026-12-01', $sets);
        self::assertSame(200, $plan->targetFor('2026-12-11')); // Friday
        self::assertSame(150, $plan->targetFor('2026-12-12')); // Saturday
        self::assertSame(150, $plan->targetFor('2026-12-13')); // Sunday
        self::assertSame(200, $plan->targetFor('2026-12-14')); // Monday
    }

    public function testAlternateStartsWithAOnTheEffectiveDay(): void
    {
        $plan = new DosePlan(DosePlan::ALTERNATE, '2026-12-01', ['a' => self::t(200), 'b' => self::t(150)]);
        self::assertSame(200, $plan->targetFor('2026-12-01'));
        self::assertSame(150, $plan->targetFor('2026-12-02'));
        self::assertSame(200, $plan->targetFor('2026-12-03'));
        self::assertSame(150, $plan->targetFor('2027-01-01')); // 31 days later: odd → B
    }

    public function testJsonRoundTrip(): void
    {
        $plan = new DosePlan(DosePlan::ALTERNATE, '2026-12-01', ['a' => self::t(200), 'b' => self::t(150)], 7, 'Ornek not');
        $copy = DosePlan::fromRow([
            'plan_type' => 'alternate', 'effective_from' => '2026-12-01', 'plan' => $plan->toJson(),
            'medication_id' => 7, 'note' => 'Ornek not',
        ]);
        self::assertSame($plan->sets, $copy->sets);
        self::assertSame(7, $copy->medicationId);
        self::assertSame('Ornek not', $copy->note);

        // v0.2.0 rows (daily, with an extra target_ug key) still load.
        $legacy = DosePlan::fromRow([
            'plan_type' => 'daily', 'effective_from' => '2026-11-14',
            'plan' => '{"target_ug":200,"tablets":[{"strength_id":3,"ug":150,"qty":1},{"strength_id":1,"ug":50,"qty":1}]}',
        ]);
        self::assertSame(200, $legacy->targetFor('2026-12-09'));
    }

    public function testEffectiveOn(): void
    {
        $a = new DosePlan(DosePlan::DAILY, '2025-03-03', ['all' => self::t(150)]);
        $b = new DosePlan(DosePlan::DAILY, '2026-11-14', ['all' => self::t(150, 50)]);
        self::assertNull(DosePlan::effectiveOn([$b, $a], '2025-03-02'));
        self::assertSame($a, DosePlan::effectiveOn([$b, $a], '2026-11-13'));
        self::assertSame($b, DosePlan::effectiveOn([$b, $a], '2026-11-14'));
    }

    public function testUnknownTypeIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new DosePlan('monthly', '2026-12-01', []);
    }
}
