<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Applies database/migrations/NNNN_name.sql files in order and records them
 * in schema_migrations. MySQL DDL auto-commits, so each file is recorded right
 * after it succeeds; a failing file stops the run and can be retried.
 */
final class Migrator
{
    public function __construct(private Database $db, private string $dir)
    {
    }

    /** @return list<string> migration names, sorted */
    public function available(): array
    {
        $files = glob($this->dir . '/*.sql') ?: [];
        $names = [];
        foreach ($files as $file) {
            $name = basename($file, '.sql');
            if (preg_match('/^\d{4}_[a-z0-9_]+$/', $name) === 1) {
                $names[] = $name;
            }
        }
        sort($names, SORT_STRING);

        return $names;
    }

    /** @return list<string> */
    public function applied(): array
    {
        $this->ensureTable();
        $rows = $this->db->all('SELECT migration FROM schema_migrations ORDER BY migration');

        return array_map(static fn (array $r): string => (string) $r['migration'], $rows);
    }

    /** @return list<string> */
    public function pending(): array
    {
        return array_values(array_diff($this->available(), $this->applied()));
    }

    /** @return list<string> names of the migrations applied by this call */
    public function migrate(): array
    {
        $done = [];
        foreach ($this->pending() as $name) {
            $sql = (string) file_get_contents($this->dir . '/' . $name . '.sql');
            foreach (self::splitStatements($sql) as $statement) {
                $this->db->pdo()->exec($statement);
            }
            $this->db->execute(
                'INSERT INTO schema_migrations (migration, applied_at) VALUES (?, ?)',
                [$name, Database::now()]
            );
            $done[] = $name;
        }

        return $done;
    }

    private function ensureTable(): void
    {
        $this->db->pdo()->exec(
            'CREATE TABLE IF NOT EXISTS schema_migrations ('
            . ' migration VARCHAR(191) NOT NULL PRIMARY KEY,'
            . ' applied_at DATETIME NOT NULL'
            . ') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
    }

    /**
     * Splits an SQL file into statements on ";" at end of line.
     * Lines starting with "--" are comments. Migrations must not use
     * stored procedures/triggers (no DELIMITER support).
     *
     * @return list<string>
     */
    public static function splitStatements(string $sql): array
    {
        $statements = [];
        $buffer = '';
        foreach (preg_split('/\R/', $sql) ?: [] as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '--')) {
                continue;
            }
            $buffer .= $line . "\n";
            if (str_ends_with($trimmed, ';')) {
                $statement = trim(substr(trim($buffer), 0, -1));
                if ($statement !== '') {
                    $statements[] = $statement;
                }
                $buffer = '';
            }
        }
        if (trim($buffer) !== '') {
            $statements[] = trim($buffer);
        }

        return $statements;
    }
}
