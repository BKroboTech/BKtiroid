<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\DoseLogRepository;
use App\Repositories\DosePlanRepository;
use App\Repositories\SettingsRepository;
use App\Support\LocalTime;
use DateTimeImmutable;

/**
 * Calendar (F10) and period summaries (F11) for week, month and year views.
 */
final class CalendarService
{
    public const VIEWS = ['week', 'month', 'year'];
    public const HEATMAP_WEEKS = 5;

    public function __construct(
        private DosePlanRepository $plans,
        private DoseLogRepository $logs,
        private SettingsRepository $settings,
        private DoseService $doses,
        private ?string $utcNow = null,
    ) {
    }

    /**
     * @param array<string, mixed> $user
     * @return array<string, mixed>
     */
    public function build(array $user, string $view, ?string $anchor): array
    {
        $uid = (int) $user['id'];
        $tz = (string) ($user['timezone'] ?? '');
        $now = LocalTime::now($tz, $this->utcNow);
        $today = $now->format('Y-m-d');
        $view = in_array($view, self::VIEWS, true) ? $view : 'month';
        $anchor = $anchor !== null && LocalTime::isDate($anchor) ? $anchor : $today;

        [$from, $to, $prev, $next] = self::period($view, $anchor);
        $weekStart = self::monday($today);
        $heatFrom = LocalTime::addDays($weekStart, -7 * (self::HEATMAP_WEEKS - 1));
        $heatTo = LocalTime::addDays($weekStart, 6);

        $trackingStart = $this->doses->trackingStart($uid);
        $plans = $this->plans->all($uid);
        $rangeFrom = min($from, $heatFrom, $trackingStart ?? $today);
        $rangeTo = max($to, $heatTo, $today);
        $totals = $this->logs->totalsByDate($uid, $rangeFrom, $rangeTo);
        $days = DoseRules::days($from, $to, $today, $trackingStart, $plans, $totals);

        $finalAlert = (string) $this->settings->get($uid, 'final_alert_time');

        return [
            'view' => $view,
            'today' => $today,
            'anchor' => $anchor,
            'from' => $from,
            'to' => $to,
            'prev' => $prev,
            'next' => $next,
            'days' => $days,
            'weeks' => self::monthWeeks($view, $from, $to),
            'summary' => DoseRules::summarize($days),
            'streak' => $trackingStart === null ? 0 : DoseRules::streak($today, $trackingStart, $totals),
            'current_gap' => DoseRules::currentGap($today, $trackingStart, $totals, $now->format('H:i') >= $finalAlert),
            'heatmap' => DoseRules::days($heatFrom, $heatTo, $today, $trackingStart, $plans, $totals),
            'week_strip' => DoseRules::days($weekStart, LocalTime::addDays($weekStart, 6), $today, $trackingStart, $plans, $totals),
            'tracking_start' => $trackingStart,
        ];
    }

    /**
     * Start, end and neighbouring anchors of the period that contains $anchor.
     *
     * @return array{string, string, string, string}
     */
    public static function period(string $view, string $anchor): array
    {
        $d = new DateTimeImmutable($anchor);

        return match ($view) {
            'week' => [
                self::monday($anchor),
                LocalTime::addDays(self::monday($anchor), 6),
                LocalTime::addDays(self::monday($anchor), -7),
                LocalTime::addDays(self::monday($anchor), 7),
            ],
            'year' => [
                $d->format('Y') . '-01-01',
                $d->format('Y') . '-12-31',
                ((int) $d->format('Y') - 1) . '-01-01',
                ((int) $d->format('Y') + 1) . '-01-01',
            ],
            default => [
                $d->format('Y-m-01'),
                $d->format('Y-m-t'),
                $d->modify('first day of previous month')->format('Y-m-d'),
                $d->modify('first day of next month')->format('Y-m-d'),
            ],
        };
    }

    public static function monday(string $date): string
    {
        $n = (int) (new DateTimeImmutable($date))->format('N');

        return LocalTime::addDays($date, 1 - $n);
    }

    /**
     * Month grid rows (Monday first); null marks a padding cell. For the year view one
     * grid per month, keyed by "Y-m".
     *
     * @return array<string, list<list<?string>>>
     */
    public static function monthWeeks(string $view, string $from, string $to): array
    {
        if ($view === 'week') {
            return [];
        }
        $grids = [];
        $month = new DateTimeImmutable($from);
        while ($month->format('Y-m-d') <= $to) {
            $first = $month->format('Y-m-01');
            $last = $month->format('Y-m-t');
            $cells = array_fill(0, (int) $month->format('N') - 1, null);
            for ($d = $first; $d <= $last; $d = LocalTime::addDays($d, 1)) {
                $cells[] = $d;
            }
            while (count($cells) % 7 !== 0) {
                $cells[] = null;
            }
            $grids[$month->format('Y-m')] = array_chunk($cells, 7);
            $month = $month->modify('first day of next month');
        }

        return $grids;
    }
}
