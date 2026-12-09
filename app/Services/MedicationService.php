<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\ChangeEventRepository;
use App\Repositories\DosePlanRepository;
use App\Repositories\MedicationRepository;
use App\Repositories\SettingsRepository;
use App\Support\LocalTime;

/**
 * "İlacım": choosing the medication, tablets in hand and the daily dose (F20, F21).
 * The app never suggests a dose: the user enters what their doctor prescribed.
 */
final class MedicationService
{
    public const MAX_TABLETS_PER_STRENGTH = 4;

    public function __construct(
        private MedicationRepository $medications,
        private DosePlanRepository $plans,
        private SettingsRepository $settings,
        private MedicationCatalog $catalog,
        private ChangeEventRepository $events,
        private ?string $utcNow = null,
    ) {
    }

    /**
     * Starts a catalog medication or a manual one. Tablets that were enabled for the
     * previous medication stay enabled when the new one has the same strength.
     *
     * @param list<int>|null $manualStrengths
     * @return int|string new medication id, or an error key
     */
    public function choose(array $user, ?string $catalogId, ?string $manualName, ?array $manualStrengths, string $startedOn): int|string
    {
        $uid = (int) $user['id'];
        $today = LocalTime::today((string) ($user['timezone'] ?? ''), $this->utcNow);
        if (!LocalTime::isDate($startedOn) || $startedOn > $today) {
            return 'medication.error.start_date';
        }
        if ($catalogId !== null && $catalogId !== '') {
            $item = $this->catalog->find($catalogId);
            if ($item === null) {
                return 'medication.error.choose';
            }
            [$name, $ingredient, $strengths, $catalogKey] = [$item['name'], $item['ingredient'], $item['strengths_ug'], $item['id']];
        } else {
            $name = trim((string) $manualName);
            if ($name === '' || mb_strlen($name) > 120) {
                return 'medication.error.name';
            }
            if ($manualStrengths === null || $manualStrengths === []) {
                return 'medication.error.strengths';
            }
            [$ingredient, $strengths, $catalogKey] = [null, $manualStrengths, null];
        }

        $previous = $this->medications->active($uid);
        $keepEnabled = [];
        if ($previous !== null) {
            foreach ($this->medications->strengths((int) $previous['id'], true) as $s) {
                $keepEnabled[] = (int) $s['strength_ug'];
            }
        }
        $id = $this->medications->start($uid, $catalogKey, $name, $ingredient, $startedOn, $strengths);
        if ($previous !== null) {
            $this->events->record(
                $uid,
                ChangeEventRepository::MEDICATION,
                $startedOn,
                ['name' => (string) $previous['name']],
                ['name' => $name],
                null
            );
        }
        foreach ($this->medications->strengths($id) as $s) {
            if (in_array((int) $s['strength_ug'], $keepEnabled, true)) {
                $this->medications->setEnabled((int) $s['id'], true);
            }
        }
        if ($this->settings->get($uid, DoseService::TRACKING_START_KEY) === null) {
            $this->settings->set($uid, DoseService::TRACKING_START_KEY, $today);
        }

        return $id;
    }

    /** @return string|null error key */
    public function toggleStrength(array $user, int $strengthId): ?string
    {
        $uid = (int) $user['id'];
        $active = $this->medications->active($uid);
        $strength = $this->medications->findStrength($uid, $strengthId);
        if ($active === null || $strength === null || (int) $strength['medication_id'] !== (int) $active['id']) {
            return 'medication.error.strength';
        }
        $enable = (int) $strength['enabled'] !== 1;
        if (!$enable && $this->inCurrentPlan($user, $strengthId)) {
            return 'medication.error.in_plan';
        }
        $this->medications->setEnabled($strengthId, $enable);

        return null;
    }

    /** Adds a strength that is not in the catalog list (enabled right away). */
    public function addCustomStrength(array $user, string $input): ?string
    {
        $active = $this->medications->active((int) $user['id']);
        $values = MedicationCatalog::parseStrengths($input);
        if ($active === null || $values === null || count($values) !== 1) {
            return 'medication.error.custom_strength';
        }
        $id = $this->medications->addStrength((int) $active['id'], $values[0], true, true);
        $this->medications->setEnabled($id, true);

        return null;
    }

    /**
     * Saves a dose plan (F22) from $effectiveFrom on and records the change (F23).
     * The app never suggests a dose: the user enters what their doctor prescribed.
     *
     * @param array<string, array<int, int>> $quantities set key ('all' | '1'…'7' | 'a','b') => strength id => tablets
     * @return string|null error key
     */
    public function savePlan(array $user, string $type, array $quantities, string $effectiveFrom, ?string $note): ?string
    {
        $uid = (int) $user['id'];
        $active = $this->medications->active($uid);
        if ($active === null) {
            return 'medication.error.choose';
        }
        if (!in_array($type, DosePlan::TYPES, true)) {
            return 'medication.error.plan';
        }
        $today = LocalTime::today((string) ($user['timezone'] ?? ''), $this->utcNow);
        if (!LocalTime::isDate($effectiveFrom) || LocalTime::daysBetween($today, $effectiveFrom) > 366) {
            return 'medication.error.plan_date';
        }
        $note = trim((string) $note);
        if (mb_strlen($note) > 255) {
            return 'medication.error.note';
        }

        $keys = match ($type) {
            DosePlan::DAILY => ['all'],
            DosePlan::WEEKLY => array_map('strval', range(1, 7)),
            DosePlan::ALTERNATE => ['a', 'b'],
        };
        $strengths = $this->medications->strengths((int) $active['id'], true);
        $sets = [];
        foreach ($keys as $key) {
            $tablets = [];
            foreach ($strengths as $s) {
                $qty = $quantities[$key][(int) $s['id']] ?? 0;
                if ($qty < 0 || $qty > self::MAX_TABLETS_PER_STRENGTH) {
                    return 'medication.error.plan';
                }
                if ($qty > 0) {
                    $tablets[] = ['strength_id' => (int) $s['id'], 'ug' => (int) $s['strength_ug'], 'qty' => $qty];
                }
            }
            if ($tablets === []) {
                return 'medication.error.plan_empty';
            }
            usort($tablets, static fn (array $a, array $b): int => $b['ug'] <=> $a['ug']);
            $sets[$key] = $tablets;
        }

        $plan = new DosePlan($type, $effectiveFrom, $sets, (int) $active['id'], $note === '' ? null : $note);
        $previous = $this->plans->effectiveOn($uid, LocalTime::addDays($effectiveFrom, -1));
        $this->plans->save($uid, $plan);

        if ($previous !== null && $previous->summary() === $plan->summary()) {
            $this->events->forget($uid, ChangeEventRepository::PLAN, $effectiveFrom);
        } else {
            $this->events->record($uid, ChangeEventRepository::PLAN, $effectiveFrom, $previous?->summary(), $plan->summary(), $plan->note);
        }

        return null;
    }

    /** True when the plan in effect today, or a later one, uses this strength. */
    private function inCurrentPlan(array $user, int $strengthId): bool
    {
        $today = LocalTime::today((string) ($user['timezone'] ?? ''), $this->utcNow);
        $current = $this->plans->effectiveOn((int) $user['id'], $today);
        foreach ($this->plans->all((int) $user['id']) as $plan) {
            $relevant = $plan->effectiveFrom > $today || ($current !== null && $plan->effectiveFrom === $current->effectiveFrom);
            if ($relevant && in_array($strengthId, $plan->strengthIds(), true)) {
                return true;
            }
        }

        return false;
    }
}
