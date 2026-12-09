<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\DoseLogRepository;
use App\Repositories\DosePlanRepository;
use App\Repositories\MedicationRepository;
use App\Repositories\SettingsRepository;
use App\Support\LocalTime;

/**
 * "Bugün" screen logic: dose logging, double-dose guard, undo, time edit, streak
 * (F01–F04, F12). Only today's entries can be changed here; older days arrive with F13.
 */
final class DoseService
{
    public const TRACKING_START_KEY = 'tracking_started_on';

    public function __construct(
        private MedicationRepository $medications,
        private DosePlanRepository $plans,
        private DoseLogRepository $logs,
        private SettingsRepository $settings,
        private ?string $utcNow = null,
    ) {
    }

    /**
     * Everything the Today screen needs.
     *
     * @param array<string, mixed> $user
     * @return array<string, mixed>
     */
    public function today(array $user): array
    {
        $uid = (int) $user['id'];
        $tz = (string) ($user['timezone'] ?? '');
        $now = LocalTime::now($tz, $this->utcNow);
        $today = $now->format('Y-m-d');

        $medication = $this->medications->active($uid);
        $strengths = $medication === null ? [] : $this->medications->strengths((int) $medication['id'], true);
        $plan = $this->plans->effectiveOn($uid, $today);
        if ($plan !== null && $medication !== null && (int) ($plan['medication_id'] ?? 0) !== (int) $medication['id']) {
            $plan = null; // plan belongs to a previous medication; a new one is needed
        }
        $target = $plan === null ? null : (int) $plan['data']['target_ug'];

        $entries = $this->logs->forDate($uid, $today);
        $total = 0;
        $units = []; // strength id => list of single-tablet units
        foreach ($entries as $entry) {
            $total += (int) $entry['dose_ug'] * (int) $entry['quantity'];
            for ($i = 0; $i < (int) $entry['quantity']; $i++) {
                $units[(int) ($entry['strength_id'] ?? 0)][] = $entry;
            }
        }

        // Planned tablet rows (one row per tablet), matched with today's units.
        $rows = [];
        $plannedCount = 0;
        $takenPlanned = 0;
        foreach ($plan['data']['tablets'] ?? [] as $tablet) {
            for ($k = 0; $k < $tablet['qty']; $k++) {
                $units[$tablet['strength_id']] ??= [];
                $unit = array_shift($units[$tablet['strength_id']]);
                $rows[] = $this->row($tablet['strength_id'], $tablet['ug'], $unit, $tz, true);
                $plannedCount++;
                $takenPlanned += $unit !== null ? 1 : 0;
            }
        }
        $extra = [];
        foreach ($units as $strengthId => $list) {
            foreach ($list as $unit) {
                $extra[] = $this->row((int) $strengthId, (int) $unit['dose_ug'], $unit, $tz, false);
            }
        }

        $firstTaken = $entries === [] ? null : LocalTime::fromUtc((string) $entries[0]['taken_at'], $tz)->format('H:i');
        foreach ($entries as $entry) {
            $t = LocalTime::fromUtc((string) $entry['taken_at'], $tz)->format('H:i');
            $firstTaken = $t < $firstTaken ? $t : $firstTaken;
        }

        $trackingStart = $this->settings->get($uid, self::TRACKING_START_KEY);
        $streak = 0;
        if ($trackingStart !== null && LocalTime::isDate($trackingStart)) {
            $streak = DoseRules::streak($today, $trackingStart, $this->logs->totalsByDate($uid, $trackingStart, $today));
        }

        $setup = null;
        if ($medication === null) {
            $setup = 'medication';
        } elseif ($strengths === []) {
            $setup = 'strengths';
        } elseif ($plan === null) {
            $setup = 'plan';
        }

        return [
            'today' => $today,
            'now' => $now,
            'medication' => $medication,
            'strengths' => $strengths,
            'plan' => $plan,
            'target_ug' => $target,
            'total_ug' => $total,
            'card' => DoseRules::cardState($total, $target),
            'progress' => DoseRules::progressPercent($total, $target),
            'rows' => $rows,
            'extra' => $extra,
            'planned_count' => $plannedCount,
            'taken_planned' => $takenPlanned,
            'first_taken' => $firstTaken,
            'entries' => $entries,
            'streak' => $streak,
            'setup' => $setup,
            'reminder_time' => (string) $this->settings->get($uid, 'reminder_time'),
        ];
    }

    /**
     * Logs one tablet of $strengthId. Returns ['status' => 'ok'|'confirm'|'invalid', ...].
     * Without $confirmed, a duplicate or over-target entry is not saved (F03).
     *
     * @param array<string, mixed> $user
     * @return array<string, mixed>
     */
    public function take(array $user, int $strengthId, bool $confirmed): array
    {
        $uid = (int) $user['id'];
        $tz = (string) ($user['timezone'] ?? '');
        $state = $this->today($user);
        $medication = $state['medication'];
        $strength = $this->medications->findStrength($uid, $strengthId);
        if ($medication === null || $strength === null || (int) $strength['medication_id'] !== (int) $medication['id']) {
            return ['status' => 'invalid'];
        }
        $ug = (int) $strength['strength_ug'];

        $logged = 0;
        $lastTime = null;
        foreach ($state['entries'] as $entry) {
            if ((int) ($entry['strength_id'] ?? 0) === $strengthId) {
                $logged += (int) $entry['quantity'];
                $lastTime = LocalTime::fromUtc((string) $entry['taken_at'], $tz)->format('H:i');
            }
        }
        $planned = 0;
        foreach ($state['plan']['data']['tablets'] ?? [] as $tablet) {
            $planned += $tablet['strength_id'] === $strengthId ? $tablet['qty'] : 0;
        }

        $reasons = DoseRules::confirmReasons($logged, $planned, $state['total_ug'], $ug, $state['target_ug']);
        if ($reasons !== [] && !$confirmed) {
            return [
                'status' => 'confirm',
                'reasons' => $reasons,
                'strength' => $strength,
                'last_time' => $lastTime,
                'new_total' => $state['total_ug'] + $ug,
                'target_ug' => $state['target_ug'],
            ];
        }

        $this->add($uid, (int) $medication['id'], $strengthId, $ug, $state['today']);

        return ['status' => 'ok'];
    }

    /**
     * "Aldım": logs every planned tablet that is not logged yet. Returns how many were added.
     *
     * @param array<string, mixed> $user
     */
    public function takeAll(array $user): int
    {
        $state = $this->today($user);
        if ($state['medication'] === null) {
            return 0;
        }
        $added = 0;
        foreach ($state['rows'] as $row) {
            if (!$row['taken']) {
                $this->add((int) $user['id'], (int) $state['medication']['id'], $row['strength_id'], $row['ug'], $state['today']);
                $added++;
            }
        }

        return $added;
    }

    /**
     * "Geri al": removes the most recently added entry of today (F04).
     *
     * @param array<string, mixed> $user
     */
    public function undoLast(array $user): bool
    {
        $uid = (int) $user['id'];
        $last = $this->logs->lastAdded($uid, LocalTime::today((string) ($user['timezone'] ?? ''), $this->utcNow));

        return $last !== null && $this->logs->delete($uid, (int) $last['id']);
    }

    /**
     * Removes one of today's entries (F04).
     *
     * @param array<string, mixed> $user
     */
    public function delete(array $user, int $logId): bool
    {
        $uid = (int) $user['id'];
        $entry = $this->logs->find($uid, $logId);
        $today = LocalTime::today((string) ($user['timezone'] ?? ''), $this->utcNow);
        if ($entry === null || (string) $entry['local_date'] !== $today) {
            return false;
        }

        return $this->logs->delete($uid, $logId);
    }

    /**
     * "Saati düzenle": sets the time of today's entries. Times must not be in the future.
     *
     * @param array<string, mixed> $user
     * @param array<int, string> $times log id => "HH:MM"
     * @return bool false when any time is invalid (nothing is saved then)
     */
    public function updateTimes(array $user, array $times): bool
    {
        $uid = (int) $user['id'];
        $tz = (string) ($user['timezone'] ?? '');
        $now = LocalTime::now($tz, $this->utcNow);
        $today = $now->format('Y-m-d');
        $nowUtc = $now->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s');

        $updates = [];
        foreach ($times as $id => $hhmm) {
            $entry = $this->logs->find($uid, (int) $id);
            $utc = LocalTime::localToUtc($today, $hhmm, $tz);
            if ($entry === null || (string) $entry['local_date'] !== $today || $utc === null || $utc > $nowUtc) {
                return false;
            }
            $current = LocalTime::fromUtc((string) $entry['taken_at'], $tz)->format('H:i');
            if ($current !== $hhmm) {
                $updates[(int) $id] = $utc;
            }
        }
        foreach ($updates as $id => $utc) {
            $this->logs->updateTakenAt($uid, $id, $utc);
        }

        return true;
    }

    private function add(int $userId, int $medicationId, int $strengthId, int $ug, string $today): void
    {
        $nowUtc = (new \DateTimeImmutable($this->utcNow ?? 'now', new \DateTimeZone('UTC')))->format('Y-m-d H:i:s');
        $this->logs->add($userId, $medicationId, $strengthId, $ug, 1, $today, $nowUtc, 'tap');
    }

    /**
     * @param array<string, mixed>|null $unit
     * @return array<string, mixed>
     */
    private function row(int $strengthId, int $ug, ?array $unit, string $tz, bool $planned): array
    {
        return [
            'strength_id' => $strengthId,
            'ug' => $ug,
            'taken' => $unit !== null,
            'log_id' => $unit === null ? null : (int) $unit['id'],
            'time' => $unit === null ? null : LocalTime::fromUtc((string) $unit['taken_at'], $tz)->format('H:i'),
            'planned' => $planned,
        ];
    }
}
