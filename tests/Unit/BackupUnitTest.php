<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\CsvExport;
use App\Services\MonthlyBackup;
use App\Support\Secrets;
use PHPUnit\Framework\TestCase;

final class BackupUnitTest extends TestCase
{
    public function testSecretsRoundTrip(): void
    {
        $s = new Secrets('unit-test-key-0123456789abcdef');
        $enc = $s->encrypt('örnek şifre 123');
        self::assertStringStartsWith('v1:', $enc);
        self::assertStringNotContainsString('şifre', $enc);
        self::assertNotSame($enc, $s->encrypt('örnek şifre 123'), 'Random IV.');
        self::assertSame('örnek şifre 123', $s->decrypt($enc));
        self::assertNull((new Secrets('another-key-0123456789abcdef'))->decrypt($enc), 'Wrong key fails.');
        self::assertNull($s->decrypt('v1:' . base64_encode(str_repeat('x', 40))), 'Tampered data fails.');
        self::assertFalse(Secrets::usable('CHANGE_ME'));
        self::assertFalse(Secrets::usable('short'));
    }

    public function testCsvCells(): void
    {
        self::assertSame('12', CsvExport::cell(12, ';'));
        self::assertSame('TSH', CsvExport::cell('TSH', ';'));
        self::assertSame('"4,8"', CsvExport::cell('4,8', ','));
        self::assertSame('4,8', CsvExport::cell('4,8', ';'));
        self::assertSame('"a;b"', CsvExport::cell('a;b', ';'));
        self::assertSame('"say ""hi"""', CsvExport::cell('say "hi"', ';'));
        self::assertSame('""', CsvExport::cell('', ';'));
        self::assertSame('"\'=HYPERLINK(""x"")"', CsvExport::cell('=HYPERLINK("x")', ';'), 'Formula injection is neutralised.');
        self::assertSame('"\'@cmd"', CsvExport::cell('@cmd', ';'));
        self::assertSame('<0,2', CsvExport::cell('<0,2', ';'));
        self::assertSame('-1,5', CsvExport::cell('-1,5', ';'), 'Plain negative numbers stay numbers.');

        $csv = CsvExport::csv([['Tarih', 'Not'], ['01.12.2026', 'aç karnına']], ';');
        self::assertStringStartsWith("\xEF\xBB\xBF", $csv, 'BOM for Excel.');
        self::assertSame("\xEF\xBB\xBFTarih;Not\r\n01.12.2026;aç karnına\r\n", $csv);
    }

    public function testMonthRange(): void
    {
        self::assertSame(['2026-11-01', '2026-11-30'], MonthlyBackup::range('2026-11'));
        self::assertSame(['2028-02-01', '2028-02-29'], MonthlyBackup::range('2028-02'));
    }
}
