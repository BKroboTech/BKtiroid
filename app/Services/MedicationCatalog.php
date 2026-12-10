<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Paths;
use RuntimeException;

/**
 * Read-only medication catalog from data/medications.json (F20, SPEC §19).
 */
final class MedicationCatalog
{
    /** @var array<string, array{id: string, name: string, ingredient: string, strengths_ug: list<int>, source: string, verified_on: ?string}>|null */
    private ?array $items = null;

    public function __construct(private ?string $file = null)
    {
    }

    /** @return array<string, array{id: string, name: string, ingredient: string, strengths_ug: list<int>, source: string, verified_on: ?string}> */
    public function all(): array
    {
        if ($this->items !== null) {
            return $this->items;
        }
        $file = $this->file ?? Paths::root('data/medications.json');
        $data = json_decode((string) @file_get_contents($file), true);
        if (!is_array($data) || !is_array($data['medications'] ?? null)) {
            throw new RuntimeException('Medication catalog is missing or invalid.');
        }
        $items = [];
        foreach ($data['medications'] as $m) {
            if (!is_array($m) || !is_string($m['id'] ?? null) || !is_string($m['name'] ?? null)) {
                continue;
            }
            $strengths = array_values(array_unique(array_map('intval', (array) ($m['strengths_ug'] ?? []))));
            sort($strengths);
            $items[$m['id']] = [
                'id' => $m['id'],
                'name' => $m['name'],
                'ingredient' => (string) ($m['ingredient'] ?? ''),
                'strengths_ug' => $strengths,
                'source' => (string) ($m['source'] ?? ''),
                'verified_on' => isset($m['verified_on']) && is_string($m['verified_on']) ? $m['verified_on'] : null,
            ];
        }

        return $this->items = $items;
    }

    /** @return array{id: string, name: string, ingredient: string, strengths_ug: list<int>, source: string, verified_on: ?string}|null */
    public function find(string $id): ?array
    {
        return $this->all()[$id] ?? null;
    }

    /**
     * Parses a manual strengths list such as "25, 50 100" into sorted unique µg values.
     * Returns null when any part is not a whole number between 1 and 1000.
     *
     * @return list<int>|null
     */
    public static function parseStrengths(string $input): ?array
    {
        $parts = preg_split('/[\s,;]+/', trim($input), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        if ($parts === []) {
            return null;
        }
        $values = [];
        foreach ($parts as $part) {
            if (preg_match('/^\d{1,4}$/', $part) !== 1 || (int) $part < 1 || (int) $part > 1000) {
                return null;
            }
            $values[] = (int) $part;
        }
        $values = array_values(array_unique($values));
        sort($values);

        return $values;
    }
}
