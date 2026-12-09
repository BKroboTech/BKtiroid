<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\DoseLogRepository;
use App\Repositories\DosePlanRepository;
use App\Repositories\InventoryRepository;
use App\Repositories\MedicationRepository;
use App\Repositories\SettingsRepository;
use App\Support\LocalTime;
use DateTimeZone;

/**
 * Dose logging for today and the edit window (F01–F04, F12, F13).
 * Days inside the edit window (today and the previous N−1 days) can be changed;
 * older days are read-only. Entries added for past days are marked 'backfill'.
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
        private ?InventoryRepository $inventory = null,
    ) {
    }

    /** @param array<string, mixed> $user */
    public function todayDate(array $user): string
    {
        return LocalTime::today($this->tz($user), $this->utcNow);
    }

    /** Edit window in days, today included (SPEC §8.12). @param array<string, mixed> $user */
    public function editWindow(array $user): int
    {
        return max(1, (int) ($this->settings->get((int) $user['id'], 'edit_window_days') ?? 7));
    }

    /** @param array<string, mixed> $user */
    public function isEditable(array $user, string $date): bool
    {
        $today = $this->todayDate($user);

        return LocalTime::isDate($date) && $date <= $today && LocalTime::daysBetween($date, $today) < $this->editWindow($user);
    }

    /**
     * State of one day: plan, entries, checklist rows, card state.
     *
     * @param array<string, mixed> $user
     * @return array<string, mixed>
     */
    public function day(array $user, string $date): array
    {
        $uid = (int) $user['id'];
        $tz = $this->tz($user);
        $now = LocalTime::now($tz, $this->utcNow);
        $today = $now->format('Y-m-d');

        $medication = $this->medications->active($uid);
        $strengths = $medication === null ? [] : $this->medications->strengths((int) $medication['id'], true);
        $plan = $this->plans->effectiveOn($uid, $date);
        if ($date === $today && $plan !== null && $medication !== null && $plan->medicationId !== (int) $medication['id']) {
            $plan = null; // plan of a previous medication; a new one is needed
        }
        $tablets = $plan?->tabletsFor($date) ?? [];
        $target = $plan === null ? null : DosePlan::total($tablets);

        $entries = $this->logs->forDate($uid, $date);
        $total = 0;
        $units = []; // strength id => list of single-tablet units
        foreach ($entries as $entry) {
            $total += (int) $entry['dose_ug'] * (int) $entry['quantity'];
            for ($i = 0; $i < (int) $entry['quantity']; $i++) {
                $units[(int) ($entry['strength_id'] ?? 0)][] = $entry;
            }
        }

        $rows = [];
        $plannedCount = 0;
        $takenPlanned = 0;
        foreach ($tablets as $tablet) {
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

        $firstTaken = null;
        foreach ($entries as $entry) {
            $t = LocalTime::fromUtc((string) $entry['taken_at'], $tz)->format('H:i');
            $firstTaken = $firstTaken === null || $t < $firstTaken ? $t : $firstTaken;
        }

        $setup = null;
        if ($medication === null) {
            $setup = 'medication';
        } elseif ($strengths === []) {
            $setup = 'strengths';
        } elseif ($plan === null && $date === $today) {
            $setup = 'plan';
        }

        $trackingStart = $this->trackingStart($uid);

        return [
            'date' => $date,
            'today' => $today,
            'now' => $now,
            'medication' => $medication,
            'strengths' => $strengths,
            'plan' => $plan,
            'tablets' => $tablets,
            'target_ug' => $target,
            'total_ug' => $total,
            'status' => DoseRules::dayStatus($date, $today, $trackingStart, $total, $target),
            'card' => DoseRules::cardState($total, $target),
            'progress' => DoseRules::progressPercent($total, $target),
            'rows' => $rows,
            'extra' => $extra,
            'planned_count' => $plannedCount,
            'taken_planned' => $takenPlanned,
            'first_taken' => $firstTaken,
            'entries' => $entries,
            'setup' => $setup,
            'editable' => $this->isEditable($user, $date),
            'edit_window' => $this->editWindow($user),
            'reminder_time' => (string) $this->settings->get($uid, 'reminder_time'),
        ];
    }

    /**
     * Everything the Today screen needs (day state + streak).
     *
     * @param array<string, mixed> $user
     * @return array<string, mixed>
     */
    public function today(array $user): array
    {
        $state = $this->day($user, $this->todayDate($user));
        $uid = (int) $user['id'];
        $trackingStart = $this->trackingStart($uid);
        $state['streak'] = $trackingStart === null ? 0
            : DoseRules::streak($state['today'], $trackingStart, $this->logs->totalsByDate($uid, $trackingStart, $state['today']));

        return $state;
    }

    /**
     * Logs one tablet of $strengthId on $date (default today). Returns
     * ['status' => 'ok'|'confirm'|'invalid', ...]. Without $confirmed, a duplicate or
     * over-target entry is not saved (F03). $time ("HH:MM") is used for past days.
     *
     * @param array<string, mixed> $user
     * @return array<string, mixed>
     */
    public function take(array $user, int $strengthId, bool $confirmed, ?string $date = null, ?string $time = null): array
    {
        $uid = (int) $user['id'];
        $date ??= $this->todayDate($user);
        if (!$this->isEditable($user, $date)) {
            return ['status' => 'invalid'];
        }
        $state = $this->day($user, $date);
        $medication = $state['medication'];
        $strength = $this->medications->findStrength($uid, $strengthId);
        if ($medication === null || $strength === null || (int) $strength['medication_id'] !== (int) $medication['id']) {
            return ['status' => 'invalid'];
        }
        $takenAt = $this->takenAt($user, $date, $time, $state['reminder_time']);
        if ($takenAt === null) {
            return ['status' => 'invalid_time'];
        }
        $ug = (int) $strength['strength_ug'];

        $logged = 0;
        $lastTime = null;
        foreach ($state['entries'] as $entry) {
            if ((int) ($entry['strength_id'] ?? 0) === $strengthId) {
                $logged += (int) $entry['quantity'];
                $lastTime = LocalTime::fromUtc((string) $entry['taken_at'], $this->tz($user))->format('H:i');
            }
        }
        $planned = 0;
        foreach ($state['tablets'] as $tablet) {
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
                'date' => $date,
                'time' => $time,
            ];
        }

        $this->add($user, (int) $medication['id'], $strengthId, $ug, $date, $takenAt);

        return ['status' => 'ok'];
    }

    /**
     * "Aldım" / "Plana göre alındı": logs every planned tablet of $date that is not
     * logged yet. Returns how many were added.
     *
     * @param array<string, mixed> $user
     */
    public function takeAll(array $user, ?string $date = null, ?string $time = null): int
    {
        $date ??= $this->todayDate($user);
        if (!$this->isEditable($user, $date)) {
            return 0;
        }
        $state = $this->day($user, $date);
        $takenAt = $this->takenAt($user, $date, $time, $state['reminder_time']);
        if ($state['medication'] === null || $takenAt === null) {
            return 0;
        }
        $added = 0;
        foreach ($state['rows'] as $row) {
            if (!$row['taken']) {
                $this->add($user, (int) $state['medication']['id'], $row['strength_id'], $row['ug'], $date, $takenAt);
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
        $last = $this->logs->lastAdded($uid, $this->todayDate($user));

        return $last !== null && $this->remove($uid, $last);
    }

    /**
     * Removes an entry of a day inside the edit window (F04, F13).
     *
     * @param array<string, mixed> $user
     * @return string|null the entry's date when deleted
     */
    public function delete(array $user, int $logId): ?string
    {
        $uid = (int) $user['id'];
        $entry = $this->logs->find($uid, $logId);
        if ($entry === null || !$this->isEditable($user, (string) $entry['local_date'])) {
            return null;
        }

        return $this->remove($uid, $entry) ? (string) $entry['local_date'] : null;
    }

    /**
     * "Saati düzenle": sets the time of entries of one day in the edit window.
     * Times must not be in the future.
     *
     * @param array<string, mixed> $user
     * @param array<int, string> $times log id => "HH:MM"
     * @return bool false when any time is invalid (nothing is saved then)
     */
    public function updateTimes(array $user, array $times, ?string $date = null): bool
    {
        $uid = (int) $user['id'];
        $tz = $this->tz($user);
        $date ??= $this->todayDate($user);
        if (!$this->isEditable($user, $date)) {
            return false;
        }
        $nowUtc = $this->nowUtc();

        $updates = [];
        foreach ($times as $id => $hhmm) {
            $entry = $this->logs->find($uid, (int) $id);
            $utc = LocalTime::localToUtc($date, $hhmm, $tz);
            if ($entry === null || (string) $entry['local_date'] !== $date || $utc === null || $utc > $nowUtc) {
                return false;
            }
            if (LocalTime::fromUtc((string) $entry['taken_at'], $tz)->format('H:i') !== $hhmm) {
                $updates[(int) $id] = $utc;
            }
        }
        foreach ($updates as $id => $utc) {
            $this->logs->updateTakenAt($uid, $id, $utc);
        }

        return true;
    }

    public function trackingStart(int $userId): ?string
    {
        $value = $this->settings->get($userId, self::TRACKING_START_KEY);

        return $value !== null && LocalTime::isDate($value) ? $value : null;
    }

    /** UTC time for a new entry: now for today, $time (or the reminder time) for past days. */
    private function takenAt(array $user, string $date, ?string $time, string $reminder): ?string
    {
        if ($date === $this->todayDate($user) && ($time === null || $time === '')) {
            return $this->nowUtc();
        }
        $utc = LocalTime::localToUtc($date, $time !== null && $time !== '' ? $time : $reminder, $this->tz($user));

        return $utc !== null && $utc <= $this->nowUtc() ? $utc : null;
    }

    /**
     * Deletes an entry and puts its tablets back into stock (§8.8).
     *
     * @param array<string, mixed> $entry
     */
    private function remove(int $userId, array $entry): bool
    {
        if (!$this->logs->delete($userId, (int) $entry['id'])) {
            return false;
        }
        if ($entry['strength_id'] !== null) {
            $this->inventory?->adjust($userId, (int) $entry['strength_id'], (int) $entry['quantity']);
        }

        return true;
    }

    private function add(array $user, int $medicationId, int $strengthId, int $ug, string $date, string $takenAtUtc): void
    {
        $uid = (int) $user['id'];
        $today = $this->todayDate($user);
        $this->logs->add($uid, $medicationId, $strengthId, $ug, 1, $date, $takenAtUtc, $date === $today ? 'tap' : 'backfill');
        // Every logged tablet comes out of the box (F24, §8.8).
        $this->inventory?->adjust($uid, $strengthId, -1);
        $start = $this->trackingStart($uid);
        if ($start === null || $date < $start) {
            // A backfilled day before tracking began extends tracking to that day (F13).
            $this->settings->set($uid, self::TRACKING_START_KEY, $date);
        }
    }

    private function nowUtc(): string
    {
        return (new \DateTimeImmutable($this->utcNow ?? 'now', new DateTimeZone('UTC')))->format('Y-m-d H:i:s');
    }

    /** @param array<string, mixed> $user */
    private function tz(array $user): string
    {
        return (string) ($user['timezone'] ?? '');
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
