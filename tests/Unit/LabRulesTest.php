<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\LabCatalog;
use App\Services\LabRules;
use PHPUnit\Framework\TestCase;

final class LabRulesTest extends TestCase
{
    public function testParseValue(): void
    {
        self::assertSame(['=', 4.8], LabRules::parseValue('4,8'));
        self::assertSame(['=', 4.8], LabRules::parseValue(' 4.8 '));
        self::assertSame(['<', 0.2], LabRules::parseValue('<0,2'));
        self::assertSame(['<', 0.2], LabRules::parseValue('< 0,2'));
        self::assertSame(['>', 1000.0], LabRules::parseValue('>1000'));
        self::assertSame(['=', 0.0], LabRules::parseValue('0'));
        self::assertNull(LabRules::parseValue(''));
        self::assertNull(LabRules::parseValue('-1'));
        self::assertNull(LabRules::parseValue('1.234,5'), 'No thousands separators.');
        self::assertNull(LabRules::parseValue('abc'));
        self::assertNull(LabRules::parseValue('<'));
        self::assertNull(LabRules::parseValue('4,12345'));
    }

    public function testNormalizeWithCatalogFactors(): void
    {
        $catalog = new LabCatalog();
        $ft4 = $catalog->find('FT4');
        self::assertNotNull($ft4);
        // 16.7 pmol/L ÷ 12.87 = 1.2976 ng/dL
        self::assertEqualsWithDelta(1.2976, LabRules::normalize(16.7, 'pmol/L', $ft4['units']), 0.0001);
        self::assertSame(1.3, LabRules::normalize(1.3, 'ng/dL', $ft4['units']));
        self::assertNull(LabRules::normalize(1.0, 'mg/dL', $ft4['units']));
        $ca = $catalog->find('CA');
        self::assertEqualsWithDelta(9.6192, LabRules::normalize(2.4, 'mmol/L', $ca['units']), 0.0001);
        $vitd = $catalog->find('VITD');
        self::assertEqualsWithDelta(30.0, LabRules::normalize(74.88, 'nmol/L', $vitd['units']), 0.0001);
        self::assertSame(['mIU/L', 'µIU/mL'], array_keys($catalog->find('TSH')['units']));
        self::assertCount(8, $catalog->all());
    }

    public function testOutOfRange(): void
    {
        self::assertTrue(LabRules::isOutOfRange('=', 4.8, 0.27, 4.2));
        self::assertFalse(LabRules::isOutOfRange('=', 4.2, 0.27, 4.2), 'Limits are inside the range.');
        self::assertTrue(LabRules::isOutOfRange('=', 0.1, 0.27, 4.2));
        self::assertFalse(LabRules::isOutOfRange('=', 9.0, null, null), 'No range: never flagged.');
        self::assertTrue(LabRules::isOutOfRange('=', 9.0, null, 4.2));
        self::assertFalse(LabRules::isOutOfRange('<', 0.2, null, 1.0), '"<0,2" under a high limit is fine.');
        self::assertTrue(LabRules::isOutOfRange('<', 0.2, 0.5, 1.0));
        self::assertTrue(LabRules::isOutOfRange('>', 1000.0, null, 115.0));
        self::assertFalse(LabRules::isOutOfRange('>', 10.0, 5.0, 115.0));
    }

    public function testFormat(): void
    {
        self::assertSame('4,8', LabRules::format(4.8, 4, ','));
        self::assertSame('4.8', LabRules::format(4.8000, 4, '.'));
        self::assertSame('120', LabRules::format(120.0, 2, ','));
        self::assertSame('0,27', LabRules::format(0.27, 2, ','));
        self::assertSame('1,3', LabRules::format(1.2976, 1, ','));
    }
}
