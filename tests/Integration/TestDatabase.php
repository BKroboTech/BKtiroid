<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Support\Database;
use App\Support\Migrator;
use App\Support\Paths;
use PHPUnit\Framework\TestCase;

/**
 * Disposable test database from BKT_TEST_DB_* variables.
 * WARNING: every table in that database is dropped.
 */
final class TestDatabase
{
    public static function fresh(): Database
    {
        $name = getenv('BKT_TEST_DB_NAME');
        if (!is_string($name) || $name === '') {
            TestCase::markTestSkipped('BKT_TEST_DB_NAME not set.');
        }
        $db = Database::connect([
            'host' => getenv('BKT_TEST_DB_HOST') ?: '127.0.0.1',
            'port' => (int) (getenv('BKT_TEST_DB_PORT') ?: 3306),
            'database' => $name,
            'username' => getenv('BKT_TEST_DB_USER') ?: 'root',
            'password' => getenv('BKT_TEST_DB_PASS') ?: '',
        ]);
        $pdo = $db->pdo();
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
        foreach ($db->all('SELECT table_name AS t FROM information_schema.tables WHERE table_schema = DATABASE()') as $row) {
            $pdo->exec('DROP TABLE IF EXISTS `' . str_replace('`', '', (string) $row['t']) . '`');
        }
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
        (new Migrator($db, Paths::root('database/migrations')))->migrate();

        return $db;
    }
}
