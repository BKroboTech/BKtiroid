<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\DosePlan;
use App\Services\LabChart;
use PHPUnit\Framework\TestCase;

final class LabChartTest extends TestCase
{
    public function testGeometry(): void
    {
        $chart = LabChart::build([
            ['date' => '2026-03-01', 'value' => 1.0],
            ['date' => '2026-06-01', 'value' => 2.0, 'out' => true],
            ['date' => '2026-11-12', 'value' => 4.8],
        ], [0.27, 4.2]);
        self::assertNotNull($chart);
        $pts = $chart['points'];
        self::assertCount(3, $pts);
        self::assertSame((float) $chart['left'], $pts[0]['x'], 'First point on the left edge.');
        self::assertSame((float) $chart['right'], $pts[2]['x'], 'Last point on the right edge.');
        self::assertGreaterThan($pts[2]['y'], $pts[0]['y'], 'Higher value is drawn higher (smaller y).');
        self::assertTrue($pts[1]['out']);
        self::assertTrue($pts[2]['last']);
        self::assertStringStartsWith('M', $chart['path']);
        self::assertNotNull($chart['band']);
        self::assertGreaterThan(0, $chart['band']['height']);
        self::assertLessThanOrEqual(4, count($chart['ticks']));
        self::assertSame(3, $chart['ticks'][0]['month']);
        self::assertCount(3, $chart['grid']);
        self::assertNull(LabChart::build([]));
    }

    public function testSinglePointIsPadded(): void
    {
        $chart = LabChart::build([['date' => '2026-11-12', 'value' => 72.5]]);
        self::assertSame('2026-10-28', $chart['from']);
        self::assertSame('2026-11-27', $chart['to']);
        self::assertGreaterThan($chart['left'], $chart['points'][0]['x']);
        self::assertNull($chart['band']);
    }

    public function testDoseStrip(): void
    {
        $t = static fn (int $ug): array => [['strength_id' => 1, 'ug' => $ug, 'qty' => 1]];
        $plans = [
            new DosePlan(DosePlan::DAILY, '2026-01-01', ['all' => $t(150)]),
            new DosePlan(DosePlan::DAILY, '2026-03-01', ['all' => $t(150)]), // same dose: merged
            new DosePlan(DosePlan::DAILY, '2026-11-01', ['all' => $t(200)]),
        ];
        $strip = LabChart::doseStrip($plans, '2026-01-01', '2026-11-30');
        self::assertCount(2, $strip);
        self::assertSame(['all' => 150], $strip[0]['summary']['targets']);
        self::assertSame('2026-10-31', $strip[0]['to']);
        self::assertTrue($strip[1]['current']);
        self::assertFalse($strip[0]['current']);
        self::assertEqualsWithDelta(100.0, $strip[0]['percent'] + $strip[1]['percent'], 0.05);

        // Before the first plan: a "no plan" segment.
        $strip = LabChart::doseStrip($plans, '2025-12-01', '2026-01-31');
        self::assertNull($strip[0]['summary']);
        self::assertSame('2025-12-31', $strip[0]['to']);
    }
}
