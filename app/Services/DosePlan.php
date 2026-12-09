<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\LocalTime;
use InvalidArgumentException;

/**
 * A dose plan (F22) with its effective date. The target of a day is the sum of
 * its tablets. Types:
 *  - daily:     the same tablets every day        {"tablets": [...]}
 *  - weekly:    tablets per ISO weekday 1 (Mon)…7 {"days": {"1": [...], …, "7": [...]}}
 *  - alternate: A/B alternating, day A = effective_from {"a": [...], "b": [...]}
 * A tablet is {"strength_id": int, "ug": int, "qty": int}.
 */
final class DosePlan
{
    public const DAILY = 'daily';
    public const WEEKLY = 'weekly';
    public const ALTERNATE = 'alternate';
    public const TYPES = [self::DAILY, self::WEEKLY, self::ALTERNATE];

    /**
     * @param array<string, list<array{strength_id: int, ug: int, qty: int}>> $sets
     *        daily: ['all' => …]; weekly: ['1' … '7' => …]; alternate: ['a' => …, 'b' => …]
     */
    public function __construct(
        public readonly string $type,
        public readonly string $effectiveFrom,
        public readonly array $sets,
        public readonly ?int $medicationId = null,
        public readonly ?string $note = null,
    ) {
        if (!in_array($type, self::TYPES, true)) {
            throw new InvalidArgumentException('Unknown plan type.');
        }
    }

    /** @param array<string, mixed> $row a dose_plans row */
    public static function fromRow(array $row): self
    {
        $type = in_array($row['plan_type'] ?? '', self::TYPES, true) ? (string) $row['plan_type'] : self::DAILY;
        $data = json_decode((string) ($row['plan'] ?? '{}'), true);
        $data = is_array($data) ? $data : [];
        $sets = match ($type) {
            self::DAILY => ['all' => self::tablets($data['tablets'] ?? [])],
            self::WEEKLY => array_combine(
                array_map('strval', range(1, 7)),
                array_map(static fn (int $d): array => self::tablets($data['days'][(string) $d] ?? []), range(1, 7))
            ),
            self::ALTERNATE => ['a' => self::tablets($data['a'] ?? []), 'b' => self::tablets($data['b'] ?? [])],
        };

        return new self(
            $type,
            (string) $row['effective_from'],
            $sets,
            isset($row['medication_id']) ? (int) $row['medication_id'] : null,
            isset($row['note']) && $row['note'] !== '' ? (string) $row['note'] : null,
        );
    }

    /** JSON stored in dose_plans.plan. */
    public function toJson(): string
    {
        $data = match ($this->type) {
            self::DAILY => ['tablets' => $this->sets['all']],
            self::WEEKLY => ['days' => $this->sets],
            self::ALTERNATE => ['a' => $this->sets['a'], 'b' => $this->sets['b']],
        };

        return json_encode($data, JSON_THROW_ON_ERROR);
    }

    /** Key of the tablet set used on $date. */
    public function setKeyFor(string $date): string
    {
        return match ($this->type) {
            self::DAILY => 'all',
            self::WEEKLY => (string) (new \DateTimeImmutable($date))->format('N'),
            self::ALTERNATE => (abs(LocalTime::daysBetween($this->effectiveFrom, $date)) % 2 === 0) ? 'a' : 'b',
        };
    }

    /** @return list<array{strength_id: int, ug: int, qty: int}> */
    public function tabletsFor(string $date): array
    {
        return $this->sets[$this->setKeyFor($date)] ?? [];
    }

    public function targetFor(string $date): int
    {
        return self::total($this->tabletsFor($date));
    }

    /** @param list<array{ug: int, qty: int}> $tablets */
    public static function total(array $tablets): int
    {
        $sum = 0;
        foreach ($tablets as $t) {
            $sum += $t['ug'] * $t['qty'];
        }

        return $sum;
    }

    /**
     * Language-neutral summary for the change timeline (F23), e.g.
     * {"type":"weekly","targets":{"1":200,…,"7":150}}.
     *
     * @return array{type: string, targets: array<string, int>}
     */
    public function summary(): array
    {
        $targets = [];
        foreach ($this->sets as $key => $tablets) {
            $targets[(string) $key] = self::total($tablets);
        }

        return ['type' => $this->type, 'targets' => $targets];
    }

    /** Strength ids used anywhere in the plan. @return list<int> */
    public function strengthIds(): array
    {
        $ids = [];
        foreach ($this->sets as $tablets) {
            foreach ($tablets as $t) {
                $ids[$t['strength_id']] = true;
            }
        }

        return array_keys($ids);
    }

    /**
     * Average tablets of one strength used per day (F24 "≈ days"): the mean over the
     * plan's cycle (1 day, 7 weekdays or the A/B pair).
     */
    public function averageDailyQuantity(int $strengthId): float
    {
        $sum = 0;
        foreach ($this->sets as $tablets) {
            foreach ($tablets as $t) {
                if ($t['strength_id'] === $strengthId) {
                    $sum += $t['qty'];
                }
            }
        }

        return $this->sets === [] ? 0.0 : $sum / count($this->sets);
    }

    /**
     * The plan in effect on $date from a list sorted by effective_from (any order accepted).
     *
     * @param list<self> $plans
     */
    public static function effectiveOn(array $plans, string $date): ?self
    {
        $best = null;
        foreach ($plans as $plan) {
            if ($plan->effectiveFrom <= $date && ($best === null || $plan->effectiveFrom > $best->effectiveFrom)) {
                $best = $plan;
            }
        }

        return $best;
    }

    /** @return list<array{strength_id: int, ug: int, qty: int}> */
    private static function tablets(mixed $list): array
    {
        $out = [];
        foreach (is_array($list) ? $list : [] as $t) {
            if (is_array($t) && (int) ($t['qty'] ?? 0) > 0) {
                $out[] = ['strength_id' => (int) ($t['strength_id'] ?? 0), 'ug' => (int) ($t['ug'] ?? 0), 'qty' => (int) $t['qty']];
            }
        }

        return $out;
    }
}
