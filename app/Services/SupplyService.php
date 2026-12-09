<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\DosePlanRepository;
use App\Repositories\InventoryRepository;
use App\Repositories\MedicationRepository;
use App\Repositories\PrescriptionRepository;
use App\Repositories\SettingsRepository;
use App\Repositories\SupplyRepository;
use App\Support\Database;
use App\Support\LocalTime;

/**
 * Box and supply (F24–F26): stock per tablet strength, supplies, prescription report.
 */
final class SupplyService
{
    public const CURRENCIES = ['TRY', 'EUR', 'USD', 'GBP'];
    public const MAX_QUANTITY = 1000;
    public const MAX_STOCK = 9999;
    public const MAX_WARN_LIMIT = 999;
    public const MAX_WARN_DAYS = 365;
    public const WARN_DAYS_KEY = 'prescription_warn_days';

    public function __construct(
        private MedicationRepository $medications,
        private DosePlanRepository $plans,
        private InventoryRepository $inventory,
        private SupplyRepository $supplies,
        private PrescriptionRepository $prescriptions,
        private SettingsRepository $settings,
        private ?string $utcNow = null,
    ) {
    }

    /**
     * Everything the "Kutu ve tedarik" screen shows.
     *
     * @param array<string, mixed> $user
     * @return array<string, mixed>
     */
    public function overview(array $user): array
    {
        $uid = (int) $user['id'];
        $tz = (string) $user['timezone'];
        $today = $this->today($user);
        $medication = $this->medications->active($uid);

        $supplies = [];
        foreach ($this->supplies->recent($uid) as $row) {
            $local = LocalTime::fromUtc((string) $row['supplied_at'], $tz);
            $row['local_date'] = $local->format('Y-m-d');
            $row['local_time'] = $local->format('H:i');
            $supplies[] = $row;
        }

        return [
            'today' => $today,
            'medication' => $medication,
            'items' => $medication === null ? [] : $this->items($uid, $medication, $today),
            'prescription' => $this->prescription($uid, $today),
            'supplies' => $supplies,
        ];
    }

    /**
     * Stock rows for the active medication: enabled strengths and any strength the
     * current plan uses or that has stock.
     *
     * @param array<string, mixed> $medication
     * @return list<array<string, mixed>>
     */
    private function items(int $uid, array $medication, string $today): array
    {
        $plan = $this->plans->effectiveOn($uid, $today);
        $planIds = $plan?->strengthIds() ?? [];
        $stock = $this->inventory->forUser($uid);
        $supplied = $this->supplies->suppliedStrengthIds($uid);
        $items = [];
        foreach ($this->medications->strengths((int) $medication['id']) as $s) {
            $sid = (int) $s['id'];
            if ((int) $s['enabled'] !== 1 && !in_array($sid, $planIds, true) && !isset($stock[$sid])) {
                continue;
            }
            // The count means something only once the user counted the box or entered a
            // supply; until then logged doses just run it below zero ("stock unknown").
            $tracked = isset($stock[$sid]) && ($stock[$sid]['counted_at'] !== null || in_array($sid, $supplied, true));
            $count = $tracked ? (int) $stock[$sid]['count'] : null;
            $limit = isset($stock[$sid]) ? (int) $stock[$sid]['warn_limit'] : InventoryRepository::DEFAULT_WARN_LIMIT;
            $use = $plan?->averageDailyQuantity($sid) ?? 0.0;
            $items[] = [
                'strength_id' => $sid,
                'ug' => (int) $s['strength_ug'],
                'count' => $count,
                'warn_limit' => $limit,
                'known' => SupplyRules::isKnown($count),
                'low' => SupplyRules::isLow($count, $limit),
                'daily_use' => $use,
                'days' => SupplyRules::daysLeft($count, $use),
            ];
        }

        return $items;
    }

    /** @return array<string, mixed>|null */
    private function prescription(int $uid, string $today): ?array
    {
        $current = $this->prescriptions->current($uid);
        if ($current === null) {
            return null;
        }
        $daysLeft = SupplyRules::prescriptionDaysLeft($today, (string) $current['ends_on']);
        $warnDays = $this->warnDays($uid);

        return $current + [
            'days_left' => $daysLeft,
            'warn_days' => $warnDays,
            'warn' => SupplyRules::prescriptionWarning($daysLeft, $warnDays),
        ];
    }

    /**
     * Warnings for the strip on the Today screen (F24, F26): low stock of the tablets
     * in use and a prescription that ends soon or has ended.
     *
     * @param array<string, mixed> $user
     * @return list<array<string, mixed>>
     */
    public function warnings(array $user): array
    {
        $uid = (int) $user['id'];
        $today = $this->today($user);
        $out = [];
        $medication = $this->medications->active($uid);
        if ($medication !== null) {
            foreach ($this->items($uid, $medication, $today) as $item) {
                if ($item['low'] && $item['daily_use'] > 0) {
                    $out[] = ['type' => 'stock'] + $item;
                }
            }
        }
        $prescription = $this->prescription($uid, $today);
        if ($prescription !== null && $prescription['warn']) {
            $out[] = ['type' => 'prescription', 'days_left' => $prescription['days_left'], 'ends_on' => (string) $prescription['ends_on']];
        }

        return $out;
    }

    public function warnDays(int $userId): int
    {
        $value = (int) ($this->settings->get($userId, self::WARN_DAYS_KEY) ?? 30);

        return max(0, min(self::MAX_WARN_DAYS, $value));
    }

    /** @return list<string> */
    public function pharmacies(int $userId): array
    {
        return $this->supplies->pharmacies($userId);
    }

    /** Currency of the last supply, TRY by default. */
    public function lastCurrency(int $userId): string
    {
        $last = $this->supplies->recent($userId, 1)[0] ?? null;

        return $last !== null && in_array($last['currency'], self::CURRENCIES, true) ? (string) $last['currency'] : 'TRY';
    }

    /**
     * "Tedarik ekle" (F25). Adds the quantity to the strength's stock.
     *
     * @param array<string, mixed> $user
     * @param array{strength_id: int, quantity: string, date: string, time: string, pharmacy: string, price: string, currency: string, note: string} $in
     * @return string|null error lang key
     */
    public function addSupply(array $user, array $in): ?string
    {
        $uid = (int) $user['id'];
        $strength = $this->medications->findStrength($uid, $in['strength_id']);
        if ($strength === null) {
            return 'supply.error.strength';
        }
        if (preg_match('/^\d{1,4}$/', trim($in['quantity'])) !== 1 || (int) $in['quantity'] < 1 || (int) $in['quantity'] > self::MAX_QUANTITY) {
            return 'supply.error.quantity';
        }
        $utc = LocalTime::isDate($in['date']) ? LocalTime::localToUtc($in['date'], $in['time'], (string) $user['timezone']) : null;
        if ($utc === null || $utc > $this->nowUtc() || $in['date'] < '2000-01-01') {
            return 'supply.error.date';
        }
        $pharmacy = trim(preg_replace('/\s+/u', ' ', $in['pharmacy']) ?? '');
        $note = trim($in['note']);
        if (mb_strlen($pharmacy) > 120 || mb_strlen($note) > 255) {
            return 'supply.error.text';
        }
        $price = null;
        if (trim($in['price']) !== '') {
            $price = SupplyRules::parsePrice($in['price']);
            if ($price === null) {
                return 'supply.error.price';
            }
        }
        $currency = strtoupper(trim($in['currency']));
        if (!in_array($currency, self::CURRENCIES, true)) {
            return 'supply.error.price';
        }

        $this->supplies->add($uid, [
            'strength_id' => (int) $strength['id'],
            'medication_name' => (string) $strength['medication_name'],
            'dose_ug' => (int) $strength['strength_ug'],
            'quantity' => (int) $in['quantity'],
            'supplied_at' => $utc,
            'pharmacy' => $pharmacy === '' ? null : $pharmacy,
            'price' => $price,
            'currency' => $currency,
            'note' => $note === '' ? null : $note,
        ]);
        $this->inventory->adjust($uid, (int) $strength['id'], (int) $in['quantity']);

        return null;
    }

    /**
     * Deletes a supply entered by mistake and takes its quantity back out of stock.
     *
     * @param array<string, mixed> $user
     */
    public function deleteSupply(array $user, int $id): bool
    {
        $uid = (int) $user['id'];
        $supply = $this->supplies->find($uid, $id);
        if ($supply === null || !$this->supplies->delete($uid, $id)) {
            return false;
        }
        if ($supply['strength_id'] !== null) {
            $this->inventory->adjust($uid, (int) $supply['strength_id'], -(int) $supply['quantity']);
        }

        return true;
    }

    /**
     * "Stoğu düzelt": counted tablets and warning limit per strength (F24).
     *
     * @param array<string, mixed> $user
     * @param array<int, array{count: string, warn_limit: string}> $rows strength id => values
     * @return string|null error lang key (nothing is saved then)
     */
    public function setStock(array $user, array $rows): ?string
    {
        $uid = (int) $user['id'];
        $clean = [];
        foreach ($rows as $sid => $row) {
            if ($this->medications->findStrength($uid, (int) $sid) === null) {
                return 'supply.error.strength';
            }
            $count = trim($row['count']);
            $limit = trim($row['warn_limit']);
            if ($count === '') {
                continue; // left empty: unchanged
            }
            if (preg_match('/^\d{1,4}$/', $count) !== 1 || (int) $count > self::MAX_STOCK
                || preg_match('/^\d{1,3}$/', $limit) !== 1 || (int) $limit > self::MAX_WARN_LIMIT) {
                return 'supply.error.stock';
            }
            $clean[(int) $sid] = [(int) $count, (int) $limit];
        }
        foreach ($clean as $sid => [$count, $limit]) {
            $this->inventory->set($uid, $sid, $count, $limit);
        }

        return null;
    }

    /**
     * Saves the prescription report (F26): new when $id is null, else an update.
     *
     * @param array<string, mixed> $user
     * @return string|null error lang key
     */
    public function savePrescription(array $user, ?int $id, string $startsOn, string $endsOn, string $number, string $note, string $warnDays): ?string
    {
        $uid = (int) $user['id'];
        if ($id !== null && $this->prescriptions->find($uid, $id) === null) {
            return 'supply.error.prescription';
        }
        if (!LocalTime::isDate($startsOn) || !LocalTime::isDate($endsOn) || $endsOn < $startsOn) {
            return 'supply.error.prescription_dates';
        }
        $number = trim($number);
        $note = trim($note);
        if (mb_strlen($number) > 64 || mb_strlen($note) > 255) {
            return 'supply.error.text';
        }
        if (preg_match('/^\d{1,3}$/', trim($warnDays)) !== 1 || (int) $warnDays > self::MAX_WARN_DAYS) {
            return 'supply.error.warn_days';
        }
        $this->prescriptions->save($uid, $id, $startsOn, $endsOn, $number === '' ? null : $number, $note === '' ? null : $note);
        $this->settings->set($uid, self::WARN_DAYS_KEY, (string) (int) $warnDays);

        return null;
    }

    /** @param array<string, mixed> $user */
    public function today(array $user): string
    {
        return LocalTime::fromUtc($this->nowUtc(), (string) $user['timezone'])->format('Y-m-d');
    }

    /** @param array<string, mixed> $user */
    public function nowLocalTime(array $user): string
    {
        return LocalTime::fromUtc($this->nowUtc(), (string) $user['timezone'])->format('H:i');
    }

    private function nowUtc(): string
    {
        return $this->utcNow ?? Database::now();
    }
}
