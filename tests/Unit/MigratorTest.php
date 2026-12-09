<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\Migrator;
use App\Support\Paths;
use PHPUnit\Framework\TestCase;

final class MigratorTest extends TestCase
{
    public function testSplitsStatementsAndSkipsComments(): void
    {
        $sql = "-- comment\nCREATE TABLE a (\n  id INT\n);\n\n-- another\nINSERT INTO a VALUES (1);\nSELECT 1";
        self::assertSame(
            ["CREATE TABLE a (\n  id INT\n)", 'INSERT INTO a VALUES (1)', 'SELECT 1'],
            Migrator::splitStatements($sql)
        );
    }

    public function testHandlesWindowsLineEndings(): void
    {
        self::assertSame(['SELECT 1', 'SELECT 2'], Migrator::splitStatements("SELECT 1;\r\nSELECT 2;\r\n"));
    }

    public function testMigrationFilesAreWellFormed(): void
    {
        $files = glob(Paths::root('database/migrations') . '/*.sql') ?: [];
        self::assertNotEmpty($files);
        $previous = 0;
        foreach ($files as $file) {
            $name = basename($file, '.sql');
            self::assertMatchesRegularExpression('/^\d{4}_[a-z0-9_]+$/', $name, 'Migration name: ' . $name);
            $number = (int) substr($name, 0, 4);
            self::assertSame($previous + 1, $number, 'Migrations must be numbered without gaps');
            $previous = $number;
            $statements = Migrator::splitStatements((string) file_get_contents($file));
            self::assertNotEmpty($statements, $name . ' has no statements');
            foreach ($statements as $statement) {
                self::assertStringNotContainsStringIgnoringCase('DELIMITER', $statement);
            }
        }
    }
}
