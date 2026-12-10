<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\AppointmentRepository;
use App\Repositories\AttachmentRepository;
use App\Repositories\DoseLogRepository;
use App\Repositories\DosePlanRepository;
use App\Repositories\LabRepository;
use App\Repositories\LabTestRepository;
use App\Repositories\MedicationRepository;
use App\Repositories\SettingsRepository;
use App\Repositories\ShareLinkRepository;
use App\Repositories\WeightRepository;
use App\Support\App;
use App\Support\Database;
use App\Support\LocalTime;

/**
 * Doctor view, PDF report data and share links (F27–F29).
 */
final class DoctorService
{
    public const PERIODS = [30, 90, 180, 365];
    public const DEFAULT_PERIOD = 90;
    public const SHARE_DAYS = [1, 7, 30];
    public const DEFAULT_SHARE_DAYS = 7;
    public const MAX_REPORT_DAYS = 366;

    private DoseService $doses;
    private LabService $labs;

    public function __construct(private Database $db, private ?string $utcNow = null)
    {
        $medications = new MedicationRepository($db);
        $plans = new DosePlanRepository($db);
        $this->doses = new DoseService($medications, $plans, new DoseLogRepository($db), new SettingsRepository($db), $utcNow);
        $this->labs = new LabService(
            new LabTestRepository($db), new LabRepository($db), new AttachmentRepository($db), new WeightRepository($db),
            $plans, new LabCatalog(), new AttachmentStore(), $utcNow
        );
    }

    public static function make(): self
    {
        return new self(App::db());
    }

    public function labs(): LabService
    {
        return $this->labs;
    }

    /** Period length in days from user input (falls back to the default). */
    public static function period(?string $value): int
    {
        $n = (int) $value;

        return in_array($n, self::PERIODS, true) ? $n : self::DEFAULT_PERIOD;
    }

    /**
     * Everything the doctor view shows (F27).
     *
     * @param array<string, mixed> $user
     * @return array<string, mixed>
     */
    public function page(array $user, int $periodDays): array
    {
        $uid = (int) $user['id'];
        $today = $this->doses->todayDate($user);
        $from = LocalTime::addDays($today, -($periodDays - 1));

        return $this->overview($user, $today) + [
            'period' => ['days' => $periodDays, 'from' => $from, 'to' => $today],
            'stats' => DoseRules::summarize($this->days($user, $from, $today)),
            'labs' => $this->labSeries($user),
            'documents' => array_map(fn (array $a): array => $a + ['local' => $this->labs->local($user, (string) $a['taken_at'])], (new AttachmentRepository($this->db))->recent($uid, 10)),
            'weight' => $this->weight($user),
            'appointments' => array_map(static function (array $a) use ($today): array {
                $a['days'] = LocalTime::daysBetween($today, (string) $a['local_date']);

                return $a;
            }, (new AppointmentRepository($this->db))->upcoming($uid, $today)),
        ];
    }

    /**
     * Data for the PDF report over [from, to] (F28).
     *
     * @param array<string, mixed> $user
     * @return array<string, mixed>
     */
    public function report(array $user, string $from, string $to): array
    {
        $today = $this->doses->todayDate($user);
        $days = $this->days($user, $from, $to);
        $labs = [];
        foreach ($this->labSeries($user) as $series) {
            $rows = array_values(array_filter($series['rows'], static fn (array $r): bool => $r['date'] >= $from && $r['date'] <= $to));
            if ($rows !== []) {
                $labs[] = ['rows' => $rows] + $series;
            }
        }
        $weight = $this->weight($user);
        $weightRows = $weight === null ? [] : array_values(array_filter($weight['rows'], static fn (array $r): bool => $r['date'] >= $from && $r['date'] <= $to));

        return $this->overview($user, $today) + [
            'name' => trim((string) ($user['name'] ?? '')),
            'from' => $from,
            'to' => $to,
            'days' => array_reverse($days, true),
            'stats' => DoseRules::summarize($days),
            'labs' => $labs,
            'weight' => $weightRows === [] ? null : ['rows' => $weightRows] + $weight,
            'generated' => LocalTime::now((string) $user['timezone'], $this->utcNow),
        ];
    }

    /**
     * Validates a report range. Returns [from, to] or an error key.
     *
     * @param array<string, mixed> $user
     * @return array{0: string, 1: string}|string
     */
    public function reportRange(array $user, string $from, string $to): array|string
    {
        $today = $this->doses->todayDate($user);
        if (!LocalTime::isDate($from) || !LocalTime::isDate($to) || $from > $to || $to > $today) {
            return 'doctor.error.range';
        }
        if (LocalTime::daysBetween($from, $to) >= self::MAX_REPORT_DAYS) {
            return 'doctor.error.range_long';
        }

        return [$from, $to];
    }

    /** @param array<string, mixed> $user */
    public function today(array $user): string
    {
        return $this->doses->todayDate($user);
    }

    // ---------- Share links (F29) ----------

    /** @param array<string, mixed> $user */
    public function createShare(array $user, int $days): ?string
    {
        if (!in_array($days, self::SHARE_DAYS, true)) {
            return null;
        }
        $now = $this->utc();
        $expires = gmdate('Y-m-d H:i:s', strtotime($now . ' UTC') + $days * 86400);

        return (new ShareLinkRepository($this->db))->create((int) $user['id'], $days, $expires, $now);
    }

    /**
     * @param array<string, mixed> $user
     * @return list<array<string, mixed>>
     */
    public function shares(array $user): array
    {
        $tz = (string) $user['timezone'];

        return array_map(static function (array $l) use ($tz): array {
            $l['expires_local'] = LocalTime::fromUtc((string) $l['expires_at'], $tz);
            $l['opened_local'] = $l['last_opened_at'] === null ? null : LocalTime::fromUtc((string) $l['last_opened_at'], $tz);

            return $l;
        }, (new ShareLinkRepository($this->db))->active((int) $user['id'], $this->utc()));
    }

    /** @param array<string, mixed> $user */
    public function revokeShare(array $user, int $id): bool
    {
        return (new ShareLinkRepository($this->db))->revoke((int) $user['id'], $id, $this->utc());
    }

    /**
     * Resolves a share token: 'ok' (with link), 'gone' (expired or revoked) or 'missing'.
     *
     * @return array{status: string, link: array<string, mixed>|null}
     */
    public function resolveShare(string $token, bool $countOpen): array
    {
        if (!preg_match('/^[A-Za-z0-9_-]{32}$/', $token)) {
            return ['status' => 'missing', 'link' => null];
        }
        $repo = new ShareLinkRepository($this->db);
        $link = $repo->findByToken($token);
        if ($link === null) {
            return ['status' => 'missing', 'link' => null];
        }
        if ($link['revoked_at'] !== null || (string) $link['expires_at'] <= $this->utc()) {
            return ['status' => 'gone', 'link' => $link];
        }
        if ($countOpen) {
            $repo->recordOpen((int) $link['id'], $this->utc());
        }

        return ['status' => 'ok', 'link' => $link];
    }

    // ---------- Internals ----------

    /**
     * Medication, today's dose and the change timeline.
     *
     * @param array<string, mixed> $user
     * @return array<string, mixed>
     */
    private function overview(array $user, string $today): array
    {
        $uid = (int) $user['id'];
        $medication = (new MedicationRepository($this->db))->active($uid);
        $plan = (new DosePlanRepository($this->db))->effectiveOn($uid, $today);
        if ($plan !== null && $medication !== null && $plan->medicationId !== (int) $medication['id']) {
            $plan = null;
        }

        return [
            'today' => $today,
            'medication' => $medication,
            'plan' => $plan,
            'target' => $plan?->targetFor($today),
            'tablets' => $plan?->tabletsFor($today) ?? [],
            'since' => $plan?->effectiveFrom,
            'since_days' => $plan === null ? null : max(0, LocalTime::daysBetween($plan->effectiveFrom, $today)),
            'started_days' => $medication === null ? null : max(0, LocalTime::daysBetween((string) $medication['started_on'], $today)),
            'events' => MedicationTimeline::events($uid, $this->db),
        ];
    }

    /**
     * @param array<string, mixed> $user
     * @return array<string, array{status: string, total: int, target: ?int}>
     */
    private function days(array $user, string $from, string $to): array
    {
        $uid = (int) $user['id'];

        return DoseRules::days(
            $from,
            $to,
            $this->doses->todayDate($user),
            $this->doses->trackingStart($uid),
            (new DosePlanRepository($this->db))->all($uid),
            (new DoseLogRepository($this->db))->totalsByDate($uid, $from, $to)
        );
    }

    /**
     * Chart series for every visible test that has results.
     *
     * @param array<string, mixed> $user
     * @return list<array<string, mixed>>
     */
    private function labSeries(array $user): array
    {
        $withData = (new LabRepository($this->db))->testIdsWithResults((int) $user['id']);
        $out = [];
        foreach ($this->labs->tests($user) as $test) {
            if ($test['visible'] && in_array($test['id'], $withData, true)) {
                $out[] = ['test' => $test] + $this->labs->series($user, $test);
            }
        }

        return $out;
    }

    /**
     * @param array<string, mixed> $user
     * @return array<string, mixed>|null
     */
    private function weight(array $user): ?array
    {
        $w = $this->labs->weightSeries($user);

        return $w['rows'] === [] ? null : $w;
    }

    private function utc(): string
    {
        return $this->utcNow ?? gmdate('Y-m-d H:i:s');
    }
}
