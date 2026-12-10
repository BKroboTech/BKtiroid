<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Paths;
use RuntimeException;

/**
 * Read-only lab test catalog from data/lab_tests.json (F16, F18, SPEC §18).
 */
final class LabCatalog
{
    /** @var array<string, array{code: string, unit: string, units: array<string, float>, decimals: int}>|null */
    private ?array $items = null;

    public function __construct(private ?string $file = null)
    {
    }

    /** @return array<string, array{code: string, unit: string, units: array<string, float>, decimals: int}> code => test, catalog order */
    public function all(): array
    {
        if ($this->items !== null) {
            return $this->items;
        }
        $data = json_decode((string) @file_get_contents($this->file ?? Paths::root('data/lab_tests.json')), true);
        if (!is_array($data) || !is_array($data['tests'] ?? null)) {
            throw new RuntimeException('Lab test catalog is missing or invalid.');
        }
        $items = [];
        foreach ($data['tests'] as $t) {
            if (!is_array($t) || !is_string($t['code'] ?? null) || !is_string($t['unit'] ?? null)) {
                continue;
            }
            $units = [];
            foreach ((array) ($t['units'] ?? []) as $unit => $factor) {
                if (is_string($unit) && is_numeric($factor) && (float) $factor > 0) {
                    $units[$unit] = (float) $factor;
                }
            }
            $units[$t['unit']] = 1.0;
            $items[$t['code']] = [
                'code' => $t['code'],
                'unit' => $t['unit'],
                'units' => $units,
                'decimals' => max(0, min(4, (int) ($t['decimals'] ?? 2))),
            ];
        }

        return $this->items = $items;
    }

    /** @return array{code: string, unit: string, units: array<string, float>, decimals: int}|null */
    public function find(string $code): ?array
    {
        return $this->all()[$code] ?? null;
    }
}
