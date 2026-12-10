<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\LocalTime;

/**
 * Geometry for the server-side SVG time-series chart (F17, F19). The view draws it;
 * this class only computes coordinates, so it is easy to test and reuse (PDF, share).
 */
final class LabChart
{
    public const WIDTH = 320;
    public const HEIGHT = 168;
    private const LEFT = 34;
    private const RIGHT = 12;
    private const TOP = 10;
    private const BOTTOM = 140;

    /**
     * @param list<array{date: string, value: float, out?: bool, label?: string}> $points oldest first
     * @param array{0: float|null, 1: float|null}|null $band reference range in the same unit
     * @return array<string, mixed>|null null when there are no points
     */
    public static function build(array $points, ?array $band = null, ?string $from = null, ?string $to = null): ?array
    {
        if ($points === []) {
            return null;
        }
        $from ??= $points[0]['date'];
        $to ??= $points[count($points) - 1]['date'];
        if ($from === $to) {
            $from = LocalTime::addDays($from, -15);
            $to = LocalTime::addDays($to, 15);
        }
        $span = max(1, LocalTime::daysBetween($from, $to));

        $values = array_map(static fn (array $p): float => $p['value'], $points);
        $low = $band[0] ?? null;
        $high = $band[1] ?? null;
        $all = array_merge($values, array_values(array_filter([$low, $high], static fn ($v) => $v !== null)));
        $min = min($all);
        $max = max($all);
        if ($max - $min < 1e-9) {
            $pad = $max == 0.0 ? 1.0 : abs($max) * 0.2;
        } else {
            $pad = ($max - $min) * 0.12;
        }
        $min = max(0.0, $min - $pad);
        $max += $pad;

        $x = static fn (string $date): float => round(self::LEFT + (self::WIDTH - self::LEFT - self::RIGHT) * LocalTime::daysBetween($from, $date) / $span, 1);
        $y = static fn (float $v): float => round(self::BOTTOM - (self::BOTTOM - self::TOP) * ($v - $min) / ($max - $min), 1);

        $coords = [];
        foreach ($points as $i => $p) {
            $coords[] = [
                'x' => $x($p['date']),
                'y' => $y($p['value']),
                'out' => (bool) ($p['out'] ?? false),
                'last' => $i === count($points) - 1,
                'label' => (string) ($p['label'] ?? ''),
            ];
        }
        $path = '';
        foreach ($coords as $i => $c) {
            $path .= ($i === 0 ? 'M' : ' L') . $c['x'] . ' ' . $c['y'];
        }

        $bandGeo = null;
        if ($low !== null || $high !== null) {
            $top = $y($high ?? $max);
            $bottom = $y($low ?? $min);
            $bandGeo = ['x' => self::LEFT, 'y' => $top, 'width' => self::WIDTH - self::LEFT - self::RIGHT, 'height' => max(0.0, round($bottom - $top, 1))];
        }

        $grid = [];
        for ($i = 0; $i <= 2; $i++) {
            $v = $min + ($max - $min) * $i / 2;
            $grid[] = ['y' => $y($v), 'value' => $v];
        }

        return [
            'width' => self::WIDTH,
            'height' => self::HEIGHT,
            'left' => self::LEFT,
            'right' => self::WIDTH - self::RIGHT,
            'bottom' => self::BOTTOM,
            'from' => $from,
            'to' => $to,
            'points' => $coords,
            'path' => $path,
            'band' => $bandGeo,
            'grid' => $grid,
            'ticks' => self::ticks($from, $to, $x),
        ];
    }

    /**
     * Up to 4 month ticks: first day of months spread over the range.
     *
     * @param callable(string): float $x
     * @return list<array{x: float, month: int, year: int}>
     */
    private static function ticks(string $from, string $to, callable $x): array
    {
        $months = [];
        $d = new \DateTimeImmutable(substr($from, 0, 7) . '-01');
        if ($d->format('Y-m-d') < $from) {
            $d = $d->modify('first day of next month');
        }
        while ($d->format('Y-m-d') <= $to) {
            $months[] = $d;
            $d = $d->modify('first day of next month');
        }
        if ($months === []) {
            $months[] = new \DateTimeImmutable($from);
        }
        $step = max(1, (int) ceil(count($months) / 4));
        $out = [];
        foreach ($months as $i => $m) {
            if ($i % $step === 0) {
                $date = max($from, $m->format('Y-m-d'));
                $out[] = ['x' => $x($date), 'month' => (int) $m->format('n'), 'year' => (int) $m->format('Y')];
            }
        }

        return $out;
    }

    /**
     * Dose strip under the chart (F17): which plan was in effect over [$from, $to],
     * as segments with a width in percent.
     *
     * @param list<DosePlan> $plans
     * @return list<array{from: string, to: string, percent: float, summary: array{type: string, targets: array<string, int>}|null, current: bool}>
     */
    public static function doseStrip(array $plans, string $from, string $to): array
    {
        usort($plans, static fn (DosePlan $a, DosePlan $b): int => strcmp($a->effectiveFrom, $b->effectiveFrom));
        $total = LocalTime::daysBetween($from, $to) + 1;
        if ($total <= 0) {
            return [];
        }
        $cuts = [$from];
        foreach ($plans as $p) {
            if ($p->effectiveFrom > $from && $p->effectiveFrom <= $to) {
                $cuts[] = $p->effectiveFrom;
            }
        }
        $segments = [];
        foreach ($cuts as $i => $start) {
            $end = isset($cuts[$i + 1]) ? LocalTime::addDays($cuts[$i + 1], -1) : $to;
            $plan = DosePlan::effectiveOn($plans, $start);
            $summary = $plan?->summary();
            $last = $segments === [] ? null : $segments[count($segments) - 1];
            if ($last !== null && $last['summary'] == $summary) {
                $segments[count($segments) - 1]['to'] = $end;
                continue;
            }
            $segments[] = ['from' => $start, 'to' => $end, 'summary' => $summary, 'current' => false, 'percent' => 0.0];
        }
        foreach ($segments as $i => $s) {
            $segments[$i]['percent'] = round(100 * (LocalTime::daysBetween($s['from'], $s['to']) + 1) / $total, 2);
        }
        if ($segments !== [] && $segments[count($segments) - 1]['summary'] !== null) {
            $segments[count($segments) - 1]['current'] = true;
        }

        return $segments;
    }
}
