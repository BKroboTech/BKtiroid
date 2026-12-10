<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\MedicationCatalog;
use PHPUnit\Framework\TestCase;

final class MedicationCatalogTest extends TestCase
{
    public function testCatalogFileIsValid(): void
    {
        $items = (new MedicationCatalog())->all();
        self::assertNotEmpty($items);
        foreach ($items as $id => $item) {
            self::assertMatchesRegularExpression('/^[a-z0-9_]+$/', $id);
            self::assertNotSame('', $item['name']);
            self::assertNotEmpty($item['strengths_ug']);
            self::assertNotSame('', $item['source'], 'Every catalog entry needs a source (SPEC §3 F20).');
            $sorted = $item['strengths_ug'];
            sort($sorted);
            self::assertSame($sorted, $item['strengths_ug']);
        }
        self::assertSame([25, 50, 75, 100, 125, 150, 175, 200], (new MedicationCatalog())->find('euthyrox')['strengths_ug']);
        self::assertNull((new MedicationCatalog())->find('unknown'));
    }

    public function testIngredientsHaveTranslations(): void
    {
        $tr = json_decode((string) file_get_contents(dirname(__DIR__, 2) . '/lang/tr.json'), true);
        foreach ((new MedicationCatalog())->all() as $item) {
            self::assertArrayHasKey('ingredient.' . $item['ingredient'], $tr);
        }
    }

    public function testParseStrengths(): void
    {
        self::assertSame([25, 50, 100], MedicationCatalog::parseStrengths('100, 25 50;25'));
        self::assertSame([88], MedicationCatalog::parseStrengths(' 88 '));
        self::assertNull(MedicationCatalog::parseStrengths(''));
        self::assertNull(MedicationCatalog::parseStrengths('12.5'));
        self::assertNull(MedicationCatalog::parseStrengths('0'));
        self::assertNull(MedicationCatalog::parseStrengths('50, abc'));
        self::assertNull(MedicationCatalog::parseStrengths('5000'));
    }
}
